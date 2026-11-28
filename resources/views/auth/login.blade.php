@extends('layouts.app')
@section('title', 'Masuk — RakBuku')

@section('content')
 <div class="max-w-md mx-auto py-8">
 <h1 class="text-2xl font-extrabold mb-1">Masuk yuk </h1>
 <p class="text-muted text-sm mb-6">Biara favorit dan posisi bacamu aman.</p>

 <form method="POST" action="{{ route('login') }}" class="rounded-xl bg-surface border border-ink/10 p-6 space-y-4">
 @csrf
 <div>
 <label for="email" class="block text-sm font-bold mb-1">Email</label>
 <input id="email" name="email" type="email" required value="{{ old('email') }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="password" class="block text-sm font-bold mb-1">Password</label>
 <input id="password" name="password" type="password" required
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <label class="flex items-center gap-2 text-sm text-muted">
 <input type="checkbox" name="remember" class="rounded"> Biarkan aku tetap masuk
 </label>
 <button class="w-full rounded-full bg-lavender py-2.5 font-bold text-ink hover:opacity-90">Masuk</button>
 <p class="text-sm text-muted text-center">Belum punya akun? <a href="{{ route('register') }}" class="text-grape font-bold hover:underline">Daftar dulu</a></p>
 </form>
 </div>
@endsection
