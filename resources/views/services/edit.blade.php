@extends('layouts.app')
@section('title', 'Ubah jasa - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><a href="{{ route('services.mine') }}">Jasa saya</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Ubah jasa</span></div>
    <h1>Ubah jasa</h1>
    <p class="mt-1 text-mute">Perbarui detail jasamu.</p>
    <div class="card card-pad mt-8 max-w-3xl">
        <form method="POST" action="{{ route('services.update', $service) }}" enctype="multipart/form-data">
            @method('PUT')
            @include('services._form')
        </form>
    </div>
</div>
@endsection
