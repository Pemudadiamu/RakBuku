<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Membaca: {{ $title }} — RakBuku</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('reader.partials.script')
</head>
<body class="min-h-screen bg-canvas text-ink antialiased font-sans"
    x-data="reader({{ $offset }}, {{ $totalLength }}, {{ $chunkSize }})"
    x-init="restoreProgress()">

    {{-- Sticky Reader Controls Bar --}}
    <header class="sticky top-0 z-30 border-b backdrop-blur-md bg-surface/95 border-ink/10">
        <div class="max-w-4xl mx-auto px-4 h-14 flex items-center justify-between gap-2 sm:gap-3">
            {{-- Back Button --}}
            <a href="{{ $backUrl ?? route('home') }}"
                class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-bold text-muted hover:text-ink hover:bg-canvas transition-all shrink-0">
                Kembali
            </a>

            {{-- Truncated Title + Page Info --}}
            <div class="min-w-0 text-center px-1 flex-1">
                <h1 class="truncate text-xs sm:text-sm font-bold text-ink">
                    {{ $title }}
                </h1>
                <p class="text-[11px] text-muted hidden sm:block">
                    Halaman {{ $currentPage }} dari {{ $totalPages }} &middot; &plusmn; {{ $estimatedMinutes }} menit baca
                </p>
            </div>

            {{-- Reader Actions --}}
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                @auth
                    <button type="button" x-on:click="bookmark()"
                        title="Simpan Bookmark di Posisi Ini"
                        class="hidden sm:inline-flex items-center rounded-full bg-butter/45 border border-butter px-3 py-1.5 text-xs font-bold text-ink hover:bg-butter/70 transition-colors cursor-pointer">
                        Bookmark
                    </button>

                    <button type="button" x-on:click="saveProgress()"
                        title="Simpan Posisi Baca Terakhir"
                        class="inline-flex items-center rounded-full bg-sage/45 border border-sage px-3 py-1.5 text-xs font-bold text-ink hover:bg-sage/70 transition-colors cursor-pointer">
                        <span class="hidden sm:inline">Simpan</span>
                        <span class="sm:hidden">Simpan</span>
                    </button>
                @endauth

                {{-- Paper & Font Style Controls (Light Mode Only) --}}
                <button type="button" x-on:click="togglePaper()"
                    title="Ganti warna kertas baca (Putih / Krem Klasik)"
                    class="hidden md:inline-flex items-center rounded-full border border-ink/10 bg-canvas px-2.5 py-1.5 text-[11px] font-bold text-ink hover:bg-surface transition-colors cursor-pointer"
                    x-text="paper === 'white' ? 'Kertas Krem' : 'Kertas Putih'">
                    Kertas Putih
                </button>

                <button type="button" x-on:click="toggleFontFamily()"
                    title="Ganti jenis huruf (Serif / Sans)"
                    class="hidden md:inline-flex items-center rounded-full border border-ink/10 bg-canvas px-2.5 py-1.5 text-[11px] font-bold text-ink hover:bg-surface transition-colors cursor-pointer"
                    x-text="fontFamily === 'serif' ? 'Sans' : 'Serif'">
                    Sans
                </button>

                {{-- Font Size Controls --}}
                <div class="flex items-center rounded-full border border-ink/10 bg-canvas p-0.5">
                    <button type="button" x-on:click="smaller()" aria-label="Perkecil huruf"
                        class="w-7 h-7 rounded-full grid place-items-center text-xs font-bold text-ink hover:opacity-80 transition-opacity cursor-pointer">
                        A-
                    </button>
                    <button type="button" x-on:click="bigger()" aria-label="Perbesar huruf"
                        class="w-7 h-7 rounded-full grid place-items-center text-xs font-bold text-ink hover:opacity-80 transition-opacity cursor-pointer">
                        A+
                    </button>
                </div>
            </div>
        </div>

        {{-- Progress Bar Indicator --}}
        <div class="w-full h-1 bg-ink/5 overflow-hidden">
            <div class="h-full bg-lavender transition-all duration-300"
                x-bind:style="'width: ' + Math.min(100, Math.round(100 * (offset + chunkSize) / Math.max(1, totalLength))) + '%'">
            </div>
        </div>
    </header>

    {{-- Floating Selection Popup: Instant EN->ID Translate & Shareable Quote Card --}}
    <div x-show="selectionText.length > 0"
        x-cloak
        class="fixed bottom-5 right-4 left-4 sm:left-auto sm:right-6 sm:w-96 z-40 rounded-2xl bg-surface border border-lavender shadow-lg p-4 text-ink">
        <div class="flex items-start justify-between gap-2 mb-2">
            <p class="text-xs font-bold text-grape uppercase tracking-wider">Teks Terpilih</p>
            <button type="button" x-on:click="clearSelection()" class="text-xs font-bold text-muted hover:text-ink cursor-pointer">
                Tutup
            </button>
        </div>
        <p class="text-xs text-muted italic line-clamp-2 mb-3" x-text="'“' + selectionText + '”'"></p>

        <div class="flex flex-wrap gap-2">
            <button type="button" x-on:click="translateSelection()" :disabled="translating"
                class="rounded-full bg-sky/45 border border-sky px-3.5 py-1.5 text-xs font-bold text-ink hover:bg-sky/70 transition-colors cursor-pointer disabled:opacity-50">
                <span x-text="translating ? 'Menerjemahkan...' : 'Terjemahkan (ID)'">Terjemahkan (ID)</span>
            </button>

            <button type="button" x-on:click="downloadQuoteCard()"
                class="rounded-full bg-lavender px-3.5 py-1.5 text-xs font-bold text-ink hover:opacity-90 transition-opacity cursor-pointer">
                Unduh Kartu Quote
            </button>
        </div>

        <div x-show="translationResult" class="mt-3 pt-3 border-t border-ink/10">
            <p class="text-[11px] font-bold text-muted uppercase tracking-wider mb-1">Terjemahan Indonesia</p>
            <p class="text-sm text-ink leading-relaxed" x-text="translationResult"></p>
        </div>

        <p x-show="translationError" class="mt-2 text-xs font-semibold text-grape" x-text="translationError"></p>
    </div>

    {{-- Main Reader Article Content in Book Page Container --}}
    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
        <div class="rounded-3xl p-6 sm:p-12 md:p-16 shadow-xs border border-ink/10 transition-colors"
            x-bind:class="paper === 'white' ? 'bg-white' : 'bg-surface'">

            {{-- Book Header inside reading sheet --}}
            <div class="pb-6 mb-8 border-b border-ink/10 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider mb-1 text-muted">
                        Buku Digital &middot; Halaman {{ $currentPage }} / {{ $totalPages }}
                    </p>
                    <h2 class="text-xl sm:text-2xl font-bold font-sans tracking-tight text-ink">
                        {{ $title }}
                    </h2>
                    @if(isset($book) && $book?->authorsLabel())
                        <p class="text-xs sm:text-sm mt-1 text-muted">
                            {{ $book->authorsLabel() }}
                        </p>
                    @endif
                </div>
                <p class="text-xs text-muted bg-canvas border border-ink/10 rounded-full px-3 py-1 font-semibold">
                    Tips: Blok teks untuk terjemahan &amp; kartu quote
                </p>
            </div>

            {{-- Clean Typeset Paragraphs --}}
            @php
                $rawParagraphs = preg_split('/(\r?\n){2,}/', trim($chunk));
                $cleanParagraphs = [];
                foreach ($rawParagraphs as $p) {
                    $normalized = trim(preg_replace('/\s+/', ' ', $p));
                    if ($normalized !== '') {
                        $cleanParagraphs[] = $normalized;
                    }
                }
            @endphp

            <article class="reader-content min-h-[50vh] select-text leading-relaxed sm:leading-loose text-ink/90"
                x-bind:class="fontFamily === 'sans' ? 'font-sans' : 'font-serif'"
                x-bind:style="'font-size: ' + fontSize + 'px;'"
                x-on:mouseup="handleSelection()"
                x-on:touchend="handleSelection()"
                x-ref="content">
                @if(count($cleanParagraphs) > 0)
                    @foreach ($cleanParagraphs as $paragraph)
                        <p class="mb-6 leading-relaxed">{{ $paragraph }}</p>
                    @endforeach
                @else
                    <div class="whitespace-pre-wrap leading-relaxed">{{ $chunk }}</div>
                @endif
            </article>

            {{-- Reader Pagination Inside Sheet --}}
            @include('reader.partials.navigation')
        </div>
    </main>

    {{-- Reader Footer Note --}}
    <footer class="text-center pb-10 pt-2 text-xs text-muted/70">
        <p>Sumber teks: Project Gutenberg, Wikisource Indonesia, &amp; Koleksi Komunitas RakBuku.</p>
        <p class="mt-0.5">Hak cipta dan atribusi penyedia tetap dilindungi.</p>
    </footer>
</body>
</html>
