
{{-- 🧱 MODULE 3 | 👁️ View: materials/adjustments --}}
@extends('module3.layout')

@section('moduleContent')

@php
    $adjustmentPageError = old('form_context') === 'adjustment_page';
@endphp

<div class="p-5 sm:p-8">

    {{-- PAGE HEADER --}}
    <div class="mb-6">

        <div class="mb-2 text-xs font-bold uppercase tracking-[.18em] text-[#EB895B]">
            Stock control desk
        </div>

        <h2 class="text-xl font-bold">
            Adjustments &amp; reorder alerts
        </h2>

        <p class="mt-1 text-xs text-[#8A7777]">
            Record received or used stock and act on low inventory.
        </p>

    </div>

    <div class="grid gap-6 lg:grid-cols-[1.1fr_.9fr]">

        {{-- STOCK ADJUSTMENT SECTION --}}
        <div>

            <h3 class="mb-3 text-lg font-bold">
                Adjust stock
            </h3>

            <form
                action="{{ route('module3.materials.adjust', '__ID__') }}"
                method="post"
                class="soft-card rounded-xl p-5"
                id="stockAdjustmentForm">

                @csrf

                <input name="action"
                       type="hidden"
                       value="adjust_stock">

                <input name="form_context"
                       type="hidden"
                       value="adjustment_page">


                {{-- MATERIAL SELECTION --}}
                <label class="block text-xs font-bold text-[#6F5A59]">

                    Material <span class="text-red-500">*</span>

                    <select
                        class="field mt-2 {{ $adjustmentPageError && $errors->has('material_id') ? '!border-red-500' : '' }}"
                        name="material_id"
                        required>

                        <option value="">Choose material</option>

                        @foreach ($allMaterials as $material)

                            <option
                                value="{{ $material['material_id'] }}"
                                @selected($adjustmentPageError && old('material_id') == $material['material_id'])>

                                {{ $material['material_name'] }}
                                ({{ number_format((float) $material['quantity_in_stock'], 2) }}
                                {{ $material['unit'] }})

                            </option>

                        @endforeach

                    </select>

                    @if ($adjustmentPageError)
                        @error('material_id')
                            <p class="mt-1 text-xs text-red-600" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    @endif

                    <small class="block mt-1 font-normal text-gray-500">
                        Select the material you want to adjust.
                        Its current stock quantity is displayed beside its name.
                    </small>

                </label>


                <div class="mt-4 grid gap-4 sm:grid-cols-2">

                    {{-- ADJUSTMENT QUANTITY --}}
                    <label class="text-xs font-bold text-[#6F5A59]">

                        Adjustment quantity
                        <span class="text-red-500">*</span>

                        <input
                            class="field mt-2 {{ $adjustmentPageError && $errors->has('adjustment') ? '!border-red-500' : '' }}"
                            name="adjustment"
                            type="number"
                            min="0.01"
                            max="99999999.99"
                            step="0.01"
                            value="{{ $adjustmentPageError ? old('adjustment') : '' }}"
                            required
                            placeholder="0.00">

                        @if ($adjustmentPageError)
                            @error('adjustment')
                                <p class="mt-1 text-xs text-red-600" role="alert">
                                    {{ $message }}
                                </p>
                            @enderror
                        @endif

                        <small class="block mt-1 font-normal text-gray-500">
                            Enter a positive quantity with up to two decimal places.
                            Zero and negative values are not allowed.
                        </small>

                    </label>


                    {{-- ADJUSTMENT TYPE --}}
                    <label class="text-xs font-bold text-[#6F5A59]">

                        Adjustment type
                        <span class="text-red-500">*</span>

                        <select
                            class="field mt-2 {{ $adjustmentPageError && $errors->has('direction') ? '!border-red-500' : '' }}"
                            name="direction"
                            required>

                            <option value="received"
                                @selected(!$adjustmentPageError || old('direction', 'received') === 'received')>
                                + Received
                            </option>

                            <option value="used"
                                @selected($adjustmentPageError && old('direction') === 'used')>
                                - Used
                            </option>

                        </select>

                        @if ($adjustmentPageError)
                            @error('direction')
                                <p class="mt-1 text-xs text-red-600" role="alert">
                                    {{ $message }}
                                </p>
                            @enderror
                        @endif

                        <small class="block mt-1 font-normal text-gray-500">
                            Select Received to increase stock or Used to decrease stock.
                        </small>

                    </label>

                </div>


                {{-- CONTEXT-SENSITIVE GUIDANCE --}}
                <div class="mt-4 rounded-lg border border-[#F0E4E2] bg-[#FFF4F1] p-3">

                    <div class="mb-1 flex items-center gap-2 text-xs font-bold text-[#A14646]">

                        <i class="fa-solid fa-circle-info"></i>
                        Stock adjustment guide

                    </div>

                    <p class="text-xs leading-relaxed text-[#8A7777]">
                        Received stock increases the available quantity.
                        Used stock decreases the available quantity.
                        The system will prevent deductions that exceed
                        the current available stock.
                    </p>

                </div>


                {{-- UPDATE STOCK BUTTON --}}
                <button
                    class="action-button mt-5 w-full rounded-lg px-4 py-2.5 text-sm font-bold text-white"
                    type="submit">

                    <i class="fa-solid fa-arrows-rotate mr-2"></i>
                    Update stock

                </button>

            </form>

        </div>


        {{-- REORDER ALERT SECTION --}}
        <div>

            <div class="mb-3 flex items-center justify-between">

                <h3 class="text-lg font-bold">
                    Reorder alerts
                </h3>

                <span class="rounded-full bg-[#FFF0D9] px-2.5 py-1 text-[10px] font-bold text-[#9A5B0B]">

                    {{ $stats['low_stock_count'] + $stats['out_of_stock_count'] }}
                    alerts

                </span>

            </div>


            {{-- NO REORDER ALERTS --}}
            @if (!$alerts)

                <div class="soft-card rounded-xl p-8 text-center">

                    <i class="fa-solid fa-circle-check mb-3 text-3xl text-[#5B9072]"></i>

                    <h3 class="font-bold text-[#37754D]">
                        Stock levels look good
                    </h3>

                    <p class="mt-1 text-sm text-[#8A7777]">
                        No materials need reordering right now.
                    </p>

                </div>

            @else

                {{-- DISPLAY REORDER ALERTS --}}
                <div class="space-y-3">

                    @foreach ($alerts as $material)

                        <div class="soft-card rounded-xl p-4">

                            <div class="flex items-start justify-between gap-3">

                                <div>

                                    <div class="font-bold text-[#3B2A2A]">
                                        {{ $material['material_name'] }}
                                    </div>

                                    <div class="mt-1 text-xs text-[#8A7777]">

                                        {{ $material['supplier_name'] }}

                                        · Reorder at

                                        {{ number_format((float) $material['reorder_level'], 2) }}
                                        {{ $material['unit'] }}

                                    </div>

                                </div>


                                {{-- STOCK STATUS --}}
                                <span class="status-pill {{ (float) $material['quantity_in_stock'] <= 0 ? 'status-out' : 'status-low' }}">

                                    {{ (float) $material['quantity_in_stock'] <= 0 ? 'Out of Stock' : 'Low Stock' }}

                                </span>

                            </div>


                            <div class="mt-3 flex items-center justify-between text-xs">

                                <span class="font-bold text-[#A14646]">

                                    Current:

                                    {{ number_format((float) $material['quantity_in_stock'], 2) }}
                                    {{ $material['unit'] }}

                                </span>


                                {{-- CREATE PURCHASE ORDER --}}
                                <a
                                    class="font-bold text-[#DA6556] hover:text-[#A14646]"
                                    href="{{ route('module1.purchase-orders.create') }}">

                                    Reorder / Create PO

                                    <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i>

                                </a>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        </div>

    </div>

