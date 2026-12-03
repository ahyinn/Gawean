@extends('admin.layout')
@section('title', 'Pencairan & refund')

@section('content')
<h2 class="mb-1 !text-lg"><i class="bi bi-cash-coin text-g700"></i> Pencairan ke freelancer</h2>
<p class="mb-5 text-sm text-mute">Pesanan yang sudah dikonfirmasi selesai oleh pembeli. Transfer nominal ke rekening / e-wallet freelancer, lalu tandai sudah ditransfer.</p>

@if($waiting->isEmpty())
    <div class="card p-12 text-center">
        <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-check2-circle"></i></span>
        <p class="text-mute">Tidak ada dana yang menunggu dicairkan.</p>
    </div>
@else
    <div class="space-y-5">
        @foreach($waiting as $order)
            @php $fl = $order->service->user; @endphp
            <article class="card p-5">
                <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
                    <div class="min-w-0 space-y-1.5 text-sm">
                        <div class="text-xs text-mute">Pesanan #{{ $order->id }} &middot; selesai {{ $order->updated_at->translatedFormat('d M Y, H:i') }}</div>
                        <div class="font-head text-lg font-bold">{{ $order->service->title }}</div>
                        <div><span class="text-mute">Freelancer:</span> {{ $fl->name }}</div>
                        <div><span class="text-mute">Pembeli:</span> {{ $order->buyer->name }}</div>
                        <div class="pt-2"><span class="block text-xs text-mute">Nominal yang ditransfer</span><strong class="font-head text-2xl text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong></div>
                    </div>

                    <div class="space-y-3">
                        @if($fl->hasPayoutAccount())
                            <div class="rounded-xl border border-g600/40 bg-g100/60 p-4 text-sm">
                                <div class="text-xs font-semibold uppercase tracking-wide text-g800">Transfer ke ({{ $fl->payoutTypeLabel() }})</div>
                                <div class="mt-1 font-head text-lg font-bold">{{ $fl->payout_provider }}</div>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="font-mono text-lg tracking-wide">{{ $fl->payout_account_number }}</span>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard.writeText('{{ $fl->payout_account_number }}').then(() => { this.textContent = 'Tersalin' })">Salin</button>
                                </div>
                                <div class="mt-1 text-g800">a.n. <strong>{{ $fl->payout_account_name }}</strong></div>
                            </div>
                            <form method="POST" action="{{ route('admin.payouts.paid', $order) }}" class="space-y-2">
                                @csrf @method('PATCH')
                                <input type="text" name="payout_note" maxlength="255" class="field !h-9 text-sm" placeholder="Catatan / no. referensi transfer (opsional)">
                                <button class="btn btn-primary btn-sm btn-block" onclick="return confirm('Tandai sudah ditransfer ke freelancer? Pastikan transfernya benar-benar sudah dilakukan.')"><i class="bi bi-check2-circle"></i> Tandai sudah ditransfer</button>
                            </form>
                        @else
                            <div class="rounded-xl border border-warn/30 bg-warn-soft p-4 text-sm">
                                <i class="bi bi-exclamation-triangle"></i> <strong>{{ $fl->name }} belum mengisi rekening / e-wallet.</strong>
                                <p class="mt-1">Minta freelancer melengkapi di halaman profilnya sebelum kamu mentransfer.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif

