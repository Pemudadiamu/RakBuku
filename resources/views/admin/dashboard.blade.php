@extends('layouts.app')
@section('title', 'Dashboard Admin — RakBuku')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Dashboard Admin</h1>
            <p class="text-sm text-muted mt-1">Ringkasan katalog lokal, moderasi kiriman komunitas, dan aktivitas pengguna.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.submissions.index') }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-butter/55 border border-butter px-4 py-2 text-xs sm:text-sm font-bold text-ink hover:bg-butter/80 transition-colors">
                <span>Moderasi Kiriman</span>
                @if ($stats['pending'] > 0)
                    <span class="rounded-full bg-coral px-2 py-0.5 text-[10px] font-extrabold text-ink">{{ $stats['pending'] }}</span>
                @endif
            </a>
            <a href="{{ route('admin.badges.index') }}"
                class="rounded-full bg-sky/45 border border-sky px-4 py-2 text-xs sm:text-sm font-bold text-ink hover:bg-sky/70 transition-colors">
                Lencana Khusus
            </a>
            <a href="{{ route('admin.books.create') }}"
                class="rounded-full bg-lavender px-4 py-2 text-xs sm:text-sm font-bold text-ink hover:opacity-90">
                + Buku Lokal
            </a>
            <a href="{{ route('admin.categories.create') }}"
                class="rounded-full bg-sage px-4 py-2 text-xs sm:text-sm font-bold text-ink hover:opacity-90">
                + Kategori
            </a>
        </div>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mb-10">
        @foreach ([
            'Menunggu' => $stats['pending'],
            'Buku Lokal' => $stats['books'],
            'Terbit' => $stats['published'],
            'Kategori' => $stats['categories'],
            'Pengguna' => $stats['users'],
            'Diskusi' => $stats['community'],
            'Favorit' => $stats['favorites'],
        ] as $label => $value)
            <div class="rounded-2xl bg-surface border border-ink/10 p-4 text-center shadow-2xs">
                <p class="text-2xl font-extrabold text-grape">{{ $value }}</p>
                <p class="text-xs text-muted mt-0.5 font-semibold">{{ $label }}</p>
            </div>
        @endforeach
    </div>

    {{-- Pending Submissions Queue Preview --}}
    @if ($pendingSubmissions->isNotEmpty())
        <section class="mb-10">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-extrabold text-ink">Antrean Validasi Kiriman User</h2>
                <a href="{{ route('admin.submissions.index') }}" class="text-xs font-bold text-grape hover:underline">
                    Kelola semua antrean
                </a>
            </div>
            <ul class="space-y-2.5">
                @foreach ($pendingSubmissions as $sub)
                    <li class="rounded-2xl bg-surface border border-butter/70 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-bold text-sm text-ink block truncate">{{ $sub->title }}</span>
                            <span class="text-xs text-muted">
                                oleh {{ $sub->creator?->name ?? 'Member' }} &middot; {{ strtoupper($sub->reading_format ?: 'BERKAS') }} &middot; {{ $sub->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('admin.submissions.index') }}" class="rounded-full bg-lavender px-3.5 py-1.5 text-xs font-bold text-ink hover:opacity-90">
                                Tinjau
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Recent Local Books --}}
    <section>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-lg font-extrabold text-ink">Buku Lokal Terbaru</h2>
            <div class="flex gap-3 text-xs font-bold">
                <a href="{{ route('admin.books.index') }}" class="text-grape hover:underline">Kelola Buku</a>
                <a href="{{ route('admin.categories.index') }}" class="text-grape hover:underline">Kelola Kategori</a>
            </div>
        </div>
        <ul class="space-y-2">
            @forelse ($recentBooks as $book)
                <li class="rounded-2xl bg-surface border border-ink/10 p-3.5 flex items-center justify-between gap-3">
                    <span class="font-bold text-sm text-ink truncate">
                        {{ $book->title }}
                        <span class="text-xs font-normal text-muted">
                            &middot; {{ $book->category?->name ?? 'Tanpa kategori' }}
                            &middot; {{ $book->submission_status === 'pending' ? 'menunggu validasi' : ($book->is_published ? 'terbit' : 'draf') }}
                        </span>
                    </span>
                    <a href="{{ route('admin.books.edit', $book) }}" class="text-xs font-bold text-grape hover:underline shrink-0">Edit</a>
                </li>
            @empty
                <li class="rounded-2xl bg-surface border border-ink/10 p-6 text-center text-muted text-sm">Belum ada buku lokal.</li>
            @endforelse
        </ul>
    </section>
@endsection
