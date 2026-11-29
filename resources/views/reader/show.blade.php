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
<body class="min-h-screen transition-colors duration-200 antialiased font-sans"
    x-data="reader({{ $offset }}, {{ $totalLength }}, {{ $chunkSize }})"
    x-bind:class="dark ? 'bg-night text-night-ink' : 'bg-canvas text-ink'"
    x-init="restoreProgress()">

    {{-- Sticky Reader Controls Bar --}}
    <header class="sticky top-0 z-30 border-b backdrop-blur-md transition-colors"
        x-bind:class="dark ? 'bg-night/95 border-white/10' : 'bg-surface/90 border-ink/10'">
        <div class="max-w-4xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
            {{-- Back Button (Clean text, no symbols) --}}
            <a href="{{ url()->previous() ?: route('home') }}"
                class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-bold transition-all shrink-0"
                x-bind:class="dark ? 'text-night-ink/80 hover:text-night-ink hover:bg-white/10' : 'text-muted hover:text-ink hover:bg-canvas'">
                Kembali
            </a>

            {{-- Truncated Title --}}
            <h1 class="truncate text-xs sm:text-sm font-bold text-center px-2 flex-1"
                x-bind:class="dark ? 'text-night-ink' : 'text-ink'">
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
                <div class="flex items-center rounded-full border p-0.5"
                    x-bind:class="dark ? 'border-white/15 bg-white/5' : 'border-ink/10 bg-canvas'">
                    <button type="button" x-on:click="smaller()" aria-label="Perkecil huruf"
                        class="w-7 h-7 rounded-full grid place-items-center text-xs font-bold hover:opacity-80 transition-opacity cursor-pointer"
                        x-bind:class="dark ? 'text-night-ink' : 'text-ink'">
                        A-
                    </button>
                    <button type="button" x-on:click="bigger()" aria-label="Perbesar huruf"
                        class="w-7 h-7 rounded-full grid place-items-center text-xs font-bold hover:opacity-80 transition-opacity cursor-pointer"
                        x-bind:class="dark ? 'text-night-ink' : 'text-ink'">
                        A+
                    </button>
                </div>

                {{-- Dark / Light Theme Toggle (Clean explicit text, no empty circle symbol) --}}
                <button type="button" x-on:click="dark = !dark"
                    class="rounded-full border px-3 py-1.5 text-xs font-bold transition-all shadow-2xs cursor-pointer"
                    x-bind:class="dark ? 'border-white/20 bg-white/10 text-night-ink hover:bg-white/20' : 'border-ink/10 bg-canvas text-ink hover:bg-surface'">
                    <span x-text="dark ? 'Mode Terang' : 'Mode Gelap'">Mode Gelap</span>
                </button>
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
        <div class="rounded-3xl p-6 sm:p-12 md:p-16 transition-colors shadow-xs border"
            x-bind:class="dark ? 'bg-white/5 border-white/10' : 'bg-surface border-ink/10'">
            
            {{-- Book Header inside reading sheet --}}
            <div class="pb-6 mb-8 border-b transition-colors"
                x-bind:class="dark ? 'border-white/10' : 'border-ink/10'">
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1"
                    x-bind:class="dark ? 'text-night-ink/60' : 'text-muted'">
                    Buku Digital
                </p>
                <h2 class="text-xl sm:text-2xl font-bold font-sans tracking-tight"
                    x-bind:class="dark ? 'text-night-ink' : 'text-ink'">
                    {{ $title }}
                </h2>
                @if(isset($book) && $book?->authorsLabel())
                    <p class="text-xs sm:text-sm mt-1"
                        x-bind:class="dark ? 'text-night-ink/70' : 'text-muted'">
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

            <article class="reader-content min-h-[50vh] select-text font-serif leading-relaxed sm:leading-loose"
                x-bind:class="dark ? 'text-night-ink/90' : 'text-ink/90'"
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
    <footer class="text-center pb-10 pt-2 text-xs transition-colors"
        x-bind:class="dark ? 'text-night-ink/40' : 'text-muted/70'">
        <p>Sumber teks: Project Gutenberg / Koleksi Perpustakaan Lokal.</p>
        <p class="mt-0.5">Hak cipta dan atribusi penyedia tetap dilindungi.</p>
    </footer>
</body>
</html>
