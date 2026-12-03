@extends('layouts.app')
@section('title', 'Pesanan #'.$order->id.' - Gawean')

@section('content')
@php
    $svc = $order->service;
    $freelancer = $svc->user;
    $other = $isBuyer ? $freelancer : $order->buyer;
    $methodLabel = $order->payment_method ? config('payment.methods.'.$order->payment_method.'.label', $order->payment_method) : null;
    $fileErrors = collect($errors->get('files'))->merge(collect($errors->get('files.*'))->flatten())->merge($errors->get('note'))->unique();
@endphp

<div class="wrap py-8">
    <div class="crumbs mb-3">
        <a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i>
        <a href="{{ $isBuyer ? route('orders.mine') : route('orders.incoming') }}">{{ $isBuyer ? 'Pesanan saya' : 'Pesanan masuk' }}</a><i class="bi bi-chevron-right text-xs"></i>
        <span class="cur">Pesanan #{{ $order->id }}</span>
    </div>

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1>Pesanan #{{ $order->id }}</h1>
            <p class="mt-1 text-mute">Dibuat {{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
        </div>
        <span class="flex flex-wrap gap-2"><x-order-badge :status="$order->status" /><x-pay-badge :status="$order->payment_status" /></span>
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            {{-- ===== Kotak aksi sesuai peran & status ===== --}}
            @if($order->status === 'dibatalkan')
                <section class="card card-pad bg-mist/60">
                    <h2 class="!text-lg"><i class="bi bi-slash-circle"></i> Pesanan dibatalkan</h2>
                    <p class="mt-1 text-sm text-mute">{{ $isBuyer ? 'Kamu membatalkan pesanan ini sebelum membayar.' : 'Pembeli membatalkan pesanan ini sebelum membayar.' }} Tidak ada dana yang diproses.</p>
                </section>
            @elseif($isBuyer)
                @if($order->canBeConfirmed())
                    <section class="card card-pad border-g600/40 bg-g100/60">
                        <h2 class="!text-lg"><i class="bi bi-box-seam text-g700"></i> Freelancer sudah mengirim hasil</h2>
                        <p class="mt-1 mb-4 text-sm text-g800">Lihat dan unduh file di bagian <strong>Riwayat pengerjaan</strong> di bawah. Kalau sudah sesuai, konfirmasi selesai agar dana diteruskan ke freelancer. Kalau belum, minta revisi dengan catatan.</p>
                        @include('orders._buyer-actions', ['order' => $order])
                    </section>
                @elseif($order->status === 'revisi')
                    <section class="card card-pad bg-warn-soft">
                        <h2 class="!text-lg"><i class="bi bi-arrow-repeat"></i> Revisi sedang dikerjakan</h2>
                        <p class="mt-1 text-sm">Permintaan revisimu sudah dikirim. Kamu akan dikabari begitu freelancer mengirim hasil terbaru.</p>
                    </section>
                @elseif($order->status === 'diterima')
                    <section class="card card-pad bg-mist/60">
                        <h2 class="!text-lg"><i class="bi bi-hourglass-split"></i> Pesanan sedang dikerjakan</h2>
                        <p class="mt-1 text-sm text-mute">Freelancer menerima pesananmu. Hasil kerja akan muncul di sini dalam bentuk file yang bisa kamu unduh.</p>
                    </section>
                @elseif($order->canUploadProof())
                    <section class="card card-pad bg-warn-soft">
                        <h2 class="!text-lg"><i class="bi bi-exclamation-circle"></i> Pembayaran belum selesai</h2>
                        <p class="mt-1 text-sm">Pesanan baru diteruskan ke freelancer setelah bukti pembayaran diverifikasi admin.</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('orders.pay', $order) }}" class="btn btn-primary btn-sm">{{ $order->payment_status === 'ditolak_verifikasi' ? 'Upload ulang bukti' : 'Bayar sekarang' }}</a>
                            @include('orders._cancel-form', ['order' => $order])
                        </div>
                    </section>
                @elseif($order->payment_status === 'menunggu_verifikasi')
                    <section class="card card-pad bg-mist/60">
                        <p class="text-sm text-mute"><i class="bi bi-hourglass-split"></i> Bukti transfer sedang diperiksa admin Gawean.</p>
                    </section>
                @endif
            @endif

            @if($isSeller && $order->status !== 'dibatalkan')
                @if($order->status === 'menunggu' && $order->isHeld())
                    <section class="card card-pad bg-g100/60">
                        <h2 class="!text-lg">Pesanan baru menunggu keputusanmu</h2>
                        <p class="mt-1 mb-4 text-sm text-g800">Pembayaran sudah diverifikasi dan dana ditahan Gawean. Terima untuk mulai mengerjakan, atau tolak (dana dikembalikan ke pembeli).</p>
                        <div class="flex flex-wrap gap-2">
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
                        </div>
                    </section>
                @elseif($order->canDeliver())
                    <section id="kirim-hasil" class="card card-pad scroll-mt-40">
                        <h2 class="!text-lg"><i class="bi bi-cloud-arrow-up text-g700"></i> {{ $order->status === 'revisi' ? 'Kirim hasil revisi' : 'Kirim hasil kerja' }}</h2>

                        @if($order->status === 'revisi' && $latestRevision)
                            <div class="mt-3 rounded-xl border border-warn/30 bg-warn-soft p-4 text-sm">
                                <div class="font-semibold"><i class="bi bi-arrow-repeat"></i> Catatan revisi dari pembeli</div>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $latestRevision->note }}</p>
                            </div>
                        @endif

                        @if($fileErrors->isNotEmpty())
                            <div class="mt-3 rounded-xl border border-bad/30 bg-bad-soft p-3 text-sm text-bad">
                                @foreach($fileErrors as $msg)<div>{{ $msg }}</div>@endforeach
                            </div>
                        @endif

                        <form method="POST" action="{{ route('orders.deliver', $order) }}" enctype="multipart/form-data" class="mt-4 space-y-4" data-multi-upload>
                            @csrf
                            <div class="drop" data-multi-drop>
                                <i class="bi bi-cloud-arrow-up-fill text-4xl text-g600"></i>
                                <p class="mt-2 font-semibold">Pilih file hasil desain</p>
                                <p class="text-sm text-mute">Bisa lebih dari satu file. Maks. {{ $maxFiles }} file, {{ $maxMb }} MB per file.</p>
                                <p class="help">JPG, PNG, PDF, PSD, AI, Figma, ZIP, dan format desain lainnya.</p>
                                <input type="file" name="files[]" multiple required data-multi-input accept=".{{ implode(',.', $extensions) }}" class="mx-auto mt-4 block w-full max-w-xs text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-g700 file:px-4 file:py-2 file:font-medium file:text-white hover:file:bg-g800">
                            </div>
                            <ul class="space-y-2" data-multi-list hidden></ul>

                            <div>
                                <label for="delivery_note" class="mb-1 block text-sm font-semibold">Pesan untuk pembeli <span class="font-normal text-mute">(opsional)</span></label>
                                <textarea id="delivery_note" name="note" rows="3" maxlength="1000" class="field !h-auto py-2.5" placeholder="Contoh: Ini file final dalam format PNG dan PSD. Font yang dipakai: Poppins.">{{ old('note') }}</textarea>
                            </div>
                            <button class="btn btn-primary"><i class="bi bi-send"></i> Kirim hasil ke pembeli</button>
                        </form>
                    </section>
                @elseif($order->status === 'dikirim')
                    <section class="card card-pad bg-mist/60">
                        <p class="text-sm text-mute"><i class="bi bi-hourglass-split"></i> Hasil sudah dikirim. Menunggu pembeli mengonfirmasi selesai atau meminta revisi.</p>
                    </section>
                @elseif(in_array($order->payment_status, ['belum_bayar', 'menunggu_verifikasi', 'ditolak_verifikasi']))
                    <section class="card card-pad bg-mist/60">
                        <p class="text-sm text-mute"><i class="bi bi-clock-history"></i> Pembayaran pembeli belum diverifikasi. Kamu bisa menerima atau menolak setelah dana ditahan.</p>
                    </section>
                @elseif($order->status === 'selesai')
                    <section class="card card-pad bg-g100/60">
                        @if($order->payment_status === 'dicairkan')
                            <p class="text-sm text-g800"><i class="bi bi-check2-all"></i> Pesanan selesai. Dana sudah ditransfer ke {{ $freelancer->payout_provider }} {{ $freelancer->payout_account_number }}@if($order->paid_out_at) pada {{ $order->paid_out_at->translatedFormat('d M Y, H:i') }}@endif.</p>
                        @else
                            <p class="text-sm text-g800"><i class="bi bi-hourglass-split"></i> Pesanan selesai. Admin akan segera mentransfer dana ke {{ $freelancer->payout_provider ?: 'rekening pencairanmu' }} {{ $freelancer->payout_account_number }}.</p>
                        @endif
                    </section>
                @endif
            @endif

            {{-- ===== Riwayat pengerjaan ===== --}}
            <section id="riwayat" class="card card-pad scroll-mt-40">
                <h2 class="!text-lg">Riwayat pengerjaan</h2>

                <ol class="tl mt-5">
                    <li class="tl-item">
                        <span class="tl-dot"><i class="bi bi-bag-plus"></i></span>
                        <div class="tl-body">
                            <div class="font-semibold">Pesanan dibuat</div>
                            <div class="text-xs text-mute">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</div>
                        </div>
                    </li>

                    @foreach($events as $event)
                        @if($event['type'] === 'delivery')
                            @php $delivery = $event['item']; @endphp
                            <li class="tl-item">
                                <span class="tl-dot tl-dot-ok"><i class="bi bi-box-seam"></i></span>
                                <div class="tl-body">
                                    <div class="font-semibold">Hasil dikirim{{ $events->where('type', 'delivery')->count() > 1 ? ' (pengiriman ke-'.$event['round'].')' : '' }}</div>
                                    <div class="text-xs text-mute">{{ $delivery->created_at->translatedFormat('d M Y, H:i') }} &middot; {{ $delivery->files->count() }} file</div>
                                    @if($delivery->note)
                                        <p class="mt-2 whitespace-pre-line break-words rounded-lg bg-mist/70 p-3 text-sm"><span class="font-semibold">Pesan freelancer:</span> {{ $delivery->note }}</p>
                                    @endif
                                    @include('orders._files', ['order' => $order, 'delivery' => $delivery])
                                </div>
                            </li>
                        @else
                            <li class="tl-item">
                                <span class="tl-dot tl-dot-warn"><i class="bi bi-arrow-repeat"></i></span>
                                <div class="tl-body">
                                    <div class="font-semibold">Revisi diminta{{ $events->where('type', 'revision')->count() > 1 ? ' (revisi ke-'.$event['round'].')' : '' }}</div>
                                    <div class="text-xs text-mute">{{ $event['at']->translatedFormat('d M Y, H:i') }}</div>
                                    <p class="mt-2 whitespace-pre-line break-words rounded-lg bg-warn-soft p-3 text-sm"><span class="font-semibold">Catatan pembeli:</span> {{ $event['item']->note }}</p>
                                </div>
                            </li>
                        @endif
                    @endforeach

                    @if($order->status === 'selesai')
                        <li class="tl-item">
                            <span class="tl-dot tl-dot-ok"><i class="bi bi-check2-all"></i></span>
                            <div class="tl-body"><div class="font-semibold">Pesanan selesai</div><div class="text-xs text-mute">Pembeli mengonfirmasi hasil. {{ $order->payment_status === 'dicairkan' ? 'Dana sudah ditransfer ke freelancer.' : 'Dana menunggu ditransfer admin ke freelancer.' }}</div></div>
                        </li>
                    @elseif($order->status === 'dibatalkan')
                        <li class="tl-item">
                            <span class="tl-dot"><i class="bi bi-slash-circle"></i></span>
                            <div class="tl-body"><div class="font-semibold">Pesanan dibatalkan</div><div class="text-xs text-mute">Dibatalkan pembeli sebelum pembayaran.</div></div>
                        </li>
                    @elseif($order->status === 'ditolak')
                        <li class="tl-item">
                            <span class="tl-dot tl-dot-bad"><i class="bi bi-x-circle"></i></span>
                            <div class="tl-body"><div class="font-semibold">Pesanan ditolak</div><div class="text-xs text-mute">{{ $order->payment_status === 'refunded' ? 'Dana sudah dikembalikan ke pembeli.' : 'Dana menunggu dikembalikan admin ke pembeli.' }}</div></div>
                        </li>
                    @endif
                </ol>

                @if($events->isEmpty() && ! in_array($order->status, ['ditolak', 'dibatalkan']))
                    <p class="mt-2 rounded-lg bg-mist/60 p-3 text-sm text-mute">Belum ada hasil kerja yang dikirim.</p>
                @endif
            </section>

            {{-- ===== Ulasan ===== --}}
            @if($order->status === 'selesai')
                <section class="card card-pad">
                    @if($order->review)
                        <h2 class="!text-lg">Ulasan</h2>
                        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                            <x-stars :value="$order->review->rating" size="text-base" />
                            @if($order->review->comment)<span class="min-w-0 break-words text-mute">&ldquo;{{ $order->review->comment }}&rdquo;</span>@endif
                        </div>
                    @elseif($isBuyer)
                        <h2 class="!text-lg">Bagaimana hasil kerja {{ $freelancer->name }}?</h2>
                        <form method="POST" action="{{ route('reviews.store', $order) }}" class="mt-3 max-w-xl space-y-3">
                            @csrf
                            <div class="rate">
                                @for($i = 5; $i >= 1; $i--)
                                    <input type="radio" name="rating" id="rate-{{ $i }}" value="{{ $i }}" @checked(old('rating') == $i)>
                                    <label for="rate-{{ $i }}" title="{{ $i }} bintang"><i class="bi bi-star-fill"></i></label>
                                @endfor
                            </div>
                            @error('rating')<div class="err">{{ $message }}</div>@enderror
                            @error('comment')<div class="err">{{ $message }}</div>@enderror
                            <textarea name="comment" rows="3" maxlength="1000" class="field !h-auto py-2.5" placeholder="Tulis ulasan (opsional)">{{ old('comment') }}</textarea>
                            <button class="btn btn-primary btn-sm">Kirim Ulasan</button>
                        </form>
                    @else
                        <p class="text-sm text-mute">Pembeli belum memberi ulasan.</p>
                    @endif
                </section>
            @endif
        </div>

        {{-- ===== Ringkasan ===== --}}
        <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
            <div class="card card-pad">
                <h2 class="!text-lg">Ringkasan pesanan</h2>
                <div class="mt-4 h-28 w-full overflow-hidden rounded-lg bg-g100">
                    @if($svc->image)
                        <img src="{{ asset('storage/'.$svc->image) }}" alt="" class="h-full w-full object-cover">
                    @else
                        <div class="grid h-full w-full place-items-center bg-gradient-to-br from-g100 to-g300 text-3xl text-g700"><i class="bi {{ $svc->category->icon ?? 'bi-briefcase' }}"></i></div>
                    @endif
                </div>
                <span class="pill pill-ok mt-4">{{ $svc->category->name ?? 'Jasa' }}</span>
                <a href="{{ route('services.show', $svc) }}" class="mt-2 block font-head text-lg font-bold leading-snug hover:text-g700 hover:underline">{{ $svc->title }}</a>

                @if($order->note)
                    <div class="mt-4 rounded-lg bg-mist/70 p-3 text-sm"><span class="block font-semibold">Catatan pembeli</span><span class="whitespace-pre-line break-words text-mute">{{ $order->note }}</span></div>
                @endif

                <div class="mt-4 flex items-center justify-between rounded-xl bg-g100 p-4">
                    <div><span class="block text-xs text-g800">{{ $isBuyer ? 'Total bayar' : 'Nilai pesanan' }}</span><strong class="font-head text-2xl text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong></div>
                    <i class="bi bi-cash-stack text-3xl text-g600"></i>
                </div>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-3"><dt class="text-mute">Status pembayaran</dt><dd><x-pay-badge :status="$order->payment_status" /></dd></div>
                    @if($methodLabel)<div class="flex items-center justify-between gap-3"><dt class="text-mute">Metode</dt><dd class="font-medium">{{ $methodLabel }}</dd></div>@endif
                </dl>
                @if($isBuyer && $order->payment_proof)
                    <a href="{{ route('orders.proof', $order) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm mt-4 w-full"><i class="bi bi-receipt"></i> Lihat bukti pembayaran</a>
                @endif
            </div>

            <div class="card card-pad">
                <h2 class="!text-lg">{{ $isBuyer ? 'Freelancer' : 'Pembeli' }}</h2>
                <div class="mt-3 flex items-center gap-3">
                    <x-avatar :user="$other" :size="44" />
                    <div class="min-w-0">
                        <a href="{{ $isBuyer ? route('freelancers.show', $other) : route('clients.show', $other) }}" class="block truncate font-semibold hover:text-g700 hover:underline">{{ $other->name }}</a>
                    </div>
                </div>
                <div class="mt-4"><x-chat-button :target="$other" class="btn btn-outline btn-sm w-full" :label="$isBuyer ? 'Chat freelancer' : 'Chat pembeli'" /></div>
            </div>
        </aside>
    </div>
</div>
@endsection
