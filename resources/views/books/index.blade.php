@extends('layouts.app')
@section('title', 'Jelajah Katalog — RakBuku')

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <span class="text-ink font-semibold">Jelajah Katalog</span>
    </nav>

    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-2">Jelajah Katalog</h1>
            <p class="text-sm text-muted">Telusuri kategori, koleksi bahasa Indonesia, karya komunitas, dan rekomendasi pilihan kami.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('books.search', ['filter' => 'indonesia']) }}"
                class="rounded-full bg-butter/45 border border-butter px-4 py-2 text-xs font-bold text-ink hover:bg-butter/70 transition-colors">
                Buku Indonesia
            </a>
            <a href="{{ route('books.search', ['filter' => 'local']) }}"
                class="rounded-full bg-surface border border-ink/15 px-4 py-2 text-xs font-bold text-ink hover:border-grape transition-colors">
                Karya Komunitas
            </a>
        </div>
    </div>

    @if ($categories->isNotEmpty())
        <div class="mb-10">
            <h2 class="text-xs font-bold text-muted uppercase tracking-wider mb-3">Kategori Tersedia</h2>
            <div class="flex flex-wrap gap-2.5">
                @foreach ($categories as $category)
                    <a href="{{ route('categories.show', $category) }}"
                        class="inline-flex items-center gap-2 rounded-full bg-surface border border-ink/10 px-4 py-2 text-sm font-bold text-ink hover:border-grape hover:text-grape transition-all shadow-2xs">
                        <span>{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if (! empty($indonesianBooks))
        <div class="mb-12">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-extrabold text-ink tracking-tight">Bacaan Bahasa Indonesia</h2>
                    <p class="text-xs sm:text-sm text-muted mt-0.5">Arsip dan sastra Indonesia yang bisa langsung dibaca di sini.</p>
                </div>
                <a href="{{ route('books.search', ['filter' => 'indonesia']) }}" class="text-xs font-bold text-grape hover:underline">
                    Lihat lainnya
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
                @foreach ($indonesianBooks as $book)
                    <x-book-card :book="$book" />
                @endforeach
            </div>
        </div>
    @endif

    @if (isset($localBooks) && $localBooks->isNotEmpty())
        <div class="mb-12">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-extrabold text-ink tracking-tight">Karya Lokal &amp; Kontribusi Komunitas</h2>
                    <p class="text-xs sm:text-sm text-muted mt-0.5">Buku lokal yang telah lolos validasi Admin.</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
                @foreach ($localBooks as $local)
                    <x-book-card :book="\App\DTOs\BookData::fromLocalBook($local)" />
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-xl font-extrabold text-ink tracking-tight">Rekomendasi Pilihan</h2>
                <p class="text-xs sm:text-sm text-muted mt-0.5">Mulai dengan salah satu buku terpopuler ini.</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
            @forelse ($suggestions as $book)
                <x-book-card :book="$book" />
            @empty
                <div class="col-span-full rounded-2xl bg-surface border border-ink/10 p-8 text-center text-muted">
                    <p class="text-sm">Rekomendasi katalog sedang dimuat ulang. Coba muat ulang sebentar lagi ya.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
