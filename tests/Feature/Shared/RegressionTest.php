<?php
namespace Tests\Feature\Shared;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Modules\Module1SupplierOrders\Models\Supplier;
use App\Modules\Module3RawMaterials\Models\RawMaterial;
// 🧪 Shared regression — all screens, CSRF, relationships and database safety.
class RegressionTest extends TestCase
{
    public function test_every_original_screen_renders_preserved_navigation_and_modals(): void
    {
        $this->fixtures();
        foreach (['dashboard', 'module1.suppliers.index', 'module1.purchase-orders.create', 'module1.purchase-orders.index', 'module2.batches.index', 'module3.materials.index', 'module3.materials.create', 'module3.materials.adjustments'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('Suka Dessert')->assertSee('sukadessertlogo.jpg')->assertSee('module2/batches');
        }
        $this->get(route('module1.suppliers.index'))->assertSee('supplierModal');
        // The receiving workflow now lives in Order Tracking (see Module1/NavigationLayoutTest).
        $this->get(route('module1.purchase-orders.index'))->assertSee('Butter')->assertSee('Receive order');
        $this->get(route('module3.materials.adjustments'))->assertSee('Butter')->assertSee('Reorder alerts');
    }
    public function test_original_bookmarks_redirect_and_legacy_posts_are_not_executed(): void
    {
        $this->get('/module1_supplier_order.php?tab=create-order')->assertRedirect(route('module1.purchase-orders.create'));
        $this->get('/module3_ingredient_raw.php?tab=adjustments')->assertRedirect(route('module3.materials.adjustments'));
        $this->post('/module1_supplier_order.php', ['action' => 'delete_supplier'])->assertStatus(405);
    }
    public function test_csrf_middleware_rejects_missing_token_outside_test_bypass(): void
    {
        $this->app->instance('env', 'local');
        $this->post(route('module1.suppliers.store'), $this->supplierData())->assertStatus(419);
        $this->post(route('module2.batches.store'), $this->batchData())->assertStatus(419);
        $this->post(route('module3.materials.store'), $this->materialData())->assertStatus(419);
        $this->assertDatabaseCount('suppliers', 0);
    }
    public function test_relationships_use_existing_custom_ids(): void
    {
        $this->fixtures();
        $order = PurchaseOrder::findOrFail(105);
        $this->assertSame(41, $order->supplier->supplier_id); $this->assertSame(73, $order->material->material_id);
        $this->assertSame(41, RawMaterial::findOrFail(73)->supplier->supplier_id);
        $this->assertSame(105, Supplier::findOrFail(41)->purchaseOrders->first()->order_id);
        $this->getJson(route('module1.purchase-orders.show', 105))->assertOk()->assertJsonPath('material_name', 'Butter');
        $this->get(route('module1.purchase-orders.show', 105))->assertOk()->assertSee('Status history')->assertSee('Butter');
    }
    public function test_restricted_database_fk_prevents_history_cascade(): void
    {
        $this->fixtures();
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('raw_materials')->where('material_id', 73)->delete();
    }
    public function test_adoption_keeps_existing_ids_and_backfills_labelled_history_once(): void
    {
        $this->fixtures();
        $baseline = require database_path('migrations/2026_11_16_000001_adopt_inventory_tables.php'); $baseline->up();
        $history = require database_path('migrations/2026_11_16_000002_preserve_purchase_order_history.php'); $history->up(); $history->up();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => 41]); $this->assertDatabaseHas('raw_materials', ['material_id' => 73]);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105]); $this->assertDatabaseCount('purchase_order_status_history', 1);
        $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => 105, 'to_status' => 'Pending', 'remarks' => 'Imported baseline; earlier transition timestamps are unknown.']);
    }
}
