<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RawMaterialCapacitySeeder extends Seeder
{
    public function run(): void
    {
        $supplierId = DB::table('suppliers')
            ->value('supplier_id');

        if (!$supplierId) {
            throw new \RuntimeException(
                'Please register a supplier first.'
            );
        }

        $materials = [];

        // Generate 500 sample materials for capacity testing.
        for ($i = 1; $i <= 500; $i++) {
            $ingredient = $i % 2 !== 0;

            $materials[] = [
                'material_name' => sprintf(
                    'Capacity Test Material %03d', $i
                ),
                'category' => $ingredient
                    ? 'Ingredient'
                    : 'Packaging',
                'unit' => $ingredient ? 'kg' : 'pieces',
                'quantity_in_stock' => $i % 51,
                'reorder_level' => 10,
                'supplier_id' => $supplierId,
            ];
        }

        // Insert records in batches of 100.
        foreach (array_chunk($materials, 100) as $chunk) {
            DB::table('raw_materials')->insert($chunk);
        }

        $this->command->info(
            '500 capacity test materials inserted successfully.'
        );
    }
}
