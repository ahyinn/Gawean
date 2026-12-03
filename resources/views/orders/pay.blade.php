@extends('layouts.app')
@section('title', 'Pembayaran Pesanan - Gawean')

@section('content')
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('orders.mine') }}"><i class="bi bi-arrow-left"></i> Pesanan saya</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Pembayaran</span></div>

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if($order->payment_status === \App\Models\Order::PAY_MENUNGGU_VERIFIKASI)
                <div class="card p-10 text-center">
                    <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-hourglass-split"></i></span>
                    <h1 class="!text-2xl">Menunggu verifikasi admin</h1>
                    <p class="mx-auto mt-2 max-w-md text-mute">Bukti pembayaranmu sedang diperiksa. Kamu bisa lanjut begitu admin memverifikasinya.</p>
                    <a href="{{ route('orders.mine') }}" class="btn btn-outline mt-6">Kembali ke pesanan saya</a>
                </div>
            @else
                <h1>Selesaikan pembayaran</h1>
                <p class="mt-2 text-mute">Setelah bukti dikirim, admin memeriksanya sebelum dana ditahan dan pesanan diteruskan ke freelancer.</p>

                @if($order->payment_status === \App\Models\Order::PAY_DITOLAK_VERIFIKASI)
                    <div class="mt-5 rounded-xl border border-bad/30 bg-bad-soft p-4 text-bad">
                        <strong>Bukti sebelumnya ditolak.</strong>
                        @if($order->verification_note)<div class="mt-1 text-sm">{{ $order->verification_note }}</div>@endif
                        <div class="mt-1 text-sm">Silakan unggah ulang bukti yang jelas dan sesuai.</div>
                    </div>
                @endif
                @error('proof')<div class="mt-5 rounded-xl border border-bad/30 bg-bad-soft p-3 text-sm text-bad">{{ $message }}</div>@enderror
                @error('payment_method')<div class="mt-5 rounded-xl border border-bad/30 bg-bad-soft p-3 text-sm text-bad">{{ $message }}</div>@enderror

                <form method="POST" action="{{ route('orders.confirmPayment', $order) }}" enctype="multipart/form-data" class="mt-6 space-y-6">
                    @csrf
                    <section class="card card-pad">
                        <h2 class="!text-lg"><span class="mr-2 inline-grid h-7 w-7 place-items-center rounded-full bg-g700 text-sm text-white">1</span> Pilih metode pembayaran</h2>
                        <div class="mt-4 space-y-3">
                            @foreach($methods as $key => $method)
                                <label class="relative block cursor-pointer">
                                    <input type="radio" name="payment_method" value="{{ $key }}" class="peer sr-only" @checked(old('payment_method', $loop->first ? $key : null) === $key)>
                                    <span class="flex items-center gap-4 rounded-xl border border-line bg-white p-4 transition hover:border-g600 peer-checked:border-g700 peer-checked:bg-g100/60 peer-checked:ring-2 peer-checked:ring-g700/30 peer-focus-visible:ring-2 peer-focus-visible:ring-g700">
                                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-g100 text-xl text-g700"><i class="bi {{ $method['icon'] }}"></i></span>
                                        <span class="flex-1 font-semibold">{{ $method['label'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        {{-- Tujuan pembayaran: tampil sesuai metode yang dipilih --}}
                        <div class="mt-5" data-pay-destinations>
                            @foreach($methods as $key => $method)
                                @php $selected = old('payment_method', array_key_first($methods)) === $key; @endphp
                                <div data-pay-dest="{{ $key }}" @if(! $selected) hidden @endif class="rounded-xl border border-g600/40 bg-g100/50 p-4">
                                    <p class="text-sm font-semibold text-g800"><i class="bi bi-geo-alt-fill"></i> Tujuan pembayaran &ndash; {{ $method['label'] }}</p>

                                    @if($method['type'] === 'bank')
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white p-4">
                                            <div>
                                                <span class="block text-xs text-mute">Bank {{ $method['bank'] }}</span>
                                                <strong class="font-head text-2xl tracking-wide" data-copy-text>{{ $method['account_number'] }}</strong>
                                                <span class="block text-sm text-mute">a.n. {{ $method['account_name'] }}</span>
                                            </div>
                                            <button type="button" class="btn btn-outline btn-sm" data-copy="{{ $method['account_number'] }}"><i class="bi bi-clipboard"></i> <span>Salin no. rekening</span></button>
                                        </div>

                                    @elseif($method['type'] === 'qris')
                                        <div class="mt-3 rounded-lg bg-white p-4 text-center">
                                            @if(file_exists(public_path($method['image'])))
                                                <img src="{{ asset($method['image']) }}" alt="QRIS {{ $method['merchant_name'] }}" class="mx-auto w-full max-w-xs rounded-lg border border-line">
                                                <p class="mt-3 text-sm text-mute">a.n. {{ $method['merchant_name'] }}</p>
                                                <p class="text-sm text-mute">Scan dengan aplikasi bank atau e-wallet apa pun.</p>
                                                <a href="{{ asset($method['image']) }}" download class="btn btn-outline btn-sm mt-3"><i class="bi bi-download"></i> Unduh QRIS</a>
                                            @else
                                                <p class="text-sm text-bad">Gambar QRIS belum tersedia. Hubungi admin atau pilih metode lain.</p>
                                            @endif
                                        </div>

                                    @elseif($method['type'] === 'ewallet')
                                        <div class="mt-3 space-y-2">
                                            @foreach($method['accounts'] as $acc)
                                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white p-4">
                                                    <div>
                                                        <span class="block text-xs text-mute">{{ $acc['name'] }}</span>
                                                        <strong class="font-head text-xl tracking-wide">{{ $acc['number'] }}</strong>
                                                        <span class="block text-sm text-mute">a.n. {{ $acc['holder'] }}</span>
                                                    </div>
                                                    <button type="button" class="btn btn-outline btn-sm" data-copy="{{ $acc['number'] }}"><i class="bi bi-clipboard"></i> <span>Salin nomor</span></button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="mt-3 flex items-center justify-between gap-3 rounded-lg bg-white p-4">
                                        <div>
                                            <span class="block text-xs text-mute">Nominal yang harus dibayar</span>
                                            <strong class="font-head text-xl text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong>
                                        </div>
                                        <button type="button" class="btn btn-outline btn-sm" data-copy="{{ (int) $order->price }}"><i class="bi bi-clipboard"></i> <span>Salin nominal</span></button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="card card-pad" data-drop>
                        <div class="flex items-baseline justify-between gap-3">
                            <h2 class="!text-lg"><span class="mr-2 inline-grid h-7 w-7 place-items-center rounded-full bg-g700 text-sm text-white">2</span> Unggah bukti transfer</h2>
                            <span class="text-xs text-mute">JPG/PNG, maksimal 4 MB</span>
                        </div>
                        <div class="drop mt-4">
                            <i class="bi bi-cloud-arrow-up-fill text-4xl text-g600"></i>
                            <p class="mt-2 font-semibold">Pilih foto bukti transfer</p>
                            <p class="text-sm text-mute">Pastikan nominal Rp {{ number_format($order->price, 0, ',', '.') }} terlihat jelas.</p>
                            <input type="file" name="proof" accept="image/*" required class="mx-auto mt-4 block w-full max-w-xs text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-g700 file:px-4 file:py-2 file:font-medium file:text-white hover:file:bg-g800">
                            <span data-drop-name class="help block"></span>
                            <img data-drop-preview hidden alt="Pratinjau bukti" class="mx-auto mt-4 max-h-56 rounded-lg border border-line">
                        </div>
                    </section>

                    <div class="flex gap-3 rounded-xl bg-mist p-4 text-sm text-mute"><i class="bi bi-shield-check text-lg text-g600"></i><span>Admin akan memverifikasi keabsahan bukti sebelum dana ditahan dan pesanan diteruskan ke freelancer.</span></div>

                    <button class="btn btn-primary btn-block h-12 text-base"><i class="bi bi-send"></i> Kirim bukti pembayaran</button>
                </form>
            @endif
        </div>

        <aside class="lg:sticky lg:top-36 lg:self-start">
            <div class="card card-pad">
                <h2 class="!text-lg">Ringkasan pesanan</h2>
                <span class="pill pill-ok mt-4">{{ $order->service->category->name ?? 'Jasa' }}</span>
                <p class="mt-2 font-head text-lg font-bold leading-snug">{{ $order->service->title }}</p>
                <p class="mt-1 text-sm text-mute"><i class="bi bi-person-circle"></i> {{ $order->service->user->name }}</p>
                @if($order->note)
                    <div class="mt-4 rounded-lg bg-mist/70 p-3 text-sm"><span class="block font-semibold">Catatan kebutuhan</span><em class="break-words text-mute">{{ $order->note }}</em></div>
                @endif
                <div class="mt-5 flex items-center justify-between rounded-xl bg-g100 p-4">
                    <div><span class="block text-xs text-g800">Total bayar</span><strong class="font-head text-2xl text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong></div>
                    <i class="bi bi-cash-stack text-3xl text-g600"></i>
                </div>
                @if($order->canBeCancelled())
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="mb-2 text-xs text-mute">Tidak jadi memesan? Pesanan bisa dibatalkan selama belum dibayar.</p>
                        @include('orders._cancel-form', ['order' => $order, 'class' => 'btn btn-danger btn-sm w-full'])
                    </div>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var radios = document.querySelectorAll('input[name="payment_method"]');
    var panels = document.querySelectorAll('[data-pay-dest]');
    function show() {
        var val = null;
        radios.forEach(function (r) { if (r.checked) val = r.value; });
        panels.forEach(function (p) { p.hidden = p.getAttribute('data-pay-dest') !== val; });
    }
    radios.forEach(function (r) { r.addEventListener('change', show); });
    show();

    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var label = btn.querySelector('span');
            var old = label.textContent;
            function done() { label.textContent = 'Tersalin!'; setTimeout(function () { label.textContent = old; }, 1500); }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var t = document.createElement('textarea');
                t.value = text; document.body.appendChild(t); t.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                document.body.removeChild(t);
            }
        });
    });
})();
</script>
@endpush
