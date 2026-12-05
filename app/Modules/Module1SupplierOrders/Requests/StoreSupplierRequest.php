<?php
namespace App\Modules\Module1SupplierOrders\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 📦 MODULE 1 | ✅ Form Request: supplier validation.
class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'supplier_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{6,29}$/D'],
            'email' => ['required', 'email', 'max:150', Rule::unique('suppliers', 'email')->ignore($this->route('supplier'), 'supplier_id')],
            'address' => ['required', 'string', 'max:255'],
        ];
    }
}
