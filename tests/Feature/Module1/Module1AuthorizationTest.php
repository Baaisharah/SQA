<?php
namespace Tests\Feature\Module1;

use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// 🧪 🔐 MODULE 1 — role-based authorization (Phase 2B): Admin full access (business rules still apply), Staff read-only, Guest none.
// Server-side checks use valid record ids and valid payloads: the SAME request succeeds for Admin, so a Staff 403 can only come from
// the role check (not from validation, a missing record or CSRF). Every rejected request is shown to leave all Module 1 data unchanged.
class Module1AuthorizationTest extends TestCase
{
    protected bool $signedIn = false;

    private function seedModule1(): void
    {
        $this->fixtures();   // supplier 41, material 73, Pending PO 105
        DB::table('suppliers')->insert(['supplier_id' => 42, 'email' => 'unused@example.com'] + array_replace($this->supplierData(), ['supplier_name' => 'Unused Supplier']));
        foreach ([106 => 'Pending', 107 => 'Pending', 108 => 'Received'] as $id => $status) {
            DB::table('purchase_orders')->insert(['order_id' => $id, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 2, 'order_status' => $status, 'order_date' => '2026-11-16']);
        }
    }
    private function admin(): User { return User::create(['name' => 'Store Admin', 'email' => 'admin.m1@example.test', 'password' => 'Password#2026', 'role' => 'admin']); }
    private function staff(): User { return User::create(['name' => 'Kitchen Staff', 'email' => 'staff.m1@example.test', 'password' => 'Password#2026', 'role' => 'staff']); }
    /** Full contents of every Module 1 table (and the stock it must never touch), to prove a rejected request changed nothing. */
    private function module1State(): array
    {
        $state = [];
        foreach (['suppliers' => 'supplier_id', 'raw_materials' => 'material_id', 'purchase_orders' => 'order_id', 'purchase_order_status_history' => 'history_id'] as $table => $key) {
            $state[$table] = DB::table($table)->orderBy($key)->get()->map(fn ($r) => (array) $r)->all();
        }
        return $state;
    }
    /** The eight Module 1 write endpoints, each with a valid payload for an existing record. */
    private function writeRequests(): array
    {
        $supplier = ['supplier_name' => 'Fresh Dairy Co', 'contact_person' => 'Lim', 'phone' => '+60-12-555-0123', 'email' => 'lim@example.com', 'address' => '8 Jalan Susu'];
        return [
            'add supplier' => ['POST', route('module1.suppliers.store'), $supplier + ['supplier_form' => 'create']],
            'edit supplier' => ['PATCH', route('module1.suppliers.update', 41), array_replace($this->supplierData(), ['contact_person' => 'Changed Person']) + ['supplier_form' => 'edit', 'supplier_id' => 41]],
            'delete supplier' => ['DELETE', route('module1.suppliers.destroy', 42), []],
            'create purchase order page' => ['GET', route('module1.purchase-orders.create'), []],
            'submit purchase order' => ['POST', route('module1.purchase-orders.store'), $this->orderPayload()],
            'receive order' => ['POST', route('module1.purchase-orders.receive', 105), ['remarks' => 'Delivered']],
            'cancel order' => ['POST', route('module1.purchase-orders.cancel', 106), ['remarks' => 'No longer needed']],
            'void order' => ['POST', route('module1.purchase-orders.void', 107), ['remarks' => 'Created by mistake']],
        ];
    }