@if($done->isNotEmpty())
    <h2 class="mt-10 mb-3 !text-lg">Riwayat pencairan terakhir</h2>
    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-mist/60 text-xs uppercase text-mute"><tr><th class="px-4 py-3">Pesanan</th><th class="px-4 py-3">Freelancer</th><th class="px-4 py-3">Tujuan</th><th class="px-4 py-3">Nominal</th><th class="px-4 py-3">Ditransfer</th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach($done as $o)
                    <tr>
                        <td class="px-4 py-3">#{{ $o->id }}<span class="block max-w-[220px] truncate text-xs text-mute">{{ $o->service->title }}</span></td>
                        <td class="px-4 py-3">{{ $o->service->user->name }}</td>
                        <td class="px-4 py-3">{{ $o->service->user->payout_provider }} {{ $o->service->user->payout_account_number }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format($o->price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $o->paid_out_at?->translatedFormat('d M Y, H:i') ?? '-' }}@if($o->payout_note)<span class="block text-xs text-mute">{{ $o->payout_note }}</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<section id="refund" class="mt-12 scroll-mt-40">
    <h2 class="mb-1 !text-lg"><i class="bi bi-arrow-counterclockwise text-g700"></i> Refund ke pembeli</h2>
    <p class="mb-5 text-sm text-mute">Pesanan yang ditolak freelancer setelah pembayaran diverifikasi. Kembalikan dana ke rekening / e-wallet pembeli, lalu tandai sudah ditransfer.</p>

    @if($refundWaiting->isEmpty())
        <div class="card p-10 text-center text-mute">Tidak ada refund yang menunggu.</div>
    @else
        <div class="space-y-5">
            @foreach($refundWaiting as $order)
                @php $by = $order->buyer; @endphp
                <article class="card p-5">
                    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
                        <div class="min-w-0 space-y-1.5 text-sm">
                            <div class="text-xs text-mute">Pesanan #{{ $order->id }} &middot; ditolak {{ $order->updated_at->translatedFormat('d M Y, H:i') }}</div>
                            <div class="font-head text-lg font-bold">{{ $order->service->title }}</div>
                            <div><span class="text-mute">Pembeli:</span> {{ $by->name }}</div>
                            <div class="pt-2"><span class="block text-xs text-mute">Nominal yang dikembalikan</span><strong class="font-head text-2xl text-g800">Rp {{ number_format($order->price, 0, ',', '.') }}</strong></div>
                        </div>
                        <div class="space-y-3">
                            @if($by->hasPayoutAccount())
                                <div class="rounded-xl border border-g600/40 bg-g100/60 p-4 text-sm">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-g800">Kembalikan ke ({{ $by->payoutTypeLabel() }})</div>
                                    <div class="mt-1 font-head text-lg font-bold">{{ $by->payout_provider }}</div>
                                    <div class="mt-1 flex items-center gap-2">
                                        <span class="font-mono text-lg tracking-wide">{{ $by->payout_account_number }}</span>
                                        <button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard.writeText('{{ $by->payout_account_number }}').then(() => { this.textContent = 'Tersalin' })">Salin</button>
                                    </div>
                                    <div class="mt-1 text-g800">a.n. <strong>{{ $by->payout_account_name }}</strong></div>
                                </div>
                                <form method="POST" action="{{ route('admin.refunds.done', $order) }}" class="space-y-2">
                                    @csrf @method('PATCH')
                                    <input type="text" name="refund_note" maxlength="255" class="field !h-9 text-sm" placeholder="Catatan / no. referensi transfer (opsional)">
                                    <button class="btn btn-primary btn-sm btn-block" onclick="return confirm('Tandai sudah dikembalikan ke pembeli? Pastikan transfernya benar-benar sudah dilakukan.')"><i class="bi bi-check2-circle"></i> Tandai sudah direfund</button>
                                </form>
                            @else
                                <div class="rounded-xl border border-warn/30 bg-warn-soft p-4 text-sm">
                                    <i class="bi bi-exclamation-triangle"></i> <strong>{{ $by->name }} belum mengisi rekening / e-wallet.</strong>
                                    <p class="mt-1">Minta pembeli melengkapi di halaman profilnya sebelum kamu mentransfer.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if($refundDone->isNotEmpty())
        <h3 class="mt-8 mb-3 !text-base">Riwayat refund terakhir</h3>
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-mist/60 text-xs uppercase text-mute"><tr><th class="px-4 py-3">Pesanan</th><th class="px-4 py-3">Pembeli</th><th class="px-4 py-3">Tujuan</th><th class="px-4 py-3">Nominal</th><th class="px-4 py-3">Ditransfer</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($refundDone as $o)
                        <tr>
                            <td class="px-4 py-3">#{{ $o->id }}<span class="block max-w-[220px] truncate text-xs text-mute">{{ $o->service->title }}</span></td>
                            <td class="px-4 py-3">{{ $o->buyer->name }}</td>
                            <td class="px-4 py-3">{{ $o->buyer->payout_provider }} {{ $o->buyer->payout_account_number }}</td>
                            <td class="px-4 py-3 font-semibold">Rp {{ number_format($o->price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $o->refunded_at?->translatedFormat('d M Y, H:i') }}@if($o->refund_note)<span class="block text-xs text-mute">{{ $o->refund_note }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
