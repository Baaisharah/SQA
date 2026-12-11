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

    public function test_zero_and_negative_adjustments_are_rejected(): void
{
    $this->fixtures();

    foreach (['0', '-1', '-5.50'] as $quantity) {

        $this->postJson(
            route('module3.materials.adjust', 73),
            [
                'direction' => 'received',
                'adjustment' => $quantity,
            ]
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['adjustment']);

        $this->assertDatabaseHas('raw_materials', [
            'material_id' => 73,
            'quantity_in_stock' => 5.25,
        ]);
    }
}

public function test_excessive_deduction_preserves_stock(): void
{
    $this->fixtures();

    $this->postJson(
        route('module3.materials.adjust', 73),
        [
            'direction' => 'used',
            'adjustment' => '10.00',
        ]
    )
    ->assertUnprocessable()
    ->assertJsonValidationErrors(['adjustment']);

    $this->assertDatabaseHas('raw_materials', [
        'material_id' => 73,
        'quantity_in_stock' => 5.25,
    ]);
}

public function test_using_all_stock_updates_quantity_to_zero(): void
{
    $this->fixtures();

    $this->post(
        route('module3.materials.adjust', 73),
        [
            'direction' => 'used',
            'adjustment' => '5.25',
        ]
    )->assertSessionHasNoErrors();

    $this->assertDatabaseHas('raw_materials', [
        'material_id' => 73,
        'quantity_in_stock' => 0,
    ]);

    $response = $this->get(
        route('module3.materials.index')
    );

    $response->assertOk();

    $materials = $response->viewData('materials');

    $this->assertSame(
        'Out of Stock',
        $materials[0]['stock_status']
    );
}

public function test_material_can_be_created_and_viewed(): void
{
    $this->fixtures();

    $data = array_replace(
        $this->materialData(),
        ['material_name' => 'Test Chocolate']
    );

    $this->post(
        route('module3.materials.store'),
        $data
    )->assertSessionHasNoErrors();

    $this->assertDatabaseHas(
        'raw_materials',
        ['material_name' => 'Test Chocolate']
    );

    $this->get(route('module3.materials.index'))
        ->assertOk()
        ->assertSee('Test Chocolate');
}

public function test_invalid_category_is_rejected(): void
{
    $this->fixtures();

    $data = array_replace(
        $this->materialData(),
        [
            'material_name' => 'Invalid Category Test',
            'category' => 'Equipment',
        ]
    );

    $this->postJson(
        route('module3.materials.store'),
        $data
    )
    ->assertUnprocessable()
    ->assertJsonValidationErrors(['category']);

    $this->assertDatabaseMissing('raw_materials', [
        'material_name' => 'Invalid Category Test',
    ]);
}

public function test_invalid_adjustment_direction_is_rejected(): void
{
    $this->fixtures();

    $this->postJson(
        route('module3.materials.adjust', 73),
        [
            'direction' => 'invalid',
            'adjustment' => '5.00',
        ]
    )
    ->assertUnprocessable()
    ->assertJsonValidationErrors(['direction']);

    $this->assertDatabaseHas('raw_materials', [
        'material_id' => 73,
        'quantity_in_stock' => 5.25,
    ]);
}
}
