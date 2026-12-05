<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\DB;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrderStatusHistory;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
// 🧪 MODULE 1 — Final states, replay protection and rollback.
class PurchaseOrderStatusTest extends TestCase
{
    public static function transitions(): array { return [['receive', 'Received'], ['cancel', 'Cancelled'], ['void', 'Voided']]; }
    #[DataProvider('transitions')]
    public function test_pending_can_transition_once_without_modifying_stock(string $action, string $status): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.'.$action, 105), ['remarks' => 'Checked'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => $status, 'remarks' => 'Checked']);
        $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => 105, 'from_status' => 'Pending', 'to_status' => $status]);
        foreach (['receive', 'cancel', 'void'] as $replay) { $this->postJson(route('module1.purchase-orders.'.$replay, 105))->assertUnprocessable(); }
        $this->assertDatabaseCount('purchase_order_status_history', 1);
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]);
    }
    public function test_status_rolls_back_when_audit_fails(): void
    {
        $this->fixtures(); PurchaseOrderStatusHistory::creating(fn () => throw new \RuntimeException('Audit failed'));
        try { app(PurchaseOrderService::class)->receive(105); $this->fail('Expected failure'); }
        catch (\RuntimeException $e) { $this->assertSame('Audit failed', $e->getMessage()); }
        finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
        $this->assertDatabaseCount('purchase_order_status_history', 0);
    }
    public function test_request_cannot_choose_a_different_target_status(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.receive', 105), ['order_status' => 'Cancelled'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Received']);
        $this->postJson(route('module1.purchase-orders.receive', 999))->assertNotFound();
    }
}
