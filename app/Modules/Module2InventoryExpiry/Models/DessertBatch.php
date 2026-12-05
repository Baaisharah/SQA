<?php
namespace App\Modules\Module2InventoryExpiry\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 📅 MODULE 2 | 🗃️ Model: DessertBatch — dessert inventory only.
class DessertBatch extends Model
{
    protected $table = 'dessert_batches';
    protected $primaryKey = 'batch_id';
    public $timestamps = false;
    protected $fillable = ['item_name', 'category', 'quantity', 'production_date', 'expiry_date', 'storage_location', 'status'];
    protected $casts = ['quantity' => 'integer'];
    public function wastageLogs(): HasMany { return $this->hasMany(WastageLog::class, 'batch_id'); }
}
