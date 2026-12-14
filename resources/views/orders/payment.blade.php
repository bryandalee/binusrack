@extends('layouts.app')

@section('title', 'Pembayaran '.$order->order_number)

@section('content')
    @php($method = $order->paymentMethod())
    <div class="bg-slate-50">
        <div class="container-page py-10">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-mono text-sm text-slate-500">{{ $order->order_number }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight">Pembayaran</h1>
                </div>
                @include('partials.checkout-steps', ['current' => 3])
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-7">
                    @if ($order->status === \App\Enums\OrderStatus::WaitingVerification)
                        <div class="card flex flex-col items-center p-10 text-center">
                            <span class="grid size-16 place-items-center rounded-2xl bg-sky-50 text-sky-600"><x-icon name="clock" class="size-8" /></span>
                            <h2 class="mt-5 text-xl font-semibold">Pembayaran sedang diverifikasi</h2>
                            <p class="mt-2 max-w-md text-slate-500">Bukti pembayaran Anda sudah kami terima. Tim finance akan memverifikasi maksimal 1×24 jam kerja.</p>
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-primary mt-6">Lihat Status Pesanan</a>
                        </div>
                    @else
                        {{-- Kartu tagihan --}}
                        <div class="overflow-hidden rounded-3xl bg-ink-900 text-white shadow-lift">
                            <div class="relative p-7">
                                <div class="bg-blueprint absolute inset-0"></div>
                                <div class="relative flex flex-wrap items-start justify-between gap-6">
                                    <div>
                                        <p class="text-sm text-slate-400">Total tagihan</p>
                                        <div class="mt-1 flex items-center gap-3" x-data="copy('{{ (int) $order->total }}')">
                                            <p class="text-4xl font-extrabold tracking-tight text-white">{{ \App\Models\Product::rupiah($order->total) }}</p>
                                            <button type="button" @click="copy" class="rounded-lg p-2 text-slate-400 hover:bg-white/10 hover:text-white" aria-label="Salin nominal"><x-icon name="copy" class="size-5" x-show="!copied" /><x-icon name="check" class="size-5 text-emerald-400" x-show="copied" x-cloak /></button>
                                        </div>
                                        <p class="mt-2 text-xs text-slate-400">Transfer tepat sesuai nominal agar mudah diverifikasi.</p>
                                    </div>
                                    <div x-data="countdown(@js($order->payment_deadline->toIso8601String()), { reloadOnEnd: {{ $order->isAwaitingPayment() ? 'true' : 'false' }} })" class="text-right">
                                        <p class="text-sm text-slate-400">Bayar sebelum</p>
                                        <div class="mt-1 flex gap-1.5 font-mono text-2xl font-semibold">
                                            <span class="rounded-lg bg-white/10 px-2 py-1" x-text="part('h')">--</span>:<span class="rounded-lg bg-white/10 px-2 py-1" x-text="part('m')">--</span>:<span class="rounded-lg bg-accent-400 px-2 py-1 text-ink-950" x-text="part('s')">--</span>
                                        </div>
                                        <p class="mt-2 text-xs text-slate-400">{{ $order->payment_deadline->translatedFormat('l, d F Y · H:i') }} WIB</p>
                                    </div>
                                </div>
                            </div>
                            @if ($order->payment_note)
                                <div class="flex gap-3 bg-rose-500/15 px-7 py-4 text-sm text-rose-100"><x-icon name="warning" class="size-5 text-rose-300" /> Bukti sebelumnya ditolak: {{ $order->payment_note }}</div>
                            @endif
                        </div>

                        {{-- Instruksi metode --}}
                        <div class="card p-6 sm:p-7">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-16 place-items-center rounded-lg bg-slate-50 font-mono text-xs font-bold ring-1 ring-slate-200">{{ $method['short'] }}</span>
                                <div>
                                    <p class="text-sm text-slate-500">Metode pembayaran</p>
                                    <p class="font-semibold text-ink-900">{{ $method['label'] }}</p>
                                </div>
                            </div>

                            @if ($method['type'] === 'va')
                                <div class="mt-6 rounded-2xl bg-primary-50 p-5 ring-1 ring-primary-200" x-data="copy('{{ $order->payment_code }}')">
                                    <p class="text-sm text-primary-800">Nomor Virtual Account</p>
                                    <div class="mt-1 flex items-center justify-between gap-3">
                                        <p class="font-mono text-2xl font-semibold tracking-wider text-ink-900 sm:text-3xl">{{ trim(chunk_split($order->payment_code, 4, ' ')) }}</p>
                                        <button type="button" @click="copy" class="btn btn-sm bg-white ring-1 ring-primary-200 hover:bg-primary-100"><span x-text="copied ? 'Tersalin!' : 'Salin'"></span></button>
                                    </div>
                                </div>
                            @elseif ($method['type'] === 'qris')
                                <div class="mt-6 flex flex-col items-center gap-5 rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-200 sm:flex-row">
                                    <div class="rounded-2xl bg-white p-3 shadow-soft ring-1 ring-slate-200"><x-fake-qr :seed="$order->payment_code" class="size-44" /></div>
                                    <div class="text-center sm:text-left">
                                        <p class="font-mono text-xs text-slate-500">NMID: ID{{ substr(md5($order->order_number), 0, 12) }}</p>
                                        <p class="mt-2 font-semibold text-ink-900">BINUSRACK SOLUSI INDONESIA</p>
                                        <p class="mt-1 text-sm text-slate-500">Pindai dengan GoPay, OVO, DANA, ShopeePay, LinkAja, atau m-Banking.</p>
                                        <p class="mt-3 inline-flex rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800 ring-1 ring-amber-200">Kode QR simulasi untuk demo tugas</p>
                                    </div>
                                </div>
                            @else
                                <div class="mt-6 grid gap-3 rounded-2xl bg-slate-50 p-5 ring-1 ring-slate-200 sm:grid-cols-3">
                                    <div><p class="text-xs text-slate-500">Bank</p><p class="font-semibold">{{ $method['bank'] }}</p></div>
                                    <div x-data="copy('{{ $method['account_number'] }}')"><p class="text-xs text-slate-500">No. rekening</p><button type="button" @click="copy" class="flex items-center gap-1.5 font-mono font-semibold hover:text-primary-700">{{ $method['account_number'] }} <x-icon name="copy" class="size-4 text-slate-400" /></button><span x-show="copied" x-cloak class="text-xs text-emerald-600">Tersalin</span></div>
                                    <div><p class="text-xs text-slate-500">Atas nama</p><p class="font-semibold">{{ $method['account_name'] }}</p></div>
                                </div>
                            @endif

                            <div class="mt-6" x-data="{ open: true }">
                                <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-sm font-semibold text-ink-900">Cara pembayaran <x-icon name="chevron-down" class="size-4 transition" ::class="open && 'rotate-180'" /></button>
                                <ol x-show="open" x-collapse class="mt-4 space-y-3">
                                    @foreach ($method['steps'] as $step)
                                        <li class="flex gap-3 text-sm text-slate-600"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-slate-100 font-mono text-xs font-semibold text-ink-900">{{ $loop->iteration }}</span>{{ $step }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>

                        @php($auto = $order->canSimulatePayment())

                        {{-- Simulasi payment gateway (VA & QRIS) --}}
                        @if ($auto)
                            <div class="card overflow-hidden ring-2 ring-emerald-200">
                                <div class="flex items-center gap-2 bg-emerald-50 px-6 py-3 text-sm font-semibold text-emerald-900"><x-icon name="bolt" class="size-4" /> Konfirmasi otomatis</div>
                                <div class="p-6 sm:p-7">
                                    <h2 class="font-semibold text-ink-900">Simulasikan pembayaran berhasil</h2>
                                    <p class="mt-1 text-sm text-slate-600">Di toko sungguhan, {{ $method['type'] === 'qris' ? 'penyedia QRIS' : 'bank' }} langsung memberi tahu sistem begitu dana masuk, lalu pesanan otomatis lunas tanpa unggah bukti. Proyek ini belum terhubung ke payment gateway asli, jadi tombol di bawah meniru pemberitahuan tersebut.</p>
                                    <form method="POST" action="{{ route('orders.payment.simulate', $order) }}" x-data="{ sending: false }" @submit="if (sending) { $event.preventDefault(); return } sending = true" class="mt-5 flex flex-wrap items-center gap-3">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-lg" :disabled="sending"><x-icon name="check-circle" class="size-5" /> <span x-text="sending ? 'Memproses pembayaran…' : 'Bayar Sekarang (Simulasi)'">Bayar Sekarang (Simulasi)</span></button>
                                        <span class="inline-flex rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800 ring-1 ring-amber-200">Mode demo, tidak ada uang yang ditarik</span>
                                    </form>
                                </div>
                            </div>
                        @endif

                        {{-- Upload bukti: wajib untuk transfer manual, cadangan untuk VA/QRIS --}}
                        @if ($auto)
                            <div class="card" x-data="{ open: @js($errors->has('proof')) }">
                                <button type="button" @click="open = !open" class="flex w-full items-center justify-between gap-3 p-6 text-left text-sm font-semibold text-ink-900 sm:px-7">
                                    Sudah bayar tapi status belum berubah? Unggah bukti pembayaran
                                    <x-icon name="chevron-down" class="size-4 shrink-0 transition" ::class="open && 'rotate-180'" />
                                </button>
                                <div x-show="open" x-collapse x-cloak>
                        @endif
                        <form method="POST" action="{{ route('orders.payment.store', $order) }}" enctype="multipart/form-data" class="{{ $auto ? 'border-t border-slate-100 p-6 sm:p-7' : 'card p-6 sm:p-7' }}"
                            x-data="filePreview({ maxBytes: {{ \App\Support\Input::uploadLimitKb() * 1024 }}, maxLabel: @js(\App\Support\Input::uploadLimitLabel()), shrink: true })" @submit="if (processing) { $event.preventDefault(); return } submitting = true">
                            @csrf
                            @if ($auto)
                                <p class="text-sm text-slate-600">Bukti akan dicek manual oleh tim finance (maks. 1×24 jam kerja).</p>
                            @else
                                <h2 class="font-semibold text-ink-900">Sudah bayar? Unggah bukti pembayaran</h2>
                            @endif
                            <p class="mt-1 text-sm text-slate-500">Format JPG, PNG, WEBP, atau PDF. Maksimal {{ \App\Support\Input::uploadLimitLabel() }}.</p>
                            <label for="proof" class="mt-5 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed p-8 text-center transition"
                                :class="dragging ? 'border-primary-500 bg-primary-50' : 'border-slate-300 hover:border-primary-400 hover:bg-slate-50'"
                                @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; $refs.input.files = $event.dataTransfer.files; pick({ target: $refs.input })">
                                <template x-if="previews.length"><img :src="previews[0].url" alt="Pratinjau bukti" class="mb-4 max-h-48 rounded-xl ring-1 ring-slate-200"></template>
                                <x-icon name="upload" class="size-8 text-slate-400" x-show="!previews.length" />
                                <p class="mt-3 text-sm font-semibold text-ink-900" x-text="fileName || 'Klik atau seret file ke sini'"></p>
                                <p class="text-xs text-slate-500" x-show="!fileName">Bukti transfer / tangkapan layar e-wallet</p>
                                <input id="proof" x-ref="input" type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required class="sr-only" @change="pick($event)">
                            </label>
                            <p class="mt-2 text-sm text-slate-500" x-show="processing" x-cloak>Memperkecil foto…</p>
                            <p class="mt-2 text-sm font-medium text-emerald-700" x-show="notice" x-text="notice" x-cloak></p>
                            <p class="form-error" x-show="error" x-text="error" x-cloak></p>
                            @error('proof') <p class="form-error" x-show="!error">{{ $message }}</p> @enderror
                            <button type="submit" class="btn {{ $auto ? 'btn-outline' : 'btn-primary btn-lg' }} mt-5 w-full sm:w-auto" :disabled="submitting || processing"><x-icon name="paper-airplane" class="size-5" /> <span x-text="submitting ? 'Mengunggah…' : 'Kirim Bukti Pembayaran'">Kirim Bukti Pembayaran</span></button>
                        </form>
                        @if ($auto)
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?')" class="text-center">
                            @csrf
                            <button class="text-sm font-medium text-slate-500 underline-offset-4 hover:text-rose-600 hover:underline">Batalkan pesanan</button>
                        </form>
                    @endif
                </div>

                {{-- Ringkasan pesanan --}}
                <aside class="lg:col-span-5">
                    <div class="card sticky top-44 p-6">
                        <div class="flex items-center justify-between">
                            <h2 class="font-semibold">Detail pesanan</h2>
                            <x-status-badge :status="$order->status" />
                        </div>
                        <ul class="mt-5 space-y-3">
                            @foreach ($order->items as $item)
                                <li class="flex gap-3 text-sm">
                                    @if ($item->image_url)<img src="{{ $item->image_url }}" alt="" class="size-12 rounded-lg object-cover ring-1 ring-slate-200">@endif
                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-1 font-medium text-ink-900">{{ $item->product_name }}</p>
                                        <p class="text-slate-500">{{ $item->quantity }} × {{ \App\Models\Product::rupiah($item->price) }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="mt-5 space-y-2 border-t border-dashed border-slate-200 pt-4 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ \App\Models\Product::rupiah($order->subtotal) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Ongkir ({{ $order->courier_label }})</dt><dd>{{ (float) $order->shipping_cost === 0.0 ? 'GRATIS' : \App\Models\Product::rupiah($order->shipping_cost) }}</dd></div>
                            <div class="flex justify-between pt-2 text-base font-bold text-ink-900"><dt>Total</dt><dd>{{ \App\Models\Product::rupiah($order->total) }}</dd></div>
                        </dl>
                        <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm">
                            <p class="font-semibold text-ink-900">{{ $order->recipient_name }} · {{ $order->recipient_phone }}</p>
                            <p class="mt-1 text-slate-600">{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
