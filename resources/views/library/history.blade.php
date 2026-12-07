@extends('layouts.app')
@section('title', 'Riwayat Baca — RakBuku')

@section('content')
    {{-- Breadcrumb Navigation --}}
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <a href="{{ route('library.index') }}" class="hover:text-grape transition-colors">Rak bukumu</a>
        <span>/</span>
        <span class="text-ink font-semibold">Riwayat baca</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-1">Riwayat Baca</h1>
        <p class="text-sm text-muted">Aktivitas dan jejak posisi membaca e-book kamu.</p>
    </div>

    @if ($history->isEmpty())
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-md mx-auto">
            <p class="font-bold text-ink text-base">Belum ada riwayat baca</p>
            <p class="text-xs sm:text-sm text-muted mt-1">Mulai membaca salah satu buku, posisimu akan otomatis tercatat dan tersimpan di sini.</p>
            <a href="{{ route('books.index') }}" class="inline-flex items-center mt-4 rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                Mulai Membaca
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($history as $item)
                @php($display = $item->display)
                <div class="rounded-2xl bg-surface border border-ink/10 p-4.5 flex items-center justify-between gap-4 hover:shadow-xs transition-shadow">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky/25 text-ink border border-sky/50">
                                {{ match ($item->source) {
                                    'local' => 'Buku Lokal',
                                    'archive' => 'Internet Archive',
                                    'wikisource' => 'Wikisource ID',
                                    'google_books' => 'Google Books',
                                    default => 'Gutenberg',
                                } }}
                            </span>
                            <span class="text-xs text-muted">
                                Terakhir dibaca {{ $item->last_read_at->translatedFormat('d M Y, H:i') }}
                            </span>
                        </div>
                        <h3 class="font-bold text-sm text-ink truncate">{{ $display['title'] }}</h3>
                    </div>

                    <a href="{{ $item->reader_url }}"
                        class="shrink-0 inline-flex items-center rounded-full bg-lavender px-4 py-2 text-xs font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                        Buka Lagi
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mt-8">{{ $history->links() }}</div>
    @endif
@endsection
