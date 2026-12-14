{{-- Halaman error mandiri (tanpa navbar/session), dipakai saat error terjadi sebelum aplikasi siap. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} · BinusRack</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="bg-grid-light min-h-screen font-sans text-ink-900 antialiased">
    <main class="container-page flex min-h-screen flex-col items-center justify-center py-16 text-center">
        <a href="{{ url('/') }}"><img src="{{ asset('images/logo.png') }}" alt="BinusRack" class="h-10 w-auto"></a>
        <p class="mt-10 font-mono text-7xl font-bold tracking-tighter">{{ substr($code, 0, 1) }}<span class="text-accent-500">{{ substr($code, 1, 1) }}</span>{{ substr($code, 2) }}</p>
        <h1 class="mt-6 text-2xl font-bold">{{ $title }}</h1>
        <p class="mt-2 max-w-md text-slate-500">{{ $message }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <button type="button" onclick="history.back()" class="btn btn-outline">Kembali</button>
            <a href="{{ url('/') }}" class="btn btn-primary">Ke beranda</a>
        </div>
    </main>
</body>
</html>
