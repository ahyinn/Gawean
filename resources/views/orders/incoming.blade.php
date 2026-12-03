@extends('layouts.app')
@section('title', 'Pesanan Masuk - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Pesanan masuk</span></div>
    <h1>Pesanan masuk</h1>
    <p class="mt-1 max-w-2xl text-mute">Pesanan dari pembeli untuk jasamu. Kamu bisa menerima atau menolak setelah pembayaran diverifikasi admin.</p>

    @if($orders->isEmpty())
        <div class="card mt-8 border-dashed p-12 text-center">
            <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-inbox"></i></span>
            <h3>Belum ada pesanan masuk</h3>
            <p class="mx-auto mt-1 max-w-md text-mute">Pesanan akan muncul di sini begitu ada pembeli yang memesan jasamu.</p>
            <a href="{{ route('services.mine') }}" class="btn btn-primary mt-5">Kelola jasa saya</a>
        </div>
    @else
        <ul class="mt-8 space-y-5">
            @foreach($orders as $order)
                <li class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-mist/60 px-5 py-3 text-sm">
                        <span class="text-mute">Pesanan #{{ $order->id }} &middot; {{ $order->created_at->translatedFormat('d M Y, H:i') }}</span>
                        <span class="flex flex-wrap gap-2"><x-order-badge :status="$order->status" /><x-pay-badge :status="$order->payment_status" /></span>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center gap-3">
                            <x-avatar :user="$order->buyer" :size="44" />
                            <div class="min-w-0">
                                <div class="font-head text-lg font-bold">{{ $order->service->title }}</div>
                                <div class="text-sm text-mute">
                                    Dari <a href="{{ route('clients.show', $order->buyer) }}" class="font-semibold text-ink hover:text-g700 hover:underline">{{ $order->buyer->name }}</a>
                                    &middot; <strong class="text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </div>
                        @if($order->note)
                            <p class="mt-3 break-words rounded-lg bg-mist/70 p-3 text-sm"><span class="font-semibold">Catatan pembeli:</span> {{ $order->note }}</p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line/70 pt-4">
                            @if($order->status === 'dibatalkan')
                                <p class="text-sm italic text-mute"><i class="bi bi-slash-circle"></i> Pesanan dibatalkan pembeli sebelum membayar.</p>
                            @elseif($order->isHeld())
                                @if($order->status === 'menunggu')
                                    <form method="POST" action="{{ route('orders.updateStatus', $order) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="diterima">
                                        <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> Terima</button>
                                    </form>
                                    <form method="POST" action="{{ route('orders.updateStatus', $order) }}" onsubmit="return confirm('Tolak pesanan ini? Dana akan dikembalikan ke pembeli.')">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="ditolak">
                                        <button class="btn btn-danger btn-sm">Tolak</button>
                                    </form>
                                @elseif($order->canDeliver())
                                    <a href="{{ route('orders.show', $order) }}#kirim-hasil" class="btn btn-primary btn-sm"><i class="bi bi-cloud-arrow-up"></i> {{ $order->status === 'revisi' ? 'Kirim hasil revisi' : 'Kirim hasil' }}</a>
                                    @if($order->status === 'revisi')<span class="text-sm text-warn"><i class="bi bi-arrow-repeat"></i> Pembeli meminta revisi. Baca catatannya di detail pesanan.</span>@endif
                                @elseif($order->status === 'dikirim')
                                    <p class="text-sm italic text-mute"><i class="bi bi-hourglass-split"></i> Hasil sudah dikirim. Menunggu pembeli mengonfirmasi selesai atau meminta revisi.</p>
                                @endif
                            @elseif($order->payment_status === 'menunggu_verifikasi')
                                <p class="text-sm italic text-mute"><i class="bi bi-hourglass-split"></i> Menunggu admin memverifikasi bukti pembayaran pembeli.</p>
                            @elseif($order->payment_status === 'ditolak_verifikasi')
                                <p class="text-sm italic text-mute"><i class="bi bi-x-circle"></i> Bukti pembayaran pembeli ditolak admin, menunggu pembeli upload ulang.</p>
                            @elseif($order->payment_status === 'belum_bayar')
                                <p class="text-sm italic text-mute"><i class="bi bi-clock-history"></i> Menunggu pembeli menyelesaikan pembayaran.</p>
                            @endif

                            <div class="ml-auto flex flex-wrap gap-2">
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-outline btn-sm"><i class="bi bi-eye"></i> Lihat detail</a>
                                <x-chat-button :target="$order->buyer" class="btn btn-outline btn-sm" label="Chat pembeli" />
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
