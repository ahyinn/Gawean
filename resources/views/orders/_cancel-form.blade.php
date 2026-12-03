{{-- Tombol batal pesanan (pembeli). Hanya tampil kalau pesanan belum dibayar / bukti ditolak admin.
     Butuh: $order. Opsional: $class --}}
@if($order->canBeCancelled() && $order->buyer_id === auth()->id())
    <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini? Pesanan yang dibatalkan tidak bisa diaktifkan lagi.')" class="inline-block">
        @csrf @method('PATCH')
        <button class="{{ $class ?? 'btn btn-danger btn-sm' }}"><i class="bi bi-x-circle"></i> Batalkan pesanan</button>
    </form>
@endif
