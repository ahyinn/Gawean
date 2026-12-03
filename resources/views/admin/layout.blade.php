<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') - Gawean</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/gawean.css') }}?v={{ @filemtime(public_path('css/gawean.css')) }}" rel="stylesheet">
</head>
<body class="bg-mist/40">
@php
    $pendingPayments = \App\Models\Order::where('payment_status', 'menunggu_verifikasi')->count();
    $pendingPayouts = \App\Models\Order::whereIn('payment_status', ['siap_dicairkan', 'menunggu_refund'])->count();
    $items = [
        ['admin.dashboard', 'admin.dashboard', 'bi-speedometer2', 'Dashboard', 0],
        ['admin.payments', 'admin.payments', 'bi-shield-check', 'Verifikasi pembayaran', $pendingPayments],
        ['admin.payouts', 'admin.payouts*', 'bi-cash-coin', 'Pencairan & refund', $pendingPayouts],
        ['admin.orders', 'admin.orders', 'bi-bag-check', 'Semua pesanan', 0],
        ['admin.users', 'admin.users', 'bi-people', 'Pengguna', 0],
        ['admin.services', 'admin.services', 'bi-briefcase', 'Jasa', 0],
        ['admin.categories.index', 'admin.categories.*', 'bi-grid-3x3-gap', 'Kategori', 0],
    ];
@endphp
<div class="lg:flex">
    <aside class="bg-ink text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-5 py-5 font-head text-lg font-extrabold">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-g700"><i class="bi bi-shield-lock-fill"></i></span> Admin Gawean
        </a>
        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col lg:overflow-visible" aria-label="Menu admin">
            @foreach($items as [$route, $match, $icon, $label, $badge])
                <a href="{{ route($route) }}" class="flex shrink-0 items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs($match) ? 'bg-g700 text-white' : 'text-g200 hover:bg-white/10' }}">
                    <i class="bi {{ $icon }} w-5 text-lg"></i> {{ $label }}
                    @if($badge > 0)<span class="ml-auto grid h-5 min-w-5 place-items-center rounded-full bg-bad px-1.5 text-xs font-bold text-white">{{ $badge }}</span>@endif
                </a>
            @endforeach
        </nav>
        <div class="hidden border-t border-white/10 p-3 lg:block">
            <a href="{{ route('home') }}" target="_blank" class="mb-1 flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-g200 hover:bg-white/10"><i class="bi bi-box-arrow-up-right w-5"></i> Buka situs</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-g200 hover:bg-white/10"><i class="bi bi-box-arrow-right w-5"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <main class="min-w-0 flex-1 px-4 py-6 sm:px-8 sm:py-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="!text-2xl sm:!text-3xl">@yield('title')</h1>
            <form method="POST" action="{{ route('admin.logout') }}" class="lg:hidden">
                @csrf
                <button class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Keluar</button>
            </form>
        </div>

        @if(session('success'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-g300 bg-g100 px-4 py-3 text-g800"><i class="bi bi-check-circle-fill mt-0.5"></i><span>{{ session('success') }}</span></div>
        @endif
        @if(session('error'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-bad/30 bg-bad-soft px-4 py-3 text-bad"><i class="bi bi-exclamation-triangle-fill mt-0.5"></i><span>{{ session('error') }}</span></div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
