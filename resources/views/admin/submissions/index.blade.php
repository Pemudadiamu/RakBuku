@extends('layouts.app')
@section('title', 'Moderasi Kiriman Buku — Admin RakBuku')

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" class="hover:text-grape transition-colors">Dashboard Admin</a>
        <span>/</span>
        <span class="text-ink font-semibold">Moderasi Kiriman</span>
    </nav>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Moderasi Kiriman Buku Komunitas</h1>
            <p class="text-sm text-muted mt-1">Tinjau berkas unggahan anggota sebelum diterbitkan ke katalog publik.</p>
        </div>

        <span class="rounded-full bg-butter/55 border border-butter px-4 py-1.5 text-xs font-bold text-ink">
            {{ $pendingCount }} menunggu validasi
        </span>
    </div>

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap gap-2 mb-6">
        @foreach ([
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'all' => 'Semua',
        ] as $key => $label)
            <a href="{{ route('admin.submissions.index', ['status' => $key]) }}"
                class="rounded-full px-4 py-1.5 text-xs font-bold border transition-colors {{ $status === $key ? 'bg-lavender text-ink border-lavender' : 'bg-surface text-muted border-ink/15 hover:text-ink' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($submissions->isEmpty())
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-lg mx-auto">
            <p class="font-bold text-ink">Tidak ada kiriman pada tab ini</p>
            <p class="text-xs mt-1">Semua kiriman buku komunitas pada status ini sudah beres ditinjau.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($submissions as $book)
                <article class="rounded-2xl bg-surface border border-ink/10 p-5 shadow-2xs" x-data="{ showReject: false }">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                @if ($book->submission_status === 'approved')
                                    <span class="rounded-full bg-sage/45 border border-sage px-2.5 py-0.5 text-[11px] font-bold text-ink">Disetujui</span>
                                @elseif ($book->submission_status === 'rejected')
                                    <span class="rounded-full bg-coral/40 border border-coral px-2.5 py-0.5 text-[11px] font-bold text-ink">Ditolak</span>
                                @else
                                    <span class="rounded-full bg-butter/55 border border-butter px-2.5 py-0.5 text-[11px] font-bold text-ink">Menunggu Validasi</span>
                                @endif

                                <span class="rounded-full bg-canvas border border-ink/10 px-2.5 py-0.5 text-[11px] font-bold text-muted uppercase">
                                    {{ $book->reading_format ?: 'BERKAS' }}
                                </span>

                                @if ($book->external_source && $book->external_id)
                                    <span class="rounded-full bg-sky/35 border border-sky px-2.5 py-0.5 text-[11px] font-bold text-ink">
                                        Mengisi Katalog: {{ $book->external_source }} #{{ $book->external_id }}
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-lg font-extrabold text-ink">{{ $book->title }}</h2>
                            <p class="text-xs text-muted mt-0.5">
                                Penulis: <strong class="text-ink">{{ $book->authors_label }}</strong>
                                &middot; Pengunggah: <strong class="text-ink">{{ $book->creator?->name ?? 'Anonim' }}</strong>
                                @if ($book->category)
                                    &middot; Kategori: {{ $book->category->name }}
                                @endif
                                &middot; {{ $book->created_at->diffForHumans() }}
                            </p>

                            @if ($book->description)
                                <p class="text-xs sm:text-sm text-ink/85 mt-2 line-clamp-3">{{ $book->description }}</p>
                            @endif

                            @if ($book->rejection_reason)
                                <p class="mt-2 text-xs text-ink bg-coral/20 border border-coral/60 rounded-xl px-3 py-1.5">
                                    <strong>Alasan Penolakan:</strong> {{ $book->rejection_reason }}
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($book->isReadableInSite())
                                <a href="{{ route('reader.local', $book->id) }}" target="_blank"
                                    class="rounded-full bg-canvas border border-ink/15 px-3.5 py-1.5 text-xs font-bold text-ink hover:border-grape">
                                    Pratinjau Isi
                                </a>
                            @endif

                            @if ($book->file_path)
                                <a href="{{ route('books.local.download', $book->id) }}"
                                    class="rounded-full bg-sky/40 border border-sky px-3.5 py-1.5 text-xs font-bold text-ink hover:bg-sky/65">
                                    Unduh Cek
                                </a>
                            @endif

                            @if ($book->submission_status !== 'approved')
                                <form method="POST" action="{{ route('admin.submissions.approve', $book->id) }}">
                                    @csrf
                                    <button type="submit"
                                        class="rounded-full bg-sage px-4 py-1.5 text-xs font-bold text-ink hover:opacity-90 cursor-pointer">
                                        Setujui &amp; Terbitkan
                                    </button>
                                </form>
                            @endif

                            @if ($book->submission_status !== 'rejected')
                                <button type="button" x-on:click="showReject = !showReject"
                                    class="rounded-full bg-coral/40 border border-coral px-3.5 py-1.5 text-xs font-bold text-ink hover:bg-coral/60 cursor-pointer">
                                    Tolak
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Inline Rejection Reason Form --}}
                    <form x-show="showReject" x-cloak method="POST" action="{{ route('admin.submissions.reject', $book->id) }}"
                        class="mt-4 pt-4 border-t border-ink/10 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <label for="reject-{{ $book->id }}" class="sr-only">Catatan alasan penolakan</label>
                        <input id="reject-{{ $book->id }}" type="text" name="rejection_reason" required minlength="5" maxlength="500"
                            placeholder="Tulis alasan penolakan atau catatan revisi untuk pengunggah..."
                            class="flex-1 rounded-xl bg-canvas border border-ink/15 px-3.5 py-2 text-xs text-ink">
                        <button type="submit"
                            class="rounded-full bg-coral px-4 py-2 text-xs font-bold text-ink hover:opacity-90 shrink-0 cursor-pointer">
                            Konfirmasi Tolak
                        </button>
                    </form>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $submissions->links() }}</div>
    @endif
@endsection
