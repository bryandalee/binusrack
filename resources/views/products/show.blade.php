@extends('layouts.app')

@section('title', $product->name)
@section('meta_description', $product->short_description)
@section('og_image', $product->image_url ?? asset('images/site/hero-datacenter.jpg'))
@section('chat_context', $product->name.' ('.$product->sku.')')

@section('content')
    @php
        $images = $product->image_urls;
        $keySpecs = array_filter([
            ['cube', 'Tinggi', $product->height],
            ['adjustments', 'Lebar × Dalam', $product->footprint ?? (filled($product->width) && $product->width !== '-' ? $product->width.' × '.$product->depth : null)],
            ['scale', 'Kapasitas', $product->load_capacity !== '-' ? $product->load_capacity : null],
            ['shield-check', 'Material', $product->material],
        ], fn ($s) => filled($s[2]));
        $tabs = ['spec' => 'Spesifikasi', 'desc' => 'Deskripsi', 'box' => 'Isi Paket', 'ship' => 'Pengiriman & Garansi'];
    @endphp

    <div class="container-page py-6 lg:py-10">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-ink-900">Beranda</a>
            <x-icon name="chevron-right" class="size-3.5" />
            <a href="{{ route('products.index', ['category' => $product->category]) }}" class="hover:text-ink-900">{{ $product->category_label }}</a>
            <x-icon name="chevron-right" class="size-3.5" />
            <span class="line-clamp-1 text-ink-900">{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-14">
            {{-- Galeri --}}
            <div x-data="{ active: 0, zoom: false, x: 50, y: 50 }" data-product-gallery class="lg:sticky lg:top-44 lg:self-start">
                <div class="relative aspect-square overflow-hidden rounded-3xl bg-slate-100 ring-1 ring-slate-200"
                    @mousemove="const r = $el.getBoundingClientRect(); x = (($event.clientX - r.left) / r.width) * 100; y = (($event.clientY - r.top) / r.height) * 100"
                    @mouseenter="zoom = true" @mouseleave="zoom = false">
                    @forelse ($images as $i => $url)
                        <img x-show="active === {{ $i }}" @if ($i) x-cloak @endif src="{{ $url }}" alt="{{ $product->name }}, foto {{ $i + 1 }}"
                            class="size-full object-cover transition-transform duration-200" :style="zoom ? `transform: scale(1.8); transform-origin: ${x}% ${y}%` : ''">
                    @empty
                        <div class="grid size-full place-items-center p-16"><x-rack-illustration :type="$product->category" /></div>
                    @endforelse
                    @if ($product->is_featured)
                        <span class="chip absolute top-4 left-4 bg-accent-400 text-ink-950"><x-icon name="star" class="size-3.5" stroke="2" /> Terlaris</span>
                    @endif
                    @if (count($images) > 1)
                        <div class="absolute right-4 bottom-4 rounded-full bg-ink-950/70 px-3 py-1 font-mono text-xs text-white backdrop-blur"><span x-text="active + 1"></span>/{{ count($images) }}</div>
                    @endif
                </div>
                @if (count($images) > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach ($images as $i => $url)
                            <button type="button" @click="active = {{ $i }}" :class="active === {{ $i }} ? 'ring-2 ring-primary-600 ring-offset-2' : 'ring-1 ring-slate-200 opacity-70 hover:opacity-100'" class="aspect-square overflow-hidden rounded-xl transition" aria-label="Lihat foto {{ $i + 1 }}">
                                <img src="{{ $url }}" alt="" class="size-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
                <p class="mt-3 hidden text-center text-xs text-slate-400 lg:block">Arahkan kursor ke foto untuk memperbesar</p>
            </div>

            {{-- Info & pembelian --}}
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('products.index', ['category' => $product->category]) }}" class="chip bg-primary-50 text-primary-700 hover:bg-primary-100">{{ $product->category_label }}</a>
                    <span class="chip bg-slate-100 font-mono text-slate-600">SKU {{ $product->sku }}</span>
                </div>
                <h1 class="mt-4 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ $product->name }}</h1>
                <p class="mt-3 text-lg leading-relaxed text-slate-600">{{ $product->short_description }}</p>

                @if ($keySpecs)
                    <dl class="mt-6 grid grid-cols-2 gap-3">
                        @foreach ($keySpecs as [$icon, $label, $value])
                            <div class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70">
                                <x-icon :name="$icon" class="mt-0.5 size-5 text-primary-600" />
                                <div>
                                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                    <dd class="mt-0.5 text-sm font-semibold text-ink-900">{{ $value }}</dd>
                                </div>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <div class="mt-6 rounded-3xl bg-white p-6 shadow-soft ring-1 ring-slate-200" x-data="{ qty: 1, max: {{ max($product->stock, 1) }}, capped: false }">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500">Harga</p>
                            <p class="text-3xl font-extrabold tracking-tight text-ink-900">{{ $product->formatted_price }}</p>
                            <p class="mt-1 text-xs text-slate-500">Belum termasuk ongkir · Harga sudah termasuk PPN</p>
                        </div>
                        @if ($product->in_stock)
                            <p class="flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-600/20">
                                <span class="size-2 animate-blink rounded-full bg-emerald-500"></span> Stok tersedia: {{ $product->stock }} unit
                            </p>
                        @else
                            <p class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600">Stok habis, tersedia inden</p>
                        @endif
                    </div>

                    @if ($product->in_stock)
                        <form method="POST" action="{{ route('cart.store') }}" data-cart-form class="mt-6">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex h-12 items-center rounded-xl ring-1 ring-slate-300">
                                    <button type="button" @click="qty = Math.max(1, qty - 1)" class="grid h-full w-11 place-items-center text-slate-500 hover:text-ink-900" aria-label="Kurangi jumlah"><x-icon name="minus" class="size-4" /></button>
                                    {{-- Jumlah diketik manual dirapikan ke 1..stok, supaya subtotal tidak pernah menampilkan angka yang mustahil dipesan. --}}
                                    <input type="number" name="quantity" x-model.number="qty" min="1" :max="max" aria-label="Jumlah"
                                        @input="capped = false; const n = Math.floor(Number($event.target.value)); if ($event.target.value !== '' && n > max) { qty = max; capped = true } else if ($event.target.value !== '' && !(n >= 1)) { qty = 1 }"
                                        @blur="if (!(qty >= 1)) qty = 1"
                                        class="h-full w-14 border-0 bg-transparent text-center font-mono font-semibold outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                    <button type="button" @click="capped = qty >= max; qty = Math.min(max, qty + 1)" class="grid h-full w-11 place-items-center text-slate-500 hover:text-ink-900" aria-label="Tambah jumlah"><x-icon name="plus" class="size-4" /></button>
                                </div>
                                <p class="text-sm text-slate-500">Subtotal <span class="font-semibold text-ink-900" x-text="rupiah({{ (float) $product->price }} * (qty || 1))"></span></p>
                            </div>
                            <p x-show="capped" x-cloak class="mt-2 text-sm font-medium text-amber-700">Maksimal <span x-text="max"></span> unit, sesuai stok yang tersedia.</p>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <button type="submit" class="btn btn-outline btn-lg ring-2 ring-primary-600 text-primary-700 hover:bg-primary-50"><x-icon name="cart" class="size-5" /> Tambah ke Keranjang</button>
                                <button type="submit" name="buy_now" value="1" class="btn btn-accent btn-lg"><x-icon name="bolt" class="size-5" /> Beli Sekarang</button>
                            </div>
                        </form>
                    @endif

                    <ul class="mt-6 grid gap-3 border-t border-dashed border-slate-200 pt-5 text-sm text-slate-600 sm:grid-cols-3">
                        <li class="flex items-center gap-2"><x-icon name="truck" class="size-5 text-primary-600" /> Gratis ongkir Jabodetabek</li>
                        <li class="flex items-center gap-2"><x-icon name="shield-check" class="size-5 text-primary-600" /> Garansi {{ $product->warranty ?? '1 Tahun' }}</li>
                        <li class="flex items-center gap-2"><x-icon name="wrench" class="size-5 text-primary-600" /> Gratis instalasi</li>
                    </ul>
                </div>

                @if ($product->simulatorSpec())
                    <a href="{{ route('simulator', ['rack' => $product->slug]) }}" class="group mt-4 flex items-center gap-4 rounded-2xl bg-ink-900 p-4 text-white transition hover:bg-ink-800">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-accent-400 text-ink-950"><x-icon name="cube" class="size-6" /></span>
                        <span class="flex-1">
                            <span class="block font-semibold">Uji muat di Simulasi Rack 3D</span>
                            <span class="block text-sm text-slate-400">Masukkan server & perangkat Anda, cek slot U, kedalaman, dan beban.</span>
                        </span>
                        <x-icon name="arrow-right" class="size-5 transition group-hover:translate-x-1" />
                    </a>
                @endif

                <p class="mt-4 flex items-start gap-2 text-sm text-slate-500">
                    <x-icon name="chat" class="mt-0.5 size-4" />
                    <span>Butuh ukuran custom atau penawaran proyek? Klik tombol <span class="font-semibold text-ink-900">Chat CS</span> di pojok kanan bawah.</span>
                </p>
            </div>
        </div>

        {{-- Tab detail --}}
        <section class="mt-16" x-data="{ tab: 'spec' }">
            <div class="scrollbar-none flex gap-1 overflow-x-auto border-b border-slate-200" role="tablist">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'border-primary-600 text-ink-900' : 'border-transparent text-slate-500 hover:text-ink-900'"
                        class="-mb-px shrink-0 border-b-2 px-4 py-3 text-sm font-semibold transition">{{ $label }}</button>
                @endforeach
            </div>

            <div class="py-8">
                <div x-show="tab === 'spec'" class="grid gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-7">
                        <h2 class="text-xl font-bold">Spesifikasi teknis</h2>
                        <table class="spec-table mt-4 w-full">
                            <tbody>
                                <tr><th scope="row">Kode produk (SKU)</th><td class="font-mono">{{ $product->sku }}</td></tr>
                                @php($hasLoadSpec = collect(array_keys($product->specifications ?? []))->contains(fn ($k) => str_starts_with($k, 'Kapasitas')))
                                @foreach (['Tinggi' => $product->height, 'Lebar' => $product->width, 'Kedalaman' => $product->depth, 'Kapasitas beban' => $hasLoadSpec ? null : $product->load_capacity, 'Berat kirim' => rtrim(rtrim(number_format((float) $product->weight, 1, ',', '.'), '0'), ',').' kg', 'Garansi' => $product->warranty] as $label => $value)
                                    @if (filled($value) && $value !== '-')
                                        <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
                                    @endif
                                @endforeach
                                @foreach ($product->specifications ?? [] as $label => $value)
                                    <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($product->features)
                        <div class="lg:col-span-5">
                            <div class="rounded-3xl bg-ink-900 p-7 text-white">
                                <h2 class="text-xl font-bold text-white">Keunggulan</h2>
                                <ul class="mt-5 space-y-4">
                                    @foreach ($product->features as $feature)
                                        <li class="flex gap-3 text-sm text-slate-200"><span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-accent-400 text-ink-950"><x-icon name="check" class="size-3" stroke="3" /></span>{{ $feature }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                </div>

                <div x-show="tab === 'desc'" x-cloak class="prose-product max-w-3xl text-[15px] leading-relaxed text-slate-600">
                    @foreach (preg_split('/\n\s*\n/', $product->description) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                <div x-show="tab === 'box'" x-cloak>
                    @if ($product->included)
                        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($product->included as $item)
                                <li class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4 text-sm font-medium text-ink-800 ring-1 ring-slate-200/70">
                                    <span class="grid size-10 place-items-center rounded-xl bg-white text-primary-600 ring-1 ring-slate-200"><x-icon name="archive-box" class="size-5" /></span>{{ $item }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-slate-500">Informasi isi paket belum tersedia.</p>
                    @endif
                </div>

                <div x-show="tab === 'ship'" x-cloak class="grid gap-4 md:grid-cols-3">
                    @foreach ([
                        ['truck', 'Pengiriman', 'Dikirim dari gudang Jakarta. Jabodetabek gratis dengan Armada BinusRack; luar kota via JNE Trucking, J&T Cargo, SiCepat GOKIL, atau Deliveree. Ongkir dihitung otomatis saat checkout.'],
                        ['wrench', 'Instalasi', 'Gratis instalasi oleh teknisi kami untuk area Jabodetabek. Di luar area tersebut tersedia panduan instalasi & video call support.'],
                        ['shield-check', 'Garansi', 'Garansi '.($product->warranty ?? '1 tahun').' untuk cacat produksi rangka, engsel, kunci, dan finishing. Klaim cukup melalui menu Kontak dengan nomor pesanan.'],
                    ] as [$icon, $title, $text])
                        <div class="rounded-2xl p-6 ring-1 ring-slate-200">
                            <x-icon :name="$icon" class="size-7 text-primary-600" />
                            <h3 class="mt-4 font-semibold">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($accessories->isNotEmpty())
            <section class="mt-4 rounded-3xl bg-slate-50 p-6 sm:p-8">
                <h2 class="text-xl font-bold">Lengkapi dengan aksesoris</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-3">
                    @foreach ($accessories as $acc)
                        <div class="flex items-center gap-4 rounded-2xl bg-white p-3 ring-1 ring-slate-200">
                            <img src="{{ $acc->image_url }}" alt="{{ $acc->name }}" class="size-16 rounded-xl object-cover" loading="lazy">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('products.show', $acc) }}" class="line-clamp-1 text-sm font-semibold text-ink-900 hover:text-primary-700">{{ $acc->name }}</a>
                                <p class="text-sm text-slate-500">{{ $acc->formatted_price }}</p>
                            </div>
                            <form method="POST" action="{{ route('cart.store') }}" data-cart-form>
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $acc->id }}">
                                <button class="grid size-9 place-items-center rounded-lg bg-ink-900 text-white hover:bg-primary-600" aria-label="Tambah {{ $acc->name }}"><x-icon name="plus" class="size-4" stroke="2" /></button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($related->isNotEmpty())
            <section class="mt-16">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="text-2xl font-bold tracking-tight">Produk terkait</h2>
                    <a href="{{ route('products.index', ['category' => $product->category]) }}" class="link text-sm">Lihat semua {{ $product->category_label }}</a>
                </div>
                <div class="mt-6 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach ($related as $item)
                        @include('partials.product-card', ['product' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
