@extends('admin.layout')
@section('title', 'Ubah kategori')

@section('content')
<div class="card card-pad max-w-xl">
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="space-y-5">
        @csrf @method('PUT')
        <div>
            <label class="label" for="name">Nama kategori</label>
            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" class="field @error('name') is-invalid @enderror">
            @error('name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="icon">Ikon (kelas Bootstrap Icons)</label>
            <input id="icon" type="text" name="icon" value="{{ old('icon', $category->icon) }}" class="field">
        </div>
        <div class="flex gap-3">
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
