@extends('layouts.app')
@section('title', 'Dashboard admin — RakBuku')

@section('content')
 <h1 class="text-2xl font-extrabold mb-6">Dashboard admin </h1>

 <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-10">
 @foreach ([
 'Buku lokal' => $stats['books'],
 'Terbit' => $stats['published'],
 'Kategori' => $stats['categories'],
 'Pengguna' => $stats['users'],
 'Favorit' => $stats['favorites'],
 ] as $label => $value)
 <div class="rounded-xl bg-surface border border-ink/10 p-4 text-center">
 <p class="text-2xl font-extrabold text-grape">{{ $value }}</p>
 <p class="text-xs text-muted">{{ $label }}</p>
 </div>
 @endforeach
 </div>

 <div class="flex gap-2 mb-6">
 <a href="{{ route('admin.books.create') }}" class="rounded-full bg-lavender px-4 py-2 text-sm font-bold text-ink hover:opacity-90">+ Buku lokal</a>
 <a href="{{ route('admin.categories.create') }}" class="rounded-full bg-sage px-4 py-2 text-sm font-bold text-ink hover:opacity-90">+ Kategori</a>
 </div>

 <h2 class="text-lg font-extrabold mb-3">Buku lokal terbaru</h2>
 <ul class="space-y-2">
 @forelse ($recentBooks as $book)
 <li class="rounded-xl bg-surface border border-ink/10 p-3 flex items-center justify-between">
 <span class="font-bold text-sm truncate">{{ $book->title }}
 <span class="text-xs font-normal text-muted">{{ $book->category?->name }} · {{ $book->is_published? 'terbit': 'draf' }}</span>
 </span>
 <a href="{{ route('admin.books.edit', $book) }}" class="text-sm font-bold text-grape hover:underline">Edit</a>
 </li>
 @empty
 <li class="text-muted text-sm">Belum ada buku lokal.</li>
 @endforelse
 </ul>
@endsection
