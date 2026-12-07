{{-- Reader Pagination Navigation with Page X of Y + Jump to Page --}}
@php
    $progressPercent = min(100, (int) round(100 * ($offset + $chunkSize) / max(1, $totalLength)));
@endphp

<nav class="mt-12 pt-8 border-t border-ink/10 flex flex-wrap items-center justify-between gap-4"
    aria-label="Navigasi halaman baca">

    {{-- Previous Button --}}
    @if ($offset > 0)
        <a rel="prev"
            href="{{ $readerUrl }}?offset={{ max(0, $offset - $chunkSize) }}"
            class="inline-flex items-center rounded-full px-5 py-2.5 text-xs sm:text-sm font-bold border border-ink/15 bg-surface text-ink hover:bg-canvas transition-all">
            Halaman Sebelumnya
        </a>
    @else
        <span class="inline-flex items-center rounded-full px-5 py-2.5 text-xs sm:text-sm font-bold opacity-35 select-none cursor-not-allowed border border-ink/10 text-muted">
            Halaman Pertama
        </span>
    @endif

    {{-- Center: Progress + Jump Page --}}
    <div class="flex flex-wrap items-center justify-center gap-2">
        <div class="px-3.5 py-1.5 rounded-full text-xs font-bold border border-ink/10 bg-canvas text-muted">
            Hal. {{ $currentPage }} / {{ $totalPages }} ({{ $progressPercent }}%)
        </div>

        @if ($totalPages > 1)
            <form action="{{ $readerUrl }}" method="GET" class="inline-flex items-center gap-1.5">
                <label for="jump-page" class="sr-only">Lompat ke halaman</label>
                <select id="jump-page" name="page" onchange="this.form.submit()"
                    class="rounded-full bg-surface border border-ink/15 px-3 py-1.5 text-xs font-bold text-ink cursor-pointer">
                    @for ($p = 1; $p <= $totalPages; $p++)
                        <option value="{{ $p }}" @selected($p === $currentPage)>Lompat: Hal. {{ $p }}</option>
                    @endfor
                </select>
            </form>
        @endif
    </div>

    {{-- Next Button --}}
    @if ($offset + $chunkSize < $totalLength)
        <a rel="next"
            href="{{ $readerUrl }}?offset={{ $offset + $chunkSize }}"
            class="inline-flex items-center rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-xs transition-opacity">
            Halaman Berikutnya
        </a>
    @else
        <span class="inline-flex items-center rounded-full bg-sage px-5 py-2.5 text-xs sm:text-sm font-bold text-ink shadow-xs">
            Selesai Membaca
        </span>
    @endif
</nav>
