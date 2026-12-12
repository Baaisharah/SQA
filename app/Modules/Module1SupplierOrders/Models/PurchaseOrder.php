<?php
namespace App\Modules\Module1SupplierOrders\Models;

use App\Modules\Module3RawMaterials\Models\RawMaterial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 📦 MODULE 1 | 🗃️ Model: PurchaseOrder — no inventory mutation responsibilities.
class PurchaseOrder extends Model
{
    protected $table = 'purchase_orders';
    protected $primaryKey = 'order_id';
    public $timestamps = false;
    // order_status is deliberately NOT mass-assignable: it is set only by PurchaseOrderRepository::create (Pending) and PurchaseOrderService (policy-checked transitions).
    protected $fillable = ['supplier_id', 'material_id', 'quantity_ordered', 'unit_snapshot', 'order_date', 'remarks', 'submission_token'];
    protected $hidden = ['submission_token'];
    protected $casts = ['quantity_ordered' => 'decimal:2'];
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class, 'supplier_id'); }
    public function material(): BelongsTo { return $this->belongsTo(RawMaterial::class, 'material_id'); }
    public function statusHistory(): HasMany { return $this->hasMany(PurchaseOrderStatusHistory::class, 'order_id')->orderBy('history_id'); }
}
