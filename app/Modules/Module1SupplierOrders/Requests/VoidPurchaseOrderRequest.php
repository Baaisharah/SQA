<?php
namespace App\Modules\Module1SupplierOrders\Requests;
// 📦 MODULE 1 | ✅ Form Request: void an order that was created incorrectly. A reason is mandatory.
class VoidPurchaseOrderRequest extends ReceivePurchaseOrderRequest
{
    public function rules(): array { return ['remarks' => ['required', 'string', 'max:500']]; }
    public function messages(): array { return ['remarks.required' => 'A reason is required to void a purchase order.']; }
}