    public function test_every_module1_write_route_uses_the_team_role_admin_middleware_and_read_routes_do_not(): void
    {
        $write = ['suppliers.store', 'suppliers.update', 'suppliers.destroy', 'purchase-orders.create', 'purchase-orders.store', 'purchase-orders.receive', 'purchase-orders.cancel', 'purchase-orders.void'];
        $read = ['suppliers.index', 'purchase-orders.index', 'purchase-orders.receiving', 'purchase-orders.show'];
        $all = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'module1.'));
        $this->assertSame(count($write) + count($read), $all->count(), 'every Module 1 route is classified');
        foreach ($all as $route) {
            $name = substr($route->getName(), strlen('module1.'));
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware, $name);
            in_array($name, $write, true) ? $this->assertContains('role:admin', $middleware, $name) : $this->assertNotContains('role:admin', $middleware, $name);
            // Anything that is not a plain read (GET/HEAD) must be admin-only.
            if (array_diff($route->methods(), ['GET', 'HEAD'])) { $this->assertContains('role:admin', $middleware, $name.' changes data'); }
        }
    }

    public function test_staff_is_rejected_with_403_on_every_write_endpoint_and_nothing_changes(): void
    {
        $this->seedModule1();
        $this->actingAs($this->staff());
        foreach ($this->writeRequests() as $label => [$method, $url, $data]) {
            $before = $this->module1State();
            $this->call($method, $url, $data)->assertForbidden();
            $this->json($method, $url, $data, ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden()
                ->assertJson(['message' => 'You do not have permission to perform this action.']);
            $this->assertSame($before, $this->module1State(), $label.': a rejected Staff request must not change any data');
        }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
        $this->assertDatabaseCount('purchase_order_status_history', 0);
    }

    public function test_the_same_valid_requests_succeed_for_admin_through_the_original_business_layer(): void
    {
        $this->seedModule1();
        $this->actingAs($this->admin());
        $requests = $this->writeRequests();
        $this->call(...$requests['add supplier'])->assertRedirect(route('module1.suppliers.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', ['supplier_name' => 'Fresh Dairy Co']);
        $this->call(...$requests['edit supplier'])->assertRedirect(route('module1.suppliers.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => 41, 'contact_person' => 'Changed Person']);
        $this->call(...$requests['delete supplier'])->assertRedirect(route('module1.suppliers.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('suppliers', ['supplier_id' => 42]);
        $this->call(...$requests['create purchase order page'])->assertOk()->assertSee('Create purchase order')->assertSee('name="submission_token"', false);
        $this->call(...$requests['submit purchase order'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_orders', ['supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 2, 'order_status' => 'Pending', 'order_id' => DB::table('purchase_orders')->max('order_id')]);
        foreach (['receive order' => [105, 'Received'], 'cancel order' => [106, 'Cancelled'], 'void order' => [107, 'Voided']] as $label => [$id, $status]) {
            $this->call(...$requests[$label])->assertRedirect(route('module1.purchase-orders.index'))->assertSessionHas('flash.type', 'success');
            $this->assertDatabaseHas('purchase_orders', ['order_id' => $id, 'order_status' => $status]);
            $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => $id, 'from_status' => 'Pending', 'to_status' => $status]);
        }
    }

    public function test_admin_still_obeys_validation_status_rules_and_referential_rules(): void
    {
        $this->seedModule1();
        $this->actingAs($this->admin());
        // Controlled state transitions: a final order cannot change again, even for Admin (422 for JSON, no history row).
        foreach (['receive', 'cancel', 'void'] as $action) {
            $this->postJson(route('module1.purchase-orders.'.$action, 108), ['remarks' => 'Try again'])->assertUnprocessable();
        }
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 108, 'order_status' => 'Received']);
        // Server-side validation: a reason is required for cancel/void, and invalid order data is refused.
        $this->postJson(route('module1.purchase-orders.cancel', 105), ['remarks' => ''])->assertUnprocessable()->assertJsonValidationErrors('remarks');
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['quantity_ordered' => '0']))->assertUnprocessable()->assertJsonValidationErrors('quantity_ordered');
        $this->postJson(route('module1.purchase-orders.store'), $this->orderPayload(['supplier_id' => 999]))->assertUnprocessable();
        $this->postJson(route('module1.suppliers.store'), ['supplier_name' => ''] + $this->supplierData())->assertUnprocessable()->assertJsonValidationErrors('supplier_name');
        // Referential rule: a supplier that materials or orders reference cannot be deleted.
        $this->delete(route('module1.suppliers.destroy', 41))->assertSessionHasErrors();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => 41]);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
        $this->assertDatabaseCount('purchase_order_status_history', 0);
    }

    public function test_staff_can_view_search_filter_sort_page_and_read_details_and_history(): void
    {
        $this->seedModule1();
        DB::table('purchase_order_status_history')->insert(['order_id' => 108, 'from_status' => 'Pending', 'to_status' => 'Received', 'remarks' => 'Arrived on time', 'changed_at' => '2026-11-16 10:00:00']);
        for ($i = 0; $i < 22; $i++) { DB::table('purchase_orders')->insert(['order_id' => 400 + $i, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 1, 'order_status' => 'Cancelled', 'order_date' => '2026-11-15']); }
        $this->actingAs($this->staff());
        $this->get(route('module1.suppliers.index'))->assertOk()->assertSee('Supplier directory')->assertSee('Sweet Supply')->assertSee('Unused Supplier')
            ->assertViewHas('statCards', fn ($cards) => array_column($cards, 'value') === [2, 26, 3, 1]);
        $this->get(route('module1.suppliers.index', ['supplier_q' => 'Unused']))->assertOk()->assertSee('Unused Supplier')->assertDontSee('Sweet Supply');
        $tracking = $this->get(route('module1.purchase-orders.index'))->assertOk()->assertSee('Purchase order tracking')->assertSee('Page 1 of 2');
        $tracking->assertViewHas('pagination', fn ($p) => $p->perPage() === 20 && $p->total() === 26);
        $this->get(route('module1.purchase-orders.index', ['page' => 2]))->assertOk()->assertSee('Page 2 of 2');
        $this->get(route('module1.purchase-orders.index', ['status' => 'Pending', 'sort' => 'newest']))->assertOk()->assertSee('3 orders match your filters')
            ->assertViewHas('orders', fn ($orders) => array_column($orders, 'order_id') === [105, 106, 107] || array_column($orders, 'order_id') === [107, 106, 105]);
        $this->get(route('module1.purchase-orders.index', ['order_q' => 'PO-0108']))->assertOk()->assertSee('1 order match your filters');
        $this->get(route('module1.purchase-orders.show', 108))->assertOk()->assertSee('Status history')->assertSee('Arrived on time');
        $this->getJson(route('module1.purchase-orders.show', 108))->assertOk()->assertJsonPath('order_id', 108)->assertJsonPath('order_status', 'Received');
        $this->get(route('module1.purchase-orders.receiving'))->assertRedirect(route('module1.purchase-orders.index'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_staff_pages_and_live_search_responses_never_contain_management_controls(): void
    {
        $this->seedModule1();
        $this->actingAs($this->staff());
        $forbidden = ['onclick="addSupplier()"', 'Add Supplier</button>', 'editSupplier(', 'deleteSupplier(', 'id="supplierModal"', 'id="confirmModal"', 'supplierUrls', 'openSupplierForm',
            'openOrderAction(', 'id="orderActionModal"', 'orderActionUrls', 'title="Receive order"', 'title="Cancel Order"', 'title="Void PO"',
            'action="'.route('module1.suppliers.store').'"', route('module1.purchase-orders.create'), '/receive"', '/cancel"', '/void"', '>Create Purchase Order</a>'];
        $pages = [
            'supplier list' => [route('module1.suppliers.index'), []],
            'supplier live search' => [route('module1.suppliers.index', ['supplier_q' => 'Sweet']), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html']],
            'order tracking' => [route('module1.purchase-orders.index'), []],
            'order live search' => [route('module1.purchase-orders.index', ['order_q' => 'Butter', 'status' => 'Pending']), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html']],
            'order details page' => [route('module1.purchase-orders.show', 105), []],
        ];
        foreach ($pages as $label => [$url, $headers]) {
            $html = $this->get($url, $headers)->assertOk()->getContent();
            foreach ($forbidden as $needle) { $this->assertStringNotContainsString($needle, $html, "$label must not contain $needle"); }
        }
        // Permitted read controls stay: View, details dialog with history, search, filters, sort and the pagination target.
        $tracking = $this->get(route('module1.purchase-orders.index'))->getContent();
        $this->assertSame(4, substr_count($tracking, 'title="View purchase order"'));
        foreach (['id="orderDetailsModal"', 'function viewOrder(', 'loadOrderHistory', 'id="order_q"', 'name="status"', 'name="supplier"', 'name="sort"', 'data-module1-search-target="pagination"', 'module1-live-search.js'] as $needle) {
            $this->assertStringContainsString($needle, $tracking, $needle);
        }
        $suppliers = $this->get(route('module1.suppliers.index'))->getContent();
        $this->assertStringContainsString('id="supplier_q"', $suppliers);
        $this->assertStringContainsString('module1-live-search.js', $suppliers);
    }

    public function test_column_counts_match_for_each_role_including_empty_results(): void
    {
        $this->seedModule1();
        foreach (['admin' => [7, 7], 'staff' => [6, 7]] as $role => [$supplierColumns, $orderColumns]) {
            $this->actingAs($role === 'admin' ? $this->admin() : $this->staff());
            $suppliers = $this->get(route('module1.suppliers.index'))->getContent();
            $this->assertSame($supplierColumns, substr_count($this->between($suppliers, '<thead', '</thead>'), '<th '), "$role supplier header");
            $this->assertSame($supplierColumns, substr_count($this->between($suppliers, '<tbody>', '</tr>'), '<td '), "$role supplier row");
            $this->assertSame($supplierColumns === 7, str_contains($suppliers, '>Actions</th>'), "$role supplier Actions column");
            $empty = $this->get(route('module1.suppliers.index', ['supplier_q' => 'no-such-supplier']))->getContent();
            $this->assertStringContainsString('colspan="'.$supplierColumns.'"', $empty, "$role supplier empty state");
            $orders = $this->get(route('module1.purchase-orders.index'))->getContent();
            $this->assertSame($orderColumns, substr_count($this->between($orders, '<thead', '</thead>'), '<th '), "$role order header");
            $this->assertSame($orderColumns, substr_count($this->between($orders, '<tbody>', '</tr>'), '<td '), "$role order row");
            $this->assertStringContainsString('colspan="7"', $this->get(route('module1.purchase-orders.index', ['order_q' => 'no-such-order']))->getContent(), "$role order empty state");
        }
    }

    public function test_admin_sees_every_management_control_only_where_status_rules_allow(): void
    {
        $this->seedModule1();
        $this->actingAs($this->admin());
        $suppliers = $this->get(route('module1.suppliers.index'))->getContent();
        foreach (['onclick="addSupplier()"', 'Add Supplier</button>', 'editSupplier(', 'deleteSupplier(', 'id="supplierModal"', 'id="confirmModal"', '>Actions</th>'] as $needle) { $this->assertStringContainsString($needle, $suppliers, $needle); }
        $this->assertSame(2, substr_count($suppliers, 'title="Edit supplier"'));
        $this->assertSame(3, substr_count($suppliers, 'class="tab-link '));
        $this->assertStringContainsString('>Create Purchase Order</a>', $suppliers);
        $tracking = $this->get(route('module1.purchase-orders.index'))->getContent();
        foreach (['id="orderActionModal"', 'orderActionUrls'] as $needle) { $this->assertStringContainsString($needle, $tracking, $needle); }
        $this->assertSame(4, substr_count($tracking, 'title="View purchase order"'));
        foreach (['title="Receive order"', 'title="Cancel Order"', 'title="Void PO"'] as $action) { $this->assertSame(3, substr_count($tracking, $action), $action); }   // 3 Pending, not the Received one
        $this->assertDoesNotMatchRegularExpression('/openOrderAction\(\{[^\n]*?"order_id":108[^\n]*?\}, "/', $tracking);
    }

    public function test_guests_are_sent_to_login_and_cannot_change_anything(): void
    {
        $this->seedModule1();
        foreach (['module1.suppliers.index', 'module1.purchase-orders.index', 'module1.purchase-orders.create', 'module1.purchase-orders.receiving'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
        $this->get(route('module1.purchase-orders.show', 105))->assertRedirect(route('login'));
        foreach ($this->writeRequests() as $label => [$method, $url, $data]) {
            $before = $this->module1State();
            $this->call($method, $url, $data)->assertRedirect(route('login'));
            $this->json($method, $url, $data)->assertUnauthorized();
            $this->assertSame($before, $this->module1State(), $label);
        }
        $this->assertGuest();
    }

    public function test_an_unknown_role_never_gets_admin_rights(): void
    {
        $this->seedModule1();
        // The users table itself refuses roles other than admin/staff (ENUM in MySQL, CHECK constraint in SQLite)...
        $this->assertThrows(fn () => DB::table('users')->insert(['name' => 'Odd Role', 'email' => 'odd@example.test', 'password' => bcrypt('Password#2026'), 'role' => 'manager']), \Illuminate\Database\QueryException::class);
        // ...and even if a session user carried an unexpected role value (unsaved, in memory only), it is never treated as Admin.
        foreach (['manager', 'Admin', 'ADMIN', ' admin', ''] as $role) {
            $user = $this->staff(); $user->role = $role;
            $this->actingAs($user);
            foreach ($this->writeRequests() as $label => [$method, $url, $data]) {
                $before = $this->module1State();
                $this->call($method, $url, $data)->assertForbidden();
                $this->assertSame($before, $this->module1State(), "role '$role': $label");
            }
            $this->get(route('module1.suppliers.index'))->assertOk()->assertDontSee('Add Supplier</button>', false)->assertDontSee('>Actions</th>', false);
            $user->delete();
        }
    }

    private function between(string $html, string $start, string $end): string
    {
        $from = strpos($html, $start); $this->assertNotFalse($from, $start);
        return substr($html, $from, strpos($html, $end, $from) - $from);
    }
}
