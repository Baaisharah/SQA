<?php
namespace App\Modules\Module3RawMaterials\Models;

use App\Modules\Module1SupplierOrders\Models\Supplier;
use App\Modules\Module1SupplierOrders\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 🧱 MODULE 3 | 🗃️ Model: RawMaterial — shared entity relationships, no PO workflow.
class RawMaterial extends Model
{
    protected $table = 'raw_materials';
    protected $primaryKey = 'material_id';
    public $timestamps = false;
    protected $fillable = ['material_name', 'category', 'unit', 'quantity_in_stock', 'reorder_level', 'supplier_id'];
    protected $casts = ['quantity_in_stock' => 'decimal:2', 'reorder_level' => 'decimal:2'];
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class, 'supplier_id'); }
    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class, 'material_id'); }
}
