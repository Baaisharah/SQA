<?php
namespace App\Modules\Module1SupplierOrders\Repositories;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Shared\Contracts\PurchaseOrderReferences;
use App\Modules\Module1SupplierOrders\Support\LikeSearch;
use App\Modules\Module1SupplierOrders\Support\OrderListingFilters;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;

// 📦 MODULE 1 | 🗃️ Repository: PO SQL search, relationships and audit persistence.
class PurchaseOrderRepository implements PurchaseOrderReferences
{
    /** @param array $f ['q','status','supplier','from','to','sort'] (see OrderListingFilters::fromRequest) */
    public function listing(array $f = []): LengthAwarePaginator
    {
        $search = trim((string) ($f['q'] ?? ''));
        $query = PurchaseOrder::query()->with(['supplier:supplier_id,supplier_name', 'material:material_id,material_name,unit'])
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                LikeSearch::where($w, 'order_status', $search);
                $w->orWhereHas('supplier', fn ($s) => LikeSearch::where($s, 'supplier_name', $search))
                  ->orWhereHas('material', fn ($m) => LikeSearch::where($m, 'material_name', $search));
                // "PO-1585", "po 1585" and "1585" all find purchase order 1585.
                if (preg_match('/^(?:po[\s-]*)?0*([1-9][0-9]{0,9})$/i', $search, $m) && (int) $m[1] <= 4294967295) { $w->orWhere('order_id', (int) $m[1]); }
            }))
            ->when(!empty($f['status']), fn ($q) => $q->where('order_status', $f['status']))
            ->when(!empty($f['supplier']), fn ($q) => $q->where('supplier_id', (int) $f['supplier']))
            ->when(!empty($f['from']), fn ($q) => $q->where('order_date', '>=', $f['from']))
            ->when(!empty($f['to']), fn ($q) => $q->where('order_date', '<=', $f['to']));
        match ($f['sort'] ?? OrderListingFilters::DEFAULT_SORT) {
            'newest' => $query->orderByDesc('order_date')->orderByDesc('order_id'),
            'oldest' => $query->orderBy('order_date')->orderBy('order_id'),
            // Pending first (the operational default), then the other statuses; order_id makes every page deterministic.
            default => $query->orderByRaw("CASE order_status WHEN 'Pending' THEN 1 WHEN 'Received' THEN 2 WHEN 'Cancelled' THEN 3 ELSE 4 END")->orderByDesc('order_date')->orderByDesc('order_id'),
        };
        return $query->paginate(20)->appends(OrderListingFilters::toQuery($f));
    }
    public function find(int $id, bool $lock = false): PurchaseOrder
    {
        if ($id < 1 || $id > 4294967295) { throw (new ModelNotFoundException)->setModel(PurchaseOrder::class, [$id]); }   // outside the UNSIGNED INT key range: 404, never a SQL error
        return PurchaseOrder::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }
    /** Every new order starts Pending: the status is not mass-assignable, so it can only be set here (creation) or by PurchaseOrderService (transitions). */
    public function create(array $data): PurchaseOrder
    {
        $order = new PurchaseOrder($data); $order->order_status = 'Pending'; $order->save();
        return $order;
    }
    /** Idempotency lookup: the order already created for this one-time form token, if any. */
    public function findByToken(string $token): ?PurchaseOrder { return PurchaseOrder::query()->where('submission_token', $token)->first(); }
    public function history(PurchaseOrder $order, ?string $from, ?string $remarks): void
    {
        $order->statusHistory()->create(['from_status' => $from, 'to_status' => $order->order_status, 'remarks' => $remarks, 'changed_at' => now()]);
    }
    public function stats(): array
    {
        // One aggregate query: every order regardless of status, plus the Pending and Received subsets.
        $counts = PurchaseOrder::query()->selectRaw("COUNT(*) AS total_orders, COALESCE(SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END),0) AS pending_orders, COALESCE(SUM(CASE WHEN order_status = 'Received' THEN 1 ELSE 0 END),0) AS received_orders")->first()->toArray();
        return array_map('intval', $counts);
    }
    public function hasSupplier(int $id): bool { return PurchaseOrder::where('supplier_id', $id)->exists(); }
    public function hasMaterial(int $materialId): bool { return PurchaseOrder::where('material_id', $materialId)->exists(); }
}
