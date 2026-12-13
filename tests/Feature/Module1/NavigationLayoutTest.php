<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
// 🧪 MODULE 1 — Phase 1 layout: statistics, top bar, sidebar, three tabs and receiving inside Order Tracking.
class NavigationLayoutTest extends TestCase
{
    private function orders(array $statuses): void
    {
        $this->fixtures(); DB::table('purchase_orders')->delete();
        foreach ($statuses as $i => $status) {
            DB::table('purchase_orders')->insert(['order_id' => 200 + $i, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 1, 'order_status' => $status, 'order_date' => '2026-11-16']);
        }
    }
    public function test_statistics_cards_are_ordered_labelled_and_counted_from_the_database(): void
    {
        $this->fixtures(); DB::table('purchase_orders')->delete();
        DB::table('suppliers')->insert(['supplier_id' => 42, 'email' => 'second@example.com'] + array_replace($this->supplierData(), ['supplier_name' => 'Second']));
        // 25 orders: more than one page of 20, to prove the cards count every order and not just the visible page.
        $statuses = array_merge(array_fill(0, 12, 'Pending'), array_fill(0, 6, 'Received'), array_fill(0, 4, 'Cancelled'), array_fill(0, 3, 'Voided'));
        foreach ($statuses as $i => $status) {
            DB::table('purchase_orders')->insert(['order_id' => 300 + $i, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 1, 'order_status' => $status, 'order_date' => '2026-11-16']);
        }
        foreach (['module1.suppliers.index', 'module1.purchase-orders.create', 'module1.purchase-orders.index'] as $route) {
            $cards = $this->get(route($route))->assertOk()->viewData('statCards');
            $this->assertSame(['Total Suppliers', 'Total Purchase Orders', 'Pending Orders', 'Received Orders'], array_column($cards, 'label'), $route);
            $this->assertSame([2, 25, 12, 6], array_column($cards, 'value'), $route);
        }
        $this->get(route('module1.purchase-orders.index'))->assertDontSee('Active Purchase Orders')->assertDontSee('Pending POs')
            ->assertViewHas('pagination', fn ($page) => $page->perPage() === 20 && count($page->items()) === 20 && $page->total() === 25);
    }
    public function test_statistics_cards_follow_status_changes_and_new_orders(): void
    {
        $this->fixtures();
        $this->assertSame([1, 1, 1, 0], array_column($this->get(route('module1.suppliers.index'))->viewData('statCards'), 'value'));
        $this->post(route('module1.purchase-orders.store'), $this->orderPayload())->assertSessionHasNoErrors();
        $this->post(route('module1.purchase-orders.receive', 105))->assertRedirect(route('module1.purchase-orders.index'));
        $this->assertSame([1, 2, 1, 1], array_column($this->get(route('module1.suppliers.index'))->viewData('statCards'), 'value'));
        $this->post(route('module1.purchase-orders.void', DB::table('purchase_orders')->max('order_id')), ['remarks' => 'Created by mistake']);
        $this->assertSame([1, 2, 0, 1], array_column($this->get(route('module1.suppliers.index'))->viewData('statCards'), 'value'));
    }
    public function test_module_has_exactly_three_tabs_and_no_receive_order_tab(): void
    {
        $this->fixtures();
        foreach (['module1.suppliers.index' => 'suppliers', 'module1.purchase-orders.create' => 'create-order', 'module1.purchase-orders.index' => 'orders'] as $route => $active) {
            $response = $this->get(route($route))->assertOk();
            $this->assertSame(['Supplier List', 'Create Purchase Order', 'Order Tracking'], array_values($response->viewData('tabLabels')), $route);
            $this->assertSame($active, $response->viewData('activeTab'));
            $this->assertSame(3, substr_count($response->getContent(), 'class="tab-link '), $route);
            $response->assertDontSee('Receive Order</a>', false)->assertDontSee('purchase-orders/receiving');
        }
    }
    public function test_old_receiving_page_redirects_to_order_tracking_and_keeps_the_search_term(): void
    {
        $this->fixtures();
        $this->get(route('module1.purchase-orders.receiving'))->assertRedirect(route('module1.purchase-orders.index'));
        $this->get('/module1/purchase-orders/receiving?order_q=Butter')->assertRedirect(route('module1.purchase-orders.index', ['order_q' => 'Butter']));
        $this->followingRedirects()->get('/module1_supplier_order.php?tab=receive')->assertOk()->assertSee('Purchase order tracking')->assertSee('Butter');
        $this->followingRedirects()->get('/module1/purchase-orders/receiving?order_q=Butter')->assertOk()->assertSee('value="Butter"', false);
    }
    public function test_receive_cancel_and_void_actions_are_offered_only_for_pending_orders(): void
    {
        $this->orders(['Pending', 'Received', 'Cancelled', 'Voided']);
        $html = $this->get(route('module1.purchase-orders.index'))->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, 'title="View purchase order"'));
        foreach (['title="Receive order"', 'title="Cancel Order"', 'title="Void PO"'] as $action) { $this->assertSame(1, substr_count($html, $action), $action); }
        $this->assertSame(3, preg_match_all('/openOrderAction\(\{[^\n]*?"order_id":200[^\n]*?\}, "(receive|cancel|void)"\)/', $html));
        $this->assertDoesNotMatchRegularExpression('/openOrderAction\(\{[^\n]*?"order_id":20[123][^\n]*?\}, "/', $html);
        $this->assertStringNotContainsString('updateOrder(', $html);
    }
    public function test_receiving_from_order_tracking_still_uses_the_locked_audited_endpoint(): void
    {
        $this->fixtures();
        $this->post(route('module1.purchase-orders.receive', 105))->assertRedirect(route('module1.purchase-orders.index'))->assertSessionHas('flash.type', 'success');
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Received']);
        $this->assertDatabaseHas('purchase_order_status_history', ['order_id' => 105, 'from_status' => 'Pending', 'to_status' => 'Received']);
        $this->postJson(route('module1.purchase-orders.receive', 105))->assertUnprocessable();
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
        $this->get(route('module1.purchase-orders.index'))->assertDontSee('title="Receive order"', false);
    }
    public function test_top_bar_removes_prototype_controls_and_shows_the_signed_in_user_role_and_sign_out(): void
    {
        // Updated for the integrated team sign-in (Phase 2B): the static "AD / Admin / Administrator" chip became the signed-in user's
        // initials, name and role label (Admin or Staff), and a real POST sign-out form replaced the old dead "Sign out" link.
        $this->fixtures();
        foreach ([['Store Admin', 'admin', 'ST', 'Admin', 'Staff'], ['Kitchen Staff', 'staff', 'KI', 'Staff', 'Admin']] as [$name, $role, $initials, $label, $otherLabel]) {
            $this->actingAs(\App\Shared\Models\User::create(['name' => $name, 'email' => $role.'.topbar@example.test', 'password' => 'Password#2026', 'role' => $role]));
            $page = $this->get(route('module1.suppliers.index'))->assertOk();
            foreach (['PROTOTYPE SWITCHER', 'class="prototype-bar', 'CURRENT VIEW', 'VIEW 1', 'aria-label="Notifications"', 'fa-bell', 'Profile settings', '<details', 'fa-chevron-down', '>AD<', '>Administrator<', '>'.$otherLabel.'<'] as $removed) { $page->assertDontSee($removed, false); }
            $page->assertSee('Suka Dessert', false)->assertSee('- Inventory System', false)->assertSee('>'.$initials.'<', false)->assertSee('>'.$name.'<', false)->assertSee('>'.$label.'<', false)
                ->assertSee('aria-label="Open navigation"', false)->assertSee('toggleSidebar()', false)
                ->assertSee('top-0 z-30', false)->assertSee('top-[72px]', false)->assertSee('pt-[104px]', false)->assertDontSee('top-[104px]', false)->assertDontSee('pt-[136px]', false);
            // Exactly one sign-out control: a CSRF-protected POST form to the shared logout route (no "#" placeholder link).
            $html = $page->getContent();
            $this->assertSame(1, substr_count($html, 'Sign out'), $role);
            $this->assertSame(1, substr_count($html, '<form method="POST" action="'.route('logout').'">'), $role);
            $this->assertMatchesRegularExpression('#<form method="POST" action="'.preg_quote(route('logout'), '#').'"><input type="hidden" name="_token" value="[^"]+"[^>]*><button type="submit"[^>]*>.*?Sign out</span></button></form>#s', $html);
            $this->assertStringNotContainsString('href="#">Sign out', $html);
            // The old module links belong to the sidebar only: each destination appears once in the sidebar and not in a top switcher.
            $this->assertSame(1, substr_count($html, 'href="'.route('module2.batches.index').'"'), $role);
            $this->assertSame(1, substr_count($html, 'href="'.route('module3.materials.index').'"'), $role);
            $this->assertSame(1, substr_count($html, 'href="'.route('dashboard').'"'), $role);
        }
    }
    public function test_staff_sees_two_module_tabs_and_no_create_purchase_order_link(): void
    {
        $this->fixtures();
        $this->actingAs($this->makeUser('staff'));
        foreach (['module1.suppliers.index' => 'suppliers', 'module1.purchase-orders.index' => 'orders'] as $route => $active) {
            $response = $this->get(route($route))->assertOk();
            $this->assertSame($active, $response->viewData('activeTab'));
            $html = $response->getContent();
            $this->assertSame(2, substr_count($html, 'class="tab-link '), $route);
            $this->assertMatchesRegularExpression('#class="tab-link [^"]*" href="[^"]*/module1/suppliers">Supplier List</a>.*class="tab-link [^"]*" href="[^"]*/module1/purchase-orders">Order Tracking</a>#s', $html);
            $this->assertStringNotContainsString('>Create Purchase Order</a>', $html, $route);
            $this->assertStringNotContainsString('href="'.route('module1.purchase-orders.create').'"', $html, $route);
            // The shared sidebar (four items, Supplier & Order active) is the same for Staff.
            $this->assertSame(4, substr_count($html, 'class="nav-item '), $route);
        }
    }
    public function test_sidebar_keeps_four_items_in_order_and_removes_welcome_reports_settings_and_reminder(): void
    {
        $this->fixtures();
        $html = $this->get(route('module1.purchase-orders.index'))->assertOk()->getContent();
        $positions = array_map(fn ($label) => strpos($html, $label), ['> Dashboard</a>', '> Inventory &amp; Expiry</a>', '> Supplier &amp; Order</a>', '> Ingredient &amp; Raw Material</a>']);
        $this->assertNotContains(false, $positions); $sorted = $positions; sort($sorted); $this->assertSame($sorted, $positions);
        $this->assertSame(4, substr_count($html, 'class="nav-item '));
        $this->assertSame(1, substr_count($html, 'nav-item active'));
        $this->assertMatchesRegularExpression('#nav-item active[^>]*href="[^"]*/module1/suppliers"[^>]*>.*Supplier &amp; Order#s', $html);
        foreach (['Welcome back', '> Reports</a>', 'fa-chart-pie', 'Settings', 'fa-gear', 'Order reminder', 'Review pending supplier orders'] as $removed) { $this->assertStringNotContainsString($removed, $html, $removed); }
        $this->assertStringContainsString('src="'.asset('sukadessertlogo.jpg').'"', $html);
        $this->assertStringContainsString('font-bold text-[#3B2A2A]">Suka Dessert</div>', $html);
    }
}
