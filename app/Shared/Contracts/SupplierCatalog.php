<?php
namespace App\Shared\Contracts;
// 🔗 Read-only supplier lookup for Module 3.
interface SupplierCatalog
{
    public function options(): array;
}
