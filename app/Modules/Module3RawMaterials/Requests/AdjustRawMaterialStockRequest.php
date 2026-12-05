<?php
namespace App\Modules\Module3RawMaterials\Requests;
use Illuminate\Foundation\Http\FormRequest;
// 🧱 MODULE 3 | ✅ Form Request: positive stock adjustment.
class AdjustRawMaterialStockRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['direction' => ['required', 'in:received,used'], 'adjustment' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2']];
    }
}
