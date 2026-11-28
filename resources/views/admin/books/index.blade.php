@extends('layouts.app')
@section('title', 'Kelola buku lokal — RakBuku')

@section('content')
 <h1 class="text-2xl font-extrabold mb-6">Kelola buku lokal</h1>

 <a href="{{ route('admin.books.create') }}" class="inline-block rounded-full bg-lavender px-4 py-2 text-sm font-bold text-ink hover:opacity-90 mb-6">+ Buku baru</a>

 <ul class="space-y-2">
 @forelse ($books as $book)
 <li class="rounded-xl bg-surface border border-ink/10 p-3 flex items-center justify-between gap-3">
 <div class="min-w-0">
 <p class="font-bold text-sm truncate">{{ $book->title }}
 @if ($book->is_published)
 <span class="rounded-full bg-sage px-2 py-0.5 text-[11px] font-bold text-ink">terbit</span>
 @else
 <span class="rounded-full bg-butter px-2 py-0.5 text-[11px] font-bold text-ink">draf</span>
 @endif
 </p>
 <p class="text-xs text-muted truncate">
 {{ $book->category?->name?? 'tanpa kategori' }} ·
 {{ $book->reading_format?? '-' }}
 @if ($book->file_path)
 · {{ $book->rights_confirmed_at? 'hak distribusi ': 'hak distribusi belum dikonfirmasi ' }}
 @endif
 </p>
 </div>
 <span class="flex gap-2 shrink-0">
 <a href="{{ route('admin.books.edit', $book) }}" class="text-sm font-bold text-grape hover:underline">Edit</a>
 <form method="POST" action="{{ route('admin.books.destroy', $book) }}"
 x-data x-on:submit="return confirm('Hapus buku ini beserta filenya? Tindakan ini nggak bisa dibatalin.')">
 @csrf
 @method('DELETE')
 <button class="text-sm font-bold text-coral hover:underline">Hapus</button>
 </form>
 </span>
 </li>
 @empty
 <li class="text-muted text-sm">Belum ada buku lokal.</li>
 @endforelse
 </ul>
 <div class="mt-6">{{ $books->links() }}</div>
@endsection
