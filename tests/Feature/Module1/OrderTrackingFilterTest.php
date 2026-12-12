<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
// 🧪 MODULE 1 — Phase 3: Order Tracking search, filters, sorting, pagination and malformed-request handling (CAP-01, CAP-02).
class OrderTrackingFilterTest extends TestCase
{
    private function po(int $id, int $supplier, int $material, string $status, string $date, string $qty = '1.00'): void
    {
        DB::table('purchase_orders')->insert(['order_id' => $id, 'supplier_id' => $supplier, 'material_id' => $material, 'quantity_ordered' => $qty, 'order_status' => $status, 'order_date' => $date]);
    }
    /** Supplier 41 Sweet Supply/Butter, 42 Cocoa Co/Cocoa, 43 "50%_Off Foods"/Flour. */
    private function data(): void
    {
        $this->fixtures(); DB::table('purchase_orders')->delete();
        DB::table('suppliers')->insert([['supplier_id' => 42, 'email' => 'c@example.com'] + array_merge($this->supplierData(), ['supplier_name' => 'Cocoa Co']), ['supplier_id' => 43, 'email' => 'f@example.com'] + array_merge($this->supplierData(), ['supplier_name' => '50%_Off Foods'])]);
        DB::table('raw_materials')->insert([['material_id' => 74] + array_merge($this->materialData(), ['material_name' => 'Cocoa Powder', 'supplier_id' => 42]), ['material_id' => 75] + array_merge($this->materialData(), ['material_name' => 'Flour', 'unit' => 'pieces', 'supplier_id' => 43])]);
        $this->po(1585, 41, 73, 'Pending', '2026-11-10'); $this->po(1586, 42, 74, 'Received', '2026-11-12'); $this->po(1587, 43, 75, 'Cancelled', '2026-11-14'); $this->po(1588, 41, 73, 'Voided', '2026-11-16'); $this->po(1589, 42, 74, 'Pending', '2026-11-16');
    }
    private function ids(array $query): array { return array_column($this->get(route('module1.purchase-orders.index', $query))->assertOk()->viewData('orders'), 'order_id'); }

