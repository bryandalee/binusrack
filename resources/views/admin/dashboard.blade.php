@extends('layouts.admin')

@section('title', 'Dashboard')

@section('actions')
    <span class="hidden text-sm text-slate-500 sm:block">{{ now()->translatedFormat('l, d F Y') }}</span>
@endsection

@section('content')
    @php
        $R = fn ($v) => \App\Models\Product::rupiah($v);
        $maxChart = max($chart->max('total'), 1);
        $totalOrders = max($statusBreakdown->sum('total'), 1);
    @endphp

    <div class="rounded-3xl bg-ink-900 p-6 text-white sm:p-8 relative overflow-hidden">
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="text-sm text-slate-400">Halo, {{ auth()->user()->name }}</p>
                <h2 class="mt-1 text-2xl font-bold text-white">Ada {{ $stats['to_verify'] }} pembayaran menunggu verifikasi dan {{ $stats['to_ship'] }} pesanan siap dikirim.</h2>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.orders.index', ['status' => 'waiting_verification']) }}" class="btn btn-accent btn-sm">Verifikasi Pembayaran</a>
                <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="btn btn-ghost-light btn-sm">Proses Pengiriman</a>
            </div>
        </div>
    </div>

    {{-- KPI --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['credit-card', 'Total pendapatan', $R($stats['revenue']), 'Bulan ini '.$R($stats['revenue_month']), 'bg-primary-50 text-primary-600'],
            ['archive-box', 'Total pesanan', $stats['orders'], $stats['awaiting_payment'].' menunggu pembayaran', 'bg-indigo-50 text-indigo-600'],
            ['users', 'Pelanggan', $stats['customers'], 'Akun terdaftar', 'bg-emerald-50 text-emerald-600'],
            ['cube', 'Produk aktif', $stats['products'], $stats['low_stock'].' stok menipis', 'bg-amber-50 text-amber-600'],
        ] as [$icon, $label, $value, $sub, $tone])
            <div data-kpi class="card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <span class="grid size-10 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-ink-900">{{ $value }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Grafik pendapatan --}}
        <section class="card min-w-0 p-6 xl:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-ink-900">Pendapatan 14 hari terakhir</h2>
                    <p class="text-xs text-slate-500">Pesanan yang sudah terverifikasi pembayarannya</p>
                </div>
                <p class="font-mono text-sm font-semibold text-ink-900">{{ $R($chart->sum('total')) }}</p>
            </div>
            <div class="mt-6 flex h-56 items-end gap-1.5 sm:gap-2.5" role="img" aria-label="Grafik batang pendapatan harian">
                @foreach ($chart as $day)
                    <div class="group relative flex h-full flex-1 flex-col justify-end">
                        <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 -translate-x-1/2 rounded-lg bg-ink-900 px-2 py-1 text-center text-[11px] whitespace-nowrap text-white opacity-0 transition group-hover:opacity-100">
                            {{ $day['label'] }}<br><span class="font-mono font-semibold">{{ $R($day['total']) }}</span>
                        </div>
                        <div data-dash-bar @class(['w-full rounded-t-md transition', 'bg-primary-500 group-hover:bg-primary-600' => $day['total'] > 0, 'bg-slate-100' => $day['total'] == 0]) style="height: {{ max(3, $day['total'] / $maxChart * 100) }}%"></div>
                        <span class="mt-2 text-center font-mono text-[10px] text-slate-400">{{ $day['short'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Status --}}
        <section class="card p-6">
            <h2 class="font-semibold text-ink-900">Status pesanan</h2>
            <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-slate-100">
                @foreach ($statusBreakdown as $row)
                    @if ($row['total'])<div class="{{ $row['status']->dot() }}" style="width: {{ $row['total'] / $totalOrders * 100 }}%" title="{{ $row['status']->label() }}"></div>@endif
                @endforeach
            </div>
            <ul class="mt-5 space-y-3">
                @foreach ($statusBreakdown as $row)
                    <li>
                        <a href="{{ route('admin.orders.index', ['status' => $row['status']->value]) }}" class="flex items-center gap-3 rounded-lg text-sm hover:text-primary-700">
                            <span class="size-2.5 rounded-full {{ $row['status']->dot() }}"></span>
                            <span class="flex-1 text-slate-600">{{ $row['status']->label() }}</span>
                            <span class="font-mono font-semibold text-ink-900">{{ $row['total'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <section class="card min-w-0 overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between p-6 pb-4">
                <h2 class="font-semibold text-ink-900">Pesanan terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="link text-sm">Lihat semua</a>
            </div>
            <div class="overflow-x-auto px-2 pb-2">
                <table class="table-admin">
                    <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($recentOrders as $order)
                            <tr class="hover:bg-slate-50">
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold text-ink-900 hover:text-primary-700">{{ $order->order_number }}</a><p class="text-xs text-slate-500">{{ $order->created_at->diffForHumans() }}</p></td>
                                <td>{{ $order->user->name }}<p class="text-xs text-slate-500">{{ $order->city }}</p></td>
                                <td class="font-semibold whitespace-nowrap">{{ $R($order->total) }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Produk terlaris</h2>
                <ol class="mt-4 space-y-3">
                    @forelse ($topProducts as $p)
                        <li class="flex items-center gap-3">
                            <span class="w-4 font-mono text-xs text-slate-400">{{ $loop->iteration }}</span>
                            @if ($p->product_image)<img src="{{ asset($p->product_image) }}" alt="" class="size-10 rounded-lg object-cover">@endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-ink-900">{{ $p->product_name }}</p>
                                <p class="text-xs text-slate-500">{{ $p->qty }} terjual · {{ $R($p->revenue) }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada penjualan.</li>
                    @endforelse
                </ol>
            </section>

            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-ink-900">Stok menipis</h2>
                    <a href="{{ route('admin.products.index', ['stock' => 'low']) }}" class="link text-sm">Kelola</a>
                </div>
                <ul class="mt-4 space-y-3">
                    @forelse ($lowStock as $p)
                        <li class="flex items-center justify-between gap-3 text-sm">
                            <a href="{{ route('admin.products.edit', $p) }}" class="truncate text-ink-900 hover:text-primary-700">{{ $p->name }}</a>
                            <span @class(['shrink-0 rounded-full px-2 py-0.5 font-mono text-xs font-semibold', 'bg-rose-50 text-rose-700' => $p->stock < 3, 'bg-amber-50 text-amber-700' => $p->stock >= 3])>{{ $p->stock }}</span>
                        </li>
                    @empty
                        <li class="flex items-center gap-1.5 text-sm text-slate-500"><x-icon name="check-circle" class="size-4 text-emerald-600" /> Semua stok aman</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
