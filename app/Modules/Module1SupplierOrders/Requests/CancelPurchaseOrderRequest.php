<?php
namespace App\Modules\Module1SupplierOrders\Requests;
// 📦 MODULE 1 | ✅ Form Request: cancel a valid order that is no longer required. A reason is mandatory.
class CancelPurchaseOrderRequest extends ReceivePurchaseOrderRequest
{
    public function rules(): array { return ['remarks' => ['required', 'string', 'max:500']]; }
    public function messages(): array { return ['remarks.required' => 'A reason is required to cancel a purchase order.']; }
}
