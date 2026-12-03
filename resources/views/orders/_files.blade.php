{{-- Daftar file satu pengiriman hasil. Butuh: $order, $delivery --}}
@php $images = $delivery->files->filter(fn ($f) => $f->isPreviewable()); @endphp
@if($images->isNotEmpty())
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        @foreach($images as $img)
            <a href="{{ route('orders.file', [$order, $img, 'lihat' => 1]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-line bg-mist/50" title="Buka ukuran penuh">
                <img src="{{ route('orders.file', [$order, $img, 'lihat' => 1]) }}" alt="{{ $img->original_name }}" loading="lazy" class="max-h-72 w-full object-contain">
            </a>
        @endforeach
    </div>
@endif
<ul class="mt-3 space-y-2">
    @foreach($delivery->files as $f)
        <li class="flex items-center gap-3 rounded-lg border border-line bg-white p-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-g100 text-xl text-g700"><i class="bi {{ $f->icon() }}"></i></span>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-semibold" title="{{ $f->original_name }}">{{ $f->original_name }}</div>
                <div class="text-xs text-mute">{{ $f->humanSize() }}</div>
            </div>
            @if($f->isPreviewable())
                <a href="{{ route('orders.file', [$order, $f, 'lihat' => 1]) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="bi bi-eye"></i> Lihat</a>
            @endif
            <a href="{{ route('orders.file', [$order, $f]) }}" class="btn btn-outline btn-sm"><i class="bi bi-download"></i> Unduh</a>
        </li>
    @endforeach
</ul>
