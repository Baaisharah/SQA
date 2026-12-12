{{-- 📦 MODULE 1 | 👁️ Partial: vertical status timeline (shared by the details page and the details modal). Chronological, oldest first. --}}
@php $dot = ['Pending' => '#EB895B', 'Received' => '#5B9072', 'Cancelled' => '#A14646', 'Voided' => '#68558C']; @endphp
@if (!$timeline)
<p class="text-sm text-[#8A7777]">No status history has been recorded for this order.</p>
@else
<ol class="relative ml-2 border-l-2 border-[#F0E4E2]">
    @foreach ($timeline as $entry)
    <li class="relative mb-5 pl-6 last:mb-0">
        <span class="absolute -left-[7px] top-1 h-3 w-3 rounded-full ring-4 ring-white" style="background: {{ $dot[$entry['to']] ?? '#BBA5A3' }}"></span>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            @if ($entry['kind'] === 'baseline')
                <span class="font-bold text-[#3B2A2A]">Imported record</span><span class="text-[11px] text-[#8A7777]">status recorded as</span>@include('module1.purchase-orders.status-pill', ['status' => $entry['to']])
            @elseif ($entry['kind'] === 'created')
                <span class="font-bold text-[#3B2A2A]">Order created</span>@include('module1.purchase-orders.status-pill', ['status' => $entry['to']])
            @else
                @include('module1.purchase-orders.status-pill', ['status' => $entry['from']])<i class="fa-solid fa-arrow-right text-[10px] text-[#BBA5A3]" aria-label="changed to"></i>@include('module1.purchase-orders.status-pill', ['status' => $entry['to']])
            @endif
        </div>
        <div class="mt-1 text-xs text-[#8A7777]">@if ($entry['kind'] === 'baseline')Imported on @endif{{ $entry['at'] ?? 'Time not recorded' }}</div>
        @if ($entry['note'])<p class="mt-1 text-[11px] italic text-[#8A7777]">{{ $entry['note'] }}</p>@endif
        @if ($entry['remark'])<div class="mt-2 rounded-lg bg-[#FFF9F7] px-3 py-2 text-xs text-[#6F5A59]"><span class="font-bold text-[#8A7777]">{{ $entry['remark_label'] }}:</span> {{ $entry['remark'] }}</div>@endif
    </li>
    @endforeach
</ol>
@endif
