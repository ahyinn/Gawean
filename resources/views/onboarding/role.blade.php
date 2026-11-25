@extends('layouts.plain')
@section('title', 'Pilih peran - Gawean')

@section('content')
<div class="wrap flex min-h-[calc(100vh-4rem)] items-center justify-center py-10">
    <div class="w-full max-w-3xl">
        <div class="text-center">
            <h1>{{ \Illuminate\Support\Str::before($user->name, ' ') }}, apa tujuanmu di Gawean?</h1>
            <p class="mt-2 text-mute">Pilih salah satu atau keduanya. Kamu bisa menambah peran lain kapan saja.</p>
        </div>

        <form method="POST" action="{{ route('onboarding.storeRole') }}" data-require-one class="mt-10">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach([
                    ['client', 'bi-search-heart', 'Saya client', 'Mencari freelancer mahasiswa untuk mengerjakan desain, video, foto, presentasi, atau website.', $user->is_client],
                    ['freelancer', 'bi-lightning-charge-fill', 'Saya freelancer', 'Menawarkan keahlianku sebagai jasa dan menerima pesanan dari client.', $user->is_freelancer],
                ] as [$value, $icon, $title, $desc, $has])
                    <label class="relative block cursor-pointer">
                        <input type="checkbox" name="roles[]" value="{{ $value }}" class="peer sr-only" @checked($has || in_array($value, old('roles', [])))>
                        <span class="absolute right-4 top-4 grid h-6 w-6 place-items-center rounded-md border-2 border-line bg-white text-transparent transition peer-checked:border-g700 peer-checked:bg-g700 peer-checked:text-white"><i class="bi bi-check-lg text-sm"></i></span>
                        <span class="card block h-full p-6 transition hover:border-g600 peer-checked:border-g700 peer-checked:ring-2 peer-checked:ring-g700/30 peer-focus-visible:ring-2 peer-focus-visible:ring-g700">
                            <span class="mb-4 grid h-14 w-14 place-items-center rounded-xl bg-g100 text-3xl text-g700"><i class="bi {{ $icon }}"></i></span>
                            <span class="block font-head text-xl font-bold">{{ $title }}</span>
                            <span class="mt-1 block text-mute">{{ $desc }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('roles')<div class="err mt-3 text-center">{{ $message }}</div>@enderror

            <div class="mt-8 flex justify-end">
                <button type="submit" data-require-submit class="btn btn-primary px-8">Lanjut</button>
            </div>
        </form>
    </div>
</div>
@endsection
