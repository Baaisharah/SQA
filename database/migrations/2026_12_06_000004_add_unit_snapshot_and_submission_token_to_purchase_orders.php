<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 📦 MODULE 1 | 🗄️ Additive and non-destructive: no existing row, column, key or value is changed.
//  - unit_snapshot: the material's unit when the order was created (NULL for older orders, whose original unit was never recorded).
//  - submission_token: one-time identifier of the create form; the UNIQUE index makes duplicate submissions impossible (NULLs may repeat).
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_orders', 'unit_snapshot')) {
            Schema::table('purchase_orders', fn (Blueprint $table) => $table->string('unit_snapshot', 30)->nullable()->after('quantity_ordered'));
        }
        if (!Schema::hasColumn('purchase_orders', 'submission_token')) {
            Schema::table('purchase_orders', fn (Blueprint $table) => $table->string('submission_token', 36)->nullable());
        }
        if (!Schema::hasIndex('purchase_orders', 'uq_purchase_orders_submission_token')) {
            Schema::table('purchase_orders', fn (Blueprint $table) => $table->unique('submission_token', 'uq_purchase_orders_submission_token'));
        }
    }

    public function down(): void
    {
        // Recorded units and idempotency tokens are audit data; recover from a verified backup instead.
        throw new RuntimeException('Unit snapshots and submission tokens are retained. This migration requires a deliberate backup-based recovery.');
    }
};
