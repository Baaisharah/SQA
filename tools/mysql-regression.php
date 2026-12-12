<?php
// 🧪 MySQL 8 / InnoDB verification. Only a caller-created temporary instance is permitted (tools/mysql-smoke.cjs creates one).
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrderStatusHistory;
use App\Modules\Module3RawMaterials\Services\RawMaterialService;

// No mode (parent, worker or lock holder) may use the normal MySQL service port: these tests write and delete data.
if ((int) ($argv[1] ?? 0) === 3306) { throw new RuntimeException('Refusing port 3306: destructive tests only run on a temporary instance.'); }

// Once Laravel is booted its console handler prints an uncaught exception but leaves the exit status at 0, so a failed check
// would look like a pass to tools/mysql-smoke.cjs. This handler (installed after every bootstrap) makes every failure exit 1.
function exitNonZeroOnFailure(): void { set_exception_handler(function (Throwable $e) { fwrite(STDERR, 'FAIL '.$e->getMessage()."\n".$e->getTraceAsString()."\n"); exit(1); }); }

// Concurrency worker: waits for a shared start time, then submits the same token as its sibling process.
if (($argv[2] ?? '') === 'worker') {
    $app = require dirname(__DIR__).'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); exitNonZeroOnFailure();
    config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1', 'database.connections.mysql.port' => (int) $argv[1], 'database.connections.mysql.database' => 'suka_dessert_inventory', 'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => '']);
    DB::purge('mysql'); DB::connection()->getPdo();
    while (microtime(true) < (float) $argv[5]) { usleep(200); }
    $order = app(PurchaseOrderService::class)->create(['submission_token' => $argv[3], 'supplier_id' => (int) $argv[4], 'material_id' => (int) $argv[6], 'quantity_ordered' => '1.50']);
    echo 'ORDER '.$order->order_id."\n"; exit(0);
}
// Lock holder: takes an exclusive row lock, tells the parent, keeps it for N seconds, then commits.
if (($argv[2] ?? '') === 'holder') {
    $pdo = new PDO("mysql:host=127.0.0.1;port={$argv[1]};dbname=suka_dessert_inventory", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->beginTransaction(); $pdo->query('SELECT * FROM '.$argv[3].' WHERE '.$argv[4].' = '.(int) $argv[5].' FOR UPDATE')->fetchAll();
    echo "LOCKED\n"; usleep((int) ((float) $argv[6] * 1000000)); $pdo->commit(); exit(0);
}
$port = filter_var($argv[1] ?? '', FILTER_VALIDATE_INT);
if (!$port || $port === 3306 || $port < 1024 || $port > 65535) { throw new RuntimeException('A separate temporary database port is required.'); }
$pdo = new PDO("mysql:host=127.0.0.1;port=$port;dbname=mysql", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
if (!str_starts_with($version, '8.') || stripos($version, 'mariadb') !== false) { throw new RuntimeException("Genuine MySQL 8 is required, found $version"); }
$actual = str_replace('\\', '/', strtolower($pdo->query('SELECT @@datadir')->fetchColumn()));
$allowed = str_replace('\\', '/', strtolower(dirname(__DIR__).'/storage/testing/mysql-'));
if (!str_starts_with($actual, $allowed)) { throw new RuntimeException('Refusing a MySQL instance outside storage/testing/mysql-*'); }
if ($pdo->query("SHOW DATABASES LIKE 'suka_dessert_inventory'")->fetchColumn()) { throw new RuntimeException('Refusing to replace an existing database.'); }
$pdo->exec(file_get_contents(dirname(__DIR__).'/suka_dessert_inventory.sql'));
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); exitNonZeroOnFailure();
config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1', 'database.connections.mysql.port' => $port, 'database.connections.mysql.database' => 'suka_dessert_inventory', 'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => '']);
DB::purge('mysql');
// The Laravel connection (not only the PDO above) must be the temporary instance before anything is written or migrated.
$connected = DB::selectOne('SELECT @@port AS port, @@datadir AS datadir');
if ((int) $connected->port !== $port || !str_starts_with(str_replace('\\', '/', strtolower($connected->datadir)), $allowed)) { throw new RuntimeException('Refusing: the Laravel connection is not the temporary test instance'); }
function verify(bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } echo "PASS $message\n"; }
$tables = ['suppliers' => 'supplier_id', 'raw_materials' => 'material_id', 'purchase_orders' => 'order_id', 'dessert_batches' => 'batch_id', 'wastage_logs' => 'log_id'];
$snapshots = [];
$legacyRows = fn (string $table, string $id) => DB::table($table)->orderBy($id)->get()->map(fn ($row) => array_diff_key((array) $row, ['unit_snapshot' => 1, 'submission_token' => 1]))->toJson();   // the Phase 2 migration only ADDS two nullable columns
foreach ($tables as $table => $id) { $snapshots[$table] = $legacyRows($table, $id); }
verify(Artisan::call('migrate', ['--force' => true]) === 0, 'Migrations adopt actual legacy MySQL schema');
foreach ($tables as $table => $id) { verify($snapshots[$table] === $legacyRows($table, $id), "Existing $table rows and IDs unchanged"); }
verify(DB::table('purchase_order_status_history')->count() === 4, 'Four legacy POs receive labelled history baselines');
foreach ([['suppliers', 'supplier_id', 1], ['raw_materials', 'material_id', 1]] as [$table, $column, $id]) {
    try { DB::table($table)->where($column, $id)->delete(); throw new RuntimeException('Expected restrictive foreign key'); }
    catch (Illuminate\Database\QueryException $e) { verify((int) $e->errorInfo[1] === 1451, "MySQL restricts $table deletion without history cascade"); }
}
$stock = DB::table('raw_materials')->where('material_id', 2)->value('quantity_in_stock');
app(PurchaseOrderService::class)->receive(2, 'InnoDB receiving regression');
verify(DB::table('purchase_orders')->where('order_id', 2)->value('order_status') === 'Received', 'PO receiving persists on MySQL');
verify(DB::table('raw_materials')->where('material_id', 2)->value('quantity_in_stock') === $stock, 'MySQL receiving leaves material stock unchanged');
try { app(PurchaseOrderService::class)->cancel(2, 'Replay attempt'); throw new RuntimeException('Expected final-state rejection'); }
catch (Illuminate\Validation\ValidationException) { echo "PASS MySQL final state rejects subsequent transitions\n"; }
$supplierOfMaterial2 = (int) DB::table('raw_materials')->where('material_id', 2)->value('supplier_id');
$order = app(PurchaseOrderService::class)->create(['submission_token' => (string) Illuminate\Support\Str::uuid(), 'supplier_id' => $supplierOfMaterial2, 'material_id' => 2, 'quantity_ordered' => '1.25']);
verify($order->unit_snapshot === DB::table('raw_materials')->where('material_id', 2)->value('unit') && substr((string) $order->order_date, 0, 10) === date('Y-m-d'), 'MySQL create captures the unit snapshot and today\'s date on the server');
PurchaseOrderStatusHistory::creating(fn () => throw new RuntimeException('Simulated audit failure'));
try { app(PurchaseOrderService::class)->void($order->order_id, 'Created by mistake'); throw new RuntimeException('Expected audit failure'); }
catch (RuntimeException $e) { verify($e->getMessage() === 'Simulated audit failure', 'MySQL audit failure propagated to service caller'); }
finally { PurchaseOrderStatusHistory::flushEventListeners(); }
verify(DB::table('purchase_orders')->where('order_id', $order->order_id)->value('order_status') === 'Pending', 'InnoDB rolls back status when history insert fails');

