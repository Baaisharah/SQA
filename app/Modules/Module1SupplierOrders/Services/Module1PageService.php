<?php
namespace App\Modules\Module1SupplierOrders\Services;

use App\Modules\Module1SupplierOrders\Policies\OrderQuantityPolicy;
use App\Modules\Module1SupplierOrders\Repositories\SupplierRepository;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Support\OrderListingFilters;
use Illuminate\Support\Str;

// 📦 MODULE 1 | 🧠 Service: read models for the preserved supplier/PO UI.
class Module1PageService
{
    public function __construct(private SupplierRepository $suppliers, private PurchaseOrderRepository $orders, private OrderQuantityPolicy $quantities) {}
    public function data(string $tab, array $filters = []): array
    {
        // Search text must be a plain string; arrays or oversized text from a crafted query string are ignored, never cast.
        $supplierSearch = is_string($filters['supplier_q'] ?? null) ? mb_substr(trim($filters['supplier_q']), 0, 100) : '';
        $orderFilters = $filters['orders'] ?? ['q' => '', 'status' => '', 'supplier' => null, 'from' => null, 'to' => null, 'sort' => OrderListingFilters::DEFAULT_SORT];
        $filterErrors = $filters['filter_errors'] ?? [];
        $filterSuppliers = $tab === 'orders' ? $this->suppliers->options() : [];
        if ($tab === 'orders' && $orderFilters['supplier'] && !in_array($orderFilters['supplier'], array_column($filterSuppliers, 'supplier_id'), true)) {
            $filterErrors[] = 'The selected supplier does not exist, so the supplier filter was ignored.'; $orderFilters['supplier'] = null;
        }
        $orderSearch = $orderFilters['q'];
        $stats = $this->orders->stats(); $stats['total_suppliers'] = $this->suppliers->count();
        $supplierPage = $tab === 'suppliers' ? $this->suppliers->listing($supplierSearch) : null;
        $orderPage = $tab === 'orders' ? $this->orders->listing($orderFilters) : null;
        // Create page: every supplier with only its own materials (two queries); the browser filters, the server re-validates.
        $withMaterials = $tab === 'create-order' ? $this->suppliers->optionsWithMaterials() : [];
        $suppliers = $tab === 'create-order' ? array_map(fn ($s) => ['supplier_id' => $s['supplier_id'], 'supplier_name' => $s['supplier_name']], $withMaterials) : ($supplierPage?->items() ?? []);
        $orders = array_map(fn ($order) => $this->orderData($order), $orderPage?->items() ?? []);
        return [
            'activeTab' => $tab, 'supplierSearch' => $supplierSearch, 'orderSearch' => $orderSearch,
            'orderFilters' => $orderFilters, 'filterErrors' => $filterErrors, 'filterSuppliers' => $filterSuppliers, 'filtersActive' => OrderListingFilters::active($orderFilters), 'sortOptions' => OrderListingFilters::SORTS, 'statusOptions' => OrderListingFilters::STATUSES,
            'suppliers' => $suppliers, 'orders' => $orders, 'stats' => $stats,
            'materialsBySupplier' => $this->materialsBySupplier($withMaterials),
            'submissionToken' => $tab === 'create-order' ? (string) Str::uuid() : null,
            'pagination' => $supplierPage ?? $orderPage, 'today' => today(), 'flash' => session('flash'),
            'tabLabels' => ['suppliers' => 'Supplier List', 'create-order' => 'Create Purchase Order', 'orders' => 'Order Tracking'],
            'statCards' => [
                ['label' => 'Total Suppliers', 'value' => $stats['total_suppliers'], 'icon' => 'fa-truck-field', 'class' => 'stat-coral'],
                ['label' => 'Total Purchase Orders', 'value' => $stats['total_orders'], 'icon' => 'fa-boxes-stacked', 'class' => 'stat-green'],
                ['label' => 'Pending Orders', 'value' => $stats['pending_orders'], 'icon' => 'fa-clock', 'class' => 'stat-orange'],
                ['label' => 'Received Orders', 'value' => $stats['received_orders'], 'icon' => 'fa-circle-check', 'class' => 'stat-red'],
            ],
        ];
    }
    /** supplier_id => [{id, name, unit, countable}]; suppliers without materials are simply absent. */
    private function materialsBySupplier(array $suppliers): array
    {
        $map = [];
        foreach ($suppliers as $supplier) {
            if (!$supplier['materials']) { continue; }
            $map[$supplier['supplier_id']] = array_map(fn ($m) => ['id' => $m['material_id'], 'name' => $m['material_name'], 'unit' => $m['unit'], 'countable' => $this->quantities->isCountable($m['unit'])], $supplier['materials']);
        }
        return $map;
    }
    /**
     * The unit shown for an order is the one recorded when it was created. Older orders never recorded one, so they
     * fall back to the material's current unit and are flagged (unit_source = current) so the screens can say so.
     */
    public const DISPLAY_TIMEZONE = 'Asia/Kuala_Lumpur';

    public function orderData($order): array
    {
        $recorded = $order->unit_snapshot !== null && $order->unit_snapshot !== '';
        $unit = $recorded ? $order->unit_snapshot : $order->material->unit;
        $data = array_merge($order->toArray(), [
            'supplier_name' => $order->supplier->supplier_name, 'material_name' => $order->material->material_name,
            'unit' => $unit, 'unit_source' => $recorded ? 'recorded' : 'current',
            'quantity_display' => $this->quantityText($order->quantity_ordered, $unit),   // display only: the stored value is never changed
            'order_date_display' => date('d M Y', strtotime((string) $order->order_date)),
        ]);
        if ($order->relationLoaded('statusHistory')) { $data['timeline'] = $this->timeline($order); }
        return $data;
    }
    /** 14.00 pieces -> "14"; 1.13 kg stays "1.13"; measured units keep their stored two decimals. */
    public function quantityText(mixed $quantity, string $unit): string
    {
        $text = (string) $quantity;
        return $this->quantities->isCountable($unit) && preg_match('/^(\d+)\.0+$/', $text, $m) ? $m[1] : $text;
    }
    /**
     * Chronological history for display. Stored timestamps are wall-clock values in the application timezone
     * (the datetime cast reads them that way), so they are converted once to Malaysia time and never re-shifted.
     * Imported baseline rows are labelled as such; nothing is invented for orders that predate history.
     */
    private function timeline($order): array
    {
        return $order->statusHistory->sortBy(fn ($h) => [$h->changed_at?->getTimestamp(), $h->history_id])->values()->map(function ($h) {
            $baseline = $h->from_status === null && str_starts_with((string) $h->remarks, 'Imported baseline');
            $created = $h->from_status === null && !$baseline;
            $system = $baseline || ($created && trim((string) $h->remarks) === 'Purchase order created.');
            return [
                'kind' => $baseline ? 'baseline' : ($created ? 'created' : 'transition'),
                'from' => $h->from_status, 'to' => $h->to_status,
                'at' => $h->changed_at?->copy()->timezone(self::DISPLAY_TIMEZONE)->format('d M Y, h:i A'),
                'note' => $system ? (string) $h->remarks : null,                       // system-written text, shown as a note
                'remark_label' => $system || $h->remarks === null || trim($h->remarks) === '' ? null : ['Received' => 'Remarks', 'Cancelled' => 'Reason for cancellation', 'Voided' => 'Reason for voiding'][$h->to_status] ?? 'Remarks',
                'remark' => $system ? null : (trim((string) $h->remarks) === '' ? null : $h->remarks),   // user-written remark or reason
            ];
        })->all();
    }
}
