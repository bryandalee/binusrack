@extends('layouts.app')

@section('title', 'Keranjang Belanja')

@section('content')
    <div class="bg-slate-50">
        <div class="container-page py-10">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-3xl font-bold tracking-tight">Keranjang Belanja</h1>
                @include('partials.checkout-steps', ['current' => 1])
            </div>

            @if ($items->isEmpty())
                <div class="card mt-8 flex flex-col items-center px-6 py-20 text-center">
                    <span class="grid size-20 place-items-center rounded-3xl bg-primary-50 text-primary-600"><x-icon name="cart" class="size-10" /></span>
                    <h2 class="mt-6 text-xl font-semibold">Keranjang Anda masih kosong</h2>
                    <p class="mt-2 max-w-sm text-slate-500">Yuk, temukan rack server, smart PDU, dan aksesoris yang cocok untuk ruang server Anda.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-primary mt-8">Mulai Belanja <x-icon name="arrow-right" class="size-4" /></a>
                </div>
            @else
                <div class="mt-8 grid gap-8 lg:grid-cols-12">
                    <div class="space-y-4 lg:col-span-8">
                        @error('quantity')
                            <div class="flex gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200"><x-icon name="warning" class="size-5" /> {{ $message }}</div>
                        @enderror
                        @if ($hasStockIssue)
                            <div class="flex gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                                <x-icon name="warning" class="size-5 text-amber-600" /> Beberapa jumlah melebihi stok tersedia. Sesuaikan jumlah sebelum checkout.
                            </div>
                        @endif

                        <div class="card divide-y divide-slate-100">
                            @foreach ($items as $item)
                                @php($p = $item->product)
                                <div class="flex gap-4 p-4 sm:p-5">
                                    <a href="{{ route('products.show', $p) }}" class="shrink-0">
                                        @if ($p->image_url)
                                            <img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="size-20 rounded-xl object-cover ring-1 ring-slate-200 sm:size-24">
                                        @else
                                            <div class="size-20 rounded-xl bg-slate-100 p-3 sm:size-24"><x-rack-illustration :type="$p->category" /></div>
                                        @endif
                                    </a>
                                    <div class="flex min-w-0 flex-1 flex-col">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="font-mono text-[11px] text-primary-600 uppercase">{{ $p->category_label }} · {{ $p->sku }}</p>
                                                <a href="{{ route('products.show', $p) }}" class="mt-0.5 line-clamp-2 font-semibold text-ink-900 hover:text-primary-700">{{ $p->name }}</a>
                                                <p class="mt-1 text-sm text-slate-500">{{ $p->formatted_price }} / unit</p>
                                            </div>
                                            <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                                @csrf @method('DELETE')
                                                <button class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" aria-label="Hapus {{ $p->name }}"><x-icon name="trash" class="size-5" /></button>
                                            </form>
                                        </div>
                                        <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-3">
                                            <form method="POST" action="{{ route('cart.update', $item) }}" x-data="{ qty: {{ $item->quantity }} }" x-ref="form" class="flex items-center gap-3">
                                                @csrf @method('PATCH')
                                                <div class="flex h-10 items-center rounded-xl bg-white ring-1 ring-slate-300">
                                                    <button type="button" @click="if (qty > 1) { qty--; $nextTick(() => $refs.form.submit()) }" class="grid h-full w-9 place-items-center text-slate-500 hover:text-ink-900" aria-label="Kurangi"><x-icon name="minus" class="size-4" /></button>
                                                    <input type="number" name="quantity" x-model.number="qty" @change="$refs.form.submit()" min="1" max="{{ $p->stock }}" aria-label="Jumlah {{ $p->name }}" class="h-full w-12 border-0 bg-transparent text-center font-mono text-sm font-semibold outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                                    <button type="button" @click="if (qty < {{ $p->stock }}) { qty++; $nextTick(() => $refs.form.submit()) }" class="grid h-full w-9 place-items-center text-slate-500 hover:text-ink-900" aria-label="Tambah"><x-icon name="plus" class="size-4" /></button>
                                                </div>
                                                <span @class(['text-xs', 'font-semibold text-rose-600' => $item->quantity > $p->stock, 'text-slate-500' => $item->quantity <= $p->stock])>Stok {{ $p->stock }}</span>
                                            </form>
                                            <p class="text-lg font-bold text-ink-900">{{ \App\Models\Product::rupiah($item->subtotal) }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <a href="{{ route('products.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Lanjut belanja</a>
                    </div>

                    <aside class="lg:col-span-4">
                        <div class="card sticky top-44 p-6 shadow-soft">
                            <h2 class="text-lg font-semibold">Ringkasan Belanja</h2>
                            <dl class="mt-5 space-y-3 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Total item</dt><dd class="font-semibold">{{ $items->sum('quantity') }} unit</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Estimasi berat</dt><dd class="font-mono font-semibold">{{ number_format($weight, 1, ',', '.') }} kg</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Ongkos kirim</dt><dd class="text-slate-500">dihitung saat checkout</dd></div>
                                <div class="flex items-end justify-between border-t border-dashed border-slate-200 pt-4"><dt class="font-semibold text-ink-900">Subtotal</dt><dd class="text-2xl font-extrabold tracking-tight text-ink-900">{{ \App\Models\Product::rupiah($subtotal) }}</dd></div>
                            </dl>
                            @if ($hasStockIssue)
                                <button class="btn btn-primary btn-lg mt-6 w-full" disabled>Lanjut ke Checkout</button>
                            @else
                                <a href="{{ route('checkout') }}" class="btn btn-primary btn-lg mt-6 w-full">Lanjut ke Checkout <x-icon name="arrow-right" class="size-5" /></a>
                            @endif
                            <div class="mt-5 flex items-center gap-2 rounded-xl bg-emerald-50 p-3 text-xs font-medium text-emerald-800">
                                <x-icon name="truck" class="size-5" /> Gratis ongkir & instalasi untuk alamat Jabodetabek
                            </div>
                        </div>
                    </aside>
                </div>

                @if ($recommended->isNotEmpty())
                    <section class="mt-14">
                        <h2 class="text-xl font-bold">Sering dibeli bersamaan</h2>
                        <div class="mt-5 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                            @foreach ($recommended as $product)
                                @include('partials.product-card', ['product' => $product])
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif
        </div>
    </div>
@endsection
