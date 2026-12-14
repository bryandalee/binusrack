@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center justify-between gap-4 sm:flex-row">
        <p class="text-sm text-slate-500">
            Menampilkan <span class="font-semibold text-ink-900">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-ink-900">{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="grid size-10 place-items-center rounded-xl text-slate-300"><x-icon name="chevron-left" class="size-5" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-10 place-items-center rounded-xl text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50" aria-label="Sebelumnya"><x-icon name="chevron-left" class="size-5" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="grid size-10 place-items-center text-sm text-slate-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid size-10 place-items-center rounded-xl bg-ink-900 font-mono text-sm font-semibold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid size-10 place-items-center rounded-xl font-mono text-sm text-slate-600 hover:bg-slate-100" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-10 place-items-center rounded-xl text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50" aria-label="Berikutnya"><x-icon name="chevron-right" class="size-5" /></a>
            @else
                <span class="grid size-10 place-items-center rounded-xl text-slate-300"><x-icon name="chevron-right" class="size-5" /></span>
            @endif
        </div>
    </nav>
@endif
