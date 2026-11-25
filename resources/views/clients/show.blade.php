@extends('layouts.app')
@section('title', $client->name.' - Gawean')

@section('content')
@php [$jurusan, $kampus] = $client->campusParts(); @endphp
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">{{ $client->name }}</span></div>

    <div class="card card-pad max-w-3xl">
        <div class="flex flex-wrap items-center gap-5">
            <x-avatar :user="$client" :size="96" />
            <div class="min-w-0 flex-1">
                <span class="pill pill-info">Client Gawean</span>
                <h1 class="mt-2 !text-3xl">{{ $client->name }}</h1>
                @if($client->campus)
                    <div class="mt-1 text-mute">{{ $jurusan }}@if($kampus !== '') &middot; <strong class="text-ink">{{ $kampus }}</strong>@endif</div>
                @endif
                <div class="mt-1 text-sm text-mute"><i class="bi bi-calendar3"></i> Bergabung {{ \App\Support\Waktu::lokal($client->created_at)->translatedFormat('F Y') }}</div>
            </div>
        </div>

        <h2 class="mt-8 !text-lg">Tentang</h2>
        <p class="mt-2 whitespace-pre-line break-words">{{ $client->bio ?: 'Client ini belum menulis deskripsi.' }}</p>

        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                @if(auth()->id() === $client->id)
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Ubah profil</a>
                @endif
            @endauth
            <x-chat-button :target="$client" class="btn btn-outline" />
        </div>
    </div>
</div>
@endsection
