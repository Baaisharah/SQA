<?php
namespace App\Modules\Module1SupplierOrders\Repositories;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Shared\Contracts\PurchaseOrderReferences;
use Illuminate\Pagination\LengthAwarePaginator;

// 📦 MODULE 1 | 🗃️ Repository: PO SQL search, relationships and audit persistence.
class PurchaseOrderRepository implements PurchaseOrderReferences
{
    public function listing(string $search, bool $pendingOnly = false): LengthAwarePaginator
    {
        return PurchaseOrder::query()->with(['supplier:supplier_id,supplier_name', 'material:material_id,material_name,unit'])
            ->when($pendingOnly, fn ($q) => $q->where('order_status', 'Pending'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('order_status', 'like', "%$search%")
                ->orWhereHas('supplier', fn ($q) => $q->where('supplier_name', 'like', "%$search%"))
                ->orWhereHas('material', fn ($q) => $q->where('material_name', 'like', "%$search%"))))
            ->orderByRaw("CASE order_status WHEN 'Pending' THEN 1 WHEN 'Received' THEN 2 WHEN 'Cancelled' THEN 3 ELSE 4 END")
            ->orderByDesc('order_date')->orderByDesc('order_id')->paginate(20)->withQueryString();
    }
    public function find(int $id, bool $lock = false): PurchaseOrder { return PurchaseOrder::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id); }
    public function create(array $data): PurchaseOrder { return PurchaseOrder::create($data); }
    public function history(PurchaseOrder $order, ?string $from, ?string $remarks): void
    {
        $order->statusHistory()->create(['from_status' => $from, 'to_status' => $order->order_status, 'remarks' => $remarks, 'changed_at' => now()]);
    }
    public function stats(): array
    {
        return PurchaseOrder::query()->selectRaw("COALESCE(SUM(CASE WHEN order_status = 'Received' THEN 1 ELSE 0 END),0) AS received_orders, COALESCE(SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END),0) AS pending_orders")->first()->toArray();
    }
    public function hasSupplier(int $id): bool { return PurchaseOrder::where('supplier_id', $id)->exists(); }
    public function hasMaterial(int $materialId): bool { return PurchaseOrder::where('material_id', $materialId)->exists(); }
}
