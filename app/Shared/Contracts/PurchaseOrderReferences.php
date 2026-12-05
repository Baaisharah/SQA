<?php
namespace App\Shared\Contracts;
// 🔗 Reference checks protect PO history without exposing purchase-order workflows.
interface PurchaseOrderReferences
{
    public function hasMaterial(int $materialId): bool;
}
