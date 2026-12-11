
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * QA2: Performance Efficiency (Time Behaviour)
     *
     * Tactic: Database Indexing
     * Scenario 2: Successful Material Searching and Filtering
     * Scenario 3: Material Retrieval with a Large Dataset
     */
    public function up(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {

            // Index frequently searched material names.
            $table->index(
                'material_name',
                'idx_raw_materials_name'
            );

            // Index frequently filtered categories.
            $table->index(
                'category',
                'idx_raw_materials_category'
            );

        });
    }

    /**
     * Reverse the database changes.
     */
    public function down(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {

            $table->dropIndex('idx_raw_materials_name');

            $table->dropIndex('idx_raw_materials_category');

        });
    }
};
