<?php
namespace App\Modules\Module2InventoryExpiry\Repositories;
use App\Modules\Module2InventoryExpiry\Models\DessertBatch;
use App\Modules\Module2InventoryExpiry\Models\WastageLog;
use Illuminate\Pagination\LengthAwarePaginator;

// 📅 MODULE 2 | 🗃️ Repository: dessert tables only.
class BatchRepository
{
    public function listing(string $search): LengthAwarePaginator
    {
        return DessertBatch::query()->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('item_name', 'like', "%$search%")
            ->orWhere('category', 'like', "%$search%")->orWhere('storage_location', 'like', "%$search%")))
            ->orderByRaw("CASE status WHEN 'Expired' THEN 1 WHEN 'Expiring Soon' THEN 2 ELSE 3 END")
            ->orderBy('expiry_date')->orderByDesc('batch_id')->paginate(20)->withQueryString();
    }
    public function find(int $id, bool $lock = false): DessertBatch { return DessertBatch::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id); }
    public function create(array $data): DessertBatch { return DessertBatch::create($data); }
    public function refreshStatuses(string $today, string $soon): void
    {
        DessertBatch::where('expiry_date', '<=', $today)->where('status', '!=', 'Expired')->update(['status' => 'Expired']);
        DessertBatch::where('expiry_date', '>', $today)->where('expiry_date', '<=', $soon)->where('status', '!=', 'Expiring Soon')->update(['status' => 'Expiring Soon']);
        DessertBatch::where('expiry_date', '>', $soon)->where('status', '!=', 'Fresh')->update(['status' => 'Fresh']);
    }
    public function stats(): array
    {
        $counts = DessertBatch::query()->selectRaw("COUNT(*) AS total_batches, COALESCE(SUM(CASE WHEN status = 'Fresh' THEN 1 ELSE 0 END),0) AS fresh_items, COALESCE(SUM(CASE WHEN status = 'Expiring Soon' THEN 1 ELSE 0 END),0) AS expiring_soon, COALESCE(SUM(CASE WHEN status = 'Expired' THEN 1 ELSE 0 END),0) AS expired_wasted")->first()->toArray();
        $counts['expired_wasted'] += WastageLog::count();
        return $counts;
    }
}
