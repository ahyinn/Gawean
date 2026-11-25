@extends('admin.layout')
@section('title', 'Jasa')

@section('content')
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Judul</th><th>Freelancer</th><th>Kategori</th><th>Harga</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse($services as $service)
                    <tr>
                        <td class="min-w-[220px] font-medium">{{ $service->title }}</td>
                        <td>{{ $service->user->name }}</td>
                        <td><span class="pill pill-ok">{{ $service->category->name }}</span></td>
                        <td class="whitespace-nowrap font-semibold">Rp {{ number_format($service->price, 0, ',', '.') }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('services.show', $service) }}" target="_blank" class="btn btn-outline btn-sm">Lihat</a>
                                <form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('Hapus jasa ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-mute">Belum ada jasa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-6">{{ $services->links() }}</div>
@endsection
