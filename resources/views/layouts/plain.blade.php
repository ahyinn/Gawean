<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Gawean')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/gawean.css') }}?v={{ @filemtime(public_path('css/gawean.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="min-h-screen bg-mist/40">
{{-- Layout fokus: hanya logo dan tombol keluar, tanpa navigasi lain (login, daftar, onboarding, wizard) --}}
<header class="border-b border-line bg-white">
    <div class="wrap flex h-16 items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-head text-xl font-extrabold tracking-tight text-g800">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-g700 text-white"><i class="bi bi-mortarboard-fill text-lg"></i></span> Gawean
        </a>
        @hasSection('exit')
            @yield('exit')
        @endif
    </div>
</header>
<main>@yield('content')</main>
<script src="{{ asset('js/gawean.js') }}?v={{ @filemtime(public_path('js/gawean.js')) }}"></script>
@stack('scripts')
</body>
</html>
