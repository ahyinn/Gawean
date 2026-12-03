{{-- Badge status pesanan. <x-order-badge :status="$order->status" /> --}}
@props(['status'])
@if($status === 'menunggu')
    <span class="pill pill-warn"><i class="bi bi-hourglass-split"></i> Menunggu konfirmasi</span>
@elseif($status === 'diterima')
    <span class="pill pill-info"><i class="bi bi-check2-circle"></i> Diterima</span>
@elseif($status === 'dibatalkan')
    <span class="pill pill-mute"><i class="bi bi-slash-circle"></i> Dibatalkan</span>
@elseif($status === 'revisi')
    <span class="pill pill-warn"><i class="bi bi-arrow-repeat"></i> Revisi diminta</span>
@elseif($status === 'dikirim')
    <span class="pill pill-info"><i class="bi bi-box-seam"></i> Hasil dikirim</span>
@elseif($status === 'selesai')
    <span class="pill pill-ok"><i class="bi bi-check2-all"></i> Selesai</span>
@else
    <span class="pill pill-bad"><i class="bi bi-x-circle"></i> Ditolak</span>
@endif
