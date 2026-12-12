<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
// 🧪 MODULE 1 — Phase 3: details/timeline formatting, quantity display, error recovery, 404s and status protection.
class OrderDetailsAndErrorHandlingTest extends TestCase
{
    private function history(int $order, ?string $from, string $to, ?string $remarks, string $at): void
    {
        DB::table('purchase_order_status_history')->insert(['order_id' => $order, 'from_status' => $from, 'to_status' => $to, 'remarks' => $remarks, 'changed_at' => $at]);
    }
    private function details(int $id): array { return $this->getJson(route('module1.purchase-orders.show', $id))->assertOk()->json(); }

    public function test_dates_and_history_times_use_the_requested_formats(): void
    {
        $this->fixtures(); DB::table('purchase_orders')->where('order_id', 105)->update(['order_date' => '2026-12-06']);
        $this->history(105, null, 'Pending', 'Purchase order created.', '2026-12-06 14:06:00');
        $json = $this->details(105);
        $this->assertSame('06 Dec 2026', $json['order_date_display']); $this->assertSame('06 Dec 2026, 02:06 PM', $json['timeline'][0]['at']);
        $this->get(route('module1.purchase-orders.show', 105))->assertSee('06 Dec 2026')->assertSee('06 Dec 2026, 02:06 PM');
        $this->get(route('module1.purchase-orders.index'))->assertSee('06 Dec 2026');
    }
    public function test_history_time_is_converted_once_to_malaysia_time_and_never_double_shifted(): void
    {
        $this->fixtures(); $original = date_default_timezone_get();
        try {
            // The stored wall-clock value is read in the application timezone, then converted once to Asia/Kuala_Lumpur.
            foreach (['UTC' => '02:06 PM', 'Asia/Kuala_Lumpur' => '06:06 AM', 'Asia/Singapore' => '06:06 AM'] as $zone => $expected) {
                date_default_timezone_set($zone); DB::table('purchase_order_status_history')->delete();
                $this->history(105, null, 'Pending', null, '2026-12-06 06:06:00');
                $this->assertSame("06 Dec 2026, $expected", $this->details(105)['timeline'][0]['at'], $zone);
            }
        } finally { date_default_timezone_set($original); }
        $this->assertSame('2026-12-06 06:06:00', DB::table('purchase_order_status_history')->value('changed_at'), 'stored value never modified');
    }
    public function test_timeline_is_chronological_and_separates_transition_from_remarks(): void
    {
        $this->fixtures();
        $this->history(105, 'Pending', 'Cancelled', 'No longer needed', '2026-12-06 15:00:00');      // inserted out of order on purpose
        $this->history(105, null, 'Pending', 'Purchase order created.', '2026-12-06 09:00:00');
        $t = $this->details(105)['timeline'];
        $this->assertSame(['created', 'transition'], array_column($t, 'kind')); $this->assertSame([null, 'Pending'], array_column($t, 'from')); $this->assertSame(['Pending', 'Cancelled'], array_column($t, 'to'));
        $this->assertNull($t[0]['remark']); $this->assertSame('Purchase order created.', $t[0]['note']);   // system text is a note, not a user remark
        $this->assertSame('Reason for cancellation', $t[1]['remark_label']); $this->assertSame('No longer needed', $t[1]['remark']);
        $html = $this->getJson(route('module1.purchase-orders.show', 105))->json('timeline_html');
        $this->assertStringContainsString('Order created', $html); $this->assertStringContainsString('status-pending', $html); $this->assertStringContainsString('status-cancelled', $html);
        $this->assertLessThan(strpos($html, 'Reason for cancellation'), strpos($html, 'Order created'));
    }
    public function test_imported_baseline_is_distinguished_and_nothing_is_fabricated(): void
    {
        $this->fixtures();
        $this->history(105, null, 'Received', 'Imported baseline; earlier transition timestamps are unknown.', '2026-12-05 10:47:19');
        $before = DB::table('purchase_order_status_history')->get()->toJson();
        $t = $this->details(105)['timeline'];
        $this->assertCount(1, $t); $this->assertSame('baseline', $t[0]['kind']); $this->assertNull($t[0]['remark']); $this->assertStringContainsString('unknown', $t[0]['note']);
        $html = $this->getJson(route('module1.purchase-orders.show', 105))->json('timeline_html');
        $this->assertStringContainsString('Imported record', $html); $this->assertStringContainsString('Imported on 05 Dec 2026, 10:47 AM', $html); $this->assertStringNotContainsString('Order created', $html);
        $this->assertSame($before, DB::table('purchase_order_status_history')->get()->toJson());
        DB::table('purchase_order_status_history')->delete();
        $this->assertSame([], $this->details(105)['timeline']);
        $this->get(route('module1.purchase-orders.show', 105))->assertSee('No status history has been recorded');
    }
    public function test_status_colours_are_consistent_across_tracking_details_and_timeline(): void
    {
        $this->fixtures();
        foreach (['Pending', 'Received', 'Cancelled', 'Voided'] as $s) { DB::table('purchase_orders')->where('order_id', 105)->update(['order_status' => $s]); $this->get(route('module1.purchase-orders.show', 105))->assertSee('status-pill status-'.strtolower($s), false); $this->get(route('module1.purchase-orders.index'))->assertSee('status-pill status-'.strtolower($s), false); }
    }
    public function test_countable_quantities_drop_pointless_decimals_but_meaningful_ones_stay(): void
    {
        $this->fixtures();
        DB::table('raw_materials')->insert(['material_id' => 80] + array_merge($this->materialData(), ['material_name' => 'Jars', 'unit' => 'pieces']));
        foreach ([[106, 80, '14.00', '14'], [107, 80, '2.50', '2.50'], [108, 73, '1.13', '1.13'], [109, 73, '25.00', '25.00']] as [$id, $mat, $stored, $shown]) {
            DB::table('purchase_orders')->insert(['order_id' => $id, 'supplier_id' => 41, 'material_id' => $mat, 'quantity_ordered' => $stored, 'order_status' => 'Pending', 'order_date' => '2026-11-16', 'unit_snapshot' => $mat === 80 ? 'pieces' : 'kg']);
            $this->assertSame($shown, $this->details($id)['quantity_display'], "$stored");
            $this->assertSame($stored, number_format((float) DB::table('purchase_orders')->where('order_id', $id)->value('quantity_ordered'), 2, '.', ''), 'stored value unchanged');
        }
        $this->get(route('module1.purchase-orders.index'))->assertSee('14 pieces')->assertDontSee('14.00 pieces')->assertSee('1.13 kg');
        $this->get(route('module1.purchase-orders.show', 106))->assertSee('14 pieces');
    }
    public function test_unit_snapshot_and_historical_fallback_marker_are_preserved(): void
    {
        $this->fixtures();
        DB::table('purchase_orders')->insert(['order_id' => 110, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => '1.00', 'order_status' => 'Pending', 'order_date' => '2026-11-16', 'unit_snapshot' => 'tonnes']);
        DB::table('raw_materials')->where('material_id', 73)->update(['unit' => 'g']);
        $this->assertSame(['tonnes', 'recorded'], [$this->details(110)['unit'], $this->details(110)['unit_source']]);
        $this->assertSame(['g', 'current'], [$this->details(105)['unit'], $this->details(105)['unit_source']]);
        $this->get(route('module1.purchase-orders.show', 105))->assertSee('did not record its original unit');
    }

