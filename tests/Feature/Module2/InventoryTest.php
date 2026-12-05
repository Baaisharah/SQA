<?php
namespace Tests\Feature\Module2;
use Tests\TestCase;
use App\Modules\Module2InventoryExpiry\Models\WastageLog;
use App\Modules\Module2InventoryExpiry\Services\InventoryService;
// 🧪 MODULE 2 — Independent dessert stock/wastage transactions.
class InventoryTest extends TestCase
{
    public function test_create_refresh_search_and_delete_batch(): void
    {
        $this->post(route('module2.batches.store'), $this->batchData())->assertSessionHasNoErrors();
        $this->get(route('module2.batches.index', ['q' => 'Choco']))->assertOk()->assertSee('Choco Jars');
        $this->assertDatabaseHas('dessert_batches', ['status' => 'Fresh']);
        $id = \Illuminate\Support\Facades\DB::table('dessert_batches')->value('batch_id');
        $this->delete(route('module2.batches.destroy', $id))->assertSessionHasNoErrors(); $this->assertDatabaseCount('dessert_batches', 0);
    }
    public function test_sale_and_wastage_deduct_once_with_required_audit_fields(): void
    {
        $this->fixtures();
        $this->post(route('module2.batches.adjust', 29), ['operation' => 'sold', 'quantity' => 2])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('wastage_logs', 0);
        $this->post(route('module2.batches.adjust', 29), ['operation' => 'wasted', 'quantity' => 3, 'wastage_reason' => 'Quality Defect', 'logged_by' => 'Farah'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 5]);
        $this->assertDatabaseHas('wastage_logs', ['batch_id' => 29, 'quantity_wasted' => 3, 'logged_by' => 'Farah', 'logged_date' => '2026-11-16']);
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 5.25]);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
        $this->delete(route('module2.batches.destroy', 29)); $this->assertDatabaseCount('wastage_logs', 0);
    }
    public function test_overdeduction_missing_staff_and_invalid_dates_are_rejected(): void
    {
        $this->fixtures();
        $this->postJson(route('module2.batches.adjust', 29), ['operation' => 'sold', 'quantity' => 11])->assertUnprocessable();
        $this->postJson(route('module2.batches.adjust', 29), ['operation' => 'wasted', 'quantity' => 1])->assertUnprocessable()->assertJsonValidationErrors(['wastage_reason', 'logged_by']);
        $this->postJson(route('module2.batches.store'), array_replace($this->batchData(), ['expiry_date' => '2026-11-15']))->assertUnprocessable();
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]);
    }
    public function test_wastage_failure_rolls_back_quantity(): void
    {
        $this->fixtures(); WastageLog::creating(fn () => throw new \RuntimeException('Log failed'));
        try { app(InventoryService::class)->adjust(29, ['operation' => 'wasted', 'quantity' => 2, 'wastage_reason' => 'Expired', 'logged_by' => 'Farah']); $this->fail('Expected failure'); }
        catch (\RuntimeException $e) { $this->assertSame('Log failed', $e->getMessage()); }
        finally { WastageLog::flushEventListeners(); }
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]); $this->assertDatabaseCount('wastage_logs', 0);
    }
}
