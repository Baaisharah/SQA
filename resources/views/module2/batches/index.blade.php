{{-- 📅 MODULE 2 | 👁️ View: preserved page shell and modals --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory &amp; Expiry Management | Suka Dessert</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --dark: #A14646;
            --primary: #DA6556;
            --secondary: #EB895B;
            --soft: #FDB773;
            --canvas: #F8F9FA;
            --ink: #3B2A2A;
            --muted: #8A7777;
            --line: #F0E4E2;
        }

        * { box-sizing: border-box; }
        body { background: var(--canvas); color: var(--ink); font-family: 'DM Sans', sans-serif; }
        h1, h2, h3, .brand-name { font-family: 'Playfair Display', serif; }
        .prototype-bar { background: var(--dark); }
        .topbar { background: #fff; border-bottom: 1px solid var(--line); }
        .sidebar { background: #fff; border-right: 1px solid var(--line); }
        .nav-item { color: #8A7777; transition: all .2s ease; }
        .nav-item:hover { color: var(--dark); background: #FFF4F1; }
        .nav-item.active { color: var(--dark); background: #FFF0EC; font-weight: 700; }
        .nav-item.active::before { background: var(--primary); border-radius: 0 4px 4px 0; content: ''; height: 32px; left: 0; position: absolute; width: 4px; }
        .soft-card { background: #fff; border: 1px solid rgba(240, 228, 226, .8); box-shadow: 0 8px 28px rgba(161, 70, 70, .06); }
        .stat-card { overflow: hidden; position: relative; }
        .stat-card::after { border: 1px solid currentColor; border-radius: 50%; content: ''; height: 90px; opacity: .09; position: absolute; right: -30px; top: -30px; width: 90px; }
        .stat-icon { align-items: center; border-radius: 12px; display: flex; height: 42px; justify-content: center; width: 42px; }
        .stat-coral { color: var(--primary); }
        .stat-coral .stat-icon { background: #FFF0EC; }
        .stat-green { color: #5B9072; }
        .stat-green .stat-icon { background: #EDF8F0; }
        .stat-orange { color: var(--secondary); }
        .stat-orange .stat-icon { background: #FFF6E9; }
        .stat-red { color: var(--dark); }
        .stat-red .stat-icon { background: #FCECEC; }
        .action-button { background: var(--primary); box-shadow: 0 6px 14px rgba(218, 101, 86, .2); transition: all .2s ease; }
        .action-button:hover { background: var(--dark); transform: translateY(-1px); }
        .table-head { background: #FFF9F7; color: var(--muted); }
        .table-row { border-top: 1px solid #F6EEEC; }
        .table-row:hover { background: #FFFCFB; }
        .status-pill { border-radius: 999px; display: inline-flex; font-size: .75rem; font-weight: 700; padding: .35rem .65rem; }
        .status-fresh { background: #E7F5EA; color: #37754D; }
        .status-expiring { background: #FFF0D9; color: #9A5B0B; }
        .status-expired { background: #F9E1E1; color: var(--dark); }
        .icon-button { align-items: center; border-radius: 8px; color: #AD9290; display: inline-flex; height: 32px; justify-content: center; transition: all .2s ease; width: 32px; }
        .icon-button:hover { background: #FFF0EC; color: var(--dark); }
        .modal-backdrop { background: rgba(59, 42, 42, .48); }
        .modal-panel { animation: rise .18s ease-out; }
        @keyframes rise { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .field { background: #FFFDFD; border: 1px solid #EEDBD7; border-radius: 8px; color: var(--ink); outline: none; padding: .7rem .8rem; width: 100%; }
        .field:focus { border-color: var(--secondary); box-shadow: 0 0 0 3px rgba(235, 137, 91, .13); }
        @media (max-width: 1023px) { .sidebar { display: none; } }
    </style>
</head>
<body>
    <div class="prototype-bar px-4 py-2 text-center text-xs font-semibold tracking-wide text-white">
        <span class="opacity-80">PROTOTYPE SWITCHER</span>
        <span class="mx-2 opacity-50">/</span>
        <div class="inline-flex items-center gap-2 text-xs">
            <a class="rounded px-2 py-1 text-white hover:text-[#FDB773]" href="{{ route('module1.suppliers.index') }}">Module 1</a>
            <span class="opacity-50">/</span>
            <a class="rounded px-2 py-1 font-bold text-[#FDB773]" href="{{ route('module2.batches.index') }}">Module 2</a>
            <span class="opacity-50">/</span>
            <a class="rounded px-2 py-1 text-white hover:text-[#FDB773]" href="{{ route('module3.materials.index') }}">Module 3</a>
            <span class="opacity-50">/</span>
            <a class="rounded px-2 py-1 text-white hover:text-[#FDB773]" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <header class="topbar fixed left-0 right-0 top-8 z-30 flex h-[72px] items-center justify-between px-5 lg:left-64 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
            <button class="mr-1 text-[#A14646] lg:hidden" type="button" aria-label="Open navigation" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
            <div class="brand-name truncate text-lg font-bold text-[#A14646] sm:text-xl">Suka Dessert <span class="font-normal text-[#8A7777]">- Inventory System</span></div>
        </div>
        <div class="hidden items-center gap-6 md:flex">
            <div class="border-l border-[#F0E4E2] pl-6 text-right">
                <div class="text-[10px] font-bold tracking-[.15em] text-[#DA6556]">CURRENT VIEW</div>
                <div class="text-xs font-semibold text-[#3B2A2A]">VIEW 2: INVENTORY &amp; EXPIRY MANAGEMENT</div>
            </div>
            <button class="relative text-[#A14646]" type="button" aria-label="Notifications">
                <i class="fa-regular fa-bell text-lg"></i><span class="absolute -right-1 -top-1 h-2 w-2 rounded-full bg-[#EB895B]"></span>
            </button>
            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#FDB773] text-sm font-bold text-[#A14646]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}</span>
                    <span class="hidden text-left xl:block"><span class="block text-xs font-bold">{{ auth()->user()->name }}</span><span class="block text-[10px] text-[#8A7777]">{{ ucfirst(auth()->user()->role) }}</span></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-[#8A7777]"></i>
                </summary>
                <div class="soft-card absolute right-0 mt-3 w-44 rounded-lg p-2 text-sm"><a class="block rounded px-3 py-2 hover:bg-[#FFF0EC]" href="#">Profile settings</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="block w-full rounded px-3 py-2 text-left hover:bg-[#FFF0EC]">Sign out</button></form></div>
            </details>
        </div>
    </header>

    <aside id="sidebar" class="sidebar fixed bottom-0 left-0 top-[104px] z-40 w-64 px-4 py-7">
        <div class="mb-7 flex items-center gap-3 px-3">
            
    
<span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white">
    <img
        src="{{ asset('sukadessertlogo.jpg') }}"
        alt="Suka Dessert Logo"
        class="h-full w-full object-contain"
    >
</span>

<div><div class="text-[10px] font-bold uppercase tracking-[.18em] text-[#EB895B]">Welcome back</div><div class="font-bold text-[#3B2A2A]">Suka Dessert</div></div></div><div class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-[#BBA5A3]">Workspace</div><nav class="space-y-1"><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('dashboard') }}"><i class="fa-solid fa-chart-line w-5 text-center"></i> Dashboard</a><a class="nav-item active relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module2.batches.index') }}"><i class="fa-solid fa-boxes-stacked w-5 text-center"></i> Inventory &amp; Expiry</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module1.suppliers.index') }}"><i class="fa-solid fa-truck-field w-5 text-center"></i> Supplier &amp; Order</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="{{ route('module3.materials.index') }}"><i class="fa-solid fa-flask w-5 text-center"></i> Ingredient &amp; Raw Material</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="#"><i class="fa-solid fa-chart-pie w-5 text-center"></i> Reports</a><a class="nav-item relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm" href="#"><i class="fa-solid fa-gear w-5 text-center"></i> Settings</a></nav><div class="absolute bottom-7 left-7 right-7 rounded-xl bg-[#FFF4F1] p-4"><div class="mb-2 flex items-center gap-2 text-xs font-bold text-[#A14646]"><i class="fa-solid fa-circle-info"></i> Stock reminder</div><p class="text-[11px] leading-relaxed text-[#8A7777]">Check orange and red batches before today's close.</p></div></aside>

    <main id="inventory" class="min-h-screen px-4 pb-12 pt-[136px] lg:ml-64 lg:px-8">
        <div class="mx-auto max-w-[1500px]">
            <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div><div class="mb-2 text-xs font-bold uppercase tracking-[.2em] text-[#EB895B]">Inventory overview</div><h1 class="text-3xl font-bold text-[#3B2A2A] sm:text-4xl">Inventory &amp; Expiry</h1><p class="mt-2 text-sm text-[#8A7777]">Keep every sweet batch fresh, visible, and ready to delight.</p></div>
                <div class="text-left text-xs text-[#8A7777] sm:text-right"><div>Today</div><div class="font-bold text-[#A14646]">{{ $today->format('l, d M Y') }}</div></div>
            </div>

            <div class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($statCards as $card)
                    <div class="soft-card stat-card {{ $card['class'] }} rounded-xl p-5"><div class="mb-4 flex items-start justify-between"><div class="stat-icon"><i class="fa-solid {{ $card['icon'] }}"></i></div><i class="fa-solid fa-arrow-up-right text-xs opacity-60"></i></div><div class="text-3xl font-bold text-[#3B2A2A]">{{ $card['value'] }}</div><div class="mt-1 text-xs font-semibold text-[#8A7777]">{{ $card['label'] }}</div></div>
                @endforeach
            </div>

            @if ($errors->any())<div class="mb-5 rounded-xl border border-[#F0C5C5] bg-[#FCECEC] px-5 py-4 text-sm text-[#A14646]" role="alert">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
@if ($flash)
                <div class="mb-5 flex items-center gap-3 rounded-lg border px-4 py-3 text-sm {{ $flash['type'] === 'success' ? 'border-[#CBE7D1] bg-[#F0FAF2] text-[#37754D]' : 'border-[#F0CCCC] bg-[#FFF0F0] text-[#A14646]' }}" role="alert"><i class="fa-solid {{ $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' }}"></i><span>{{ $flash['message'] }}</span></div>
            @endif

            <section class="soft-card rounded-xl" aria-labelledby="batch-list-heading">
                <div class="flex flex-col justify-between gap-4 border-b border-[#F0E4E2] p-5 sm:flex-row sm:items-center sm:p-6"><div><h2 id="batch-list-heading" class="text-xl font-bold">Dessert batches</h2><p class="mt-1 text-xs text-[#8A7777]">Monitor production, shelf life, and stock adjustments.</p></div><div class="flex flex-col gap-3 sm:flex-row"><form class="relative" method="get"><label class="sr-only" for="search">Search batches</label><i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#BBA5A3]"></i><input class="field w-full pl-9 text-sm sm:w-64" id="search" name="q" type="search" value="{{ $search }}" placeholder="Search batches..."><button class="sr-only" type="submit">Search</button></form><button class="action-button rounded-lg px-4 py-2.5 text-sm font-bold text-white" type="button" onclick="openModal('createModal')"><i class="fa-solid fa-plus mr-2"></i>Add New Batch</button></div></div>
                <div class="overflow-x-auto"><table class="min-w-[980px] w-full border-collapse text-left text-sm"><thead class="table-head text-[11px] uppercase tracking-wider"><tr><th class="px-6 py-4 font-bold">No.</th><th class="px-4 py-4 font-bold">Batch Name / Type</th><th class="px-4 py-4 font-bold">Category</th><th class="px-4 py-4 font-bold">Available Qty.</th><th class="px-4 py-4 font-bold">Production Date</th><th class="px-4 py-4 font-bold">Expiry Date</th><th class="px-4 py-4 font-bold">Storage Location</th><th class="px-4 py-4 font-bold">Status</th><th class="px-4 py-4 font-bold">Actions</th></tr></thead><tbody>
                    @if (!$batches)<tr><td class="px-6 py-14 text-center text-sm text-[#8A7777]" colspan="9"><i class="fa-solid fa-box-open mb-3 block text-2xl text-[#FDB773]"></i>{{ $search !== '' ? 'No batches match your search.' : 'No dessert batches have been added yet.' }}</td></tr>@endif
                    @foreach ($batches as $index => $batch)
                        @php $statusClass = $batch['status'] === 'Fresh' ? 'status-fresh' : ($batch['status'] === 'Expiring Soon' ? 'status-expiring' : 'status-expired'); @endphp
                        <tr class="table-row"><td class="px-6 py-4 font-semibold text-[#BBA5A3]">{{ $index + 1 }}</td><td class="px-4 py-4"><div class="font-bold text-[#3B2A2A]">{{ $batch['item_name'] }}</div><div class="mt-1 text-[11px] text-[#BBA5A3]">Batch #{{ $batch['batch_id'] }}</div></td><td class="px-4 py-4 text-[#6F5A59]">{{ $batch['category'] }}</td><td class="px-4 py-4 font-bold text-[#3B2A2A]">{{ $batch['quantity'] }} <span class="text-xs font-normal text-[#BBA5A3]">pcs</span></td><td class="px-4 py-4 text-[#6F5A59]">{{ date('d M Y', strtotime($batch['production_date'])) }}</td><td class="px-4 py-4 text-[#6F5A59]">{{ date('d M Y', strtotime($batch['expiry_date'])) }}</td><td class="px-4 py-4 text-[#6F5A59]"><i class="fa-solid fa-location-dot mr-2 text-[#EB895B]"></i>{{ $batch['storage_location'] }}</td><td class="px-4 py-4"><span class="status-pill {{ $statusClass }}">{{ $batch['status'] }}</span></td><td class="px-4 py-4"><div class="flex items-center gap-1"><button class="icon-button" type="button" title="View details" aria-label="View details for {{ $batch['item_name'] }}" onclick='showDetails({!! json_encode($batch, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!})'><i class="fa-regular fa-eye"></i></button><button class="icon-button" type="button" title="Deduct stock or log wastage" aria-label="Adjust {{ $batch['item_name'] }}" onclick='openAdjustment({!! json_encode($batch, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!})'><i class="fa-solid fa-pen-to-square"></i></button>@if (auth()->user()->isAdmin())<button class="icon-button hover:!bg-[#F9E1E1] hover:!text-[#A14646]" type="button" title="Delete batch" aria-label="Delete {{ $batch['item_name'] }}" onclick='openDelete({{ (int) $batch['batch_id'] }}, {!! json_encode($batch['item_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!})'><i class="fa-regular fa-trash-can"></i></button>@endif</div></td></tr>
                    @endforeach
                </tbody></table></div>
                <div class="flex flex-col justify-between gap-2 border-t border-[#F0E4E2] px-6 py-4 text-xs text-[#8A7777] sm:flex-row"><span>Showing {{ count($batches) }} batch{{ count($batches) === 1 ? '' : 'es' }}{{ $search !== '' ? ' matching your search' : '' }}.</span><span><i class="fa-solid fa-circle-info mr-1 text-[#EB895B]"></i>Statuses refresh automatically each day.</span></div>
            </section>
        </div>
    @include('shared.pagination', ['paginator' => $pagination])</main>

    <div id="createModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="create-title"><div class="modal-panel my-auto w-full max-w-2xl rounded-xl bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><div><h2 id="create-title" class="text-xl font-bold">Add new batch</h2><p class="mt-1 text-xs text-[#8A7777]">Create a fresh dessert batch record.</p></div><button class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeModal('createModal')"><i class="fa-solid fa-xmark text-xl"></i></button></div><form action="{{ route('module2.batches.store') }}" method="post" class="p-6">@csrf<input name="action" type="hidden" value="create_batch"><div class="grid gap-4 sm:grid-cols-2"><label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Batch name / type<input class="field mt-2" name="item_name" required maxlength="150" placeholder="e.g. Classic Choco Jars"></label><label class="text-xs font-bold text-[#6F5A59]">Category<select class="field mt-2" name="category" required><option value="">Select category</option><option>Cake</option><option>Brownie</option><option>Choco Jar</option><option>Cookie</option><option>Other</option></select></label><label class="text-xs font-bold text-[#6F5A59]">Available quantity<input class="field mt-2" name="quantity" type="number" min="0" required placeholder="0"></label><label class="text-xs font-bold text-[#6F5A59]">Production date<input class="field mt-2" name="production_date" type="date" value="{{ $today->format('Y-m-d') }}" required></label><label class="text-xs font-bold text-[#6F5A59]">Expiry date<input class="field mt-2" name="expiry_date" type="date" required></label><label class="text-xs font-bold text-[#6F5A59] sm:col-span-2">Storage location<input class="field mt-2" name="storage_location" required maxlength="120" placeholder="e.g. Chiller A - Shelf 1"></label></div><div class="mt-6 flex justify-end gap-3"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777] hover:bg-[#FFF9F7]" type="button" onclick="closeModal('createModal')">Cancel</button><button class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white" type="submit">Save batch</button></div></form></div></div>

    <div id="adjustModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="adjust-title"><div class="modal-panel my-auto w-full max-w-lg rounded-xl bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><div><h2 id="adjust-title" class="text-xl font-bold">Adjust stock</h2><p id="adjust-subtitle" class="mt-1 text-xs text-[#8A7777]"></p></div><button class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeModal('adjustModal')"><i class="fa-solid fa-xmark text-xl"></i></button></div><form action="{{ route('module2.batches.destroy', '__ID__') }}" method="post" class="p-6">@csrf<input name="action" type="hidden" value="update_stock"><input id="adjust-batch-id" name="batch_id" type="hidden"><div class="mb-5 grid grid-cols-2 gap-2 rounded-lg bg-[#FFF4F1] p-1"><label class="cursor-pointer rounded-md px-3 py-2 text-center text-xs font-bold text-[#A14646] has-[:checked]:bg-white has-[:checked]:shadow-sm"><input class="sr-only" name="operation" type="radio" value="sold" checked onchange="toggleWastageFields()">Deduct sold</label><label class="cursor-pointer rounded-md px-3 py-2 text-center text-xs font-bold text-[#A14646] has-[:checked]:bg-white has-[:checked]:shadow-sm"><input class="sr-only" name="operation" type="radio" value="wasted" onchange="toggleWastageFields()">Log wastage</label></div><label class="text-xs font-bold text-[#6F5A59]">Quantity to deduct<input class="field mt-2" name="quantity" type="number" min="1" required></label><div id="wastageFields" class="mt-4 hidden space-y-4"><label class="block text-xs font-bold text-[#6F5A59]">Wastage reason<select class="field mt-2" name="wastage_reason"><option value="">Select reason</option><option>Expired</option><option>Handling Damage</option><option>Quality Defect</option></select></label><label class="block text-xs font-bold text-[#6F5A59]">Logged by<input class="field mt-2" name="logged_by" maxlength="120" placeholder="e.g. Farah - Storekeeper"></label></div><div class="mt-6 flex justify-end gap-3"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777] hover:bg-[#FFF9F7]" type="button" onclick="closeModal('adjustModal')">Cancel</button><button class="action-button rounded-lg px-5 py-2.5 text-sm font-bold text-white" type="submit">Update stock</button></div></form></div></div>

    <div id="detailsModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="details-title"><div class="modal-panel my-auto w-full max-w-md rounded-xl bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-[#F0E4E2] px-6 py-5"><h2 id="details-title" class="text-xl font-bold">Batch details</h2><button class="text-[#BBA5A3] hover:text-[#A14646]" type="button" aria-label="Close" onclick="closeModal('detailsModal')"><i class="fa-solid fa-xmark text-xl"></i></button></div><div id="detailsContent" class="space-y-3 p-6"></div></div></div>

    <div id="deleteModal" class="modal-backdrop fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="delete-title"><div class="modal-panel my-auto w-full max-w-md rounded-xl bg-white p-6 shadow-2xl"><div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-[#F9E1E1] text-[#A14646]"><i class="fa-solid fa-trash-can"></i></div><h2 id="delete-title" class="text-xl font-bold">Delete this batch?</h2><p class="mt-2 text-sm leading-relaxed text-[#8A7777]">You are about to delete <strong id="deleteName" class="text-[#3B2A2A]"></strong>. Related wastage logs will also be deleted.</p><form action="{{ route('module2.batches.destroy', '__ID__') }}" method="post" class="mt-6 flex justify-end gap-3">@csrf<input name="action" type="hidden" value="delete_batch"><input id="deleteBatchId" name="batch_id" type="hidden"><button class="rounded-lg border border-[#EEDBD7] px-4 py-2.5 text-sm font-bold text-[#8A7777] hover:bg-[#FFF9F7]" type="button" onclick="closeModal('deleteModal')">Keep batch</button><button class="rounded-lg bg-[#A14646] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#833737]" type="submit">Delete batch</button></form></div></div>

    <script>
        function openModal(id) { const modal = document.getElementById(id); modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.classList.add('overflow-hidden'); }
        function closeModal(id) { const modal = document.getElementById(id); modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.classList.remove('overflow-hidden'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('!block'); }
        function openAdjustment(batch) { document.getElementById('adjust-batch-id').value = batch.batch_id; document.getElementById('adjust-subtitle').textContent = `${batch.item_name} - ${batch.quantity} pcs available`; document.querySelector('#adjustModal input[name="quantity"]').max = batch.quantity; openModal('adjustModal'); }
        function toggleWastageFields() { const wasted = document.querySelector('#adjustModal input[name="operation"]:checked').value === 'wasted'; document.getElementById('wastageFields').classList.toggle('hidden', !wasted); document.querySelector('#wastageFields select').required = wasted; document.querySelector('#wastageFields input').required = wasted; }
        function openDelete(batchId, itemName) { document.getElementById('deleteBatchId').value = batchId; document.getElementById('deleteName').textContent = itemName; openModal('deleteModal'); }
        function showDetails(batch) { const labels = [['Category', batch.category], ['Available quantity', `${batch.quantity} pcs`], ['Production date', batch.production_date], ['Expiry date', batch.expiry_date], ['Storage location', batch.storage_location], ['Status', batch.status]]; document.getElementById('detailsContent').innerHTML = `<div class="mb-4 rounded-lg bg-[#FFF4F1] p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-[#EB895B]">Batch #${batch.batch_id}</div><div class="mt-1 text-lg font-bold text-[#3B2A2A]">${escapeHtml(batch.item_name)}</div></div>` + labels.map(([label, value]) => `<div class="flex justify-between gap-4 border-b border-[#F6EEEC] pb-2 text-sm"><span class="text-[#8A7777]">${label}</span><span class="text-right font-semibold text-[#3B2A2A]">${escapeHtml(value)}</span></div>`).join(''); openModal('detailsModal'); }
        function escapeHtml(value) { return String(value).replace(/[&<>'"]/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[character])); }
        document.addEventListener('keydown', event => { if (event.key === 'Escape') document.querySelectorAll('[role="dialog"]').forEach(modal => { if (!modal.classList.contains('hidden')) closeModal(modal.id); }); });
        document.querySelectorAll('[role="dialog"]').forEach(modal => modal.addEventListener('click', event => { if (event.target === modal) closeModal(modal.id); }));
    </script>
<script>
// UI routing only: validation and workflows live in this module's Requests and Services.
const formRoutes = {create_batch: {url: {{ Illuminate\Support\Js::from(route('module2.batches.store')) }}, method: 'POST', id: 'batch_id'},
update_stock: {url: {{ Illuminate\Support\Js::from(route('module2.batches.adjust', '__ID__')) }}, method: 'POST', id: 'batch_id'},
delete_batch: {url: {{ Illuminate\Support\Js::from(route('module2.batches.destroy', '__ID__')) }}, method: 'DELETE', id: 'batch_id'}};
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
