@extends('layouts.app')
@section('title', 'Notifikasi — RakBuku')

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <nav class="mb-3 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
                <span>/</span>
                <span class="text-ink font-semibold">Notifikasi</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Notifikasi</h1>
            <p class="text-sm text-muted mt-1">Kabar terbaru soal validasi karya, lencana baru, dan interaksi komunitasmu.</p>
        </div>

        @if ($notifications->isNotEmpty())
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button type="submit"
                    class="rounded-full bg-surface border border-ink/15 px-4 py-2 text-xs font-bold text-ink hover:border-grape transition-colors cursor-pointer">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-lg mx-auto">
            <p class="font-bold text-ink text-base">Belum ada notifikasi</p>
            <p class="text-xs sm:text-sm mt-1">Notifikasi akan muncul saat karyamu divalidasi Admin, lencana baru terbuka, atau ada balasan di Komunitas.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($notifications as $notif)
                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                    @csrf
                    <button type="submit"
                        class="w-full text-left rounded-2xl border p-4 sm:p-5 flex items-start justify-between gap-4 transition-all cursor-pointer {{ $notif->read_at === null ? 'bg-surface border-lavender shadow-2xs' : 'bg-surface/65 border-ink/10 hover:bg-surface' }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                @if ($notif->read_at === null)
                                    <span class="rounded-full bg-lavender px-2 py-0.5 text-[10px] font-bold text-ink">Baru</span>
                                @endif
                                <span class="font-bold text-sm text-ink">{{ $notif->title }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-muted leading-relaxed">{{ $notif->message }}</p>
                            <p class="text-[11px] text-muted/80 mt-1.5">{{ $notif->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="shrink-0 text-xs font-bold text-grape">Buka</span>
                    </button>
                </form>
            @endforeach
        </div>

        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
@endsection
