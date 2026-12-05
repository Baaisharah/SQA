<?php
namespace App\Modules\Module2InventoryExpiry\Services;

use App\Modules\Module2InventoryExpiry\Models\DessertBatch;
use App\Modules\Module2InventoryExpiry\Repositories\BatchRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// 📅 MODULE 2 | 🧠 Service: dessert batches, sales and wastage only. 🔒 Atomic deductions.
class InventoryService
{
    public function __construct(private BatchRepository $batches, private ExpiryService $expiry) {}
    public function create(array $data): DessertBatch
    {
        return DB::transaction(fn () => $this->batches->create(array_merge($data, ['status' => $this->expiry->status($data['expiry_date'])])));
    }
    public function adjust(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $batch = $this->batches->find($id, true);
            if ($data['quantity'] > $batch->quantity) {
                throw ValidationException::withMessages(['quantity' => 'Adjustment quantity cannot exceed available stock.']);
            }
            $batch->quantity -= $data['quantity']; $batch->status = $this->expiry->status($batch->expiry_date); $batch->save();
            if ($data['operation'] === 'wasted') {
                $batch->wastageLogs()->create([
                    'item_name' => $batch->item_name, 'quantity_wasted' => $data['quantity'],
                    'wastage_reason' => $data['wastage_reason'], 'logged_date' => today()->toDateString(), 'logged_by' => $data['logged_by'],
                ]);
            }
        });
    }
    public function delete(int $id): void { DB::transaction(fn () => $this->batches->find($id, true)->delete()); }
    public function page(string $search): array
    {
        DB::transaction(fn () => $this->batches->refreshStatuses(today()->toDateString(), today()->addDays(3)->toDateString()));
        $page = $this->batches->listing($search); $stats = $this->batches->stats();
        return [
            'batches' => $page->items(), 'pagination' => $page, 'search' => $search, 'today' => today(), 'flash' => session('flash'), 'stats' => $stats,
            'statCards' => [
                ['label' => 'Total Dessert Batches', 'value' => $stats['total_batches'], 'icon' => 'fa-layer-group', 'class' => 'stat-coral'],
                ['label' => 'Fresh Items', 'value' => $stats['fresh_items'], 'icon' => 'fa-leaf', 'class' => 'stat-green'],
                ['label' => 'Expiring Soon', 'value' => $stats['expiring_soon'], 'icon' => 'fa-clock', 'class' => 'stat-orange'],
                ['label' => 'Expired / Wasted Logs', 'value' => $stats['expired_wasted'], 'icon' => 'fa-triangle-exclamation', 'class' => 'stat-red'],
            ],
        ];
    }
}
