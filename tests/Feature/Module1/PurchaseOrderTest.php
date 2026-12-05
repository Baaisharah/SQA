<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrderStatusHistory;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
// 🧪 MODULE 1 — Creation, audit atomicity and validation.
class PurchaseOrderTest extends TestCase
{
    public function test_create_decimal_quantity_order_and_history(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.store'), ['supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => '0.25', 'order_date' => '2026-11-16'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('purchase_orders', 2);
        $this->assertDatabaseHas('purchase_order_status_history', ['from_status' => null, 'to_status' => 'Pending']);
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
    }
    public function test_invalid_references_dates_quantity_and_status_are_rejected(): void
    {
        $this->postJson(route('module1.purchase-orders.store'), ['supplier_id' => 999, 'material_id' => 999, 'quantity_ordered' => 0, 'order_date' => '2026-02-30', 'order_status' => 'Received'])->assertUnprocessable()->assertJsonValidationErrors(['supplier_id', 'material_id', 'quantity_ordered', 'order_date', 'order_status']);
        $this->assertDatabaseCount('purchase_orders', 0);
    }
    public function test_creation_rolls_back_if_history_insert_fails(): void
    {
        $this->fixtures();
        PurchaseOrderStatusHistory::creating(fn () => throw new \RuntimeException('Simulated audit storage failure'));
        try {
            app(PurchaseOrderService::class)->create(['supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 2, 'order_date' => '2026-11-16']);
            $this->fail('Expected audit failure');
        } catch (\RuntimeException $e) { $this->assertSame('Simulated audit storage failure', $e->getMessage()); }
        finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertDatabaseCount('purchase_orders', 1); $this->assertDatabaseCount('purchase_order_status_history', 0);
    }
}