    public function test_search_finds_po_number_supplier_material_and_status(): void
    {
        $this->data();
        foreach (['PO-1585', 'po-1585', 'PO 1585', '1585', '01585'] as $q) { $this->assertSame([1585], $this->ids(['order_q' => $q]), $q); }
        $this->assertEqualsCanonicalizing([1586, 1589], $this->ids(['order_q' => 'Cocoa Co']));
        $this->assertEqualsCanonicalizing([1586, 1589], $this->ids(['order_q' => 'cocoa powder']));
        $this->assertEqualsCanonicalizing([1585, 1589], $this->ids(['order_q' => 'pending']));
        $this->assertSame([], $this->ids(['order_q' => 'PO-9999']));
    }
    public function test_like_wildcards_are_literal_characters(): void
    {
        $this->data();
        $this->assertSame([1587], $this->ids(['order_q' => '50%_Off']));
        $this->assertSame([1587], $this->ids(['order_q' => '%_']));
        $this->assertSame([1587], $this->ids(['order_q' => '%']));                     // '%' matches only text that really contains a percent sign
        $this->assertSame([], $this->ids(['order_q' => 'Co_oa']));                      // '_' must not stand for any letter
        $this->assertSame([], $this->ids(['order_q' => 'Sw%Supply']));
    }
    public function test_filters_work_alone_and_together(): void
    {
        $this->data();
        $this->assertEqualsCanonicalizing([1585, 1589], $this->ids(['status' => 'Pending']));
        $this->assertEqualsCanonicalizing([1586, 1589], $this->ids(['supplier' => 42]));
        $this->assertSame([1589], $this->ids(['supplier' => 42, 'status' => 'Pending']));
        $this->assertEqualsCanonicalizing([1587, 1588, 1589], $this->ids(['from' => '2026-11-14']));
        $this->assertEqualsCanonicalizing([1585, 1586, 1587], $this->ids(['to' => '2026-11-14']));
        $this->assertSame([1586, 1587], $this->ids(['from' => '2026-11-12', 'to' => '2026-11-14', 'sort' => 'oldest']));
        $this->assertSame([1589], $this->ids(['order_q' => 'cocoa', 'status' => 'Pending', 'supplier' => 42, 'from' => '2026-11-16', 'to' => '2026-11-16']));
        $this->assertSame([1588], $this->ids(['order_q' => 'Sweet', 'status' => 'Voided']));
    }
    public function test_sorting_options_and_default_are_deterministic(): void
    {
        $this->data();
        $this->assertSame([1589, 1585, 1586, 1587, 1588], $this->ids([]), 'default = Pending First (then Received, Cancelled, Voided; newest within a status)');
        $this->assertSame($this->ids([]), $this->ids(['sort' => 'pending_first']));
        $this->assertSame([1589, 1588, 1587, 1586, 1585], $this->ids(['sort' => 'newest']), 'same date: higher PO number first');
        $this->assertSame([1585, 1586, 1587, 1588, 1589], $this->ids(['sort' => 'oldest']));
    }
    public function test_pagination_keeps_filters_and_counts_matches(): void
    {
        $this->data();
        for ($i = 0; $i < 25; $i++) { $this->po(2000 + $i, 41, 73, 'Received', '2026-10-01'); }
        $page1 = $this->get(route('module1.purchase-orders.index', ['status' => 'Received', 'supplier' => 41, 'sort' => 'oldest']))->assertOk();
        $this->assertSame(20, count($page1->viewData('orders'))); $this->assertSame(25, $page1->viewData('pagination')->total());
        $page1->assertSee('25 orders match your filters')->assertSee('Showing 1–20 of 25');
        $next = $page1->viewData('pagination')->nextPageUrl();
        foreach (['status=Received', 'supplier=41', 'sort=oldest', 'page=2'] as $part) { $this->assertStringContainsString($part, $next); }
        $page2 = $this->get($next)->assertOk(); $this->assertSame(5, count($page2->viewData('orders')));
        $this->assertSame([], array_intersect(array_column($page1->viewData('orders'), 'order_id'), array_column($page2->viewData('orders'), 'order_id')), 'stable pages: no overlaps');
        $this->assertSame(20, $this->get(route('module1.purchase-orders.index'))->viewData('pagination')->perPage());
    }
    public function test_filter_form_keeps_values_and_offers_reset_and_empty_state(): void
    {
        $this->data();
        $html = $this->get(route('module1.purchase-orders.index', ['order_q' => 'Cocoa', 'status' => 'Pending', 'supplier' => 42, 'from' => '2026-11-01', 'to' => '2026-11-30', 'sort' => 'oldest']))->assertOk()->getContent();
        foreach (['value="Cocoa"', 'value="2026-11-01"', 'value="2026-11-30"'] as $v) { $this->assertStringContainsString($v, $html); }
        $this->assertMatchesRegularExpression('/<option value="Pending"\s+selected/', $html); $this->assertMatchesRegularExpression('/<option value="42"\s+selected/', $html); $this->assertMatchesRegularExpression('/<option value="oldest"\s+selected/', $html);
        foreach (['All Statuses', 'All Suppliers', 'Newest First', 'Oldest First', 'Pending First', 'Reset Filters', 'From date', 'To date'] as $label) { $this->assertStringContainsString($label, $html); }
        $this->get(route('module1.purchase-orders.index', ['order_q' => 'nothing-matches']))->assertOk()->assertSee('No purchase orders match your search or filters.')->assertSee('reset the filters')->assertSee('0 orders match your filters');
        $this->get(route('module1.purchase-orders.index'))->assertDontSee('No purchase orders match')->assertSee('5 orders in total');
    }
    public function test_all_existing_columns_and_actions_remain(): void
    {
        $this->data();
        $html = $this->get(route('module1.purchase-orders.index'))->getContent();
        foreach (['PO No.', 'Supplier', 'Material', 'Quantity', 'Order Date', 'Status', 'Actions', 'title="View purchase order"', 'title="Receive order"', 'title="Cancel Order"', 'title="Void PO"'] as $part) { $this->assertStringContainsString($part, $html); }
    }
    public function test_listing_uses_database_side_work_and_eager_loading(): void
    {
        $this->data(); for ($i = 0; $i < 30; $i++) { $this->po(3000 + $i, 42, 74, 'Pending', '2026-11-01'); }
        DB::enableQueryLog(); $this->get(route('module1.purchase-orders.index', ['order_q' => 'Cocoa', 'status' => 'Pending', 'sort' => 'newest']))->assertOk(); $queries = DB::getQueryLog(); DB::disableQueryLog();
        $sql = collect($queries)->pluck('query')->implode("\n");
        $this->assertLessThanOrEqual(10, count($queries), 'no N+1: a fixed number of queries regardless of the 20 rows shown');
        $this->assertMatchesRegularExpression('/select \* from "purchase_orders".*order by .*limit 20/is', $sql);
        $this->assertStringContainsString('limit 20', $sql);
    }
    public function test_malformed_filters_never_cause_a_server_error(): void
    {
        $this->data();
        foreach ([['order_q' => ['x']], ['status' => ['Pending']], ['status' => 'Hacked'], ['supplier' => ['1']], ['supplier' => 'abc'], ['supplier' => '99999999999999999999'], ['supplier' => '999999'], ['from' => '2026-02-30'], ['from' => ['2026-01-01']], ['to' => 'yesterday'], ['sort' => 'DROP TABLE'], ['sort' => ['newest']], ['order_q' => str_repeat('x', 101)], ['page' => 'abc'], ['page' => ['1']], ['page' => '-5']] as $query) {
            $r = $this->get(route('module1.purchase-orders.index', $query));
            $this->assertContains($r->getStatusCode(), [200, 422], json_encode($query).' -> '.$r->getStatusCode());
            $this->assertNotSame(500, $r->getStatusCode());
        }
        $this->get('/module1/purchase-orders?status=Hacked')->assertStatus(422)->assertSee('status filter is not valid')->assertSee('Cocoa Co', false)->assertSee('Showing');
        $this->get('/module1/purchase-orders?from=2026-11-20&to=2026-11-01')->assertStatus(422)->assertSee('cannot be earlier');
        $this->get('/module1/purchase-orders?supplier=999999')->assertStatus(422)->assertSee('does not exist');
        $this->get('/module1/suppliers?supplier_q[]=x')->assertOk();
        $this->get('/module1/purchase-orders/receiving?order_q[]=x')->assertRedirect(route('module1.purchase-orders.index'));
    }
    public function test_invalid_filters_are_not_copied_into_pagination_links(): void
    {
        $this->data(); for ($i = 0; $i < 25; $i++) { $this->po(4000 + $i, 41, 73, 'Pending', '2026-11-01'); }
        $next = $this->get('/module1/purchase-orders?status=Pending&sort=bogus&from=nope')->assertStatus(422)->viewData('pagination')->nextPageUrl();
        $this->assertStringContainsString('status=Pending', $next); $this->assertStringNotContainsString('bogus', $next); $this->assertStringNotContainsString('nope', $next);
        $this->get($next)->assertOk();
    }
    public function test_supplier_search_treats_wildcards_literally(): void
    {
        $this->data();
        $names = fn ($q) => array_column($this->get(route('module1.suppliers.index', ['supplier_q' => $q]))->assertOk()->viewData('suppliers'), 'supplier_name');
        $this->assertSame(['50%_Off Foods'], $names('50%_')); $this->assertSame([], $names('Co_oa')); $this->assertSame([], $names('%%'));
    }
}
