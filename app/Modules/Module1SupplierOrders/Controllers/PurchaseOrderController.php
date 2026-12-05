<?php
namespace App\Modules\Module1SupplierOrders\Controllers;

use App\Modules\Module1SupplierOrders\Requests\StorePurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Requests\ReceivePurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Requests\CancelPurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Requests\VoidPurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
use App\Modules\Module1SupplierOrders\Services\Module1PageService;
use Illuminate\Http\Request;

// 📦 MODULE 1 | 🎮 Controller: PO HTTP requests; no stock mutations.
class PurchaseOrderController
{
    public function __construct(private PurchaseOrderService $service, private Module1PageService $pages, private PurchaseOrderRepository $orders) {}
    public function index(Request $request) { return view('module1.purchase-orders.tracking', $this->pages->data('orders', $request->only('order_q'))); }
    public function create() { return view('module1.purchase-orders.create', $this->pages->data('create-order')); }
    public function receiving(Request $request) { return view('module1.purchase-orders.receive', $this->pages->data('receive', $request->only('order_q'))); }
    public function show(Request $request, int $order)
    {
        $data = $this->pages->orderData($this->orders->find($order)->load(['supplier', 'material', 'statusHistory']));
        if ($request->expectsJson()) { return response()->json($data); }
        return view('module1.purchase-orders.show', array_merge($this->pages->data('orders'), ['order' => $data]));
    }
    public function store(StorePurchaseOrderRequest $request) { $this->service->create($request->validated()); return $this->success('Purchase order created successfully.'); }
    public function receive(ReceivePurchaseOrderRequest $request, int $order) { $this->service->receive($order, $request->validated('remarks')); return $this->success('Purchase order received. Update received stock through Module 3.'); }
    public function cancel(CancelPurchaseOrderRequest $request, int $order) { $this->service->cancel($order, $request->validated('remarks')); return $this->success('Purchase order cancelled and retained in history.'); }
    public function void(VoidPurchaseOrderRequest $request, int $order) { $this->service->void($order, $request->validated('remarks')); return $this->success('Purchase order voided and retained in history.'); }
    private function success(string $message) { return to_route('module1.purchase-orders.index')->with('flash', ['type' => 'success', 'message' => $message]); }
}
