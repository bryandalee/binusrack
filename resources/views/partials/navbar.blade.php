@php
    $categories = \App\Models\Product::CATEGORIES;
    $navLinks = [
        ['label' => 'Beranda', 'route' => 'home', 'active' => request()->routeIs('home')],
        ['label' => 'Semua Produk', 'route' => 'products.index', 'active' => request()->routeIs('products.*') && ! request('category')],
        ['label' => 'Simulasi 3D', 'route' => 'simulator', 'active' => request()->routeIs('simulator'), 'badge' => 'Baru'],
        ['label' => 'Lacak Pesanan', 'route' => 'tracking', 'active' => request()->routeIs('tracking')],
        ['label' => 'Tentang Kami', 'route' => 'about', 'active' => request()->routeIs('about')],
        ['label' => 'Kontak', 'route' => 'contact', 'active' => request()->routeIs('contact')],
    ];
@endphp

<header x-data="{ mobileOpen: false, catOpen: false }" @keydown.escape.window="mobileOpen = false; catOpen = false" class="sticky top-0 z-40">
    {{-- Topbar --}}
    <div class="hidden bg-ink-950 text-[13px] text-slate-300 md:block">
        <div class="container-page flex h-9 items-center justify-between">
            <div class="flex items-center gap-6">
                <span class="flex items-center gap-2"><x-icon name="truck" class="size-4 text-accent-400" /> Gratis ongkir & instalasi Jabodetabek</span>
                <span class="hidden items-center gap-2 lg:flex"><x-icon name="shield-check" class="size-4 text-accent-400" /> Garansi resmi hingga 5 tahun</span>
            </div>
            <div class="flex items-center gap-5">
                <a href="{{ route('tracking') }}" class="hover:text-white">Lacak Pesanan</a>
                <a href="tel:{{ preg_replace('/\D/', '', config('binusrack.company.phone')) }}" class="flex items-center gap-1.5 hover:text-white"><x-icon name="phone" class="size-3.5" /> {{ config('binusrack.company.phone') }}</a>
            </div>
        </div>
    </div>

    {{-- Bar utama --}}
    <div class="border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
        <div class="container-page flex h-16 items-center gap-4 lg:h-[72px] lg:gap-8">
            <button type="button" @click="mobileOpen = true" class="-ml-2 rounded-lg p-2 text-ink-900 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                <x-icon name="menu" class="size-6" />
            </button>

            <a href="{{ route('home') }}" class="shrink-0" aria-label="BinusRack: Beranda">
                <img src="{{ asset('images/logo.png') }}" alt="BinusRack Network Cabinet Solutions" class="h-9 w-auto lg:h-11" width="200" height="70">
            </a>

            <form action="{{ route('products.index') }}" method="GET" role="search" class="hidden flex-1 md:block">
                <label for="nav-search" class="sr-only">Cari produk</label>
                <div class="group relative max-w-xl">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400 group-focus-within:text-primary-600" />
                    <input id="nav-search" type="search" name="search" value="{{ request()->routeIs('products.index') ? request('search') : '' }}"
                        placeholder="Cari rack 42U, wallmount, smart PDU…"
                        class="h-11 w-full rounded-full border-0 bg-slate-100 pr-24 pl-12 text-sm text-ink-900 ring-1 ring-transparent transition outline-none placeholder:text-slate-500 focus:bg-white focus:ring-2 focus:ring-primary-500">
                    <button type="submit" class="absolute top-1.5 right-1.5 h-8 rounded-full bg-ink-900 px-4 text-xs font-semibold text-white transition hover:bg-primary-700">Cari</button>
                </div>
            </form>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <a href="{{ route('cart.index') }}" data-cart-icon class="relative rounded-full p-2.5 text-ink-900 transition hover:bg-slate-100" aria-label="Keranjang">
                    <x-icon name="cart" class="size-6" />
                    <span data-cart-badge @class(['absolute top-0.5 right-0.5 h-5 min-w-5 place-items-center rounded-full bg-accent-500 px-1 font-mono text-[11px] font-bold text-ink-950 ring-2 ring-white', 'grid' => $cartCount > 0, 'hidden' => $cartCount === 0])>{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                </a>

                @auth
                    <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex items-center gap-2 rounded-full p-1 pr-2 transition hover:bg-slate-100">
                            <span class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-xs font-bold text-white">{{ auth()->user()->initials }}</span>
                            <span class="hidden max-w-28 truncate text-sm font-semibold text-ink-900 xl:block">{{ auth()->user()->name }}</span>
                            <x-icon name="chevron-down" class="hidden size-4 text-slate-500 sm:block" />
                        </button>
                        <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 mt-2 w-64 overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-slate-200">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                            </div>
                            <nav class="p-1.5 text-sm">
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 font-semibold text-primary-700 hover:bg-primary-50"><x-icon name="chart" class="size-[18px]" /> Panel Admin</a>
                                @endif
                                <a href="{{ route('orders.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-slate-50"><x-icon name="archive-box" class="size-[18px] text-slate-500" /> Pesanan Saya</a>
                                <a href="{{ route('cart.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-slate-50"><x-icon name="cart" class="size-[18px] text-slate-500" /> Keranjang</a>
                                <a href="{{ route('account') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-slate-50"><x-icon name="user-circle" class="size-[18px] text-slate-500" /> Akun Saya</a>
                                <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-slate-100 pt-1">
                                    @csrf
                                    <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="size-[18px]" /> Keluar</button>
                                </form>
                            </nav>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-sm hidden sm:inline-flex">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-dark btn-sm hidden sm:inline-flex">Daftar</a>
                    <a href="{{ route('login') }}" class="rounded-full p-2.5 text-ink-900 hover:bg-slate-100 sm:hidden" aria-label="Masuk"><x-icon name="user" class="size-6" /></a>
                @endauth
            </div>
        </div>

        {{-- Pencarian mobile --}}
        <form action="{{ route('products.index') }}" method="GET" role="search" class="container-page pb-3 md:hidden">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" aria-label="Cari produk" placeholder="Cari produk…" value="{{ request()->routeIs('products.index') ? request('search') : '' }}"
                    class="h-10 w-full rounded-full border-0 bg-slate-100 pr-4 pl-11 text-sm outline-none focus:bg-white focus:ring-2 focus:ring-primary-500">
            </div>
        </form>

        {{-- Navigasi desktop --}}
        <nav class="hidden border-t border-slate-100 lg:block" aria-label="Navigasi utama">
            <div class="container-page flex h-12 items-center gap-1 text-sm">
                <div class="relative" @mouseenter="catOpen = true" @mouseleave="catOpen = false">
                    <button type="button" @click="catOpen = !catOpen" :aria-expanded="catOpen" class="mr-3 flex h-9 items-center gap-2 rounded-lg bg-primary-600 px-3.5 font-semibold text-white transition hover:bg-primary-700">
                        <x-icon name="grid" class="size-[18px]" /> Kategori <x-icon name="chevron-down" class="size-4 transition" ::class="catOpen && 'rotate-180'" />
                    </button>
                    <div x-cloak x-show="catOpen" x-transition.opacity class="absolute top-full left-0 z-50 pt-2">
                        <div class="grid w-[640px] grid-cols-2 gap-1 rounded-2xl bg-white p-2 shadow-lift ring-1 ring-slate-200">
                            @foreach ($categories as $slug => $label)
                                <a href="{{ route('products.index', ['category' => $slug]) }}" class="group flex items-center gap-3 rounded-xl p-2.5 transition hover:bg-slate-50">
                                    <img src="{{ asset(\App\Models\Product::CATEGORY_DETAILS[$slug]['image']) }}" alt="" class="size-14 rounded-lg object-cover ring-1 ring-slate-200" loading="lazy">
                                    <span>
                                        <span class="block font-semibold text-ink-900 group-hover:text-primary-700">{{ $label }}</span>
                                        <span class="line-clamp-2 text-xs text-slate-500">{{ \App\Models\Product::CATEGORY_DETAILS[$slug]['tagline'] }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                @foreach ($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class([
                        'relative rounded-lg px-3 py-2 font-medium whitespace-nowrap transition',
                        'text-primary-700 after:absolute after:inset-x-3 after:-bottom-[7px] after:h-0.5 after:rounded-full after:bg-accent-500' => $link['active'],
                        'text-slate-600 hover:bg-slate-50 hover:text-ink-900' => ! $link['active'],
                    ])>{{ $link['label'] }}@isset($link['badge'])<span class="ml-1.5 rounded-full bg-accent-400 px-1.5 py-0.5 align-middle font-mono text-[9px] font-bold text-ink-950 uppercase">{{ $link['badge'] }}</span>@endisset</a>
                @endforeach

                <div class="ml-auto hidden items-center gap-2 text-xs whitespace-nowrap text-slate-500 xl:flex">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span></span>
                    CS online · {{ config('binusrack.company.hours') }}
                </div>
            </div>
        </nav>
    </div>

    {{-- Drawer menu mobile --}}
    <div x-cloak x-show="mobileOpen" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false" class="absolute inset-0 bg-ink-950/60 backdrop-blur-sm"></div>
        <div x-show="mobileOpen" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="-translate-x-full"
            class="absolute inset-y-0 left-0 flex w-[85%] max-w-sm flex-col overflow-y-auto bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 p-4">
                <img src="{{ asset('images/logo.png') }}" alt="BinusRack" class="h-9 w-auto">
                <button type="button" @click="mobileOpen = false" class="rounded-lg p-2 hover:bg-slate-100" aria-label="Tutup menu"><x-icon name="x" class="size-6" /></button>
            </div>
            <nav class="flex-1 p-4 text-[15px]">
                @foreach ($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class(['flex items-center justify-between rounded-xl px-3 py-3 font-semibold', 'bg-primary-50 text-primary-700' => $link['active'], 'text-ink-900 hover:bg-slate-50' => ! $link['active']])>
                        <span>{{ $link['label'] }}@isset($link['badge'])<span class="ml-2 rounded-full bg-accent-400 px-1.5 py-0.5 font-mono text-[10px] font-bold text-ink-950 uppercase">{{ $link['badge'] }}</span>@endisset</span> <x-icon name="chevron-right" class="size-4 text-slate-400" />
                    </a>
                @endforeach
                <p class="eyebrow mt-6 mb-2 px-3">Kategori</p>
                @foreach ($categories as $slug => $label)
                    <a href="{{ route('products.index', ['category' => $slug]) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-slate-700 hover:bg-slate-50">
                        <img src="{{ asset(\App\Models\Product::CATEGORY_DETAILS[$slug]['image']) }}" alt="" class="size-9 rounded-lg object-cover" loading="lazy"> {{ $label }}
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-slate-100 p-4">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary mb-2 w-full">Panel Admin</a>
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('orders.index') }}" class="btn btn-outline">Pesanan</a>
                        <a href="{{ route('account') }}" class="btn btn-outline">Akun</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" class="btn btn-outline">Masuk</a>
                        <a href="{{ route('register') }}" class="btn btn-dark">Daftar</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</header>
