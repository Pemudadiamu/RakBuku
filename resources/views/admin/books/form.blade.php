@extends('layouts.app')
@section('title', ($book->exists? 'Edit': 'Tambah').' buku lokal — RakBuku')

@section('content')
 <h1 class="text-2xl font-extrabold mb-6">{{ $book->exists? 'Edit buku': 'Buku lokal baru' }}</h1>

 <form method="POST" action="{{ $book->exists? route('admin.books.update', $book): route('admin.books.store') }}"
 enctype="multipart/form-data" class="max-w-xl rounded-xl bg-surface border border-ink/10 p-6 space-y-4">
 @csrf
 @if ($book->exists) @method('PUT') @endif

 <div>
 <label for="title" class="block text-sm font-bold mb-1">Judul</label>
 <input id="title" name="title" required value="{{ old('title', $book->title) }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>

 <div>
 <label for="authors" class="block text-sm font-bold mb-1">Penulis <span class="font-normal text-muted">(pisahkan dengan koma)</span></label>
 <input id="authors" name="authors" value="{{ old('authors', collect($book->authors?? [])->implode(', ')) }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>

 <div class="grid sm:grid-cols-2 gap-4">
 <div>
 <label for="category_id" class="block text-sm font-bold mb-1">Kategori</label>
 <select id="category_id" name="category_id" class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 <option value="">— tanpa kategori —</option>
 @foreach ($categories as $category)
 <option value="{{ $category->id }}" @selected(old('category_id', $book->category_id) == $category->id)>{{ $category->name }}</option>
 @endforeach
 </select>
 </div>
 <div>
 <label for="language" class="block text-sm font-bold mb-1">Bahasa</label>
 <input id="language" name="language" maxlength="10" value="{{ old('language', $book->language) }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5" placeholder="id / en">
 </div>
 </div>

 <div>
 <label for="description" class="block text-sm font-bold mb-1">Deskripsi</label>
 <textarea id="description" name="description" rows="4"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">{{ old('description', $book->description) }}</textarea>
 </div>

 <div class="grid sm:grid-cols-2 gap-4">
 <div>
 <label for="cover" class="block text-sm font-bold mb-1">Sampul <span class="font-normal text-muted">(jpg/png, maks 2 MB)</span></label>
 <input id="cover" name="cover" type="file" accept="image/png,image/jpeg,image/webp"
 class="w-full text-sm">
 </div>
 <div>
 <label for="file" class="block text-sm font-bold mb-1">Berkas buku <span class="font-normal text-muted">(.txt / .pdf, maks 20 MB)</span></label>
 <input id="file" name="file" type="file" accept=".txt,.pdf"
 class="w-full text-sm">
 </div>
 </div>

 <label class="flex items-start gap-2 text-sm">
 <input type="checkbox" name="rights_confirmed" value="1" @checked(old('rights_confirmed', $book->rights_confirmed_at!== null)) class="mt-0.5 rounded">
 <span><strong class="font-bold">Konfirmasi hak distribusi:</strong> aku punya izin / konten ini domain publik sebelum berkasnya bisa dibagikan.</span>
 </label>

 <label class="flex items-center gap-2 text-sm font-bold">
 <input type="hidden" name="is_published" value="0">
 <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $book->is_published)) class="rounded">
 Terbitkan (tampil di katalog publik)
 </label>

 <div class="flex gap-2">
 <button class="rounded-full bg-lavender px-5 py-2 font-bold text-ink hover:opacity-90">Simpan</button>
 <a href="{{ route('admin.books.index') }}" class="rounded-full px-5 py-2 font-bold text-muted hover:text-ink">Batal</a>
 </div>
 </form>
@endsection
