@extends('layouts.app')
@section('title', 'Pesanan Saya - Gawean')

@section('content')
@php
    // Kelompok untuk tab filter (dihitung dari data asli)
    $group = function ($o) {
        if ($o->status === 'selesai') return 'selesai';
        if ($o->status === 'ditolak') return 'ditolak';
        if ($o->status === 'dibatalkan') return 'batal';
        if (in_array($o->payment_status, ['belum_bayar', 'menunggu_verifikasi', 'ditolak_verifikasi'])) return 'bayar';
        return 'berjalan';
    };
    $counts = ['semua' => $orders->count(), 'bayar' => 0, 'berjalan' => 0, 'selesai' => 0, 'ditolak' => 0, 'batal' => 0];
    foreach ($orders as $o) { $counts[$group($o)]++; }
@endphp

<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Pesanan saya</span></div>
    <h1>Pesanan saya</h1>
    <p class="mt-1 text-mute">Pantau status pembayaran dan progres pengerjaan semua pesananmu di satu tempat.</p>

    @if($orders->isEmpty())
        <div class="card mt-8 border-dashed p-12 text-center">
            <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-bag-check"></i></span>
            <h3>Belum ada pesanan</h3>
            <p class="mx-auto mt-1 max-w-md text-mute">Temukan freelancer mahasiswa berbakat untuk proyek, tugas, dan kebutuhan brandingmu.</p>
            <a href="{{ route('home') }}" class="btn btn-primary mt-5">Cari jasa</a>
        </div>
    @else
        <div class="mt-6 flex gap-2 overflow-x-auto pb-1" style="scrollbar-width:none" id="orderFilters">
            @foreach(['semua' => 'Semua', 'bayar' => 'Menunggu pembayaran', 'berjalan' => 'Sedang berjalan', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak', 'batal' => 'Dibatalkan'] as $key => $label)
                <button type="button" data-filter="{{ $key }}" class="chip {{ $key === 'semua' ? 'chip-active' : '' }}">{{ $label }} ({{ $counts[$key] }})</button>
            @endforeach
        </div>

        <ul class="mt-6 space-y-5" id="orderList">
            @foreach($orders as $order)
                @php $svc = $order->service; $freelancer = $svc->user; @endphp
                <li data-group="{{ $group($order) }}" class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-mist/60 px-5 py-3 text-sm">
                        <span class="text-mute">Pesanan #{{ $order->id }} &middot; {{ $order->created_at->translatedFormat('d M Y, H:i') }}</span>
                        <span class="flex flex-wrap gap-2"><x-order-badge :status="$order->status" /><x-pay-badge :status="$order->payment_status" /></span>
                    </div>

                    <div class="flex flex-col gap-4 p-5 sm:flex-row">
                        <div class="h-24 w-full shrink-0 overflow-hidden rounded-lg bg-g100 sm:w-36">
                            @if($svc->image)
                                <img src="{{ asset('storage/'.$svc->image) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <div class="grid h-full w-full place-items-center bg-gradient-to-br from-g100 to-g300 text-3xl text-g700"><i class="bi {{ $svc->category->icon }}"></i></div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="mb-1 flex items-center gap-2">
                                <x-avatar :user="$freelancer" :size="24" />
                                <a href="{{ route('freelancers.show', $freelancer) }}" class="text-sm font-semibold hover:text-g700 hover:underline">{{ $freelancer->name }}</a>
                            </div>
                            <a href="{{ route('services.show', $svc) }}" class="font-head text-lg font-bold hover:text-g700 hover:underline">{{ $svc->title }}</a>
                            @if($order->note)<p class="mt-1 break-words text-sm text-mute">Catatan: {{ $order->note }}</p>@endif
                            <p class="mt-2 text-sm text-mute">Total bayar <strong class="ml-1 font-head text-lg text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong></p>
                        </div>
                        <div class="flex shrink-0 flex-row flex-wrap items-start gap-2 sm:flex-col sm:items-end">
                            @if($order->canUploadProof())
                                <a href="{{ route('orders.pay', $order) }}" class="btn btn-primary btn-sm">{{ $order->payment_status === 'ditolak_verifikasi' ? 'Upload ulang bukti' : 'Bayar sekarang' }}</a>
                            @endif
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-outline btn-sm"><i class="bi bi-eye"></i> Lihat detail</a>
                            @include('orders._cancel-form', ['order' => $order])
                            <x-chat-button :target="$freelancer" class="btn btn-outline btn-sm" />
                        </div>
                    </div>

                    @if($order->status === 'dibatalkan')
                        <div class="flex items-center gap-2 border-t border-line bg-mist/60 px-5 py-3 text-sm text-mute"><i class="bi bi-slash-circle"></i> Pesanan ini kamu batalkan sebelum pembayaran.</div>
                    @elseif($order->payment_status === 'menunggu_verifikasi')
                        <div class="flex items-center gap-2 border-t border-line bg-mist/60 px-5 py-3 text-sm text-mute"><i class="bi bi-hourglass-split"></i> Bukti transfer sedang diperiksa admin Gawean.</div>
                    @elseif($order->payment_status === 'ditolak_verifikasi')
                        <div class="border-t border-bad/20 bg-bad-soft px-5 py-3 text-sm text-bad"><i class="bi bi-x-circle-fill"></i> Bukti ditolak{{ $order->verification_note ? ': '.$order->verification_note : '.' }}</div>
                    @elseif($order->payment_status === 'held')
                        <div class="flex items-center gap-2 border-t border-line bg-g100 px-5 py-3 text-sm text-g800"><i class="bi bi-shield-lock-fill"></i> Dana ditahan Gawean sampai kamu mengonfirmasi pesanan selesai.</div>
                    @endif

                    @if($order->canBeConfirmed())
                        @php $fileCount = $order->deliveries->last()?->files->count() ?? 0; @endphp
                        <div class="border-t border-line bg-g100 px-5 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="min-w-0 flex-1 text-sm text-g800"><i class="bi bi-box-seam"></i> <strong>Freelancer sudah mengirim hasil{{ $fileCount ? ' ('.$fileCount.' file)' : '' }}.</strong> Lihat dan unduh dulu, lalu konfirmasi selesai agar dana diteruskan, atau minta revisi dengan catatan.</p>
                                <a href="{{ route('orders.show', $order) }}#riwayat" class="btn btn-primary btn-sm"><i class="bi bi-download"></i> Lihat &amp; unduh hasil</a>
                            </div>
                            <div class="mt-3">@include('orders._buyer-actions', ['order' => $order])</div>
                        </div>
                    @elseif($order->status === 'revisi')
                        <div class="border-t border-warn/20 bg-warn-soft px-5 py-3 text-sm">
                            <i class="bi bi-arrow-repeat"></i> <strong>Revisi sudah diminta.</strong> Menunggu freelancer mengirim hasil terbaru.
                            @if($order->revisions->last())<span class="mt-1 block break-words text-mute">Catatanmu: {{ \Illuminate\Support\Str::limit($order->revisions->last()->note, 160) }}</span>@endif
                        </div>
                    @endif

                    @if($order->status === 'selesai')
                        <div class="border-t border-line px-5 py-4">
                            <a href="{{ route('orders.show', $order) }}#riwayat" class="btn btn-outline btn-sm mb-3"><i class="bi bi-download"></i> Unduh hasil</a>
                            @if($order->review)
                                <div class="flex flex-wrap items-center gap-3 text-sm">
                                    <span class="font-semibold">Ulasanmu</span>
                                    <x-stars :value="$order->review->rating" size="text-base" />
                                    @if($order->review->comment)<span class="min-w-0 break-words text-mute">&ldquo;{{ \Illuminate\Support\Str::limit($order->review->comment, 140) }}&rdquo;</span>@endif
                                </div>
                            @else
                                <details @if($errors->has('rating') && old('order') == $order->id) open @endif class="group">
                                    <summary class="btn btn-primary btn-sm cursor-pointer list-none"><i class="bi bi-star"></i> Beri Ulasan</summary>
                                    <form method="POST" action="{{ route('reviews.store', $order) }}" class="mt-4 max-w-xl space-y-3">
                                        @csrf
                                        <input type="hidden" name="order" value="{{ $order->id }}">
                                        <div class="font-semibold">Bagaimana hasil kerja {{ $freelancer->name }}?</div>
                                        <div class="rate">
                                            @for($i = 5; $i >= 1; $i--)
                                                <input type="radio" name="rating" id="rate-{{ $order->id }}-{{ $i }}" value="{{ $i }}" @checked(old('order') == $order->id && old('rating') == $i)>
                                                <label for="rate-{{ $order->id }}-{{ $i }}" title="{{ $i }} bintang"><i class="bi bi-star-fill"></i></label>
                                            @endfor
                                        </div>
                                        @if(old('order') == $order->id)
                                            @error('rating')<div class="err">{{ $message }}</div>@enderror
                                            @error('comment')<div class="err">{{ $message }}</div>@enderror
                                        @endif
                                        <textarea name="comment" rows="3" maxlength="1000" class="field" placeholder="Tulis ulasan (opsional)">{{ old('order') == $order->id ? old('comment') : '' }}</textarea>
                                        <button class="btn btn-primary btn-sm">Kirim Ulasan</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        <div id="orderEmpty" hidden class="card mt-6 border-dashed p-10 text-center text-mute">Tidak ada pesanan di kelompok ini.</div>

        <div class="mt-10 flex items-start gap-4 rounded-2xl bg-g100 p-6">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-g700 text-xl text-white"><i class="bi bi-shield-check"></i></span>
            <div>
                <h3>Bagaimana dana kamu dilindungi?</h3>
                <p class="mt-1 text-g800">Setelah bukti transfer diverifikasi admin, dana ditahan Gawean. Dana baru dicairkan ke freelancer setelah kamu memeriksa hasil dan mengonfirmasi pesanan selesai. Jika freelancer menolak pesanan, dana dikembalikan.</p>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var bar = document.getElementById('orderFilters');
    if (!bar) return;
    var items = document.querySelectorAll('#orderList [data-group]');
    var empty = document.getElementById('orderEmpty');
    bar.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-filter]');
        if (!btn) return;
        var f = btn.getAttribute('data-filter');
        bar.querySelectorAll('[data-filter]').forEach(function (b) { b.classList.toggle('chip-active', b === btn); });
        var shown = 0;
        items.forEach(function (li) {
            var on = f === 'semua' || li.getAttribute('data-group') === f;
            li.hidden = !on;
            if (on) shown++;
        });
        empty.hidden = shown > 0;
    });
})();
</script>
@endpush
