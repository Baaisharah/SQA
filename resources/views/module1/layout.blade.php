{{-- 📦 MODULE 1 | 👁️ View: preserved page shell and modals --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier &amp; Order Management | Suka Dessert</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --dark:#A14646; --primary:#DA6556; --secondary:#EB895B; --soft:#FDB773; --canvas:#F8F9FA; --ink:#3B2A2A; --muted:#8A7777; --line:#F0E4E2; }
        * { box-sizing:border-box; } body { background:var(--canvas); color:var(--ink); font-family:'DM Sans',sans-serif; } h1,h2,h3,.brand-name { font-family:'Playfair Display',serif; }
        .prototype-bar { background:var(--dark); } .topbar,.sidebar { background:#fff; border-color:var(--line); } .sidebar { border-right:1px solid var(--line); }
        .nav-item { color:#8A7777; transition:all .2s ease; } .nav-item:hover { color:var(--dark); background:#FFF4F1; } .nav-item.active { color:var(--dark); background:#FFF0EC; font-weight:700; } .nav-item.active::before { background:var(--primary); border-radius:0 4px 4px 0; content:''; height:32px; left:0; position:absolute; width:4px; }
        .soft-card { background:#fff; border:1px solid rgba(240,228,226,.8); box-shadow:0 8px 28px rgba(161,70,70,.06); } .stat-card { overflow:hidden; position:relative; } .stat-card::after { border:1px solid currentColor; border-radius:50%; content:''; height:90px; opacity:.09; position:absolute; right:-30px; top:-30px; width:90px; } .stat-icon { align-items:center; border-radius:12px; display:flex; height:42px; justify-content:center; width:42px; }
        .stat-coral { color:var(--primary); } .stat-coral .stat-icon { background:#FFF0EC; } .stat-green { color:#5B9072; } .stat-green .stat-icon { background:#EDF8F0; } .stat-orange { color:var(--secondary); } .stat-orange .stat-icon { background:#FFF6E9; } .stat-red { color:var(--dark); } .stat-red .stat-icon { background:#FCECEC; }
        .action-button { background:var(--primary); box-shadow:0 6px 14px rgba(218,101,86,.2); transition:all .2s ease; } .action-button:hover { background:var(--dark); transform:translateY(-1px); } .table-head { background:#FFF9F7; color:var(--muted); } .table-row { border-top:1px solid #F6EEEC; } .table-row:hover { background:#FFFCFB; }
        .status-pill { border-radius:999px; display:inline-flex; font-size:.75rem; font-weight:700; padding:.35rem .65rem; } .status-pending { background:#FFF0D9; color:#9A5B0B; } .status-received { background:#E7F5EA; color:#37754D; } .status-cancelled { background:#F9E1E1; color:var(--dark); } .status-voided { background:#EDE8F7; color:#68558C; }
        .icon-button { align-items:center; border-radius:8px; color:#AD9290; display:inline-flex; height:32px; justify-content:center; transition:all .2s ease; width:32px; } .icon-button:hover { background:#FFF0EC; color:var(--dark); } .field { background:#FFFDFD; border:1px solid #EEDBD7; border-radius:8px; color:var(--ink); outline:none; padding:.7rem .8rem; width:100%; } .field:focus { border-color:var(--secondary); box-shadow:0 0 0 3px rgba(235,137,91,.13); }
        .tab-link { color:var(--muted); border-bottom:2px solid transparent; } .tab-link.active { border-color:var(--primary); color:var(--dark); font-weight:700; } .modal-backdrop { background:rgba(59,42,42,.48); } .modal-panel { animation:rise .18s ease-out; } @keyframes rise { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } } @media (max-width:1023px) { .sidebar { display:none; } }
    </style>
</head>
<body>
@php
    // 🔐 Module 1 authorization (UI side). Only the `admin` role manages suppliers and purchase orders; Staff (and any unknown role) get a
    // read-only Module 1. Hiding controls is cosmetic: routes/module1.php enforces the same rule with the team's `role:admin` middleware.
    $canManageModule1 = auth()->user()?->isAdmin() === true;
@endphp
    <header class="topbar fixed left-0 right-0 top-0 z-30 flex h-[72px] items-center justify-between border-b px-5 lg:left-64 lg:px-8"><div class="flex min-w-0 items-center gap-3"><button class="mr-1 text-[#A14646] lg:hidden" type="button" aria-label="Open navigation" onclick="toggleSidebar()"><i class="fa-solid fa-bars text-lg"></i></button><div class="brand-name truncate text-lg font-bold text-[#A14646] sm:text-xl">Suka Dessert <span class="font-normal text-[#8A7777]">- Inventory System</span></div></div><div class="flex items-center gap-3"><div class="hidden items-center md:flex"><div class="flex items-center gap-2"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#FDB773] text-sm font-bold text-[#A14646]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</span><span class="hidden text-left xl:block"><span class="block text-xs font-bold">{{ auth()->user()->name }}</span><span class="block text-[10px] text-[#8A7777]">{{ ucfirst(auth()->user()->role) }}</span></span></div></div><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold text-[#A14646] hover:bg-[#FFF0EC] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#EB895B]"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span class="hidden sm:inline">Sign out</span></button></form></div></header>
    <aside id="sidebar" class="sidebar fixed bottom-0 left-0 top-[72px] z-40 w-64 px-4 py-7"><div class="mb-7 flex items-center gap-3 px-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white">
    <img
        src="{{ asset('sukadessertlogo.jpg') }}"
        alt="Suka Dessert Logo"
        class="h-full w-full object-contain"
    >
</span>
<div class="font-bold text-[#3B2A2A]">Suka Dessert</div></div><div class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-[#BBA5A3]">Workspace</div><nav class="space-y-1"><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('dashboard') }}"><i class="fa-solid fa-chart-line w-5 text-center"></i> Dashboard</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module2.batches.index') }}"><i class="fa-solid fa-boxes-stacked w-5 text-center"></i> Inventory &amp; Expiry</a><a class="nav-item active relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module1.suppliers.index') }}"><i class="fa-solid fa-truck-field w-5 text-center"></i> Supplier &amp; Order</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module3.materials.index') }}"><i class="fa-solid fa-flask w-5 text-center"></i> Ingredient &amp; Raw Material</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="#"><i class="fa-solid fa-chart-pie w-5 text-center"></i> Reports</a></nav></aside>
    <main class="min-h-screen px-4 pb-12 pt-[104px] lg:ml-64 lg:px-8">{{-- Order Tracking uses a wider container (its table benefits from the space); other tabs keep 1500px. --}}<div class="mx-auto {{ $activeTab === 'orders' ? 'max-w-[1840px]' : 'max-w-[1500px]' }}"><div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><div class="mb-2 text-xs font-bold uppercase tracking-[.2em] text-[#EB895B]">Procurement overview</div><h1 class="text-3xl font-bold text-[#3B2A2A] sm:text-4xl">Supplier &amp; Order Management</h1><p class="mt-2 text-sm text-[#8A7777]">Build reliable supply relationships and keep every order moving.</p></div><div class="text-left text-xs text-[#8A7777] sm:text-right"><div>Today</div><div class="font-bold text-[#A14646]">{{ $today->format('l, d M Y') }}</div></div></div>
        <div class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach ($statCards as $card)<div class="soft-card stat-card {{ $card['class'] }} rounded-xl p-5"><div class="mb-4 flex items-start justify-between"><div class="stat-icon"><i class="fa-solid {{ $card['icon'] }}"></i></div><i class="fa-solid fa-arrow-up-right text-xs opacity-60"></i></div><div class="text-2xl font-bold text-[#3B2A2A]">{{ $card['value'] }}</div><div class="mt-1 text-xs font-semibold text-[#8A7777]">{{ $card['label'] }}</div></div>@endforeach</div>
        @php
    // Field-level messages are shown inside their dialog; everything else (stale orders, blocked deletes, bad filters) is shown here.
    $supplierFieldKeys = old('supplier_form') ? ['supplier_name', 'contact_person', 'phone', 'email', 'address'] : [];
    $reasonShownInDialog = old('order_action') && collect($orders ?? [])->contains(fn ($o) => (string) $o['order_id'] === (string) old('order_id'));
    $bannerErrors = collect($errors->messages())->except($supplierFieldKeys)->when($reasonShownInDialog, fn ($c) => $c->except(['remarks']))->flatten()->merge($filterErrors ?? [])->unique();
@endphp
@if ($bannerErrors->isNotEmpty())<div class="mb-5 rounded-xl border border-[#F0C5C5] bg-[#FCECEC] px-5 py-4 text-sm text-[#A14646]" role="alert">@foreach ($bannerErrors as $message)<p>{{ $message }}</p>@endforeach</div>@endif
@if ($flash)<div class="mb-5 flex items-center gap-3 rounded-lg border px-4 py-3 text-sm {{ $flash['type'] === 'success' ? 'border-[#CBE7D1] bg-[#F0FAF2] text-[#37754D]' : 'border-[#F0CCCC] bg-[#FFF0F0] text-[#A14646]' }}" role="alert"><i class="fa-solid {{ $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' }}"></i><span>{{ $flash['message'] }}</span></div>@endif
        <section class="soft-card rounded-xl"><div class="overflow-x-auto border-b border-[#F0E4E2]"><nav class="flex min-w-max px-5 sm:px-6" aria-label="Supplier and order tabs">@foreach ($tabLabels as $tab => $label)@if ($tab !== 'create-order' || $canManageModule1)<a class="tab-link px-4 py-4 text-xs sm:text-sm {{ $activeTab === $tab ? 'active' : '' }}" href="{{ route(match ($tab) { 'suppliers' => 'module1.suppliers.index', 'create-order' => 'module1.purchase-orders.create', default => 'module1.purchase-orders.index' }) }}">{{ $label }}</a>@endif @endforeach</nav></div>
        @yield('moduleContent')</section></div>@if ($activeTab !== 'orders')<div data-module1-search-target="pagination">@include('shared.pagination', ['paginator' => $pagination])</div>@endif</main>{{-- Order Tracking renders its own pagination directly beneath the table (purchase-orders/pagination). --}}

@if ($canManageModule1)
    @include('module1.suppliers.form')
<div id="confirmModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-title"><div class="modal-panel my-auto w-full max-w-md rounded-xl bg-white p-6 shadow-2xl"><div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-[#F9E1E1] text-[#A14646]"><i class="fa-solid fa-triangle-exclamation"></i></div><h2 id="confirm-title" class="text-xl font-bold">Confirm action</h2><p id="confirm-text" class="mt-2 text-sm leading-relaxed text-[#8A7777]"></p><form action="#" id="confirm-form" method="post" class="mt-6 flex justify-end gap-3">@csrf<input name="_method" type="hidden" value="DELETE"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777]" type="button" onclick="closeModal('confirmModal')">Cancel</button><button class="rounded-lg bg-[#A14646] px-4 py-2.5 text-sm font-bold text-white" type="submit">Confirm</button></form></div></div>
@endif
    <script>
        function openModal(id) { const modal = document.getElementById(id); modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.classList.add('overflow-hidden'); }
        function closeModal(id) { const modal = document.getElementById(id); modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.classList.remove('overflow-hidden'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('!block'); }
@if ($canManageModule1)
        const supplierUrls = {store: {{ Illuminate\Support\Js::from(route('module1.suppliers.store')) }}, update: {{ Illuminate\Support\Js::from(route('module1.suppliers.update', '__ID__')) }}, destroy: {{ Illuminate\Support\Js::from(route('module1.suppliers.destroy', '__ID__')) }}};
        const supplierFields = {supplier_name: 'supplier-name', contact_person: 'supplier-contact', phone: 'supplier-phone', email: 'supplier-email', address: 'supplier-address'};
        // One routine opens the supplier dialog for Add or Edit: it sets the title, button, address, method and values, and clears old messages unless it is re-opening after a server error.
        function openSupplierForm(mode, supplier = {}, keepErrors = false) {
            const form = document.querySelector('#supplierModal form'), edit = mode === 'edit'; form.reset();
            form.action = edit ? supplierUrls.update.replace('__ID__', encodeURIComponent(supplier.supplier_id)) : supplierUrls.store;
            document.getElementById('supplier-mode').value = mode; document.getElementById('supplier-id').value = edit ? supplier.supplier_id : ''; document.getElementById('supplier-method').disabled = !edit;
            document.getElementById('supplier-title').textContent = edit ? 'Edit supplier' : 'Add supplier'; document.getElementById('supplier-submit').textContent = edit ? 'Update supplier' : 'Save supplier';
            for (const [key, id] of Object.entries(supplierFields)) { document.getElementById(id).value = supplier[key] ?? ''; }
            if (!keepErrors) form.querySelectorAll('[data-supplier-error]').forEach(el => el.textContent = '');
            openModal('supplierModal');
        }
        function editSupplier(supplier) { openSupplierForm('edit', supplier); }
        function addSupplier() { openSupplierForm('create'); }
        function deleteSupplier(id, name) { document.getElementById('confirm-title').textContent = 'Delete supplier?'; document.getElementById('confirm-text').textContent = `${name} will be deleted only if no materials or purchase orders reference it.`; document.getElementById('confirm-form').action = supplierUrls.destroy.replace('__ID__', encodeURIComponent(id)); openModal('confirmModal'); }
@endif
        const statusPill = status => `<span class="status-pill status-${String(status).toLowerCase()}">${status}</span>`;
        function viewOrder(order) {
            document.getElementById('detail-po').textContent = 'PO-' + String(order.order_id).padStart(4, '0'); document.getElementById('detail-status').innerHTML = statusPill(order.order_status);
            document.getElementById('detail-supplier').textContent = order.supplier_name; document.getElementById('detail-material').textContent = order.material_name;
            document.getElementById('detail-quantity').textContent = (order.quantity_display ?? order.quantity_ordered) + ' ' + order.unit + (order.unit_source === 'current' ? ' *' : '');
            document.getElementById('detail-unit-note').classList.toggle('hidden', order.unit_source !== 'current'); document.getElementById('detail-date').textContent = order.order_date_display ?? order.order_date;
            openModal('orderDetailsModal'); loadOrderHistory(order.order_id);
        }
        document.addEventListener('keydown', event => { if (event.key === 'Escape') document.querySelectorAll('[role="dialog"]').forEach(modal => { if (!modal.classList.contains('hidden')) closeModal(modal.id); }); });
        document.querySelectorAll('[role="dialog"]').forEach(modal => modal.addEventListener('click', event => { if (event.target === modal) closeModal(modal.id); }));
    </script>

     @include('module1.purchase-orders.details-modal')
@yield('modals')

@if ($canManageModule1)
<script>
// After a failed supplier save the page reloads: re-open the same Add/Edit dialog with the submitted values and the field messages.
const previousSupplierForm = @json(old('supplier_form'));
if (previousSupplierForm === 'create' || (previousSupplierForm === 'edit' && /^[1-9][0-9]{0,9}$/.test(@json((string) old('supplier_id'))))) {
    openSupplierForm(previousSupplierForm, {supplier_id: @json(old('supplier_id')), supplier_name: @json(old('supplier_name')), contact_person: @json(old('contact_person')), phone: @json(old('phone')), email: @json(old('email')), address: @json(old('address'))}, true);
}
</script>
@endif
<script>
let historyRequest = 0;
async function loadOrderHistory(id) {
    const request = ++historyRequest; const target = document.getElementById('detail-history'); target.textContent = 'Loading history…';
    try {
        const response = await fetch({{ Illuminate\Support\Js::from(route('module1.purchase-orders.show','__ID__')) }}.replace('__ID__', id), {headers:{Accept:'application/json'}});
        if(!response.ok) throw new Error('History unavailable'); const order = await response.json(); if(request !== historyRequest) return;
        target.innerHTML = order.timeline_html;   // rendered and escaped by the server (module1/purchase-orders/timeline.blade.php)
    } catch(error) { if(request === historyRequest) target.textContent = 'History could not be loaded. Please try again.'; }
}
// The original details/update dialogs were after the closing HTML tag; all are now inside body.
document.querySelectorAll('#orderDetailsModal').forEach(modal => modal.addEventListener('click', event => {if(event.target === modal) closeModal(modal.id);}));
</script>
@yield('pageScripts')
@if (in_array($activeTab, ['suppliers', 'orders'], true))
<script src="{{ asset('js/module1-live-search.js') }}" defer></script>
@endif
</body>
</html>
