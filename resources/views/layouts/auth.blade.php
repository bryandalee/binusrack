<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · BinusRack</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.auth-meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel brand --}}
        <aside class="relative hidden overflow-hidden bg-ink-950 text-white lg:flex lg:flex-col">
            <img src="{{ asset('images/site/project-4.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-30">
            <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/70 to-ink-950/30"></div>
            <div class="bg-blueprint absolute inset-0"></div>
            <div class="relative flex flex-1 flex-col p-12">
                <a href="{{ route('home') }}" class="inline-flex w-fit"><img src="{{ asset('images/logo-dark.png') }}" alt="BinusRack" class="h-9 w-auto"></a>
                <div class="mt-auto max-w-md">
                    <p class="eyebrow text-accent-400">Network Cabinet Solutions</p>
                    <h2 class="mt-4 text-4xl leading-tight font-bold text-white">Belanja rack server lebih mudah, cepat, dan terlacak.</h2>
                    <ul class="mt-8 space-y-4 text-slate-200">
                        @foreach (['Simpan keranjang & alamat untuk pesanan berikutnya', 'Pantau status pembayaran dan pengiriman real-time', 'Riwayat pesanan & bukti pembayaran tersimpan rapi'] as $point)
                            <li class="flex items-start gap-3"><span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-accent-400 text-ink-950"><x-icon name="check" class="size-3.5" stroke="3" /></span> {{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </aside>

        {{-- Form --}}
        <main class="flex flex-col px-6 py-8 sm:px-12">
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="lg:hidden"><img src="{{ asset('images/logo.png') }}" alt="BinusRack" class="h-9 w-auto"></a>
                <a href="{{ route('home') }}" class="ml-auto inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-ink-900"><x-icon name="arrow-left" class="size-4" /> Kembali ke toko</a>
            </div>
            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
                @yield('content')
            </div>
        </main>
    </div>
    @include('partials.toasts')
</body>
</html>
