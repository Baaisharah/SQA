<?php
namespace Tests\Feature\Module1;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// 🧪 MODULE 1 — Improvement 12: Order Tracking pagination presentation. The paginator (20 per page, database-side,
// filters appended by the repository) is unchanged; these tests cover only how its pages are rendered.
class OrderTrackingPaginationTest extends TestCase
{
    private function orders(int $count, array $extra = []): void
    {
        $this->fixtures(); // supplier 41, material 73 and order 105
        for ($i = 1; $i < $count; $i++) {
            DB::table('purchase_orders')->insert(['order_id' => 200 + $i, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 1,
                'order_status' => 'Pending', 'order_date' => '2026-11-16'] + $extra);
        }
    }
    /** Page labels in display order; null marks an ellipsis. */
    private function slots(string $html): array
    {
        preg_match('~<ul class="order-1[^"]*">(.*?)</ul>~s', $html, $ul);
        preg_match_all('~<li>\s*(?:<span[^>]*aria-hidden="true"><i class="fa-solid fa-ellipsis"></i></span>|<span[^>]*aria-current="page">(\d+)</span>|<a[^>]*>(\d+)</a>)\s*</li>~s', $ul[1] ?? '', $m, PREG_SET_ORDER);
        return array_map(fn ($x) => ($x[1] ?? '') !== '' ? (int) $x[1] : (($x[2] ?? '') !== '' ? (int) $x[2] : null), $m);
    }

    public function test_pagination_is_rendered_beneath_the_table_with_a_seven_slot_window(): void
    {
        $this->orders(250); // 13 pages
        $first = $this->get('/module1/purchase-orders')->assertOk();
        $html = $first->getContent();
        $this->assertSame(1, substr_count($html, 'data-module1-search-target="pagination"'), 'one pagination target only');
        $this->assertTrue(strpos($html, 'data-module1-search-target="results"') < strpos($html, 'data-module1-search-target="pagination"')
            && strpos($html, 'data-module1-search-target="pagination"') < strpos($html, 'data-module1-search-target="summary"'), 'table, then pagination, then summary');
        $this->assertSame([1, 2, 3, 4, 5, null, 13], $this->slots($html));
        $first->assertSee('aria-current="page">1</span>', false)->assertSee('Page 1 of 13')->assertSee('Showing 1–20 of 250 purchase orders.')
            ->assertSee('aria-disabled="true"><i class="fa-solid fa-chevron-left text-[11px]" aria-hidden="true"></i>Previous</span>', false)
            ->assertSee('rel="next" href="'.e(url('/module1/purchase-orders?page=2')).'">Next<', false);
        $this->assertSame([1, null, 6, 7, 8, null, 13], $this->slots($this->get('/module1/purchase-orders?page=7')->assertSee('Page 7 of 13')->getContent()));
        $last = $this->get('/module1/purchase-orders?page=13')->assertSee('Page 13 of 13')->assertSee('Showing 241–250 of 250')
            ->assertSee('aria-disabled="true">Next<i', false)->assertSee('rel="prev"', false);
        $this->assertSame([1, null, 9, 10, 11, 12, 13], $this->slots($last->getContent()));
        $this->assertSame(10, count($last->viewData('orders')));
        $this->assertSame(20, $last->viewData('pagination')->perPage());
    }

    public function test_page_links_keep_filters_and_small_result_sets_show_no_controls(): void
    {
        $this->orders(45);
        $html = $this->get('/module1/purchase-orders?status=Pending&sort=newest')->assertSee('Page 1 of 3')->getContent();
        $this->assertSame([1, 2, 3], $this->slots($html), 'no ellipsis when every page fits');
        preg_match_all('~aria-label="Go to page (\d+)" href="([^"]+)"~', $html, $links, PREG_SET_ORDER);
        $this->assertCount(2, $links);
        foreach ($links as [, $page, $href]) {
            parse_str(parse_url(html_entity_decode($href), PHP_URL_QUERY), $q);
            $this->assertSame(['status' => 'Pending', 'sort' => 'newest', 'page' => $page], $q);
        }
        $single = $this->get('/module1/purchase-orders?order_q=PO-0105')->assertOk()->assertSee('Showing 1 of 1 purchase order.');
        $this->assertStringNotContainsString('aria-label="Purchase order pages"', $single->getContent());
        $this->assertStringNotContainsString('Page 1 of', $single->getContent());
    }

    public function test_supplier_list_keeps_the_shared_pagination_and_width(): void
    {
        $this->fixtures();
        for ($i = 1; $i <= 25; $i++) { DB::table('suppliers')->insert(['supplier_id' => 500 + $i] + array_merge($this->supplierData(), ['supplier_name' => sprintf('Supplier %02d', $i), 'email' => "s$i@example.com"])); }
        $html = $this->get('/module1/suppliers')->assertOk()->assertSee('max-w-[1500px]', false)->assertSee('Page 1 of 2')->getContent();
        $this->assertSame(1, substr_count($html, 'data-module1-search-target="pagination"'));
        $this->assertStringNotContainsString('aria-label="Purchase order pages"', $html);
        $this->get('/module1/purchase-orders')->assertSee('max-w-[1840px]', false);
    }
}
