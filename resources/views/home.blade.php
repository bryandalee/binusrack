@extends('layouts.app')

@section('content')
    @php
        $categoryDetails = \App\Models\Product::CATEGORY_DETAILS;
        $spotlight = $featured->firstWhere('sku', 'BR-CR42610') ?? $featured->first();
    @endphp

    {{-- ============================================================ HERO --}}
    <section class="relative isolate overflow-hidden bg-ink-950 text-white">
        <img data-hero-bg src="{{ asset('images/site/hero-datacenter.jpg') }}" alt="" class="absolute inset-0 -z-20 size-full object-cover opacity-40" fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink-950 via-ink-950/90 to-ink-950/40"></div>
        <div class="bg-blueprint absolute inset-0 -z-10"></div>

        <div class="container-page grid items-center gap-12 py-16 lg:grid-cols-12 lg:py-24">
            <div class="lg:col-span-7">
                <a href="{{ route('simulator') }}" data-hero-fade class="inline-flex items-center gap-2 rounded-full bg-white/5 py-1 pr-3 pl-1 text-xs font-medium text-slate-200 ring-1 ring-white/15 transition hover:bg-white/10">
                    <span class="rounded-full bg-accent-400 px-2 py-0.5 font-bold text-ink-950">Baru</span>
                    Simulasi Rack 3D: cek server Anda muat atau tidak <x-icon name="arrow-right" class="size-3.5" />
                </a>
                <h1 data-hero-title class="mt-6 text-4xl leading-[1.08] font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl">
                    Rack server presisi untuk infrastruktur yang
                    <span class="relative whitespace-nowrap text-accent-400">tak boleh berhenti<svg viewBox="0 0 300 12" class="absolute -bottom-2 left-0 w-full" aria-hidden="true"><path data-hero-underline d="M2 9c60-6 120-7 296-3" stroke="currentColor" stroke-width="3" fill="none" stroke-linecap="round" /></svg></span>.
                </h1>
                <p data-hero-fade class="mt-7 max-w-xl text-lg leading-relaxed text-slate-300">
                    Wallmount, close rack, open rack, smart PDU, hingga aisle containment, dirancang dengan baja SPCC 2,0 mm, diuji beban hingga 1.500 kg, dan dipasang langsung oleh teknisi kami.
                </p>
                <div data-hero-fade class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}" class="btn btn-accent btn-lg">Belanja Sekarang <x-icon name="arrow-right" class="size-5" /></a>
                    <a href="{{ route('simulator') }}" class="btn btn-ghost-light btn-lg"><x-icon name="cube" class="size-5" /> Simulasi Rack 3D</a>
                </div>
                <dl data-hero-fade class="mt-12 grid max-w-lg grid-cols-3 divide-x divide-white/10 border-t border-white/10 pt-6">
                    <div class="pr-4">
                        <dt class="text-xs text-slate-400">Varian produk</dt>
                        <dd class="mt-1 font-mono text-xl font-semibold whitespace-nowrap text-white sm:text-2xl"><span data-count="{{ $categoryCounts->sum() }}">{{ $categoryCounts->sum() }}</span>+</dd>
                    </div>
                    <div class="px-4">
                        <dt class="text-xs text-slate-400">Beban statis</dt>
                        <dd class="mt-1 font-mono text-xl font-semibold whitespace-nowrap text-white sm:text-2xl"><span data-count="1500">1.500</span><span class="text-sm text-slate-400"> kg</span></dd>
                    </div>
                    <div class="pl-4">
                        <dt class="text-xs text-slate-400">Garansi</dt>
                        <dd class="mt-1 font-mono text-xl font-semibold whitespace-nowrap text-white sm:text-2xl"><span data-count="5">5</span><span class="text-sm text-slate-400"> thn</span></dd>
                    </div>
                </dl>
            </div>

            {{-- Rack "menyala": perangkat masuk, LED menyala, kipas berputar, udara panas mengepul --}}
            <div class="relative lg:col-span-5" data-rack-hero>
                <div class="[perspective:1200px] lg:-mr-10 xl:-mr-20">
                    <div data-rack-stage class="relative mx-auto w-full max-w-[560px] [transform-style:preserve-3d]">
                        @include('partials.hero-rack')
                        {{-- Kanvas lebih tinggi dari rack agar asap punya ruang naik & memudar --}}
                        <canvas data-rack-particles class="pointer-events-none absolute inset-x-0 -top-[35%] h-[135%] w-full" aria-hidden="true"></canvas>
                    </div>
                </div>

                @if ($spotlight)
                    <a href="{{ route('products.show', $spotlight) }}" data-rack-spotlight class="group relative mx-auto mt-2 flex w-full max-w-xs items-center gap-3 rounded-2xl bg-white/95 p-3 text-ink-900 shadow-2xl ring-1 ring-white/30 backdrop-blur transition hover:-translate-y-1 sm:absolute sm:bottom-2 sm:-left-4 sm:mt-0 sm:w-64 lg:-left-10">
                        <img src="{{ $spotlight->image_url }}" alt="" class="size-14 shrink-0 rounded-xl object-cover">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1.5 font-mono text-[10px] font-semibold text-emerald-700 uppercase"><span class="size-1.5 animate-blink rounded-full bg-emerald-500"></span> Best seller</span>
                            <span class="block truncate text-sm font-semibold">{{ $spotlight->name }}</span>
                            <span class="block text-sm font-bold">{{ $spotlight->formatted_price }}</span>
                        </span>
                        <x-icon name="arrow-up-right" class="size-5 shrink-0 text-slate-400 transition group-hover:text-primary-600" />
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ============================================================ TICKER --}}
    @php($ticker = ['EIA-310-D 19 inci', 'Baja SPCC 2,0 mm', 'Airflow pintu > 75%', 'Beban statis 1.500 kg', 'Powder coating RAL 9005', 'Smart PDU SNMP v3', 'Cold aisle containment', 'Gratis instalasi Jabodetabek', 'Garansi hingga 5 tahun'])
    <div class="relative overflow-hidden border-y border-white/10 bg-ink-900 py-3 text-slate-300">
        <div data-ticker class="flex w-max font-mono text-[11px] tracking-[0.18em] uppercase">
            @foreach ([1, 2] as $copy)
                <div class="flex shrink-0 items-center gap-10 pr-10" @if ($copy === 2) aria-hidden="true" @endif>
                    @foreach ($ticker as $item)
                        <span class="flex items-center gap-3 whitespace-nowrap"><span class="size-1.5 rounded-full {{ $loop->index % 3 === 1 ? 'bg-accent-400' : 'bg-emerald-400' }}"></span>{{ $item }}</span>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="pointer-events-none absolute inset-y-0 left-0 w-16 bg-gradient-to-r from-ink-900"></div>
        <div class="pointer-events-none absolute inset-y-0 right-0 w-16 bg-gradient-to-l from-ink-900"></div>
    </div>

    {{-- ============================================================ VALUE PROPS --}}
    <section class="border-b border-slate-200 bg-white">
        <div data-reveal-group class="container-page grid grid-cols-2 gap-px lg:grid-cols-4">
            @foreach ([
                ['truck', 'Gratis ongkir & instalasi', 'Area Jabodetabek oleh teknisi kami'],
                ['shield-check', 'Garansi hingga 5 tahun', 'Rangka & finishing powder coating'],
                ['lock', 'Pembayaran aman', 'Virtual Account, QRIS & transfer'],
                ['map-pin', 'Lacak real-time', 'Status pesanan dari gudang ke lokasi'],
            ] as [$icon, $title, $desc])
                <div class="flex items-center gap-4 py-6 sm:px-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon :name="$icon" class="size-6" /></span>
                    <div>
                        <p class="text-sm font-semibold text-ink-900">{{ $title }}</p>
                        <p class="text-xs text-slate-500">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============================================================ KATEGORI --}}
    <section class="container-page py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p data-scramble class="eyebrow">01. Kategori</p>
                <h2 data-reveal class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Temukan rack yang pas untuk ruangan Anda</h2>
            </div>
            <a href="{{ route('products.index') }}" class="link flex items-center gap-1">Semua produk <x-icon name="arrow-right" class="size-4" /></a>
        </div>

        <div class="mt-10 grid auto-rows-[220px] gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (\App\Models\Product::CATEGORIES as $slug => $label)
                <a data-wipe href="{{ route('products.index', ['category' => $slug]) }}" @class([
                    'group relative isolate flex flex-col justify-end overflow-hidden rounded-3xl p-6 text-white ring-1 ring-slate-200',
                    'sm:col-span-2 lg:row-span-2' => $loop->first,
                    'lg:col-span-2' => $loop->index >= 3,
                ])>
                    <img src="{{ asset($categoryDetails[$slug]['image']) }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover transition duration-700 group-hover:scale-105">
                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950/95 via-ink-950/40 to-ink-950/0"></div>
                    <span class="absolute top-5 right-5 rounded-full bg-white/15 px-2.5 py-1 font-mono text-[11px] font-semibold backdrop-blur">{{ $categoryCounts[$slug] ?? 0 }} produk</span>
                    <h3 @class(['font-bold text-white', 'text-3xl' => $loop->first, 'text-xl' => ! $loop->first])>{{ $label }}</h3>
                    <p class="mt-1 max-w-sm text-sm text-slate-200">{{ $categoryDetails[$slug]['tagline'] }}</p>
                    <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-accent-300 opacity-0 transition group-hover:opacity-100 max-lg:opacity-100">Lihat produk <x-icon name="arrow-right" class="size-4" /></span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============================================================ PROMO --}}
    <section class="bg-slate-50 py-20">
        <div class="container-page">
            <p data-scramble class="eyebrow">02. Promo & Solusi</p>
            <h2 data-reveal class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Penawaran bulan ini</h2>
            <div data-reveal-group class="mt-10 grid gap-5 lg:grid-cols-3">
                @foreach ($promos as $promo)
                    <a href="{{ $promo['url'] }}" @class([
                        'group relative flex min-h-80 flex-col overflow-hidden rounded-3xl p-7 transition hover:-translate-y-1 hover:shadow-lift',
                        'bg-ink-900 text-white' => $promo['style'] === 'dark',
                        'bg-primary-600 text-white' => $promo['style'] === 'blue',
                        'bg-white text-ink-900 ring-1 ring-slate-200' => $promo['style'] === 'light',
                    ])>
                        <span @class(['chip w-fit', 'bg-accent-400 text-ink-950' => $promo['style'] !== 'light', 'bg-primary-50 text-primary-700' => $promo['style'] === 'light'])>{{ $promo['tag'] }}</span>
                        <h3 @class(['mt-4 max-w-[16rem] text-2xl leading-tight font-bold', 'text-white' => $promo['style'] !== 'light'])>{{ $promo['title'] }}</h3>
                        <p @class(['mt-3 max-w-[15rem] text-sm', 'text-slate-300' => $promo['style'] === 'dark', 'text-primary-100' => $promo['style'] === 'blue', 'text-slate-500' => $promo['style'] === 'light'])>{{ $promo['desc'] }}</p>
                        <span class="mt-auto inline-flex items-center gap-2 pt-6 text-sm font-semibold">{{ $promo['cta'] }} <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                        <img src="{{ asset($promo['image']) }}" alt="" loading="lazy" class="absolute -right-10 -bottom-10 size-48 rotate-6 rounded-3xl object-cover opacity-90 shadow-2xl ring-4 ring-white/10 transition duration-500 group-hover:rotate-3">
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================ PRODUK UNGGULAN --}}
    <section class="container-page py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p data-scramble class="eyebrow">03. Terlaris</p>
                <h2 data-reveal class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Produk paling banyak dipesan</h2>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-outline">Lihat katalog lengkap <x-icon name="arrow-right" class="size-4" /></a>
        </div>
        <div data-reveal-group class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            @foreach ($featured->take(8) as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>

    {{-- ============================================================ PERBANDINGAN --}}
    <section class="relative overflow-hidden bg-ink-950 py-20 text-white" x-data="{ tab: 'wallmount-rack' }">
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="container-page relative">
            <p data-scramble class="eyebrow text-accent-400">04. Panduan</p>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                <h2 data-reveal class="max-w-xl text-3xl font-bold tracking-tight text-white sm:text-4xl">Perbedaan & fungsi tiap jenis rak server</h2>
                <p class="max-w-md text-sm text-slate-400">Bingung memilih? Bandingkan ukuran, kedalaman, dan kekuatan beban tiap kategori di bawah ini.</p>
            </div>

            <div data-reveal class="mt-10 grid gap-8 lg:grid-cols-12">
                <div class="scrollbar-none -mx-4 flex gap-2 overflow-x-auto px-4 lg:col-span-4 lg:mx-0 lg:flex-col lg:px-0" role="tablist">
                    @foreach ($comparison as $slug => $row)
                        <button type="button" role="tab" @click="tab = '{{ $slug }}'" :aria-selected="tab === '{{ $slug }}'"
                            :class="tab === '{{ $slug }}' ? 'bg-white text-ink-900' : 'text-slate-300 hover:bg-white/5'"
                            class="flex shrink-0 items-center justify-between gap-4 rounded-2xl px-5 py-4 text-left transition">
                            <span>
                                <span class="block font-mono text-[11px] opacity-60">0{{ $loop->iteration }}</span>
                                <span class="block font-semibold">{{ \App\Models\Product::CATEGORIES[$slug] }}</span>
                            </span>
                            <x-icon name="arrow-right" class="hidden size-5 lg:block" />
                        </button>
                    @endforeach
                </div>

                <div class="lg:col-span-8">
                    @foreach ($comparison as $slug => $row)
                        <div x-show="tab === '{{ $slug }}'" x-transition.opacity.duration.300ms @if (! $loop->first) x-cloak @endif
                            class="grid overflow-hidden rounded-3xl bg-white/[0.04] ring-1 ring-white/10 md:grid-cols-2">
                            <img src="{{ asset($categoryDetails[$slug]['image']) }}" alt="{{ \App\Models\Product::CATEGORIES[$slug] }}" loading="lazy" class="h-64 w-full object-cover md:h-full">
                            <div class="flex flex-col p-7">
                                <h3 class="text-2xl font-bold text-white">{{ \App\Models\Product::CATEGORIES[$slug] }}</h3>
                                <p class="mt-2 text-sm text-slate-300">Ideal untuk: {{ $row['best_for'] }}</p>
                                <dl class="mt-6 grid grid-cols-2 gap-3">
                                    @foreach (['size' => 'Ukuran', 'depth' => 'Kedalaman', 'load' => 'Kapasitas'] as $key => $label)
                                        <div class="rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
                                            <dt class="font-mono text-[10px] tracking-wider text-slate-400 uppercase">{{ $label }}</dt>
                                            <dd class="mt-1 text-sm font-semibold text-white">{{ $row[$key] }}</dd>
                                        </div>
                                    @endforeach
                                    <div class="rounded-xl bg-accent-400/10 p-3 ring-1 ring-accent-400/30">
                                        <dt class="font-mono text-[10px] tracking-wider text-accent-300 uppercase">Keunggulan</dt>
                                        <dd class="mt-1 text-sm font-semibold text-white">{{ $row['key'] }}</dd>
                                    </div>
                                </dl>
                                <a href="{{ route('products.index', ['category' => $slug]) }}" class="btn btn-accent mt-auto self-start">Lihat {{ \App\Models\Product::CATEGORIES[$slug] }} <x-icon name="arrow-right" class="size-4" /></a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================ KALKULATOR --}}
    <section id="kalkulator" class="bg-grid-light py-20" x-data="rackCalculator">
        <div class="container-page">
            <div class="max-w-2xl">
                <p data-scramble class="eyebrow">05. Kalkulator</p>
                <h2 data-reveal class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Berapa U rack yang Anda butuhkan?</h2>
                <p class="mt-3 text-slate-600">Masukkan jumlah perangkat. Kami hitung total U plus cadangan ekspansi, lalu merekomendasikan ukuran rack yang tepat.</p>
            </div>

            <div data-reveal class="mt-10 grid gap-6 lg:grid-cols-12">
                <div class="card p-6 shadow-soft lg:col-span-5">
                    <h3 class="font-semibold text-ink-900">Perangkat Anda</h3>
                    <ul class="mt-4 divide-y divide-slate-100">
                        <template x-for="d in devices" :key="d.key">
                            <li class="flex items-center gap-3 py-2.5">
                                <span class="size-3 rounded" :class="d.color"></span>
                                <span class="flex-1 text-sm text-ink-800" x-text="d.label"></span>
                                <span class="font-mono text-xs text-slate-400" x-text="d.u + 'U'"></span>
                                <div class="flex items-center rounded-lg ring-1 ring-slate-200">
                                    <button type="button" @click="dec(d)" class="grid size-8 place-items-center text-slate-500 hover:text-ink-900" :aria-label="'Kurangi ' + d.label"><x-icon name="minus" class="size-4" /></button>
                                    <span class="w-7 text-center font-mono text-sm font-semibold" x-text="d.qty"></span>
                                    <button type="button" @click="inc(d)" class="grid size-8 place-items-center text-slate-500 hover:text-ink-900" :aria-label="'Tambah ' + d.label"><x-icon name="plus" class="size-4" /></button>
                                </div>
                            </li>
                        </template>
                    </ul>
                    <div class="mt-5 rounded-xl bg-slate-50 p-4">
                        <div class="flex items-center justify-between text-sm">
                            <label for="growth" class="font-medium text-ink-800">Cadangan ekspansi</label>
                            <span class="font-mono font-semibold text-primary-700" x-text="growth + '%'"></span>
                        </div>
                        <input id="growth" type="range" min="0" max="100" step="10" x-model.number="growth" class="mt-3 w-full accent-primary-600">
                    </div>
                </div>

                <div class="grid gap-6 sm:grid-cols-[auto_1fr] lg:col-span-7">
                    {{-- Visual rack --}}
                    <div class="mx-auto w-44 rounded-2xl bg-ink-900 p-3 shadow-lift sm:mx-0">
                        <div class="flex justify-between px-1 pb-2 font-mono text-[10px] text-slate-400"><span>RACK</span><span x-text="size + 'U'"></span></div>
                        <div class="flex flex-col gap-[2px] rounded-lg bg-ink-950 p-1.5">
                            <template x-for="(slot, i) in slots.filled" :key="i">
                                <div class="flex items-center rounded-[3px] px-1.5 text-[8px] leading-none font-semibold text-white/90" :class="slot.color" :style="`height:${slot.u * 9 + (slot.u - 1) * 2}px`">
                                    <span class="truncate" x-show="slot.u > 1 || size <= 27" x-text="slot.label"></span>
                                </div>
                            </template>
                            <template x-for="i in slots.free" :key="'f' + i">
                                <div class="bg-stripes h-[9px] rounded-[3px]"></div>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-col rounded-3xl bg-white p-7 shadow-soft ring-1 ring-slate-200">
                        <p class="text-sm text-slate-500">Rekomendasi kami</p>
                        <p class="mt-1 text-4xl font-extrabold tracking-tight text-ink-900"><span x-text="categoryLabel"></span> <span class="text-primary-600" x-text="size + 'U'"></span></p>
                        <p class="mt-2 text-sm text-slate-600" x-show="racks > 1" x-cloak>Kebutuhan Anda melebihi satu rack, gunakan <strong x-text="racks"></strong> unit rack.</p>
                        <dl class="mt-6 grid grid-cols-3 gap-3">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-xs text-slate-500">Terpakai</dt>
                                <dd class="mt-1 font-mono text-xl font-semibold text-ink-900" x-text="used + 'U'"></dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-xs text-slate-500">+ Ekspansi</dt>
                                <dd class="mt-1 font-mono text-xl font-semibold text-ink-900" x-text="needed + 'U'"></dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-xs text-slate-500">Utilisasi</dt>
                                <dd class="mt-1 font-mono text-xl font-semibold text-ink-900" x-text="usage + '%'"></dd>
                            </div>
                        </dl>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-primary-500 to-accent-500 transition-all duration-500" :style="`width:${usage}%`"></div></div>
                        <p class="mt-4 text-xs leading-relaxed text-slate-500">1U = 44,45 mm. Untuk server rackmount, pilih kedalaman minimal 1000 mm; switch & patch panel cukup 450–600 mm.</p>
                        <div class="mt-auto flex flex-wrap gap-2 pt-4">
                            <a :href="link" class="btn btn-primary">Lihat rack yang cocok <x-icon name="arrow-right" class="size-4" /></a>
                            <a href="{{ route('simulator') }}" class="btn btn-outline"><x-icon name="cube" class="size-4" /> Uji di Simulasi 3D</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================ PROYEK --}}
    <section class="container-page py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p data-scramble class="eyebrow">06. Portofolio</p>
                <h2 data-reveal class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Proyek terbaru kami</h2>
            </div>
            <a href="{{ route('contact') }}" class="link flex items-center gap-1">Diskusikan proyek Anda <x-icon name="arrow-right" class="size-4" /></a>
        </div>
        <div data-reveal-group class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($projects as $project)
                <article class="group">
                    <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-slate-100">
                        <img src="{{ asset($project['image']) }}" alt="Proyek {{ $project['client'] }}" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-105">
                        <span class="chip absolute top-3 left-3 bg-white/90 text-ink-900 backdrop-blur">{{ $project['sector'] }}</span>
                    </div>
                    <h3 class="mt-4 font-semibold text-ink-900">{{ $project['client'] }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $project['scope'] }}</p>
                    <p class="mt-2 flex items-center gap-1.5 text-xs text-slate-500"><x-icon name="map-pin" class="size-3.5" /> {{ $project['location'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ============================================================ FAQ --}}
    <section id="faq" class="bg-slate-50 py-20">
        <div class="container-page grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p data-scramble class="eyebrow">07. FAQ</p>
                <h2 data-reveal class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Pertanyaan yang sering diajukan</h2>
                <p class="mt-4 text-slate-600">Tidak menemukan jawaban? Tim kami siap membantu lewat chat atau formulir kontak.</p>
                <div class="mt-8 rounded-3xl bg-ink-900 p-6 text-white">
                    <x-icon name="chat" class="size-8 text-accent-400" />
                    <p class="mt-4 font-semibold text-white">Konsultasi gratis dengan engineer kami</p>
                    <p class="mt-1 text-sm text-slate-400">Kirim denah ruangan & daftar perangkat, kami bantu hitung kebutuhan rack.</p>
                    <a href="{{ route('contact') }}" class="btn btn-accent mt-5">Hubungi Kami</a>
                </div>
            </div>
            <div data-reveal-group class="space-y-3 lg:col-span-8" x-data="{ open: 0 }">
                @foreach ($faqs as $faq)
                    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200">
                        <button type="button" @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}" :aria-expanded="open === {{ $loop->index }}" class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold text-ink-900">
                            {{ $faq['q'] }}
                            <span class="grid size-8 shrink-0 place-items-center rounded-full transition" :class="open === {{ $loop->index }} ? 'rotate-45 bg-primary-600 text-white' : 'bg-slate-100 text-ink-900'"><x-icon name="plus" class="size-4" /></span>
                        </button>
                        <div x-show="open === {{ $loop->index }}" x-collapse @if (! $loop->first) x-cloak @endif>
                            <p class="px-6 pb-6 text-sm leading-relaxed text-slate-600">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
