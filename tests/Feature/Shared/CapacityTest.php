<?php
namespace Tests\Feature\Shared;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
// 🧪 ⚡ Capacity: 500 suppliers + 500 POs with bounded pages and eager relationships.
class CapacityTest extends TestCase
{
    public function test_five_hundred_suppliers_and_orders_are_filtered_and_paginated_in_sql(): void
    {
        $this->fixtures(); $suppliers = []; $orders = [];
        for ($i=1; $i<=500; $i++) {
            $suppliers[] = ['supplier_id' => 1000+$i] + array_replace($this->supplierData(), ['supplier_name' => sprintf('Capacity Supplier %03d', $i), 'email' => "capacity$i@example.com"]);
            $orders[] = ['order_id' => 1000+$i, 'supplier_id' => 1000+$i, 'material_id' => 73, 'quantity_ordered' => 2, 'order_status' => 'Pending', 'order_date' => '2026-11-16'];
        }
        DB::table('suppliers')->insert($suppliers); DB::table('purchase_orders')->insert($orders);
        DB::enableQueryLog(); $page = app(PurchaseOrderRepository::class)->listing(['q' => 'Capacity Supplier']);
        $this->assertSame(500, $page->total()); $this->assertCount(20, $page->items());
        foreach ($page->items() as $order) { $this->assertTrue($order->relationLoaded('supplier')); $this->assertTrue($order->relationLoaded('material')); }
        $this->assertLessThanOrEqual(4, count(DB::getQueryLog())); DB::disableQueryLog();
        $this->get(route('module1.purchase-orders.index', ['order_q' => 'Capacity Supplier', 'page' => 25]))->assertOk()->assertSee('of 500')->assertSee('Previous');
        $this->get(route('module1.suppliers.index', ['supplier_q' => 'Capacity Supplier', 'page' => 2]))->assertOk()->assertSee('of 500');
        $this->get(route('module1.purchase-orders.create'))->assertOk()->assertSee('Capacity Supplier 500');
    }
}
