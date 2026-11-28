@extends('layouts.app')
@section('title', ($category->exists? 'Edit': 'Buat').' kategori — RakBuku')

@section('content')
 <h1 class="text-2xl font-extrabold mb-6">{{ $category->exists? 'Edit kategori': 'Kategori baru' }}</h1>

 <form method="POST" action="{{ $category->exists? route('admin.categories.update', $category): route('admin.categories.store') }}"
 class="max-w-md rounded-xl bg-surface border border-ink/10 p-6 space-y-4">
 @csrf
 @if ($category->exists) @method('PUT') @endif
 <div>
 <label for="name" class="block text-sm font-bold mb-1">Nama kategori</label>
 <input id="name" name="name" required value="{{ old('name', $category->name) }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="description" class="block text-sm font-bold mb-1">Deskripsi <span class="font-normal text-muted">(opsional)</span></label>
 <textarea id="description" name="description" rows="3"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">{{ old('description', $category->description) }}</textarea>
 </div>
 <div class="flex gap-2">
 <button class="rounded-full bg-lavender px-5 py-2 font-bold text-ink hover:opacity-90">Simpan</button>
 <a href="{{ route('admin.categories.index') }}" class="rounded-full px-5 py-2 font-bold text-muted hover:text-ink">Batal</a>
 </div>
 </form>
@endsection
