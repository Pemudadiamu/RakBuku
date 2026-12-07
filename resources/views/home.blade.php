@extends('layouts.app')
@section('title', 'Beranda — RakBuku')

@section('content')
    {{-- Hero Section --}}
    <section class="mb-12 sm:mb-14 text-center py-10 sm:py-14 px-4 sm:px-8 rounded-3xl bg-surface border border-ink/10 shadow-xs relative overflow-hidden">
        <div class="relative max-w-2xl mx-auto">
            <span class="inline-flex items-center rounded-full bg-lavender/25 text-ink px-3.5 py-1 text-xs font-bold mb-4 border border-lavender/50">
                Perpustakaan Digital Terbuka &amp; Komunitas Baca
            </span>

            <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-ink tracking-tight mb-3">
                Mau baca apa hari ini?
            </h1>
            <p class="text-muted text-base sm:text-lg mb-7 max-w-xl mx-auto leading-relaxed">
                Baca karya klasik dunia, ribuan arsip berbahasa Indonesia, dan kontribusi buku komunitas langsung di layar.
            </p>

            {{-- Main Search Bar --}}
            <form action="{{ route('books.search') }}" method="GET" role="search" class="mx-auto max-w-xl">
                <label class="sr-only" for="home-q">Cari judul buku, penulis, atau topik</label>
                <div class="flex items-center rounded-full bg-canvas border border-ink/15 p-1.5 shadow-sm focus-within:ring-2 focus-within:ring-grape/40 focus-within:border-grape/40 transition-all">
                    <input id="home-q" type="search" name="q" required
                        class="flex-1 bg-transparent border-0 px-4 py-2 text-sm sm:text-base text-ink placeholder:text-muted/60 focus:outline-hidden"
                        placeholder="Cari judul buku, penulis, atau topik...">
                    <button type="submit" class="rounded-full bg-lavender px-6 py-2.5 font-bold text-ink hover:opacity-90 shadow-xs transition-opacity text-sm shrink-0 cursor-pointer">
                        Cari Buku
                    </button>
                </div>
            </form>

            {{-- Quick Keyword Suggestions --}}
            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs text-muted">
                <span class="font-semibold text-ink/70">Coba cari:</span>
                <a href="{{ route('books.search', ['filter' => 'indonesia']) }}" class="font-bold text-grape hover:underline">Buku Indonesia</a>
                <span>&bull;</span>
                <a href="{{ route('books.search', ['q' => 'Pride and Prejudice']) }}" class="hover:text-grape underline decoration-dotted">Pride &amp; Prejudice</a>
                <span>&bull;</span>
                <a href="{{ route('books.search', ['q' => 'Frankenstein']) }}" class="hover:text-grape underline decoration-dotted">Frankenstein</a>
                <span>&bull;</span>
                <a href="{{ route('books.search', ['q' => 'Sherlock Holmes']) }}" class="hover:text-grape underline decoration-dotted">Sherlock Holmes</a>
            </div>
        </div>
    </section>

    {{-- Continue Reading (Authenticated Users with History) --}}
    @auth
        @if ($continue->isNotEmpty())
            <section class="mb-12">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight">Lanjut baca</h2>
                        <p class="text-xs sm:text-sm text-muted mt-0.5">Buku yang terakhir kali kamu buka di rak ini.</p>
                    </div>
                    <a href="{{ route('history.index') }}" class="text-xs sm:text-sm font-bold text-grape hover:underline">
                        Lihat semua riwayat
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach ($continue as $item)
                        @php($display = $item->display)
                        <article class="rounded-2xl bg-surface border border-ink/10 p-4 flex flex-col justify-between hover:shadow-sm transition-shadow">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-sage/30 text-ink border border-sage/50 mb-2">
                                    Posisi tersimpan
                                </span>
                                <h3 class="font-bold text-sm leading-snug line-clamp-2">
                                    <a href="{{ $item->reader_url }}" class="hover:text-grape transition-colors">
                                        {{ $display['title'] }}
                                    </a>
                                </h3>
                                <p class="text-xs text-muted mt-1">Terakhir dibuka {{ $item->last_read_at->diffForHumans() }}</p>
                            </div>

                            <a href="{{ $item->reader_url }}"
                                class="mt-4 inline-flex items-center justify-center rounded-full bg-sage px-4 py-2 text-center text-xs font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                                Lanjutkan membaca
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endauth

    {{-- Section: Indonesian Readable Books --}}
    <section class="mb-12 sm:mb-16">
        <div class="flex items-end justify-between mb-6">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight">Bacaan Bahasa Indonesia</h2>
                    <span class="rounded-full bg-butter/45 border border-butter px-2.5 py-0.5 text-xs font-bold text-ink">
                        Baca di Web
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-muted mt-1">Arsip bacaan berbahasa Indonesia &amp; sastra Nusantara yang bisa langsung dibuka di sini.</p>
            </div>
            <a href="{{ route('books.search', ['filter' => 'indonesia']) }}" class="hidden sm:inline-flex text-xs sm:text-sm font-bold text-grape hover:underline">
                Lihat lainnya
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
            @forelse ($indonesianBooks as $book)
                <x-book-card :book="$book" />
            @empty
                <div class="col-span-full rounded-2xl bg-surface border border-ink/10 p-8 text-center text-muted">
                    <p class="text-sm">Katalog bacaan Indonesia sedang dimuat ulang. Coba muat ulang sebentar lagi, ya.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Section: Public Domain / Readable in-site --}}
    <section class="mb-12 sm:mb-16">
        <div class="flex items-end justify-between mb-6">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight">Klasik Dunia — Bisa Langsung Dibaca</h2>
                    <span class="rounded-full bg-sage/30 border border-sage/60 px-2.5 py-0.5 text-xs font-bold text-ink">
                        Domain Publik
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-muted mt-1">Karya klasik bebas hak cipta dari Project Gutenberg, lengkap dengan terjemahan instan di Reader.</p>
            </div>
            <a href="{{ route('books.search', ['filter' => 'readable']) }}" class="hidden sm:inline-flex text-xs sm:text-sm font-bold text-grape hover:underline">
                Lihat lainnya
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
            @forelse ($readable as $book)
                <x-book-card :book="$book" />
            @empty
                <div class="col-span-full rounded-2xl bg-surface border border-ink/10 p-8 text-center text-muted">
                    <p class="text-sm">Katalog publik saat ini sedang diperbarui. Coba muat ulang sebentar lagi, ya.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Section: Curated Picks --}}
    <section class="mb-12 sm:mb-16">
        <div class="flex items-end justify-between mb-6">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight">Pilihan kurasi minggu ini</h2>
                <p class="text-xs sm:text-sm text-muted mt-1">Buku-buku pilihan beragam genre dari fiksi hingga ilmu pengetahuan.</p>
            </div>
            <a href="{{ route('books.index') }}" class="hidden sm:inline-flex text-xs sm:text-sm font-bold text-grape hover:underline">
                Jelajah katalog
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
            @forelse ($curated as $book)
                <x-book-card :book="$book" />
            @empty
                <div class="col-span-full rounded-2xl bg-surface border border-ink/10 p-8 text-center text-muted">
                    <p class="text-sm">Pilihan kurasi sedang dimuat ulang. Silakan cek kembali sebentar lagi.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Section: Categories, Community Callout & Local Collection --}}
    <section class="mb-8 pt-8 border-t border-ink/10">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight">Kategori &amp; Karya Komunitas</h2>
                <p class="text-xs sm:text-sm text-muted mt-0.5">Telusuri kategori atau ikut berkontribusi mengunggah bacaan lokal.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('community.index') }}"
                    class="rounded-full bg-surface border border-ink/15 px-4 py-2 text-xs font-bold text-ink hover:border-grape hover:text-grape transition-colors">
                    Buka Ruang Komunitas
                </a>
                @auth
                    <a href="{{ route('submissions.create') }}"
                        class="rounded-full bg-lavender px-4 py-2 text-xs font-bold text-ink hover:opacity-90 transition-opacity">
                        + Unggah Karya
                    </a>
                @endauth
            </div>
        </div>

        @if ($categories->isNotEmpty())
            <div class="flex flex-wrap gap-2.5 mb-8">
                @foreach ($categories as $category)
                    <a href="{{ route('categories.show', $category) }}"
                        class="inline-flex items-center gap-2 rounded-full bg-surface border border-ink/10 px-4 py-2 text-sm font-bold text-ink hover:border-grape hover:text-grape transition-all shadow-2xs">
                        <span>{{ $category->name }}</span>
                        @if ($category->local_books_count > 0)
                            <span class="rounded-full bg-lavender/30 text-ink text-xs px-2 py-0.5 font-bold">
                                {{ $category->local_books_count }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        @if ($localBooks->isNotEmpty())
            <h3 class="text-base font-bold text-ink mb-3">Buku lokal &amp; kontribusi komunitas terbaru:</h3>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($localBooks as $local)
                    <li class="rounded-2xl bg-surface border border-ink/10 p-4 flex items-center justify-between gap-4 hover:shadow-xs transition-shadow">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-lavender/30 text-ink border border-lavender/50">
                                    {{ strtoupper($local->reading_format ?: 'Lokal') }}
                                </span>
                                @if ($local->creator)
                                    <span class="text-[11px] text-muted truncate">oleh {{ $local->creator->name }}</span>
                                @endif
                            </div>
                            <h4 class="font-bold text-sm text-ink truncate">
                                <a href="{{ route('books.local.show', $local) }}" class="hover:text-grape transition-colors">
                                    {{ $local->title }}
                                </a>
                            </h4>
                            <p class="text-xs text-muted truncate mt-0.5">{{ $local->authors_label }}</p>
                        </div>
                        <a href="{{ route('books.local.show', $local) }}" class="shrink-0 rounded-full bg-canvas border border-ink/10 px-3.5 py-1.5 text-xs font-bold text-ink hover:bg-lavender hover:border-transparent transition-colors">
                            Detail
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
