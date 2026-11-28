@extends('layouts.app')
@section('title', $category->name.' — RakBuku')

@section('content')
 <h1 class="text-2xl font-extrabold mb-1">Kategori: {{ $category->name }}</h1>
 @if ($category->description)
 <p class="text-muted mb-6">{{ $category->description }}</p>
 @else
 <div class="mb-6"></div>
 @endif

 @if ($books->isEmpty())
 <div class="rounded-xl bg-surface border border-ink/10 p-8 text-center">
 <p class="font-bold">Kategori ini masih kosong. Nanti kalau admin nambah buku, muncul di sini ya.</p>
 </div>
 @else
 <ul class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
 @foreach ($books as $book)
 <li class="rounded-xl bg-surface border border-ink/10 p-4">
 <h3 class="font-bold"><a href="{{ route('books.local.show', $book) }}" class="hover:text-grape">{{ $book->title }}</a></h3>
 <p class="text-sm text-muted">{{ $book->authors_label }}</p>
 </li>
 @endforeach
 </ul>
 <div class="mt-6">{{ $books->links() }}</div>
 @endif
@endsection
