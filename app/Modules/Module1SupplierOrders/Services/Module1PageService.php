<?php
namespace App\Modules\Module1SupplierOrders\Services;

use App\Modules\Module1SupplierOrders\Repositories\SupplierRepository;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Shared\Contracts\MaterialCatalog;

// 📦 MODULE 1 | 🧠 Service: read models for the preserved supplier/PO UI.
class Module1PageService
{
    public function __construct(private SupplierRepository $suppliers, private PurchaseOrderRepository $orders, private MaterialCatalog $materials) {}
    public function data(string $tab, array $filters = []): array
    {
        $supplierSearch = (string) ($filters['supplier_q'] ?? ''); $orderSearch = (string) ($filters['order_q'] ?? '');
        $stats = $this->orders->stats(); $stats['total_suppliers'] = $this->suppliers->count(); $stats['active_orders'] = $stats['received_orders'];
        $supplierPage = $tab === 'suppliers' ? $this->suppliers->listing($supplierSearch) : null;
        $orderPage = in_array($tab, ['orders', 'receive']) ? $this->orders->listing($orderSearch, $tab === 'receive') : null;
        $suppliers = $tab === 'create-order' ? $this->suppliers->options() : ($supplierPage?->items() ?? []);
        $orders = array_map(fn ($order) => $this->orderData($order), $orderPage?->items() ?? []);
        return [
            'activeTab' => $tab, 'supplierSearch' => $supplierSearch, 'orderSearch' => $orderSearch,
            'suppliers' => $suppliers, 'orders' => $orders, 'pendingOrders' => $tab === 'receive' ? $orders : [],
            'materials' => $tab === 'create-order' ? $this->materials->options() : [], 'stats' => $stats,
            'pagination' => $supplierPage ?? $orderPage, 'today' => today(), 'flash' => session('flash'),
            'tabLabels' => ['suppliers' => 'Supplier List', 'create-order' => 'Create Purchase Order', 'orders' => 'Order Tracking', 'receive' => 'Receive Order'],
            'statCards' => [
                ['label' => 'Total Suppliers', 'value' => $stats['total_suppliers'], 'icon' => 'fa-truck-field', 'class' => 'stat-coral'],
                ['label' => 'Active Purchase Orders', 'value' => $stats['active_orders'], 'icon' => 'fa-boxes-stacked', 'class' => 'stat-green'],
                ['label' => 'Pending POs', 'value' => $stats['pending_orders'], 'icon' => 'fa-clock', 'class' => 'stat-orange'],
                ['label' => 'Received Orders', 'value' => $stats['received_orders'], 'icon' => 'fa-circle-check', 'class' => 'stat-red'],
            ],
        ];
    }
    public function orderData($order): array
    {
        return array_merge($order->toArray(), ['supplier_name' => $order->supplier->supplier_name, 'material_name' => $order->material->material_name, 'unit' => $order->material->unit]);
    }
}
