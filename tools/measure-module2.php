<?php
/**
 * Module 2 measurement (quality scenario 3A): peak PHP memory and server time of GET /module2/batches.
 * Every run uses a fresh PHP process (like a real request) and is signed in as the first admin user.
 *
 * Usage (from the project folder):
 *   php tools/measure-module2.php                      measure the current data
 *   php tools/measure-module2.php --rows=500 --yes     add 500 temporary LOADTEST- batches, measure, then remove them
 *   php tools/measure-module2.php --runs=10
 *
 * Only rows named LOADTEST-... are ever added or removed. Run it on your development database.
 */
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$options = getopt('', ['runs::', 'rows::', 'yes', 'child']);

if (isset($options['child'])) { exit(child($app)); }
exit(parent_run($app, $options));

function child($app): int
{
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $request = Illuminate\Http\Request::create('/module2/batches', 'GET');
    $app->instance('request', $request);
    $kernel->bootstrap();
    $user = App\Shared\Models\User::where('role', 'admin')->first();
    if (! $user) { fwrite(STDERR, "No admin user. Run: php artisan suka:create-user you@example.test --role=admin\n"); return 2; }
    $app->make('auth')->guard('web')->setUser($user);
    $start = hrtime(true);
    $response = $kernel->handle($request);
    $ms = (hrtime(true) - $start) / 1e6;
    echo json_encode(['status' => $response->getStatusCode(), 'ms' => round($ms, 1), 'peak_mb' => round(memory_get_peak_usage(false) / 1048576, 2)]), "\n";
    return $response->getStatusCode() === 200 ? 0 : 1;
}

function parent_run($app, array $options): int
{
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $runs = max(1, (int) ($options['runs'] ?? 5)); $rows = max(0, (int) ($options['rows'] ?? 0));
    $db = Illuminate\Support\Facades\DB::connection();
    echo "Database: ".$db->getDriverName().' / '.$db->getDatabaseName()."\n";
    if ($rows > 0 && ! isset($options['yes'])) {
        echo "Refusing to add $rows temporary rows without --yes (they are removed again at the end).\n"; return 1;
    }
    $cleanup = fn () => $db->table('dessert_batches')->where('item_name', 'like', 'LOADTEST-%')->delete();
    register_shutdown_function($cleanup);
    $cleanup();
    if ($rows > 0) {
        $batch = [];
        for ($i = 1; $i <= $rows; $i++) {
            $batch[] = ['item_name' => 'LOADTEST-'.$i, 'category' => ['Cake', 'Brownie', 'Choco Jar', 'Cookie'][$i % 4], 'quantity' => 10 + $i % 40,
                'production_date' => date('Y-m-d', strtotime('-2 days')), 'expiry_date' => date('Y-m-d', strtotime('+'.($i % 12 - 2).' days')),
                'storage_location' => 'Chiller '.chr(65 + $i % 4), 'status' => 'Fresh'];
        }
        foreach (array_chunk($batch, 200) as $chunk) { $db->table('dessert_batches')->insert($chunk); }
    }
    $total = $db->table('dessert_batches')->count();
    echo "Batches in table during measurement: $total\n";
    $results = [];
    for ($i = 0; $i <= $runs; $i++) {   // run 0 is a warm-up (views get compiled) and is not counted
        $process = proc_open([PHP_BINARY, __FILE__, '--child'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $out = trim(stream_get_contents($pipes[1])); $err = trim(stream_get_contents($pipes[2]));
        fclose($pipes[1]); fclose($pipes[2]); proc_close($process);
        $row = json_decode($out, true);
        if (! $row || $row['status'] !== 200) { echo "Run $i failed: ".($err ?: $out)."\n"; $cleanup(); return 1; }
        if ($i > 0) { $results[] = $row; echo sprintf("Run %d: status %d, %.1f ms, peak %.2f MB\n", $i, $row['status'], $row['ms'], $row['peak_mb']); }
    }
    $cleanup();
    $ms = array_column($results, 'ms'); $mb = array_column($results, 'peak_mb'); sort($ms); sort($mb);
    $median = fn (array $a) => $a[intdiv(count($a), 2)];
    echo "\n| Batches | Runs | Peak memory median (MB) | Peak memory max (MB) | Time median (ms) | Time max (ms) |\n|---|---|---|---|---|---|\n";
    echo sprintf("| %d | %d | %.2f | %.2f | %.1f | %.1f |\n", $total, $runs, $median($mb), max($mb), $median($ms), max($ms));
    echo "\nTemporary LOADTEST- rows removed. PHP ".PHP_VERSION.', '.PHP_OS_FAMILY."\n";
    return 0;
}
