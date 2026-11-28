@extends('layouts.app')
@section('title', 'Jelajah Katalog — RakBuku')

@section('content')
    {{-- Breadcrumb Navigation --}}
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <span class="text-ink font-semibold">Jelajah Katalog</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-2">Jelajah Katalog</h1>
        <p class="text-sm text-muted">Telusuri berbagai kategori atau mulai membaca dari rekomendasi pilihan kami.</p>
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
