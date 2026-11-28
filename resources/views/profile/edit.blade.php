@extends('layouts.app')
@section('title', 'Profil — RakBuku')

@section('content')
 <div class="max-w-md mx-auto py-8">
 <h1 class="text-2xl font-extrabold mb-6">Profilmu </h1>

 <form method="POST" action="{{ route('profile.update') }}" class="rounded-xl bg-surface border border-ink/10 p-6 space-y-4">
 @csrf
 @method('PUT')
 <div>
 <label for="name" class="block text-sm font-bold mb-1">Nama</label>
 <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="email" class="block text-sm font-bold mb-1">Email</label>
 <input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="password" class="block text-sm font-bold mb-1">Password baru <span class="font-normal text-muted">(kosongkan kalau nggak diganti)</span></label>
 <input id="password" name="password" type="password" autocomplete="new-password"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <div>
 <label for="password_confirmation" class="block text-sm font-bold mb-1">Ulangi password baru</label>
 <input id="password_confirmation" name="password_confirmation" type="password"
 class="w-full rounded-xl bg-canvas border border-ink/10 px-4 py-2.5">
 </div>
 <button class="w-full rounded-full bg-lavender py-2.5 font-bold text-ink hover:opacity-90">Simpan perubahan</button>
 </form>
 </div>
@endsection
