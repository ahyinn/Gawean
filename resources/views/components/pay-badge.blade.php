{{-- Badge status pembayaran. <x-pay-badge :status="$order->payment_status" /> --}}
@props(['status'])
@switch($status)
    @case('belum_bayar')          <span class="pill pill-warn"><i class="bi bi-exclamation-circle-fill"></i> Belum bayar</span> @break
    @case('menunggu_verifikasi')  <span class="pill pill-info"><i class="bi bi-hourglass-split"></i> Menunggu verifikasi</span> @break
    @case('ditolak_verifikasi')   <span class="pill pill-bad"><i class="bi bi-x-circle-fill"></i> Bukti ditolak</span> @break
    @case('held')                 <span class="pill pill-solid"><i class="bi bi-shield-lock-fill"></i> Dana ditahan</span> @break
    @case('siap_dicairkan')       <span class="pill pill-warn"><i class="bi bi-hourglass-split"></i> Menunggu pencairan</span> @break
    @case('dicairkan')            <span class="pill pill-ok"><i class="bi bi-check-circle-fill"></i> Dana dicairkan</span> @break
    @case('dibatalkan')           <span class="pill pill-mute"><i class="bi bi-slash-circle"></i> Tidak dibayar</span> @break
    @case('menunggu_refund')      <span class="pill pill-warn"><i class="bi bi-hourglass-split"></i> Menunggu refund</span> @break
    @case('refunded')             <span class="pill pill-mute"><i class="bi bi-arrow-counterclockwise"></i> Dana dikembalikan</span> @break
@endswitch
