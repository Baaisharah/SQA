<?php
// 🧪 MySQL/InnoDB verification. Only a caller-created temporary instance is permitted.
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrderStatusHistory;
use App\Modules\Module3RawMaterials\Services\RawMaterialService;

$port = filter_var($argv[1] ?? '', FILTER_VALIDATE_INT);
if (!$port || $port === 3306 || $port < 1024 || $port > 65535) { throw new RuntimeException('A separate temporary database port is required.'); }
$pdo = new PDO("mysql:host=127.0.0.1;port=$port;dbname=mysql", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$actual = str_replace('\\', '/', strtolower($pdo->query('SELECT @@datadir')->fetchColumn()));
$allowed = str_replace('\\', '/', strtolower(dirname(__DIR__).'/storage/testing/mysql-'));
if (!str_starts_with($actual, $allowed)) { throw new RuntimeException('Refusing a MySQL instance outside storage/testing/mysql-*'); }
if ($pdo->query("SHOW DATABASES LIKE 'suka_dessert_inventory'")->fetchColumn()) { throw new RuntimeException('Refusing to replace an existing database.'); }
$pdo->exec(file_get_contents(dirname(__DIR__).'/suka_dessert_inventory.sql'));
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1', 'database.connections.mysql.port' => $port, 'database.connections.mysql.database' => 'suka_dessert_inventory', 'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => '']);
DB::purge('mysql');
function verify(bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } echo "PASS $message\n"; }
$tables = ['suppliers' => 'supplier_id', 'raw_materials' => 'material_id', 'purchase_orders' => 'order_id', 'dessert_batches' => 'batch_id', 'wastage_logs' => 'log_id'];
$snapshots = [];
foreach ($tables as $table => $id) { $snapshots[$table] = DB::table($table)->orderBy($id)->get()->toJson(); }
verify(Artisan::call('migrate', ['--force' => true]) === 0, 'Migrations adopt actual legacy MySQL schema');
foreach ($tables as $table => $id) { verify($snapshots[$table] === DB::table($table)->orderBy($id)->get()->toJson(), "Existing $table rows and IDs unchanged"); }
verify(DB::table('purchase_order_status_history')->count() === 4, 'Four legacy POs receive labelled history baselines');
foreach ([['suppliers', 'supplier_id', 1], ['raw_materials', 'material_id', 1]] as [$table, $column, $id]) {
    try { DB::table($table)->where($column, $id)->delete(); throw new RuntimeException('Expected restrictive foreign key'); }
    catch (Illuminate\Database\QueryException $e) { verify((int) $e->errorInfo[1] === 1451, "MySQL restricts $table deletion without history cascade"); }
}
$stock = DB::table('raw_materials')->where('material_id', 2)->value('quantity_in_stock');
app(PurchaseOrderService::class)->receive(2, 'InnoDB receiving regression');
verify(DB::table('purchase_orders')->where('order_id', 2)->value('order_status') === 'Received', 'PO receiving persists on MySQL');
verify(DB::table('raw_materials')->where('material_id', 2)->value('quantity_in_stock') === $stock, 'MySQL receiving leaves material stock unchanged');
try { app(PurchaseOrderService::class)->cancel(2); throw new RuntimeException('Expected final-state rejection'); }
catch (Illuminate\Validation\ValidationException) { echo "PASS MySQL final state rejects subsequent transitions\n"; }
$order = app(PurchaseOrderService::class)->create(['supplier_id' => 2, 'material_id' => 2, 'quantity_ordered' => '1.25', 'order_date' => date('Y-m-d')]);
PurchaseOrderStatusHistory::creating(fn () => throw new RuntimeException('Simulated audit failure'));
try { app(PurchaseOrderService::class)->void($order->order_id); throw new RuntimeException('Expected audit failure'); }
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
app(RawMaterialService::class)->adjust(2, ['direction' => 'received', 'adjustment' => '0.25']);
verify(DB::table('raw_materials')->where('material_id', 2)->value('quantity_in_stock') === '18.75', 'Manual Module 3 stock adjustment works on MySQL');

$suppliers = []; $orders = [];
for ($i = 1; $i <= 500; $i++) {
    $suppliers[] = ['supplier_id' => 1000 + $i, 'supplier_name' => "Capacity $i", 'contact_person' => 'QA', 'phone' => '+60125550101', 'email' => "qa$i@example.com", 'address' => 'QA'];
    $orders[] = ['order_id' => 1000 + $i, 'supplier_id' => 1000 + $i, 'material_id' => 2, 'quantity_ordered' => 1, 'order_status' => 'Pending', 'order_date' => date('Y-m-d')];
}
DB::table('suppliers')->insert($suppliers); DB::table('purchase_orders')->insert($orders);
$page = app(PurchaseOrderRepository::class)->listing('Capacity');
verify($page->total() === 500 && count($page->items()) === 20, 'MySQL filters and paginates 500 suppliers and POs');
echo 'Temporary server version: '.DB::selectOne('SELECT VERSION() AS version')->version."\n";
