@extends('layouts.app')
@section('title', 'Daftar — RakBuku')

@section('content')
 <div class="max-w-md mx-auto py-8">
 <h1 class="text-2xl font-extrabold mb-1">Bikin akun baru </h1>
 <p class="text-muted text-sm mb-6">Gratis, dan rak bukumu bisa mulai diisi.</p>

 <form method="POST" action="{{ route('register') }}" class="rounded-xl bg-surface border border-ink/10 p-6 space-y-4">
 @csrf
 <div>
 <label for="name" class="block text-sm font-bold mb-1">Nama</label>
 <input id="name" name="name" type="text" required value="{{ old('name') }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="email" class="block text-sm font-bold mb-1">Email</label>
 <input id="email" name="email" type="email" required value="{{ old('email') }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="password" class="block text-sm font-bold mb-1">Password</label>
 <input id="password" name="password" type="password" required minlength="8"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 <p class="text-xs text-muted mt-1">Minimal 8 karakter, ya.</p>
 </div>
 <div>
 <label for="password_confirmation" class="block text-sm font-bold mb-1">Ulangi password</label>
 <input id="password_confirmation" name="password_confirmation" type="password" required
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <button class="w-full rounded-full bg-lavender py-2.5 font-bold text-ink hover:opacity-90">Daftar</button>
 <p class="text-sm text-muted text-center">Sudah punya akun? <a href="{{ route('login') }}" class="text-grape font-bold hover:underline">Masuk</a></p>
 </form>
 </div>
@endsection