// Verify that the repository's lock blocks a second physical connection.
$other = new PDO("mysql:host=127.0.0.1;port=$port;dbname=suka_dessert_inventory", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$other->exec('SET SESSION innodb_lock_wait_timeout = 1');
DB::beginTransaction();
try {
    app(PurchaseOrderRepository::class)->find($order->order_id, true);
    $other->beginTransaction();
    try { $other->exec('UPDATE purchase_orders SET order_status = \'Voided\' WHERE order_id = '.(int) $order->order_id); throw new RuntimeException('Expected row-lock timeout'); }
    catch (PDOException $e) { verify((int) $e->errorInfo[1] === 1205, 'lockForUpdate blocks competing InnoDB writer'); }
    finally { if ($other->inTransaction()) { $other->rollBack(); } }
} finally { DB::rollBack(); }
// Idempotency under real concurrency: two simultaneous requests with the SAME token create exactly one order.
$token = (string) Illuminate\Support\Str::uuid(); $start = microtime(true) + 2.0; $procs = [];
for ($i = 0; $i < 4; $i++) {
    $procs[] = proc_open([PHP_BINARY, __FILE__, (string) $port, 'worker', $token, (string) $supplierOfMaterial2, (string) $start, '2'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
}
$ids = []; foreach ($procs as $i => $proc) { $out = stream_get_contents($pipes[$i][1]); $err = stream_get_contents($pipes[$i][2]); $code = proc_close($proc); verify($code === 0, "Concurrent worker $i finished without error".($code === 0 ? '' : ": $err")); preg_match('/ORDER (\d+)/', $out, $m); $ids[] = (int) ($m[1] ?? 0); }
verify(count(array_unique($ids)) === 1 && $ids[0] > 0, 'All 4 simultaneous submissions return the same order id');
verify(DB::table('purchase_orders')->where('submission_token', $token)->count() === 1, 'InnoDB UNIQUE token leaves exactly one order for 4 concurrent submissions');
verify(DB::table('purchase_order_status_history')->where('order_id', $ids[0])->count() === 1, 'Exactly one initial history row for the concurrent order');
// Different tokens, same content: intentionally repeated orders are all created.
foreach ([1, 2] as $_) { app(PurchaseOrderService::class)->create(['submission_token' => (string) Illuminate\Support\Str::uuid(), 'supplier_id' => $supplierOfMaterial2, 'material_id' => 2, 'quantity_ordered' => '1.50']); }
verify(DB::table('purchase_orders')->where('supplier_id', $supplierOfMaterial2)->where('material_id', 2)->where('quantity_ordered', '1.50')->count() === 3, 'Identical orders with new tokens are all allowed');
// Unit-snapshot shared lock: a competing unit change waits until the creating transaction commits.
$other->exec('SET SESSION innodb_lock_wait_timeout = 1');
DB::beginTransaction();
try {
    app(App\Modules\Module1SupplierOrders\Repositories\SupplierRepository::class)->findMaterial($supplierOfMaterial2, 2, true);
    try { $other->exec("UPDATE raw_materials SET unit = 'changed' WHERE material_id = 2"); throw new RuntimeException('Expected unit-change lock timeout'); }
    catch (PDOException $e) { verify((int) $e->errorInfo[1] === 1205, 'Shared lock keeps the material unit stable while an order is created'); }
} finally { DB::rollBack(); }
app(RawMaterialService::class)->adjust(2, ['direction' => 'received', 'adjustment' => '0.25']);
verify(DB::table('raw_materials')->where('material_id', 2)->value('quantity_in_stock') === '18.75', 'Manual Module 3 stock adjustment works on MySQL');

// Transient concurrency failures on real InnoDB: a competing connection holds the row lock, so each attempt ends in a
// lock-wait timeout (error 1205, one of the failures Laravel treats as retryable). Total attempts must never exceed three.
$holdLock = function (string $table, string $column, int $id, float $seconds) use ($port) {
    $proc = proc_open([PHP_BINARY, __FILE__, (string) $port, 'holder', $table, $column, (string) $id, (string) $seconds], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (trim((string) fgets($pipes[1])) !== 'LOCKED') { throw new RuntimeException('Lock holder failed: '.stream_get_contents($pipes[2])); }
    return [$proc, $pipes];
};
$release = function ($held) { proc_terminate($held[0]); stream_get_contents($held[1][1]); proc_close($held[0]); };   // closing the holder's connection rolls its transaction back
DB::statement('SET SESSION innodb_lock_wait_timeout = 1');
$pending = app(PurchaseOrderService::class)->create(['submission_token' => (string) Illuminate\Support\Str::uuid(), 'supplier_id' => $supplierOfMaterial2, 'material_id' => 2, 'quantity_ordered' => '2.00'])->order_id;
$historyRows = fn (int $id) => DB::table('purchase_order_status_history')->where('order_id', $id)->count();
// (a) lock outlives all three attempts -> friendly error, nothing written, exactly three attempts are made.
$lockAttempts = 0; DB::beforeExecuting(function ($sql) use (&$lockAttempts) { if (str_contains($sql, 'for update') || str_contains($sql, 'lock in share mode')) { $lockAttempts++; } });
$held = $holdLock('purchase_orders', 'order_id', $pending, 60.0); $before = $historyRows($pending); $lockAttempts = 0;
try { app(PurchaseOrderService::class)->receive($pending, 'retry test'); throw new RuntimeException('Expected exhausted retries'); }
catch (Illuminate\Validation\ValidationException $e) { verify(isset($e->errors()['database_busy']), 'Exhausted retries give the friendly "system is busy" error'); }
verify($lockAttempts === 3, 'Exactly three lock-wait attempts were made on a real InnoDB lock (never more)');
$release($held);
verify(DB::table('purchase_orders')->where('order_id', $pending)->value('order_status') === 'Pending' && $historyRows($pending) === $before, 'Exhausted retries wrote no status change and no history row');
// (b) lock released as the second attempt begins (the first attempt has timed out) -> the second attempt succeeds; one status change, one history row.
// The holder is released from a statement hook instead of after a fixed delay: InnoDB's lock-wait sweeper runs once a second, so a "1 second" timeout
// fires anywhere between 1 and 2 s and no fixed hold time can reliably separate the first attempt from the second.
$releaseOnAttempt = null; $heldRef = null;
DB::beforeExecuting(function ($sql) use (&$lockAttempts, &$releaseOnAttempt, &$heldRef, $release) {
    if ($heldRef !== null && $releaseOnAttempt !== null && $lockAttempts >= $releaseOnAttempt && (str_contains($sql, 'for update') || str_contains($sql, 'lock in share mode'))) { $toRelease = $heldRef; $heldRef = null; $release($toRelease); }
});
$releaseDuring = function (callable $operation, array $held) use (&$heldRef, &$releaseOnAttempt, $release) {   // runs $operation; frees the holder when the 2nd locking attempt starts (or afterwards if it never does)
    $heldRef = $held; $releaseOnAttempt = 2;
    try { return $operation(); } finally { if ($heldRef !== null) { $toRelease = $heldRef; $heldRef = null; $release($toRelease); } $releaseOnAttempt = null; }
};
$held = $holdLock('purchase_orders', 'order_id', $pending, 60.0); $lockAttempts = 0;
$releaseDuring(fn () => app(PurchaseOrderService::class)->receive($pending, 'retry test'), $held);
verify($lockAttempts === 2, 'The transition failed once on the lock, was rolled back and retried');
verify(DB::table('purchase_orders')->where('order_id', $pending)->value('order_status') === 'Received' && $historyRows($pending) === $before + 1, 'A retried transition succeeds once: one status change and one history row');
// (c) creation: the material row is locked exclusively, so the creating transaction (shared lock) times out and retries.
$token = (string) Illuminate\Support\Str::uuid(); $count = DB::table('purchase_orders')->count();
$held = $holdLock('raw_materials', 'material_id', 2, 60.0); $lockAttempts = 0;
try { app(PurchaseOrderService::class)->create(['submission_token' => $token, 'supplier_id' => $supplierOfMaterial2, 'material_id' => 2, 'quantity_ordered' => '1.00']); throw new RuntimeException('Expected exhausted retries'); }
catch (Illuminate\Validation\ValidationException $e) { verify(isset($e->errors()['database_busy']), 'Create: exhausted retries give the friendly error'); }
$release($held); verify($lockAttempts === 3, 'Create: exactly three attempts');
verify(DB::table('purchase_orders')->count() === $count && DB::table('purchase_orders')->where('submission_token', $token)->doesntExist(), 'Create: exhausted retries leave no order');
$held = $holdLock('raw_materials', 'material_id', 2, 60.0); $lockAttempts = 0;
$created = $releaseDuring(fn () => app(PurchaseOrderService::class)->create(['submission_token' => $token, 'supplier_id' => $supplierOfMaterial2, 'material_id' => 2, 'quantity_ordered' => '1.00']), $held);
verify(DB::table('purchase_orders')->where('submission_token', $token)->count() === 1 && $historyRows($created->order_id) === 1, 'Create: a retried submission makes exactly one order and one history row'); verify($lockAttempts >= 2, 'Create: the first attempt timed out and was retried');
$again = app(PurchaseOrderService::class)->create(['submission_token' => $token, 'supplier_id' => $supplierOfMaterial2, 'material_id' => 2, 'quantity_ordered' => '1.00']);
verify($again->order_id === $created->order_id && DB::table('purchase_orders')->where('submission_token', $token)->count() === 1, 'Create: repeating the retried token returns the same order');
DB::statement('SET SESSION innodb_lock_wait_timeout = 50');
$suppliers = []; $orders = [];
for ($i = 1; $i <= 500; $i++) {
    $suppliers[] = ['supplier_id' => 1000 + $i, 'supplier_name' => "Capacity $i", 'contact_person' => 'QA', 'phone' => '+60125550101', 'email' => "qa$i@example.com", 'address' => 'QA'];
    $orders[] = ['order_id' => 1000 + $i, 'supplier_id' => 1000 + $i, 'material_id' => 2, 'quantity_ordered' => 1, 'order_status' => 'Pending', 'order_date' => date('Y-m-d')];
}
DB::table('suppliers')->insert($suppliers); DB::table('purchase_orders')->insert($orders);
$page = app(PurchaseOrderRepository::class)->listing(['q' => 'Capacity']);
verify($page->total() === 500 && count($page->items()) === 20, 'MySQL filters and paginates 500 suppliers and POs');
echo 'Temporary server version: '.DB::selectOne('SELECT VERSION() AS version')->version."\n";
