@extends('layouts.app')
@section('title', $q ? "Hasil pencarian: {$q} — RakBuku" : 'Cari Buku — RakBuku')

@section('content')
    <div class="mb-8">
        {{-- Breadcrumb Navigation --}}
        <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
            <span>/</span>
            <span class="text-ink font-semibold">Pencarian</span>
        </nav>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-4">
            Hasil Pencarian
        </h1>

        <form action="{{ route('books.search') }}" method="GET" role="search" class="max-w-xl mb-4">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <label class="sr-only" for="search-input">Kata kunci pencarian</label>
            <div class="flex items-center rounded-full bg-surface border border-ink/15 p-1 shadow-sm focus-within:ring-2 focus-within:ring-grape/40 focus-within:border-grape/40 transition-all">
                <input id="search-input" type="search" name="q" value="{{ $q }}"
                    class="flex-1 bg-transparent border-0 px-4 py-2 text-sm text-ink placeholder:text-muted/60 focus:outline-hidden"
                    placeholder="Judul buku, penulis, atau topik...">
                <button type="submit" class="rounded-full bg-lavender px-5 py-2 font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity text-sm shrink-0 cursor-pointer">
                    Cari Lagi
                </button>
            </div>
        </form>

        {{-- Filter Tabs --}}
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter hasil pencarian">
            @foreach ([
                'all' => 'Semua Katalog',
                'indonesia' => 'Buku Indonesia',
                'readable' => 'Bisa Dibaca Langsung',
                'local' => 'Karya Lokal & Komunitas',
            ] as $key => $label)
                <a href="{{ route('books.search', array_filter(['q' => $q ?: null, 'filter' => $key === 'all' ? null : $key])) }}"
                    class="inline-flex items-center rounded-full px-4 py-1.5 text-xs font-bold border transition-all {{ $filter === $key ? 'bg-lavender text-ink border-lavender shadow-2xs' : 'bg-surface text-muted border-ink/15 hover:text-ink hover:border-grape' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    @if ($results === null)
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-lg mx-auto">
            <p class="font-bold text-ink text-base">Ketik kata kunci atau pilih tab filter di atas</p>
            <p class="text-xs sm:text-sm mt-1">Kami mencarikan dari katalog Bahasa Indonesia, Project Gutenberg, Google Books, dan karya lokal komunitas.</p>
        </div>
    @elseif ($results['failed'] && count($results['items']) === 0)
        <div role="alert" class="rounded-2xl bg-coral/20 border border-coral/60 p-6 text-sm text-ink mb-6 text-center shadow-xs max-w-lg mx-auto">
            <strong class="font-bold text-base block mb-1">Waduh, katalognya lagi susah dihubungi</strong>
            <p class="text-muted text-xs sm:text-sm">Server katalog eksternal sedang mengalami gangguan sementara. Coba cari lagi sebentar lagi ya.</p>
        </div>
    @elseif (count($results['items']) === 0)
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-lg mx-auto">
            <p class="font-bold text-ink text-base">
                Belum ada hasil{{ $q ? ' untuk “'.$q.'”' : '' }}
            </p>
            <p class="text-xs sm:text-sm mt-1">Coba kata kunci lebih umum, ganti tab filter, atau ajukan request buku di Ruang Komunitas.</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <a href="{{ route('community.index', ['topic' => 'tanya']) }}"
                    class="rounded-full bg-lavender px-4 py-2 text-xs font-bold text-ink hover:opacity-90">
                    Request di Komunitas
                </a>
                @auth
                    <a href="{{ route('submissions.create', ['title' => $q]) }}"
                        class="rounded-full bg-surface border border-ink/15 px-4 py-2 text-xs font-bold text-ink hover:border-grape">
                        Unggah Karyamu
                    </a>
                @endauth
            </div>
        </div>
    @else
        @if ($fallback)
            <div role="status" class="rounded-2xl bg-butter/30 border border-butter/70 p-4 text-sm text-ink mb-6 shadow-xs">
                <strong class="font-bold block">Pencarian spesifik Gutenberg sedang melambat.</strong>
                <span class="text-ink/80 text-xs sm:text-sm">Buku yang tampil di bawah ini mencakup rekomendasi judul terpopuler yang tersedia untuk dibaca langsung.</span>
            </div>
        @endif

        <div class="flex items-center justify-between mb-4">
            <p class="text-xs sm:text-sm text-muted">
                Menampilkan <span class="font-bold text-ink">{{ count($results['items']) }}</span> buku{{ $q ? ' untuk “'.$q.'”' : '' }}
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
            @foreach ($results['items'] as $book)
                <x-book-card :book="$book" />
            @endforeach
        </div>

        {{-- Pagination Navigation --}}
        <nav class="mt-12 flex gap-3 justify-center items-center" aria-label="Navigasi halaman hasil">
            @if ($page > 1)
                <a href="{{ route('books.search', array_filter(['q' => $q ?: null, 'filter' => $filter === 'all' ? null : $filter, 'page' => $page - 1])) }}"
                    class="inline-flex items-center rounded-full bg-surface border border-ink/15 px-5 py-2 text-xs sm:text-sm font-bold text-ink hover:bg-canvas transition-colors shadow-2xs">
                    Sebelumnya
                </a>
            @endif

            <span class="text-xs font-bold text-muted px-2">Halaman {{ $page }}</span>

            @if ($results['hasMore'])
                <a href="{{ route('books.search', array_filter(['q' => $q ?: null, 'filter' => $filter === 'all' ? null : $filter, 'page' => $page + 1])) }}"
                    class="inline-flex items-center rounded-full bg-lavender px-5 py-2 text-xs sm:text-sm font-bold text-ink hover:opacity-90 transition-opacity shadow-xs">
                    Berikutnya
                </a>
            @endif
        </nav>
    @endif
@endsection
