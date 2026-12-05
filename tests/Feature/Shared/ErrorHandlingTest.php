<?php
namespace Tests\Feature\Shared;
use Tests\TestCase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use App\Modules\Module1SupplierOrders\Models\Supplier;
// 🧪 🔒 Shared recoverability: technical errors are logged and never returned to users.
class ErrorHandlingTest extends TestCase
{
    public function test_database_failure_rolls_back_logs_and_returns_safe_response(): void
    {
        Log::spy();
        Supplier::creating(fn () => throw new QueryException('sqlite', 'INSERT private_database_details', [], new \PDOException('Private connection details')));
        try {
            $response = $this->postJson(route('module1.suppliers.store'), $this->supplierData());
            $response->assertStatus(503)->assertJsonPath('message', 'The database operation could not be completed. No changes were saved.');
            $response->assertDontSee('private_database_details')->assertDontSee('Private connection details');
        } finally { Supplier::flushEventListeners(); }
        $this->assertDatabaseCount('suppliers', 0);
        Log::shouldHaveReceived('error')->once();
    }
}
