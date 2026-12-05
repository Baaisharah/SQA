<?php
// 🧪 Isolated browser fixture router. Never connects to the configured MySQL database.
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server' && ($argv[1] ?? '') !== '--init') {
    fwrite(STDERR, "Use --init or the PHP development server.\n"); exit(1);
}
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    $asset = realpath($root.'/public/'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($asset && str_starts_with($asset, realpath($root.'/public').DIRECTORY_SEPARATOR) && is_file($asset) && pathinfo($asset, PATHINFO_EXTENSION) !== 'php') { return false; }
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$fixture = getenv('SUKA_BROWSER_FIXTURE') ?: 'browser.sqlite';
if (!preg_match('/^browser(?:-[0-9]+)?\.sqlite$/D', $fixture)) { throw new RuntimeException('Invalid browser fixture filename.'); }
$database = storage_path('testing/'.$fixture);
config([
    'app.env' => 'testing', 'app.debug' => false,
    'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'database.default' => 'sqlite', 'database.connections.sqlite.database' => $database,
    'session.cookie' => 'suka_browser_fixture', 'cache.default' => 'array',
]);
if (($argv[1] ?? '') === '--init') {
    if (file_exists($database)) { fwrite(STDERR, "Fixture already exists; refusing to replace it.\n"); exit(1); }
    if (!is_dir(dirname($database))) { mkdir(dirname($database), 0777, true); }
    touch($database);
    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    $db = Illuminate\Support\Facades\DB::class;
    $db::table('suppliers')->insert(['supplier_id' => 41, 'supplier_name' => 'Sweet Supply', 'contact_person' => 'Aisha', 'phone' => '+60-12-555-0101', 'email' => 'aisha@example.com', 'address' => '12 Jalan Pastry']);
    $db::table('raw_materials')->insert(['material_id' => 73, 'material_name' => 'Butter', 'category' => 'Ingredient', 'unit' => 'kg', 'quantity_in_stock' => 5.25, 'reorder_level' => 6, 'supplier_id' => 41]);
    foreach ([105,106,107] as $id) { $db::table('purchase_orders')->insert(['order_id' => $id, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 3.25, 'order_status' => 'Pending', 'order_date' => date('Y-m-d')]); }
    $db::table('dessert_batches')->insert(['batch_id' => 29, 'item_name' => 'Choco Jars', 'category' => 'Choco Jar', 'quantity' => 10, 'production_date' => date('Y-m-d'), 'expiry_date' => date('Y-m-d', strtotime('+4 days')), 'storage_location' => 'Chiller A', 'status' => 'Fresh']);
    echo "Created isolated browser fixture: storage/testing/$fixture\n"; exit;
}
$app->handleRequest(Illuminate\Http\Request::capture());
