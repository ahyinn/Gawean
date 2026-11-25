<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - Gawean</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/gawean.css') }}?v={{ @filemtime(public_path('css/gawean.css')) }}" rel="stylesheet">
</head>
<body class="grid min-h-screen place-items-center bg-g900 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-pop">
        <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-g700 text-2xl text-white"><i class="bi bi-shield-lock-fill"></i></div>
        <h1 class="text-center !text-2xl">Admin Gawean</h1>
        <p class="mb-6 mt-1 text-center text-sm text-mute">Masuk untuk mengelola platform</p>

        @error('email')<div class="mb-4 rounded-lg border border-bad/30 bg-bad-soft p-3 text-sm text-bad">{{ $message }}</div>@enderror

        <form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autofocus required class="field">
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" type="password" name="password" required class="field">
            </div>
            <button class="btn btn-primary btn-block">Masuk sebagai admin</button>
        </form>

        <p class="mt-6 text-center text-sm"><a href="{{ route('home') }}" class="text-mute hover:text-g700 hover:underline">&larr; Kembali ke Gawean</a></p>
    </div>
</body>
</html>
