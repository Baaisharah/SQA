<?php
namespace App\Modules\Module2InventoryExpiry\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 📅 MODULE 2 | 🗃️ Model: WastageLog — dessert wastage audit.
class WastageLog extends Model
{
    protected $table = 'wastage_logs';
    protected $primaryKey = 'log_id';
    public $timestamps = false;
    protected $fillable = ['batch_id', 'item_name', 'quantity_wasted', 'wastage_reason', 'logged_date', 'logged_by'];
    protected $casts = ['quantity_wasted' => 'integer'];
    public function batch(): BelongsTo { return $this->belongsTo(DessertBatch::class, 'batch_id'); }
}
