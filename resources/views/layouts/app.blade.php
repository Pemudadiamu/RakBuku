{{-- Shared layout with casual pastel theme and clean Taste-skill navigation --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RakBuku — Sudut Baca Digital')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased">
    @php($user = auth()->user())
    
    {{-- Sticky Header --}}
    <header class="sticky top-0 z-30 bg-surface/90 backdrop-blur-md border-b border-ink/10 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3 sm:gap-6">
            {{-- Brand Logo (Clean typography without icon) --}}
            <a href="{{ route('home') }}" class="text-xl sm:text-2xl font-extrabold text-grape shrink-0 tracking-tight hover:opacity-90 transition-opacity" aria-label="Beranda RakBuku">
                Rak<span class="text-lavender">Buku</span>
            </a>

            {{-- Header Search Bar --}}
            <form action="{{ route('books.search') }}" method="GET" role="search" class="flex-1 max-w-sm sm:max-w-md">
                <label class="sr-only" for="q">Cari buku</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-muted/60">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input id="q" type="search" name="q" value="{{ request('q') }}"
                        placeholder="Mau baca apa hari ini?"
                        class="w-full rounded-full bg-canvas/80 border border-ink/10 pl-9 pr-4 py-2 text-sm text-ink placeholder:text-muted/60 focus:bg-surface transition-all">
                </div>
            </form>

            {{-- Main Navigation --}}
            <nav class="flex items-center gap-1.5 sm:gap-2 text-sm font-semibold shrink-0" aria-label="Navigasi utama">
                <a href="{{ route('books.index') }}"
                    class="hidden sm:inline-flex items-center rounded-full px-4 py-2 transition-all {{ request()->routeIs('books.index') ? 'bg-lavender text-ink font-bold shadow-xs' : 'text-muted hover:text-ink hover:bg-canvas' }}">
                    <span>Jelajah</span>
                </a>

                @guest
                    <a href="{{ route('login') }}" class="rounded-full px-3.5 py-2 text-muted hover:text-ink hover:bg-canvas transition-colors">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-lavender px-4 py-2 font-bold text-ink hover:opacity-90 shadow-xs transition-opacity">Daftar</a>
                @endguest

                @auth
                    <a href="{{ route('library.index') }}"
                        class="hidden sm:inline-flex items-center rounded-full px-4 py-2 transition-all {{ request()->routeIs('library.*', 'favorites.*', 'history.*', 'bookmarks.*') ? 'bg-lavender text-ink font-bold shadow-xs' : 'text-muted hover:text-ink hover:bg-canvas' }}">
                        <span>Rak bukumu</span>
                    </a>

                    @if($user->is_admin)
                        <a href="{{ route('admin.dashboard') }}"
                            class="hidden md:inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-bold bg-butter/30 text-ink border border-butter/50 hover:bg-butter/50 transition-colors">
                            Admin
                        </a>
                    @endif

                    {{-- User Profile Dropdown --}}
                    <details class="relative" id="user-menu-details">
                        <summary class="list-none cursor-pointer rounded-full bg-lavender w-9 h-9 grid place-items-center font-bold text-ink hover:ring-2 hover:ring-grape/30 transition-all select-none shadow-xs" aria-label="Menu akun">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </summary>
                        <div class="absolute right-0 mt-2 w-52 rounded-2xl bg-surface shadow-xl border border-ink/10 p-2 text-ink z-50 text-sm">
                            <div class="px-3 py-2 border-b border-ink/10 mb-1">
                                <p class="font-bold text-sm truncate">{{ $user->name }}</p>
                                <p class="text-xs text-muted truncate">{{ $user->email }}</p>
                            </div>

                            <a href="{{ route('library.index') }}" class="sm:hidden flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                                <span>Rak bukumu</span>
                            </a>
                            <a href="{{ route('favorites.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <svg class="w-4 h-4 text-coral" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
                                <span>Buku favorit</span>
                            </a>
                            <a href="{{ route('bookmarks.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <svg class="w-4 h-4 text-butter" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" /></svg>
                                <span>Bookmark baca</span>
                            </a>
                            <a href="{{ route('history.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <svg class="w-4 h-4 text-sky" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                <span>Riwayat baca</span>
                            </a>

                            @if($user->is_admin)
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                    <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" /></svg>
                                    <span>Panel Admin</span>
                                </a>
                            @endif

                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <svg class="w-4 h-4 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                                <span>Pengaturan profil</span>
                            </a>

                            <div class="border-t border-ink/10 mt-1 pt-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="w-full flex items-center gap-2.5 rounded-xl px-3 py-2 text-coral hover:bg-coral/10 font-bold transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" /></svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </details>
                @endauth
            </nav>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl bg-sage/20 border border-sage/60 px-4 py-3 text-sm text-ink flex items-center gap-3 shadow-xs">
                <svg class="w-5 h-5 text-ink shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-2xl bg-coral/20 border border-coral/60 px-4 py-3.5 text-sm text-ink shadow-xs">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <svg class="w-5 h-5 text-ink shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span>Waduh, ada yang kurang pas:</span>
                </div>
                <ul class="mt-1 list-disc list-inside space-y-0.5 text-ink/90 pl-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="border-t border-ink/10 bg-surface/60 mt-auto">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 text-xs text-muted flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div>
                <p class="font-bold text-ink">RakBuku — sudut baca digital yang nyaman.</p>
                <p class="mt-0.5">Dirancang dengan santai untuk kenyamanan membaca buku online.</p>
            </div>
            <div class="sm:text-right text-muted/80">
                <p>Sumber katalog: Google Books API &amp; Project Gutenberg.</p>
                <p class="mt-0.5">Hak cipta dan lisensi buku tetap milik masing-masing penulis dan penerbit.</p>
            </div>
        </div>
    </footer>
</body>
</html>
