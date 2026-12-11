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
            'material_name' => ['required', 'string', 'max:150'], 'category' => ['required', 'string', 'in:Ingredient,Packaging'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity_in_stock' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,supplier_id'],
        ];
    }

    public function messages(): array
{
    return [
        'material_name.required' =>
            'Please enter the material name.',

        'category.required' =>
            'Please select a material category.',

        'category.in' =>
            'Please select Ingredient or Packaging.',

        'unit.required' =>
            'Please enter a measurement unit.',

        'quantity_in_stock.required' =>
            'Please enter the current stock quantity.',

        'quantity_in_stock.numeric' =>
            'Stock quantity must be a number.',

        'quantity_in_stock.min' =>
            'Stock quantity cannot be negative.',

        'reorder_level.required' =>
            'Please enter the reorder level.',

        'reorder_level.min' =>
            'Reorder level cannot be negative.',

        'supplier_id.required' =>
            'Please select a supplier.',

        'supplier_id.exists' =>
            'The selected supplier is not available.',
    ];
}
}
