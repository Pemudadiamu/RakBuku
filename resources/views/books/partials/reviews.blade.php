{{-- Shared Rating & Community Reviews Section for External and Local Books --}}
@props([
    'source',
    'externalId' => null,
    'localBookId' => null,
    'bookTitle' => '',
    'bookCover' => null,
    'reviews',
    'avgRating' => null,
    'relatedPosts' => collect(),
])

<section class="mt-10 pt-8 border-t border-ink/10" id="ulasan">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-extrabold text-ink tracking-tight">Rating &amp; Ulasan Pembaca</h2>
            @if ($avgRating !== null)
                <p class="text-xs sm:text-sm text-muted mt-1">
                    Rata-rata <span class="font-extrabold text-ink">{{ number_format($avgRating, 1) }} / 5.0</span> dari {{ $reviews->count() }} ulasan.
                </p>
            @else
                <p class="text-xs sm:text-sm text-muted mt-1">Belum ada ulasan. Jadilah pembaca pertama yang berbagi pendapat.</p>
            @endif
        </div>

        <a href="{{ route('community.index', array_filter([
            'book_source' => $source,
            'book_external_id' => $externalId,
            'local_book_id' => $localBookId,
            'book_title' => $bookTitle,
            'book_cover' => $bookCover,
        ])) }}#buat-topik"
            class="inline-flex items-center rounded-full bg-surface border border-ink/15 px-4 py-2 text-xs font-bold text-ink hover:border-grape hover:text-grape transition-colors">
            Bahas di Komunitas
        </a>
    </div>

    {{-- Review Form --}}
    @auth
        <form method="POST" action="{{ route('reviews.store') }}" class="rounded-2xl bg-surface border border-ink/10 p-5 mb-6 shadow-2xs">
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            @if ($externalId)
                <input type="hidden" name="external_id" value="{{ $externalId }}">
            @endif
            @if ($localBookId)
                <input type="hidden" name="local_book_id" value="{{ $localBookId }}">
            @endif

            <div class="flex flex-wrap items-center gap-3 mb-3">
                <span class="text-xs font-bold text-ink">Beri rating:</span>
                <div class="flex items-center gap-1.5" role="radiogroup" aria-label="Pilih rating bintang">
                    @for ($star = 1; $star <= 5; $star++)
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="{{ $star }}" class="sr-only peer" @checked($star === 5)>
                            <span class="inline-flex items-center rounded-full border border-ink/15 bg-canvas px-3 py-1 text-xs font-bold text-ink peer-checked:bg-butter peer-checked:border-butter transition-colors">
                                {{ $star }} Bintang
                            </span>
                        </label>
                    @endfor
                </div>
            </div>

            <label for="review-body" class="sr-only">Tulis ulasan singkat</label>
            <textarea id="review-body" name="body" rows="3" maxlength="1500"
                placeholder="Bagaimana kesanmu tentang buku ini? (opsional)"
                class="w-full rounded-xl bg-canvas/70 border border-ink/15 px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:bg-surface"></textarea>

            <div class="mt-3 flex justify-end">
                <button type="submit"
                    class="rounded-full bg-lavender px-5 py-2 text-xs sm:text-sm font-bold text-ink hover:opacity-90 shadow-2xs transition-opacity cursor-pointer">
                    Kirim Ulasan
                </button>
            </div>
        </form>
    @else
        <div class="rounded-2xl bg-surface border border-ink/10 p-5 mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">Masuk ke akunmu untuk memberi rating dan menulis ulasan buku ini.</p>
            <a href="{{ route('login') }}" class="rounded-full bg-lavender px-4 py-2 text-xs font-bold text-ink hover:opacity-90">
                Masuk
            </a>
        </div>
    @endauth

    {{-- Reviews List --}}
    @if ($reviews->isNotEmpty())
        <ul class="space-y-3 mb-8">
            @foreach ($reviews as $review)
                <li class="rounded-2xl bg-surface border border-ink/10 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-sm text-ink">{{ $review->user?->name ?? 'Pembaca' }}</span>
                            <x-user-badge :user="$review->user" />
                            <span class="rounded-full bg-butter/50 border border-butter px-2.5 py-0.5 text-[11px] font-bold text-ink">
                                {{ $review->rating }} / 5
                            </span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-muted">
                            <span>{{ $review->created_at->diffForHumans() }}</span>
                            @if (auth()->check() && (auth()->user()->is_admin || auth()->id() === $review->user_id))
                                <form method="POST" action="{{ route('reviews.destroy', $review) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-grape hover:underline cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @if ($review->body)
                        <p class="text-sm text-ink/90 leading-relaxed whitespace-pre-line">{{ $review->body }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Linked Community Discussions --}}
    @if ($relatedPosts->isNotEmpty())
        <div class="mt-6">
            <h3 class="text-sm font-extrabold text-ink uppercase tracking-wider mb-3">Diskusi Komunitas Terkait Buku Ini</h3>
            <ul class="space-y-2.5">
                @foreach ($relatedPosts as $post)
                    <li class="rounded-2xl bg-surface border border-ink/10 p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('community.index') }}#post-{{ $post->id }}" class="font-bold text-sm text-ink hover:text-grape truncate block">
                                {{ $post->title }}
                            </a>
                            <p class="text-xs text-muted mt-0.5">
                                oleh {{ $post->user?->name }} &middot; {{ $post->comments_count }} balasan &middot; {{ $post->likes_count }} suka
                            </p>
                        </div>
                        <a href="{{ route('community.index') }}#post-{{ $post->id }}" class="shrink-0 rounded-full bg-canvas border border-ink/10 px-3 py-1.5 text-xs font-bold text-ink hover:bg-lavender transition-colors">
                            Lihat
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
