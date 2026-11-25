@extends('layouts.plain')
@section('title', 'Masuk - Gawean')

@section('content')
<div class="wrap grid min-h-[calc(100vh-4rem)] items-center gap-12 py-10 lg:grid-cols-2">
    <div class="mx-auto w-full max-w-md">
        <h1>Masuk ke Gawean</h1>
        <p class="mt-2 text-mute">Lanjutkan memesan atau mengelola jasamu.</p>

        <form method="POST" action="{{ route('login') }}" class="card card-pad mt-8 space-y-5">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                       class="field @error('email') is-invalid @enderror" placeholder="nama@email.com">
                @error('email')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <div class="relative">
                    <input id="password" type="password" name="password" autocomplete="current-password" required class="field pr-11" placeholder="Masukkan password">
                    <button type="button" data-toggle-pass aria-label="Tampilkan password" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-mute hover:text-g700"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-line text-g700 focus:ring-g700"> Ingat saya
            </label>
            <button class="btn btn-primary btn-block">Masuk</button>
        </form>

        <p class="mt-6 text-center text-sm text-mute">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-g700 underline">Daftar</a></p>
    </div>

    <aside class="hidden rounded-2xl bg-g800 p-10 text-white lg:block">
        <h2 class="text-white">Cara kerja pemesanan di Gawean</h2>
        <ol class="mt-8 space-y-6">
            <li class="flex gap-4"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-g700 font-bold">1</span><div><strong class="block">Pesan &amp; bayar</strong><span class="text-g200">Pilih jasa, kirim pesanan, lalu unggah bukti transfer.</span></div></li>
            <li class="flex gap-4"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-g700 font-bold">2</span><div><strong class="block">Admin memverifikasi</strong><span class="text-g200">Dana ditahan Gawean dan pesanan diteruskan ke freelancer.</span></div></li>
            <li class="flex gap-4"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-g700 font-bold">3</span><div><strong class="block">Dikerjakan &amp; selesai</strong><span class="text-g200">Freelancer menerima, mengerjakan, lalu menandai pesanan selesai.</span></div></li>
        </ol>
    </aside>
</div>
@endsection
