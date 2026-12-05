<?php
namespace App\Modules\Module1SupplierOrders\Services;

use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Modules\Module1SupplierOrders\Policies\PurchaseOrderStatusPolicy;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// 📦 MODULE 1 | 🧠 Service: PO creation and final-state transitions. 🔒 Atomic audit writes.
class PurchaseOrderService
{
    public function __construct(private PurchaseOrderRepository $orders, private PurchaseOrderStatusPolicy $policy) {}
    public function create(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $order = $this->orders->create(array_merge($data, ['order_status' => 'Pending']));
            $this->orders->history($order, null, 'Purchase order created.');
            return $order;
        });
    }
    public function receive(int $id, ?string $remarks = null): void { $this->transition($id, 'Received', $remarks); }
    public function cancel(int $id, ?string $remarks = null): void { $this->transition($id, 'Cancelled', $remarks); }
    public function void(int $id, ?string $remarks = null): void { $this->transition($id, 'Voided', $remarks); }
    private function transition(int $id, string $target, ?string $remarks): void
    {
        DB::transaction(function () use ($id, $target, $remarks) {
            $order = $this->orders->find($id, true);
            if (!$this->policy->allows($order->order_status, $target)) {
                throw ValidationException::withMessages(['order_status' => 'Only Pending purchase orders can be received, cancelled or voided. Final states cannot be changed.']);
            }
            $from = $order->order_status;
            $order->fill(['order_status' => $target, 'remarks' => $remarks])->save();
            $this->orders->history($order, $from, $remarks);
            // 🔗 Receiving records the PO handoff only. Stock is adjusted manually in Module 3.
        });
    }
}
