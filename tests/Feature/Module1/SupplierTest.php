<?php
namespace Tests\Feature\Module1;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
// 🧪 MODULE 1 — Supplier validation and relationship protection.
class SupplierTest extends TestCase
{
    public function test_supplier_crud_for_an_unreferenced_supplier(): void
    {
        $this->post(route('module1.suppliers.store'), $this->supplierData())->assertRedirect(route('module1.suppliers.index'));
        $id = DB::table('suppliers')->value('supplier_id');
        $this->patch(route('module1.suppliers.update', $id), array_replace($this->supplierData(), ['supplier_name' => 'Updated']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => $id, 'supplier_name' => 'Updated']);
        $this->delete(route('module1.suppliers.destroy', $id))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('suppliers', 0);
    }
    public function test_invalid_supplier_and_duplicate_email_do_not_write(): void
    {
        $this->fixtures();
        $this->postJson(route('module1.suppliers.store'), array_replace($this->supplierData(), ['phone' => 'bad']))->assertUnprocessable()->assertJsonValidationErrors(['phone', 'email']);
        $this->assertDatabaseCount('suppliers', 1);
    }
    public function test_referenced_supplier_deletion_preserves_all_records(): void
    {
        $this->fixtures();
        $this->deleteJson(route('module1.suppliers.destroy', 41))->assertUnprocessable();
        $this->assertDatabaseHas('suppliers', ['supplier_id' => 41]);
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73]);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105]);
    }
    public function test_nonexistent_supplier_returns_404(): void
    {
        $this->deleteJson(route('module1.suppliers.destroy', 999))->assertNotFound();
    }
}
