@extends('layouts.app')
@section('title', 'Unggah & Kontribusi Karya — RakBuku')

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('library.index') }}" class="hover:text-grape transition-colors">Rak Bukumu</a>
        <span>/</span>
        <span class="text-ink font-semibold">Kontribusi Karya</span>
    </nav>

    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Kontribusi &amp; Unggahan Karyamu</h1>
            <p class="text-sm text-muted mt-1">Pantau status validasi Admin untuk setiap karya atau naskah buku yang kamu kirimkan.</p>
        </div>

        <a href="{{ route('submissions.create') }}"
            class="rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-xs transition-opacity">
            + Unggah Karya Baru
        </a>
    </div>

    @if ($submissions->isEmpty())
        <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center max-w-lg mx-auto">
            <p class="font-bold text-ink text-base">Belum ada karya yang kamu unggah</p>
            <p class="text-xs sm:text-sm text-muted mt-1">Bagikan tulisanmu, modul belajar, atau lengkapi naskah bebas hak cipta untuk membuka lencana <strong>Kontributor Karya</strong>.</p>
            <a href="{{ route('submissions.create') }}"
                class="inline-flex items-center mt-5 rounded-full bg-lavender px-5 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90">
                Mulai Unggah Karya
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($submissions as $book)
                <article class="rounded-2xl bg-surface border border-ink/10 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            @if ($book->submission_status === 'approved')
                                <span class="rounded-full bg-sage/45 border border-sage px-3 py-0.5 text-[11px] font-bold text-ink">
                                    Terbit (Disetujui Admin)
                                </span>
                            @elseif ($book->submission_status === 'rejected')
                                <span class="rounded-full bg-coral/40 border border-coral px-3 py-0.5 text-[11px] font-bold text-ink">
                                    Perlu Revisi / Ditolak
                                </span>
                            @else
                                <span class="rounded-full bg-butter/55 border border-butter px-3 py-0.5 text-[11px] font-bold text-ink">
                                    Menunggu Validasi Admin
                                </span>
                            @endif

                            <span class="rounded-full bg-canvas border border-ink/10 px-2.5 py-0.5 text-[11px] font-bold text-muted uppercase">
                                {{ $book->reading_format ?: 'BERKAS' }}
                            </span>

                            @if ($book->external_source && $book->external_id)
                                <span class="rounded-full bg-sky/35 border border-sky px-2.5 py-0.5 text-[11px] font-bold text-ink">
                                    Melengkapi Katalog
                                </span>
                            @endif
                        </div>

                        <h2 class="font-bold text-base text-ink truncate">
                            <a href="{{ route('books.local.show', $book) }}" class="hover:text-grape transition-colors">
                                {{ $book->title }}
                            </a>
                        </h2>
                        <p class="text-xs text-muted mt-0.5">
                            {{ $book->authors_label }}
                            @if ($book->category)
                                &middot; {{ $book->category->name }}
                            @endif
                            &middot; Dikirim {{ $book->created_at->diffForHumans() }}
                        </p>

                        @if ($book->submission_status === 'rejected' && $book->rejection_reason)
                            <div class="mt-2.5 rounded-xl bg-coral/20 border border-coral/60 px-3.5 py-2 text-xs text-ink">
                                <strong>Catatan Admin:</strong> {{ $book->rejection_reason }}
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('books.local.show', $book) }}"
                            class="rounded-full bg-canvas border border-ink/15 px-4 py-2 text-xs font-bold text-ink hover:bg-lavender transition-colors">
                            Lihat
                        </a>
                        @if ($book->submission_status !== 'approved')
                            <form method="POST" action="{{ route('submissions.destroy', $book->id) }}" onsubmit="return confirm('Batalkan dan hapus kiriman ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-full bg-coral/30 border border-coral/70 px-3.5 py-2 text-xs font-bold text-ink hover:bg-coral/50 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $submissions->links() }}</div>
    @endif
@endsection
