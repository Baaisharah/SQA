<?php
namespace App\Modules\Module1SupplierOrders\Repositories;
use App\Modules\Module1SupplierOrders\Models\Supplier;
use App\Shared\Contracts\SupplierCatalog;
use Illuminate\Pagination\LengthAwarePaginator;

// 📦 MODULE 1 | 🗃️ Repository: supplier persistence and paginated SQL search.
class SupplierRepository implements SupplierCatalog
{
    public function listing(string $search): LengthAwarePaginator
    {
        return Supplier::query()->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->where('supplier_name', 'like', "%$search%")
            ->orWhere('contact_person', 'like', "%$search%")
            ->orWhere('email', 'like', "%$search%")))
            ->orderBy('supplier_name')->orderBy('supplier_id')->paginate(20)->withQueryString();
    }
    public function options(): array { return Supplier::query()->orderBy('supplier_name')->get(['supplier_id', 'supplier_name'])->toArray(); }
    public function find(int $id, bool $lock = false): Supplier { return Supplier::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id); }
    public function create(array $data): Supplier { return Supplier::create($data); }
    public function count(): int { return Supplier::count(); }
}
