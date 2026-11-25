@extends('layouts.app')
@section('title', 'Leaderboard - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Leaderboard</span></div>
    <h1>Freelancer terlaris</h1>
    <p class="mt-2 max-w-2xl text-mute">Top 10, diurutkan dari jumlah pesanan berstatus selesai. Jika jumlahnya sama, freelancer dengan rating lebih tinggi berada di atas.</p>

    <div class="card card-pad mt-8 max-w-3xl">
        @if($topSellers->isEmpty())
            <div class="py-10 text-center">
                <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-trophy"></i></span>
                <h3>Belum ada pesanan yang selesai</h3>
                <p class="mt-1 text-mute">Leaderboard terisi begitu freelancer menyelesaikan pesanan pertamanya.</p>
                <a href="{{ route('home') }}" class="btn btn-primary mt-5">Jelajah jasa</a>
            </div>
        @else
            @include('leaderboard._list', ['users' => $topSellers])
        @endif
    </div>
</div>
@endsection
