<?php
namespace Tests\Feature\Module1;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Improvement 7: the obsolete legacy total_price column is removed safely and can be restored by rollback.
class LegacyTotalPriceMigrationTest extends TestCase
{
    private function migration(): object
    {
        return require database_path('migrations/2026_12_11_000005_drop_legacy_total_price_from_purchase_orders.php');
    }

    private function addLegacyColumn(): void
    {
        // Simulates a database imported from the legacy schema (the column was never created by these migrations).
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->decimal('total_price', 10, 2)->default(0));
    }

    public function test_fresh_schema_has_no_total_price_and_the_migration_is_a_no_op(): void
    {
        $this->assertFalse(Schema::hasColumn('purchase_orders', 'total_price'));
        $this->migration()->up();
        $this->assertFalse(Schema::hasColumn('purchase_orders', 'total_price'));
        $this->assertTrue(Schema::hasColumns('purchase_orders', ['order_id', 'supplier_id', 'material_id', 'quantity_ordered', 'unit_snapshot', 'order_status', 'order_date', 'remarks', 'submission_token']));
    }

    public function test_legacy_column_is_dropped_without_touching_other_data_and_rollback_restores_it(): void
    {
        $this->fixtures();
        $this->addLegacyColumn();
        $before = (array) DB::table('purchase_orders')->where('order_id', 105)->first();
        $this->assertSame('0', (string) (float) $before['total_price']);

        $this->migration()->up();
        $this->assertFalse(Schema::hasColumn('purchase_orders', 'total_price'));
        unset($before['total_price']);
        $this->assertEquals($before, (array) DB::table('purchase_orders')->where('order_id', 105)->first());

        $this->migration()->down();
        $this->assertTrue(Schema::hasColumn('purchase_orders', 'total_price'));
        $this->assertEquals(0.0, (float) DB::table('purchase_orders')->where('order_id', 105)->value('total_price'));

        $this->migration()->up(); // re-application after rollback
        $this->assertFalse(Schema::hasColumn('purchase_orders', 'total_price'));

        // Existing behaviour still works without the column (FC-01 create path).
        $this->post('/module1/purchase-orders', $this->orderPayload())->assertRedirect();
        $this->assertDatabaseHas('purchase_orders', ['supplier_id' => 41, 'material_id' => 73, 'order_status' => 'Pending', 'unit_snapshot' => 'kg']);
    }

    public function test_migration_refuses_to_drop_meaningful_price_data(): void
    {
        $this->fixtures();
        $this->addLegacyColumn();
        DB::table('purchase_orders')->where('order_id', 105)->update(['total_price' => 12.5]);

        try {
            $this->migration()->up();
            $this->fail('The migration must refuse to drop non-zero prices.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('refusing to drop meaningful data', $e->getMessage());
        }
        $this->assertTrue(Schema::hasColumn('purchase_orders', 'total_price'));
        $this->assertEquals(12.5, (float) DB::table('purchase_orders')->where('order_id', 105)->value('total_price'));
    }
}
