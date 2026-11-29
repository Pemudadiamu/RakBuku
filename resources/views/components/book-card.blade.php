{{-- Consistent, Taste-skill styled book card with pastel theme --}}
@props(['book', 'showSource' => true])

@php
    $card = [
        'title' => $book->title,
        'authors' => $book->authorsLabel(),
        'cover' => $book->coverUrl,
        'detail' => route('books.external.show', ['source' => $book->source, 'id' => $book->externalId, 'title' => $book->title]),
        'source' => $book->source,
        'availability' => $book->availability,
        'action' => $book->actionLabel(),
    ];
@endphp

<article class="group relative rounded-2xl bg-surface border border-ink/10 shadow-xs hover:shadow-md hover:-translate-y-1 transition-all duration-200 overflow-hidden flex flex-col h-full">
    {{-- Book Cover Container --}}
    <a href="{{ $card['detail'] }}" class="block relative aspect-[2/3] w-full bg-canvas/70 overflow-hidden shrink-0 border-b border-ink/5" aria-label="Lihat detail {{ $card['title'] }}">
        @if ($card['cover'])
            <img src="{{ $card['cover'] }}" alt="Sampul {{ $card['title'] }}"
                class="w-full h-full object-cover group-hover:scale-102 transition-transform duration-300"
                loading="lazy"
                onerror="this.onerror=null; this.parentElement.classList.add('flex', 'items-center', 'justify-center', 'p-4', 'text-center'); this.parentElement.innerHTML='<div class=\'flex flex-col items-center gap-1.5 text-muted\'><span class=\'text-xs font-semibold line-clamp-2 leading-tight\'>' + @js($card['title']) + '</span></div>';">
        @else
            <div class="w-full h-full flex flex-col items-center justify-center p-4 text-center bg-gradient-to-br from-lavender/15 to-canvas select-none">
                <span class="text-xs font-bold text-ink/75 line-clamp-3 leading-snug px-1">{{ $card['title'] }}</span>
            </div>
        @endif

        {{-- Source Tag Overlay --}}
        @if($showSource)
            <div class="absolute top-2.5 right-2.5">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide backdrop-blur-md bg-surface/90 text-ink/80 shadow-2xs border border-ink/10">
                    {{ $card['source'] === 'gutendex' ? 'Gutenberg' : 'Google' }}
                </span>
            </div>
        @endif
    </a>

    {{-- Content --}}
    <div class="p-3.5 flex flex-col flex-1">
        <h3 class="font-bold text-sm leading-snug line-clamp-2 min-h-[2.5rem] group-hover:text-grape transition-colors">
            <a href="{{ $card['detail'] }}" class="focus:outline-hidden">
                <span class="absolute inset-0 z-0"></span>
                {{ $card['title'] }}
            </a>
        </h3>

        <p class="text-xs text-muted line-clamp-1 mt-1">{{ $card['authors'] }}</p>

        {{-- Card Footer / Action Badge (Clean text, no symbols) --}}
        <div class="mt-auto pt-3.5 flex items-center justify-between gap-2 border-t border-ink/5">
            @if($card['availability'] === 'read_now')
                <span class="inline-flex items-center rounded-full bg-sage/35 text-ink border border-sage/60 px-2.5 py-1 text-[11px] font-bold">
                    Baca sekarang
                </span>
            @elseif($card['availability'] === 'preview')
                <span class="inline-flex items-center rounded-full bg-butter/40 text-ink border border-butter/70 px-2.5 py-1 text-[11px] font-bold">
                    Pratinjau
                </span>
            @elseif($card['availability'] === 'external')
                <span class="inline-flex items-center rounded-full bg-sky/35 text-ink border border-sky/60 px-2.5 py-1 text-[11px] font-bold">
                    Penyedia
                </span>
            @else
                <span class="inline-flex items-center rounded-full bg-ink/5 text-muted px-2.5 py-1 text-[11px] font-semibold">
                    Info katalog
                </span>
            @endif

            <span class="text-xs font-bold text-grape opacity-0 group-hover:opacity-100 transition-opacity">
                Lihat
            </span>
        </div>
    </div>
</article>
