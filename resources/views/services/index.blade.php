@extends('layouts.app')
@section('title', 'Gawean - Jasa Freelance Mahasiswa')

@section('content')
@php
    $isSearching = request()->anyFilled(['q', 'category', 'max_price']);
    $activeCategory = $categories->firstWhere('id', (int) request('category'));
    $me = auth()->user();
    $keep = fn (array $extra = []) => array_filter(array_merge([
        'q' => request('q'), 'category' => request('category'), 'max_price' => request('max_price'), 'sort' => request('sort'),
    ], $extra));
@endphp

@if($isSearching)
{{-- ============================ DAFTAR JASA / HASIL PENCARIAN ============================ --}}
<div class="fv-wrap" style="padding-bottom:8px">
    <div class="fv-crumb">
        <a href="{{ route('home') }}" aria-label="Beranda"><i class="bi bi-house-door"></i></a>
        <span>/</span>
        <span>{{ $activeCategory ? $activeCategory->name : 'Hasil pencarian' }}</span>
    </div>

    <h1 class="fv-h1">
        @if(request('q'))
            Hasil untuk &ldquo;{{ request('q') }}&rdquo;
        @elseif($activeCategory)
            {{ $activeCategory->name }}
        @else
            Semua jasa
        @endif
    </h1>
    <p class="fv-lead">
        @if($activeCategory && ! request('q'))
            Jasa {{ \Illuminate\Support\Str::lower($activeCategory->name) }} dari freelancer mahasiswa.
        @else
            Temukan freelancer mahasiswa untuk kebutuhanmu.
        @endif
    </p>

    <div class="fv-styles">
        <a href="{{ route('home', $keep(['category' => null])) ?: route('home') }}" class="fv-style {{ ! $activeCategory ? 'is-active' : '' }}"><i class="bi bi-grid"></i> Semua</a>
        @foreach($categories as $c)
            <a href="{{ route('home', $keep(['category' => $c->id])) }}" class="fv-style {{ $activeCategory && $activeCategory->id === $c->id ? 'is-active' : '' }}"><i class="bi {{ $c->icon }}"></i> {{ $c->name }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('home') }}" class="fv-filters">
        <input type="hidden" name="q" value="{{ request('q') }}">
        <input type="hidden" name="category" value="{{ request('category') }}">

        <details class="fv-drop" @if(request('max_price')) open @endif>
            <summary>Anggaran @if(request('max_price'))<span class="fv-mute">· maks. Rp {{ number_format((int) request('max_price'), 0, ',', '.') }}</span>@endif <i class="bi bi-chevron-down" style="font-size:13px"></i></summary>
            <div class="fv-drop-body">
                <label for="max_price">Harga maksimal (Rp)</label>
                <input id="max_price" type="number" min="0" name="max_price" value="{{ request('max_price') }}" placeholder="Tanpa batas">
                <div style="display:flex;gap:8px">
                    <button class="fv-btn fv-btn--sm" type="submit">Terapkan</button>
                    <a class="fv-btn fv-btn--sm fv-btn--line" href="{{ route('home', $keep(['max_price' => null])) ?: route('home') }}">Hapus</a>
                </div>
            </div>
        </details>

        <span class="fv-count">{{ number_format($services->total(), 0, ',', '.') }} hasil</span>
        <label class="fv-sort">Urutkan:
            <select name="sort" onchange="this.form.submit()" aria-label="Urutkan">
                <option value="terbaru" @selected(request('sort', 'terbaru') === 'terbaru')>Terbaru</option>
                <option value="termurah" @selected(request('sort') === 'termurah')>Harga terendah</option>
                <option value="termahal" @selected(request('sort') === 'termahal')>Harga tertinggi</option>
            </select>
        </label>
    </form>

    <div class="fv-grid" style="margin-top:32px">
        @forelse($services as $service)
            <x-service-card :service="$service" />
        @empty
            <div class="fv-empty">
                <h3>Belum ada jasa yang cocok</h3>
                <p class="fv-mute" style="margin:0 0 20px">Coba ubah kata kunci, kategori, atau batas harga.</p>
                <a href="{{ route('home') }}" class="fv-btn">Hapus semua filter</a>
            </div>
        @endforelse
    </div>
    <div style="margin-top:40px">{{ $services->links() }}</div>
