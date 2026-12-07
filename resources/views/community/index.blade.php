@extends('layouts.app')
@section('title', 'Komunitas Pembaca — RakBuku')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <nav class="mb-3 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
                <span>/</span>
                <span class="text-ink font-semibold">Komunitas</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Ruang Komunitas Pembaca</h1>
            <p class="text-sm text-muted mt-1">Nimbrung ngobrol santai bareng semua pembaca, atau ajukan pertanyaan buku untuk dijawab komunitas.</p>
        </div>

        @auth
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('community.index', ['tab' => 'nimbrung']) }}#form-nimbrung"
                    class="rounded-full bg-surface border border-ink/15 px-4 py-2 text-xs sm:text-sm font-bold text-ink hover:border-grape transition-colors">
                    Nimbrung Chat
                </a>
                <a href="{{ route('community.index', ['tab' => 'pertanyaan']) }}#buat-topik"
                    class="rounded-full bg-lavender px-5 py-2 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-xs transition-opacity">
                    + Ajukan Pertanyaan / Topik
                </a>
            </div>
        @endauth
    </div>

    {{-- Primary Mode Tabs: Campuran | Ruang Nimbrung | Diskusi Pertanyaan (Q&A) --}}
    <div class="flex flex-wrap items-center gap-2 mb-6 pb-4 border-b border-ink/10" role="tablist" aria-label="Mode ruang komunitas">
        <a href="{{ route('community.index') }}"
            class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-bold border transition-all {{ $tab === 'semua' ? 'bg-lavender text-ink border-lavender shadow-2xs' : 'bg-surface text-muted border-ink/15 hover:text-ink' }}">
            <span>Semua (Campuran)</span>
        </a>

        <a href="{{ route('community.index', ['tab' => 'nimbrung']) }}"
            class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-bold border transition-all {{ $tab === 'nimbrung' ? 'bg-lavender text-ink border-lavender shadow-2xs' : 'bg-surface text-muted border-ink/15 hover:text-ink' }}">
            <span>Ruang Nimbrung</span>
            <span class="rounded-full bg-sage/45 px-2 py-0.5 text-[10px] font-extrabold text-ink">Bebas</span>
        </a>

        <a href="{{ route('community.index', ['tab' => 'pertanyaan']) }}"
            class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-bold border transition-all {{ $tab === 'pertanyaan' ? 'bg-lavender text-ink border-lavender shadow-2xs' : 'bg-surface text-muted border-ink/15 hover:text-ink' }}">
            <span>Diskusi Pertanyaan (Q&amp;A)</span>
            @if ($unansweredCount > 0)
                <span class="rounded-full bg-butter/70 px-2 py-0.5 text-[10px] font-extrabold text-ink">{{ $unansweredCount }}</span>
            @endif
        </a>
    </div>

    {{-- ================================================================== --}}
    {{-- SECTION 1: OPEN LOUNGE (RUANG NIMBRUNG — SEMUA BISA NGOBROL)        --}}
    {{-- ================================================================== --}}
    @if ($tab === 'semua' || $tab === 'nimbrung')
        <section class="mb-10 rounded-3xl bg-surface border border-ink/10 p-5 sm:p-6 shadow-xs" id="ruang-nimbrung">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-extrabold text-ink tracking-tight">Ruang Nimbrung (Obrolan Bebas)</h2>
                        <span class="rounded-full bg-sage/35 border border-sage/60 px-2.5 py-0.5 text-[11px] font-bold text-ink">
                            Semua Bisa Gabung
                        </span>
                    </div>
                    <p class="text-xs text-muted mt-0.5">Obrolan santai campuran untuk menyapa pembaca lain, tanya cepat, atau bahas buku yang sedang kamu baca.</p>
                </div>

                @if ($tab === 'semua')
                    <a href="{{ route('community.index', ['tab' => 'nimbrung']) }}" class="text-xs font-bold text-grape hover:underline">
                        Buka layar penuh
                    </a>
                @endif
            </div>

            {{-- Lounge Messages Stream --}}
            <div class="rounded-2xl bg-canvas/70 border border-ink/10 p-4 {{ $tab === 'nimbrung' ? 'max-h-[520px]' : 'max-h-72' }} overflow-y-auto space-y-2.5 mb-4">
                @forelse ($loungeMessages as $msg)
                    <div class="rounded-xl bg-surface border border-ink/10 px-3.5 py-2.5 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="font-bold text-xs text-ink">{{ $msg->user?->name ?? 'Pembaca' }}</span>
                                <x-user-badge :user="$msg->user" />
                                <span class="text-[10px] text-muted">{{ $msg->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-ink/90 leading-snug break-words">{{ $msg->body }}</p>
                        </div>

                        @if (auth()->check() && (auth()->user()->is_admin || auth()->id() === $msg->user_id))
                            <form method="POST" action="{{ route('community.lounge.destroy', $msg) }}" class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] font-bold text-muted hover:text-grape cursor-pointer">Hapus</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-center text-xs sm:text-sm text-muted py-6">
                        Ruang nimbrung masih sepi. Mulai sapa pembaca lain dengan pesan pertamamu di bawah!
                    </p>
                @endforelse
            </div>

            {{-- Quick Chat Input --}}
            @auth
                <form id="form-nimbrung" method="POST" action="{{ route('community.lounge.store') }}" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <label for="lounge-body" class="sr-only">Tulis pesan nimbrung</label>
                    <input id="lounge-body" type="text" name="body" required maxlength="600"
                        placeholder="Nimbrung ngobrol di sini sebagai {{ auth()->user()->name }}..."
                        class="flex-1 rounded-full bg-canvas border border-ink/15 px-4 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:bg-surface">
                    <button type="submit"
                        class="rounded-full bg-lavender px-6 py-2.5 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity shrink-0 cursor-pointer">
                        Kirim Pesan
                    </button>
                </form>
            @else
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted bg-canvas/60 border border-ink/10 rounded-xl px-4 py-3">
                    <span>Masuk dulu supaya bisa ikut nimbrung ngobrol di sini.</span>
                    <a href="{{ route('login') }}" class="rounded-full bg-lavender px-3.5 py-1.5 font-bold text-ink">Masuk</a>
                </div>
            @endauth
        </section>
    @endif

    {{-- ================================================================== --}}
    {{-- SECTION 2: FORUM TOPICS & Q&A DISCUSSIONS                          --}}
    {{-- ================================================================== --}}
    @if ($tab !== 'nimbrung')
        {{-- Sub-filters & Search --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div class="flex flex-wrap gap-2">
                @if ($tab === 'semua')
                    <a href="{{ route('community.index', array_filter(['q' => $q ?: null])) }}"
                        class="rounded-full px-3.5 py-1.5 text-xs font-bold border transition-colors {{ $topic === 'all' ? 'bg-lavender text-ink border-lavender' : 'bg-surface text-muted border-ink/15 hover:text-ink' }}">
                        Semua Topik
                    </a>
                    @foreach ($topics as $key => $label)
                        <a href="{{ route('community.index', array_filter(['topic' => $key, 'q' => $q ?: null])) }}"
                            class="rounded-full px-3.5 py-1.5 text-xs font-bold border transition-colors {{ $topic === $key ? 'bg-lavender text-ink border-lavender' : 'bg-surface text-muted border-ink/15 hover:text-ink' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                @else
                    <p class="text-sm font-bold text-ink">
                        Tanya-Jawab Pembaca &mdash; penanya atau Admin bisa menandai balasan terbaik sebagai <span class="text-grape">Jawaban Terbaik</span>.
                    </p>
                @endif
            </div>

            <form action="{{ route('community.index') }}" method="GET" class="flex items-center gap-2">
                @if ($tab !== 'semua')
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif
                @if ($topic !== 'all' && $tab === 'semua')
                    <input type="hidden" name="topic" value="{{ $topic }}">
                @endif
                <label for="comm-q" class="sr-only">Cari diskusi</label>
                <input id="comm-q" type="search" name="q" value="{{ $q }}" placeholder="Cari pertanyaan atau buku..."
                    class="rounded-full bg-surface border border-ink/15 px-4 py-1.5 text-xs text-ink placeholder:text-muted/60 w-48 sm:w-60">
                <button type="submit" class="rounded-full bg-surface border border-ink/15 px-3.5 py-1.5 text-xs font-bold text-ink hover:bg-canvas cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        {{-- Composer Form (Question or Topic) --}}
        <section id="buat-topik" class="mb-8">
            @auth
                <form method="POST" action="{{ route('community.store') }}" class="rounded-3xl bg-surface border border-ink/10 p-5 sm:p-6 shadow-xs">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-extrabold text-sm text-ink">
                                {{ $tab === 'pertanyaan' ? 'Ajukan Pertanyaan Baru' : 'Buat Topik / Pertanyaan' }} sebagai {{ auth()->user()->name }}
                            </span>
                            <x-user-badge :user="auth()->user()" />
                        </div>
                    </div>

                    @if (! empty($prefillBook['book_title']))
                        <div class="mb-4 rounded-2xl bg-canvas border border-lavender/60 p-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-grape block">Menautkan Buku</span>
                                <p class="text-sm font-bold text-ink truncate">{{ $prefillBook['book_title'] }}</p>
                            </div>
                            <input type="hidden" name="book_source" value="{{ $prefillBook['book_source'] }}">
                            <input type="hidden" name="book_external_id" value="{{ $prefillBook['book_external_id'] }}">
                            <input type="hidden" name="local_book_id" value="{{ $prefillBook['local_book_id'] }}">
                            <input type="hidden" name="book_title" value="{{ $prefillBook['book_title'] }}">
                            <input type="hidden" name="book_cover" value="{{ $prefillBook['book_cover'] }}">
                            <a href="{{ route('community.index') }}" class="text-xs font-bold text-muted hover:text-ink shrink-0">Lepas</a>
                        </div>
                    @endif

                    <div class="grid sm:grid-cols-[200px_1fr] gap-3 mb-3">
                        <div>
                            <label for="post-topic" class="sr-only">Jenis diskusi</label>
                            <select id="post-topic" name="topic"
                                class="w-full rounded-xl bg-canvas border border-ink/15 px-3 py-2.5 text-sm font-bold text-ink">
                                @foreach ($topics as $key => $label)
                                    <option value="{{ $key }}" @selected(old('topic', $tab === 'pertanyaan' ? 'tanya' : ($topic === 'all' ? 'diskusi' : $topic)) === $key)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="post-title" class="sr-only">Judul topik atau pertanyaan</label>
                            <input id="post-title" type="text" name="title" value="{{ old('title') }}" required maxlength="180"
                                placeholder="{{ $tab === 'pertanyaan' ? 'Tulis pertanyaanmu secara singkat (misal: Ada buku sejarah Nusantara yang ringan?)' : 'Judul singkat topik atau pertanyaanmu...' }}"
                                class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:bg-surface">
                        </div>
                    </div>

                    @if (empty($prefillBook['book_title']))
                        <div class="mb-3">
                            <label for="post-book-title" class="sr-only">Nama buku yang dibahas (opsional)</label>
                            <input id="post-book-title" type="text" name="book_title" value="{{ old('book_title') }}" maxlength="255"
                                placeholder="Judul buku yang terkait (opsional)..."
                                class="w-full rounded-xl bg-canvas/70 border border-ink/10 px-3.5 py-2 text-xs text-ink placeholder:text-muted/60 focus:bg-surface">
                        </div>
                    @endif

                    <label for="post-body" class="sr-only">Detail tulisan atau pertanyaan</label>
                    <textarea id="post-body" name="body" rows="3" required maxlength="3000"
                        placeholder="{{ $tab === 'pertanyaan' ? 'Jelaskan detail pertanyaanmu supaya pembaca lain mudah membantu...' : 'Tulis pendapat, rekomendasi, pertanyaan, atau kutipan buku di sini...' }}"
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:bg-surface">{{ old('body') }}</textarea>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-muted cursor-pointer">
                            <input type="checkbox" name="is_spoiler" value="1" class="rounded border-ink/20" @checked(old('is_spoiler'))>
                            <span>Tandai mengandung Spoiler (teks akan diburamkan sampai diklik)</span>
                        </label>

                        <button type="submit"
                            class="rounded-full bg-lavender px-6 py-2 text-sm font-bold text-ink hover:opacity-90 shadow-xs transition-opacity cursor-pointer">
                            {{ $tab === 'pertanyaan' ? 'Kirim Pertanyaan' : 'Terbitkan Topik' }}
                        </button>
                    </div>
                </form>
            @else
                <div class="rounded-3xl bg-surface border border-ink/10 p-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="font-bold text-ink">Ingin bertanya, menjawab, dan pamer lencana bacamu?</p>
                        <p class="text-xs sm:text-sm text-muted mt-0.5">Masuk atau daftar akun gratis untuk ikut berdiskusi di Komunitas RakBuku.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('login') }}" class="rounded-full bg-canvas border border-ink/15 px-4 py-2 text-xs font-bold text-ink">Masuk</a>
                        <a href="{{ route('register') }}" class="rounded-full bg-lavender px-4 py-2 text-xs font-bold text-ink">Daftar</a>
                    </div>
                </div>
            @endauth
        </section>

        {{-- Posts / Q&A Feed List --}}
        @if ($posts->isEmpty())
            <div class="rounded-3xl bg-surface border border-ink/10 p-12 text-center text-muted max-w-lg mx-auto">
                <p class="font-bold text-ink text-base">
                    {{ $tab === 'pertanyaan' ? 'Belum ada pertanyaan di sini' : 'Belum ada topik diskusi di sini' }}
                </p>
                <p class="text-xs sm:text-sm mt-1">Jadilah yang pertama bertanya atau berbagi rekomendasi bacaan!</p>
            </div>
        @else
            <div class="space-y-5">
                @foreach ($posts as $post)
                    @php
                        $isQuestion = $post->isQuestion();
                        $isSolved = $isQuestion && $post->best_comment_id !== null;
                        $canMarkBest = auth()->check() && $isQuestion && (auth()->user()->is_admin || auth()->id() === $post->user_id);
                        $orderedComments = $post->comments
                            ->sortBy(fn ($c) => $c->id === $post->best_comment_id ? 0 : 1)
                            ->values();
                    @endphp

                    <article id="post-{{ $post->id }}"
                        class="rounded-3xl bg-surface border p-5 sm:p-6 shadow-2xs {{ $isSolved ? 'border-sage' : 'border-ink/10' }}"
                        x-data="{ revealSpoiler: false, showReply: false }">

                        {{-- Author Header + Badge + Topic & Q&A Status Pills --}}
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-full bg-lavender/60 text-ink font-extrabold text-sm grid place-items-center shrink-0">
                                    {{ strtoupper(mb_substr($post->user?->name ?? 'P', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-sm text-ink">{{ $post->user?->name ?? 'Pembaca' }}</span>
                                        <x-user-badge :user="$post->user" />
                                    </div>
                                    <p class="text-xs text-muted">{{ $post->created_at->diffForHumans() }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                <span class="rounded-full bg-canvas border border-ink/10 px-3 py-1 text-[11px] font-bold text-ink">
                                    {{ $post->topic_label }}
                                </span>

                                @if ($isQuestion)
                                    @if ($isSolved)
                                        <span class="rounded-full bg-sage/55 border border-sage px-3 py-1 text-[11px] font-bold text-ink">
                                            Terjawab
                                        </span>
                                    @else
                                        <span class="rounded-full bg-butter/60 border border-butter px-3 py-1 text-[11px] font-bold text-ink">
                                            Butuh Jawaban
                                        </span>
                                    @endif
                                @endif

                                @if ($post->is_spoiler)
                                    <span class="rounded-full bg-coral/40 border border-coral px-2.5 py-1 text-[11px] font-bold text-ink">
                                        Spoiler
                                    </span>
                                @endif

                                @if (auth()->check() && (auth()->user()->is_admin || auth()->id() === $post->user_id))
                                    <form method="POST" action="{{ route('community.destroy', $post) }}" onsubmit="return confirm('Hapus postingan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-grape hover:underline cursor-pointer ml-1">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        {{-- Post Title & Body --}}
                        <h2 class="text-lg font-extrabold text-ink tracking-tight mb-2">{{ $post->title }}</h2>

                        @if ($post->is_spoiler)
                            <div class="relative rounded-2xl bg-canvas/70 border border-ink/10 p-4 mb-4">
                                <div x-show="!revealSpoiler" class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-xs sm:text-sm text-muted font-semibold">Isi diskusi ini ditandai mengandung spoiler.</p>
                                    <button type="button" x-on:click="revealSpoiler = true"
                                        class="rounded-full bg-butter/60 border border-butter px-3.5 py-1 text-xs font-bold text-ink cursor-pointer">
                                        Tampilkan Spoiler
                                    </button>
                                </div>
                                <p x-show="revealSpoiler" x-cloak class="text-sm text-ink/90 leading-relaxed whitespace-pre-line">{{ $post->body }}</p>
                            </div>
                        @else
                            <p class="text-sm text-ink/90 leading-relaxed whitespace-pre-line mb-4">{{ $post->body }}</p>
                        @endif

                        {{-- Tagged Book Mini Card --}}
                        @if ($post->book_title)
                            <div class="mb-4 rounded-2xl bg-canvas/70 border border-ink/10 p-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted block">Buku Terkait</span>
                                    <p class="text-sm font-bold text-ink truncate">{{ $post->book_title }}</p>
                                </div>
                                @if ($post->book_url)
                                    <a href="{{ $post->book_url }}" class="shrink-0 rounded-full bg-surface border border-ink/15 px-3.5 py-1.5 text-xs font-bold text-grape hover:border-grape transition-colors">
                                        Buka Buku
                                    </a>
                                @else
                                    <a href="{{ route('books.search', ['q' => $post->book_title]) }}" class="shrink-0 rounded-full bg-surface border border-ink/15 px-3.5 py-1.5 text-xs font-bold text-grape hover:border-grape transition-colors">
                                        Cari Buku
                                    </a>
                                @endif
                            </div>
                        @endif

                        {{-- Actions Row: Like & Reply Toggle --}}
                        <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-ink/10 text-xs">
                            @auth
                                @php($liked = $post->isLikedBy(auth()->user()))
                                <form method="POST" action="{{ route('community.like', $post) }}">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-bold text-ink transition-colors cursor-pointer {{ $liked ? 'bg-coral/40 border-coral' : 'bg-canvas border-ink/15 hover:bg-coral/20' }}">
                                        <span>{{ $liked ? 'Disukai' : 'Suka' }}</span>
                                        <span>({{ $post->likes_count }})</span>
                                    </button>
                                </form>

                                <button type="button" x-on:click="showReply = !showReply"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-canvas border border-ink/15 px-3.5 py-1.5 font-bold text-ink hover:border-grape transition-colors cursor-pointer">
                                    <span>{{ $isQuestion ? 'Bantu Jawab' : 'Balas' }} ({{ $post->comments_count }})</span>
                                </button>
                            @else
                                <span class="text-muted font-semibold">{{ $post->likes_count }} suka &middot; {{ $post->comments_count }} {{ $isQuestion ? 'jawaban' : 'balasan' }}</span>
                            @endauth
                        </div>

                        {{-- Inline Reply Form --}}
                        @auth
                            <form x-show="showReply" x-cloak method="POST" action="{{ route('community.comments.store', $post) }}" class="mt-4 pt-3 border-t border-ink/10">
                                @csrf
                                <label for="reply-{{ $post->id }}" class="sr-only">Tulis balasan</label>
                                <textarea id="reply-{{ $post->id }}" name="body" rows="2" required maxlength="1500"
                                    placeholder="{{ $isQuestion ? 'Tulis jawabanmu untuk membantu penanya...' : 'Tulis balasanmu di sini...' }}"
                                    class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2 text-sm text-ink placeholder:text-muted/60"></textarea>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-1.5 text-xs text-muted cursor-pointer">
                                        <input type="checkbox" name="is_spoiler" value="1" class="rounded border-ink/20">
                                        <span>Balasan mengandung spoiler</span>
                                    </label>
                                    <button type="submit" class="rounded-full bg-lavender px-4 py-1.5 text-xs font-bold text-ink hover:opacity-90 cursor-pointer">
                                        {{ $isQuestion ? 'Kirim Jawaban' : 'Kirim Balasan' }}
                                    </button>
                                </div>
                            </form>
                        @endauth

                        {{-- Comments / Answers List --}}
                        @if ($orderedComments->isNotEmpty())
                            <div class="mt-4 pt-4 border-t border-ink/10 space-y-3">
                                @foreach ($orderedComments as $comment)
                                    @php($isBest = $post->best_comment_id === $comment->id)
                                    <div class="rounded-2xl border p-3.5 {{ $isBest ? 'bg-sage/20 border-sage' : 'bg-canvas/65 border-ink/10' }}"
                                        x-data="{ openSpoiler: false }">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($isBest)
                                                    <span class="rounded-full bg-sage px-2.5 py-0.5 text-[10px] font-extrabold text-ink">
                                                        Jawaban Terbaik
                                                    </span>
                                                @endif
                                                <span class="font-bold text-xs text-ink">{{ $comment->user?->name ?? 'Pembaca' }}</span>
                                                <x-user-badge :user="$comment->user" />
                                                <span class="text-[11px] text-muted">&middot; {{ $comment->created_at->diffForHumans() }}</span>
                                            </div>

                                            <div class="flex items-center gap-2.5">
                                                @if ($canMarkBest)
                                                    <form method="POST" action="{{ route('community.bestAnswer', [$post, $comment]) }}">
                                                        @csrf
                                                        <button type="submit" class="text-[11px] font-bold text-grape hover:underline cursor-pointer">
                                                            {{ $isBest ? 'Lepas Tanda' : 'Tandai Jawaban Terbaik' }}
                                                        </button>
                                                    </form>
                                                @endif

                                                @if (auth()->check() && (auth()->user()->is_admin || auth()->id() === $comment->user_id))
                                                    <form method="POST" action="{{ route('community.comments.destroy', $comment) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-[11px] font-bold text-muted hover:text-grape cursor-pointer">Hapus</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($comment->is_spoiler)
                                            <div x-show="!openSpoiler" class="flex items-center justify-between gap-2">
                                                <span class="text-xs text-muted">Balasan disembunyikan (Spoiler).</span>
                                                <button type="button" x-on:click="openSpoiler = true" class="text-xs font-bold text-grape hover:underline cursor-pointer">Lihat</button>
                                            </div>
                                            <p x-show="openSpoiler" x-cloak class="text-sm text-ink/90 whitespace-pre-line">{{ $comment->body }}</p>
                                        @else
                                            <p class="text-sm text-ink/90 whitespace-pre-line">{{ $comment->body }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="mt-8">{{ $posts->links() }}</div>
        @endif
    @endif
@endsection
