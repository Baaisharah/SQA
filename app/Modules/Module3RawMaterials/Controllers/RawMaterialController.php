<?php
namespace App\Modules\Module3RawMaterials\Controllers;

use App\Modules\Module3RawMaterials\Requests\StoreRawMaterialRequest;
use App\Modules\Module3RawMaterials\Requests\UpdateRawMaterialRequest;
use App\Modules\Module3RawMaterials\Requests\AdjustRawMaterialStockRequest;
use App\Modules\Module3RawMaterials\Services\RawMaterialService;
use Illuminate\Http\Request;

// 🧱 MODULE 3 | 🎮 Controller: material CRUD and adjustment HTTP actions only.
class RawMaterialController
{
    public function __construct(private RawMaterialService $service) {}
public function index(Request $request)
{
    $filters = $request->validate([
        'q' => ['nullable', 'string', 'max:150'],
        'category' => [
            'nullable',
            'in:Ingredient,Packaging'
        ],
        'status' => [
            'nullable',
            'in:Available,Low Stock,Out of Stock'
        ],
    ]);

    return view(
        'module3.materials.index',
        $this->service->page('materials', $filters)
    );
}    public function create() { return view('module3.materials.create', $this->service->page('add-material')); }
    public function adjustments() { return view('module3.materials.adjustments', $this->service->page('adjustments')); }
    public function store(StoreRawMaterialRequest $request) { $this->service->create($request->validated()); return $this->success('Raw material added successfully.'); }
    public function update(UpdateRawMaterialRequest $request, int $material) { $this->service->update($material, $request->validated()); return $this->success('Raw material details updated.'); }
    public function adjust(AdjustRawMaterialStockRequest $request, int $material) { $this->service->adjust($material, $request->validated()); return $this->success('Stock adjusted successfully.', 'module3.materials.adjustments'); }
    public function destroy(int $material) { $this->service->delete($material); return $this->success('Raw material deleted successfully.'); }
    private function success(string $message, string $route = 'module3.materials.index') { return to_route($route)->with('flash', ['type' => 'success', 'message' => $message]); }
}