</div>

@else
@guest
{{-- ============================ BERANDA TAMU ============================ --}}
@php
    // Satu gambar jasa terbaru per kategori, dipakai untuk slide beranda & kartu "Jasa populer"
    $popularImages = \App\Models\Service::whereNotNull('image')->latest()->get(['category_id', 'image'])->unique('category_id')->pluck('image', 'category_id');
    $slideGradients = [
        'linear-gradient(150deg,#cdeee0 0,#0f9d76 68%,#0c3d33 100%)',
        'linear-gradient(150deg,#d9e6fb 0,#3b82a6 68%,#0f3a4d 100%)',
        'linear-gradient(150deg,#efe3a6 0,#52a77a 68%,#0c3d33 100%)',
        'linear-gradient(150deg,#f3d4ea 0,#7c6bb3 68%,#2a1f5c 100%)',
        'linear-gradient(150deg,#fbd9d0 0,#d9715b 68%,#5c1f14 100%)',
    ];
@endphp
<section class="fv-hero">
    @if($categories->isNotEmpty())
        {{-- Slide gambar per kategori: klik slide untuk membuka kategorinya --}}
        <div class="fv-hero-slider" data-hero-slider role="region" aria-roledescription="carousel" aria-label="Kategori jasa">
            <div class="fv-slides">
                @foreach($categories as $c)
                    <a href="{{ route('home', ['category' => $c->id]) }}" class="fv-slide {{ $loop->first ? 'is-active' : '' }}" data-slide @unless($loop->first) aria-hidden="true" tabindex="-1" @endunless aria-label="{{ $c->name }}">
                        @if(isset($popularImages[$c->id]))
                            <img src="{{ asset('storage/'.$popularImages[$c->id]) }}" alt="" @if(! $loop->first) loading="lazy" @endif>
                        @else
                            <span class="fv-slide-ph" style="background:{{ $slideGradients[$loop->index % count($slideGradients)] }}"><i class="bi {{ $c->icon }}"></i></span>
                        @endif
                        <span class="fv-slide-cap">
                            <span class="fv-slide-tag"><i class="bi {{ $c->icon }}"></i> {{ $c->services_count }} jasa</span>
                            <strong>{{ $c->name }}</strong>
                            <span class="fv-slide-go">Lihat jasa <i class="bi bi-arrow-right"></i></span>
                        </span>
                    </a>
                @endforeach
            </div>
            @if($categories->count() > 1)
                <div class="fv-slider-ctl">
                    <div class="fv-dots" role="tablist" aria-label="Pilih slide">
                        @foreach($categories as $c)
                            <button type="button" data-dot class="{{ $loop->first ? 'is-active' : '' }}" aria-label="Slide {{ $c->name }}"></button>
                        @endforeach
                    </div>
                    <div class="fv-arrows">
                        <button type="button" data-prev aria-label="Slide sebelumnya"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" data-next aria-label="Slide berikutnya"><i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
            @endif
        </div>
    @elseif(file_exists(public_path('video/hero.mp4')))
        <video autoplay muted loop playsinline preload="metadata" aria-hidden="true"
               @if(file_exists(public_path('video/hero.jpg'))) poster="{{ asset('video/hero.jpg') }}" @endif>
            <source src="{{ asset('video/hero.mp4') }}" type="video/mp4">
        </video>
    @else
        <div class="fv-hero-bg" aria-hidden="true"></div>
    @endif
    <div class="fv-wrap fv-hero-in">
        <h1>Butuh bantuan? Cari mahasiswa yang jago</h1>
        <form id="heroSearch" method="GET" action="{{ route('home') }}" role="search" class="fv-hero-search">
            <label for="heroQ" class="fv-sr">Cari jasa</label>
            <input id="heroQ" type="search" name="q" placeholder="Coba: desain logo, edit video, website">
            <button type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>
        <div class="fv-hero-chips">
            @foreach($categories->take(5) as $c)
                <a href="{{ route('home', ['category' => $c->id]) }}">{{ $c->name }} <i class="bi bi-arrow-right"></i></a>
            @endforeach
        </div>
    </div>
</section>

