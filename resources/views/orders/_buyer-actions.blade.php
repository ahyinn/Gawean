{{-- Aksi pembeli saat hasil sudah dikirim: konfirmasi selesai, atau minta revisi (catatan WAJIB).
     Dipakai di orders/mine dan orders/show. Butuh: $order --}}
@php $hasRevisionError = old('order') == $order->id && $errors->has('revision_note'); @endphp
<div class="w-full">
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('orders.confirmDelivery', $order) }}" onsubmit="return confirm('Konfirmasi pesanan selesai? Dana akan diteruskan ke freelancer.')">
            @csrf @method('PATCH')
            <input type="hidden" name="action" value="selesai">
            <button class="btn btn-primary btn-sm"><i class="bi bi-check2-all"></i> Konfirmasi selesai</button>
        </form>
        <button type="button" class="btn btn-outline btn-sm" data-revision-toggle="revisi-{{ $order->id }}" aria-expanded="{{ $hasRevisionError ? 'true' : 'false' }}"><i class="bi bi-arrow-repeat"></i> Minta revisi</button>
    </div>

    <form id="revisi-{{ $order->id }}" method="POST" action="{{ route('orders.confirmDelivery', $order) }}" @if(! $hasRevisionError) hidden @endif class="mt-3 max-w-xl space-y-2 rounded-xl border border-line bg-white p-4">
        @csrf @method('PATCH')
        <input type="hidden" name="action" value="revisi">
        <input type="hidden" name="order" value="{{ $order->id }}">
        <label for="revision_note_{{ $order->id }}" class="block text-sm font-semibold">Apa yang perlu direvisi? <span class="text-bad">*</span></label>
        <textarea id="revision_note_{{ $order->id }}" name="revision_note" rows="4" minlength="10" maxlength="1000" required class="field !h-auto py-2.5" placeholder="Contoh: Warna logo tolong lebih gelap, dan teks di bagian bawah diperbesar.">{{ old('order') == $order->id ? old('revision_note') : '' }}</textarea>
        @if($hasRevisionError)<div class="err">{{ $errors->first('revision_note') }}</div>@endif
        <p class="help">Wajib diisi (min. 10 karakter) supaya freelancer tahu bagian mana yang harus diperbaiki.</p>
        <div class="flex gap-2">
            <button class="btn btn-primary btn-sm"><i class="bi bi-send"></i> Kirim permintaan revisi</button>
            <button type="button" class="btn btn-ghost btn-sm" data-revision-toggle="revisi-{{ $order->id }}">Batal</button>
        </div>
    </form>
</div>
