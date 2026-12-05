<?php
namespace App\Modules\Module1SupplierOrders\Services;

use App\Modules\Module1SupplierOrders\Models\Supplier;
use App\Modules\Module1SupplierOrders\Repositories\SupplierRepository;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Shared\Contracts\MaterialCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// 📦 MODULE 1 | 🧠 Service: supplier lifecycle, transaction and reference protection.
class SupplierService
{
    public function __construct(private SupplierRepository $suppliers, private PurchaseOrderRepository $orders, private MaterialCatalog $materials) {}
    public function create(array $data): Supplier { return DB::transaction(fn () => $this->suppliers->create($data)); }
    public function update(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) { $supplier = $this->suppliers->find($id, true); $supplier->fill($data)->save(); });
    }
    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $supplier = $this->suppliers->find($id, true);
            if ($this->orders->hasSupplier($id) || $this->materials->hasSupplier($id)) {
                throw ValidationException::withMessages(['supplier' => 'This supplier is used by materials or purchase orders and cannot be deleted.']);
            }
            $supplier->delete();
        });
    }
}
