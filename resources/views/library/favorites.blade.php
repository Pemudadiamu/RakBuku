@extends('layouts.app')
@section('title', 'Buku Favorit — RakBuku')

@section('content')
    {{-- Breadcrumb Navigation --}}
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <a href="{{ route('library.index') }}" class="hover:text-grape transition-colors">Rak bukumu</a>
        <span>/</span>
        <span class="text-ink font-semibold">Favorit</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-1">Buku Favorit</h1>
        <p class="text-sm text-muted">Daftar buku yang sudah kamu simpan untuk dibaca kembali.</p>
    </div>

    @if ($favorites->isEmpty())
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-md mx-auto">
            <p class="font-bold text-ink text-base">Belum ada buku favorit</p>
            <p class="text-xs sm:text-sm text-muted mt-1">Buka detail buku yang kamu suka, lalu klik tombol "Simpan ke Favorit".</p>
            <a href="{{ route('books.index') }}" class="inline-flex items-center mt-4 rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                Cari Buku Favoritmu
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($favorites as $favorite)
                @php($display = $favorite->display)
                <div class="rounded-2xl bg-surface border border-ink/10 p-4 flex gap-4 hover:shadow-xs transition-shadow">
                    {{-- Cover Thumbnail --}}
                    <div class="w-16 h-24 shrink-0 rounded-xl bg-canvas border border-ink/10 overflow-hidden flex items-center justify-center">
                        @if ($display['cover'])
                            <img src="{{ $display['cover'] }}" alt="" class="w-full h-full object-cover">
                        @else
                            <span class="text-xs font-bold text-muted/60 text-center px-1">{{ mb_substr($display['title'], 0, 15) }}</span>
                        @endif
                    </div>

                    {{-- Info & Action --}}
                    <div class="min-w-0 flex-1 flex flex-col justify-between py-0.5">
                        <div>
                            <h3 class="font-bold text-sm text-ink truncate">
                                <a href="{{ $display['detail_url'] }}" class="hover:text-grape transition-colors">
                                    {{ $display['title'] }}
                                </a>
                            </h3>
                            <p class="text-xs text-muted truncate mt-0.5">{{ $display['authors'] }}</p>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-ink/5 mt-2">
                            <a href="{{ $display['detail_url'] }}" class="rounded-full bg-canvas border border-ink/10 px-3 py-1 text-xs font-bold text-ink hover:bg-lavender transition-colors">
                                Lihat
                            </a>

                            <form method="POST" action="{{ route('favorites.destroy', $favorite) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus dari favorit"
                                    class="rounded-full px-2.5 py-1 text-xs font-bold text-muted hover:text-coral hover:bg-coral/10 transition-colors">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">{{ $favorites->links() }}</div>
    @endif
@endsection
