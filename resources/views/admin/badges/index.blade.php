@extends('layouts.app')
@section('title', 'Kelola Lencana Khusus — Admin RakBuku')

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-grape transition-colors">Dashboard Admin</a>
        <span>/</span>
        <span class="text-ink font-semibold">Lencana Khusus</span>
    </nav>

    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Kelola Lencana Khusus</h1>
        <p class="text-sm text-muted mt-1">
            Berikan atau cabut lencana eksklusif (seperti <strong>Kurator Resmi</strong>, <strong>Penulis Terverifikasi</strong>, <strong>Pembaca VIP</strong>, atau <strong>Perintis RakBuku</strong>). Akun Admin otomatis memiliki lencana resmi <strong>Admin</strong>.
        </p>
    </div>

    {{-- Special Badge Legend --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-8">
        @foreach ($specialBadges as $meta)
            <div class="rounded-2xl bg-surface border border-ink/10 p-4">
                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold text-ink {{ $meta['bg'] }} mb-2">
                    {{ $meta['name'] }}
                </span>
                <p class="text-xs text-muted leading-relaxed">{{ $meta['description'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Users List --}}
    <div class="space-y-3">
        @foreach ($users as $member)
            @php($ownedKeys = $member->badges->pluck('badge_key')->all())
            <article class="rounded-2xl bg-surface border border-ink/10 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-2xs">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-bold text-sm sm:text-base text-ink">{{ $member->name }}</h2>
                        <x-user-badge :user="$member" />
                    </div>
                    <p class="text-xs text-muted mt-0.5">{{ $member->email }}</p>

                    {{-- Owned special badges with revoke button --}}
                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                        @if ($member->is_admin)
                            <span class="inline-flex items-center rounded-full bg-butter border border-grape/40 px-2.5 py-0.5 text-[11px] font-bold text-ink">
                                Admin (Otomatis)
                            </span>
                        @endif

                        @foreach ($specialBadges as $key => $meta)
                            @if (in_array($key, $ownedKeys, true))
                                <form method="POST" action="{{ route('admin.badges.revoke') }}" class="inline-flex">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                                    <input type="hidden" name="badge_key" value="{{ $key }}">
                                    <button type="submit" title="Klik untuk mencabut lencana ini"
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold text-ink hover:opacity-80 cursor-pointer {{ $meta['bg'] }}">
                                        <span>{{ $meta['name'] }}</span>
                                        <span class="text-grape">&times;</span>
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Grant Special Badge Form --}}
                <form method="POST" action="{{ route('admin.badges.grant') }}" class="flex flex-wrap items-center gap-2 shrink-0">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                    <label for="badge-select-{{ $member->id }}" class="sr-only">Pilih lencana khusus</label>
                    <select id="badge-select-{{ $member->id }}" name="badge_key"
                        class="rounded-full bg-canvas border border-ink/15 px-3.5 py-1.5 text-xs font-bold text-ink">
                        @foreach ($specialBadges as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['name'] }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="rounded-full bg-lavender px-4 py-1.5 text-xs font-bold text-ink hover:opacity-90 cursor-pointer">
                        + Berikan
                    </button>
                </form>
            </article>
        @endforeach
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
@endsection
