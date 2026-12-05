<?php
namespace App\Modules\Module1SupplierOrders\Policies;
// 📦 MODULE 1 | 🧠 Domain transition policy (not a user authorization policy).
class PurchaseOrderStatusPolicy
{
    public function allows(string $current, string $target): bool
    {
        return $current === 'Pending' && in_array($target, ['Received', 'Cancelled', 'Voided'], true);
    }
}