</div>

{{-- CUSTOM FIELD-LEVEL VALIDATION --}}
<script>
    (function () {

        const form = document.getElementById('stockAdjustmentForm');

        // Use custom validation for this form only.
        form.noValidate = true;

        function clearError(field) {

            field.classList.remove('!border-red-500');

            const label = field.closest('label');

            label.querySelectorAll(
                '[role="alert"]'
            ).forEach(error => error.remove());

        }

        function showError(field, message) {

            clearError(field);

            field.classList.add('!border-red-500');

            const error = document.createElement('p');

            error.className = 'mt-1 text-xs text-red-600';

            error.setAttribute('role', 'alert');

            error.textContent = message;

            field.insertAdjacentElement('afterend', error);

        }

        form.addEventListener('submit', function (event) {

            const material = form.elements.namedItem('material_id');
            const adjustment = form.elements.namedItem('adjustment');
            const direction = form.elements.namedItem('direction');

            let valid = true;
            let firstInvalidField = null;

            function reject(field, message) {
                showError(field, message);
                valid = false;
                firstInvalidField ??= field;
            }

            [material, adjustment, direction].forEach(clearError);

            if (!material.value) {

                reject(material, 'Please select a raw material.');

            }

            const quantity = Number(adjustment.value);

            if (adjustment.validity.badInput) {

                reject(adjustment, 'Adjustment quantity must be a number.');

            } else if (adjustment.value.trim() === '') {

                reject(adjustment, 'Please enter the adjustment quantity.');

            } else if (!Number.isFinite(quantity) || quantity <= 0) {

                reject(adjustment, 'Adjustment quantity must be greater than zero.');

            } else if (quantity > 99999999.99) {

                reject(adjustment, 'Adjustment quantity is too large.');

            } else if (adjustment.validity.stepMismatch) {

                reject(adjustment, 'Please enter up to two decimal places.');

            }

            if (!['received', 'used'].includes(direction.value)) {

                reject(direction, 'Please select Received or Used.');

            }

            if (!valid) {

                event.preventDefault();

                event.stopImmediatePropagation();

                firstInvalidField.focus();

            }

        });

        form.querySelectorAll('input, select').forEach(field => {

            field.addEventListener('input', function () {
                clearError(field);
            });

            field.addEventListener('change', function () {
                clearError(field);
            });

        });

    })();
</script>

@endsection
