{{-- 🧱 MODULE 3 | 👁️ View: preserved page shell and modals --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingredient &amp; Raw Material Management | Suka Dessert</title>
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
        .status-pill { border-radius:999px; display:inline-flex; font-size:.75rem; font-weight:700; padding:.35rem .65rem; } .status-available { background:#E7F5EA; color:#37754D; } .status-low { background:#FFF0D9; color:#9A5B0B; } .status-out { background:#F9E1E1; color:var(--dark); }
        .icon-button { align-items:center; border-radius:8px; color:#AD9290; display:inline-flex; height:32px; justify-content:center; transition:all .2s ease; width:32px; } .icon-button:hover { background:#FFF0EC; color:var(--dark); } .field { background:#FFFDFD; border:1px solid #EEDBD7; border-radius:8px; color:var(--ink); outline:none; padding:.7rem .8rem; width:100%; } .field:focus { border-color:var(--secondary); box-shadow:0 0 0 3px rgba(235,137,91,.13); }
        .category-badge { background:#FFF1EC; border-radius:999px; color:var(--dark); display:inline-flex; font-size:.7rem; font-weight:700; padding:.3rem .55rem; } .category-badge.packaging { background:#FFF4E1; color:#9A5B0B; } .ratio-track { background:#F5EAE7; border-radius:999px; height:7px; overflow:hidden; width:100%; } .ratio-fill { background:#10B981; border-radius:999px; height:100%; } .ratio-fill.low { background:var(--secondary); } .ratio-fill.out { background:#EF4444; } .alert-banner { background:#FFF4F1; border:1px solid #F5D4CC; } .alert-item { background:#fff; border:1px solid #F3DEDA; }
        .tab-link { color:var(--muted); border-bottom:2px solid transparent; } .tab-link.active { border-color:var(--primary); color:var(--dark); font-weight:700; } .modal-backdrop { background:rgba(59,42,42,.48); } .modal-panel { animation:rise .18s ease-out; } @keyframes rise { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } } @media (max-width:1023px) { .sidebar { display:none; } }
    
    </style>
</head>


<body>
    <div class="prototype-bar px-4 py-2 text-center text-xs font-semibold tracking-wide text-white">
        <span class="opacity-80">PROTOTYPE SWITCHER</span><span class="mx-2 opacity-50">/</span>
        <div class="inline-flex items-center gap-2 text-xs">
            <a class="rounded px-2 py-1 text-white hover:text-[#FDB773]" href="{{ route('module1.suppliers.index') }}">Module 1</a>
            <span class="opacity-50">/</span>
            <a class="rounded px-2 py-1 text-white hover:text-[#FDB773]" href="{{ route('module2.batches.index') }}">Module 2</a>
            <span class="opacity-50">/</span>
            <a class="rounded px-2 py-1 font-bold text-[#FDB773]" href="{{ route('module3.materials.index') }}">Module 3</a>
            <span class="opacity-50">/</span>
            <a class="rounded px-2 py-1 text-white hover:text-[#FDB773]" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <header class="topbar fixed left-0 right-0 top-8 z-30 flex h-[72px] items-center justify-between border-b px-5 lg:left-64 lg:px-8"><div class="flex min-w-0 items-center gap-3"><button class="mr-1 text-[#A14646] lg:hidden" type="button" aria-label="Open navigation" onclick="toggleSidebar()"><i class="fa-solid fa-bars text-lg"></i></button><div class="brand-name truncate text-lg font-bold text-[#A14646] sm:text-xl">Suka Dessert <span class="font-normal text-[#8A7777]">- Inventory System</span></div></div><div class="hidden items-center gap-6 md:flex"><div class="border-l border-[#F0E4E2] pl-6 text-right"><div class="text-[10px] font-bold tracking-[.15em] text-[#DA6556]">CURRENT VIEW</div><div class="text-xs font-semibold text-[#3B2A2A]">VIEW 3: INGREDIENT &amp; RAW MATERIAL MANAGEMENT</div></div><button class="relative text-[#A14646]" type="button" aria-label="Notifications"><i class="fa-regular fa-bell text-lg"></i><span class="absolute -right-1 -top-1 h-2 w-2 rounded-full bg-[#EB895B]"></span></button><details class="relative"><summary class="flex cursor-pointer list-none items-center gap-2"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#FDB773] text-sm font-bold text-[#A14646]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</span><span class="hidden text-left xl:block"><span class="block text-xs font-bold">{{ auth()->user()->name }}</span><span class="block text-[10px] text-[#8A7777]">{{ ucfirst(auth()->user()->role) }}</span></span><i class="fa-solid fa-chevron-down text-[10px] text-[#8A7777]"></i></summary><div class="soft-card absolute right-0 mt-3 w-44 rounded-lg p-2 text-sm"><a class="block rounded px-3 py-2 hover:bg-[#FFF0EC]" href="#">Profile settings</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="block w-full rounded px-3 py-2 text-left hover:bg-[#FFF0EC]">Sign out</button></form></div></details></div></header>
    <aside id="sidebar" class="sidebar fixed bottom-0 left-0 top-[104px] z-40 w-64 px-4 py-7"><div class="mb-7 flex items-center gap-3 px-3">
        
    
<span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white">
    <img
        src="{{ asset('sukadessertlogo.jpg') }}"
        alt="Suka Dessert Logo"
        class="h-full w-full object-contain"
    >
</span>

<div><div class="text-[10px] font-bold uppercase tracking-[.18em] text-[#EB895B]">Welcome back</div><div class="font-bold text-[#3B2A2A]">Suka Dessert</div></div></div><div class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-[#BBA5A3]">Workspace</div><nav class="space-y-1"><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('dashboard') }}"><i class="fa-solid fa-chart-line w-5 text-center"></i> Dashboard</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module2.batches.index') }}"><i class="fa-solid fa-boxes-stacked w-5 text-center"></i> Inventory &amp; Expiry</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module1.suppliers.index') }}"><i class="fa-solid fa-truck-field w-5 text-center"></i> Supplier &amp; Order</a><a class="nav-item active relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module3.materials.index') }}"><i class="fa-solid fa-flask w-5 text-center"></i> Ingredient &amp; Raw Material</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="#"><i class="fa-solid fa-chart-pie w-5 text-center"></i> Reports</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="#"><i class="fa-solid fa-gear w-5 text-center"></i> Settings</a></nav><div class="absolute bottom-7 left-7 right-7 rounded-xl bg-[#FFF4F1] p-4"><div class="mb-2 flex items-center gap-2 text-xs font-bold text-[#A14646]"><i class="fa-solid fa-circle-info"></i> Stock reminder</div><p class="text-[11px] leading-relaxed text-[#8A7777]">Review orange and red materials before ordering.</p></div></aside>
   
<main class="min-h-screen px-4 pb-12 pt-[136px] lg:ml-64 lg:px-8"><div class="mx-auto max-w-[1500px]"><div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><div class="mb-2 text-xs font-bold uppercase tracking-[.2em] text-[#EB895B]">Kitchen supply overview</div><h1 class="text-3xl font-bold text-[#3B2A2A] sm:text-4xl">Ingredient &amp; Raw Materials</h1><p class="mt-2 text-sm text-[#8A7777]">Keep the ingredients and packaging behind every dessert in balance.</p></div><div class="text-left text-xs text-[#8A7777] sm:text-right"><div>Today</div><div class="font-bold text-[#A14646]">{{ $today->format('l, d M Y') }}</div></div></div>
        <div class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach ($statCards as $card)
            <div class="soft-card stat-card {{ $card['class'] }} rounded-xl p-5">
                <div class="mb-4 flex items-start justify-between">
                    <div class="stat-icon"><i class="fa-solid {{ $card['icon'] }}"></i></div>
                    <i class="fa-solid fa-arrow-up-right text-xs opacity-60"></i></div><div class="text-3xl font-bold text-[#3B2A2A]">{{ $card['value'] }}</div>
                    <div class="mt-1 text-xs font-semibold text-[#8A7777]">{{ $card['label'] }}</div></div>@endforeach</div>
                
        @if ($errors->any())<div class="mb-5 rounded-xl border border-[#F0C5C5] bg-[#FCECEC] px-5 py-4 text-sm text-[#A14646]" role="alert">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
@if ($flash)<div class="mb-5 flex items-center gap-3 rounded-lg border px-4 py-3 text-sm {{ $flash['type'] === 'success' ? 'border-[#CBE7D1] bg-[#F0FAF2] text-[#37754D]' : 'border-[#F0CCCC] bg-[#FFF0F0] text-[#A14646]' }}" role="alert"><i class="fa-solid {{ $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' }}"></i><span>{{ $flash['message'] }}</span></div>@endif
        @if ($activeTab === 'materials' && $alerts)<section class="alert-banner mb-6 rounded-xl p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start"><div>
                <div class="flex items-center gap-2 text-sm font-bold text-[#A14646]">
                    <i class="fa-solid fa-triangle-exclamation"></i> Low Stock Alert: Items Need Reordering</div>
                    <p class="mt-1 text-xs text-[#8A7777]">Review these materials before your next production run.</p></div>
                    <a class="action-button rounded-lg px-4 py-2.5 text-center text-xs font-bold text-white" href="{{ route('module1.suppliers.index') }}">Create PO <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
                    <div class="mt-5 grid gap-3 md:grid-cols-3">@foreach (array_slice($alerts, 0, 3) as $alert)
                        <div class="alert-item rounded-lg p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    
                                    <div class="font-bold text-[#3B2A2A]">{{ $alert['material_name'] }}</div>
                                    <div class="mt-1 text-[11px] text-[#8A7777]">{{ $alert['supplier_name'] }}</div></div>
                                <span class="status-pill {{ (float) $alert['quantity_in_stock'] <= 0 ? 'status-out' : 'status-low' }}">{{ (float) $alert['quantity_in_stock'] <= 0 ? 'Critical' : 'Reorder' }}
                            </span></div><div class="mt-3 flex items-end justify-between"><div><div class="text-[10px] uppercase tracking-wider text-[#BBA5A3]">Current / Reorder</div>
                            <div class="mt-1 text-sm font-bold text-[#A14646]">{{ number_format((float) $alert['quantity_in_stock'], 2) }} / {{ number_format((float) $alert['reorder_level'], 2) }} {{ $alert['unit'] }}</div>
                        </div><button class="icon-button" type="button" title="Adjust stock" aria-label="Adjust {{ $alert['material_name'] }}" onclick='openAdjustment({!! json_encode($alert, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!})'>
                            <i class="fa-solid fa-arrows-rotate"></i>

                        </button></div></div>@endforeach</div></section>@endif
        
                    <section class="soft-card rounded-xl">
            <div class="overflow-x-auto border-b border-[#F0E4E2]">
                <nav class="flex min-w-max px-5 sm:px-6" aria-label="Raw material tabs">
                    @foreach ($tabLabels as $tab => $label)
                        <a class="tab-link px-4 py-4 text-xs sm:text-sm {{ $activeTab === $tab ? 'active' : '' }}" href="{{ route(match ($tab) { 'materials' => 'module3.materials.index', 'add-material' => 'module3.materials.create', default => 'module3.materials.adjustments' }) }}">{{ $label }}</a>
                        @endforeach</nav></div>
        @yield('moduleContent')</section></div>@include('shared.pagination', ['paginator' => $pagination])@if ($activeTab === 'adjustments')@include('shared.pagination', ['paginator' => $alertPagination])@endif</main>

    <div id="adjustmentModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="adjustment-title"><div class="modal-panel my-auto w-full max-w-md rounded-xl bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><div><h2 id="adjustment-title" class="text-xl font-bold">Quick stock adjustment</h2><p id="adjustment-subtitle" class="mt-1 text-xs text-[#8A7777]"></p></div><button class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeModal('adjustmentModal')"><i class="fa-solid fa-xmark text-xl"></i></button></div><form action="{{ route('module3.materials.update', '__ID__') }}" method="post" class="p-6">@csrf<input name="action" type="hidden" value="adjust_stock"><input id="adjustment-material-id" name="material_id" type="hidden"><div class="mb-5 grid grid-cols-2 gap-2 rounded-lg bg-[#FFF4F1] p-1"><label class="cursor-pointer rounded-md px-3 py-2 text-center text-xs font-bold text-[#A14646] has-[:checked]:bg-white has-[:checked]:shadow-sm"><input class="sr-only" name="direction" type="radio" value="received" checked>Stock Received (+)</label><label class="cursor-pointer rounded-md px-3 py-2 text-center text-xs font-bold text-[#A14646] has-[:checked]:bg-white has-[:checked]:shadow-sm"><input class="sr-only" name="direction" type="radio" value="used">Stock Used (-)</label></div><label class="block text-xs font-bold text-[#6F5A59]">Adjustment quantity<input class="field mt-2" name="adjustment" type="number" min="0.01" step="0.01" required placeholder="0.00"></label><div class="mt-6 flex justify-end gap-3"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777]" type="button" onclick="closeModal('adjustmentModal')">Cancel</button><button class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white" type="submit">Update stock</button></div></form></div></div>
    <div id="materialModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="material-title"><div class="modal-panel my-auto w-full max-w-2xl rounded-xl bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><div><h2 id="material-title" class="text-xl font-bold">Edit raw material</h2><p class="mt-1 text-xs text-[#8A7777]">Update inventory details and reorder settings.</p></div><button class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeModal('materialModal')"><i class="fa-solid fa-xmark text-xl"></i></button></div><form action="{{ route('module3.materials.update', '__ID__') }}" method="post" class="p-6">@csrf<input name="action" type="hidden" value="update_material"><input name="material_id" type="hidden"><div class="grid gap-4 sm:grid-cols-2"><label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Material name<input class="field mt-2" name="material_name" required maxlength="150"></label>
    
<label class="text-xs font-bold text-[#6F5A59]">
    Category

    <select class="field mt-2" name="category" required>

        @foreach ($categories as $category)
            <option value="{{ $category }}">
                {{ $category }}
            </option>
        @endforeach

    </select>
</label>
    
    <label class="text-xs font-bold text-[#6F5A59]">Unit<input class="field mt-2" name="unit" required maxlength="30"></label><label class="text-xs font-bold text-[#6F5A59]">Quantity in stock<input class="field mt-2" name="quantity_in_stock" type="number" min="0" step="0.01" required></label><label class="text-xs font-bold text-[#6F5A59]">Reorder level<input class="field mt-2" name="reorder_level" type="number" min="0" step="0.01" required></label><label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Supplier<select class="field mt-2" name="supplier_id" required>@foreach ($suppliers as $supplier)<option value="{{ $supplier['supplier_id'] }}">{{ $supplier['supplier_name'] }}</option>@endforeach</select></label></div><div class="mt-6 flex justify-end gap-3"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777]" type="button" onclick="closeModal('materialModal')">Cancel</button><button class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white" type="submit">Save changes</button></div></form></div></div>
    
    <div id="detailsModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="details-title"><div class="modal-panel my-auto w-full max-w-md rounded-xl bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><h2 id="details-title" class="text-xl font-bold">Material details</h2><button class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeModal('detailsModal')"><i class="fa-solid fa-xmark text-xl"></i></button></div><div id="detailsContent" class="space-y-3 p-6"></div></div></div>
    <div id="confirmModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-title"><div class="modal-panel my-auto w-full max-w-md rounded-xl bg-white p-6 shadow-2xl"><div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-[#F9E1E1] text-[#A14646]"><i class="fa-solid fa-trash-can"></i></div><h2 id="confirm-title" class="text-xl font-bold">Delete raw material?</h2><p id="confirm-text" class="mt-2 text-sm leading-relaxed text-[#8A7777]"></p><form action="{{ route('module3.materials.update', '__ID__') }}" method="post" class="mt-6 flex justify-end gap-3">@csrf<input name="action" type="hidden" value="delete_material"><input id="confirm-id" name="material_id" type="hidden"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777]" type="button" onclick="closeModal('confirmModal')">Keep material</button><button class="rounded-lg bg-[#A14646] px-4 py-2.5 text-sm font-bold text-white" type="submit">Delete material</button></form></div></div>
    <script>
        function openModal(id) { const modal = document.getElementById(id); modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.classList.add('overflow-hidden'); }
        function closeModal(id) { const modal = document.getElementById(id); modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.classList.remove('overflow-hidden'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('!block'); }
        function openAdjustment(material) { document.getElementById('adjustment-material-id').value = material.material_id; document.getElementById('adjustment-subtitle').textContent = `${material.material_name} - ${material.quantity_in_stock} ${material.unit} currently available`; openModal('adjustmentModal'); }
        function editMaterial(material) { const form = document.querySelector('#materialModal form'); form.querySelector('[name="action"]').value = 'update_material'; form.querySelector('[name="material_id"]').value = material.material_id; form.querySelector('[name="material_name"]').value = material.material_name; form.querySelector('[name="category"]').value = material.category; form.querySelector('[name="unit"]').value = material.unit; form.querySelector('[name="quantity_in_stock"]').value = material.quantity_in_stock; form.querySelector('[name="reorder_level"]').value = material.reorder_level; form.querySelector('[name="supplier_id"]').value = material.supplier_id; openModal('materialModal'); }
        function deleteMaterial(id, name) { document.getElementById('confirm-id').value = id; document.getElementById('confirm-text').textContent = `${name} will be deleted only if no purchase orders reference it.`; openModal('confirmModal'); }
        function showDetails(material) { const status = material.stock_status; const rows = [['Category', material.category], ['Quantity', `${material.quantity_in_stock} ${material.unit}`], ['Reorder level', `${material.reorder_level} ${material.unit}`], ['Supplier', material.supplier_name], ['Stock status', status]]; document.getElementById('detailsContent').innerHTML = `<div class="mb-4 rounded-lg bg-[#FFF4F1] p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-[#EB895B]">Material #${material.material_id}</div><div class="mt-1 text-lg font-bold text-[#3B2A2A]">${escapeHtml(material.material_name)}</div></div>` + rows.map(([label, value]) => `<div class="flex justify-between gap-4 border-b border-[#F6EEEC] pb-2 text-sm"><span class="text-[#8A7777]">${label}</span><span class="text-right font-semibold text-[#3B2A2A]">${escapeHtml(value)}</span></div>`).join(''); openModal('detailsModal'); }
        function escapeHtml(value) { return String(value).replace(/[&<>'"]/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[character])); }
        document.addEventListener('keydown', event => { if (event.key === 'Escape') document.querySelectorAll('[role="dialog"]').forEach(modal => { if (!modal.classList.contains('hidden')) closeModal(modal.id); }); });
        document.querySelectorAll('[role="dialog"]').forEach(modal => modal.addEventListener('click', event => { if (event.target === modal) closeModal(modal.id); }));
    </script>
<script>
// UI routing only: validation and workflows live in this module's Requests and Services.
const formRoutes = {create_material: {url: {{ Illuminate\Support\Js::from(route('module3.materials.store')) }}, method: 'POST', id: 'material_id'},
update_material: {url: {{ Illuminate\Support\Js::from(route('module3.materials.update', '__ID__')) }}, method: 'PATCH', id: 'material_id'},
delete_material: {url: {{ Illuminate\Support\Js::from(route('module3.materials.destroy', '__ID__')) }}, method: 'DELETE', id: 'material_id'},
adjust_stock: {url: {{ Illuminate\Support\Js::from(route('module3.materials.adjust', '__ID__')) }}, method: 'POST', id: 'material_id'}};
function prepareModuleForm(form) {
    const action = form.querySelector('[name="action"]')?.value; const config = formRoutes[action]; if (!config) return;
    const id = form.querySelector('[name="'+config.id+'"]')?.value || '';
    const endpoint = config.urls ? config.urls[form.querySelector('[name="order_status"]').value] : config.url;
    if (!endpoint) throw new Error('Unsupported form action');
    form.action = endpoint.replace('__ID__', encodeURIComponent(id));
    let method = form.querySelector('[name="_method"]');
    if (!method) { method = document.createElement('input'); method.type='hidden'; method.name='_method'; form.append(method); }
    method.value = config.method;
}
document.querySelectorAll('form[method="post"]').forEach(form => { form.addEventListener('submit', () => prepareModuleForm(form)); });
const previousInput = @json(old());
if (previousInput.action) {
    const oldAction = previousInput.action;
    const form = oldAction === 'update_supplier' ? document.querySelector('#supplierModal form') : Array.from(document.querySelectorAll('form[method="post"]')).find(f => f.querySelector('[name="action"]')?.value === oldAction);
    if (form) { form.querySelector('[name="action"]').value=oldAction; for (const [name,value] of Object.entries(previousInput)) { if (['_token','_method','action'].includes(name)) continue; const field = form.elements.namedItem(name); if (field && typeof value === 'string') field.value = value; } const modal = form.closest('[role="dialog"]'); if(modal) openModal(modal.id); }
}
</script>
</body>
</html>
