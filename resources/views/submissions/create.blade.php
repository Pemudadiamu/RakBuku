@extends('layouts.app')
@section('title', 'Unggah Karya Buku — RakBuku')

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
        <a href="{{ route('library.index') }}" class="hover:text-grape transition-colors">Rak Bukumu</a>
        <span>/</span>
        <a href="{{ route('submissions.index') }}" class="hover:text-grape transition-colors">Kontribusi Karya</a>
        <span>/</span>
        <span class="text-ink font-semibold">Unggah Baru</span>
    </nav>

    <div class="max-w-2xl">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight mb-2">
            {{ ! empty($prefill['external_id']) ? 'Kontribusikan Naskah Bacaan' : 'Unggah Karya / Buku Komunitas' }}
        </h1>
        <p class="text-sm text-muted mb-6">
            Setiap buku atau berkas yang kamu unggah akan diperiksa terlebih dahulu oleh Admin sebelum diterbitkan ke katalog publik.
        </p>

        @if (! empty($prefill['external_id']))
            <div class="mb-6 rounded-2xl bg-sky/30 border border-sky p-4 text-xs sm:text-sm text-ink">
                <strong>Melengkapi Buku Katalog:</strong> Berkas yang kamu unggah akan ditautkan ke judul <strong>{{ $prefill['title'] }}</strong> sehingga pembaca lain dapat langsung membacanya setelah disetujui Admin.
            </div>
        @endif

        <form method="POST" action="{{ route('submissions.store') }}" enctype="multipart/form-data"
            class="rounded-3xl bg-surface border border-ink/10 p-6 sm:p-8 shadow-xs space-y-5">
            @csrf

            @if (! empty($prefill['external_source']) && ! empty($prefill['external_id']))
                <input type="hidden" name="external_source" value="{{ $prefill['external_source'] }}">
                <input type="hidden" name="external_id" value="{{ $prefill['external_id'] }}">
            @endif

            <div>
                <label for="sub-title" class="block text-xs font-bold text-ink mb-1.5">Judul Buku / Karya *</label>
                <input id="sub-title" type="text" name="title" value="{{ old('title', $prefill['title'] ?? '') }}" required maxlength="255"
                    class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink focus:bg-surface">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="sub-authors" class="block text-xs font-bold text-ink mb-1.5">Penulis (pisahkan dengan koma) *</label>
                    <input id="sub-authors" type="text" name="authors" value="{{ old('authors', $prefill['authors'] ?? auth()->user()->name) }}" required maxlength="300"
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink focus:bg-surface">
                </div>

                <div>
                    <label for="sub-category" class="block text-xs font-bold text-ink mb-1.5">Kategori</label>
                    <select id="sub-category" name="category_id"
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink focus:bg-surface">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="sub-lang" class="block text-xs font-bold text-ink mb-1.5">Bahasa</label>
                    <select id="sub-lang" name="language"
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink focus:bg-surface">
                        <option value="id" @selected(old('language', 'id') === 'id')>Bahasa Indonesia (ID)</option>
                        <option value="en" @selected(old('language') === 'en')>English (EN)</option>
                    </select>
                </div>

                <div>
                    <label for="sub-date" class="block text-xs font-bold text-ink mb-1.5">Tanggal Terbit (opsional)</label>
                    <input id="sub-date" type="date" name="published_at" value="{{ old('published_at') }}"
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink focus:bg-surface">
                </div>
            </div>

            <div>
                <label for="sub-desc" class="block text-xs font-bold text-ink mb-1.5">Sinopsis / Ringkasan</label>
                <textarea id="sub-desc" name="description" rows="4" maxlength="5000"
                    placeholder="Ceritakan secara singkat isi buku atau modul ini..."
                    class="w-full rounded-xl bg-canvas border border-ink/15 px-3.5 py-2.5 text-sm text-ink focus:bg-surface">{{ old('description') }}</textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="sub-file" class="block text-xs font-bold text-ink mb-1.5">Berkas Buku (.txt atau .pdf, maks 20 MB) *</label>
                    <input id="sub-file" type="file" name="file" accept=".txt,.pdf" required
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3 py-2 text-xs text-ink">
                </div>

                <div>
                    <label for="sub-cover" class="block text-xs font-bold text-ink mb-1.5">Gambar Sampul (opsional, maks 2 MB)</label>
                    <input id="sub-cover" type="file" name="cover" accept="image/*"
                        class="w-full rounded-xl bg-canvas border border-ink/15 px-3 py-2 text-xs text-ink">
                </div>
            </div>

            <div class="rounded-2xl bg-butter/30 border border-butter p-4">
                <label class="flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                    <input type="checkbox" name="rights_confirmed" value="1" required class="mt-0.5 rounded border-ink/20" @checked(old('rights_confirmed'))>
                    <span>
                        <strong>Konfirmasi Hak Distribusi:</strong> Saya menyatakan bahwa berkas ini adalah karya asli saya sendiri, berlisensi terbuka (*Creative Commons*), atau merupakan karya domain publik yang sah dibagikan di RakBuku.
                    </span>
                </label>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit"
                    class="rounded-full bg-lavender px-6 py-2.5 text-sm font-bold text-ink hover:opacity-90 shadow-xs transition-opacity cursor-pointer">
                    Kirim untuk Validasi Admin
                </button>
                <a href="{{ route('submissions.index') }}" class="text-xs font-bold text-muted hover:text-ink">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
