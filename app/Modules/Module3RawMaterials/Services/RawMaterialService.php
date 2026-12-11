<?php
namespace App\Modules\Module3RawMaterials\Services;

use App\Modules\Module3RawMaterials\Models\RawMaterial;
use App\Modules\Module3RawMaterials\Repositories\RawMaterialRepository;
use App\Shared\Contracts\SupplierCatalog;
use App\Shared\Contracts\PurchaseOrderReferences;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// 🧱 MODULE 3 | 🧠 Service: raw materials, balances and alerts only. 🔒 Locked transactions.
class RawMaterialService
{
    public function __construct(private RawMaterialRepository $materials, private SupplierCatalog $suppliers, private PurchaseOrderReferences $orders) {}
    public function stockStatus(string|float $quantity, string|float $level): string
    {
        if ((float) $quantity <= 0) { return 'Out of Stock'; }
        return (float) $quantity <= (float) $level ? 'Low Stock' : 'Available';
    }
    public function create(array $data): RawMaterial { return DB::transaction(fn () => $this->materials->create($data)); }
    public function update(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) { $material = $this->materials->find($id, true); $material->fill($data)->save(); });
    }
    public function adjust(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $material = $this->materials->find($id, true);
            // Integer hundredths avoid floating-point rounding/overflow at DECIMAL(10,2) boundaries.
            $current = (int) round((float) $material->quantity_in_stock * 100); $change = (int) round((float) $data['adjustment'] * 100);
            $balance = $data['direction'] === 'received' ? $current + $change : $current - $change;
            // if ($balance < 0 || $balance > 9999999999) {
            //     throw ValidationException::withMessages(['adjustment' => 'Quantity must stay between 0 and 99,999,999.99.']);
            // }
            // Prevent deduction exceeding available stock.
if ($balance < 0) {
    throw ValidationException::withMessages([
        'adjustment' =>
            'Insufficient stock. Only ' .
            number_format($current / 100, 2) . ' ' .
            $material->unit .
            ' is available. Please enter a smaller quantity.'
    ]);
}

// Prevent stock quantity exceeding database capacity.
if ($balance > 9999999999) {
    throw ValidationException::withMessages([
        'adjustment' =>
            'The resulting stock quantity cannot exceed 99,999,999.99.'
    ]);
}
            $material->quantity_in_stock = number_format($balance / 100, 2, '.', ''); $material->save();
        });
    }
    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $material = $this->materials->find($id, true);
            if ($this->orders->hasMaterial($id)) {
                throw ValidationException::withMessages(['material' => 'This material is referenced by purchase orders and cannot be deleted.']);
            }
            $material->delete();
        });
    }
    public function present($material): array
    {
        $data = $material->toArray();
        $data['supplier_name'] = $material->supplier->supplier_name;
        $data['stock_status'] = $this->stockStatus($material->quantity_in_stock, $material->reorder_level);
        return $data;
    }
    public function page(string $tab, array $filters = []): array
    {
        $search = (string) ($filters['q'] ?? ''); $category = (string) ($filters['category'] ?? ''); $status = (string) ($filters['status'] ?? '');
        $page = $tab === 'materials' ? $this->materials->listing($search, $category, $status) : null;
        $alertPage = $this->materials->alerts();
        $stats = $this->materials->stats();
        return [
            'activeTab' => $tab, 'search' => $search, 'categoryFilter' => $category, 'statusFilter' => $status,
            'materials' => array_map(fn ($m) => $this->present($m), $page?->items() ?? []),
            'allMaterials' => $tab === 'adjustments' ? $this->materials->adjustmentOptions() : [],
            'alerts' => array_map(fn ($m) => $this->present($m), $alertPage->items()), 'alertPagination' => $alertPage,
            'suppliers' => $this->suppliers->options(), 'categories' => $this->materials->categories(),
            'stats' => $stats, 'today' => today(), 'flash' => session('flash'), 'pagination' => $page,
            'tabLabels' => ['materials' => 'Material Inventory', 'add-material' => 'Add Raw Material', 'adjustments' => 'Adjustments & Alerts'],
            'statCards' => [
                ['label' => 'Total Raw Materials', 'value' => $stats['total_materials'], 'icon' => 'fa-boxes-stacked', 'class' => 'stat-coral'],
                ['label' => 'Available Count', 'value' => $stats['available_count'], 'icon' => 'fa-circle-check', 'class' => 'stat-green'],
                ['label' => 'Low Stock Count', 'value' => $stats['low_stock_count'], 'icon' => 'fa-clock', 'class' => 'stat-orange'],
                ['label' => 'Out of Stock Count', 'value' => $stats['out_of_stock_count'], 'icon' => 'fa-triangle-exclamation', 'class' => 'stat-red'],
            ],
        ];
    }
}
