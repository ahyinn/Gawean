@extends('layouts.plain')
@section('title', 'Jadi freelancer - Gawean')
@section('exit')
    <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-sm font-semibold hover:bg-g100">Keluar</a>
@endsection

@section('content')
@php
    [$jurusanLama, $kampusLama] = $user->campusParts();
    $skillsValue = old('skills', $user->skills ?? []);
    $skillsValue = is_array($skillsValue) ? implode(', ', $skillsValue) : $skillsValue;
    $skillsError = $errors->first('skills') ?: $errors->first('skills.*');
@endphp

<div class="h-1.5 w-full bg-line"><div data-progress class="h-full bg-g800 transition-all duration-300" style="width:33%"></div></div>

<div class="wrap py-10">
    <form method="POST" action="{{ route('seller.store') }}" enctype="multipart/form-data" data-wizard class="mx-auto max-w-2xl">
        @csrf
        <div class="text-center">
            <p class="text-sm font-semibold text-g700" data-step-label>Langkah 1 dari 4</p>
            <h1 class="mt-1">Buat profil freelancermu</h1>
            <p class="mt-2 text-mute">Profil yang lengkap membuat client lebih percaya. Kamu bisa mengubahnya lagi kapan saja.</p>
        </div>

        <div class="card card-pad mt-8">
            {{-- Langkah 1 --}}
            <section data-step class="space-y-5">
                <h2>Foto dan nama</h2>
                <div class="flex flex-wrap items-center gap-5" data-drop>
                    <x-avatar :user="$user" :size="88" />
                    <div class="min-w-0 flex-1">
                        <label for="photo" class="label">Foto profil <span class="font-normal text-mute">(opsional)</span></label>
                        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-g100 file:px-4 file:py-2 file:font-medium file:text-g800 hover:file:bg-g200 @error('photo') is-invalid @enderror">
                        <p class="help">JPG, PNG, atau WEBP, maksimal 2 MB.</p>
                        @error('photo')<div class="err">{{ $message }}</div>@enderror
                        <span data-drop-name class="help block"></span>
                    </div>
                </div>
                <div>
                    <label for="name" class="label">Nama</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required class="field @error('name') is-invalid @enderror">
                    @error('name')<div class="err">{{ $message }}</div>@enderror
                </div>
            </section>

            {{-- Langkah 2 --}}
            <section data-step class="space-y-5">
                <h2>Tentang kamu</h2>
                <div>
                    <label for="bio" class="label">Bio</label>
                    <textarea id="bio" name="bio" rows="5" maxlength="1000" class="field @error('bio') is-invalid @enderror"
                              placeholder="Ceritakan keahlian, pengalaman, dan apa yang kamu tawarkan">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="jurusan" class="label">Jurusan</label>
                        <input id="jurusan" type="text" name="jurusan" value="{{ old('jurusan', $jurusanLama) }}" maxlength="100"
                               class="field @error('jurusan') is-invalid @enderror" placeholder="Mis. Teknik Informatika">
                        @error('jurusan')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label for="kampus" class="label">Kampus</label>
                        <input id="kampus" type="text" name="kampus" value="{{ old('kampus', $kampusLama) }}" maxlength="100"
                               class="field @error('kampus') is-invalid @enderror" placeholder="Mis. Universitas Maritim Raja Ali Haji">
                        @error('kampus')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="help">Jurusan dan kampus diisi berpasangan (keduanya, atau kosongkan keduanya).</p>
            </section>

            {{-- Langkah 3 --}}
            <section data-step class="space-y-5">
                <h2>Keahlian</h2>
                <div>
                    <label for="skills" class="label">Keahlian utama</label>
                    <input id="skills" type="text" name="skills" value="{{ $skillsValue }}" class="field @if($skillsError) is-invalid @endif"
                           placeholder="Mis. Logo Design, Figma, Branding">
                    @if($skillsError)<div class="err">{{ $skillsError }}</div>@endif
                    <p class="help">Pisahkan dengan koma. Maksimal 8 keahlian, tiap keahlian maksimal 30 karakter.</p>
                </div>
            </section>

            {{-- Langkah 4 --}}
            <section data-step class="space-y-5">
                <h2>Pencairan dana</h2>
                @include('profile._payout', ['user' => $user])
                <div class="rounded-xl bg-g100 p-4 text-sm text-g800">
                    <i class="bi bi-info-circle mr-1"></i> Setelah menyimpan, kamu akan diarahkan untuk menambahkan jasa pertamamu.
                </div>
            </section>
        </div>

        <div class="mt-6 flex items-center justify-between">
            <button type="button" data-prev class="btn btn-outline"><i class="bi bi-arrow-left"></i> Kembali</button>
            <span></span>
            <button type="button" data-next class="btn btn-primary">Lanjut <i class="bi bi-arrow-right"></i></button>
            <button type="submit" data-finish class="btn btn-primary" hidden>Simpan &amp; jadi freelancer</button>
        </div>
    </form>
</div>
@endsection
