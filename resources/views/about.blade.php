@extends('layouts.app')

@section('title', 'Tentang Kami')

@section('content')
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <img src="{{ asset('images/site/project-3.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-25">
        <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/85 to-transparent"></div>
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="container-page relative py-20 lg:py-28">
            <p class="eyebrow text-accent-400">Tentang BinusRack</p>
            <h1 class="mt-4 max-w-3xl text-4xl leading-tight font-extrabold tracking-tight text-white sm:text-5xl">Kami membangun rumah yang kokoh untuk infrastruktur digital Indonesia.</h1>
            <p class="mt-6 max-w-2xl text-lg text-slate-300">Dari ruang server kantor cabang hingga data center Tier III, BinusRack menyediakan network cabinet, distribusi daya, dan sistem pendinginan yang dirancang untuk iklim tropis.</p>
        </div>
    </section>

    <section class="container-page grid gap-12 py-20 lg:grid-cols-2 lg:items-center">
        <div class="relative">
            <img src="{{ asset('images/site/about-1.jpg') }}" alt="Close rack BinusRack di ruang server" class="aspect-[4/5] w-full rounded-3xl object-cover" loading="lazy">
            <div class="absolute -right-4 -bottom-6 rounded-2xl bg-white p-5 shadow-lift ring-1 ring-slate-200 sm:-right-8">
                <p class="font-mono text-3xl font-bold text-primary-600">5 thn</p>
                <p class="text-sm text-slate-500">garansi rangka heavy duty</p>
            </div>
        </div>
        <div>
            <p class="eyebrow">Cerita kami</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight">Berawal dari satu ruang server yang kepanasan</h2>
            <div class="mt-6 space-y-4 leading-relaxed text-slate-600">
                <p>BinusRack lahir dari pengalaman sederhana: perangkat jaringan yang sering mati karena rack tidak dirancang untuk sirkulasi udara di ruangan tropis. Kami kemudian merancang rack dengan pintu perforated hexagonal berpori lebih dari 75%, mounting profile baja 2,0 mm, dan finishing powder coating yang tahan lembap.</p>
                <p>Kini lini produk kami mencakup wallmount rack, close rack, open rack, smart PDU, hingga aisle containment, dilengkapi layanan pengiriman dan instalasi oleh teknisi sendiri, sehingga pelanggan cukup memesan dan ruang server siap dipakai.</p>
            </div>
            <dl class="mt-8 grid grid-cols-3 gap-4">
                @foreach ([['6', 'Kategori produk'], ['1.500 kg', 'Beban statis maks.'], ['38', 'Provinsi terjangkau']] as [$value, $label])
                    <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70">
                        <dt class="text-xs text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-mono text-xl font-bold text-ink-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="bg-slate-50 py-20">
        <div class="container-page">
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl bg-ink-900 p-8 text-white">
                    <x-icon name="sparkles" class="size-8 text-accent-400" />
                    <h2 class="mt-5 text-2xl font-bold text-white">Visi</h2>
                    <p class="mt-3 text-slate-300">Menjadi mitra infrastruktur fisik IT paling tepercaya di Indonesia: produk presisi, harga transparan, dan layanan yang mudah dilacak secara digital.</p>
                </div>
                <div class="rounded-3xl bg-white p-8 ring-1 ring-slate-200">
                    <x-icon name="check-circle" class="size-8 text-primary-600" />
                    <h2 class="mt-5 text-2xl font-bold">Misi</h2>
                    <ul class="mt-3 space-y-2 text-slate-600">
                        <li>• Menyediakan rack berstandar EIA-310-D dengan material & kekuatan yang terdokumentasi jelas.</li>
                        <li>• Mempermudah pembelian lewat katalog online, pembayaran aman, dan pelacakan real-time.</li>
                        <li>• Membantu efisiensi energi data center melalui solusi containment & smart PDU.</li>
                    </ul>
                </div>
            </div>

            <h2 class="mt-20 text-3xl font-bold tracking-tight">Nilai yang kami pegang</h2>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['cube', 'Presisi', 'Setiap rack diukur ulang di quality control: kelurusan profil, toleransi lubang, dan kerataan pintu.'],
                    ['shield-check', 'Transparan', 'Spesifikasi material, ketebalan plat, dan kapasitas beban selalu dicantumkan di setiap produk.'],
                    ['wrench', 'Tuntas', 'Kami tidak hanya mengirim barang, teknisi kami memasang dan merapikan hingga siap dipakai.'],
                    ['bolt', 'Responsif', 'Customer service membalas dalam hitungan menit pada jam kerja melalui chat maupun email.'],
                ] as [$icon, $title, $desc])
                    <div class="card p-6">
                        <span class="grid size-12 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon :name="$icon" class="size-6" /></span>
                        <h3 class="mt-5 font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-page py-20">
        <p class="eyebrow">Jejak kami</p>
        <h2 class="mt-3 text-3xl font-bold tracking-tight">Perjalanan BinusRack</h2>
        <ol class="mt-10 grid gap-6 border-l-2 border-slate-200 pl-6 md:grid-cols-4 md:border-t-2 md:border-l-0 md:pt-8 md:pl-0">
            @foreach ([
                ['2019', 'Rack pertama', 'Memproduksi wallmount rack untuk kebutuhan CCTV & jaringan kantor kecil.'],
                ['2021', 'Close rack 42U', 'Meluncurkan seri close rack dengan pintu perforated hexagonal.'],
                ['2023', 'Data center', 'Proyek aisle containment pertama untuk data center di Cikarang.'],
                ['2026', 'Toko online', 'Meluncurkan katalog online dengan checkout, pembayaran & pelacakan digital.'],
            ] as [$year, $title, $desc])
                <li class="relative">
                    <span class="absolute top-1 -left-[33px] size-4 rounded-full bg-accent-400 ring-4 ring-white md:-top-[41px] md:left-0"></span>
                    <p class="font-mono text-sm font-semibold text-primary-600">{{ $year }}</p>
                    <h3 class="mt-1 font-semibold">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $desc }}</p>
                </li>
            @endforeach
        </ol>
        <p class="mt-12 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
            <strong>Catatan:</strong> BinusRack adalah perusahaan fiktif untuk proyek tugas mata kuliah Pemrograman Web. Data perusahaan, proyek, dan transaksi merupakan simulasi.
        </p>
    </section>
@endsection
