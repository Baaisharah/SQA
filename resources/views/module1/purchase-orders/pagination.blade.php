{{-- 📦 MODULE 1 | 👁️ View: Order Tracking pagination. Presentation only: Laravel's paginator (database-side, 20 per page,
     filters appended by the repository) supplies every page number, URL and total. Other modules keep shared/pagination. --}}
@if ($paginator && $paginator->hasPages())
@php
    $current = $paginator->currentPage(); $last = $paginator->lastPage();
    // Fixed 7-slot window: first and last page always shown, ellipses for omitted ranges, e.g. [1] 2 3 4 5 … 12.
    $slots = match (true) {
        $last <= 7 => range(1, $last),
        $current <= 4 => [1, 2, 3, 4, 5, null, $last],
        $current >= $last - 3 => [1, null, $last - 4, $last - 3, $last - 2, $last - 1, $last],
        default => [1, null, $current - 1, $current, $current + 1, null, $last],
    };
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#EB895B] focus-visible:ring-offset-2';
    $edge = 'inline-flex h-9 items-center gap-2 rounded-lg px-3 text-sm font-bold';
    $number = 'inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-lg px-2 text-sm';
@endphp
<div class="border-t border-[#F0E4E2] px-4 pb-5 pt-4 sm:px-6">
    <nav class="flex flex-wrap items-center justify-center gap-x-2 gap-y-3" aria-label="Purchase order pages">
        @if ($paginator->onFirstPage())
            <span class="order-2 sm:order-1 {{ $edge }} cursor-not-allowed text-[#CDBDBB]" aria-disabled="true"><i class="fa-solid fa-chevron-left text-[11px]" aria-hidden="true"></i>Previous</span>
        @else
            <a class="order-2 sm:order-1 {{ $edge }} text-[#A14646] transition hover:bg-[#FFF0EC] {{ $focus }}" rel="prev" href="{{ $paginator->previousPageUrl() }}"><i class="fa-solid fa-chevron-left text-[11px]" aria-hidden="true"></i>Previous</a>
        @endif
        <ul class="order-1 flex w-full items-center justify-center gap-1 sm:order-2 sm:w-auto">
            @foreach ($slots as $page)
                <li>
                    @if ($page === null)
                        <span class="{{ $number }} text-[#BBA5A3]" aria-hidden="true"><i class="fa-solid fa-ellipsis"></i></span>
                    @elseif ($page === $current)
                        <span class="{{ $number }} bg-[#DA6556] font-bold text-white shadow-[0_6px_14px_rgba(218,101,86,.2)]" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="{{ $number }} font-semibold text-[#6F5A59] transition hover:bg-[#FFF0EC] hover:text-[#A14646] {{ $focus }}" aria-label="Go to page {{ $page }}" href="{{ $paginator->url($page) }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($paginator->hasMorePages())
            <a class="order-3 {{ $edge }} text-[#A14646] transition hover:bg-[#FFF0EC] {{ $focus }}" rel="next" href="{{ $paginator->nextPageUrl() }}">Next<i class="fa-solid fa-chevron-right text-[11px]" aria-hidden="true"></i></a>
        @else
            <span class="order-3 {{ $edge }} cursor-not-allowed text-[#CDBDBB]" aria-disabled="true">Next<i class="fa-solid fa-chevron-right text-[11px]" aria-hidden="true"></i></span>
        @endif
    </nav>
    <p class="mt-3 text-center text-xs font-semibold text-[#8A7777]" data-pagination-info>Page {{ $current }} of {{ $last }}</p>
</div>
@endif
