<?php
// Capacity test data for the QAD scenarios (Module 1 CAP-01/CAP-02 and Module 3 Time Behaviour scenario 3).
//   php tools/capacity-data.php                 -> report only (changes nothing)
//   php tools/capacity-data.php --seed --yes    -> add 500 suppliers, 500 raw materials and 500 purchase orders (all labelled "Capacity Test")
//   php tools/capacity-data.php --remove --yes  -> remove every row this script added
// Every row is labelled, the seed is idempotent (running it twice adds nothing) and everything runs in one transaction.

use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$args = array_slice($argv, 1);
$seed = in_array('--seed', $args, true);
$remove = in_array('--remove', $args, true);
$yes = in_array('--yes', $args, true);
$N = 500;
$EMAIL = 'cap-test-%03d@example.test';
$SUP = 'Capacity Test Supplier %03d';
$MAT = 'Capacity Test Raw Material %03d';

function report(): void
{
    $db = DB::connection()->getDatabaseName();
    echo "Database: " . DB::connection()->getDriverName() . " / $db\n\n";
    echo "| Table | Rows | Labelled capacity rows |\n|---|---|---|\n";
    $rows = [
        ['suppliers', DB::table('suppliers')->count(), DB::table('suppliers')->where('supplier_name', 'like', 'Capacity Test Supplier%')->count()],
        ['raw_materials', DB::table('raw_materials')->count(), DB::table('raw_materials')->where('material_name', 'like', 'Capacity Test%')->count()],
        ['purchase_orders', DB::table('purchase_orders')->count(), DB::table('purchase_orders')->join('suppliers', 'suppliers.supplier_id', '=', 'purchase_orders.supplier_id')->where('suppliers.supplier_name', 'like', 'Capacity Test Supplier%')->count()],
        ['purchase_order_status_history', DB::table('purchase_order_status_history')->count(), '-'],
        ['dessert_batches', DB::table('dessert_batches')->count(), '-'],
        ['wastage_logs', DB::table('wastage_logs')->count(), '-'],
    ];
    foreach ($rows as $r) { echo "| {$r[0]} | {$r[1]} | {$r[2]} |\n"; }

    echo "\nIndexes:\n";
    foreach (['purchase_orders', 'raw_materials', 'dessert_batches', 'wastage_logs', 'purchase_order_status_history'] as $t) {
        $idx = DB::select("SELECT index_name, GROUP_CONCAT(column_name ORDER BY seq_in_index) cols FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? GROUP BY index_name", [$t]);
        echo "  $t: " . implode('; ', array_map(fn ($i) => $i->index_name . '(' . $i->cols . ')', $idx)) . "\n";
    }
    echo "\nForeign keys:\n";
    $fks = DB::select("SELECT table_name, constraint_name, referenced_table_name, delete_rule FROM information_schema.referential_constraints WHERE constraint_schema = DATABASE() ORDER BY table_name");
    foreach ($fks as $f) { echo "  {$f->table_name}.{$f->constraint_name} -> {$f->referenced_table_name} ON DELETE {$f->delete_rule}\n"; }
    echo "\nEngines: ";
    $eng = DB::select("SELECT table_name, engine FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('suppliers','raw_materials','purchase_orders','dessert_batches','wastage_logs','purchase_order_status_history')");
    echo implode(', ', array_map(fn ($e) => "{$e->table_name}={$e->engine}", $eng)) . "\n";
    echo "\nPO status mix: ";
    echo implode(', ', array_map(fn ($s) => "{$s->order_status}={$s->c}", DB::select("SELECT order_status, COUNT(*) c FROM purchase_orders GROUP BY order_status"))) . "\n";
}


function timing(): void
{
    echo "\nListing checks (repository calls, median of 5 runs):\n| Check | Rows on page | Total matches | Median ms |\n|---|---|---|---|\n";
    $po = app(App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository::class);
    $rm = app(App\Modules\Module3RawMaterials\Repositories\RawMaterialRepository::class);
    $checks = [
        'M1 CAP-01 Order Tracking page 1' => fn () => $po->listing([]),
        'M1 CAP-02 filter status=Pending' => fn () => $po->listing(['status' => 'Pending']),
        'M1 CAP-02 search supplier name' => fn () => $po->listing(['q' => 'Capacity Test Supplier 250']),
        'M1 CAP-02 search material name' => fn () => $po->listing(['q' => 'Raw Material 499']),
        'M3 TB-1/3 material list page 1' => fn () => $rm->listing('', '', ''),
        'M3 TB-2 search name' => fn () => $rm->listing('Raw Material 123', '', ''),
        'M3 TB-2 filter Packaging + Low Stock' => fn () => $rm->listing('', 'Packaging', 'Low Stock'),
    ];
    foreach ($checks as $label => $fn) {
        $t = []; $r = null;
        for ($k = 0; $k < 5; $k++) { $s = hrtime(true); $r = $fn(); $t[] = (hrtime(true) - $s) / 1e6; }
        sort($t);
        printf("| %s | %d | %d | %.1f |\n", $label, count($r->items()), $r->total(), $t[2]);
    }
}

