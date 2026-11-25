@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    @foreach([
        ['bi-people', 'Total pengguna', $stats['users'], null],
        ['bi-lightning-charge', 'Freelancer', $stats['freelancers'], null],
        ['bi-briefcase', 'Total jasa', $stats['services'], null],
        ['bi-bag-check', 'Total pesanan', $stats['orders'], null],
        ['bi-hourglass-split', 'Menunggu verifikasi', $stats['pending_payments'], route('admin.payments')],
    ] as [$icon, $label, $value, $href])
        @php $tag = $href ? 'a' : 'div'; @endphp
        <{{ $tag }} @if($href) href="{{ $href }}" @endif class="card block p-5 {{ $href ? 'transition hover:-translate-y-0.5 hover:border-g600 hover:shadow-lift' : '' }}">
            <div class="flex items-center gap-2 text-sm text-mute"><i class="bi {{ $icon }} text-g600"></i> {{ $label }}</div>
            <div class="mt-2 font-head text-3xl font-extrabold {{ $href && $value > 0 ? 'text-bad' : 'text-ink' }}">{{ $value }}</div>
        </{{ $tag }}>
    @endforeach
</div>

<section class="card mt-8 overflow-hidden">
    <div class="flex items-center justify-between border-b border-line px-5 py-4">
        <h2 class="!text-lg">Pesanan terbaru</h2>
        <a href="{{ route('admin.orders') }}" class="text-sm font-semibold text-g700 hover:underline">Lihat semua</a>
    </div>
    @if($recentOrders->isEmpty())
        <p class="p-8 text-center text-mute">Belum ada pesanan.</p>
    @else
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Jasa</th><th>Pembeli</th><th>Harga</th><th>Status</th><th>Tanggal</th></tr></thead>
                <tbody>
                    @foreach($recentOrders as $order)
                        <tr>
                            <td class="font-medium">{{ $order->service->title }}</td>
                            <td>{{ $order->buyer->name }}</td>
                            <td class="whitespace-nowrap font-semibold">Rp {{ number_format($order->price, 0, ',', '.') }}</td>
                            <td><x-order-badge :status="$order->status" /></td>
                            <td class="whitespace-nowrap text-mute">{{ $order->created_at->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
