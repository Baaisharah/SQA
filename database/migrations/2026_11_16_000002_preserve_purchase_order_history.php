<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 📦 MODULE 1 | 🗄️ Additive audit history; retain existing rows and primary keys.
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_orders', 'remarks')) {
            Schema::table('purchase_orders', fn (Blueprint $table) => $table->string('remarks', 500)->nullable());
        }
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN order_status ENUM('Pending','Received','Cancelled','Voided') NOT NULL DEFAULT 'Pending'");
            // Change existing cascades to RESTRICT without deleting or recreating any records.
            foreach ([['raw_materials', 'supplier_id', 'suppliers', 'supplier_id'], ['purchase_orders', 'supplier_id', 'suppliers', 'supplier_id'], ['purchase_orders', 'material_id', 'raw_materials', 'material_id']] as [$table, $column, $parent, $key]) {
                $constraints = DB::select('SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?', [$table, $column, $parent]);
                foreach ($constraints as $constraint) {
                    $name = str_replace('`', '``', $constraint->CONSTRAINT_NAME);
                    DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$name`");
                }
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->foreign($column)->references($key)->on($parent)->restrictOnDelete()->cascadeOnUpdate());
            }
        }
        if (!Schema::hasTable('purchase_order_status_history')) {
            Schema::create('purchase_order_status_history', function (Blueprint $table) {
                $table->increments('history_id'); $table->unsignedInteger('order_id');
                $table->string('from_status', 20)->nullable(); $table->string('to_status', 20);
                $table->string('remarks', 500)->nullable(); $table->dateTime('changed_at');
                $table->index(['order_id', 'changed_at']);
                $table->foreign('order_id')->references('order_id')->on('purchase_orders')->restrictOnDelete();
            });
        }
        // Historical transitions cannot be reconstructed; record an explicitly labelled baseline.
        DB::table('purchase_orders')->whereNotExists(function ($query) {
            $query->selectRaw('1')->from('purchase_order_status_history')->whereColumn('purchase_order_status_history.order_id', 'purchase_orders.order_id');
        })->orderBy('order_id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                DB::table('purchase_order_status_history')->insert([
                    'order_id' => $order->order_id, 'from_status' => null, 'to_status' => $order->order_status,
                    'remarks' => 'Imported baseline; earlier transition timestamps are unknown.', 'changed_at' => now(),
                ]);
            }
        }, 'order_id');
    }
    public function down(): void
    {
        throw new RuntimeException('Audit history is retained. This migration requires a deliberate backup-based recovery.');
    }
};
