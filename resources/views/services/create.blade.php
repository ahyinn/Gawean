@extends('layouts.app')
@section('title', 'Tambah jasa - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><a href="{{ route('services.mine') }}">Jasa saya</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Tambah jasa</span></div>
    <h1>Tambah jasa</h1>
    <p class="mt-1 text-mute">Isi detail jasa yang ingin kamu tawarkan.</p>
    <div class="card card-pad mt-8 max-w-3xl">
        <form method="POST" action="{{ route('services.store') }}" enctype="multipart/form-data">
            
            @include('services._form')
        </form>
    </div>
</div>
@endsection
