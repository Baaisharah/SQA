<?php
namespace App\Modules\Module3RawMaterials\Requests;
use Illuminate\Foundation\Http\FormRequest;
// 🧱 MODULE 3 | ✅ Form Request: raw material fields and existing supplier.
class StoreRawMaterialRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'material_name' => ['required', 'string', 'max:150'], 'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity_in_stock' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,supplier_id'],
        ];
    }
}
