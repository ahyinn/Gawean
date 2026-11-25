@extends('layouts.app')
@section('title', 'Pengaturan akun - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Pengaturan akun</span></div>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1>Pengaturan akun</h1>
            <p class="mt-1 text-mute">{{ $user->email }}</p>
        </div>
        <a href="{{ route('profile.edit') }}" class="btn btn-outline"><i class="bi bi-pencil-square"></i> Ubah profil</a>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        {{-- Informasi pribadi --}}
        <section class="card card-pad">
            <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-g100 text-xl text-g700"><i class="bi bi-person-lines-fill"></i></span>
            <h2 class="!text-lg">Informasi pribadi</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-mute">Nama</dt><dd class="font-medium">{{ $user->name }}</dd></div>
                <div><dt class="text-mute">Email</dt><dd class="font-medium break-all">{{ $user->email }}</dd></div>
                <div><dt class="text-mute">Bergabung</dt><dd class="font-medium">{{ \App\Support\Waktu::lokal($user->created_at)->translatedFormat('F Y') }}</dd></div>
            </dl>
            <a href="{{ route('profile.edit') }}" class="btn btn-outline btn-sm mt-5">Ubah nama, foto, dan bio</a>
        </section>

        {{-- Peran --}}
        <section class="card card-pad">
            <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-g100 text-xl text-g700"><i class="bi bi-people-fill"></i></span>
            <h2 class="!text-lg">Peran akun</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @if($user->is_client)<span class="pill pill-info"><i class="bi bi-search-heart"></i> Client</span>@endif
                @if($user->is_freelancer)<span class="pill pill-ok"><i class="bi bi-lightning-charge-fill"></i> Freelancer</span>@endif
                @if(! $user->is_client && ! $user->is_freelancer)<span class="pill pill-mute">Belum dipilih</span>@endif
            </div>
            <div class="mt-5 space-y-2">
                @unless($user->is_freelancer)
                    <a href="{{ route('seller.create') }}" class="btn btn-primary btn-sm btn-block">Jadi freelancer</a>
                @endunless
                @unless($user->is_client)
                    <form method="POST" action="{{ route('onboarding.storeRole') }}">
                        @csrf
                        <input type="hidden" name="roles[]" value="client">
                        <button class="btn btn-outline btn-sm btn-block">Aktifkan peran client</button>
                    </form>
                @endunless
                @if($user->is_client && $user->is_freelancer)
                    <p class="text-sm text-mute">Kamu sudah memakai kedua peran.</p>
                @endif
            </div>
        </section>

        {{-- Keamanan --}}
        <section class="card card-pad">
            <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-g100 text-xl text-g700"><i class="bi bi-shield-lock-fill"></i></span>
            <h2 class="!text-lg">Keamanan akun</h2>
            <form method="POST" action="{{ route('account.password') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <div>
                    <label for="current_password" class="label">Password saat ini</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="field @error('current_password') is-invalid @enderror">
                    @error('current_password')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="password" class="label">Password baru</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" class="field @error('password') is-invalid @enderror">
                    @error('password')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi password baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="field">
                </div>
                <button class="btn btn-primary btn-sm btn-block">Ubah password</button>
            </form>
        </section>
    </div>
</div>
@endsection
