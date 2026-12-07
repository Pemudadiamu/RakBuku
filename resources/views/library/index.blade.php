@extends('layouts.app')
@section('title', 'Rak Bukumu — RakBuku')

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-1">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Rak Bukumu</h1>
                <x-user-badge :user="auth()->user()" />
            </div>
            <p class="text-sm text-muted">Koleksi pribadi, riwayat baca, karya kontribusi, dan koleksi lencana pembacamu.</p>
        </div>

        <a href="{{ route('submissions.create') }}"
            class="rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-xs transition-opacity">
            + Unggah Karya
        </a>
    </div>

    {{-- Quick Tabs Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
        <a href="{{ route('favorites.index') }}"
            class="group rounded-2xl bg-surface border border-coral/40 hover:border-coral p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Buku Favorit</h2>
                <p class="text-xs text-muted">Koleksi tersimpan</p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>

        <a href="{{ route('bookmarks.index') }}"
            class="group rounded-2xl bg-surface border border-butter/50 hover:border-butter p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Bookmark</h2>
                <p class="text-xs text-muted">Penanda halaman</p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>

        <a href="{{ route('history.index') }}"
            class="group rounded-2xl bg-surface border border-sky/50 hover:border-sky p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Riwayat Baca</h2>
                <p class="text-xs text-muted">Aktivitas terakhir</p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>

        <a href="{{ route('submissions.index') }}"
            class="group rounded-2xl bg-surface border border-sage/50 hover:border-sage p-5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div>
                <h2 class="font-bold text-sm text-ink group-hover:text-grape transition-colors">Kontribusi Karya</h2>
                <p class="text-xs text-muted">
                    {{ $submissionsCount }} unggahan{{ $pendingSubmissionsCount > 0 ? ' · '.$pendingSubmissionsCount.' menunggu' : '' }}
                </p>
            </div>
            <span class="text-xs font-bold text-muted group-hover:text-grape transition-colors">Buka</span>
        </a>
    </div>

    {{-- Badge Showcase Section (Split into Special & Activity Badges) --}}
    @php
        $specialList = array_filter($badges, fn ($b) => ! empty($b['special']));
        $activityList = array_filter($badges, fn ($b) => empty($b['special']));
    @endphp
    <section id="lencana" class="mb-10 rounded-3xl bg-surface border border-ink/10 p-6 shadow-2xs space-y-6">
        <div>
            <h2 class="text-lg font-extrabold text-ink tracking-tight">Koleksi Lencana Pembacamu</h2>
            <p class="text-xs sm:text-sm text-muted mt-0.5">
                Lencana terbuka otomatis dari aktivitasmu atau diberikan khusus oleh Admin. Pilih lencana yang sudah terbuka untuk ditampilkan di sebelah namamu.
            </p>
        </div>

        {{-- Special / Exclusive Badges --}}
        <div>
            <h3 class="text-xs font-extrabold text-grape uppercase tracking-wider mb-3">Lencana Khusus &amp; Eksklusif</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($specialList as $badge)
                    <div class="rounded-2xl border p-4 flex flex-col justify-between gap-3 {{ $badge['unlocked'] ? 'bg-canvas/65 border-lavender' : 'bg-canvas/25 border-ink/10 opacity-60' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold text-ink {{ $badge['bg'] }}">
                                    {{ $badge['name'] }}
                                </span>
                                <span class="text-[11px] font-bold {{ $badge['unlocked'] ? 'text-grape' : 'text-muted' }}">
                                    {{ $badge['unlocked'] ? 'Dimiliki' : 'Eksklusif' }}
                                </span>
                            </div>
                            <p class="text-xs text-muted leading-relaxed">{{ $badge['description'] }}</p>
                        </div>

                        @if ($badge['unlocked'])
                            @if ($primaryBadge && $primaryBadge['key'] === $badge['key'])
                                <span class="text-[11px] font-bold text-ink">Dipajang di Komunitas</span>
                            @else
                                <form method="POST" action="{{ route('badges.feature') }}">
                                    @csrf
                                    <input type="hidden" name="badge_key" value="{{ $badge['key'] }}">
                                    <button type="submit" class="text-xs font-bold text-grape hover:underline cursor-pointer">
                                        Jadikan Lencana Utama
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Activity / Milestone Badges --}}
        <div>
            <h3 class="text-xs font-extrabold text-muted uppercase tracking-wider mb-3">Lencana Aktivitas Membaca &amp; Komunitas</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($activityList as $badge)
                    <div class="rounded-2xl border p-4 flex flex-col justify-between gap-3 {{ $badge['unlocked'] ? 'bg-canvas/55 border-ink/15' : 'bg-canvas/25 border-ink/10 opacity-60' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold text-ink {{ $badge['bg'] }}">
                                    {{ $badge['name'] }}
                                </span>
                                <span class="text-[11px] font-bold {{ $badge['unlocked'] ? 'text-grape' : 'text-muted' }}">
                                    {{ $badge['unlocked'] ? 'Terbuka' : 'Terkunci' }}
                                </span>
                            </div>
                            <p class="text-xs text-muted leading-relaxed">{{ $badge['description'] }}</p>
                        </div>

                        @if ($badge['unlocked'])
                            @if ($primaryBadge && $primaryBadge['key'] === $badge['key'])
                                <span class="text-[11px] font-bold text-ink">Dipajang di Komunitas</span>
                            @else
                                <form method="POST" action="{{ route('badges.feature') }}">
                                    @csrf
                                    <input type="hidden" name="badge_key" value="{{ $badge['key'] }}">
                                    <button type="submit" class="text-xs font-bold text-grape hover:underline cursor-pointer">
                                        Jadikan Lencana Utama
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Continue Reading Section --}}
    @if ($continue->isNotEmpty())
        <div class="mb-10">
            <h2 class="text-lg font-extrabold text-ink tracking-tight mb-4">Lanjut Baca</h2>
            <ul class="grid sm:grid-cols-2 gap-4">
                @foreach ($continue as $item)
                    @php($display = $item->display)
                    <li class="rounded-2xl bg-surface border border-ink/10 p-4.5 flex items-center justify-between gap-4 hover:shadow-xs transition-shadow">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-ink truncate">
                                <a href="{{ $item->reader_url }}" class="hover:text-grape transition-colors">
                                    {{ $display['title'] }}
                                </a>
                            </h3>
                            <p class="text-xs text-muted mt-1">Terakhir dibuka {{ $item->last_read_at->diffForHumans() }}</p>
                        </div>
                        <a href="{{ $item->reader_url }}"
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
            <p class="text-xs sm:text-sm text-muted mt-1">Cari dan buka buku pertamamu untuk mulai mencatat riwayat membaca dan membuka lencana.</p>
            <a href="{{ route('books.index') }}" class="inline-flex items-center mt-4 rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity">
                Jelajah Katalog
            </a>
        </div>
    @endif

    {{-- Recent Favorites --}}
    @if ($recentFavorites->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-extrabold text-ink tracking-tight">Favorit Terbaru</h2>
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
