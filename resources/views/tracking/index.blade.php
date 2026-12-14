@extends('layouts.app')

@section('title', 'Lacak Pesanan')

@section('content')
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <img src="{{ asset('images/site/project-5.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-20">
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="container-page relative py-16 text-center lg:py-20">
            <p class="eyebrow text-accent-400">Lacak pengiriman</p>
            <h1 class="mx-auto mt-3 max-w-2xl text-3xl font-bold tracking-tight text-white sm:text-5xl">Di mana pesanan saya sekarang?</h1>
            <p class="mx-auto mt-4 max-w-xl text-slate-300">Masukkan nomor pesanan atau nomor resi kurir untuk melihat status terbaru secara real-time.</p>
            <form method="GET" action="{{ route('tracking') }}" class="mx-auto mt-8 flex max-w-xl flex-col gap-2 rounded-2xl bg-white p-2 shadow-2xl sm:flex-row">
                <label for="q" class="sr-only">Nomor pesanan atau resi</label>
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" value="{{ $query }}" required placeholder="BR-261123-AB12 atau nomor resi" class="h-12 w-full rounded-xl border-0 pr-4 pl-12 font-mono text-sm text-ink-900 outline-none">
                </div>
                <button class="btn btn-accent h-12">Lacak Sekarang</button>
            </form>
        </div>
    </section>

    <section class="bg-slate-50 py-12">
        <div class="container-page max-w-4xl">
            @if ($query !== '' && ! $order)
                <div class="card flex flex-col items-center px-6 py-14 text-center">
                    <span class="grid size-16 place-items-center rounded-2xl bg-rose-50 text-rose-500"><x-icon name="x-circle" class="size-8" /></span>
                    <h2 class="mt-5 text-lg font-semibold">Pesanan tidak ditemukan</h2>
                    <p class="mt-1 max-w-md text-sm text-slate-500">Nomor <span class="font-mono font-semibold text-ink-900">{{ $query }}</span> tidak terdaftar. Periksa kembali penulisan (huruf besar/kecil berpengaruh) atau hubungi CS kami.</p>
                </div>
            @elseif ($order)
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
                        <div>
                            <p class="text-sm text-slate-500">Nomor pesanan</p>
                            <p class="font-mono text-xl font-bold text-ink-900">{{ $order->order_number }}</p>
                        </div>
                        <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
                    </div>
                    <div class="grid gap-px bg-slate-100 sm:grid-cols-4">
                        @foreach ([
                            ['Penerima', $order->masked_recipient],
                            ['Tujuan', $order->city.', '.$order->province],
                            ['Kurir', $order->courier_label],
                            ['No. resi', $order->tracking_number ?? 'Belum tersedia'],
                        ] as [$label, $value])
                            <div class="bg-white p-5">
                                <p class="text-xs text-slate-500">{{ $label }}</p>
                                <p class="mt-1 text-sm font-semibold text-ink-900 {{ $label === 'No. resi' ? 'font-mono' : '' }}">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="p-6 sm:p-8">
                        @include('partials.order-tracker', ['order' => $order])
                    </div>
                </div>
                @auth
                    @if ($order->user_id === auth()->id())
                        <p class="mt-4 text-center text-sm text-slate-500">Ini pesanan Anda. <a href="{{ route('orders.show', $order) }}" class="link">Lihat detail lengkap</a></p>
                    @endif
                @endauth
            @else
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach ([
                        ['document-text', 'Nomor pesanan', 'Format BR-YYMMDD-XXXX. Ada di email konfirmasi & menu Pesanan Saya.'],
                        ['truck', 'Nomor resi', 'Diberikan saat pesanan dikirim oleh kurir (JNE, J&T Cargo, SiCepat, dll).'],
                        ['chat', 'Butuh bantuan?', 'Hubungi CS lewat tombol Chat CS di pojok kanan bawah halaman ini.'],
                    ] as [$icon, $title, $desc])
                        <div class="card p-6">
                            <x-icon :name="$icon" class="size-7 text-primary-600" />
                            <h2 class="mt-4 font-semibold">{{ $title }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $desc }}</p>
                        </div>
                    @endforeach
                </div>
                @auth
                    @php($recent = auth()->user()->orders()->latest()->take(3)->get())
                    @if ($recent->isNotEmpty())
                        <div class="card mt-6 p-6">
                            <h2 class="font-semibold">Pesanan terbaru Anda</h2>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($recent as $o)
                                    <a href="{{ route('tracking', ['q' => $o->order_number]) }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm ring-1 ring-slate-200 hover:ring-primary-400">
                                        <span class="font-mono font-semibold">{{ $o->order_number }}</span>
                                        <span class="size-1.5 rounded-full {{ $o->status->dot() }}"></span>
                                        <span class="text-slate-500">{{ $o->status->label() }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endauth
            @endif
        </div>
    </section>
@endsection
