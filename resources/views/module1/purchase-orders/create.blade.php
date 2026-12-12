{{-- 📦 MODULE 1 | 👁️ View: purchase-orders/create (supplier → material filtering, review dialog, duplicate-submission guard) --}}
@extends('module1.layout')
@section('moduleContent')
<div class="max-w-3xl p-5 sm:p-8">
    <div class="mb-6"><h2 class="text-xl font-bold">Create purchase order</h2><p class="mt-1 text-xs text-[#8A7777]">Request ingredients or packaging from a trusted supplier.</p></div>
    <form id="create-order-form" action="{{ route('module1.purchase-orders.store') }}" method="post" novalidate>
        @csrf
        <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Supplier
                <select id="co-supplier" class="field mt-2" name="supplier_id" required>
                    <option value="">Choose supplier</option>
                    @foreach ($suppliers as $supplier)<option value="{{ $supplier['supplier_id'] }}" @selected((string) old('supplier_id') === (string) $supplier['supplier_id'])>{{ $supplier['supplier_name'] }}</option>@endforeach
                </select>
                <span class="mt-1 block min-h-[1rem] text-[11px] font-semibold text-[#A14646]" data-error-for="supplier_id">{{ $errors->first('supplier_id') }}</span>
            </label>
            <label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Material
                <select id="co-material" class="field mt-2 disabled:cursor-not-allowed disabled:opacity-60" name="material_id" required disabled>
                    <option value="">Choose a supplier first</option>
                </select>
                <span id="co-material-empty" class="mt-1 hidden text-[11px] font-semibold text-[#A14646]">No materials are associated with this supplier.</span>
                <span class="mt-1 block min-h-[1rem] text-[11px] font-semibold text-[#A14646]" data-error-for="material_id">{{ $errors->first('material_id') }}</span>
            </label>
            <label class="text-xs font-bold text-[#6F5A59]">Quantity ordered <span id="co-unit" class="font-normal text-[#8A7777]"></span>
                <input id="co-quantity" class="field mt-2" name="quantity_ordered" type="number" min="0.01" step="0.01" max="99999999.99" inputmode="decimal" required placeholder="0" value="{{ old('quantity_ordered') }}">
                <span id="co-quantity-hint" class="mt-1 block text-[11px] font-normal text-[#8A7777]"></span>
                <span class="block min-h-[1rem] text-[11px] font-semibold text-[#A14646]" id="co-quantity-error" data-error-for="quantity_ordered">{{ $errors->first('quantity_ordered') }}</span>
            </label>
            <div class="text-xs font-bold text-[#6F5A59]">Order date<div class="field mt-2 bg-[#FFF9F7] text-[#6F5A59]" id="co-date" aria-readonly="true">{{ $today->format('d M Y') }}</div><span class="mt-1 block text-[11px] font-normal text-[#8A7777]">Set automatically to today.</span></div>
            <div class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Order status<p class="mt-2 text-sm font-semibold text-[#A14646]">Pending <span class="font-normal text-[#8A7777]">— every new purchase order starts as Pending.</span></p></div>
        </div>
        @if ($errors->has('submission_token'))<p class="mt-4 text-xs font-semibold text-[#A14646]">{{ $errors->first('submission_token') }} Reload the page to start a new order.</p>@endif
        <div class="mt-7 flex justify-end"><button id="co-review" class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white" type="button"><i class="fa-solid fa-paper-plane mr-2"></i>Create purchase order</button></div>
    </form>
</div>
@endsection

@section('modals')
<div id="createConfirmModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="cc-title">
    <div class="modal-panel my-auto w-full max-w-lg rounded-xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><h2 id="cc-title" class="text-xl font-bold">Review purchase order</h2><button id="cc-close" class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close"><i class="fa-solid fa-xmark text-xl"></i></button></div>
        <div class="p-6">
            <p class="text-sm text-[#6F5A59]">Please check the details. Nothing is created until you confirm.</p>
            <dl class="mt-4 grid gap-4 rounded-lg bg-[#FFF9F7] p-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-bold text-[#8A7777]">Supplier</dt><dd id="cc-supplier" class="mt-1 font-semibold"></dd></div>
                <div><dt class="text-xs font-bold text-[#8A7777]">Material</dt><dd id="cc-material" class="mt-1 font-semibold"></dd></div>
                <div><dt class="text-xs font-bold text-[#8A7777]">Quantity</dt><dd id="cc-quantity" class="mt-1 font-semibold"></dd></div>
                <div><dt class="text-xs font-bold text-[#8A7777]">Order date</dt><dd id="cc-date" class="mt-1 font-semibold"></dd></div>
                <div><dt class="text-xs font-bold text-[#8A7777]">Initial status</dt><dd class="mt-1 font-semibold text-[#A14646]">Pending</dd></div>
            </dl>
            <div class="mt-6 flex justify-end gap-3">
                <button id="cc-back" class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777]" type="button">Back</button>
                <button id="cc-confirm" class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-60" type="button">Confirm &amp; Create</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('pageScripts')
