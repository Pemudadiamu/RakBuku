@extends('layouts.app')
@section('title', 'Katalog lagi sibuk — RakBuku')

@section('content')
    <div class="max-w-md mx-auto py-16 text-center">
        <h1 class="text-2xl font-extrabold mb-2">Waduh, katalognya lagi susah dihubungi</h1>
        <p class="text-muted mb-6">Penyedia datanya ({{ request()->segment(2) === 'gutendex' ? 'Gutendex / Project Gutenberg' : 'Google Books' }}) sedang tidak merespons. Coba buka halaman ini lagi sebentar lagi, ya.</p>
        <div class="flex gap-2 justify-center">
            <a href="{{ url()->previous() ?: route('home') }}" class="rounded-full bg-lavender px-5 py-2 font-bold text-ink hover:opacity-90">Kembali</a>
            <a href="{{ url()->current() }}" class="rounded-full bg-sage px-5 py-2 font-bold text-ink hover:opacity-90">Coba lagi</a>
        </div>
    </div>
@endsection
