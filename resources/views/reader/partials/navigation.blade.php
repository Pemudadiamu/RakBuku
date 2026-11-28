{{-- Reader Pagination Navigation (Clean, no unnecessary symbols) --}}
@php
    $progressPercent = min(100, (int) round(100 * ($offset + $chunkSize) / max(1, $totalLength)));
@endphp

<nav class="mt-12 pt-8 border-t flex flex-wrap items-center justify-between gap-4 transition-colors"
    x-bind:class="dark ? 'border-white/10' : 'border-ink/10'"
    aria-label="Navigasi halaman baca">

    {{-- Previous Button --}}
    @if ($offset > 0)
        <a rel="prev"
            href="{{ $readerUrl }}?offset={{ max(0, $offset - $chunkSize) }}"
            class="inline-flex items-center rounded-full px-5 py-2.5 text-xs sm:text-sm font-bold border transition-all"
            x-bind:class="dark ? 'border-white/20 bg-white/5 text-night-ink hover:bg-white/10' : 'border-ink/15 bg-surface text-ink hover:bg-canvas'">
            Halaman Sebelumnya
        </a>
    @else
        <span class="inline-flex items-center rounded-full px-5 py-2.5 text-xs sm:text-sm font-bold opacity-35 select-none cursor-not-allowed border"
            x-bind:class="dark ? 'border-white/10 text-night-ink' : 'border-ink/10 text-muted'">
            Halaman Pertama
        </span>
    @endif

    {{-- Progress Percentage Indicator (Pre-calculated server side to avoid blank state) --}}
    <div class="px-4 py-1.5 rounded-full text-xs font-bold border transition-colors"
        x-bind:class="dark ? 'border-white/15 bg-white/5 text-night-ink/80' : 'border-ink/10 bg-canvas text-muted'">
        <span>{{ $progressPercent }}% selesai dibaca</span>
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
