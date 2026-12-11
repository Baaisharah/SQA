<?php
namespace App\Modules\Module3RawMaterials\Repositories;

use App\Modules\Module3RawMaterials\Models\RawMaterial;
use App\Shared\Contracts\MaterialCatalog;
use Illuminate\Pagination\LengthAwarePaginator;

class RawMaterialRepository implements MaterialCatalog
{
    /**
     * Retrieve raw materials with search, filtering and pagination.
     *
     * QA2: Performance Efficiency (Time Behaviour)
     * Scenario 1: Successful Material List Page
     * Scenario 2: Successful Material Searching and Filtering
     * Scenario 3: Material Retrieval with a Large Dataset
     */
    public function listing(
        string $search,
        string $category,
        string $status
    ): LengthAwarePaginator {

        return RawMaterial::query()

            // TACTIC 1: Database Query Optimization
            // Retrieve only the necessary material columns.

            ->select([
                'material_id',
                'material_name',
                'category',
                'unit',
                'quantity_in_stock',
                'reorder_level',
                'supplier_id',
            ])

            // Eager loading to prevent the N+1 query problem.
            // Retrieve only necessary supplier information.

            ->with('supplier:supplier_id,supplier_name')


            // TACTIC 1: Database Query Optimization
            // Execute searching directly in the database.

            ->when($search !== '', function ($query) use ($search) {

                $query->where(function ($query) use ($search) {

                    $query
                        ->where(
                            'material_name',
                            'like',
                            "%$search%"
                        )

                        ->orWhere(
                            'category',
                            'like',
                            "%$search%"
                        )

                        ->orWhereHas('supplier', function ($query) use ($search) {

                            $query->where(
                                'supplier_name',
                                'like',
                                "%$search%"
                            );

                        });

                });

            })


            // TACTIC 1: Database Query Optimization
            // Filter by category directly in MySQL.

            ->when($category !== '', function ($query) use ($category) {

                $query->where('category', $category);

            })


            // Filter available materials.

            ->when($status === 'Available', function ($query) {

                $query->whereColumn(
                    'quantity_in_stock',
                    '>',
                    'reorder_level'
                );

            })


            // Filter low-stock materials.

            ->when($status === 'Low Stock', function ($query) {

                $query->where('quantity_in_stock', '>', 0)

                    ->whereColumn(
                        'quantity_in_stock',
                        '<=',
                        'reorder_level'
                    );

            })


            // Filter out-of-stock materials.

            ->when($status === 'Out of Stock', function ($query) {

                $query->where(
                    'quantity_in_stock',
                    '<=',
                    0
                );

            })


            // Prioritize materials requiring replenishment.

            ->orderByRaw('
                CASE
                    WHEN quantity_in_stock <= 0 THEN 1
                    WHEN quantity_in_stock <= reorder_level THEN 2
                    ELSE 3
                END
            ')

            ->orderBy('material_name')
            ->orderBy('material_id')


            // TACTIC 2: Pagination
            // Retrieve only 10 material records per page.

            ->paginate(10)

            // Preserve search and filter parameters
            // when navigating between pages.

            ->withQueryString();
    }


    /**
     * Retrieve material options for dropdown selections.
     *
     * TACTIC: Database Query Optimization
     */
    public function options(): array
    {
        return RawMaterial::query()

            ->select([
                'material_id',
                'material_name',
                'unit',
            ])

            ->orderBy('material_name')

            ->get()

            ->toArray();
    }


    /**
     * Retrieve material options for stock adjustment.
     *
     * TACTIC: Database Query Optimization
     */
    public function adjustmentOptions(): array
    {
        return RawMaterial::query()

            ->select([
                'material_id',
                'material_name',
                'unit',
                'quantity_in_stock',
            ])

            ->orderBy('material_name')

            ->get()

            ->toArray();
    }


    /**
     * Retrieve low-stock and out-of-stock materials.
     *
     * TACTICS:
     * - Database Query Optimization
     * - Pagination
     */
    public function alerts(): LengthAwarePaginator
    {
        return RawMaterial::query()

            // Retrieve only necessary columns.

            ->select([
                'material_id',
                'material_name',
                'category',
                'unit',
                'quantity_in_stock',
                'reorder_level',
                'supplier_id',
            ])

            // Retrieve related supplier information efficiently.

            ->with('supplier:supplier_id,supplier_name')

            // Retrieve only materials requiring replenishment.

            ->whereColumn(
                'quantity_in_stock',
                '<=',
                'reorder_level'
            )

            ->orderBy('material_name')
            ->orderBy('material_id')

            // Separate pagination for reorder alerts.

            ->paginate(10, ['*'], 'alerts_page')

            ->withQueryString();
    }


    /**
     * Return the two supported material categories.
     *
     * TACTIC: Database Query Optimization
     * Avoid unnecessary database queries for fixed values.
     */
    public function categories(): array
    {
        return [
            'Ingredient',
            'Packaging',
        ];
    }


    /**
     * Check whether a supplier is associated with raw materials.
     *
     * Use exists() instead of retrieving complete records.
     */
    public function hasSupplier(int $supplierId): bool
    {
        return RawMaterial::query()

            ->where('supplier_id', $supplierId)

            ->exists();
    }


    /**
     * Retrieve an individual raw material.
     *
     * Optional row locking protects concurrent stock updates.
     */
    public function find(
        int $id,
        bool $lock = false
    ): RawMaterial {

        return RawMaterial::query()

            ->when($lock, fn ($query) => $query->lockForUpdate())

            ->findOrFail($id);
    }


    /**
     * Create a new raw material record.
     */
    public function create(array $data): RawMaterial
    {
        return RawMaterial::create($data);
    }


    /**
     * Retrieve inventory summary statistics.
     *
     * TACTIC: Database Query Optimization
     * Calculate summary statistics in one database query.
     */
    public function stats(): array
    {
        return RawMaterial::query()

            ->selectRaw('

                COUNT(*) AS total_materials,

                COALESCE(
                    SUM(
                        CASE
                            WHEN quantity_in_stock > reorder_level
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS available_count,

                COALESCE(
                    SUM(
                        CASE
                            WHEN quantity_in_stock > 0
                            AND quantity_in_stock <= reorder_level
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS low_stock_count,

                COALESCE(
                    SUM(
                        CASE
                            WHEN quantity_in_stock <= 0
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS out_of_stock_count

            ')

            ->first()

            ->toArray();
    }
}
