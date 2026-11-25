<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Gawean')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/gawean.css') }}?v={{ @filemtime(public_path('css/gawean.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/fiverr.css') }}?v={{ @filemtime(public_path('css/fiverr.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="min-h-screen bg-white">

@php
    $navUser = auth()->user();
    $navUnreadNotifications = $navUnreadNotifications ?? 0;
    $navUnreadMessages = $navUnreadMessages ?? 0;
    $navCategories = $navCategories ?? collect();
    $activeCategoryId = request()->routeIs('home') ? (int) request('category') : 0;
    $needsRole = $navUser && ! $navUser->is_client && ! $navUser->is_freelancer;
    // Beranda tamu: header transparan di atas hero, jadi solid saat di-scroll
    $overHero = false;
    // Isi panel kategori: jasa terbaru per kategori (satu query)
    $navMega = $navCategories->isNotEmpty()
        ? \App\Models\Service::select('id', 'title', 'category_id')->latest()->limit(300)->get()->groupBy('category_id')
        : collect();
@endphp

<a href="#konten" class="fv-sr">Lewati ke konten</a>

<header class="fv-header {{ $overHero ? 'is-over' : '' }}" id="fvHeader">
    <div class="fv-wrap fv-bar">
        <button type="button" id="menuBtn" class="fv-icon fv-burger" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu"><i class="bi bi-list"></i></button>

        <a href="{{ route('home') }}" class="fv-logo" aria-label="Gawean, ke beranda">gawean<i>.</i></a>

        <form method="GET" action="{{ route('home') }}" role="search" data-search-reveal class="fv-search">
            <label for="navSearch" class="fv-sr">Cari jasa</label>
            <input id="navSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Jasa apa yang kamu cari hari ini?">
            <button type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>

        <nav class="fv-nav" aria-label="Menu akun">
            <a href="{{ route('leaderboard') }}" class="fv-link fv-hide-m">Leaderboard</a>
            @auth
                <a href="{{ route('chat.index') }}" class="fv-icon" aria-label="Chat" title="Chat">
                    <i class="bi bi-envelope"></i>
                    <span data-badge="messages" class="fv-badge" @if($navUnreadMessages < 1) hidden @endif>{{ $navUnreadMessages > 99 ? '99+' : $navUnreadMessages }}</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="fv-icon" aria-label="Notifikasi" title="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <span data-badge="notifications" class="fv-badge" @if($navUnreadNotifications < 1) hidden @endif>{{ $navUnreadNotifications > 99 ? '99+' : $navUnreadNotifications }}</span>
                </a>
                <a href="{{ route('orders.mine') }}" class="fv-link fv-hide-m">Pesanan</a>

                <div style="position:relative" data-dropdown>
                    <button type="button" data-dropdown-btn aria-haspopup="true" aria-expanded="false" class="fv-icon" style="width:48px;height:48px" aria-label="Menu akun">
                        <x-avatar :user="$navUser" :size="46" class="fv-ava" />
                    </button>
                    <div data-dropdown-panel hidden class="fv-pop">
                        <div class="fv-pop-head">
                            <strong style="display:block;color:var(--fv-ink)">{{ $navUser->name }}</strong>
                            <span class="fv-mute" style="font-size:14px">{{ $navUser->email }}</span>
                        </div>
                        <div class="fv-pop-sec">
                            @if($navUser->is_freelancer)
                                <a href="{{ route('services.mine') }}"><i class="bi bi-briefcase"></i> Jasa saya</a>
                                <a href="{{ route('orders.incoming') }}"><i class="bi bi-inbox"></i> Pesanan masuk</a>
                            @endif
                            <a href="{{ route('orders.mine') }}"><i class="bi bi-bag-check"></i> Pesanan saya</a>
                            <a href="{{ route('leaderboard') }}"><i class="bi bi-trophy"></i> Leaderboard</a>
                        </div>
                        <div class="fv-pop-sec">
                            <a href="{{ $navUser->is_freelancer ? route('freelancers.show', $navUser) : route('clients.show', $navUser) }}"><i class="bi bi-person-circle"></i> Lihat profil saya</a>
                            <a href="{{ route('profile.edit') }}"><i class="bi bi-pencil-square"></i> Ubah profil</a>
                            <a href="{{ route('account.edit') }}"><i class="bi bi-gear"></i> Pengaturan akun</a>
                            @unless($navUser->is_freelancer)
                                <a href="{{ route('seller.create') }}" style="font-weight:600;color:var(--fv-green-d)"><i class="bi bi-lightning-charge" style="color:inherit"></i> Jadi freelancer</a>
                            @endunless
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="fv-pop-sec">
                            @csrf
                            <button type="submit" style="color:var(--fv-red)"><i class="bi bi-box-arrow-right" style="color:inherit"></i> Keluar</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('seller.create') }}" class="fv-link fv-hide-m">Jadi Freelancer</a>
                <span class="fv-sep" aria-hidden="true"></span>
                <a href="{{ route('login') }}" class="fv-link">Masuk</a>
                <a href="{{ route('register') }}" class="fv-btn fv-btn--join">Daftar</a>
            @endauth
        </nav>
    </div>

    <div id="mobileMenu" hidden class="fv-mobile">
        <form method="GET" action="{{ route('home') }}" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari jasa..." aria-label="Cari jasa">
            <button type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>
        <a href="{{ route('home') }}">Jelajahi jasa</a>
        <a href="{{ route('leaderboard') }}">Leaderboard</a>
        @auth
            <a href="{{ route('orders.mine') }}">Pesanan saya</a>
        @else
            <a href="{{ route('seller.create') }}">Jadi freelancer</a>
        @endauth
    </div>

    @if($navCategories->isNotEmpty())
        <div class="fv-catbar">
            <nav class="fv-wrap fv-cats" aria-label="Kategori jasa">
                <a href="{{ route('leaderboard') }}" class="fv-cat">Terlaris</a>
                @foreach($navCategories as $navCategory)
                    <a href="{{ route('home', ['category' => $navCategory->id]) }}" data-m="{{ $navCategory->id }}"
                       class="fv-cat {{ $activeCategoryId === $navCategory->id ? 'is-active' : '' }}">{{ $navCategory->name }}</a>
                @endforeach
            </nav>
            @foreach($navCategories as $navCategory)
                @php $items = ($navMega[$navCategory->id] ?? collect())->take(8); @endphp
                <div class="fv-mega" data-m="{{ $navCategory->id }}" hidden>
                    <div class="fv-wrap fv-mega-in">
                        @foreach($items->chunk(4) as $chunk)
                            <div>
                                @if($loop->first)<h4>Jasa terbaru di {{ $navCategory->name }}</h4>@else<h4>&nbsp;</h4>@endif
                                <ul>@foreach($chunk as $it)<li><a href="{{ route('services.show', $it->id) }}">{{ \Illuminate\Support\Str::limit($it->title, 46) }}</a></li>@endforeach</ul>
                            </div>
                        @endforeach
                        @if($items->count() < 5)<div></div>@endif
                        @if($items->isEmpty())<div><h4>{{ $navCategory->name }}</h4><p class="fv-mute">Belum ada jasa di kategori ini.</p></div><div></div>@endif
                        <a href="{{ route('home', ['category' => $navCategory->id]) }}" class="fv-mega-tile" style="text-decoration:none">
                            <i class="bi {{ $navCategory->icon }}"></i>
                            <strong>{{ $navCategory->name }}</strong>
                            <span>{{ ($navMega[$navCategory->id] ?? collect())->count() }} jasa dari freelancer mahasiswa. Lihat semua</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</header>

@if($needsRole)
    <div class="fv-notice" @if($overHero) style="margin-top:76px" @endif>Kamu belum memilih peran. <a href="{{ route('onboarding.role') }}">Pilih sebagai client, freelancer, atau keduanya</a></div>
@endif

@if(session('success'))
    <div data-flash role="status" class="fv-flash"><i class="bi bi-check-circle-fill"></i> <span>{{ session('success') }}</span> <button type="button" data-flash-close aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
@endif
@if(session('error'))
    <div data-flash role="alert" class="fv-flash fv-flash--error"><i class="bi bi-exclamation-triangle-fill"></i> <span>{{ session('error') }}</span> <button type="button" data-flash-close aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
@endif

<main id="konten">
    @yield('content')
</main>

<footer class="fv-footer">
    <div class="fv-wrap fv-foot">
        <div>
            <h4>Kategori</h4>
            <ul>
                @foreach($navCategories as $fc)
                    <li><a href="{{ route('home', ['category' => $fc->id]) }}">{{ $fc->name }}</a></li>
                @endforeach
                <li><a href="{{ route('home') }}">Semua jasa</a></li>
            </ul>
        </div>
        <div>
            <h4>Untuk client</h4>
            <ul>
                <li><a href="{{ route('home') }}#cara-kerja">Cara kerja Gawean</a></li>
                <li><a href="{{ route('home') }}">Jelajahi jasa</a></li>
                <li><a href="{{ route('leaderboard') }}">Leaderboard freelancer</a></li>
                @auth<li><a href="{{ route('orders.mine') }}">Pesanan saya</a></li>@endauth
            </ul>
        </div>
        <div>
            <h4>Untuk freelancer</h4>
            <ul>
                <li><a href="{{ route('seller.create') }}">Mulai menawarkan jasa</a></li>
                @auth
                    @if($navUser->is_freelancer)
                        <li><a href="{{ route('services.mine') }}">Jasa saya</a></li>
                        <li><a href="{{ route('orders.incoming') }}">Pesanan masuk</a></li>
                    @endif
                @else
                    <li><a href="{{ route('login') }}">Masuk sebagai freelancer</a></li>
                @endauth
            </ul>
        </div>
        <div>
            <h4>Tentang Gawean</h4>
            <ul>
                <li><span class="fv-mute" style="font-size:15px;line-height:1.6">Marketplace jasa freelance mahasiswa. Dana ditahan sampai pesanan selesai.</span></li>
            </ul>
        </div>
    </div>
    <div class="fv-wrap fv-legal">
        <span style="font-weight:700;color:var(--fv-ink);font-size:20px;letter-spacing:-.04em">gawean<span style="color:var(--fv-green)">.</span> <span class="fv-mute" style="font-weight:400;font-size:15px;letter-spacing:0">&copy; {{ date('Y') }} Gawean</span></span>
        <span>Harga dalam Rupiah (IDR)</span>
    </div>
</footer>

<script>
    // Header: transparan di atas hero lalu solid saat scroll; panel kategori muncul saat kursor di atas menu
    (function () {
        var h = document.getElementById('fvHeader');
        if (!h) return;
        if (h.classList.contains('is-over')) {
            var f = function () { h.classList.toggle('is-solid', window.scrollY > 24); };
            f(); window.addEventListener('scroll', f, { passive: true });
        }
        var bar = h.querySelector('.fv-catbar');
        if (!bar) return;
        var links = [].slice.call(bar.querySelectorAll('.fv-cat'));
        var panels = [].slice.call(bar.querySelectorAll('.fv-mega'));
        function show(id) {
            panels.forEach(function (p) { p.hidden = p.getAttribute('data-m') !== id; });
            links.forEach(function (l) { l.classList.toggle('is-on', !!id && l.getAttribute('data-m') === id); });
        }
        links.forEach(function (l) {
            var id = l.getAttribute('data-m');
            l.addEventListener('mouseenter', function () { show(id); });
            l.addEventListener('focus', function () { show(id); });
        });
        bar.addEventListener('mouseleave', function () { show(null); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') show(null); });
    })();
</script>

<script src="{{ asset('js/gawean.js') }}?v={{ @filemtime(public_path('js/gawean.js')) }}"></script>

@auth
<script>
    // Perbarui angka badge chat & notifikasi di navbar tiap 20 detik (polling JSON)
    (function () {
        var url = @json(route('badges'));
        function setBadge(name, n) {
            document.querySelectorAll('[data-badge="' + name + '"]').forEach(function (el) {
                el.textContent = n > 99 ? '99+' : String(n);
                el.hidden = n < 1;
            });
        }
        window.gaweanSetBadge = setBadge;
        function tick() {
            if (document.hidden) return;
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) { if (d) { setBadge('messages', d.messages); setBadge('notifications', d.notifications); } })
                .catch(function () {});
        }
        window.gaweanRefreshBadges = tick;
        setInterval(tick, 20000);
    })();
</script>
@php
    $firebaseConfig = [
        'apiKey' => config('services.firebase.api_key'),
        'authDomain' => config('services.firebase.auth_domain'),
        'projectId' => config('services.firebase.project_id'),
        'storageBucket' => config('services.firebase.storage_bucket'),
        'messagingSenderId' => config('services.firebase.messaging_sender_id'),
        'appId' => config('services.firebase.app_id'),
    ];
    $meId = auth()->id();
@endphp
@if($firebaseConfig['apiKey'] && $firebaseConfig['projectId'])
<script type="module">
    // Firebase Firestore sebagai pemicu realtime. Isi pesan TIDAK disimpan di sini, hanya id pesan terakhir.
    import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.0.2/firebase-app.js';
    import { getFirestore, doc, onSnapshot, setDoc, serverTimestamp } from 'https://www.gstatic.com/firebasejs/11.0.2/firebase-firestore.js';

    const app = initializeApp(@json($firebaseConfig));
    const db = getFirestore(app);
    window.gaweanFirebase = { db, doc, onSnapshot, setDoc, serverTimestamp };

    // Ada pesan baru untuk saya -> segarkan badge navbar saat itu juga
    onSnapshot(doc(db, 'userSignals', 'u_' + @json($meId)), function (snap) {
        if (snap.exists() && window.gaweanRefreshBadges) window.gaweanRefreshBadges();
    }, function (err) {
        console.warn('Firebase realtime tidak aktif, badge memakai polling:', err.code);
    });
</script>
@endif
@endauth
@stack('scripts')
</body>
</html>
