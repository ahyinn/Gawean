{{-- Form rekening / e-wallet (pencairan freelancer & refund client). Butuh: $user (boleh null untuk data lama) --}}
@php
    $providers = config('payment.payout_providers');
    $banks = collect($providers)->filter(fn ($t) => $t === 'bank')->keys();
    $wallets = collect($providers)->filter(fn ($t) => $t === 'ewallet')->keys();
    $curProvider = old('payout_provider', $user->payout_provider);
@endphp
<div class="space-y-4 rounded-xl border border-line p-4 sm:p-5">
    <div>
        <h3 class="!text-base"><i class="bi bi-wallet2 text-g700"></i> Rekening / e-wallet</h3>
        <p class="help !mt-1">
            @if($user->is_freelancer && $user->is_client)
                Dipakai admin untuk mencairkan pembayaranmu sebagai freelancer, dan mengembalikan dana kalau pesananmu sebagai client ditolak.
            @elseif($user->is_client)
                Dipakai admin untuk mengembalikan dana (refund) kalau pesananmu ditolak freelancer.
            @else
                Setelah pesanan selesai, admin Gawean mentransfer pembayaranmu ke akun ini.
            @endif
            Pastikan nomor dan nama pemilik benar.
        </p>
    </div>

    <div>
        <label for="payout_provider" class="label">Bank / e-wallet <span class="text-bad">*</span></label>
        <select id="payout_provider" name="payout_provider" class="field @error('payout_provider') is-invalid @enderror" required>
            <option value="">Pilih tujuan pencairan</option>
            <optgroup label="Bank">
                @foreach($banks as $b)<option value="{{ $b }}" @selected($curProvider === $b)>{{ $b }}</option>@endforeach
            </optgroup>
            <optgroup label="E-wallet">
                @foreach($wallets as $w)<option value="{{ $w }}" @selected($curProvider === $w)>{{ $w }}</option>@endforeach
            </optgroup>
        </select>
        @error('payout_provider')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="payout_account_number" class="label">Nomor rekening / e-wallet <span class="text-bad">*</span></label>
            <input id="payout_account_number" type="text" name="payout_account_number" inputmode="numeric" autocomplete="off" maxlength="30" required
                   value="{{ old('payout_account_number', $user->payout_account_number) }}" class="field @error('payout_account_number') is-invalid @enderror" placeholder="Mis. 1234567890 atau 08123456789">
            @error('payout_account_number')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="payout_account_name" class="label">Atas nama <span class="text-bad">*</span></label>
            <input id="payout_account_name" type="text" name="payout_account_name" maxlength="100" required
                   value="{{ old('payout_account_name', $user->payout_account_name) }}" class="field @error('payout_account_name') is-invalid @enderror" placeholder="Sesuai nama di rekening / akun">
            @error('payout_account_name')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <p class="help">Untuk e-wallet, isi nomor HP yang terdaftar (misalnya 08xxxxxxxxxx).</p>
</div>
