@extends('layouts.app')
@section('title', $category->name.' — RakBuku')

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <a href="{{ route('books.index') }}" class="hover:text-grape transition-colors">Katalog</a>
        <span>/</span>
        <span class="text-ink font-semibold">{{ $category->name }}</span>
    </nav>

    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-1">Kategori: {{ $category->name }}</h1>
            @if ($category->description)
                <p class="text-sm text-muted">{{ $category->description }}</p>
            @endif
        </div>
        @auth
            <a href="{{ route('submissions.create') }}"
                class="rounded-full bg-lavender px-4 py-2 text-xs font-bold text-ink hover:opacity-90 transition-opacity">
                + Unggah Buku di Kategori Ini
            </a>
        @endauth
    </div>

    {{-- Local & Community Books in this Category --}}
    @if ($books->isNotEmpty())
        <section class="mb-10">
            <h2 class="text-lg font-extrabold text-ink tracking-tight mb-4">Koleksi Lokal &amp; Komunitas</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
                @foreach ($books as $book)
                    <x-book-card :book="\App\DTOs\BookData::fromLocalBook($book)" />
                @endforeach
            </div>
            <div class="mt-6">{{ $books->links() }}</div>
        </section>
    @endif

    {{-- Live API Books Matching This Category --}}
    <section>
        <div class="mb-4">
            <h2 class="text-lg font-extrabold text-ink tracking-tight">Rekomendasi Katalog Online — {{ $category->name }}</h2>
            <p class="text-xs sm:text-sm text-muted mt-0.5">Buku dari katalog daring yang sesuai dengan topik {{ strtolower($category->name) }}.</p>
        </div>

        @if (! empty($externalBooks))
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 sm:gap-6">
                @foreach ($externalBooks as $extBook)
                    <x-book-card :book="$extBook" />
                @endforeach
            </div>
        @elseif ($books->isEmpty())
            <div class="rounded-2xl bg-surface border border-ink/10 p-10 text-center text-muted">
                <p class="font-bold text-ink">Belum ada buku di kategori ini untuk sementara waktu.</p>
                <p class="text-xs mt-1">Coba cari lewat kolom pencarian atau kontribusikan bacaan lokalmu.</p>
            </div>
        @endif
    </section>
@endsection