<script>
const materialsBySupplier = @json($materialsBySupplier);
const previousMaterial = @json((string) old('material_id'));
const coEl = id => document.getElementById(id);
const form = coEl('create-order-form'), supplierSel = coEl('co-supplier'), materialSel = coEl('co-material'), qtyInput = coEl('co-quantity');
let coSubmitting = false;
const countableNote = 'Whole numbers only for this unit.';
function selectedMaterial() { return (materialsBySupplier[supplierSel.value] || []).find(m => String(m.id) === materialSel.value) || null; }
function setError(field, message) { const el = form.querySelector('[data-error-for="' + field + '"]'); if (el) el.textContent = message || ''; }
function applyUnit() {
    const m = selectedMaterial();
    coEl('co-unit').textContent = m ? '(' + m.unit + ')' : '';
    qtyInput.step = m && m.countable ? '1' : '0.01'; qtyInput.min = m && m.countable ? '1' : '0.01';
    coEl('co-quantity-hint').textContent = m && m.countable ? countableNote : '';
}
function fillMaterials(selected) {
    const list = materialsBySupplier[supplierSel.value] || [];
    materialSel.innerHTML = ''; coEl('co-material-empty').classList.add('hidden');
    if (!supplierSel.value) { materialSel.add(new Option('Choose a supplier first', '')); materialSel.disabled = true; }
    else if (!list.length) { materialSel.add(new Option('No materials available', '')); materialSel.disabled = true; coEl('co-material-empty').classList.remove('hidden'); }
    else {
        materialSel.add(new Option('Choose material', ''));
        list.forEach(m => materialSel.add(new Option(m.name + ' (' + m.unit + ')', m.id)));
        materialSel.disabled = false; if (selected) materialSel.value = selected;
    }
    applyUnit();
}
supplierSel.addEventListener('change', () => { fillMaterials(''); setError('supplier_id'); setError('material_id'); });   // changing supplier always resets the material
materialSel.addEventListener('change', () => { applyUnit(); setError('material_id'); });
qtyInput.addEventListener('input', () => setError('quantity_ordered'));
function validateFields() {
    let ok = true; const m = selectedMaterial(), q = qtyInput.value.trim(), n = Number(q);
    setError('supplier_id', supplierSel.value ? '' : 'Please choose a supplier.'); ok = ok && !!supplierSel.value;
    const materialOk = !!m; setError('material_id', materialOk ? '' : (supplierSel.value && !(materialsBySupplier[supplierSel.value] || []).length ? 'No materials are associated with this supplier.' : 'Please choose a material from this supplier.')); ok = ok && materialOk;
    let qm = '';
    if (q === '' || !isFinite(n)) qm = 'Please enter a quantity.';
    else if (n <= 0) qm = 'Quantity must be greater than zero.';
    else if (!/^\d+(\.\d{1,2})?$/.test(q)) qm = 'Quantity can have at most 2 decimal places.';
    else if (n > 99999999.99) qm = 'Quantity is too large.';
    else if (m && m.countable && !/^\d+(\.0+)?$/.test(q)) qm = 'Quantity must be a whole number because this material is counted in ' + m.unit + '.';
    setError('quantity_ordered', qm); ok = ok && qm === '';
    return ok;
}
function openReview() {
    if (coSubmitting || !validateFields()) return;
    const m = selectedMaterial();
    coEl('cc-supplier').textContent = supplierSel.options[supplierSel.selectedIndex].text; coEl('cc-material').textContent = m.name;
    coEl('cc-quantity').textContent = qtyInput.value.trim() + ' ' + m.unit; coEl('cc-date').textContent = coEl('co-date').textContent;
    openModal('createConfirmModal'); coEl('cc-confirm').focus();
}
function closeReview() { if (!coSubmitting) closeModal('createConfirmModal'); }   // Back / close: nothing is submitted and every field keeps its value
coEl('co-review').addEventListener('click', openReview);
form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') { e.preventDefault(); openReview(); } });
coEl('cc-back').addEventListener('click', closeReview); coEl('cc-close').addEventListener('click', closeReview);
coEl('createConfirmModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeReview(); });
coEl('cc-confirm').addEventListener('click', () => {
    if (coSubmitting) return;                                                    // a second click is ignored
    coSubmitting = true;
    coEl('cc-confirm').disabled = true; coEl('cc-back').disabled = true; coEl('cc-close').disabled = true;
    coEl('cc-confirm').innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i>Creating…';
    form.submit();
});
form.addEventListener('submit', e => { if (coSubmitting) return; e.preventDefault(); openReview(); });
window.addEventListener('pageshow', e => {                                      // back/forward cache: allow the page to be used again; the same token keeps a repeat from creating a second order
    if (!e.persisted) return;
    coSubmitting = false; coEl('cc-confirm').disabled = false; coEl('cc-back').disabled = false; coEl('cc-close').disabled = false; coEl('cc-confirm').textContent = 'Confirm & Create'; closeModal('createConfirmModal');
});
fillMaterials(previousMaterial);   // restores supplier → material after a validation error
</script>
@endsection
