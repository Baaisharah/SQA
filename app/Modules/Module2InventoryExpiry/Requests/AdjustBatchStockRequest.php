<?php
namespace App\Modules\Module2InventoryExpiry\Requests;
use Illuminate\Foundation\Http\FormRequest;
// 📅 MODULE 2 | ✅ Form Request: sale/wastage validation.
class AdjustBatchStockRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'operation' => ['required', 'in:sold,wasted'],
            'quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'wastage_reason' => ['exclude_unless:operation,wasted', 'required', 'in:Expired,Handling Damage,Quality Defect'],
            'logged_by' => ['exclude_unless:operation,wasted', 'required', 'string', 'max:120'],
        ];
    }
}
