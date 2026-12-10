<?php
namespace Tests\Feature\Module2;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
// 🧪 MODULE 2 — Evidence for the quality-scenario test cases (TC IDs match Chapter 5 of the final report).
class QualityScenarioTest extends TestCase
{
    /** TC-002-003: required fields, numeric limits and date format are enforced; nothing is saved. */
    public function test_tc003_missing_fields_and_invalid_numbers_are_rejected(): void
    {
        $cases = [
            'item_name' => ['item_name' => ''], 'category' => ['category' => ''], 'storage_location' => ['storage_location' => ''],
            'quantity' => ['quantity' => -1], 'quantity ' => ['quantity' => 'abc'], ' quantity' => ['quantity' => 1.5], '  quantity' => ['quantity' => 4294967296],
            'production_date' => ['production_date' => '16/11/2026'], 'expiry_date' => ['expiry_date' => 'tomorrow'],
        ];
        foreach ($cases as $field => $override) {
            $this->postJson(route('module2.batches.store'), array_replace($this->batchData(), $override))->assertUnprocessable()->assertJsonValidationErrors([trim($field)]);
        }
        $this->assertDatabaseCount('dessert_batches', 0);
    }

    /** TC-002-016: SQL-injection payloads are stored/searched as plain text and never executed. */
    public function test_tc016_sql_injection_payloads_are_treated_as_data(): void
    {
        $this->fixtures();
        DB::table('dessert_batches')->where('batch_id', 29)->update(['item_name' => 'Zebra Tart Batch']); // unique name: the page placeholder already contains "Choco Jars"
        $payloads = ["'; DROP TABLE dessert_batches; --", "' OR '1'='1", "Robert'); DELETE FROM wastage_logs;--", '<script>alert(1)</script>'];
        foreach ($payloads as $i => $payload) {
            $this->post(route('module2.batches.store'), array_replace($this->batchData(), ['item_name' => $payload, 'storage_location' => $payload]))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('dessert_batches', ['item_name' => $payload]);
        }
        $this->assertTrue(Schema::hasTable('dessert_batches') && Schema::hasTable('wastage_logs'));
        $this->assertDatabaseCount('dessert_batches', 1 + count($payloads));
        $page = $this->get(route('module2.batches.index'))->assertOk();
        $page->assertDontSee('<script>alert(1)</script>', false)->assertSee(e('<script>alert(1)</script>'), false);
        foreach (["' OR '1'='1", "x'; DROP TABLE dessert_batches; --", '" OR ""="'] as $q) {
            $this->get(route('module2.batches.index', ['q' => $q]))->assertOk()->assertDontSee('Zebra Tart Batch');
        }
        $this->get(route('module2.batches.index', ['q' => 'zzz-nothing']))->assertOk()->assertDontSee('Zebra Tart Batch');
        $this->get(route('module2.batches.index', ['q' => 'Zebra']))->assertOk()->assertSee('Zebra Tart Batch');
        $this->assertTrue(Schema::hasTable('dessert_batches'));
    }

    /** TC-002-017: tampered parameters and mass-assignment attempts are rejected or ignored; data stays intact. */
    public function test_tc017_tampered_parameters_are_rejected_or_ignored(): void
    {
        $this->fixtures();
        $bad = [
            ['operation' => 'delete', 'quantity' => 1], ['operation' => 'sold', 'quantity' => 0], ['operation' => 'sold', 'quantity' => -5],
            ['operation' => 'sold', 'quantity' => '1; DROP TABLE dessert_batches'], ['operation' => 'sold', 'quantity' => 99999999999],
            ['operation' => 'wasted', 'quantity' => 1, 'wastage_reason' => 'Other', 'logged_by' => 'Farah'],
            ['operation' => 'wasted', 'quantity' => 1, 'wastage_reason' => 'Expired', 'logged_by' => str_repeat('a', 121)],
        ];
        foreach ($bad as $payload) { $this->postJson(route('module2.batches.adjust', 29), $payload)->assertUnprocessable(); }
        $this->postJson(route('module2.batches.adjust', 9999), ['operation' => 'sold', 'quantity' => 1])->assertNotFound();
        $this->deleteJson('/module2/batches/abc')->assertNotFound();
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]);
        $this->assertDatabaseCount('wastage_logs', 0);
        // Client-supplied status / id fields are ignored: status is always recomputed from the expiry date.
        $this->post(route('module2.batches.store'), array_replace($this->batchData(), ['status' => 'Expired', 'batch_id' => 1, 'expiry_date' => '2027-01-31']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('dessert_batches', ['expiry_date' => '2027-01-31', 'status' => 'Fresh']);
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'item_name' => 'Choco Jars']);
    }

    /** TC-002-022: deleting a batch removes exactly its wastage logs (no orphans) and leaves other batches' logs alone. */
    public function test_tc022_cascade_removes_only_the_deleted_batchs_logs_without_orphans(): void
    {
        $this->fixtures();
        DB::table('dessert_batches')->insert(['batch_id' => 30] + array_replace($this->batchData(), ['item_name' => 'Brownies']) + ['status' => 'Fresh']);
        foreach ([[29, 'Expired'], [29, 'Handling Damage'], [29, 'Quality Defect'], [30, 'Expired']] as [$id, $reason]) {
            $this->post(route('module2.batches.adjust', $id), ['operation' => 'wasted', 'quantity' => 1, 'wastage_reason' => $reason, 'logged_by' => 'Farah'])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('wastage_logs', 4);
        $this->delete(route('module2.batches.destroy', 29))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('dessert_batches', ['batch_id' => 29]);
        $this->assertSame(0, DB::table('wastage_logs')->where('batch_id', 29)->count());
        $this->assertSame(1, DB::table('wastage_logs')->where('batch_id', 30)->count());
        $this->assertSame(0, DB::table('wastage_logs')->whereNotIn('batch_id', DB::table('dessert_batches')->pluck('batch_id'))->count(), 'orphaned wastage logs');
    }

    /** TC-002-014 / TC-002-015: deleting is a two-step action; the confirmation names the batch and offers a safe cancel. */
    public function test_tc014_tc015_delete_requires_confirmation_and_offers_keep_option(): void
    {
        $this->fixtures();
        $this->get(route('module2.batches.index'))->assertOk()
            ->assertSee('Delete this batch?')->assertSee('You are about to delete')->assertSee('Related wastage logs will also be deleted.')
            ->assertSee('Keep batch')->assertSee('Delete batch')->assertSee('openDelete(29,', false);
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29]);
    }
}
