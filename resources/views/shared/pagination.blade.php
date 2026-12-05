{{-- ⚡ Shared presentation only: database pagination is performed inside module repositories. --}}
@if ($paginator && $paginator->hasPages())
<nav aria-label="Pagination" class="flex items-center justify-between gap-4 border-t border-[#F0E4E2] px-6 py-4 text-sm text-[#8A7777]">
    <span>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
    <div class="flex gap-4">
        @if ($paginator->previousPageUrl())<a class="font-bold text-[#A14646]" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())<a class="font-bold text-[#A14646]" href="{{ $paginator->nextPageUrl() }}">Next</a>@endif
    </div>
</nav>
@endif
