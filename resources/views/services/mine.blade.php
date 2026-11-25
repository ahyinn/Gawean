@extends('layouts.app')
@section('title', 'Jasa Saya - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Jasa saya</span></div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1>Jasa saya</h1>
            <p class="mt-1 text-mute">Kelola jasa yang kamu tawarkan di Gawean.</p>
        </div>
        <a href="{{ route('services.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah jasa</a>
    </div>

    <div class="mt-8">
        @if($services->isEmpty())
            <div class="card border-dashed p-12 text-center">
                <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-briefcase"></i></span>
                <h3>Belum ada jasa</h3>
                <p class="mx-auto mt-1 max-w-md text-mute">Tambahkan jasa pertamamu supaya client bisa menemukan dan memesannya.</p>
                <a href="{{ route('services.create') }}" class="btn btn-primary mt-5">Tambah jasa</a>
            </div>
        @else
            <ul class="space-y-3">
                @foreach($services as $service)
                    <li class="card flex flex-wrap items-center gap-4 p-4">
                        <div class="h-16 w-24 shrink-0 overflow-hidden rounded-lg bg-g100">
                            @if($service->image)
                                <img src="{{ asset('storage/'.$service->image) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <div class="grid h-full w-full place-items-center bg-gradient-to-br from-g100 to-g300 text-2xl text-g700"><i class="bi {{ $service->category->icon }}"></i></div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('services.show', $service) }}" class="line-2 font-head text-base font-bold hover:text-g700 hover:underline">{{ $service->title }}</a>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                <span class="pill pill-ok">{{ $service->category->name }}</span>
                                <strong class="font-head text-g800">Rp {{ number_format($service->price, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('services.edit', $service) }}" class="btn btn-outline btn-sm"><i class="bi bi-pencil"></i> Ubah</a>
                            <form method="POST" action="{{ route('services.destroy', $service) }}" onsubmit="return confirm('Hapus jasa ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
