@extends('layouts.app')
@section('title', $book->title.' — RakBuku')

@section('content')
    {{-- Breadcrumb Navigation --}}
    <nav class="mb-6 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <a href="{{ route('books.index') }}" class="hover:text-grape transition-colors">Katalog</a>
        <span>/</span>
        <span class="text-ink font-semibold truncate max-w-[200px] sm:max-w-md">{{ $book->title }}</span>
    </nav>

    <div class="grid md:grid-cols-[260px_1fr] lg:grid-cols-[280px_1fr] gap-8 lg:gap-12 items-start">
        {{-- Left: Cover & Action Buttons --}}
        <div class="flex flex-col gap-4">
            <div class="aspect-[2/3] w-full rounded-2xl bg-surface border border-ink/10 shadow-sm overflow-hidden flex items-center justify-center relative">
                @if ($book->cover_path)
                    <img src="{{ asset('storage/'.$book->cover_path) }}" alt="Sampul {{ $book->title }}" class="w-full h-full object-cover">
                @else
                    <div class="flex flex-col items-center justify-center p-6 text-center text-muted">
                        <span class="text-xs font-bold text-ink/70 px-2 line-clamp-3 leading-snug">{{ $book->title }}</span>
                    </div>
                @endif
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-col gap-2.5">
                @if ($book->reading_format === 'txt' && $book->file_path)
                    <a href="{{ route('reader.local', $book->id) }}"
                        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
                        Baca Sekarang
                    </a>
                @endif

                @if ($book->file_path && $book->is_published && $book->rights_confirmed_at)
                    <a href="{{ route('admin.books.file', $book) }}"
                        class="inline-flex items-center justify-center w-full rounded-full bg-sky px-5 py-2.5 text-center font-bold text-ink hover:opacity-90 shadow-2xs transition-all text-sm">
                        Unduh Berkas
                    </a>
                @endif
            </div>
        </div>

        {{-- Right: Book Metadata & Synopsis --}}
        <div class="rounded-3xl bg-surface border border-ink/10 p-6 sm:p-8 shadow-xs">
            <div class="flex items-center gap-2 mb-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-lavender/30 border border-lavender/40 text-grape">
                    Koleksi Perpustakaan Lokal
                </span>
                <span class="inline-flex items-center rounded-full bg-sage/35 text-ink border border-sage/60 px-3 py-1 text-xs font-bold">
                    {{ strtoupper($book->reading_format ?: 'Buku') }}
                </span>
            </div>

            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-ink tracking-tight mb-2 leading-tight">
                {{ $book->title }}
            </h1>
            <p class="text-base sm:text-lg text-muted font-medium mb-6">
                <span>{{ $book->authors_label }}</span>
            </p>

            {{-- Metadata Chips Grid --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-8">
                @if ($book->category)
                    <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                        <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Kategori</span>
                        <span class="font-bold text-sm text-ink truncate block">{{ $book->category->name }}</span>
                    </div>
                @endif

                @if ($book->language)
                    <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                        <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Bahasa</span>
                        <span class="font-bold text-sm text-ink uppercase">{{ $book->language }}</span>
                    </div>
                @endif

                @if ($book->published_at)
                    <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                        <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Tahun Terbit</span>
                        <span class="font-bold text-sm text-ink">{{ $book->published_at->translatedFormat('d F Y') }}</span>
                    </div>
                @endif
            </div>

            {{-- Synopsis --}}
            <div class="border-t border-ink/10 pt-6">
                <h2 class="text-lg font-extrabold text-ink mb-3 tracking-tight">Sinopsis</h2>
                @if ($book->description)
                    <div class="text-ink/90 leading-relaxed text-sm sm:text-base space-y-3 max-w-none">
                        {!! nl2br(e($book->description)) !!}
                    </div>
                @else
                    <div class="rounded-2xl bg-canvas/50 border border-ink/10 p-5 text-sm text-muted">
                        <p>Belum ada ringkasan sinopsis untuk buku lokal ini.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
