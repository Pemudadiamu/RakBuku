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

    @if ($book->submission_status === 'pending')
        <div role="status" class="mb-6 rounded-2xl bg-butter/40 border border-butter px-4 py-3 text-sm text-ink">
            <strong>Status: Menunggu Validasi Admin.</strong> Buku ini hanya terlihat oleh pengunggah dan Admin sampai disetujui.
        </div>
    @elseif ($book->submission_status === 'rejected')
        <div role="alert" class="mb-6 rounded-2xl bg-coral/30 border border-coral px-4 py-3 text-sm text-ink">
            <strong>Status: Perlu Revisi / Ditolak Admin.</strong>
            @if ($book->rejection_reason)
                <p class="mt-1">Catatan Admin: {{ $book->rejection_reason }}</p>
            @endif
        </div>
    @endif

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
                @if ($book->isReadableInSite())
                    <a href="{{ route('reader.local', $book->id) }}"
                        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
                        Baca Sekarang
                    </a>
                @endif

                @if ($book->file_path && (($book->isPubliclyVisible() && $book->rights_confirmed_at) || (auth()->check() && (auth()->user()->is_admin || auth()->id() === $book->created_by))))
                    <a href="{{ route('books.local.download', $book->id) }}"
                        class="inline-flex items-center justify-center w-full rounded-full bg-sky/45 border border-sky px-5 py-2.5 text-center font-bold text-ink hover:bg-sky/70 shadow-2xs transition-all text-sm">
                        Unduh Berkas
                    </a>
                @endif

                {{-- Favorite Button for Local Book --}}
                @auth
                    @php($fav = auth()->user()->favorites->firstWhere(fn ($f) => $f->source === 'local' && $f->local_book_id === $book->id))
                    @if ($fav)
                        <form method="POST" action="{{ route('favorites.destroy', $fav) }}" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-full rounded-full bg-coral/35 border border-coral px-5 py-2.5 font-bold text-ink hover:bg-coral/55 transition-colors text-sm cursor-pointer">
                                Hapus dari Favorit
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('favorites.store') }}" class="w-full">
                            @csrf
                            <input type="hidden" name="source" value="local">
                            <input type="hidden" name="local_book_id" value="{{ $book->id }}">
                            <button type="submit" class="inline-flex items-center justify-center w-full rounded-full bg-lavender px-5 py-2.5 font-bold text-ink hover:opacity-90 shadow-2xs transition-all text-sm cursor-pointer">
                                Simpan ke Favorit
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center w-full rounded-full bg-surface border border-ink/15 px-5 py-2.5 text-center font-bold text-ink hover:bg-canvas transition-colors text-sm">
                        Masuk untuk Favorit
                    </a>
                @endauth
            </div>
        </div>

        {{-- Right: Book Metadata & Synopsis --}}
        <div class="rounded-3xl bg-surface border border-ink/10 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-lavender/30 border border-lavender/50 text-ink">
                    Koleksi Lokal &amp; Komunitas
                </span>
                <span class="inline-flex items-center rounded-full bg-sage/35 text-ink border border-sage/60 px-3 py-1 text-xs font-bold">
                    {{ strtoupper($book->reading_format ?: 'Buku') }}
                </span>
                @if (isset($avgRating) && $avgRating !== null)
                    <span class="inline-flex items-center rounded-full bg-butter/50 text-ink border border-butter px-3 py-1 text-xs font-bold">
                        Rating {{ number_format($avgRating, 1) }} / 5
                    </span>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-ink tracking-tight mb-2 leading-tight">
                {{ $book->title }}
            </h1>
            <p class="text-base sm:text-lg text-muted font-medium mb-4">
                <span>{{ $book->authors_label }}</span>
            </p>

            @if ($book->creator)
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted mb-6">
                    <span>Diunggah oleh <strong class="text-ink">{{ $book->creator->name }}</strong></span>
                    <x-user-badge :user="$book->creator" />
                </div>
            @endif

            {{-- Metadata Chips Grid --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-8">
                @if ($book->category)
                    <div class="rounded-2xl bg-canvas/60 border border-ink/10 p-3">
                        <span class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-0.5">Kategori</span>
                        <a href="{{ route('categories.show', $book->category) }}" class="font-bold text-sm text-grape hover:underline truncate block">
                            {{ $book->category->name }}
                        </a>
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

    {{-- Ratings, Reviews & Linked Community Discussions --}}
    @include('books.partials.reviews', [
        'source' => 'local',
        'localBookId' => $book->id,
        'bookTitle' => $book->title,
        'bookCover' => $book->cover_path ? asset('storage/'.$book->cover_path) : null,
        'reviews' => $reviews ?? collect(),
        'avgRating' => $avgRating ?? null,
        'relatedPosts' => $relatedPosts ?? collect(),
    ])
@endsection