@php
    $statFreelancers = \App\Models\User::where('is_freelancer', true)->count();
    $statServices = \App\Models\Service::count();
    $pastels = ['#c9f0dc', '#fbd9d0', '#efe3a6', '#d9e6fb', '#f3d4ea', '#dcd6f7'];
@endphp

<div class="fv-wrap">
    <dl class="fv-stats" style="margin:0">
        <div><strong>{{ number_format($statFreelancers, 0, ',', '.') }}</strong>freelancer mahasiswa</div>
        <div><strong>{{ number_format($statServices, 0, ',', '.') }}</strong>jasa tersedia</div>
        <div><strong>{{ $categories->count() }}</strong>kategori</div>
    </dl>

    @if($categories->isNotEmpty())
        <div class="fv-catgrid">
            @foreach($categories as $c)
                <a href="{{ route('home', ['category' => $c->id]) }}" class="fv-catcard">
                    <i class="bi {{ $c->icon }}"></i>
                    <span>{{ $c->name }}<small>{{ $c->services_count }} jasa</small></span>
                </a>
            @endforeach
        </div>

        <section class="fv-sec">
            <h2 class="fv-h2" style="margin-bottom:28px">Jasa populer</h2>
            <div data-carousel class="fv-car">
                <button type="button" data-prev aria-label="Sebelumnya" class="fv-arrow fv-arrow--prev"><i class="bi bi-chevron-left"></i></button>
                <button type="button" data-next aria-label="Berikutnya" class="fv-arrow"><i class="bi bi-chevron-right"></i></button>
                <div class="track fv-track">
                    @foreach($categories as $c)
                        <a href="{{ route('home', ['category' => $c->id]) }}" class="fv-pop-card">
                            <h3>{{ $c->name }}</h3>
                            @if(isset($popularImages[$c->id]))
                                <div class="fv-pop-img"><img src="{{ asset('storage/'.$popularImages[$c->id]) }}" alt="" loading="lazy"></div>
                            @else
                                <div class="fv-pop-img" style="background:{{ $pastels[$loop->index % count($pastels)] }};color:#013914"><i class="bi {{ $c->icon }}"></i></div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="fv-sec" id="cara-kerja">
        <div class="fv-feat-head">
            <h2 class="fv-h2">Semua beres bersama freelancer</h2>
            <a href="{{ route('register') }}" class="fv-btn">Gabung sekarang</a>
        </div>
        <div class="fv-feat">
            <div><i class="bi bi-grid-3x3-gap"></i><p>Pilih jasa dari freelancer mahasiswa di berbagai kampus</p></div>
            <div><i class="bi bi-shield-check"></i><p>Admin memverifikasi pembayaranmu, dana ditahan di Gawean</p></div>
            <div><i class="bi bi-lightning-charge"></i><p>Freelancer menerima dan mengirim hasil, kamu cek lalu konfirmasi selesai</p></div>
            <div><i class="bi bi-chat-square-heart"></i><p>Dana cair setelah kamu konfirmasi selesai, lalu beri ulasan</p></div>
        </div>
    </section>

    <section class="fv-sec">
        <div class="fv-banner">
            <div>
                <h2>Punya skill? Tawarkan jasamu</h2>
                <ul>
                    <li><i class="bi bi-check2-circle"></i>Atur harga dan kategori sendiri</li>
                    <li><i class="bi bi-check2-circle"></i>Terima pesanan langsung dari sesama mahasiswa</li>
                    <li><i class="bi bi-check2-circle"></i>Bangun reputasi lewat rating dan leaderboard</li>
                </ul>
                <a href="{{ route('seller.create') }}" class="fv-btn fv-btn--green">Mulai jadi freelancer</a>
            </div>
            <div class="fv-banner-art" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></div>
        </div>
    </section>

    <section class="fv-sec" id="katalog">
        <h2 class="fv-h2" style="margin-bottom:28px">Jasa terbaru</h2>
        <div class="fv-grid">
            @forelse($services as $service)
                <x-service-card :service="$service" />
            @empty
                <div class="fv-empty"><h3>Belum ada jasa</h3><p class="fv-mute" style="margin:0">Jasa akan muncul di sini setelah freelancer menambahkannya.</p></div>
            @endforelse
        </div>
        <div style="margin-top:40px">{{ $services->links() }}</div>
    </section>
