<?php
namespace Tests\Feature\Module1;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiveSearchTest extends TestCase
{
    public function test_existing_supplier_get_route_serves_live_search_markup_and_all_search_fields(): void
    {
        $this->fixtures();
        foreach (['Sweet', 'Aisha', 'aisha@example.com'] as $term) {
            $this->get('/module1/suppliers?'.http_build_query(['supplier_q' => $term]), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()->assertSee('Sweet Supply')->assertSee('data-module1-live-search', false)
                ->assertSee('data-module1-search-target="pagination"', false)->assertSee('module1-live-search.js');
        }
        $this->get('/module1/suppliers?supplier_q=does-not-exist')->assertOk()->assertSee('No suppliers found.');
        $this->get('/module1/suppliers?supplier_q=')->assertOk()->assertSee('Sweet Supply');
    }

    public function test_order_ajax_search_keeps_filters_pagination_validation_and_bounded_queries(): void
    {
        $this->fixtures();
        for ($i = 106; $i <= 130; $i++) {
            DB::table('purchase_orders')->insert(['order_id'=>$i, 'supplier_id'=>41, 'material_id'=>73,
                'quantity_ordered'=>3, 'order_status'=>'Pending', 'order_date'=>'2026-11-16']);
        }
        $params=['order_q'=>'Butter','status'=>'Pending','supplier'=>41,'from'=>'2026-11-01','to'=>'2026-11-30','sort'=>'newest'];
        DB::flushQueryLog(); DB::enableQueryLog();
        $response=$this->get('/module1/purchase-orders?'.http_build_query($params), ['X-Requested-With'=>'XMLHttpRequest']);
        $queries=DB::getQueryLog(); DB::disableQueryLog();
        $response->assertOk()->assertSee('26 orders')->assertSee('Page 1 of 2')->assertSee('PO-0130')
            ->assertSee('data-module1-search-target="count"', false)->assertSee('data-module1-search-input', false);
        $this->assertCount(7,$queries);
        $this->assertStringContainsString('limit 20 offset 0',$queries[4]['query']);
        $response->assertSee('order_q=Butter',false)->assertSee('status=Pending',false)->assertSee('supplier=41',false)
            ->assertSee('from=2026-11-01',false)->assertSee('to=2026-11-30',false)->assertSee('sort=newest',false);
        $this->get('/module1/purchase-orders?'.http_build_query($params+['page'=>2]))
            ->assertOk()->assertSee('Page 2 of 2')->assertSee('PO-0105');
        $this->get('/module1/purchase-orders?order_q=does-not-exist')->assertOk()->assertSee('No purchase orders match');
        $this->get('/module1/purchase-orders?order_q='.str_repeat('a',101))->assertStatus(422);
    }
}
