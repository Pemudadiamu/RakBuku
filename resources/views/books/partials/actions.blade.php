{{-- Book Action Buttons (Text Reader, Flipbook, Community Contribution, Favorite) --}}
@if (isset($communityContribution) && $communityContribution && $communityContribution->isReadableInSite())
    <a href="{{ route('reader.local', $communityContribution->id) }}"
        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
        Baca Sekarang (Kontribusi)
    </a>
@elseif ($book->availability === 'read_now' && $book->source === 'gutendex')
    <a href="{{ route('reader.gutendex', ['id' => $book->externalId, 'title' => $book->title]) }}"
        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
        Baca Sekarang
    </a>
@elseif ($book->availability === 'read_now' && $book->source === 'wikisource')
    <a href="{{ route('reader.wikisource', ['id' => $book->externalId]) }}"
        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
        Baca Sekarang
    </a>
@elseif ($book->availability === 'read_now' && $book->source === 'archive')
    <a href="{{ route('reader.archive', ['id' => $book->externalId, 'title' => $book->title]) }}"
        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
        Baca Flipbook di Web
    </a>
@elseif ($book->availability === 'read_now' && ($book->webReaderLink || $book->previewLink))
    <a href="{{ route('reader.google', $book->externalId) }}"
        class="inline-flex items-center justify-center w-full rounded-full bg-sage px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
        Baca Sekarang
    </a>
@elseif ($book->previewLink)
    <a href="{{ $book->previewLink }}" target="_blank" rel="noopener noreferrer"
        class="inline-flex items-center justify-center w-full rounded-full bg-butter px-5 py-3 text-center font-bold text-ink hover:opacity-90 shadow-xs transition-all">
        Pratinjau di Penyedia
    </a>
@else
    <span class="inline-flex items-center justify-center w-full rounded-full bg-ink/10 px-5 py-3 text-center text-muted font-bold text-sm">
        Belum tersedia dibaca online
    </span>
@endif

{{-- Community Contribution CTA for books that don't have in-site readable text yet --}}
@if ($book->availability !== 'read_now' && ! (isset($communityContribution) && $communityContribution))
    @auth
        <a href="{{ route('submissions.create', [
            'external_source' => $book->source,
            'external_id' => $book->externalId,
            'title' => $book->title,
            'authors' => $book->authorsLabel(),
        ]) }}"
            class="inline-flex items-center justify-center w-full rounded-full bg-sky/45 border border-sky px-4 py-2.5 text-center font-bold text-ink hover:bg-sky/70 transition-colors text-xs sm:text-sm">
            Kontribusikan Naskah Bacaan
        </a>
    @else
        <a href="{{ route('login') }}"
            class="inline-flex items-center justify-center w-full rounded-full bg-sky/35 border border-sky/70 px-4 py-2.5 text-center font-bold text-ink hover:bg-sky/55 transition-colors text-xs">
            Masuk untuk Kontribusi Bacaan
        </a>
    @endauth
@endif

{{-- Favorite Button --}}
@auth
    @php($fav = auth()->user()->favorites->firstWhere(fn ($f) => $f->source === $book->source && $f->external_id === $book->externalId))
    @if ($fav)
        <form method="POST" action="{{ route('favorites.destroy', $fav) }}" class="w-full">
            @csrf
            @method('DELETE')
            <button type="submit" class="inline-flex items-center justify-center w-full rounded-full bg-coral/35 border border-coral px-5 py-2.5 font-bold text-ink hover:bg-coral/55 transition-colors text-sm cursor-pointer">
                Hapus dari Favorit
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('favorites.store') }}" class="w-full">
            @csrf
            <input type="hidden" name="source" value="{{ $book->source }}">
            <input type="hidden" name="external_id" value="{{ $book->externalId }}">
            <input type="hidden" name="title" value="{{ $book->title }}">
            <input type="hidden" name="authors" value="{{ $book->authorsLabel() }}">
            <input type="hidden" name="cover" value="{{ $book->coverUrl }}">
            <button type="submit" class="inline-flex items-center justify-center w-full rounded-full bg-lavender px-5 py-2.5 font-bold text-ink hover:opacity-90 shadow-2xs transition-all text-sm cursor-pointer">
                Simpan ke Favorit
            </button>
        </form>
    @endif
@else
    <a href="{{ route('login') }}" class="inline-flex items-center justify-center w-full rounded-full bg-surface border border-ink/15 px-5 py-2.5 text-center font-bold text-ink hover:bg-canvas transition-colors text-sm">
        Masuk untuk Favorit
    </a>
@endauth
