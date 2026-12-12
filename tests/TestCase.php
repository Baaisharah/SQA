<?php
namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /** Most tests run as a signed-in admin; AuthTest turns this off to test guests. */
    protected bool $signedIn = true;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Tests require an isolated in-memory SQLite database.');
        }
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->travelTo(\Carbon\Carbon::parse('2026-11-16 12:00:00', 'Asia/Singapore'));
        if ($this->signedIn) { $this->actingAs($this->makeUser('admin')); }
    }
    protected function makeUser(string $role, string $password = 'Password#2026'): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $role.'@example.test', 'password' => $password, 'role' => $role]);
    }
    protected function fixtures(): void
    {
        DB::table('suppliers')->insert(['supplier_id' => 41] + $this->supplierData());
        DB::table('raw_materials')->insert(['material_id' => 73] + $this->materialData());
        DB::table('purchase_orders')->insert(['order_id' => 105, 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => 3.25, 'order_status' => 'Pending', 'order_date' => '2026-11-16']);
        DB::table('dessert_batches')->insert(['batch_id' => 29] + $this->batchData() + ['status' => 'Fresh']);
    }
    // Module 1 create-order form payload: a fresh idempotency token per intentional new order; the order date is never sent.
    protected function orderPayload(array $override = []): array { return array_merge(['submission_token' => (string) \Illuminate\Support\Str::uuid(), 'supplier_id' => 41, 'material_id' => 73, 'quantity_ordered' => '2'], $override); }
    protected function supplierData(): array { return ['supplier_name' => 'Sweet Supply', 'contact_person' => 'Aisha', 'phone' => '+60-12-555-0101', 'email' => 'aisha@example.com', 'address' => '12 Jalan Pastry']; }
    protected function materialData(): array { return ['material_name' => 'Butter', 'category' => 'Ingredient', 'unit' => 'kg', 'quantity_in_stock' => '5.25', 'reorder_level' => '6.00', 'supplier_id' => 41]; }
    protected function batchData(): array { return ['item_name' => 'Choco Jars', 'category' => 'Choco Jar', 'quantity' => 10, 'production_date' => '2026-11-16', 'expiry_date' => '2026-11-20', 'storage_location' => 'Chiller A']; }
}
