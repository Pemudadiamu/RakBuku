@extends('layouts.app')
@section('title', 'Rak Bukumu — RakBuku')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-1">Rak Bukumu</h1>
        <p class="text-sm text-muted">Koleksi pribadi, riwayat baca, dan penanda buku yang kamu simpan.</p>
    </div>

    {{-- Quick Tabs Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-10">
        <a href="{{ route('favorites.index') }}"
            class="group rounded-2xl bg-surface border border-coral/30 hover:border-coral p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Buku Favorit</h2>
                <p class="text-xs text-muted">Koleksi tersimpan</p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>

        <a href="{{ route('bookmarks.index') }}"
            class="group rounded-2xl bg-surface border border-butter/40 hover:border-butter p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Bookmark</h2>
                <p class="text-xs text-muted">Penanda halaman</p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>

        <a href="{{ route('history.index') }}"
            class="group rounded-2xl bg-surface border border-sky/40 hover:border-sky p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Riwayat Baca</h2>
                <p class="text-xs text-muted">Aktivitas terakhir</p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>
    </div>

    {{-- Continue Reading Section --}}
    @if ($continue->isNotEmpty())
        <div class="mb-10">
            <h2 class="text-lg font-extrabold text-ink tracking-tight mb-4">
                Lanjut Baca
            </h2>
            <ul class="grid sm:grid-cols-2 gap-4">
                @foreach ($continue as $item)
                    @php($display = $item->display)
                    <li class="rounded-2xl bg-surface border border-ink/10 p-4.5 flex items-center justify-between gap-4 hover:shadow-xs transition-shadow">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-ink truncate">
                                <a href="{{ $item->reader_url }}?offset={{ $item->progress }}" class="hover:text-grape transition-colors">
                                    {{ $display['title'] }}
                                </a>
                            </h3>
                            <p class="text-xs text-muted mt-1">Terakhir dibuka {{ $item->last_read_at->diffForHumans() }}</p>
                        </div>
                        <a href="{{ $item->reader_url }}?offset={{ $item->progress }}"
                            class="shrink-0 inline-flex items-center rounded-full bg-sage px-4 py-2 text-xs font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                            Lanjut
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="rounded-3xl bg-surface border border-ink/10 p-10 text-center mb-10 max-w-md mx-auto">
            <p class="font-bold text-ink text-base">Rak bukumu masih kosong</p>
            <p class="text-xs sm:text-sm text-muted mt-1">Cari dan buka buku pertamamu untuk mulai mencatat riwayat membaca.</p>
            <a href="{{ route('books.index') }}" class="inline-flex items-center mt-4 rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                Jelajah Katalog
            </a>
        </div>
    @endif

    {{-- Recent Favorites --}}
    @if ($recentFavorites->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-extrabold text-ink tracking-tight">
                    Favorit Terbaru
                </h2>
                <a href="{{ route('favorites.index') }}" class="text-xs font-bold text-grape hover:underline">
                    Semua favorit
                </a>
            </div>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($recentFavorites as $favorite)
                    @php($display = $favorite->display)
                    <li class="rounded-2xl bg-surface border border-ink/10 p-4 flex items-center justify-between gap-3 hover:shadow-xs transition-shadow">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-ink truncate">
                                <a href="{{ $display['detail_url'] }}" class="hover:text-grape transition-colors">
                                    {{ $display['title'] }}
                                </a>
                            </h3>
                            <p class="text-xs text-muted truncate mt-0.5">{{ $display['authors'] }}</p>
                        </div>
                        <a href="{{ $display['detail_url'] }}" class="shrink-0 rounded-full bg-canvas border border-ink/10 px-3 py-1.5 text-xs font-bold text-ink hover:bg-lavender transition-colors">
                            Buka
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
