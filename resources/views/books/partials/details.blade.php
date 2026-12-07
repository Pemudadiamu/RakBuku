{{-- Book Details Partial --}}
<div>
    {{-- Provider & Availability Badges --}}
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-canvas border border-ink/10 text-grape">
            {{ match ($book->source) {
                'gutendex' => 'Project Gutenberg',
                'archive' => 'Internet Archive',
                'wikisource' => 'Wikisource Bahasa Indonesia',
                default => 'Google Books / Open Library',
            } }}
        </span>

        @if ($book->availability === 'read_now' || (isset($communityContribution) && $communityContribution))
            <span class="inline-flex items-center rounded-full bg-sage/35 text-ink border border-sage/60 px-3 py-1 text-xs font-bold">
                Bisa Dibaca di Web
            </span>
        @elseif ($book->availability === 'preview')
            <span class="inline-flex items-center rounded-full bg-butter/40 text-ink border border-butter/70 px-3 py-1 text-xs font-bold">
                Pratinjau Terbatas
            </span>
        @else
            <span class="inline-flex items-center rounded-full bg-sky/30 text-ink border border-sky/60 px-3 py-1 text-xs font-bold">
                Terbuka untuk Kontribusi Bacaan
            </span>
        @endif

        @if (isset($avgRating) && $avgRating !== null)
            <span class="inline-flex items-center rounded-full bg-butter/50 text-ink border border-butter px-3 py-1 text-xs font-bold">
                Rating {{ number_format($avgRating, 1) }} / 5
            </span>
        @endif
    </div>

    {{-- Approved Community Contribution Credit --}}
    @if (isset($communityContribution) && $communityContribution)
        <div class="mb-5 rounded-2xl bg-sage/25 border border-sage/70 p-4 text-xs sm:text-sm text-ink flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span>Naskah bacaan buku ini dilengkapi oleh <strong>{{ $communityContribution->creator?->name ?? 'Komunitas' }}</strong> dan telah divalidasi Admin.</span>
                <x-user-badge :user="$communityContribution->creator" />
            </div>
            <a href="{{ route('reader.local', $communityContribution->id) }}" class="rounded-full bg-sage px-3.5 py-1 text-xs font-bold text-ink hover:opacity-90">
                Buka Bacaan
            </a>
        </div>
    @endif

    {{-- Title and Authors --}}
    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-ink tracking-tight mb-2 leading-tight">
        {{ $book->title }}
    </h1>
    <p class="text-base sm:text-lg text-muted font-medium mb-6">
        <span>{{ $book->authorsLabel() }}</span>
    </p>

    {{-- Metadata Chips Grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-8">
        @if ($book->publisher)
            <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Penerbit</span>
                <span class="font-bold text-sm text-ink truncate block" title="{{ $book->publisher }}">{{ $book->publisher }}</span>
            </div>
        @endif

        @if ($book->publishedDate)
            <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Tahun Terbit</span>
                <span class="font-bold text-sm text-ink">{{ $book->publishedDate }}</span>
            </div>
        @endif

        @if ($book->language)
            <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Bahasa</span>
                <span class="font-bold text-sm text-ink uppercase">{{ $book->language }}</span>
            </div>
        @endif

        @if ($book->pageCount)
            <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Halaman</span>
                <span class="font-bold text-sm text-ink">{{ $book->pageCount }} hlm</span>
            </div>
        @endif

        @if ($book->isbn)
            <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">ISBN</span>
                <span class="font-bold text-sm text-ink font-mono">{{ $book->isbn }}</span>
            </div>
        @endif

        <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
            <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Akses Baca</span>
            <span class="font-bold text-sm text-ink">
                @if ($book->availability === 'read_now' || (isset($communityContribution) && $communityContribution))
                    Online Langsung
                @elseif ($book->availability === 'preview')
                    Pratinjau
                @else
                    Katalog / Kontribusi
                @endif
            </span>
        </div>
    </div>

    {{-- Subject / Category Tags --}}
    @if (!empty($book->categories))
        <div class="mb-8">
            <h2 class="text-xs font-bold text-muted uppercase tracking-wider mb-2.5">Topik &amp; Kategori</h2>
            <div class="flex flex-wrap gap-2">
                @foreach (array_slice($book->categories, 0, 8) as $subject)
                    <a href="{{ route('books.search', ['q' => $subject]) }}"
                        class="rounded-full bg-lavender/25 border border-lavender/40 px-3 py-1 text-xs font-bold text-ink hover:bg-lavender/50 transition-colors">
                        {{ $subject }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Synopsis / Description --}}
    <div class="border-t border-ink/10 pt-6">
        <h2 class="text-lg font-extrabold text-ink mb-3 tracking-tight">Sinopsis</h2>
        @if ($book->description)
            <div class="text-ink/90 leading-relaxed text-sm sm:text-base space-y-3 max-w-none">
                {!! nl2br(e(strip_tags($book->description))) !!}
            </div>
        @else
            <div class="rounded-2xl bg-canvas/50 border border-ink/10 p-5 text-sm text-muted">
                <p>Belum ada ringkasan sinopsis untuk buku ini dari penyedia katalog.</p>
                @if($book->availability === 'read_now')
                    <p class="mt-1 font-semibold text-grape">Kamu bisa langsung membuka dan membaca seluruh isi bukunya melalui tombol "Baca Sekarang".</p>
                @else
                    <p class="mt-1 font-semibold text-grape">Punya naskah bebas hak cipta untuk buku ini? Kamu bisa mengirimkannya lewat tombol "Kontribusikan Naskah Bacaan" untuk divalidasi Admin.</p>
                @endif
            </div>
        @endif
    </div>
</div>
