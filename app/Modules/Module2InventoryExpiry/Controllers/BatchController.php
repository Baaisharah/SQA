<?php
namespace App\Modules\Module2InventoryExpiry\Controllers;

use App\Modules\Module2InventoryExpiry\Requests\StoreBatchRequest;
use App\Modules\Module2InventoryExpiry\Requests\AdjustBatchStockRequest;
use App\Modules\Module2InventoryExpiry\Services\InventoryService;
use Illuminate\Http\Request;

// 📅 MODULE 2 | 🎮 Controller: dessert inventory HTTP actions only.
class BatchController
{
    public function __construct(private InventoryService $service) {}
    public function index(Request $request) { return view('module2.batches.index', $this->service->page((string) $request->query('q', ''))); }
    public function store(StoreBatchRequest $request) { $this->service->create($request->validated()); return $this->success('New dessert batch added successfully.'); }
    public function adjust(AdjustBatchStockRequest $request, int $batch) { $this->service->adjust($batch, $request->validated()); return $this->success($request->validated('operation') === 'wasted' ? 'Wastage recorded and stock updated.' : 'Sold quantity deducted from stock.'); }
    public function destroy(int $batch) { $this->service->delete($batch); return $this->success('Batch deleted. Related wastage logs were removed.'); }
    private function success(string $message) { return to_route('module2.batches.index')->with('flash', ['type' => 'success', 'message' => $message]); }
}
