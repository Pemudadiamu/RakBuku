@extends('layouts.app')
@section('title', $book->title.' — RakBuku')

@section('content')
    {{-- Breadcrumb Navigation --}}
    <nav class="mb-6 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-grape transition-colors">Beranda</a>
        <span>/</span>
        <a href="{{ route('books.index') }}" class="hover:text-grape transition-colors">Katalog</a>
        <span>/</span>
        <span class="text-ink font-semibold truncate max-w-[200px] sm:max-w-md">{{ $book->title }}</span>
    </nav>

    <div class="grid md:grid-cols-[260px_1fr] lg:grid-cols-[280px_1fr] gap-8 lg:gap-12 items-start">
        {{-- Left: Cover & Action Buttons --}}
        <div class="flex flex-col gap-4">
            <div class="aspect-[2/3] w-full rounded-2xl bg-surface border border-ink/10 shadow-sm overflow-hidden flex items-center justify-center relative">
                @if ($book->coverUrl)
                    <img src="{{ $book->coverUrl }}" alt="Sampul {{ $book->title }}"
                        class="w-full h-full object-cover"
                        onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'flex flex-col items-center justify-center p-6 text-center text-muted\'><svg class=\'w-12 h-12 opacity-40 mb-2\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\' stroke-width=\'1.5\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' d=\'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25\'></path></svg><span class=\'text-xs font-bold\'>' + @js($book->title) + '</span></div>';">
                @else
                    <div class="flex flex-col items-center justify-center p-6 text-center text-muted">
                        <span class="w-12 h-12 rounded-full bg-lavender/30 text-grape grid place-items-center mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                            </svg>
                        </span>
                        <span class="text-xs font-bold text-ink/70 px-2 line-clamp-3 leading-snug">{{ $book->title }}</span>
                    </div>
                @endif
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-col gap-2.5">
                @include('books.partials.actions')
            </div>
        </div>

        {{-- Right: Book Metadata & Synopsis --}}
        <div class="rounded-3xl bg-surface border border-ink/10 p-6 sm:p-8 shadow-xs">
            @include('books.partials.details')
        </div>
    </div>
@endsection
