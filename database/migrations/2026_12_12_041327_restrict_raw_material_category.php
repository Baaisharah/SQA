
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check for unexpected categories before modifying data.
        $invalidCategories = DB::table('raw_materials')
            ->where(function ($query) {
                $query->whereNotIn('category', [
                    'Ingredient',
                    'Packaging',
                    'Baking Ingredient',
                    'Chocolate',
                    'Dairy'
                ])->orWhereNull('category');
            })
            ->exists();

        if ($invalidCategories) {
            throw new \RuntimeException(
                'Unexpected material categories found. Please correct them before running this migration.'
            );
        }

        // Convert existing ingredient categories into Ingredient.
        DB::table('raw_materials')
            ->whereIn('category', [
                'Baking Ingredient',
                'Chocolate',
                'Dairy'
            ])
            ->update([
                'category' => 'Ingredient'
            ]);

        // Restrict the database to two supported categories.
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->enum('category', [
                'Ingredient',
                'Packaging'
            ])->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore the original category column data type.
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->string('category', 80)
                ->nullable(false)
                ->change();
        });
    }
};
