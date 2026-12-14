@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    @php($user = auth()->user())
    <div class="bg-slate-50">
        <div class="container-page py-10">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <a href="{{ $mode === 'buy_now' ? url()->previous() : route('cart.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Kembali</a>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">Checkout</h1>
                </div>
                @include('partials.checkout-steps', ['current' => 2])
            </div>

            @if ($errors->has('items'))
                <div class="mt-6 flex gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200"><x-icon name="warning" class="size-5" /> {{ $errors->first('items') }}</div>
            @endif

            <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-12" @submit="submitting = true"
                x-data="checkout({
                    shippingUrl: @js(route('checkout.shipping')),
                    subtotal: {{ (float) $subtotal }},
                    mode: @js($mode),
                    courier: @js(old('courier', '')),
                    province: @js(old('province', $lastOrder?->province ?? '')),
                    city: @js(old('city', $lastOrder?->city ?? '')),
                })">
                @csrf
                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="space-y-6 lg:col-span-8">
                    {{-- 1. Alamat --}}
                    <section class="card p-6 sm:p-7">
                        <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-primary-600 font-mono text-sm text-white">1</span> Alamat pengiriman</h2>
                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="recipient_name" class="form-label">Nama penerima</label>
                                <input id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $lastOrder?->recipient_name ?? $user->name) }}" required autocomplete="name" class="form-input" @error('recipient_name') aria-invalid="true" @enderror>
                                @error('recipient_name') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="recipient_phone" class="form-label">Nomor HP</label>
                                <input id="recipient_phone" name="recipient_phone" type="tel" value="{{ old('recipient_phone', $lastOrder?->recipient_phone ?? $user->phone) }}" required autocomplete="tel" placeholder="081234567890" class="form-input" @error('recipient_phone') aria-invalid="true" @enderror>
                                @error('recipient_phone') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address" class="form-label">Alamat lengkap</label>
                                <textarea id="address" name="address" rows="3" required autocomplete="street-address" placeholder="Nama jalan, nomor gedung/rumah, RT/RW, kelurahan, kecamatan" class="form-input" @error('address') aria-invalid="true" @enderror>{{ old('address', $lastOrder?->address) }}</textarea>
                                @error('address') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="province" class="form-label">Provinsi</label>
                                <select id="province" name="province" x-model="province" required class="form-input" @error('province') aria-invalid="true" @enderror>
                                    <option value="">Pilih provinsi</option>
                                    @foreach ($provinces as $province)
                                        <option value="{{ $province }}">{{ $province }}</option>
                                    @endforeach
                                </select>
                                @error('province') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="city" class="form-label">Kota / Kabupaten</label>
                                <input id="city" name="city" x-model="city" @input="cityChanged()" required autocomplete="address-level2" placeholder="mis. Jakarta Selatan" class="form-input" @error('city') aria-invalid="true" @enderror>
                                @error('city') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="postal_code" class="form-label">Kode pos</label>
                                <input id="postal_code" name="postal_code" inputmode="numeric" maxlength="5" value="{{ old('postal_code', $lastOrder?->postal_code) }}" required autocomplete="postal-code" placeholder="12120" class="form-input" @error('postal_code') aria-invalid="true" @enderror>
                                @error('postal_code') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="notes" class="form-label">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                                <input id="notes" name="notes" value="{{ old('notes') }}" placeholder="mis. kirim jam kerja, lantai 3" class="form-input">
                            </div>
                        </div>
                    </section>

                    {{-- 2. Kurir --}}
                    <section class="card p-6 sm:p-7">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-primary-600 font-mono text-sm text-white">2</span> Jasa pengiriman</h2>
                            <p class="text-xs text-slate-500" x-show="zoneLabel" x-cloak>Zona <span class="font-semibold text-ink-900" x-text="zoneLabel"></span> · Berat <span class="font-mono font-semibold text-ink-900" x-text="weight + ' kg'"></span></p>
                        </div>

                        <div class="mt-6">
                            <div x-show="!province" class="flex items-center gap-3 rounded-2xl border-2 border-dashed border-slate-200 p-6 text-sm text-slate-500">
                                <x-icon name="map-pin" class="size-6" /> Pilih provinsi & kota tujuan untuk melihat pilihan kurir dan ongkos kirim.
                            </div>
                            <div x-show="province && loading" x-cloak class="grid gap-3 sm:grid-cols-2">
                                <template x-for="i in 4"><div class="h-24 animate-pulse rounded-2xl bg-slate-100"></div></template>
                            </div>
                            <p x-show="error" x-cloak class="form-error" x-text="error"></p>
                            <div x-show="province && !loading" x-cloak class="grid gap-3 sm:grid-cols-2">
                                <template x-for="q in quotes" :key="q.code">
                                    <label class="relative flex cursor-pointer gap-3 rounded-2xl p-4 ring-1 transition" :class="courier === q.code ? 'bg-primary-50/60 ring-2 ring-primary-600' : 'ring-slate-200 hover:ring-slate-400'">
                                        <input type="radio" name="courier" :value="q.code" x-model="courier" class="mt-1 size-4 accent-primary-600">
                                        <span class="flex-1">
                                            <span class="flex items-start justify-between gap-2">
                                                <span class="font-semibold text-ink-900"><span x-text="q.name"></span> <span class="font-normal text-slate-500" x-text="'· ' + q.service"></span></span>
                                                <span class="font-semibold whitespace-nowrap" :class="q.cost === 0 ? 'text-emerald-600' : 'text-ink-900'" x-text="q.cost === 0 ? 'GRATIS' : rupiah(q.cost)"></span>
                                            </span>
                                            <span class="mt-1 flex items-center gap-1.5 text-xs text-slate-500"><x-icon name="clock" class="size-3.5" /> <span x-text="'Estimasi ' + q.eta"></span></span>
                                            <span class="mt-1 block text-xs text-slate-500" x-text="q.note"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                            @error('courier') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </section>

                    {{-- 3. Pembayaran --}}
                    <section class="card p-6 sm:p-7">
                        <h2 class="flex items-center gap-3 text-lg font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-primary-600 font-mono text-sm text-white">3</span> Metode pembayaran</h2>
                        <div class="mt-6 space-y-6">
                            @foreach ($paymentMethods as $group => $methods)
                                <fieldset>
                                    <legend class="eyebrow mb-3 text-slate-500">{{ $group }}</legend>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        @foreach ($methods as $key => $method)
                                            <label class="flex cursor-pointer items-center gap-3 rounded-2xl p-4 ring-1 ring-slate-200 transition hover:ring-slate-400 has-[:checked]:bg-primary-50/60 has-[:checked]:ring-2 has-[:checked]:ring-primary-600">
                                                <input type="radio" name="payment_method" value="{{ $key }}" @checked(old('payment_method', 'bca_va') === $key) required class="size-4 accent-primary-600">
                                                <span class="grid h-9 w-14 shrink-0 place-items-center rounded-lg bg-white font-mono text-[11px] font-bold text-ink-900 ring-1 ring-slate-200">{{ $method['short'] }}</span>
                                                <span class="min-w-0">
                                                    <span class="block text-sm font-semibold text-ink-900">{{ $method['label'] }}</span>
                                                    <span class="block truncate text-xs text-slate-500">{{ $method['description'] ?? ($method['type'] === 'va' ? 'Konfirmasi otomatis' : 'Verifikasi manual 1×24 jam') }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                            @error('payment_method') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </section>
                </div>

                {{-- Ringkasan --}}
                <aside class="lg:col-span-4">
                    <div class="card sticky top-44 overflow-hidden shadow-soft">
                        <div class="border-b border-slate-100 p-6">
                            <h2 class="text-lg font-semibold">Ringkasan Pesanan</h2>
                            <ul class="mt-5 space-y-4">
                                @foreach ($items as $line)
                                    <li class="flex gap-3">
                                        <div class="relative shrink-0">
                                            @if ($line['product']->image_url)
                                                <img src="{{ $line['product']->image_url }}" alt="" class="size-14 rounded-xl object-cover ring-1 ring-slate-200">
                                            @else
                                                <div class="size-14 rounded-xl bg-slate-100 p-2"><x-rack-illustration :type="$line['product']->category" /></div>
                                            @endif
                                            <span class="absolute -top-2 -right-2 grid size-5 place-items-center rounded-full bg-ink-900 font-mono text-[10px] font-bold text-white">{{ $line['quantity'] }}</span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="line-clamp-2 text-sm font-medium text-ink-900">{{ $line['product']->name }}</p>
                                            <p class="mt-0.5 text-sm font-semibold">{{ \App\Models\Product::rupiah($line['product']->price * $line['quantity']) }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <dl class="space-y-3 p-6 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Subtotal produk</dt><dd class="font-semibold">{{ \App\Models\Product::rupiah($subtotal) }}</dd></div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Ongkos kirim</dt>
                                <dd class="font-semibold" :class="selected && shippingCost === 0 && 'text-emerald-600'" x-text="selected ? (shippingCost === 0 ? 'GRATIS' : rupiah(shippingCost)) : 'Pilih kurir'"></dd>
                            </div>
                            <div class="flex items-end justify-between border-t border-dashed border-slate-200 pt-4">
                                <dt class="font-semibold text-ink-900">Total bayar</dt>
                                <dd class="text-2xl font-extrabold tracking-tight text-ink-900" x-text="rupiah(total)">{{ \App\Models\Product::rupiah($subtotal) }}</dd>
                            </div>
                        </dl>
                        <div class="px-6 pb-6">
                            <button type="submit" class="btn btn-accent btn-lg w-full" :disabled="!selected || loading || submitting"><x-icon name="lock" class="size-5" /> <span x-text="submitting ? 'Memproses pesanan…' : 'Buat Pesanan'">Buat Pesanan</span></button>
                            <p class="mt-3 text-center text-xs text-slate-500">Dengan membuat pesanan, Anda menyetujui syarat & ketentuan BinusRack.</p>
                        </div>
                    </div>
                </aside>
            </form>
        </div>
    </div>
@endsection
