<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 🗄️ Database: create missing legacy tables; never replace tables, seed data or reset IDs.
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->increments('supplier_id');
                $table->string('supplier_name', 150); $table->string('contact_person', 120);
                $table->string('phone', 30); $table->string('email', 150)->unique('uq_suppliers_email');
                $table->string('address', 255);
            });
        }
        if (!Schema::hasTable('raw_materials')) {
            Schema::create('raw_materials', function (Blueprint $table) {
                $table->increments('material_id'); $table->string('material_name', 150);
                $table->string('category', 80); $table->string('unit', 30);
                $table->decimal('quantity_in_stock', 10, 2)->default(0);
                $table->decimal('reorder_level', 10, 2)->default(0);
                $table->unsignedInteger('supplier_id')->index('idx_raw_materials_supplier_id');
                $table->foreign('supplier_id', 'fk_raw_materials_supplier')->references('supplier_id')->on('suppliers')->restrictOnDelete()->cascadeOnUpdate();
            });
        }
        if (!Schema::hasTable('dessert_batches')) {
            Schema::create('dessert_batches', function (Blueprint $table) {
                $table->increments('batch_id'); $table->string('item_name', 150); $table->string('category', 80);
                $table->unsignedInteger('quantity')->default(0); $table->date('production_date'); $table->date('expiry_date')->index('idx_dessert_batches_expiry_date');
                $table->string('storage_location', 120);
                $table->enum('status', ['Fresh', 'Expiring Soon', 'Expired'])->default('Fresh')->index('idx_dessert_batches_status');
            });
        }
        if (!Schema::hasTable('wastage_logs')) {
            Schema::create('wastage_logs', function (Blueprint $table) {
                $table->increments('log_id'); $table->unsignedInteger('batch_id')->index('idx_wastage_logs_batch_id');
                $table->string('item_name', 150); $table->unsignedInteger('quantity_wasted');
                $table->enum('wastage_reason', ['Expired', 'Handling Damage', 'Quality Defect']);
                $table->date('logged_date'); $table->string('logged_by', 120);
                $table->foreign('batch_id', 'fk_wastage_logs_batch')->references('batch_id')->on('dessert_batches')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
        if (!Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->increments('order_id'); $table->unsignedInteger('supplier_id')->index('idx_purchase_orders_supplier_id');
                $table->unsignedInteger('material_id')->index('idx_purchase_orders_material_id');
                $table->decimal('quantity_ordered', 10, 2);
                $table->enum('order_status', ['Pending', 'Received', 'Cancelled', 'Voided'])->default('Pending')->index('idx_purchase_orders_status');
                $table->date('order_date')->index('idx_purchase_orders_date'); $table->string('remarks', 500)->nullable();
                $table->foreign('supplier_id', 'fk_purchase_orders_supplier')->references('supplier_id')->on('suppliers')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreign('material_id', 'fk_purchase_orders_material')->references('material_id')->on('raw_materials')->restrictOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Adoption has no destructive rollback: tables may contain pre-existing production data.
        throw new RuntimeException('Legacy table adoption cannot be rolled back. Restore a verified backup if required.');
    }
};
