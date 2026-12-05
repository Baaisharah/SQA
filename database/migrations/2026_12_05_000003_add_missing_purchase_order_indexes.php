<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 📦 MODULE 1 | 🗄️ Adopted purchase_orders tables may lack indexes that fresh installs already have.
return new class extends Migration {
    public function up(): void
    {
        foreach (['idx_purchase_orders_status' => 'order_status', 'idx_purchase_orders_date' => 'order_date'] as $index => $column) {
            if (!Schema::hasIndex('purchase_orders', $index)) {
                Schema::table('purchase_orders', fn (Blueprint $table) => $table->index($column, $index));
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty: on fresh installs these indexes belong to the baseline migration.
    }
};
