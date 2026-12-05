<?php
namespace App\Modules\Module1SupplierOrders\Models;

use App\Modules\Module3RawMaterials\Models\RawMaterial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 📦 MODULE 1 | 🗃️ Model: Supplier — supplier entity and shared relationships.
class Supplier extends Model
{
    protected $table = 'suppliers';
    protected $primaryKey = 'supplier_id';
    public $timestamps = false;
    protected $fillable = ['supplier_name', 'contact_person', 'phone', 'email', 'address'];
    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class, 'supplier_id'); }
    public function materials(): HasMany { return $this->hasMany(RawMaterial::class, 'supplier_id'); }
}
