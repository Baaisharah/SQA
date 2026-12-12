<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 📦 MODULE 1 | 🗄️ Removes the obsolete legacy purchase_orders.total_price column (Improvement 7).
//  - Pricing was removed from Module 1 (commit 5834c08); no model, service, repository, view, script, SQL object or
//    other module reads or writes the column, and every existing value is the default 0.00.
//  - The column was never created by these migrations: it exists only in databases imported from the legacy schema.
//    Fresh databases therefore have nothing to drop and up() does nothing.
//  - Safety guard: if any row holds a non-zero total_price the migration stops without changing anything, because
//    that would be real data. Back up the database before running it (see the Improvement 7 evidence folder).
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_orders', 'total_price')) {
            return;
        }
        $nonZero = DB::table('purchase_orders')->where('total_price', '<>', 0)->count();
        if ($nonZero > 0) {
            throw new RuntimeException("purchase_orders.total_price holds $nonZero non-zero value(s); refusing to drop meaningful data.");
        }
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->dropColumn('total_price'));
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_orders', 'total_price')) {
            return;
        }
        // Restores the original legacy definition and position: DECIMAL(10,2) NOT NULL DEFAULT 0.00 after unit_snapshot.
        // Every original value was 0.00, so the restored column holds exactly the data that was removed.
        $after = Schema::hasColumn('purchase_orders', 'unit_snapshot') ? 'unit_snapshot' : 'quantity_ordered';
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->decimal('total_price', 10, 2)->default(0)->after($after));
    }
};
