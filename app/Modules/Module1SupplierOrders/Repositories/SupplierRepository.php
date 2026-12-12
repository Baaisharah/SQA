<?php
namespace App\Modules\Module1SupplierOrders\Repositories;
use App\Modules\Module1SupplierOrders\Models\Supplier;
use App\Modules\Module1SupplierOrders\Support\LikeSearch;
use App\Shared\Contracts\SupplierCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

// 📦 MODULE 1 | 🗃️ Repository: supplier persistence and paginated SQL search.
class SupplierRepository implements SupplierCatalog
{
    public function listing(string $search): LengthAwarePaginator
    {
        return Supplier::query()->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->tap(fn ($w) => LikeSearch::where($w, 'supplier_name', $search))
            ->tap(fn ($w) => LikeSearch::where($w, 'contact_person', $search, true))
            ->tap(fn ($w) => LikeSearch::where($w, 'email', $search, true))))
            ->orderBy('supplier_name')->orderBy('supplier_id')->paginate(20)->withQueryString();
    }
    public function options(): array { return Supplier::query()->orderBy('supplier_name')->get(['supplier_id', 'supplier_name'])->toArray(); }
    /** Suppliers with their own materials (existing raw_materials.supplier_id relationship), in two queries. */
    public function optionsWithMaterials(): array
    {
        return Supplier::query()->with(['materials' => fn ($q) => $q->select('material_id', 'supplier_id', 'material_name', 'unit')->orderBy('material_name')->orderBy('material_id')])
            ->orderBy('supplier_name')->orderBy('supplier_id')->get(['supplier_id', 'supplier_name'])->toArray();
    }
    /** The material only when this supplier supplies it; $lock holds a shared lock so its unit cannot change before commit. */
    public function findMaterial(int $supplierId, int $materialId, bool $lock = false): ?Model
    {
        $supplier = Supplier::query()->find($supplierId, ['supplier_id']);
        return $supplier?->materials()->where('material_id', $materialId)->when($lock, fn ($q) => $q->sharedLock())->first(['material_id', 'supplier_id', 'material_name', 'unit']);
    }
    public function find(int $id, bool $lock = false): Supplier
    {
        if ($id < 1 || $id > 4294967295) { throw (new \Illuminate\Database\Eloquent\ModelNotFoundException)->setModel(Supplier::class, [$id]); }
        return Supplier::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }
    public function create(array $data): Supplier { return Supplier::create($data); }
    public function count(): int { return Supplier::count(); }
}
