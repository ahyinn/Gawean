@extends('layouts.app')
@section('title', 'Ubah Profil - Gawean')

@section('content')
@php
    [$jurusanLama, $kampusLama] = $user->campusParts();
    $skillsValue = old('skills', $user->skills ?? []);
    $skillsValue = is_array($skillsValue) ? implode(', ', $skillsValue) : $skillsValue;
    $skillsError = $errors->first('skills') ?: $errors->first('skills.*');
    $completion = $user->profileCompletion();
@endphp
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Ubah profil</span></div>
    <h1>Ubah profil</h1>
    <p class="mt-1 text-mute">Atur nama, foto, dan info kampus yang tampil di profil publikmu.</p>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <aside class="lg:col-span-1">
            <div class="card card-pad text-center">
                <x-avatar :user="$user" :size="112" class="mx-auto mb-4" />
                <h2 class="!text-xl">{{ $user->name }}</h2>
                <p class="break-all text-sm text-mute">{{ $user->email }}</p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    @if($user->is_freelancer)<span class="pill pill-ok"><i class="bi bi-lightning-charge-fill"></i> Freelancer</span>@endif
                    @if($user->is_client)<span class="pill pill-info">Client</span>@endif
                </div>

                <div class="mt-5 text-left">
                    <div class="mb-1.5 flex justify-between text-sm"><span class="font-medium">Kelengkapan profil</span><strong class="text-g700">{{ $completion['percent'] }}%</strong></div>
                    <div class="h-2 overflow-hidden rounded-full bg-mist ring-1 ring-line"><div class="h-full rounded-full bg-g700" style="width:{{ $completion['percent'] }}%"></div></div>
                </div>

                <div class="mt-5 space-y-2">
                    @if($user->is_freelancer)<a href="{{ route('freelancers.show', $user) }}" class="btn btn-outline btn-sm btn-block">Lihat profil freelancer</a>@endif
                    @if($user->is_client)<a href="{{ route('clients.show', $user) }}" class="btn btn-outline btn-sm btn-block">Lihat profil client</a>@endif
                </div>

                @if($user->photo)
                    <form method="POST" action="{{ route('profile.photo.destroy') }}" class="mt-3" onsubmit="return confirm('Hapus foto profil?')">
                        @csrf @method('DELETE')
                        <button class="text-sm font-medium text-bad hover:underline"><i class="bi bi-trash"></i> Hapus foto</button>
                    </form>
                @endif
            </div>
        </aside>

        <div class="lg:col-span-2">
            <div class="card card-pad">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf @method('PUT')

                    <div data-drop>
                        <label class="label" for="photo">Foto profil</label>
                        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-g100 file:px-4 file:py-2 file:font-medium file:text-g800 hover:file:bg-g200 @error('photo') is-invalid @enderror">
                        <p class="help">JPG, PNG, atau WEBP. Maksimal 2 MB. Memilih foto baru akan mengganti yang lama.</p>
                        <span data-drop-name class="help block"></span>
                        <img data-drop-preview hidden alt="Pratinjau foto" class="mt-3 h-24 w-24 rounded-full border border-line object-cover">
                        @error('photo')<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label class="label" for="name">Nama</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required class="field @error('name') is-invalid @enderror">
                        @error('name')<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label class="label" for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="4" maxlength="1000" class="field @error('bio') is-invalid @enderror" placeholder="Ceritakan sedikit tentang dirimu">{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="jurusan">Jurusan</label>
                            <input type="text" id="jurusan" name="jurusan" value="{{ old('jurusan', $jurusanLama) }}" maxlength="100" class="field @error('jurusan') is-invalid @enderror" placeholder="Mis. Teknik Informatika">
                            @error('jurusan')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="label" for="kampus">Kampus</label>
                            <input type="text" id="kampus" name="kampus" value="{{ old('kampus', $kampusLama) }}" maxlength="100" class="field @error('kampus') is-invalid @enderror" placeholder="Mis. Universitas Maritim Raja Ali Haji">
                            @error('kampus')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <p class="help sm:col-span-2 !mt-0">Jurusan dan kampus diisi berpasangan (keduanya, atau kosongkan keduanya).</p>
                    </div>

                    @if($user->is_freelancer)
                        <div>
                            <label class="label" for="skills">Keahlian</label>
                            <input type="text" id="skills" name="skills" value="{{ $skillsValue }}" class="field @if($skillsError) is-invalid @endif" placeholder="Mis. Logo Design, Figma, Branding">
                            @if($skillsError)<div class="err">{{ $skillsError }}</div>@endif
                            <p class="help">Pisahkan dengan koma. Maksimal 8 keahlian, tiap keahlian maksimal 30 karakter.</p>
                        </div>

                    @endif

                    @if($user->is_freelancer || $user->is_client)
                        @unless($user->hasPayoutAccount())
                            <div class="rounded-xl border border-warn/30 bg-warn-soft p-3 text-sm"><i class="bi bi-exclamation-triangle"></i> Kamu belum mengisi rekening / e-wallet. {{ $user->is_freelancer ? 'Isi dulu supaya bisa menerima pesanan dan pembayaran.' : 'Isi dulu supaya bisa memesan jasa.' }}</div>
                        @endunless
                        @include('profile._payout', ['user' => $user])
                    @endif

                    <div class="flex flex-wrap gap-3 pt-2">
                        <button class="btn btn-primary px-8">Simpan perubahan</button>
                        <a href="{{ route('profile.edit') }}" class="btn btn-outline">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
