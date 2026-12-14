@extends('layouts.admin')

@section('title', 'Pesanan '.$order->order_number)

@section('content')
    @php
        $S = \App\Enums\OrderStatus::class;
        $R = fn ($v) => \App\Models\Product::rupiah($v);
        $proofIsPdf = $order->payment_proof && str_ends_with(strtolower($order->payment_proof), '.pdf');
    @endphp

    <a href="{{ route('admin.orders.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Semua pesanan</a>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="font-mono text-2xl font-bold text-ink-900">{{ $order->order_number }}</p>
            <p class="text-sm text-slate-500">{{ $order->created_at->translatedFormat('l, d F Y · H:i') }} · {{ $order->user->email }}</p>
        </div>
        <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            {{-- Panel aksi sesuai status --}}
            <section class="card overflow-hidden ring-2 ring-primary-200">
                <div class="flex items-center gap-2 bg-primary-50 px-6 py-3 text-sm font-semibold text-primary-900"><x-icon name="bolt" class="size-4" /> Tindakan berikutnya</div>
                <div class="p-6">
                    @switch($order->status)
                        @case($S::WaitingVerification)
                            <div class="grid gap-6 md:grid-cols-2">
                                <div>
                                    <p class="text-sm font-semibold text-ink-900">Bukti pembayaran</p>
                                    @if ($order->payment_proof)
                                        <a href="{{ route('orders.proof', $order) }}" target="_blank" class="mt-3 block overflow-hidden rounded-xl ring-1 ring-slate-200">
                                            @if ($proofIsPdf)
                                                <div class="flex items-center gap-3 p-4 text-sm"><x-icon name="document-text" class="size-8 text-rose-500" /> Buka PDF bukti pembayaran</div>
                                            @else
                                                <img src="{{ route('orders.proof', $order) }}" alt="Bukti pembayaran" class="max-h-72 w-full object-contain bg-slate-50">
                                            @endif
                                        </a>
                                    @else
                                        <p class="mt-2 text-sm text-slate-500">Data contoh (seeder), tidak ada file bukti.</p>
                                    @endif
                                    <p class="mt-3 text-sm text-slate-600">Tagihan: <span class="font-semibold">{{ $R($order->total) }}</span> via {{ $order->paymentMethod()['label'] }}</p>
                                </div>
                                <div class="space-y-3">
                                    <form method="POST" action="{{ route('admin.orders.verify', $order) }}">
                                        @csrf
                                        <button class="btn btn-primary w-full"><x-icon name="check-circle" class="size-5" /> Pembayaran Valid: Proses Pesanan</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="rounded-xl bg-slate-50 p-4">
                                        @csrf
                                        <label for="payment_note" class="form-label">Tolak bukti pembayaran</label>
                                        <input id="payment_note" name="payment_note" required placeholder="mis. Nominal tidak sesuai" class="form-input">
                                        @error('payment_note') <p class="form-error">{{ $message }}</p> @enderror
                                        <button class="btn btn-outline btn-sm mt-3 text-rose-600">Tolak & minta unggah ulang</button>
                                    </form>
                                </div>
                            </div>
                            @break

                        @case($S::PendingPayment)
                            <p class="text-sm text-slate-600">Menunggu pelanggan membayar sebelum <span class="font-semibold">{{ $order->payment_deadline?->translatedFormat('d M Y, H:i') }}</span>.</p>
                            <form method="POST" action="{{ route('admin.orders.verify', $order) }}" class="mt-4" onsubmit="return confirm('Tandai lunas tanpa bukti unggahan (mis. pembayaran sudah dicek di mutasi bank)?')">
                                @csrf
                                <button class="btn btn-outline btn-sm">Tandai lunas manual</button>
                            </form>
                            @break

                        @case($S::Processing)
                            <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="flex flex-wrap items-end gap-3">
                                @csrf
                                <div class="min-w-64 flex-1">
                                    <label for="tracking_number" class="form-label">Nomor resi {{ $order->courier_label }}</label>
                                    <input id="tracking_number" name="tracking_number" value="{{ old('tracking_number', $suggestedResi) }}" required class="form-input font-mono">
                                    <p class="form-hint">Terisi otomatis contoh resi, ganti dengan resi asli dari kurir.</p>
                                </div>
                                <button class="btn btn-primary mb-6"><x-icon name="truck" class="size-5" /> Kirim Pesanan</button>
                            </form>
                            @break

                        @case($S::Shipped)
                            <form method="POST" action="{{ route('admin.orders.track', $order) }}" class="grid gap-3 sm:grid-cols-3">
                                @csrf
                                <div>
                                    <label for="title" class="form-label">Update tracking</label>
                                    <select id="title" name="title" class="form-input">
                                        @foreach (['Dalam perjalanan', 'Tiba di hub transit', 'Tiba di kota tujuan', 'Dibawa kurir ke alamat tujuan', 'Pengiriman tertunda'] as $t)
                                            <option>{{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="location" class="form-label">Lokasi</label>
                                    <input id="location" name="location" placeholder="mis. Hub Cikarang" class="form-input">
                                </div>
                                <div>
                                    <label for="description" class="form-label">Keterangan</label>
                                    <input id="description" name="description" placeholder="opsional" class="form-input">
                                </div>
                                <div class="flex flex-wrap gap-2 sm:col-span-3">
                                    <button class="btn btn-dark btn-sm"><x-icon name="plus" class="size-4" /> Tambah Update</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.orders.deliver', $order) }}" class="mt-4 border-t border-slate-100 pt-4">
                                @csrf
                                <button class="btn btn-primary btn-sm"><x-icon name="check-circle" class="size-4" /> Tandai Sudah Diterima</button>
                            </form>
                            @break

                        @default
                            <p class="text-sm text-slate-600">{{ $order->status->description() }} Tidak ada tindakan lanjutan.</p>
                    @endswitch

                    @unless (in_array($order->status, [$S::Delivered, $S::Cancelled], true))
                        <details class="mt-6 border-t border-slate-100 pt-4">
                            <summary class="cursor-pointer text-sm font-medium text-rose-600">Batalkan pesanan</summary>
                            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="mt-3 flex flex-wrap gap-2" onsubmit="return confirm('Batalkan pesanan & kembalikan stok?')">
                                @csrf
                                <input name="reason" placeholder="Alasan pembatalan" aria-label="Alasan pembatalan" class="form-input max-w-sm">
                                <button class="btn btn-danger btn-sm">Batalkan</button>
                            </form>
                        </details>
                    @endunless
                </div>
            </section>

            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Progres & riwayat tracking</h2>
                <div class="mt-6">@include('partials.order-tracker', ['order' => $order])</div>
            </section>

            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-100 px-6 py-4 font-semibold">Produk</h2>
                <table class="table-admin">
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td><div class="flex items-center gap-3">@if ($item->image_url)<img src="{{ $item->image_url }}" alt="" class="size-12 rounded-lg object-cover">@endif<div><p class="font-medium text-ink-900">{{ $item->product_name }}</p><p class="font-mono text-xs text-slate-500">{{ $item->product_sku }}</p></div></div></td>
                                <td class="text-right whitespace-nowrap text-slate-600">{{ $item->quantity }} × {{ $R($item->price) }}</td>
                                <td class="text-right font-semibold whitespace-nowrap">{{ $R($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Ringkasan</h2>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ $R($order->subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Ongkir</dt><dd>{{ $R($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-dashed border-slate-200 pt-3 text-base font-bold"><dt>Total</dt><dd>{{ $R($order->total) }}</dd></div>
                    <div class="flex justify-between pt-2"><dt class="text-slate-500">Metode</dt><dd class="font-medium">{{ $order->paymentMethod()['label'] }}</dd></div>
                    @if ($order->payment_code)<div class="flex justify-between"><dt class="text-slate-500">Kode bayar</dt><dd class="font-mono text-xs">{{ $order->payment_code }}</dd></div>@endif
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibayar</dt><dd class="text-right">{{ $order->paid_at?->translatedFormat('d M Y, H:i') ?? 'Belum dibayar' }}@if ($order->wasPaidAutomatically())<span class="block text-xs text-emerald-700">Otomatis (simulasi gateway)</span>@endif</dd></div>
                </dl>
            </section>
            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Pelanggan & pengiriman</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Akun</dt><dd class="font-medium">{{ $order->user->name }} · {{ $order->user->phone }}</dd></div>
                    <div><dt class="text-slate-500">Penerima</dt><dd class="font-medium">{{ $order->recipient_name }} · {{ $order->recipient_phone }}</dd></div>
                    <div><dt class="text-slate-500">Alamat</dt><dd>{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</dd></div>
                    <div><dt class="text-slate-500">Kurir</dt><dd>{{ $order->courier_label }} · est. {{ $order->shipping_eta }} · {{ rtrim(rtrim(number_format((float) $order->total_weight, 1, ',', '.'), '0'), ',') }} kg</dd></div>
                    @if ($order->notes)<div><dt class="text-slate-500">Catatan</dt><dd>{{ $order->notes }}</dd></div>@endif
                </dl>
                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $order->recipient_phone)) }}?text={{ rawurlencode('Halo '.$order->recipient_name.', kami dari BinusRack terkait pesanan '.$order->order_number.'.') }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm mt-5 w-full"><x-icon name="chat" class="size-4" /> Hubungi via WhatsApp</a>
            </section>
        </aside>
    </div>
@endsection
