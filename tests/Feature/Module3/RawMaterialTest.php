<?php
namespace Tests\Feature\Module3;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
// 🧪 MODULE 3 — Independent material CRUD, stock arithmetic and filtering.
class RawMaterialTest extends TestCase
{
    public function test_material_crud_and_stock_adjustments(): void
    {
        $this->fixtures();
        $this->post(route('module3.materials.store'), $this->materialData())->assertSessionHasNoErrors();
        $id = DB::table('raw_materials')->max('material_id');
        $this->patch(route('module3.materials.update', $id), array_replace($this->materialData(), ['material_name' => 'Flour']))->assertSessionHasNoErrors();
        $this->post(route('module3.materials.adjust', $id), ['direction' => 'received', 'adjustment' => '0.10'])->assertSessionHasNoErrors();
        $this->post(route('module3.materials.adjust', $id), ['direction' => 'used', 'adjustment' => '0.25'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('raw_materials', ['material_id' => $id, 'material_name' => 'Flour', 'quantity_in_stock' => 5.10]);
        $this->assertDatabaseHas('purchase_orders', ['order_id' => 105, 'order_status' => 'Pending']);
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]);
        $this->delete(route('module3.materials.destroy', $id))->assertSessionHasNoErrors(); $this->assertDatabaseCount('raw_materials', 1);
    }
    public function test_invalid_references_negative_stock_and_precision_are_rejected(): void
    {
        $this->fixtures();
        $this->postJson(route('module3.materials.store'), array_replace($this->materialData(), ['supplier_id' => 999, 'quantity_in_stock' => -1]))->assertUnprocessable()->assertJsonValidationErrors(['supplier_id', 'quantity_in_stock']);
        foreach (['6.00', '0.001'] as $amount) {
            $this->postJson(route('module3.materials.adjust', 73), ['direction' => 'used', 'adjustment' => $amount])->assertUnprocessable();
        }
        DB::table('raw_materials')->where('material_id', 73)->update(['quantity_in_stock' => 99999999.99]);
        $this->postJson(route('module3.materials.adjust', 73), ['direction' => 'received', 'adjustment' => '0.01'])->assertUnprocessable();
        $this->assertDatabaseHas('raw_materials', ['material_id' => 73, 'quantity_in_stock' => 99999999.99]);
    }
    public function test_material_delete_protects_po_history(): void
    {
        $this->fixtures(); $this->deleteJson(route('module3.materials.destroy', 73))->assertUnprocessable();
        $this->assertDatabaseCount('raw_materials', 1); $this->assertDatabaseCount('purchase_orders', 1);
    }
    public function test_search_category_and_stock_filters_are_combined(): void
    {
        $this->fixtures();
        $this->get(route('module3.materials.index', ['q' => 'Sweet Supply', 'category' => 'Ingredient', 'status' => 'Low Stock']))->assertOk()->assertSee('Butter');
        $this->get(route('module3.materials.index', ['status' => 'Available']))->assertOk()->assertSee('No raw materials found');
    }
}
