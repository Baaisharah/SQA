<?php
namespace Tests\Feature\Module3;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use App\Modules\Module3RawMaterials\Repositories\RawMaterialRepository;

class RawMaterialCapacityTest extends TestCase
{
    /**
     * QA2: Performance Efficiency (Time Behaviour)
     * Scenario 3: Material Retrieval with a Large Dataset
     *
     * Tactics:
     * - Pagination
     * - Database Query Optimization
     */
    public function test_large_dataset_is_paginated(): void
    {
        $this->fixtures();

        $materials = [];

        // Generate 500 raw material records.
        for ($i = 1; $i <= 500; $i++) {
            $materials[] = array_replace(
                $this->materialData(),
                [
                    'material_name' => sprintf(
                        'Capacity Material %03d', $i
                    ),
                    'category' => $i % 2 === 0
                        ? 'Packaging'
                        : 'Ingredient',
                ]
            );
        }

        // Insert records in batches.
        foreach (array_chunk($materials, 100) as $chunk) {
            DB::table('raw_materials')->insert($chunk);
        }

        $repository = app(RawMaterialRepository::class);

        $page = $repository->listing(
            'Capacity Material',
            '',
            ''
        );

        // Verify total material records.
        $this->assertSame(500, $page->total());

        // Verify pagination: 10 records per page.
        $this->assertCount(10, $page->items());

        // Verify total pages: 500 / 10 = 50 pages.
        $this->assertSame(50, $page->lastPage());

        // Verify supplier eager loading.
        foreach ($page->items() as $material) {
            $this->assertTrue(
                $material->relationLoaded('supplier')
            );
        }

        // Verify category filtering with a large dataset.
        $filteredPage = $repository->listing(
            'Capacity Material',
            'Packaging',
            ''
        );

        $this->assertSame(250, $filteredPage->total());

        // Verify navigation to the second page.
        $this->get(route('module3.materials.index', [
            'q' => 'Capacity Material',
            'page' => 2,
        ]))
        ->assertOk()
        ->assertSee('of 500')
        ->assertSee('Previous');
    }
}
