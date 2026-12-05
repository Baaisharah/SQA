<?php
namespace App\Modules\Module1SupplierOrders\Controllers;

use App\Modules\Module1SupplierOrders\Requests\StoreSupplierRequest;
use App\Modules\Module1SupplierOrders\Requests\UpdateSupplierRequest;
use App\Modules\Module1SupplierOrders\Services\SupplierService;
use App\Modules\Module1SupplierOrders\Services\Module1PageService;
use Illuminate\Http\Request;

// 📦 MODULE 1 | 🎮 Controller: supplier HTTP requests only.
class SupplierController
{
    public function __construct(private SupplierService $service, private Module1PageService $pages) {}
    public function index(Request $request) { return view('module1.suppliers.index', $this->pages->data('suppliers', $request->only('supplier_q'))); }
    public function store(StoreSupplierRequest $request) { $this->service->create($request->validated()); return to_route('module1.suppliers.index')->with('flash', ['type' => 'success', 'message' => 'Supplier added successfully.']); }
    public function update(UpdateSupplierRequest $request, int $supplier) { $this->service->update($supplier, $request->validated()); return to_route('module1.suppliers.index')->with('flash', ['type' => 'success', 'message' => 'Supplier details updated.']); }
    public function destroy(int $supplier) { $this->service->delete($supplier); return to_route('module1.suppliers.index')->with('flash', ['type' => 'success', 'message' => 'Supplier deleted.']); }
}
