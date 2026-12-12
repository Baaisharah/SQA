<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrderStatusHistory;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
// 🧪 MODULE 1 — Creation, supplier/material rule, quantity/date rules, unit snapshot, idempotency, audit atomicity.
class PurchaseOrderTest extends TestCase
{
    private function second(): void
    {   // supplier 42 with a countable material, supplier 43 with none
        DB::table('suppliers')->insert([['supplier_id' => 42] + array_merge($this->supplierData(), ['email' => 's42@example.com']), ['supplier_id' => 43] + array_merge($this->supplierData(), ['email' => 's43@example.com'])]);
        DB::table('raw_materials')->insert(['material_id' => 74] + array_merge($this->materialData(), ['material_name' => 'Boxes', 'unit' => 'boxes', 'supplier_id' => 42]));
    }
    public function test_create_decimal_quantity_order_and_history(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['quantity_ordered' => '0.25']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('purchase_orders', 2);
        $this->assertDatabaseHas('purchase_orders', ['supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 0.25, 'order_status' => 'Pending', 'unit_snapshot' => 'kg']);
        $this->assertDatabaseHas('purchase_order_status_history', ['from_status' => null, 'to_status' => 'Pending']);
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
    }
    public function test_invalid_references_quantity_and_status_are_rejected(): void
    {
        $this->postJson(route('module1.purchase-orders.store'), ['submission_token' => (string) Str::uuid(), 'supplier_id' => 999, 'material_id' => 999, 'quantity_ordered' => 0])->assertUnprocessable()->assertJsonValidationErrors(['supplier_id', 'material_id', 'quantity_ordered']);
        $this->assertDatabaseCount('purchase_orders', 0);
    }
    public function test_supplier_material_combination_is_enforced_in_the_backend(): void
    {
        $this->fixtures(); $this->second();
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['supplier_id' => 42, 'material_id' => 73]))->assertUnprocessable()->assertJsonValidationErrors(['material_id']);
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['supplier_id' => 43]))->assertUnprocessable()->assertJsonValidationErrors(['material_id']);
        $this->assertDatabaseCount('purchase_orders', 1);
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['supplier_id' => 42, 'material_id' => 74, 'quantity_ordered' => '3']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_orders', ['supplier_id' => 42, 'material_id' => 74, 'unit_snapshot' => 'boxes']);
    }
    public function test_service_rechecks_the_combination_even_if_validation_is_bypassed(): void
    {
        $this->fixtures(); $this->second();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        try { app(PurchaseOrderService::class)->create($this->orderPayload(['supplier_id' => 42, 'material_id' => 73])); }
        finally { $this->assertDatabaseCount('purchase_orders', 1); $this->assertDatabaseCount('purchase_order_status_history', 0); }
    }
    public function test_historical_mismatched_orders_are_left_alone_and_still_listed(): void
    {
        $this->fixtures(); $this->second();
        DB::table('purchase_orders')->insert(['order_id' => 106, 'supplier_id' => 42, 'material_id' => 73, 'quantity_ordered' => 1, 'order_status' => 'Pending', 'order_date' => '2026-01-01']);
        $this->get(route('module1.purchase-orders.index'))->assertOk()->assertSee('PO-0106');
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 106, 'supplier_id' => 42, 'material_id' => 73]);
    }
    public function test_create_page_filters_materials_by_supplier_and_shows_read_only_date_and_pending_text(): void
    {
        $this->fixtures(); $this->second();
        $page = $this->get(route('module1.purchase-orders.create'))->assertOk();
        $by = $page->viewData('materialsBySupplier');
        $this->assertSame([73], array_column($by[41], 'id')); $this->assertSame([74], array_column($by[42], 'id')); $this->assertArrayNotHasKey(43, $by);
        $this->assertTrue($by[42][0]['countable']); $this->assertFalse($by[41][0]['countable']);
        $page->assertSee('No materials are associated with this supplier.')->assertSee('16 Nov 2026')->assertSee('Choose a supplier first')
            ->assertDontSee('name="order_date"', false)->assertDontSee('name="order_status"', false)->assertSee('every new purchase order starts as Pending')
            ->assertSee('name="submission_token"', false)->assertSee('Confirm &amp; Create', false)->assertSee('Back');
    }
    public function test_validation_errors_preserve_the_entered_values(): void
    {
        $this->fixtures(); $this->second();
        $token = (string) Str::uuid();
        $html = $this->from(route('module1.purchase-orders.create'))->followingRedirects()->post(route('module1.purchase-orders.store'), ['submission_token' => $token, 'supplier_id' => 42, 'material_id' => 74, 'quantity_ordered' => '1.5'])->assertOk()->getContent();
        $this->assertStringContainsString('whole number', $html); $this->assertStringContainsString($token, $html);
        $this->assertStringContainsString('value="1.5"', $html); $this->assertStringContainsString('const previousMaterial = "74"', $html);
        $this->assertMatchesRegularExpression('/<option value="42"\s+selected/', $html);
    }
    public function test_quantity_rules(): void
    {
        $this->fixtures(); $this->second();
        foreach (['0', '-1', '0.00', 'abc', '1.234', '100000000'] as $bad) { $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['quantity_ordered' => $bad]))->assertUnprocessable()->assertJsonValidationErrors(['quantity_ordered']); }
        foreach (['1.5', '1.50', '0.5'] as $bad) { $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['supplier_id' => 42, 'material_id' => 74, 'quantity_ordered' => $bad]))->assertUnprocessable()->assertJsonValidationErrors(['quantity_ordered']); }
        $this->assertDatabaseCount('purchase_orders', 1);
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['quantity_ordered' => '99999999.99']))->assertRedirect();
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['supplier_id' => 42, 'material_id' => 74, 'quantity_ordered' => '2']))->assertRedirect();
        $this->assertDatabaseCount('purchase_orders', 3);
    }
    public function test_order_date_is_always_today_in_the_application_timezone_and_tampering_is_ignored(): void
    {
        $this->fixtures();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-16 23:30:00', config('app.timezone')));
        foreach (['2020-01-01', '2030-01-01', 'garbage'] as $fake) { $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['order_date' => $fake]))->assertSessionHasNoErrors(); }
        $this->assertSame(3, DB::table('purchase_orders')->where('order_date', now()->toDateString())->where('order_id', '!=', 105)->count());
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_date' => '2026-11-16']);
    }
    public function test_unit_snapshot_is_set_by_the_server_and_survives_a_later_unit_change(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['unit_snapshot' => 'tonnes']))->assertSessionHasNoErrors();
        $id = DB::table('purchase_orders')->max('order_id');
        $this->assertSame('kg', DB::table('purchase_orders')->where('order_id', $id)->value('unit_snapshot'));
        DB::table('raw_materials')->where('material_id', 73)->update(['unit' => 'g']);
        $this->get(route('module1.purchase-orders.index'))->assertSee('kg')->assertSee('2.00');
        $json = $this->getJson(route('module1.purchase-orders.show', $id))->assertOk()->json();
        $this->assertSame('kg', $json['unit']); $this->assertSame('recorded', $json['unit_source']);
    }
    public function test_historical_orders_without_a_snapshot_show_the_current_unit_with_a_clear_marker(): void
    {
        $this->fixtures();
        $this->assertNull(DB::table('purchase_orders')->where('order_id', 105)->value('unit_snapshot'));
        $json = $this->getJson(route('module1.purchase-orders.show', 105))->assertOk()->json();
        $this->assertSame('kg', $json['unit']); $this->assertSame('current', $json['unit_source']);
        $this->get(route('module1.purchase-orders.index'))->assertSee('The original unit was not recorded', false);
        $this->assertNull(DB::table('purchase_orders')->where('order_id', 105)->value('unit_snapshot'));   // nothing was fabricated
    }
    public function test_intentional_repeats_with_new_tokens_are_allowed_and_not_warned_about(): void
    {
        $this->fixtures();
        for ($i = 0; $i < 3; $i++) { $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['quantity_ordered' => '2']))->assertSessionHasNoErrors()->assertSessionHas('flash.message', 'Purchase order created successfully.'); }
        $this->assertSame(4, DB::table('purchase_orders')->where('material_id', 73)->where('supplier_id', 41)->where('order_status', 'Pending')->count());
        $this->assertDatabaseCount('purchase_order_status_history', 3);
    }
    public function test_the_same_submission_token_cannot_create_two_orders(): void
    {
        $this->fixtures();
        $payload = $this->orderPayload();
        $this->post(route('module1.purchase-orders.store'), $payload)->assertSessionHas('flash.message', 'Purchase order created successfully.');
        $this->post(route('module1.purchase-orders.store'), $payload)->assertSessionHas('flash.message', fn ($m) => str_contains($m, 'already created'));
        $this->assertDatabaseCount('purchase_orders', 2); $this->assertDatabaseCount('purchase_order_status_history', 1);
    }
    public function test_a_lost_race_on_the_unique_token_returns_the_winning_order_without_a_duplicate(): void
    {
        $this->fixtures();
        $token = (string) Str::uuid();
        DB::table('purchase_orders')->insert(['order_id' => 500, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 2, 'unit_snapshot' => 'kg', 'order_status' => 'Pending', 'order_date' => '2026-11-16', 'submission_token' => $token]);
        // Simulate the race: this request's early look-up misses (the winner had not committed yet), so its insert hits the UNIQUE index.
        app()->bind(\App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository::class, fn () => new class extends \App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository {
            private int $calls = 0;
            public function findByToken(string $token): ?PurchaseOrder { return $this->calls++ === 0 ? null : parent::findByToken($token); }
        });
        $order = app(PurchaseOrderService::class)->create($this->orderPayload(['submission_token' => $token]));
        $this->assertSame(500, $order->order_id);
        $this->assertSame(1, DB::table('purchase_orders')->where('submission_token', $token)->count());
        $this->assertDatabaseCount('purchase_orders', 2);
    }
    public function test_token_is_required_and_must_be_a_uuid(): void
    {
        $this->fixtures();
        $this->postJson(route('module1.purchase-orders.store'), ['supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 1])->assertUnprocessable()->assertJsonValidationErrors(['submission_token']);
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['submission_token' => 'not-a-uuid']))->assertUnprocessable()->assertJsonValidationErrors(['submission_token']);
        $this->assertDatabaseCount('purchase_orders', 1);
    }
    public function test_creation_rolls_back_if_history_insert_fails(): void
    {
        $this->fixtures();
        PurchaseOrderStatusHistory::creating(fn () => throw new \RuntimeException('Simulated audit storage failure'));
        try {
            app(PurchaseOrderService::class)->create($this->orderPayload());
            $this->fail('Expected audit failure');
        } catch (\RuntimeException $e) { $this->assertSame('Simulated audit storage failure', $e->getMessage()); }
        finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertDatabaseCount('purchase_orders', 1); $this->assertDatabaseCount('purchase_order_status_history', 0);
    }
    public function test_stock_is_never_changed_by_creating_an_order(): void
    {
        $this->fixtures(); $this->post(route('module1.purchase-orders.store'), $this->orderPayload());
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
    }
    public function test_client_supplied_status_cannot_influence_creation(): void
    {
        $this->fixtures();
        foreach (['Received', 'Cancelled', 'Voided', 'Pending', '', ['x']] as $status) {
            $this->post(route('module1.purchase-orders.store'), $this->orderPayload(['order_status' => $status]))->assertSessionHasNoErrors();
        }
        $this->assertSame(6, DB::table('purchase_orders')->where('order_id', '>', 105)->where('order_status', 'Pending')->count());
        $this->assertSame(0, DB::table('purchase_orders')->where('order_id', '>', 105)->where('order_status', '<>', 'Pending')->count());
        $this->assertFalse((new PurchaseOrder)->isFillable('order_status'));
        $this->assertSame('Pending', (new PurchaseOrder(['order_status' => 'Received', 'supplier_id' => 41]))->order_status ?? 'Pending');
    }
    // A transient concurrency failure (deadlock / lock-wait timeout) raised inside the transaction.
    private function concurrencyFailure(): \Illuminate\Database\QueryException
    {
        return new \Illuminate\Database\QueryException('sqlite', 'insert', [], new \PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction'));
    }
    public function test_transient_concurrency_failures_are_retried_and_leave_no_duplicates(): void
    {
        $this->fixtures(); $failures = 2;
        PurchaseOrderStatusHistory::creating(function () use (&$failures) { if ($failures-- > 0) { throw $this->concurrencyFailure(); } });
        try { $order = app(PurchaseOrderService::class)->create($this->orderPayload()); } finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertSame(-1, $failures);   // attempts 1 and 2 failed, attempt 3 succeeded
        $this->assertDatabaseCount('purchase_orders', 2); $this->assertDatabaseCount('purchase_order_status_history', 1);
        $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => $order->order_id, 'to_status' => 'Pending']);
        // The same applies to a transition: exactly one status change and one history row.
        $failures = 2; PurchaseOrderStatusHistory::creating(function () use (&$failures) { if ($failures-- > 0) { throw $this->concurrencyFailure(); } });
        try { app(PurchaseOrderService::class)->receive(105, 'ok'); } finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Received']);
        $this->assertSame(1, DB::table('purchase_order_status_history')->where('order_id', 105)->count());
    }
    public function test_exhausted_retries_show_a_friendly_error_and_write_nothing(): void
    {
        $this->fixtures(); $calls = 0;
        PurchaseOrderStatusHistory::creating(function () use (&$calls) { $calls++; throw $this->concurrencyFailure(); });
        try {
            $this->post(route('module1.purchase-orders.receive', 105))->assertSessionHasErrors('database_busy');
            $this->assertSame(3, $calls);   // never more than three attempts in total
            $calls = 0;
            $this->post(route('module1.purchase-orders.store'), $this->orderPayload())->assertSessionHasErrors('database_busy');
            $this->assertSame(3, $calls);
        } finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
        $this->assertDatabaseCount('purchase_orders', 1); $this->assertDatabaseCount('purchase_order_status_history', 0);
        $this->get(route('module1.purchase-orders.index'))->assertOk();
    }
    public function test_business_failures_and_other_database_errors_are_not_retried(): void
    {
        $this->fixtures(); $calls = 0;
        // Invalid transition: rejected on the first attempt.
        DB::table('purchase_orders')->where('order_id', 105)->update(['order_status' => 'Received']);
        PurchaseOrderStatusHistory::creating(function () use (&$calls) { $calls++; });
        try { app(PurchaseOrderService::class)->cancel(105, 'late'); $this->fail('Expected rejection'); } catch (\Illuminate\Validation\ValidationException $e) { $this->assertArrayHasKey('order_status', $e->errors()); }
        $this->assertSame(0, $calls);
        // A non-concurrency database error is raised once, unchanged.
        DB::table('purchase_orders')->where('order_id', 105)->update(['order_status' => 'Pending']);
        PurchaseOrderStatusHistory::flushEventListeners();
        PurchaseOrderStatusHistory::creating(function () use (&$calls) { $calls++; throw new \Illuminate\Database\QueryException('sqlite', 'insert', [], new \PDOException('SQLSTATE[23000]: Integrity constraint violation: 19 constraint failed')); });
        try { app(PurchaseOrderService::class)->receive(105); $this->fail('Expected failure'); } catch (\Illuminate\Database\QueryException $e) { $this->assertStringContainsString('Integrity constraint', $e->getMessage()); }
        finally { PurchaseOrderStatusHistory::flushEventListeners(); }
        $this->assertSame(1, $calls);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']); $this->assertDatabaseCount('purchase_order_status_history', 0);
    }}
