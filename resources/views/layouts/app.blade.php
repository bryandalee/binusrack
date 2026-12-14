<!DOCTYPE html>
<html lang="id" class="scroll-pt-32">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($pageTitle = trim($__env->yieldContent('title')))
    <title>{{ $pageTitle ? $pageTitle.' · BinusRack' : 'BinusRack: Rack Server & Network Cabinet Solutions' }}</title>
    <meta name="description" content="@yield('meta_description', 'BinusRack: wallmount rack, close rack, open rack, smart PDU, dan aisle containment untuk ruang server & data center. Gratis ongkir dan instalasi Jabodetabek.')">
    <meta name="theme-color" content="#0a1622">
    <meta property="og:title" content="@yield('title', 'BinusRack: Network Cabinet Solutions')">
    <meta property="og:description" content="@yield('meta_description', 'Rack server & solusi data center dengan gratis instalasi Jabodetabek.')">
    <meta property="og:image" content="@yield('og_image', asset('images/site/hero-datacenter.jpg'))">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.auth-meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lg">Lewati ke konten</a>

    @include('partials.navbar')

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.chat-widget')
    @include('partials.toasts')
</body>
</html>
