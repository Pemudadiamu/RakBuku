@extends('layouts.app')
@section('title', 'Kelola kategori — RakBuku')

@section('content')
 <h1 class="text-2xl font-extrabold mb-6">Kelola kategori</h1>

 <a href="{{ route('admin.categories.create') }}" class="inline-block rounded-full bg-lavender px-4 py-2 text-sm font-bold text-ink hover:opacity-90 mb-6">+ Kategori baru</a>

 <ul class="space-y-2">
 @forelse ($categories as $category)
 <li class="rounded-xl bg-surface border border-ink/10 p-3 flex items-center justify-between gap-3">
 <span class="font-bold text-sm truncate">{{ $category->name }}
 <span class="text-xs font-normal text-muted">({{ $category->local_books_count }} buku)</span>
 </span>
 <span class="flex gap-2 shrink-0">
 <a href="{{ route('admin.categories.edit', $category) }}" class="text-sm font-bold text-grape hover:underline">Edit</a>
 <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
 x-data x-on:submit="return confirm('Hapus kategori ini? Buku di dalamnya tidak ikut terhapus.')">
 @csrf
 @method('DELETE')
 <button class="text-sm font-bold text-coral hover:underline">Hapus</button>
 </form>
 </span>
 </li>
 @empty
 <li class="text-muted text-sm">Belum ada kategori.</li>
 @endforelse
 </ul>
 <div class="mt-6">{{ $categories->links() }}</div>
@endsection
