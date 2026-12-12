<?php
namespace App\Modules\Module1SupplierOrders\Requests;
use App\Modules\Module1SupplierOrders\Policies\OrderQuantityPolicy;
use App\Modules\Module1SupplierOrders\Repositories\SupplierRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// 📦 MODULE 1 | ✅ Form Request: create a Pending PO. The material must belong to the supplier, the quantity must suit
// the unit, and the order date and the status are deliberately not inputs: the service assigns today's date and every new order starts Pending.
class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'submission_token' => ['required', 'uuid'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,supplier_id'],
            'material_id' => ['required', 'integer', Rule::exists('raw_materials', 'material_id')->where('supplier_id', $this->input('supplier_id'))],
            'quantity_ordered' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }
    public function messages(): array
    {
        return [
            'material_id.exists' => 'The selected material is not available from the selected supplier.',
            'submission_token.required' => 'This form has expired. Please reload the page and try again.',
            'submission_token.uuid' => 'This form has expired. Please reload the page and try again.',
        ];
    }
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['supplier_id', 'material_id', 'quantity_ordered'])) { return; }
            $material = app(SupplierRepository::class)->findMaterial((int) $this->input('supplier_id'), (int) $this->input('material_id'));
            $policy = app(OrderQuantityPolicy::class);
            if ($material && $policy->violates($material->unit, (string) $this->input('quantity_ordered'))) {
                $validator->errors()->add('quantity_ordered', $policy->message($material->unit));
            }
        }];
    }
}
