@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <div class="text-xs font-medium text-stone-500">
            Showing <span class="font-semibold text-stone-800">{{ $paginator->firstItem() }}</span>
            to <span class="font-semibold text-stone-800">{{ $paginator->lastItem() }}</span>
            of <span class="font-semibold text-stone-800">{{ $paginator->total() }}</span> results
        </div>

        <div class="inline-flex items-center gap-1 rounded-xl bg-white p-1 ring-1 ring-stone-200/80 shadow-xs">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="grid size-8 place-items-center rounded-lg text-stone-300 cursor-not-allowed" aria-disabled="true">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-8 place-items-center rounded-lg text-stone-600 transition hover:bg-stone-100 hover:text-stone-900" aria-label="Previous">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-xs font-semibold text-stone-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid h-8 min-w-8 place-items-center rounded-lg bg-brand-600 px-2.5 text-xs font-bold text-white shadow-xs">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid h-8 min-w-8 place-items-center rounded-lg px-2.5 text-xs font-semibold text-stone-600 transition hover:bg-brand-50 hover:text-brand-700">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-8 place-items-center rounded-lg text-stone-600 transition hover:bg-stone-100 hover:text-stone-900" aria-label="Next">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="grid size-8 place-items-center rounded-lg text-stone-300 cursor-not-allowed" aria-disabled="true">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