    public function test_status_is_not_mass_assignable_and_new_orders_are_always_pending(): void
    {
        $this->assertNotContains('order_status', (new PurchaseOrder)->getFillable());
        $order = (new PurchaseOrder)->fill(['order_status' => 'Received', 'quantity_ordered' => 1]);
        $this->assertNull($order->order_status);
        $this->fixtures();
        $created = app(PurchaseOrderRepository::class)->create(['supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 1, 'order_date' => '2026-11-16', 'order_status' => 'Received']);
        $this->assertSame('Pending', $created->fresh()->order_status);
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['order_status' => 'Received']))->assertSessionHasNoErrors();   // ignored, not validated
        $this->assertSame('Pending', DB::table('purchase_orders')->orderByDesc('order_id')->value('order_status'));
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload());
        $this->assertSame('Pending', DB::table('purchase_orders')->orderByDesc('order_id')->value('order_status'));
    }
    public function test_transitions_still_work_only_through_the_service_and_policy(): void
    {
        $this->fixtures();
        app(PurchaseOrderService::class)->receive(105, 'ok');
        $this->assertSame('Received', DB::table('purchase_orders')->where('order_id', 105)->value('order_status'));
        foreach (['receive', 'cancel', 'void'] as $m) { try { app(PurchaseOrderService::class)->$m(105, 'again'); $this->fail('final state must be immutable'); } catch (\Illuminate\Validation\ValidationException $e) { $this->assertStringContainsString('PO-0105 is already Received', $e->errors()['order_status'][0]); } }
        $this->assertDatabaseCount('purchase_order_status_history', 1);
    }

    public function test_finalised_order_action_shows_a_clear_banner_and_reopens_no_dialog(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.cancel', 105), ['remarks' => 'First']);
        $html = $this->from(route('module1.purchase-orders.index'))->followingRedirects()->post(route('module1.purchase-orders.receive', 105), ['order_action' => 'receive', 'order_id' => 105])->assertOk()->getContent();
        $this->assertStringContainsString('PO-0105 is already Cancelled, so it cannot be received', $html);
        $this->assertStringContainsString('&& false)', $html);   // the confirmation dialog is NOT reopened
        $this->assertSame(1, DB::table('purchase_order_status_history')->count());
    }
    public function test_missing_reason_reopens_the_same_dialog_with_its_message_and_values(): void
    {
        $this->fixtures();
        $html = $this->from(route('module1.purchase-orders.index'))->followingRedirects()->post(route('module1.purchase-orders.void', 105), ['order_action' => 'void', 'order_id' => 105, 'remarks' => ''])->assertOk()->getContent();
        $this->assertStringContainsString('&& true)', $html); $this->assertStringContainsString('const previousOrderAction = "void"', $html); $this->assertStringContainsString('A reason is required to void a purchase order.', $html);
        $this->assertSame('Pending', DB::table('purchase_orders')->where('order_id', 105)->value('order_status'));
    }
    public function test_original_po_remarks_are_never_overwritten(): void
    {
        $this->fixtures(); DB::table('purchase_orders')->where('order_id', 105)->update(['remarks' => 'Original']);
        $this->post(route('module1.purchase-orders.void', 105), ['remarks' => 'Typed wrong supplier']);
        $this->assertSame('Original', DB::table('purchase_orders')->where('order_id', 105)->value('remarks'));
        $this->assertSame('Typed wrong supplier', DB::table('purchase_order_status_history')->where('order_id', 105)->value('remarks'));
    }

    public function test_invalid_oversized_or_unknown_ids_return_404(): void
    {
        $this->fixtures();
        foreach (['0', '00', 'abc', '-1', '1.5', '99999999999999999999', '4294967296', '4294967295', '9999'] as $id) {
            $this->get("/module1/purchase-orders/$id")->assertNotFound();
            $this->getJson("/module1/purchase-orders/$id")->assertNotFound();
            foreach (['receive', 'cancel', 'void'] as $action) { $this->postJson("/module1/purchase-orders/$id/$action", ['remarks' => 'x'])->assertNotFound(); $this->post("/module1/purchase-orders/$id/$action", ['remarks' => 'x'])->assertNotFound(); }
            $this->patchJson("/module1/suppliers/$id", ['supplier_name' => 'x', 'contact_person' => 'x', 'phone' => '+60-12-555-0000', 'email' => 'x@example.com', 'address' => 'x'])->assertNotFound(); $this->deleteJson("/module1/suppliers/$id")->assertNotFound();
        }
        $this->assertSame('Pending', DB::table('purchase_orders')->where('order_id', 105)->value('order_status'));
    }

    public function test_supplier_edit_failure_reopens_edit_dialog_with_values_id_and_field_messages(): void
    {
        $this->fixtures();
        DB::table('suppliers')->insert(['supplier_id' => 42, 'email' => 'other@example.com'] + array_merge($this->supplierData(), ['supplier_name' => 'Other']));
        $payload = ['supplier_form' => 'edit', 'supplier_id' => 41, 'supplier_name' => 'Renamed Supply', 'contact_person' => 'Aisha', 'phone' => 'abc', 'email' => 'other@example.com', 'address' => '12 Jalan Pastry'];
        $html = $this->from(route('module1.suppliers.index'))->followingRedirects()->patch(route('module1.suppliers.update', 41), $payload)->assertOk()->getContent();
        $this->assertStringContainsString('const previousSupplierForm = "edit"', $html);
        $this->assertMatchesRegularExpression('/supplier_id: "?41"?,/', $html); $this->assertStringContainsString('supplier_name: "Renamed Supply"', $html); $this->assertStringContainsString('phone: "abc"', $html);
        $this->assertMatchesRegularExpression('/data-supplier-error="phone">[^<]+</', $html); $this->assertMatchesRegularExpression('/data-supplier-error="email">[^<]*taken[^<]*</', $html);
        $this->assertMatchesRegularExpression('/data-supplier-error="supplier_name"><\/span>/', $html);   // valid fields show no message
        $this->assertDatabaseHas('suppliers', ['supplier_id' => 41, 'supplier_name' => 'Sweet Supply']);
        $this->assertStringNotContainsString('The phone field format is invalid.</p>', $html);              // not duplicated in the page banner
    }
    public function test_supplier_add_failure_reopens_add_dialog_without_an_id(): void
    {
        $this->fixtures();
        $html = $this->from(route('module1.suppliers.index'))->followingRedirects()->post(route('module1.suppliers.store'), ['supplier_form' => 'create', 'supplier_name' => 'New One', 'contact_person' => '', 'phone' => '+60-12-555-0000', 'email' => 'bad', 'address' => 'X'])->assertOk()->getContent();
        $this->assertStringContainsString('const previousSupplierForm = "create"', $html); $this->assertStringContainsString('supplier_name: "New One"', $html);
        $this->assertMatchesRegularExpression('/data-supplier-error="contact_person">[^<]+</', $html); $this->assertMatchesRegularExpression('/data-supplier-error="email">[^<]+</', $html);
        $this->assertDatabaseCount('suppliers', 1);
    }
    public function test_supplier_dialog_wiring_has_no_obsolete_generic_router(): void
    {
        $this->fixtures(); $html = $this->get(route('module1.suppliers.index'))->getContent();
        foreach (['formRoutes', 'prepareModuleForm', 'confirm-action', 'update_supplier', 'create_supplier', 'delete_supplier'] as $gone) { $this->assertStringNotContainsString($gone, $html); }
        foreach (['openSupplierForm', 'addSupplier()', 'name="supplier_form"', 'id="supplier-method"'] as $there) { $this->assertStringContainsString($there, $html); }
    }
    public function test_blocked_supplier_deletion_explains_why_and_keeps_the_supplier(): void
    {
        $this->fixtures();
        $html = $this->from(route('module1.suppliers.index'))->followingRedirects()->delete(route('module1.suppliers.destroy', 41))->assertOk()->getContent();
        $this->assertStringContainsString('&quot;Sweet Supply&quot; cannot be deleted because it is still used by purchase orders and raw materials', $html);
        $this->assertDatabaseHas('suppliers', ['supplier_id' => 41]);
        DB::table('suppliers')->insert(['supplier_id' => 50, 'email' => 'free@example.com'] + $this->supplierData());
        $this->delete(route('module1.suppliers.destroy', 50))->assertSessionHasNoErrors(); $this->assertDatabaseMissing('suppliers', ['supplier_id' => 50]);
    }
}
