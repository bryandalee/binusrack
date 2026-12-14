@php($company = config('binusrack.company'))
<footer class="relative overflow-hidden bg-ink-950 text-slate-400">
    <div class="bg-blueprint pointer-events-none absolute inset-0 opacity-60"></div>

    <div class="container-page relative">
        {{-- CTA strip --}}
        <div class="flex flex-col items-start justify-between gap-6 border-b border-white/10 py-10 md:flex-row md:items-center">
            <div>
                <p class="eyebrow text-accent-400">Butuh penawaran proyek?</p>
                <h2 class="mt-2 text-2xl font-bold text-white sm:text-3xl">Tim engineer kami bantu desain ruang server Anda.</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('contact') }}" class="btn btn-accent">Minta Penawaran <x-icon name="arrow-right" class="size-4" /></a>
                <a href="https://wa.me/{{ $company['whatsapp'] }}?text={{ rawurlencode('Halo BinusRack, saya ingin konsultasi kebutuhan rack server.') }}" target="_blank" rel="noopener" class="btn btn-ghost-light"><x-icon name="chat" class="size-4" /> WhatsApp</a>
            </div>
        </div>

        <div class="grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <img src="{{ asset('images/logo-dark.png') }}" alt="BinusRack" class="h-9 w-auto" loading="lazy">
                <p class="mt-5 max-w-sm text-sm leading-relaxed">
                    Penyedia network cabinet, smart PDU, dan solusi aisle containment untuk ruang server & data center di seluruh Indonesia.
                </p>
                <ul class="mt-6 space-y-3 text-sm">
                    <li class="flex gap-3"><x-icon name="map-pin" class="mt-0.5 size-[18px] text-accent-400" /> {{ $company['address'] }}</li>
                    <li class="flex gap-3"><x-icon name="phone" class="size-[18px] text-accent-400" /> {{ $company['phone'] }} · WA {{ $company['whatsapp_display'] }}</li>
                    <li class="flex gap-3"><x-icon name="envelope" class="size-[18px] text-accent-400" /> {{ $company['email'] }}</li>
                    <li class="flex gap-3"><x-icon name="clock" class="size-[18px] text-accent-400" /> {{ $company['hours'] }}</li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-sm font-semibold text-white">Produk</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach (\App\Models\Product::CATEGORIES as $slug => $label)
                        <li><a href="{{ route('products.index', ['category' => $slug]) }}" class="transition hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-sm font-semibold text-white">Layanan</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('tracking') }}" class="transition hover:text-white">Lacak Pesanan</a></li>
                    <li><a href="{{ route('orders.index') }}" class="transition hover:text-white">Pesanan Saya</a></li>
                    <li><a href="{{ route('cart.index') }}" class="transition hover:text-white">Keranjang</a></li>
                    <li><a href="{{ route('home') }}#kalkulator" class="transition hover:text-white">Kalkulator Ukuran Rack</a></li>
                    <li><a href="{{ route('home') }}#faq" class="transition hover:text-white">FAQ</a></li>
                </ul>
            </div>

            <div class="lg:col-span-4">
                <h3 class="text-sm font-semibold text-white">Pembayaran</h3>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach (['BCA', 'Mandiri', 'BNI', 'BRI', 'QRIS', 'GoPay', 'OVO', 'DANA'] as $pay)
                        <span class="rounded-md bg-white/5 px-2.5 py-1.5 font-mono text-[11px] font-semibold text-slate-300 ring-1 ring-white/10">{{ $pay }}</span>
                    @endforeach
                </div>
                <h3 class="mt-7 text-sm font-semibold text-white">Pengiriman</h3>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach (config('binusrack.couriers') as $courier)
                        <span class="rounded-md bg-white/5 px-2.5 py-1.5 font-mono text-[11px] font-semibold text-slate-300 ring-1 ring-white/10">{{ $courier['name'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-3 border-t border-white/10 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ $company['legal_name'] }}. Proyek demo tugas kuliah Pemrograman Web, data perusahaan & transaksi bersifat simulasi.</p>
            <div class="flex gap-5">
                <a href="{{ route('about') }}" class="hover:text-white">Tentang</a>
                <a href="{{ route('contact') }}" class="hover:text-white">Kontak</a>
                <a href="{{ route('credits') }}" class="hover:text-white">Kredit Gambar</a>
            </div>
        </div>
    </div>
</footer>
