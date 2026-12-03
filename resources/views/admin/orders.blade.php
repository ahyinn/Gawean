@extends('admin.layout')
@section('title', 'Semua pesanan')

@section('content')
<div class="space-y-4">
    @forelse($orders as $order)
        <article class="card p-5">
            <div class="grid gap-5 lg:grid-cols-[120px_1fr_220px_280px]">
                <div>
                    @if($order->payment_proof)
                        <a href="{{ route('orders.proof', $order) }}" target="_blank" class="block overflow-hidden rounded-lg border border-line">
                            <img src="{{ route('orders.proof', $order) }}" alt="Bukti pembayaran" class="aspect-square w-full object-cover">
                        </a>
                        <a href="{{ route('orders.proof', $order) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-g700 hover:underline">Lihat penuh</a>
                    @else
                        <div class="grid aspect-square place-items-center rounded-lg border border-dashed border-line text-center text-xs text-mute"><span><i class="bi bi-image block text-xl"></i> Belum ada bukti</span></div>
                    @endif
                </div>

                <div class="min-w-0 space-y-1 text-sm">
                    <div class="font-head text-base font-bold">{{ $order->service->title }}</div>
                    <div><span class="text-mute">Freelancer:</span> {{ $order->service->user->name }}</div>
                    <div><span class="text-mute">Pembeli:</span> {{ $order->buyer->name }}</div>
                    @if($order->payment_method)<div><span class="text-mute">Metode:</span> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</div>@endif
                    @if($order->note)<div class="break-words"><span class="text-mute">Catatan:</span> {{ $order->note }}</div>@endif
                    <div class="font-head font-bold text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</div>
                    <div class="text-xs text-mute">{{ $order->created_at->format('d M Y, H:i') }}</div>
                </div>

                <div class="space-y-2 text-sm">
                    <div><span class="mb-1 block text-xs text-mute">Status pembayaran</span><x-pay-badge :status="$order->payment_status" /></div>
                    <div><span class="mb-1 block text-xs text-mute">Status pesanan</span><x-order-badge :status="$order->status" /></div>
                </div>

                <div class="space-y-2 text-sm">
                    @if($order->payment_status === 'menunggu_verifikasi')
                        <form method="POST" action="{{ route('admin.payments.verify', $order) }}" class="space-y-2">
                            @csrf @method('PATCH')
                            <p class="rounded-lg border border-warn/30 bg-warn-soft p-2 text-xs">Pastikan bukti valid &amp; nominal sesuai <strong>Rp {{ number_format($order->price, 0, ',', '.') }}</strong></p>
                            <button type="submit" class="btn btn-primary btn-sm btn-block" onclick="return confirm('Verifikasi pembayaran ini dan tahan dana?')"><i class="bi bi-shield-check"></i> Verifikasi &amp; tahan dana</button>
                        </form>
                        <form method="POST" action="{{ route('admin.payments.reject', $order) }}" class="space-y-2">
                            @csrf @method('PATCH')
                            <input type="text" name="reason" class="field !h-9 text-sm" placeholder="Alasan penolakan">
                            <button class="btn btn-danger btn-sm btn-block" onclick="return confirm('Tolak bukti pembayaran ini?')"><i class="bi bi-x-circle"></i> Tolak bukti</button>
                        </form>
                    @elseif($order->payment_status === 'belum_bayar')
                        <p class="text-mute">Menunggu pembeli membayar.</p>
                    @elseif($order->payment_status === 'ditolak_verifikasi')
                        <p class="text-mute">Menunggu pembeli upload ulang bukti.</p>
                    @elseif($order->payment_status === 'held')
                        <p class="text-g800"><i class="bi bi-shield-lock"></i> Sudah diverifikasi, menunggu keputusan freelancer.</p>
                    @elseif($order->payment_status === 'siap_dicairkan')
                        <a href="{{ route('admin.payouts') }}" class="btn btn-primary btn-sm btn-block"><i class="bi bi-cash-coin"></i> Transfer ke freelancer</a>
                    @elseif($order->payment_status === 'dicairkan')
                        <p class="text-g800"><i class="bi bi-check-circle"></i> Pesanan selesai, dana sudah ditransfer ke freelancer.</p>
                    @elseif($order->payment_status === 'menunggu_refund')
                        <a href="{{ route('admin.payouts') }}#refund" class="btn btn-primary btn-sm btn-block"><i class="bi bi-arrow-counterclockwise"></i> Refund ke pembeli</a>
                    @elseif($order->payment_status === 'refunded')
                        <p class="text-mute"><i class="bi bi-arrow-counterclockwise"></i> Pesanan ditolak freelancer, dana dikembalikan.</p>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="card p-12 text-center text-mute"><i class="bi bi-inbox mb-2 block text-3xl"></i>Belum ada pesanan.</div>
    @endforelse
</div>
<div class="mt-6">{{ $orders->links() }}</div>
@endsection
