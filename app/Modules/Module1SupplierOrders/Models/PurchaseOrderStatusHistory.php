<?php
namespace App\Modules\Module1SupplierOrders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 📦 MODULE 1 | 🗃️ Model: PurchaseOrderStatusHistory — persisted transition audit.
class PurchaseOrderStatusHistory extends Model
{
    protected $table = 'purchase_order_status_history';
    protected $primaryKey = 'history_id';
    public $timestamps = false;
    protected $fillable = ['order_id', 'from_status', 'to_status', 'remarks', 'changed_at'];
    protected $casts = ['changed_at' => 'datetime'];
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class, 'order_id'); }
}
