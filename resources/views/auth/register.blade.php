@extends('layouts.plain')
@section('title', 'Daftar - Gawean')

@section('content')
<div class="wrap grid min-h-[calc(100vh-4rem)] items-center gap-12 py-10 lg:grid-cols-2">
    <div class="mx-auto w-full max-w-md">
        <h1>Buat akun Gawean</h1>
        <p class="mt-2 text-mute">Gratis. Setelah daftar, kamu memilih mau jadi client, freelancer, atau keduanya.</p>

        <form method="POST" action="{{ route('register') }}" class="card card-pad mt-8 space-y-5">
            @csrf
            <div>
                <label for="name" class="label">Nama lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255"
                       class="field @error('name') is-invalid @enderror" placeholder="Nama lengkap">
                @error('name')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                       class="field @error('email') is-invalid @enderror" placeholder="nama@email.com">
                @error('email')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <div class="relative">
                    <input id="password" type="password" name="password" autocomplete="new-password" required
                           class="field pr-11 @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter">
                    <button type="button" data-toggle-pass aria-label="Tampilkan password" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-mute hover:text-g700"><i class="bi bi-eye"></i></button>
                </div>
                @error('password')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Konfirmasi password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="field" placeholder="Ulangi password">
            </div>
            @error('roles')<div class="err">{{ $message }}</div>@enderror
            <button class="btn btn-primary btn-block">Daftar</button>
        </form>

        <p class="mt-6 text-center text-sm text-mute">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-g700 underline">Masuk</a></p>
    </div>

    <aside class="hidden rounded-2xl bg-g800 p-10 text-white lg:block">
        <h2 class="text-white">Kenapa Gawean?</h2>
        <ul class="mt-8 space-y-6">
            <li class="flex gap-4"><i class="bi bi-mortarboard-fill mt-1 text-2xl text-g300"></i><div><strong class="block">Freelancer adalah mahasiswa</strong><span class="text-g200">Desain, video, foto, presentasi, sampai website dari kampusmu.</span></div></li>
            <li class="flex gap-4"><i class="bi bi-shield-lock-fill mt-1 text-2xl text-g300"></i><div><strong class="block">Dana ditahan dulu</strong><span class="text-g200">Pembayaran diverifikasi admin dan baru cair setelah pesanan selesai.</span></div></li>
            <li class="flex gap-4"><i class="bi bi-chat-dots-fill mt-1 text-2xl text-g300"></i><div><strong class="block">Chat langsung</strong><span class="text-g200">Diskusikan kebutuhanmu sebelum dan sesudah memesan.</span></div></li>
        </ul>
    </aside>
</div>
@endsection