</div>

@else
{{-- ============================ BERANDA PENGGUNA LOGIN ============================ --}}
@php
    $completion = $me->profileCompletion();
    $firstName = \Illuminate\Support\Str::before($me->name, ' ');
@endphp
<section class="fv-welcome">
    <div class="fv-wrap">
        <h1>Selamat datang, {{ $firstName }}</h1>
        <div class="fv-tiles">
            <div class="fv-tile">
                <small>CARI JASA</small>
                <h3>Mau pesan apa hari ini?</h3>
                <form method="GET" action="{{ route('home') }}" role="search">
                    <label for="tileQ" class="fv-sr">Cari jasa</label>
                    <input id="tileQ" type="search" name="q" placeholder="Contoh: desain poster acara">
                    <button type="submit" aria-label="Cari"><i class="bi bi-arrow-up"></i></button>
                </form>
            </div>
            <div class="fv-tile">
                <small>PINTASAN</small>
                <h3>Pesananmu</h3>
                <p class="fv-mute" style="margin:0 0 14px">Pantau status pembayaran dan pengerjaan.</p>
                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    <a href="{{ route('orders.mine') }}" class="fv-btn fv-btn--sm">Pesanan saya</a>
                    @if($me->is_freelancer)
                        <a href="{{ route('orders.incoming') }}" class="fv-btn fv-btn--sm fv-btn--line">Pesanan masuk</a>
                        <a href="{{ route('services.create') }}" class="fv-btn fv-btn--sm fv-btn--line">Tambah jasa</a>
                    @else
                        <a href="{{ route('seller.create') }}" class="fv-btn fv-btn--sm fv-btn--line">Jadi freelancer</a>
                    @endif
                </div>
            </div>
            <div class="fv-tile">
                <small>PROGRES PROFIL</small>
                <h3>Profil kamu {{ $completion['percent'] }}% lengkap</h3>
                <div class="fv-meter" role="progressbar" aria-valuenow="{{ $completion['percent'] }}" aria-valuemin="0" aria-valuemax="100"><div style="width:{{ $completion['percent'] }}%"></div></div>
                @if($completion['percent'] < 100)
                    <a href="{{ route('profile.edit') }}" class="fv-btn fv-btn--sm fv-btn--line">Lengkapi profil</a>
                @else
                    <span class="fv-mute">Semua data profil sudah terisi.</span>
                @endif
            </div>
        </div>
    </div>
</section>

<div class="fv-wrap">
    <section class="fv-sec" id="katalog">
        <h2 class="fv-h2" style="margin-bottom:8px">Jelajahi jasa</h2>
        <div class="fv-styles">
            @foreach($categories as $c)
                <a href="{{ route('home', ['category' => $c->id]) }}" class="fv-style"><i class="bi {{ $c->icon }}"></i> {{ $c->name }}</a>
            @endforeach
        </div>
        <div class="fv-grid" style="margin-top:24px">
            @forelse($services as $service)
                <x-service-card :service="$service" />
            @empty
                <div class="fv-empty">
                    <h3>Belum ada jasa</h3>
                    <p class="fv-mute" style="margin:0 0 20px">Jasa akan muncul di sini setelah freelancer menambahkannya.</p>
                    @if($me->is_freelancer)<a href="{{ route('services.create') }}" class="fv-btn">Tambah jasa pertama</a>@endif
                </div>
            @endforelse
        </div>
        <div style="margin-top:40px">{{ $services->links() }}</div>
    </section>

    @if($topSellers->isNotEmpty())
    <section class="fv-sec">
        <div style="display:flex;justify-content:space-between;align-items:end;gap:16px;margin-bottom:12px">
            <h2 class="fv-h2">Freelancer terlaris</h2>
            <a href="{{ route('leaderboard') }}" class="fv-btn fv-btn--sm fv-btn--line">Lihat semua</a>
        </div>
        <p class="fv-mute" style="margin:0 0 12px">Berdasarkan jumlah pesanan selesai.</p>
        @include('leaderboard._list', ['users' => $topSellers])
    </section>
    @endif
</div>
@endguest
@endif
@endsection
