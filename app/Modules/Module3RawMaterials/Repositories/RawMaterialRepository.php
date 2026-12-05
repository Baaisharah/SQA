<?php
namespace App\Modules\Module3RawMaterials\Repositories;
use App\Modules\Module3RawMaterials\Models\RawMaterial;
use App\Shared\Contracts\MaterialCatalog;
use Illuminate\Pagination\LengthAwarePaginator;

// 🧱 MODULE 3 | 🗃️ Repository: material persistence and SQL-side filtering.
class RawMaterialRepository implements MaterialCatalog
{
    public function listing(string $search, string $category, string $status): LengthAwarePaginator
    {
        return RawMaterial::query()->with('supplier:supplier_id,supplier_name')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('material_name', 'like', "%$search%")
                ->orWhere('category', 'like', "%$search%")
                ->orWhereHas('supplier', fn ($q) => $q->where('supplier_name', 'like', "%$search%"))))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($status === 'Available', fn ($q) => $q->whereColumn('quantity_in_stock', '>', 'reorder_level'))
            ->when($status === 'Low Stock', fn ($q) => $q->where('quantity_in_stock', '>', 0)->whereColumn('quantity_in_stock', '<=', 'reorder_level'))
            ->when($status === 'Out of Stock', fn ($q) => $q->where('quantity_in_stock', '<=', 0))
            ->orderByRaw('CASE WHEN quantity_in_stock <= 0 THEN 1 WHEN quantity_in_stock <= reorder_level THEN 2 ELSE 3 END')
            ->orderBy('material_name')->orderBy('material_id')->paginate(20)->withQueryString();
    }
    public function options(): array { return RawMaterial::query()->orderBy('material_name')->get(['material_id', 'material_name', 'unit'])->toArray(); }
    public function adjustmentOptions(): array { return RawMaterial::query()->orderBy('material_name')->get(['material_id', 'material_name', 'unit', 'quantity_in_stock'])->toArray(); }
    public function alerts(): LengthAwarePaginator { return RawMaterial::with('supplier:supplier_id,supplier_name')->whereColumn('quantity_in_stock', '<=', 'reorder_level')->orderBy('material_name')->orderBy('material_id')->paginate(20, ['*'], 'alerts_page')->withQueryString(); }
    public function categories(): array { return array_values(array_unique(array_merge(['Ingredient', 'Packaging'], RawMaterial::query()->distinct()->orderBy('category')->pluck('category')->all()))); }
    public function hasSupplier(int $supplierId): bool { return RawMaterial::where('supplier_id', $supplierId)->exists(); }
    public function find(int $id, bool $lock = false): RawMaterial { return RawMaterial::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id); }
    public function create(array $data): RawMaterial { return RawMaterial::create($data); }
    public function stats(): array
    {
        return RawMaterial::query()->selectRaw('COUNT(*) AS total_materials, COALESCE(SUM(CASE WHEN quantity_in_stock > reorder_level THEN 1 ELSE 0 END),0) AS available_count, COALESCE(SUM(CASE WHEN quantity_in_stock > 0 AND quantity_in_stock <= reorder_level THEN 1 ELSE 0 END),0) AS low_stock_count, COALESCE(SUM(CASE WHEN quantity_in_stock <= 0 THEN 1 ELSE 0 END),0) AS out_of_stock_count')->first()->toArray();
    }
}
