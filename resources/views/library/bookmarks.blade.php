@extends('layouts.app')
@section('title', 'Bookmark Membaca — RakBuku')

@section('content')
    {{-- Breadcrumb Navigation --}}
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <a href="{{ route('library.index') }}" class="hover:text-grape transition-colors">Rak bukumu</a>
        <span>/</span>
        <span class="text-ink font-semibold">Bookmark</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-1">Bookmark Membaca</h1>
        <p class="text-sm text-muted">Penanda posisi bacaan penting yang kamu simpan.</p>
    </div>

    @if ($bookmarks->isEmpty())
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-md mx-auto">
            <p class="font-bold text-ink text-base">Belum ada bookmark tersimpan</p>
            <p class="text-xs sm:text-sm text-muted mt-1">Saat membaca e-book, klik tombol "Bookmark" di bagian atas untuk menyimpan penanda di sini.</p>
            <a href="{{ route('home') }}" class="inline-flex items-center mt-4 rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                Cari Bacaan
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($bookmarks as $bookmark)
                <div class="rounded-2xl bg-surface border border-ink/10 p-4.5 flex items-center justify-between gap-4 hover:shadow-xs transition-shadow">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-butter/30 text-ink border border-butter/60">
                                Bookmark
                            </span>
                            <span class="text-xs text-muted">
                                Posisi karakter {{ number_format((int)$bookmark->location, 0, ',', '.') }} &bull; {{ $bookmark->created_at->translatedFormat('d M Y, H:i') }}
                            </span>
                        </div>
                        <h3 class="font-bold text-sm text-ink truncate">
                            @if ($bookmark->localBook)
                                {{ $bookmark->localBook->title }}
                            @else
                                {{ match ($bookmark->source) {
                                    'wikisource' => 'Wikisource ID (ID: '.$bookmark->external_id.')',
                                    'archive' => 'Internet Archive (ID: '.$bookmark->external_id.')',
                                    'google_books' => 'Google Books (ID: '.$bookmark->external_id.')',
                                    default => 'Buku Gutenberg (ID: '.$bookmark->external_id.')',
                                } }}
                            @endif
                        </h3>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ $bookmark->reader_url }}"
                            class="inline-flex items-center rounded-full bg-sage px-4 py-2 text-xs font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                            Buka
                        </a>

                        <form method="POST" action="{{ route('bookmarks.destroy', $bookmark) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus bookmark"
                                class="rounded-full px-3 py-1.5 text-xs font-bold text-muted hover:text-coral hover:bg-coral/10 transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">{{ $bookmarks->links() }}</div>
    @endif
@endsection
