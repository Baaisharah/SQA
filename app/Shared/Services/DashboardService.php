<?php
namespace App\Shared\Services;

use Illuminate\Support\Facades\DB;

// 🔗 Shared read-only projection: aggregates existing tables without invoking module workflows.
class DashboardService
{
    public function data(): array
    {
        $totalRawMaterials = DB::table('raw_materials')->count();
        $lowStockRawMaterials = DB::table('raw_materials')->whereColumn('quantity_in_stock', '<=', 'reorder_level')->count();
        $freshAndExpiringBatches = DB::table('dessert_batches')->whereIn('status', ['Fresh', 'Expiring Soon'])->count();
        $pendingPurchaseOrders = DB::table('purchase_orders')->where('order_status', 'Pending')->count();
        $lowStockItems = DB::table('raw_materials')->whereColumn('quantity_in_stock', '<=', 'reorder_level')->orderBy('quantity_in_stock')->orderBy('material_name')->limit(6)->get(['material_id', 'material_name', 'quantity_in_stock', 'reorder_level', 'unit'])->map(fn ($r) => (array) $r)->all();
        $urgentExpiryItems = DB::table('dessert_batches')->where('expiry_date', '<=', today()->addDays(2)->toDateString())->orderBy('expiry_date')->orderByDesc('batch_id')->limit(6)->get(['batch_id', 'item_name', 'quantity', 'expiry_date'])->map(function ($r) {
            $data = (array) $r;
            // Preserve the dashboard's existing two-day urgency display (Module 2 uses three).
            $data['status'] = $r->expiry_date < today()->toDateString() ? 'Expired' : 'Expiring Soon';
            return $data;
        })->all();
        $healthyStock = DB::table('raw_materials')->whereColumn('quantity_in_stock', '>', 'reorder_level')->count();
        $lowStockOverview = DB::table('raw_materials')->where('quantity_in_stock', '>', 0)->whereColumn('quantity_in_stock', '<=', 'reorder_level')->count();
        $expiringSoonOverview = DB::table('dessert_batches')->where('status', 'Expiring Soon')->count();
        $outOfStockOverview = DB::table('raw_materials')->where('quantity_in_stock', '<=', 0)->count();
        $recentOrders = DB::table('purchase_orders as po')->join('suppliers as s', 's.supplier_id', '=', 'po.supplier_id')->orderByDesc('po.order_date')->orderByDesc('po.order_id')->limit(6)->get(['po.order_id', 's.supplier_name', 'po.quantity_ordered as total_items', 'po.order_status'])->map(fn ($r) => (array) $r)->all();
        $overviewTotal = max(1, $healthyStock + $lowStockOverview + $expiringSoonOverview + $outOfStockOverview);
        $healthyPct = (int) round($healthyStock / $overviewTotal * 100); $lowPct = (int) round($lowStockOverview / $overviewTotal * 100);
        $expiringPct = (int) round($expiringSoonOverview / $overviewTotal * 100); $outPct = 100 - $healthyPct - $lowPct - $expiringPct;
        $brandTitle = 'Suka Dessert - Inventory Central'; $brandBadge = 'v1.0.4 SQA LIVE';
        return compact('totalRawMaterials', 'lowStockRawMaterials', 'freshAndExpiringBatches', 'pendingPurchaseOrders', 'lowStockItems', 'urgentExpiryItems', 'healthyStock', 'lowStockOverview', 'expiringSoonOverview', 'outOfStockOverview', 'recentOrders', 'healthyPct', 'lowPct', 'expiringPct', 'outPct', 'brandTitle', 'brandBadge');
    }
}
