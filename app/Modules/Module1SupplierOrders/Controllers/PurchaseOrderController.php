<?php
namespace App\Modules\Module1SupplierOrders\Controllers;

use App\Modules\Module1SupplierOrders\Requests\StorePurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Requests\ReceivePurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Requests\CancelPurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Requests\VoidPurchaseOrderRequest;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Services\PurchaseOrderService;
use App\Modules\Module1SupplierOrders\Services\Module1PageService;
use App\Modules\Module1SupplierOrders\Support\OrderListingFilters;
use Illuminate\Http\Request;

// 📦 MODULE 1 | 🎮 Controller: PO HTTP requests; no stock mutations.
class PurchaseOrderController
{
    public function __construct(private PurchaseOrderService $service, private Module1PageService $pages, private PurchaseOrderRepository $orders) {}
    public function index(Request $request)
    {
        // Invalid filters never cause a 500: they are ignored, explained on the page, and answered with 422.
        [$filters, $errors] = OrderListingFilters::fromRequest($request);
        $data = $this->pages->data('orders', ['orders' => $filters, 'filter_errors' => $errors]);
        return response()->view('module1.purchase-orders.tracking', $data, $data['filterErrors'] ? 422 : 200);
    }
    public function create() { return view('module1.purchase-orders.create', $this->pages->data('create-order')); }
    // Receiving now happens in Order Tracking; the old page address redirects there (the search term is kept).
    public function receiving(Request $request) { return to_route('module1.purchase-orders.index', is_string($request->query('order_q')) ? $request->only('order_q') : []); }
    public function show(Request $request, int $order)
    {
        $data = $this->pages->orderData($this->orders->find($order)->load(['supplier', 'material', 'statusHistory']));
        if ($request->expectsJson()) { return response()->json($data + ['timeline_html' => view('module1.purchase-orders.timeline', ['timeline' => $data['timeline']])->render()]); }
        return view('module1.purchase-orders.show', array_merge($this->pages->data('orders'), ['order' => $data]));
    }
    public function store(StorePurchaseOrderRequest $request)
    {
        $order = $this->service->create($request->validated());
        // A repeated or concurrent submission of the same form returns the existing order instead of creating another.
        return $this->success($order->wasRecentlyCreated ? 'Purchase order created successfully.'
            : 'Purchase order PO-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT).' was already created from this form. No duplicate was made.');
    }
    public function receive(ReceivePurchaseOrderRequest $request, int $order) { $this->service->receive($order, $request->validated('remarks')); return $this->success('Purchase order received. Update received stock through Module 3.'); }
    public function cancel(CancelPurchaseOrderRequest $request, int $order) { $this->service->cancel($order, $request->validated('remarks')); return $this->success('Purchase order cancelled and retained in history.'); }
    public function void(VoidPurchaseOrderRequest $request, int $order) { $this->service->void($order, $request->validated('remarks')); return $this->success('Purchase order voided and retained in history.'); }
    private function success(string $message) { return to_route('module1.purchase-orders.index')->with('flash', ['type' => 'success', 'message' => $message]); }
}
