{{-- Shared layout with casual pastel theme, Community link, and Notification Bell --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/rakbuku-logo.png') }}?v=3">
    <title>@yield('title', 'RakBuku — Sudut Baca Digital')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased">
    @php
        $user = auth()->user();
        $unreadNotifCount = $user ? $user->unreadNotificationsCount() : 0;
        $pendingAdminCount = ($user && $user->is_admin)
            ? \App\Models\LocalBook::where('submission_status', 'pending')->count()
            : 0;
    @endphp

    {{-- Sticky Header --}}
    <header class="sticky top-0 z-30 bg-surface/90 backdrop-blur-md border-b border-ink/10 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-5">
            {{-- Brand Logo --}}
            <a href="{{ route('home') }}" class="text-xl sm:text-2xl font-extrabold text-grape shrink-0 tracking-tight hover:opacity-90 transition-opacity" aria-label="Beranda RakBuku">
                Rak<span class="text-lavender">Buku</span>
            </a>

            {{-- Header Search Bar --}}
            <form action="{{ route('books.search') }}" method="GET" role="search" class="flex-1 max-w-xs sm:max-w-md">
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
            <nav class="flex items-center gap-1 sm:gap-2 text-sm font-semibold shrink-0" aria-label="Navigasi utama">
                <a href="{{ route('books.index') }}"
                    class="hidden md:inline-flex items-center rounded-full px-3.5 py-2 transition-all {{ request()->routeIs('books.index') ? 'bg-lavender text-ink font-bold shadow-xs' : 'text-muted hover:text-ink hover:bg-canvas' }}">
                    Jelajah
                </a>

                <a href="{{ route('community.index') }}"
                    class="hidden sm:inline-flex items-center rounded-full px-3.5 py-2 transition-all {{ request()->routeIs('community.*') ? 'bg-lavender text-ink font-bold shadow-xs' : 'text-muted hover:text-ink hover:bg-canvas' }}">
                    Komunitas
                </a>

                @guest
                    <a href="{{ route('login') }}" class="rounded-full px-3.5 py-2 text-muted hover:text-ink hover:bg-canvas transition-colors">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-lavender px-4 py-2 font-bold text-ink hover:opacity-90 shadow-xs transition-opacity">Daftar</a>
                @endguest

                @auth
                    <a href="{{ route('library.index') }}"
                        class="hidden lg:inline-flex items-center rounded-full px-3.5 py-2 transition-all {{ request()->routeIs('library.*', 'favorites.*', 'history.*', 'bookmarks.*', 'submissions.*') ? 'bg-lavender text-ink font-bold shadow-xs' : 'text-muted hover:text-ink hover:bg-canvas' }}">
                        Rak bukumu
                    </a>

                    @if($user->is_admin)
                        <a href="{{ route('admin.dashboard') }}"
                            class="hidden md:inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold bg-butter/40 text-ink border border-butter/70 hover:bg-butter/60 transition-colors">
                            <span>Admin</span>
                            @if ($pendingAdminCount > 0)
                                <span class="rounded-full bg-coral px-1.5 py-0.2 text-[10px] font-extrabold text-ink">{{ $pendingAdminCount }}</span>
                            @endif
                        </a>
                    @endif

                    {{-- Notification Bell --}}
                    <a href="{{ route('notifications.index') }}"
                        class="relative w-9 h-9 rounded-full grid place-items-center text-ink hover:bg-canvas transition-colors {{ request()->routeIs('notifications.*') ? 'bg-lavender/40' : '' }}"
                        aria-label="Notifikasi{{ $unreadNotifCount > 0 ? ' ('.$unreadNotifCount.' belum dibaca)' : '' }}"
                        title="Notifikasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        @if ($unreadNotifCount > 0)
                            <span class="absolute top-0.5 right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-coral border border-surface text-[10px] font-extrabold text-ink grid place-items-center">
                                {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                            </span>
                        @endif
                    </a>

                    {{-- User Profile Dropdown --}}
                    <details class="relative" id="user-menu-details">
                        <summary class="list-none cursor-pointer rounded-full bg-lavender w-9 h-9 grid place-items-center font-bold text-ink hover:ring-2 hover:ring-grape/30 transition-all select-none shadow-xs" aria-label="Menu akun">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </summary>
                        <div class="absolute right-0 mt-2 w-56 rounded-2xl bg-surface shadow-xl border border-ink/10 p-2 text-ink z-50 text-sm">
                            <div class="px-3 py-2 border-b border-ink/10 mb-1">
                                <p class="font-bold text-sm truncate">{{ $user->name }}</p>
                                <p class="text-xs text-muted truncate">{{ $user->email }}</p>
                                <div class="mt-1.5">
                                    <x-user-badge :user="$user" />
                                </div>
                            </div>

                            <a href="{{ route('community.index') }}" class="sm:hidden flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Komunitas</span>
                            </a>
                            <a href="{{ route('library.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Rak bukumu &amp; Lencana</span>
                            </a>
                            <a href="{{ route('submissions.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Unggah &amp; Kontribusi Karya</span>
                            </a>
                            <a href="{{ route('favorites.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Buku favorit</span>
                            </a>
                            <a href="{{ route('bookmarks.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Bookmark baca</span>
                            </a>
                            <a href="{{ route('history.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Riwayat baca</span>
                            </a>

                            @if($user->is_admin)
                                <div class="border-t border-ink/10 my-1 pt-1">
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-canvas transition-colors font-semibold">
                                        <span>Panel Admin</span>
                                    </a>
                                    <a href="{{ route('admin.submissions.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-canvas transition-colors font-semibold">
                                        <span>Moderasi Kiriman</span>
                                        @if ($pendingAdminCount > 0)
                                            <span class="rounded-full bg-coral px-2 py-0.5 text-[10px] font-bold text-ink">{{ $pendingAdminCount }}</span>
                                        @endif
                                    </a>
                                    <a href="{{ route('admin.badges.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-canvas transition-colors font-semibold">
                                        <span>Kelola Lencana Khusus</span>
                                    </a>
                                </div>
                            @endif

                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-canvas transition-colors">
                                <span>Pengaturan profil</span>
                            </a>

                            <div class="border-t border-ink/10 mt-1 pt-1">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="w-full text-left flex items-center gap-2.5 rounded-xl px-3 py-2 text-grape hover:bg-coral/20 font-bold transition-colors cursor-pointer">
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
            <div role="status" class="mb-6 rounded-2xl bg-sage/25 border border-sage/70 px-4 py-3 text-sm text-ink flex items-center gap-3 shadow-xs">
                <svg class="w-5 h-5 text-ink shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-2xl bg-coral/25 border border-coral/70 px-4 py-3.5 text-sm text-ink shadow-xs">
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
                <p class="mt-0.5">Dirancang dengan santai untuk kenyamanan membaca dan berdiskusi buku online.</p>
            </div>
            <div class="sm:text-right text-muted/80">
                <p>Sumber katalog: Project Gutenberg, Internet Archive, Wikisource ID, &amp; Google Books.</p>
                <p class="mt-0.5">Hak cipta dan lisensi buku tetap milik masing-masing penulis dan penerbit.</p>
            </div>
        </div>
    </footer>
</body>
</html>
