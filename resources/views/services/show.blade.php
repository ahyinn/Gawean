@extends('layouts.app')
@section('title', $service->title)

@section('content')
@php
    $owner = $service->user;
    $isOwner = auth()->check() && auth()->id() === $service->user_id;

    // Jasa lain di kategori yang sama (data asli)
    $related = \App\Models\Service::with(['user', 'category'])
        ->where('category_id', $service->category_id)
        ->where('id', '!=', $service->id)
        ->latest()->take(3)->get();

    // Ulasan untuk freelancer ini + sebaran bintang (data asli)
    $reviews = $owner->reviews()->with('reviewer')->latest()->limit(5)->get();
    $dist = $owner->reviews()->toBase()->selectRaw('rating, count(*) as c')->groupBy('rating')->pluck('c', 'rating');
    $reviewCount = (int) $owner->reviews_total;
@endphp

<div class="wrap py-8">
    <div class="crumbs mb-4">
        <a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Beranda</a>
        <i class="bi bi-chevron-right text-xs"></i>
        <a href="{{ route('home', ['category' => $service->category_id]) }}">{{ $service->category->name }}</a>
    </div>

    <h1 class="max-w-4xl">{{ $service->title }}</h1>

    <div class="card mt-5 flex flex-wrap items-center gap-4 p-4">
        <x-avatar :user="$owner" :size="52" />
        <div class="min-w-0 flex-1">
            <a href="{{ route('freelancers.show', $owner) }}" class="font-head text-lg font-bold hover:text-g700 hover:underline">{{ $owner->name }}</a>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-mute">
                @if($owner->campus)<span><i class="bi bi-mortarboard"></i> {{ $owner->campus }}</span>@endif
                @if($owner->rating !== null)
                    <span><i class="bi bi-star-fill text-star"></i> <strong class="text-ink">{{ number_format($owner->rating, 1) }}</strong> ({{ $reviewCount }} ulasan)</span>
                @else
                    <span>Belum ada ulasan</span>
                @endif
            </div>
        </div>
        <button type="button" data-copy class="btn btn-outline btn-sm"><i class="bi bi-share"></i> <span data-copy-label>Bagikan</span></button>
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="space-y-8 lg:col-span-2">
            <div class="overflow-hidden rounded-xl border border-line bg-g100">
                @if($service->image)
                    <img src="{{ asset('storage/'.$service->image) }}" alt="{{ $service->title }}" class="aspect-[16/10] w-full object-cover">
                @else
                    <div class="grid aspect-[16/10] place-items-center bg-gradient-to-br from-g100 via-g200 to-g300 text-g700">
                        <i class="bi {{ $service->category->icon }} text-8xl opacity-80"></i>
                    </div>
                @endif
            </div>

            <section class="card card-pad">
                <h2>Tentang jasa ini</h2>
                <p class="mt-3 max-w-[72ch] whitespace-pre-line text-base leading-7">{{ $service->description }}</p>
            </section>

            <section class="card card-pad">
                <h2>Alur pengerjaan</h2>
                <ol class="mt-5 grid gap-5 sm:grid-cols-3">
                    <li><span class="mb-2 grid h-9 w-9 place-items-center rounded-full bg-g700 font-bold text-white">1</span><strong class="block">Pesan &amp; bayar</strong><span class="text-sm text-mute">Kirim pesanan, pilih metode bayar, lalu unggah bukti transfer.</span></li>
                    <li><span class="mb-2 grid h-9 w-9 place-items-center rounded-full bg-g700 font-bold text-white">2</span><strong class="block">Admin verifikasi</strong><span class="text-sm text-mute">Admin memeriksa bukti. Dana ditahan Gawean dan pesanan diteruskan.</span></li>
                    <li><span class="mb-2 grid h-9 w-9 place-items-center rounded-full bg-g700 font-bold text-white">3</span><strong class="block">Dikerjakan &amp; selesai</strong><span class="text-sm text-mute">Freelancer menerima, mengerjakan, lalu menandainya selesai.</span></li>
                </ol>
            </section>

            <section class="card card-pad" id="ulasan">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2>Ulasan untuk {{ \Illuminate\Support\Str::before($owner->name, ' ') }}</h2>
                        <p class="text-sm text-mute">Dari pembeli yang pesanannya sudah selesai.</p>
                    </div>
                    @if($owner->rating !== null)
                        <div class="text-right"><span class="font-head text-3xl font-bold">{{ number_format($owner->rating, 1) }}</span><span class="text-mute"> / 5</span><div class="text-sm text-mute">{{ $reviewCount }} ulasan</div></div>
                    @endif
                </div>

                @if($reviews->isEmpty())
                    <p class="mt-6 rounded-xl bg-mist p-6 text-center text-mute">Belum ada ulasan untuk freelancer ini.</p>
                @else
                    <div class="mt-5 space-y-2 rounded-xl bg-mist/70 p-4">
                        @foreach([5,4,3,2,1] as $star)
                            @php $n = (int) ($dist[$star] ?? 0); $pct = $reviewCount ? round($n / $reviewCount * 100) : 0; @endphp
                            <div class="flex items-center gap-3 text-sm">
                                <span class="w-14 shrink-0 text-mute">{{ $star }} bintang</span>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-white ring-1 ring-line"><div class="h-full rounded-full bg-star" style="width:{{ $pct }}%"></div></div>
                                <span class="w-8 shrink-0 text-right text-mute">{{ $n }}</span>
                            </div>
                        @endforeach
                    </div>
                    <ul class="mt-6 divide-y divide-line/70">
                        @foreach($reviews as $review)
                            <li class="py-5 first:pt-0">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$review->reviewer" :size="40" />
                                        <div>
                                            <div class="font-semibold">{{ $review->reviewer->name }}</div>
                                            <x-stars :value="$review->rating" />
                                        </div>
                                    </div>
                                    <span class="whitespace-nowrap text-xs text-mute">{{ \App\Support\Waktu::relatif($review->created_at) }}</span>
                                </div>
                                @if($review->comment)
                                    <p class="mt-3 whitespace-pre-line break-words text-[15px] leading-6">{{ $review->comment }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if($reviewCount > $reviews->count())
                        <a href="{{ route('freelancers.show', $owner) }}#ulasan" class="btn btn-outline btn-block mt-2">Lihat semua {{ $reviewCount }} ulasan</a>
                    @endif
                @endif
            </section>
        </div>

        {{-- Kolom kanan --}}
        <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
            <div class="card card-pad">
                <p class="text-sm text-mute">Harga jasa</p>
                <p class="font-head text-4xl font-extrabold text-g800">Rp {{ number_format($service->price, 0, ',', '.') }}</p>

                @auth
                    @if($isOwner)
                        <div class="mt-5 rounded-lg bg-mist p-3 text-sm text-mute">Ini jasa milik kamu sendiri.</div>
                        <a href="{{ route('services.edit', $service) }}" class="btn btn-outline btn-block mt-3"><i class="bi bi-pencil"></i> Ubah jasa</a>
                    @else
                        <form method="POST" action="{{ route('orders.store', $service) }}" class="mt-5 space-y-4">
                            @csrf
                            <div>
                                <label for="note" class="label">Catatan untuk freelancer <span class="font-normal text-mute">(opsional)</span></label>
                                <textarea id="note" name="note" rows="3" class="field @error('note') is-invalid @enderror"
                                          placeholder="Contoh: butuh selesai sebelum tanggal 30">{{ old('note') }}</textarea>
                                @error('note')<div class="err">{{ $message }}</div>@enderror
                            </div>
                            <button class="btn btn-primary btn-block"><i class="bi bi-bag-plus"></i> Pesan jasa</button>
                        </form>
                        <div class="mt-3"><x-chat-button :target="$owner" label="Chat freelancer" class="btn btn-outline btn-block" /></div>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-block mt-5">Masuk untuk memesan</a>
                    <p class="mt-3 text-center text-sm text-mute">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-g700 underline">Daftar</a></p>
                @endauth
            </div>

            <div class="card card-pad">
                <ul class="space-y-3 text-sm">
                    <li class="flex gap-3"><i class="bi bi-shield-check mt-0.5 text-lg text-g600"></i><span>Bukti pembayaran diverifikasi admin Gawean sebelum pesanan diteruskan.</span></li>
                    <li class="flex gap-3"><i class="bi bi-lock mt-0.5 text-lg text-g600"></i><span>Dana ditahan sampai pesanan selesai.</span></li>
                </ul>
            </div>
        </aside>
    </div>

    @if($related->isNotEmpty())
        <section class="mt-16">
            <div class="mb-5 flex items-end justify-between">
                <h2 class="section-title">Jasa lain di {{ $service->category->name }}</h2>
                <a href="{{ route('home', ['category' => $service->category_id]) }}" class="text-sm font-semibold text-g700 hover:underline">Lihat semua</a>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($related as $r)<x-service-card :service="$r" />@endforeach
            </div>
        </section>
    @endif
</div>
@endsection
