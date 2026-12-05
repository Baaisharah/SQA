<?php
namespace App\Shared\Contracts;
// 🔗 Read-only boundary: Module 1 can read material options and supplier references.
interface MaterialCatalog
{
    public function options(): array;
    public function hasSupplier(int $supplierId): bool;
}
