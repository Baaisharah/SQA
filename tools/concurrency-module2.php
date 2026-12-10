<?php
/**
 * Module 2 concurrency check (quality scenario 3B): several PHP processes deduct stock from the SAME batch at the same moment.
 * Expected with row locking and transactions: the final quantity is exact (no lost updates) and every wastage log is saved.
 *
 * Usage (from the project folder, MySQL running):
 *   php tools/concurrency-module2.php --yes
 *   php tools/concurrency-module2.php --workers=10 --each=5 --yes
 *
 * It creates one temporary batch named CONCURRENCY-TEST (and its wastage logs) and deletes it at the end.
 */
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$options = getopt('', ['workers::', 'each::', 'yes', 'child', 'batch::', 'at::', 'mode::']);

if (isset($options['child'])) { exit(child($app, $options)); }
exit(parent_run($options));

function child($app, array $o): int
{
    $service = $app->make(App\Modules\Module2InventoryExpiry\Services\InventoryService::class);
    $at = (float) $o['at']; $each = (int) $o['each']; $errors = [];
    while (microtime(true) < $at) { usleep(500); }      // barrier: all workers start together
    $started = microtime(true);
    for ($i = 0; $i < $each; $i++) {
        try {
            $service->adjust((int) $o['batch'], $o['mode'] === 'wasted'
                ? ['operation' => 'wasted', 'quantity' => 1, 'wastage_reason' => 'Quality Defect', 'logged_by' => 'concurrency-test']
                : ['operation' => 'sold', 'quantity' => 1]);
        } catch (Throwable $e) { $errors[] = substr($e->getMessage(), 0, 160); }
    }
    echo json_encode(['mode' => $o['mode'], 'started' => $started, 'ended' => microtime(true), 'errors' => $errors]), "\n";
    return 0;
}

function parent_run(array $o): int
{
    $workers = max(2, (int) ($o['workers'] ?? 8)); $each = max(1, (int) ($o['each'] ?? 3));
    $db = Illuminate\Support\Facades\DB::connection();
    echo 'Database: '.$db->getDriverName().' / '.$db->getDatabaseName()."\n";
    if (! isset($o['yes'])) { echo "Refusing to create the temporary CONCURRENCY-TEST batch without --yes.\n"; return 1; }
    $cleanup = fn () => $db->table('dessert_batches')->where('item_name', 'CONCURRENCY-TEST')->delete();   // wastage logs go with it (ON DELETE CASCADE)
    register_shutdown_function($cleanup); $cleanup();
    $initial = $workers * $each * 2;
    $id = $db->table('dessert_batches')->insertGetId(['item_name' => 'CONCURRENCY-TEST', 'category' => 'Cake', 'quantity' => $initial,
        'production_date' => date('Y-m-d'), 'expiry_date' => date('Y-m-d', strtotime('+10 days')), 'storage_location' => 'Test', 'status' => 'Fresh']);
    $at = microtime(true) + 3 + $workers * 0.4; $procs = []; $wasted = 0;
    for ($w = 0; $w < $workers; $w++) {
        $mode = $w % 2 === 0 ? 'sold' : 'wasted'; $wasted += $mode === 'wasted' ? 1 : 0;
        $procs[$w] = proc_open([PHP_BINARY, __FILE__, '--child', "--batch=$id", "--at=$at", "--each=$each", "--mode=$mode"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$w]);
    }
    $reports = []; $failed = [];
    foreach ($procs as $w => $p) {
        $out = trim(stream_get_contents($pipes[$w][1])); $err = trim(stream_get_contents($pipes[$w][2]));
        proc_close($p); $r = json_decode($out, true);
        if ($r) { $reports[] = $r; } else { $failed[] = "worker $w: ".($err ?: 'no output'); }
    }
    $quantity = (int) $db->table('dessert_batches')->where('batch_id', $id)->value('quantity');
    $logs = (int) $db->table('wastage_logs')->where('batch_id', $id)->count();
    $cleanup();
    $expected = $initial - $workers * $each; $expectedLogs = $wasted * $each;
    $errors = array_merge($failed, ...array_map(fn ($r) => $r['errors'], $reports ?: [[ 'errors' => [] ]]));
    $starts = array_column($reports, 'started'); $spread = $starts ? (max($starts) - min($starts)) * 1000 : 0;
    $ok = $quantity === $expected && $logs === $expectedLogs && ! $errors;
    echo sprintf("Workers: %d (each makes %d deductions), start spread between workers: %.0f ms\n", $workers, $each, $spread);
    echo "| Initial qty | Expected final qty | Actual final qty | Lost updates | Expected wastage logs | Actual wastage logs | Worker errors | Result |\n|---|---|---|---|---|---|---|---|\n";
    echo sprintf("| %d | %d | %d | %d | %d | %d | %d | %s |\n", $initial, $expected, $quantity, $quantity - $expected, $expectedLogs, $logs, count($errors), $ok ? 'PASS' : 'FAIL');
    foreach (array_unique($errors) as $e) { echo "Error: $e\n"; }
    echo "Temporary CONCURRENCY-TEST batch removed.\n";
    return $ok ? 0 : 1;
}
