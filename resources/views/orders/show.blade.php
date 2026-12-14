@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number)
@section('chat_context', 'pesanan '.$order->order_number)

@section('content')
    @php($S = \App\Enums\OrderStatus::class)
    <div class="bg-slate-50">
        <div class="container-page py-10">
            <a href="{{ route('orders.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Semua pesanan</a>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="font-mono text-2xl font-bold tracking-tight sm:text-3xl">{{ $order->order_number }}</h1>
                    <p class="mt-1 text-sm text-slate-500">Dibuat {{ $order->created_at->translatedFormat('l, d F Y · H:i') }} WIB</p>
                </div>
                <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <section class="card p-6 sm:p-8">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold">Status pesanan</h2>
                                <p class="mt-1 text-sm text-slate-500">{{ $order->status->description() }}</p>
                            </div>
                            @if ($order->tracking_number)
                                <div x-data="copy('{{ $order->tracking_number }}')" class="rounded-xl bg-slate-50 px-4 py-2 text-right ring-1 ring-slate-200">
                                    <p class="text-xs text-slate-500">No. resi · {{ $order->courierInfo()['name'] ?? $order->courier }}</p>
                                    <button type="button" @click="copy" class="flex items-center gap-1.5 font-mono font-semibold text-ink-900 hover:text-primary-700">{{ $order->tracking_number }} <x-icon name="copy" class="size-4 text-slate-400" /></button>
                                    <span x-show="copied" x-cloak class="text-xs text-emerald-600">Tersalin</span>
                                </div>
                            @endif
                        </div>
                        <div class="mt-8">@include('partials.order-tracker', ['order' => $order])</div>
                    </section>

                    <section class="card overflow-hidden">
                        <h2 class="border-b border-slate-100 px-6 py-4 font-semibold">Produk dipesan</h2>
                        <ul class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <li class="flex gap-4 p-5">
                                    @if ($item->image_url)<img src="{{ $item->image_url }}" alt="" class="size-16 rounded-xl object-cover ring-1 ring-slate-200">@endif
                                    <div class="min-w-0 flex-1">
                                        <p class="font-mono text-[11px] text-slate-500">{{ $item->product_sku }}</p>
                                        @if ($item->product)
                                            <a href="{{ route('products.show', $item->product) }}" class="font-semibold text-ink-900 hover:text-primary-700">{{ $item->product_name }}</a>
                                        @else
                                            <p class="font-semibold text-ink-900">{{ $item->product_name }}</p>
                                        @endif
                                        <p class="text-sm text-slate-500">{{ $item->quantity }} × {{ \App\Models\Product::rupiah($item->price) }}</p>
                                    </div>
                                    <p class="font-semibold text-ink-900">{{ \App\Models\Product::rupiah($item->subtotal) }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>

                <aside class="space-y-6 lg:col-span-4">
                    <div class="card p-6">
                        <h2 class="font-semibold">Rincian pembayaran</h2>
                        <dl class="mt-4 space-y-2.5 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Metode</dt><dd class="font-medium">{{ $order->paymentMethod()['label'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ \App\Models\Product::rupiah($order->subtotal) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Ongkir</dt><dd>{{ (float) $order->shipping_cost === 0.0 ? 'GRATIS' : \App\Models\Product::rupiah($order->shipping_cost) }}</dd></div>
                            <div class="flex justify-between border-t border-dashed border-slate-200 pt-3 text-base font-bold text-ink-900"><dt>Total</dt><dd>{{ \App\Models\Product::rupiah($order->total) }}</dd></div>
                            @if ($order->paid_at)
                                <div class="flex justify-between text-emerald-700"><dt>Lunas{{ $order->wasPaidAutomatically() ? ' (otomatis)' : '' }}</dt><dd>{{ $order->paid_at->translatedFormat('d M Y, H:i') }}</dd></div>
                            @endif
                        </dl>
                        @if ($order->payment_proof)
                            <a href="{{ route('orders.proof', $order) }}" target="_blank" class="link mt-4 inline-flex items-center gap-1 text-sm"><x-icon name="eye" class="size-4" /> Lihat bukti pembayaran</a>
                        @endif
                    </div>

                    <div class="card p-6">
                        <h2 class="font-semibold">Pengiriman</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div><dt class="text-slate-500">Kurir</dt><dd class="font-medium">{{ $order->courier_label }} <span class="text-slate-500">· est. {{ $order->shipping_eta }}</span></dd></div>
                            <div><dt class="text-slate-500">Penerima</dt><dd class="font-medium">{{ $order->recipient_name }} · {{ $order->recipient_phone }}</dd></div>
                            <div><dt class="text-slate-500">Alamat</dt><dd>{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</dd></div>
                            @if ($order->notes)<div><dt class="text-slate-500">Catatan</dt><dd>{{ $order->notes }}</dd></div>@endif
                        </dl>
                    </div>

                    <div class="space-y-2">
                        @if ($order->isAwaitingPayment())
                            <a href="{{ route('orders.payment', $order) }}" class="btn btn-accent btn-lg w-full">Bayar Sekarang</a>
                        @endif
                        @if ($order->status === $S::Shipped)
                            <form method="POST" action="{{ route('orders.complete', $order) }}" onsubmit="return confirm('Konfirmasi pesanan sudah diterima dengan baik?')">
                                @csrf
                                <button class="btn btn-primary btn-lg w-full"><x-icon name="check-circle" class="size-5" /> Pesanan Sudah Diterima</button>
                            </form>
                        @endif
                        @if ($order->canBeCancelledByCustomer())
                            <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Stok akan dikembalikan.')">
                                @csrf
                                <button class="btn btn-outline w-full text-rose-600">Batalkan Pesanan</button>
                            </form>
                        @endif
                        @if ($order->status === $S::Delivered)
                            <a href="{{ route('products.index') }}" class="btn btn-outline w-full">Belanja Lagi</a>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
