<?php

namespace Tests\Unit\Module3;

use App\Modules\Module3RawMaterials\Services\RawMaterialService;
use App\Modules\Module3RawMaterials\Repositories\RawMaterialRepository;
use App\Shared\Contracts\SupplierCatalog;
use App\Shared\Contracts\PurchaseOrderReferences;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class StockStatusTest extends TestCase
{
    #[DataProvider('stockStatusCases')]
    public function test_stock_status_calculation(
        float $quantity,
        float $reorderLevel,
        string $expected
    ): void {
        $service = new RawMaterialService(
            $this->createMock(RawMaterialRepository::class),
            $this->createMock(SupplierCatalog::class),
            $this->createMock(PurchaseOrderReferences::class)
        );

        $actual = $service->stockStatus(
            $quantity,
            $reorderLevel
        );

        $this->assertSame($expected, $actual);
    }

    public static function stockStatusCases(): array
    {
        return [
            'above reorder level' =>
                [20, 10, 'Available'],

            'just above reorder level' =>
                [10.01, 10, 'Available'],

            'equal to reorder level' =>
                [10, 10, 'Low Stock'],

            'below reorder level' =>
                [5, 10, 'Low Stock'],

            'minimum positive quantity' =>
                [0.01, 10, 'Low Stock'],

            'zero quantity' =>
                [0, 10, 'Out of Stock'],

            'zero quantity and reorder level' =>
                [0, 0, 'Out of Stock'],

            'positive quantity with zero reorder level' =>
                [5, 0, 'Available'],
        ];
    }
}