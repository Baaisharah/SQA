
{{-- 🧱 MODULE 3 | 👁️ View: materials/create --}}
@extends('module3.layout')

@section('moduleContent')

<div class="max-w-3xl p-5 sm:p-8">

    <div class="mb-6">
        <h2 class="text-xl font-bold">Add raw material</h2>
        <p class="mt-1 text-xs text-[#8A7777]">
            Register a new ingredient or packaging item.
        </p>
    </div>

    <form action="{{ route('module3.materials.store') }}"
          method="post" novalidate>

        @csrf

        <input name="action" type="hidden" value="create_material">
        <input name="material_id" type="hidden" value="">

        <div class="grid gap-5 sm:grid-cols-2">

            {{-- MATERIAL NAME --}}
            <label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">

                Material name <span class="text-red-500">*</span>

                <input
                    class="field mt-2 @error('material_name') !border-red-500 @enderror"
                    name="material_name"
                    value="{{ old('material_name') }}"
                    required
                    maxlength="150"
                    placeholder="e.g. Milk Chocolate Couverture">

                @error('material_name')
                    <p class="mt-1 text-xs text-red-600" role="alert">
                        {{ $message }}
                    </p>
                @enderror

            

            </label>


            {{-- CATEGORY --}}
            <label class="text-xs font-bold text-[#6F5A59]">

                Category <span class="text-red-500">*</span>

                <select
                    class="field mt-2 @error('category') !border-red-500 @enderror"
                    name="category"
                    required>

                    <option value="">Choose category</option>

                    <option value="Ingredient"
                        @selected(old('category') === 'Ingredient')>
                        Ingredient
                    </option>

                    <option value="Packaging"
                        @selected(old('category') === 'Packaging')>
                        Packaging
                    </option>

                </select>

                @error('category')
                    <p class="mt-1 text-xs text-red-600" role="alert">
                        {{ $message }}
                    </p>
                @enderror

                <small class="block mt-1 font-normal text-gray-500">
                    Select Ingredient for baking materials or Packaging for containers and wrapping.
                </small>

            </label>


            {{-- UNIT --}}
            <label class="text-xs font-bold text-[#6F5A59]">

                Unit <span class="text-red-500">*</span>

                <input
                    class="field mt-2 @error('unit') !border-red-500 @enderror"
                    name="unit"
                    value="{{ old('unit') }}"
                    required
                    maxlength="30"
                    placeholder="kg, litres, pieces">

                @error('unit')
                    <p class="mt-1 text-xs text-red-600" role="alert">
                        {{ $message }}
                    </p>
                @enderror

                <small class="block mt-1 font-normal text-gray-500">
                    Enter the measurement unit for this material.
                </small>

            </label>


            {{-- QUANTITY IN STOCK --}}
            <label class="text-xs font-bold text-[#6F5A59]">

                Quantity in stock <span class="text-red-500">*</span>

                <input
                    class="field mt-2 @error('quantity_in_stock') !border-red-500 @enderror"
                    name="quantity_in_stock"
                    type="number"
                    min="0"
                    max="99999999.99"
                    step="0.01"
                    value="{{ old('quantity_in_stock') }}"
                    required
                    placeholder="0.00">

                @error('quantity_in_stock')
                    <p class="mt-1 text-xs text-red-600" role="alert">
                        {{ $message }}
                    </p>
                @enderror

                <small class="block mt-1 font-normal text-gray-500">
                    Enter the current available stock.
                </small>

            </label>


            {{-- REORDER LEVEL --}}
            <label class="text-xs font-bold text-[#6F5A59]">

                Reorder level <span class="text-red-500">*</span>

                <input
                    class="field mt-2 @error('reorder_level') !border-red-500 @enderror"
                    name="reorder_level"
                    type="number"
                    min="0"
                    max="99999999.99"
                    step="0.01"
                    value="{{ old('reorder_level') }}"
                    required
                    placeholder="0.00">

                @error('reorder_level')
                    <p class="mt-1 text-xs text-red-600" role="alert">
                        {{ $message }}
                    </p>
                @enderror

                <small class="block mt-1 font-normal text-gray-500">
                    Enter the minimum quantity at which a reorder alert should appear.
                </small>

            </label>


            {{-- SUPPLIER --}}
            <label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">

                Supplier <span class="text-red-500">*</span>

                <select
                    class="field mt-2 @error('supplier_id') !border-red-500 @enderror"
                    name="supplier_id"
                    required>

                    <option value="">Choose supplier</option>

                    @foreach ($suppliers as $supplier)

                        <option value="{{ $supplier['supplier_id'] }}"
                            @selected(old('supplier_id') == $supplier['supplier_id'])>

                            {{ $supplier['supplier_name'] }}

                        </option>

                    @endforeach

                </select>

                @error('supplier_id')
                    <p class="mt-1 text-xs text-red-600" role="alert">
                        {{ $message }}
                    </p>
                @enderror

                <small class="block mt-1 font-normal text-gray-500">
                    Select the registered supplier that provides this material.
                </small>

            </label>

        </div>


        {{-- SUBMIT BUTTON --}}
        <div class="mt-7 flex justify-end">

            <button
                class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white"
                type="submit">

                <i class="fa-solid fa-plus mr-2"></i>
                Add raw material

            </button>

        </div>

    </form>

</div>

@endsection
