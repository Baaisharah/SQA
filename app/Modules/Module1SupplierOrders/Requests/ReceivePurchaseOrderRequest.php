<?php
namespace App\Modules\Module1SupplierOrders\Requests;
use Illuminate\Foundation\Http\FormRequest;
// 📦 MODULE 1 | ✅ Form Request: receive an order. Target status comes from the endpoint.
class ReceivePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['remarks' => ['nullable', 'string', 'max:500']]; }
}
