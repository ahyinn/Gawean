@extends('layouts.app')
@section('title', $freelancer->name.' - Freelancer Gawean')

@section('content')
@php
    $services = $services ?? $freelancer->services()->with('category')->latest()->get();
    $services->each(fn ($s) => $s->setRelation('user', $freelancer)); // hindari query berulang
    $firstName = explode(' ', trim((string) $freelancer->name))[0] ?? $freelancer->name;
    [$jurusan, $kampus] = array_pad(explode(' · ', (string) $freelancer->campus), 2, '');
    $firstCategory = $services->first()?->category;
@endphp
<div class="wrap py-8">
    <div class="crumbs mb-4">
        <a href="{{ route('home') }}">Beranda</a>
        @if($firstCategory)<i class="bi bi-chevron-right text-xs"></i><a href="{{ route('home', ['category' => $firstCategory->id]) }}">{{ $firstCategory->name }}</a>@endif
        <i class="bi bi-chevron-right text-xs"></i><span class="cur">{{ $freelancer->name }}</span>
    </div>

    <div class="card card-pad">
        <div class="flex flex-wrap items-center gap-5">
            <x-avatar :user="$freelancer" :size="96" />
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="!text-3xl">{{ $freelancer->name }}</h1>
                    <span class="pill pill-ok"><i class="bi bi-lightning-charge-fill"></i> Freelancer</span>
                </div>
                @if($freelancer->campus)
                    <div class="mt-1 text-mute"><i class="bi bi-mortarboard"></i> {{ $jurusan }}@if($kampus !== '') &middot; <strong class="text-ink">{{ $kampus }}</strong>@endif</div>
                @endif
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-mute">
                    @if($freelancer->rating !== null)
                        <span><i class="bi bi-star-fill text-star"></i> <strong class="text-ink">{{ number_format($freelancer->rating, 1) }}</strong> &middot; {{ $freelancer->reviews_total }} ulasan</span>
                    @else
                        <span><i class="bi bi-star"></i> Belum ada ulasan</span>
                    @endif
                    <span><i class="bi bi-briefcase"></i> {{ $services->count() }} layanan</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                @auth
                    @if(auth()->id() === $freelancer->id)
                        <a href="{{ route('profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Ubah profil</a>
                    @endif
                @endauth
                <x-chat-button :target="$freelancer" class="btn btn-outline" :label="'Chat '.$firstName" />
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2" data-tabs="tentang">
            <div role="tablist" class="flex gap-1 overflow-x-auto border-b border-line">
                <button type="button" role="tab" data-tab-btn="tentang" class="-mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold"><i class="bi bi-person"></i> Tentang</button>
                <button type="button" role="tab" data-tab-btn="layanan" class="-mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold"><i class="bi bi-tools"></i> Layanan <span class="ml-1 rounded-full bg-mist px-2 py-0.5 text-xs">{{ $services->count() }}</span></button>
                <button type="button" role="tab" data-tab-btn="ulasan" class="-mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold"><i class="bi bi-star"></i> Ulasan</button>
            </div>

            <div class="pt-6">
                <div data-tab-panel="tentang">
                    <div class="card card-pad">
                        <h2 class="!text-lg">Tentang freelancer</h2>
                        <p class="mt-3 whitespace-pre-line break-words">{{ $freelancer->bio ?: 'Freelancer ini belum menulis deskripsi.' }}</p>
                        @if($jurusan !== '' && $kampus !== '')
                            <p class="mt-3 text-mute">Saat ini aktif kuliah jurusan {{ $jurusan }} di {{ $kampus }}.</p>
                        @endif
                        @if(! empty($freelancer->skills))
                            <h3 class="mb-2 mt-6 !text-base"><i class="bi bi-tools text-g600"></i> Keahlian</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach($freelancer->skills as $skill)<span class="pill pill-info">{{ $skill }}</span>@endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div data-tab-panel="layanan" hidden>
                    <div class="grid gap-5 sm:grid-cols-2">
                        @forelse($services as $service)
                            <x-service-card :service="$service" />
                        @empty
                            <div class="card col-span-full p-10 text-center text-mute">Freelancer ini belum punya layanan.</div>
                        @endforelse
                    </div>
                </div>

                <div data-tab-panel="ulasan" hidden id="ulasan">
                    @forelse($reviews as $review)
                        <div class="card card-pad mb-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$review->reviewer" :size="40" />
                                    <div><div class="font-semibold">{{ $review->reviewer->name }}</div><x-stars :value="$review->rating" /></div>
                                </div>
                                <span class="whitespace-nowrap text-xs text-mute">{{ \App\Support\Waktu::relatif($review->created_at) }}</span>
                            </div>
                            @if($review->comment)<p class="mt-3 whitespace-pre-line break-words">{{ $review->comment }}</p>@endif
                        </div>
                    @empty
                        <div class="card p-10 text-center text-mute">Belum ada ulasan untuk freelancer ini.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
            <div class="card card-pad">
                <p class="flex items-center gap-2 text-sm font-semibold"><span class="h-2.5 w-2.5 rounded-full {{ $services->count() ? 'bg-g600' : 'bg-slate-300' }}"></span> {{ $services->count() > 0 ? 'Siap menerima order' : 'Belum ada layanan' }}</p>
                <h2 class="mt-3 !text-lg">Pesan jasa {{ $firstName }}</h2>
                <p class="mt-1 text-sm text-mute">Pilih layanan yang kamu butuhkan, lalu tulis catatan untuk freelancer saat memesan.</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li class="flex gap-2.5"><i class="bi bi-shield-check text-g600"></i> Bukti pembayaran diverifikasi admin Gawean.</li>
                    <li class="flex gap-2.5"><i class="bi bi-lock text-g600"></i> Dana ditahan sampai pesanan selesai.</li>
                    <li class="flex gap-2.5"><i class="bi bi-chat-left-text text-g600"></i> Catatan kebutuhan dikirim langsung ke freelancer.</li>
                </ul>
                @if($services->count() > 0)
                    <a href="#layanan" data-tab-goto="layanan" class="btn btn-primary btn-block mt-5">Lihat layanan</a>
                @endif
            </div>
            @if($jurusan !== '' || $kampus !== '')
                <div class="card card-pad">
                    <h3 class="!text-base">Info kampus</h3>
                    <p class="text-xs text-mute">Data yang diisi freelancer</p>
                    <dl class="mt-3 space-y-2 text-sm">
                        @if($kampus !== '')<div><dt class="text-mute">Institusi</dt><dd class="font-semibold">{{ $kampus }}</dd></div>@endif
                        @if($jurusan !== '')<div><dt class="text-mute">Program studi</dt><dd class="font-semibold">{{ $jurusan }}</dd></div>@endif
                    </dl>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
