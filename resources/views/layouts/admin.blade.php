<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · Admin BinusRack</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.auth-meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100" x-data="{ sidebar: false }">
    @php
        $nav = [
            ['admin.dashboard', 'admin.dashboard', 'chart', 'Dashboard', null],
            ['admin.orders.index', 'admin.orders.*', 'archive-box', 'Pesanan', $adminBadges['orders']],
            ['admin.products.index', 'admin.products.*', 'cube', 'Produk', null],
            ['admin.customers.index', 'admin.customers.*', 'users', 'Pelanggan', null],
            ['admin.messages.index', 'admin.messages.*', 'inbox', 'Pesan Masuk', $adminBadges['messages']],
        ];
    @endphp

    {{-- Sidebar --}}
    <div x-cloak x-show="sidebar" x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-40 bg-ink-950/60 lg:hidden"></div>
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-ink-950 text-slate-300 transition-transform lg:translate-x-0">
        <div class="bg-blueprint pointer-events-none absolute inset-0 opacity-50"></div>
        <div class="relative flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <img src="{{ asset('images/logo-dark.png') }}" alt="BinusRack" class="h-7 w-auto">
            <span class="rounded-md bg-accent-400 px-1.5 py-0.5 font-mono text-[10px] font-bold text-ink-950">ADMIN</span>
        </div>
        <nav class="relative flex-1 space-y-1 p-3 text-sm">
            <p class="px-3 pt-3 pb-2 font-mono text-[10px] tracking-widest text-slate-500 uppercase">Menu</p>
            @foreach ($nav as [$route, $pattern, $icon, $label, $badge])
                <a href="{{ route($route) }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition',
                    'bg-white/10 text-white' => request()->routeIs($pattern),
                    'hover:bg-white/5 hover:text-white' => ! request()->routeIs($pattern),
                ])>
                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                    @if ($badge)<span class="ml-auto rounded-full bg-accent-400 px-2 py-0.5 font-mono text-[10px] font-bold text-ink-950">{{ $badge }}</span>@endif
                </a>
            @endforeach
            <p class="px-3 pt-6 pb-2 font-mono text-[10px] tracking-widest text-slate-500 uppercase">Lainnya</p>
            <a href="{{ route('admin.products.create') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium hover:bg-white/5 hover:text-white"><x-icon name="squares-plus" class="size-5" /> Tambah Produk</a>
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium hover:bg-white/5 hover:text-white"><x-icon name="globe" class="size-5" /> Lihat Toko <x-icon name="arrow-up-right" class="ml-auto size-4" /></a>
        </nav>
        <div class="relative border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-full bg-primary-600 text-xs font-bold text-white">{{ auth()->user()->initials }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg p-2 hover:bg-white/10 hover:text-white" aria-label="Keluar" title="Keluar"><x-icon name="logout" class="size-5" /></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-8">
            <button type="button" @click="sidebar = true" class="-ml-1 rounded-lg p-2 hover:bg-slate-100 lg:hidden" aria-label="Buka menu"><x-icon name="menu" class="size-6" /></button>
            <div class="min-w-0">
                <h1 class="truncate text-lg font-bold text-ink-900">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="ml-auto flex items-center gap-2">@yield('actions')</div>
        </header>
        <main class="p-4 sm:p-8">
            @yield('content')
        </main>
    </div>

    @include('partials.toasts')
</body>
</html>