if (($seed || $remove) && !$yes) { fwrite(STDERR, "Add --yes to change the database.\n"); exit(1); }

if ($seed) {
    DB::transaction(function () use ($N, $EMAIL, $SUP, $MAT) {
        $statuses = ['Pending', 'Received', 'Pending', 'Cancelled', 'Received', 'Voided'];
        $added = [0, 0, 0];
        for ($i = 1; $i <= $N; $i++) {
            $email = sprintf($EMAIL, $i);
            $sid = DB::table('suppliers')->where('email', $email)->value('supplier_id');
            if (!$sid) {
                $sid = DB::table('suppliers')->insertGetId([
                    'supplier_name' => sprintf($SUP, $i), 'contact_person' => "Test Contact $i",
                    'phone' => sprintf('+60-10-%04d', $i), 'email' => $email, 'address' => "Capacity Test Address $i",
                ]);
                $added[0]++;
            }
            $name = sprintf($MAT, $i);
            $mid = DB::table('raw_materials')->where('material_name', $name)->where('supplier_id', $sid)->value('material_id');
            if (!$mid) {
                $ingredient = $i % 2 === 1;
                $mid = DB::table('raw_materials')->insertGetId([
                    'material_name' => $name, 'category' => $ingredient ? 'Ingredient' : 'Packaging',
                    'unit' => $ingredient ? 'kg' : 'pieces', 'quantity_in_stock' => 20 + ($i % 80),
                    'reorder_level' => 10, 'supplier_id' => $sid,
                ]);
                $added[1]++;
            }
            if (!DB::table('purchase_orders')->where('supplier_id', $sid)->exists()) {
                $status = $statuses[$i % count($statuses)];
                $date = now()->subDays($i % 365)->toDateString();
                $po = [
                    'supplier_id' => $sid, 'material_id' => $mid, 'quantity_ordered' => 10 + ($i % 90),
                    'order_status' => $status, 'order_date' => $date, 'remarks' => 'Capacity test order',
                ];
                if (DB::getSchemaBuilder()->hasColumn('purchase_orders', 'unit_snapshot')) { $po['unit_snapshot'] = $i % 2 === 1 ? 'kg' : 'pieces'; }
                $oid = DB::table('purchase_orders')->insertGetId($po);
                $created = $date . ' 09:00:00';
                DB::table('purchase_order_status_history')->insert(['order_id' => $oid, 'from_status' => null, 'to_status' => 'Pending', 'remarks' => 'Purchase order created.', 'changed_at' => $created]);
                if ($status !== 'Pending') {
                    DB::table('purchase_order_status_history')->insert(['order_id' => $oid, 'from_status' => 'Pending', 'to_status' => $status, 'remarks' => $status === 'Received' ? null : 'Capacity test reason', 'changed_at' => $date . ' 15:00:00']);
                }
                $added[2]++;
            }
        }
        echo "Added: {$added[0]} suppliers, {$added[1]} raw materials, {$added[2]} purchase orders (with status history).\n\n";
    });
}

if ($remove) {
    DB::transaction(function () {
        $sids = DB::table('suppliers')->where('email', 'like', 'cap-test-%@example.test')->pluck('supplier_id');
        $oids = DB::table('purchase_orders')->whereIn('supplier_id', $sids)->pluck('order_id');
        $h = DB::table('purchase_order_status_history')->whereIn('order_id', $oids)->delete();
        $o = DB::table('purchase_orders')->whereIn('order_id', $oids)->delete();
        $m = DB::table('raw_materials')->whereIn('supplier_id', $sids)->delete();
        $s = DB::table('suppliers')->whereIn('supplier_id', $sids)->delete();
        echo "Removed: $s suppliers, $m raw materials, $o purchase orders, $h history rows.\n\n";
    });
}

report();
timing();
