<?php
namespace App\Modules\Module1SupplierOrders\Services;

use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use App\Modules\Module1SupplierOrders\Policies\OrderQuantityPolicy;
use App\Modules\Module1SupplierOrders\Policies\PurchaseOrderStatusPolicy;
use App\Modules\Module1SupplierOrders\Repositories\PurchaseOrderRepository;
use App\Modules\Module1SupplierOrders\Repositories\SupplierRepository;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// 📦 MODULE 1 | 🧠 Service: PO creation and final-state transitions. 🔒 Atomic audit writes.
class PurchaseOrderService
{
    use DetectsConcurrencyErrors;

    /** Total attempts (first try + 2 retries) for a transaction that fails on a deadlock or lock-wait timeout. */
    public const ATTEMPTS = 3;

    public function __construct(
        private PurchaseOrderRepository $orders, private PurchaseOrderStatusPolicy $policy,
        private SupplierRepository $suppliers, private OrderQuantityPolicy $quantities,
    ) {}

    /**
     * Idempotent creation. A submission token creates at most one order: repeats and concurrent duplicates
     * return the order that already exists (its UNIQUE index decides the race). Everything is re-validated here.
     */
    public function create(array $data): PurchaseOrder
    {
        $token = (string) $data['submission_token'];
        if ($existing = $this->orders->findByToken($token)) { return $existing; }
        try {
            return DB::transaction(function () use ($data, $token) {
                // The shared lock keeps the unit stable until this order (and its unit snapshot) commits.
                $material = $this->suppliers->findMaterial((int) $data['supplier_id'], (int) $data['material_id'], true);
                if (!$material) {
                    throw ValidationException::withMessages(['material_id' => 'The selected material is not available from the selected supplier.']);
                }
                if ($this->quantities->violates($material->unit, $data['quantity_ordered'])) {
                    throw ValidationException::withMessages(['quantity_ordered' => $this->quantities->message($material->unit)]);
                }
                $order = $this->orders->create([
                    'supplier_id' => (int) $data['supplier_id'], 'material_id' => (int) $data['material_id'],
                    'quantity_ordered' => $data['quantity_ordered'], 'unit_snapshot' => $material->unit,
                    'order_date' => today()->toDateString(), // authoritative: never taken from the browser
                    'submission_token' => $token,
                ]);
                $this->orders->history($order, null, 'Purchase order created.');
                return $order;
            }, self::ATTEMPTS);
        } catch (QueryException $e) {
            // Lost the race against an identical submission that committed first: return its order, create nothing.
            if ($existing = $this->orders->findByToken($token)) { return $existing; }
            throw $this->causedByConcurrencyError($e) ? $this->busy() : $e;
        }
    }
    public function receive(int $id, ?string $remarks = null): void { $this->transition($id, 'Received', $remarks); }
    public function cancel(int $id, ?string $reason = null): void { $this->transition($id, 'Cancelled', $reason, 'A reason is required to cancel a purchase order.'); }
    public function void(int $id, ?string $reason = null): void { $this->transition($id, 'Voided', $reason, 'A reason is required to void a purchase order.'); }
    private function transition(int $id, string $target, ?string $remarks, ?string $reasonRequired = null): void
    {
        $remarks = $remarks === null || trim($remarks) === '' ? null : trim($remarks);
        if ($reasonRequired !== null && $remarks === null) { throw ValidationException::withMessages(['remarks' => $reasonRequired]); }
        if ($remarks !== null && mb_strlen($remarks) > 500) { throw ValidationException::withMessages(['remarks' => 'Remarks may not be longer than 500 characters.']); }
        try { DB::transaction(function () use ($id, $target, $remarks) {
            $order = $this->orders->find($id, true);
            if (!$this->policy->allows($order->order_status, $target)) {
                // Stale request (another user/tab already finalised it) or a replay: explain it, name the order and its current state.
                throw ValidationException::withMessages(['order_status' => sprintf('PO-%04d is already %s, so it cannot be %s. Only Pending purchase orders can be received, cancelled or voided; final states cannot be changed.', $order->order_id, $order->order_status, ['Received' => 'received', 'Cancelled' => 'cancelled', 'Voided' => 'voided'][$target])]);
            }
            $from = $order->order_status;
            // The transition remark belongs to the status history; the order's own remarks column is left untouched.
            $order->order_status = $target; $order->save();
            $this->orders->history($order, $from, $remarks);
            // 🔗 Receiving records the PO handoff only. Stock is adjusted manually in Module 3.
        }, self::ATTEMPTS); }
        catch (QueryException $e) { throw $this->causedByConcurrencyError($e) ? $this->busy() : $e; }
    }
    /**
     * Laravel rolls the whole transaction back and re-runs it (max ATTEMPTS) only for deadlocks / lock-wait timeouts; validation
     * and invalid-transition errors are never retried. If every attempt failed, nothing was written and the user can safely try again.
     */
    private function busy(): ValidationException
    {
        return ValidationException::withMessages(['database_busy' => 'The system is busy with another update to this data. Nothing was saved. Please wait a moment and try again.']);
    }
}
