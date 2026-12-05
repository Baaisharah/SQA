<?php
namespace App\Modules\Module1SupplierOrders\Requests;
use Illuminate\Foundation\Http\FormRequest;
// 📦 MODULE 1 | ✅ Form Request: create a Pending PO with existing references.
class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,supplier_id'],
            'material_id' => ['required', 'integer', 'exists:raw_materials,material_id'],
            'quantity_ordered' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'order_date' => ['required', 'date_format:Y-m-d'],
            'order_status' => ['sometimes', 'required', 'in:Pending'],
        ];
    }
}
