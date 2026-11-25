@extends('admin.layout')
@section('title', 'Verifikasi pembayaran')

@section('content')
@if($pendingPayments->isEmpty())
    <div class="card p-12 text-center">
        <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-check2-circle"></i></span>
        <p class="text-mute">Tidak ada pembayaran yang menunggu verifikasi.</p>
    </div>
@else
    <div class="space-y-5">
        @foreach($pendingPayments as $order)
            <article class="card overflow-hidden">
                <div class="grid gap-6 p-5 lg:grid-cols-[220px_1fr_320px]">
                    <div>
                        @if($order->payment_proof)
                            <a href="{{ route('orders.proof', $order) }}" target="_blank" class="block overflow-hidden rounded-lg border border-line bg-mist">
                                <img src="{{ route('orders.proof', $order) }}" alt="Bukti pembayaran" class="aspect-square w-full object-cover">
                            </a>
                            <a href="{{ route('orders.proof', $order) }}" target="_blank" class="mt-2 inline-block text-sm font-semibold text-g700 hover:underline"><i class="bi bi-arrows-fullscreen"></i> Lihat ukuran penuh</a>
                        @else
                            <div class="grid aspect-square place-items-center rounded-lg border border-dashed border-line text-sm text-mute">Tidak ada bukti</div>
                        @endif
                    </div>

                    <div class="min-w-0 space-y-1.5 text-sm">
                        <div class="font-head text-lg font-bold">{{ $order->service->title }}</div>
                        <div><span class="text-mute">Freelancer:</span> {{ $order->service->user->name }}</div>
                        <div><span class="text-mute">Pembeli:</span> {{ $order->buyer->name }}</div>
                        <div><span class="text-mute">Metode:</span> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</div>
                        @if($order->note)
                            <div class="rounded-lg bg-mist/70 p-3"><span class="font-semibold"><i class="bi bi-chat-left-text"></i> Catatan pembeli:</span> <span class="break-words">{{ $order->note }}</span></div>
                        @endif
                        <div class="inline-block rounded-xl bg-g100 px-4 py-3">
                            <span class="block text-xs text-g800">Nominal yang harus cocok dengan bukti transfer</span>
                            <strong class="font-head text-2xl text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong>
                        </div>
                        <div class="text-mute">Dikirim: {{ $order->updated_at->format('d M Y, H:i') }}</div>
                    </div>

                    <div class="space-y-3">
                        <form method="POST" action="{{ route('admin.payments.verify', $order) }}" class="space-y-3">
                            @csrf @method('PATCH')
                            <label class="flex gap-2.5 rounded-xl border border-warn/30 bg-warn-soft p-3 text-sm">
                                <input type="checkbox" required class="mt-1 h-4 w-4 shrink-0 rounded border-line text-g700 focus:ring-g700"
                                       onchange="document.getElementById('verifyBtn{{ $order->id }}').disabled = !this.checked">
                                <span>Saya sudah memeriksa: bukti transfer terlihat asli/valid, dan nominalnya sesuai dengan <strong>Rp {{ number_format($order->price, 0, ',', '.') }}</strong>.</span>
                            </label>
                            <button type="submit" id="verifyBtn{{ $order->id }}" disabled class="btn btn-primary btn-block"><i class="bi bi-shield-check"></i> Verifikasi &amp; tahan dana</button>
                        </form>
                        <form method="POST" action="{{ route('admin.payments.reject', $order) }}" class="space-y-2">
                            @csrf @method('PATCH')
                            <input type="text" name="reason" class="field" placeholder="Alasan penolakan (contoh: nominal tidak sesuai)">
                            <button class="btn btn-danger btn-block" onclick="return confirm('Tolak bukti pembayaran ini?')"><i class="bi bi-x-circle"></i> Tolak bukti</button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
