@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
    @php($statuses = \App\Enums\OrderStatus::cases())
    <div class="bg-slate-50">
        <div class="container-page py-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Akun saya</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">Pesanan Saya</h1>
                </div>
                <a href="{{ route('tracking') }}" class="btn btn-outline"><x-icon name="truck" class="size-4" /> Lacak dengan nomor resi</a>
            </div>

            <div class="scrollbar-none mt-8 flex gap-2 overflow-x-auto">
                <a href="{{ route('orders.index') }}" @class(['chip shrink-0 px-4 py-2 text-sm ring-1', 'bg-ink-900 text-white ring-ink-900' => ! $status, 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-400' => $status])>Semua <span class="font-mono text-[11px] opacity-60">{{ $counts->sum() }}</span></a>
                @foreach ($statuses as $s)
                    <a href="{{ route('orders.index', ['status' => $s->value]) }}" @class(['chip shrink-0 px-4 py-2 text-sm ring-1', 'bg-ink-900 text-white ring-ink-900' => $status === $s, 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-400' => $status !== $s])>
                        {{ $s->label() }} <span class="font-mono text-[11px] opacity-60">{{ $counts[$s->value] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-6 space-y-4">
                @forelse ($orders as $order)
                    <article class="card overflow-hidden transition hover:shadow-soft">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                                <span class="font-mono font-semibold text-ink-900">{{ $order->order_number }}</span>
                                <span class="text-slate-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <x-status-badge :status="$order->status" />
                        </div>
                        <div class="flex flex-col gap-5 p-5 md:flex-row md:items-center">
                            <div class="flex flex-1 items-center gap-4">
                                <div class="flex -space-x-3">
                                    @foreach ($order->items->take(3) as $item)
                                        @if ($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="" class="size-14 rounded-xl object-cover ring-2 ring-white">
                                        @endif
                                    @endforeach
                                </div>
                                <div class="min-w-0">
                                    <p class="line-clamp-1 font-semibold text-ink-900">{{ $order->items->first()?->product_name }}</p>
                                    <p class="text-sm text-slate-500">
                                        {{ $order->items->sum('quantity') }} barang
                                        @if ($order->items->count() > 1) · +{{ $order->items->count() - 1 }} produk lain @endif
                                        · {{ $order->courier_label }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-6 md:justify-end">
                                <div class="text-right">
                                    <p class="text-xs text-slate-500">Total belanja</p>
                                    <p class="text-lg font-bold text-ink-900">{{ \App\Models\Product::rupiah($order->total) }}</p>
                                </div>
                                <div class="flex gap-2">
                                    @if ($order->isAwaitingPayment())
                                        <a href="{{ route('orders.payment', $order) }}" class="btn btn-accent btn-sm">Bayar Sekarang</a>
                                    @endif
                                    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a>
                                </div>
                            </div>
                        </div>
                        @if ($order->isAwaitingPayment() && $order->payment_deadline)
                            <div class="flex items-center gap-2 border-t border-amber-100 bg-amber-50 px-5 py-2.5 text-xs font-medium text-amber-800">
                                <x-icon name="clock" class="size-4" /> Bayar sebelum {{ $order->payment_deadline->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                        @elseif ($order->tracking_number && $order->status === \App\Enums\OrderStatus::Shipped)
                            <div class="flex items-center gap-2 border-t border-primary-100 bg-primary-50 px-5 py-2.5 text-xs font-medium text-primary-800">
                                <x-icon name="truck" class="size-4" /> No. resi <span class="font-mono">{{ $order->tracking_number }}</span> · {{ $order->trackings()->first()?->title }}
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="card flex flex-col items-center px-6 py-20 text-center">
                        <span class="grid size-20 place-items-center rounded-3xl bg-primary-50 text-primary-600"><x-icon name="archive-box" class="size-10" /></span>
                        <h2 class="mt-6 text-xl font-semibold">Belum ada pesanan{{ $status ? ' dengan status ini' : '' }}</h2>
                        <p class="mt-2 max-w-sm text-slate-500">Pesanan yang Anda buat akan muncul di sini lengkap dengan status pembayaran dan pengiriman.</p>
                        <a href="{{ route('products.index') }}" class="btn btn-primary mt-8">Mulai Belanja</a>
                    </div>
                @endforelse
            </div>

            <div class="mt-8">{{ $orders->links('partials.pagination') }}</div>
        </div>
    </div>
@endsection
