@extends('layouts.app')

@section('title', $activeCategory ? $categories[$activeCategory] : 'Katalog Produk')

@section('content')
    @php
        $heading = $activeCategory ? $categories[$activeCategory] : ($search ? 'Hasil pencarian' : 'Semua Produk');
        $details = \App\Models\Product::CATEGORY_DETAILS;
        $filterCount = collect([request('in_stock'), request('min_price'), request('max_price')])->filter()->count();
    @endphp

    {{-- Header katalog --}}
    <section class="relative overflow-hidden bg-ink-950 text-white">
        @if ($activeCategory)
            <img src="{{ asset($details[$activeCategory]['image']) }}" alt="" class="absolute inset-0 size-full object-cover opacity-25">
        @endif
        <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/90 to-ink-950/50"></div>
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="container-page relative py-12 lg:py-16">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-white">Beranda</a>
                <x-icon name="chevron-right" class="size-3.5" />
                <a href="{{ route('products.index') }}" class="hover:text-white">Produk</a>
                @if ($activeCategory)
                    <x-icon name="chevron-right" class="size-3.5" /> <span class="text-white">{{ $categories[$activeCategory] }}</span>
                @endif
            </nav>
            <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-4xl">{{ $heading }}</h1>
            <p class="mt-2 max-w-2xl text-slate-300">
                @if ($search)
                    Menampilkan produk untuk kata kunci <span class="font-semibold text-white">“{{ $search }}”</span>.
                @elseif ($activeCategory)
                    {{ $details[$activeCategory]['tagline'] }}.
                @else
                    Rack server, open rack, smart PDU, aisle containment, dan aksesoris, semua siap kirim dari gudang Jakarta.
                @endif
            </p>
        </div>
    </section>

    {{-- Chip kategori --}}
    <div class="sticky top-[116px] z-30 border-b border-slate-200 bg-white/95 backdrop-blur md:top-[100px] lg:top-[156px]">
        <div class="container-page scrollbar-none flex gap-2 overflow-x-auto py-3">
            <a href="{{ route('products.index', request()->except('category', 'page')) }}" @class(['chip shrink-0 px-4 py-2 text-sm ring-1 transition', 'bg-ink-900 text-white ring-ink-900' => ! $activeCategory, 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-400' => $activeCategory])>
                Semua <span class="font-mono text-[11px] opacity-60">{{ $categoryCounts->sum() }}</span>
            </a>
            @foreach ($categories as $slug => $label)
                <a href="{{ route('products.index', array_merge(request()->except('page'), ['category' => $slug])) }}" @class(['chip shrink-0 px-4 py-2 text-sm ring-1 transition', 'bg-ink-900 text-white ring-ink-900' => $activeCategory === $slug, 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-400' => $activeCategory !== $slug])>
                    {{ $label }} <span class="font-mono text-[11px] opacity-60">{{ $categoryCounts[$slug] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <section class="container-page py-10" x-data="{ filters: false }">
        <div class="grid gap-8 lg:grid-cols-[260px_1fr]">
            {{-- Filter --}}
            <aside :class="filters ? 'fixed inset-0 z-50 bg-ink-950/60 p-4 backdrop-blur-sm' : 'hidden lg:block'" @click.self="filters = false">
                <form method="GET" action="{{ route('products.index') }}" class="card space-y-6 p-5 max-lg:ml-auto max-lg:h-full max-lg:max-w-sm max-lg:overflow-y-auto lg:sticky lg:top-[228px]">
                    @if ($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory }}">@endif
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-2 font-semibold text-ink-900"><x-icon name="adjustments" class="size-5" /> Filter</h2>
                        <button type="button" @click="filters = false" class="rounded-lg p-1 lg:hidden" aria-label="Tutup filter"><x-icon name="x" class="size-5" /></button>
                    </div>

                    <div>
                        <label for="f-search" class="form-label">Kata kunci</label>
                        <input id="f-search" type="search" name="search" value="{{ $search }}" placeholder="mis. 42U, PDU, BR-CR" class="form-input">
                    </div>

                    <div>
                        <p class="form-label">Rentang harga</p>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" min="0" step="50000" value="{{ request('min_price') }}" placeholder="Min" aria-label="Harga minimum" class="form-input">
                            <input type="number" name="max_price" min="0" step="50000" value="{{ request('max_price') }}" placeholder="Maks" aria-label="Harga maksimum" class="form-input">
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ([[0, 1000000, '< 1 jt'], [1000000, 5000000, '1–5 jt'], [5000000, 15000000, '5–15 jt'], [15000000, null, '> 15 jt']] as [$min, $max, $label])
                                <a href="{{ route('products.index', array_merge(request()->except('page', 'min_price', 'max_price'), array_filter(['min_price' => $min ?: null, 'max_price' => $max]))) }}" class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200">{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                        <span class="text-sm font-medium text-ink-800">Hanya ready stock</span>
                        <input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock')) class="form-check size-5">
                    </label>

                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary flex-1">Terapkan</button>
                        <a href="{{ route('products.index', array_filter(['category' => $activeCategory])) }}" class="btn btn-outline">Reset</a>
                    </div>
                </form>
            </aside>

            {{-- Hasil --}}
            <div>
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-slate-500"><span class="font-semibold text-ink-900">{{ $products->total() }}</span> produk ditemukan</p>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="filters = true" class="btn btn-outline btn-sm lg:hidden">
                            <x-icon name="adjustments" class="size-4" /> Filter @if ($filterCount) <span class="rounded-full bg-primary-600 px-1.5 text-[10px] text-white">{{ $filterCount }}</span> @endif
                        </button>
                        <form method="GET" action="{{ route('products.index') }}" class="flex items-center gap-2">
                            @foreach (request()->except('sort', 'page') as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <label for="sort" class="hidden text-sm text-slate-500 sm:block">Urutkan</label>
                            <select id="sort" name="sort" onchange="this.form.submit()" class="form-input w-auto py-2 text-sm">
                                @foreach ($sorts as $value => $label)
                                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>

                @if ($products->isEmpty())
                    <div class="card flex flex-col items-center px-6 py-16 text-center">
                        <span class="grid size-16 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="search" class="size-8" /></span>
                        <h2 class="mt-5 text-lg font-semibold">Produk tidak ditemukan</h2>
                        <p class="mt-1 max-w-sm text-sm text-slate-500">Coba kata kunci lain, hapus filter, atau tanyakan langsung ke tim kami, banyak ukuran custom yang bisa kami buatkan.</p>
                        <div class="mt-6 flex gap-2">
                            <a href="{{ route('products.index') }}" class="btn btn-outline">Lihat semua produk</a>
                            <a href="{{ route('contact') }}" class="btn btn-primary">Tanya tim kami</a>
                        </div>
                    </div>
                @else
                    <div data-reveal-group class="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
                        @foreach ($products as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    <div class="mt-10">{{ $products->links('partials.pagination') }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
