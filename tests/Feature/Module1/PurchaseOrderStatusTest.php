<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\DB;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrderStatusHistory;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
// 🧪 MODULE 1 — Final states, reasons/remarks, replay protection and rollback.
class PurchaseOrderStatusTest extends TestCase
{
    public static function transitions(): array { return [['receive', 'Received'], ['cancel', 'Cancelled'], ['void', 'Voided']]; }
    #[DataProvider('transitions')]
    public function test_pending_can_transition_once_without_modifying_stock(string $action, string $status): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.'.$action, 105), ['remarks' => 'Checked'])->assertSessionHasNoErrors();
        // The reason/remarks go to the status history; the purchase order's own remarks are untouched.
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => $status, 'remarks' => null]);
        $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => 105, 'from_status' => 'Pending', 'to_status' => $status, 'remarks' => 'Checked']);
        foreach (['receive', 'cancel', 'void'] as $replay) { $this->postJson(route('module1.purchase-orders.'.$replay, 105), ['remarks' => 'Again'])->assertUnprocessable()->assertJsonValidationErrors(['order_status']); }
        $this->assertDatabaseCount('purchase_order_status_history', 1);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => $status]);
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]);
    }
    public function test_receive_remarks_are_optional_and_the_po_remarks_are_not_overwritten(): void
    {
        $this->fixtures(); DB::table('purchase_orders')->where('order_id', 105)->update(['remarks' => 'Original PO note']);
        $this->post(route('module1.purchase-orders.receive', 105))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Received', 'remarks' => 'Original PO note']);
        $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => 105, 'to_status' => 'Received', 'remarks' => null]);
    }
    #[DataProvider('transitions')]
    public function test_remarks_over_500_characters_are_rejected(string $action): void
    {
        $this->fixtures();
        $this->postJson(route('module1.purchase-orders.'.$action, 105), ['remarks' => str_repeat('x', 501)])->assertUnprocessable()->assertJsonValidationErrors(['remarks']);
        $this->post(route('module1.purchase-orders.'.$action, 105), ['remarks' => str_repeat('é', 500)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105]); $this->assertDatabaseCount('purchase_order_status_history', 1);
    }
    public static function reasonActions(): array { return [['cancel'], ['void']]; }
    #[DataProvider('reasonActions')]
    public function test_cancel_and_void_require_a_non_empty_reason(string $action): void
    {
        $this->fixtures();
        foreach ([[], ['remarks' => ''], ['remarks' => '   ']] as $body) { $this->postJson(route('module1.purchase-orders.'.$action, 105), $body)->assertUnprocessable()->assertJsonValidationErrors(['remarks']); }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']); $this->assertDatabaseCount('purchase_order_status_history', 0);
    }
    public function test_service_also_requires_a_reason_when_called_directly(): void
    {
        $this->fixtures();
        foreach (['cancel', 'void'] as $method) {
            try { app(PurchaseOrderService::class)->$method(105, '  '); $this->fail('Reason required'); } catch (\Illuminate\Validation\ValidationException $e) { $this->assertArrayHasKey('remarks', $e->errors()); }
        }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
    }
    public function test_final_states_are_immutable_and_unknown_orders_are_404(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.cancel', 105), ['remarks' => 'No longer needed']);
        $this->postJson(route('module1.purchase-orders.receive', 105))->assertUnprocessable();
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Cancelled']);
        $this->postJson(route('module1.purchase-orders.receive', 999))->assertNotFound();
        $this->assertDatabaseCount('purchase_order_status_history', 1);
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
    }
    public function test_history_in_order_details_keeps_the_unit_and_the_reason(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload());
        $id = DB::table('purchase_orders')->max('order_id');
        $this->post(route('module1.purchase-orders.void', $id), ['remarks' => 'Wrong supplier chosen']);
        $json = $this->getJson(route('module1.purchase-orders.show', $id))->assertOk()->json();
        $this->assertSame('Voided', $json['order_status']); $this->assertSame('kg', $json['unit']);
        $this->assertContains('Wrong supplier chosen', array_column($json['status_history'] ?? [], 'remarks'));
    }
}
