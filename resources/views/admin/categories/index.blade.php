@extends('admin.layout')
@section('title', 'Kategori')

@section('content')
<section class="card card-pad mb-6">
    <h2 class="!text-lg">Tambah kategori</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-4 grid gap-4 sm:grid-cols-3 sm:items-start">
        @csrf
        <div>
            <label class="label" for="name">Nama kategori</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="field @error('name') is-invalid @enderror">
            @error('name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="icon">Ikon (kelas Bootstrap Icons)</label>
            <input id="icon" type="text" name="icon" value="{{ old('icon') }}" placeholder="bi-briefcase" class="field">
            <p class="help">Contoh: bi-palette, bi-camera. Daftar ikon: icons.getbootstrap.com</p>
        </div>
        <div class="sm:pt-[26px]"><button class="btn btn-primary">Tambah</button></div>
    </form>
</section>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Ikon</th><th>Nama</th><th>Slug</th><th>Jumlah jasa</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td><span class="grid h-10 w-10 place-items-center rounded-lg bg-g100 text-lg text-g700"><i class="bi {{ $category->icon }}"></i></span></td>
                        <td class="font-medium">{{ $category->name }}</td>
                        <td class="text-mute">{{ $category->slug }}</td>
                        <td>{{ $category->services_count }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-outline btn-sm">Ubah</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-mute">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
