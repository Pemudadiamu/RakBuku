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
    <header class="sticky top-0 z-30 border-b backdrop-blur-md bg-surface/90 border-ink/10">
        <div class="max-w-4xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
            {{-- Back Button (Clean text, no symbols) --}}
            <a href="{{ $backUrl ?? route('home') }}"
                class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-bold text-muted hover:text-ink hover:bg-canvas transition-all shrink-0">
                Kembali
            </a>

            {{-- Truncated Title --}}
            <h1 class="truncate text-xs sm:text-sm font-bold text-center px-2 flex-1 text-ink">
                {{ $title }}
            </h1>

            {{-- Reader Actions (Clean text, no redundant symbols) --}}
            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <button type="button" x-on:click="bookmark()"
                        title="Simpan Bookmark di Posisi Ini"
                        class="hidden sm:inline-flex items-center rounded-full bg-butter/40 border border-butter/70 px-3 py-1.5 text-xs font-bold text-ink hover:bg-butter/60 transition-colors cursor-pointer">
                        Bookmark
                    </button>

                    <button type="button" x-on:click="saveProgress()"
                        title="Simpan Posisi Baca Terakhir"
                        class="inline-flex items-center rounded-full bg-sage/40 border border-sage/70 px-3 py-1.5 text-xs font-bold text-ink hover:bg-sage/60 transition-colors cursor-pointer">
                        <span class="hidden sm:inline">Simpan Posisi</span>
                        <span class="sm:hidden">Simpan</span>
                    </button>
                @endauth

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

    {{-- Main Reader Article Content in Book Page Container --}}
    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
        <div class="rounded-3xl p-6 sm:p-12 md:p-16 shadow-xs border bg-surface border-ink/10">
            
            {{-- Book Header inside reading sheet --}}
            <div class="pb-6 mb-8 border-b border-ink/10">
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1 text-muted">
                    Buku Digital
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

            {{-- Clean Typeset Paragraphs --}}
            @php
                // Clean Gutenberg ASCII formatting:
                // Split paragraphs by 2 or more linebreaks
                $rawParagraphs = preg_split('/(\r?\n){2,}/', trim($chunk));
                $cleanParagraphs = [];
                foreach ($rawParagraphs as $p) {
                    // Normalize soft 72-char linebreaks into single spaces
                    $normalized = trim(preg_replace('/\s+/', ' ', $p));
                    if ($normalized !== '') {
                        $cleanParagraphs[] = $normalized;
                    }
                }
            @endphp

            <article class="reader-content min-h-[50vh] select-text font-serif leading-relaxed sm:leading-loose text-ink/90"
                x-bind:style="'font-size: ' + fontSize + 'px;'"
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
        <p>Sumber teks: Project Gutenberg / Koleksi Perpustakaan Lokal.</p>
        <p class="mt-0.5">Hak cipta dan atribusi penyedia tetap dilindungi.</p>
    </footer>
</body>
</html>
