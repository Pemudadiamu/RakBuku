<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membaca: {{ $title }} — RakBuku</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased font-sans">
    {{-- Sticky Embed Reader Header --}}
    <header class="sticky top-0 z-30 border-b backdrop-blur-md bg-surface/95 border-ink/10">
        <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
            <a href="{{ $backUrl ?? route('home') }}"
                class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-bold text-muted hover:text-ink hover:bg-canvas transition-all shrink-0">
                Kembali
            </a>

            <div class="min-w-0 text-center flex-1 px-2">
                <h1 class="truncate text-xs sm:text-sm font-bold text-ink">{{ $title }}</h1>
                <p class="text-[11px] text-muted truncate">{{ $authors }} &middot; {{ $sourceLabel }}</p>
            </div>

            @if (! empty($externalUrl))
                <a href="{{ $externalUrl }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center rounded-full bg-sky/45 border border-sky px-3.5 py-1.5 text-xs font-bold text-ink hover:bg-sky/70 transition-colors shrink-0">
                    Buka Asli
                </a>
            @else
                <span class="rounded-full bg-sage/35 border border-sage px-3 py-1 text-[11px] font-bold text-ink shrink-0">
                    PDF Lokal
                </span>
            @endif
        </div>
    </header>

    {{-- Full-height Embedded Flipbook / PDF Reader --}}
    <main class="flex-1 flex flex-col max-w-6xl w-full mx-auto px-3 sm:px-6 py-4">
        <div class="flex-1 rounded-2xl overflow-hidden bg-surface border border-ink/10 shadow-xs min-h-[78vh] flex flex-col">
            <iframe
                src="{{ $embedUrl }}"
                title="Pembaca {{ $title }}"
                class="w-full flex-1 min-h-[78vh] border-0"
                allowfullscreen>
            </iframe>
        </div>
    </main>
</body>
</html>
