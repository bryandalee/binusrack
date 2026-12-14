@php($added = session('cart_added'))
<div aria-live="polite" class="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col items-end gap-3 sm:inset-x-auto sm:right-6 sm:top-[124px] sm:w-96">
    {{-- Toast dari JavaScript (tambah keranjang via AJAX) --}}
    <div x-data="{ items: [], push(item) { const id = Date.now() + Math.random(); this.items.push({ id, ...item }); setTimeout(() => this.items = this.items.filter((i) => i.id !== id), 5000); } }"
        @cart-added.window="push({ type: 'added', ...$event.detail })" @cart-error.window="push({ type: 'error', message: $event.detail })" class="contents">
        <template x-for="item in items" :key="item.id">
            <div x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-y-2 opacity-0" class="pointer-events-auto w-full overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-slate-200">
                <template x-if="item.type === 'added'">
                    <div>
                        <div class="flex items-center gap-2 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800">
                            <x-icon name="check-circle" class="size-5" /> Berhasil ditambahkan ke keranjang
                            <button type="button" @click="items = items.filter((i) => i.id !== item.id)" class="ml-auto rounded p-0.5 hover:bg-emerald-100" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
                        </div>
                        <div class="flex items-center gap-3 p-4">
                            <img :src="item.image" alt="" class="size-14 rounded-lg object-cover ring-1 ring-slate-200" x-show="item.image">
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-2 text-sm font-semibold text-ink-900" x-text="item.name"></p>
                                <p class="mt-0.5 text-xs text-slate-500" x-text="`${item.quantity} × ${item.price}`"></p>
                            </div>
                        </div>
                        <p x-show="item.note" x-text="item.note" class="mx-4 mb-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800"></p>
                        <div class="px-4 pb-4"><a href="{{ route('cart.index') }}" class="btn btn-primary btn-sm w-full">Lihat Keranjang</a></div>
                    </div>
                </template>
                <template x-if="item.type === 'error'">
                    <div class="flex items-start gap-3 p-4">
                        <x-icon name="x-circle" class="size-6 text-rose-600" />
                        <p class="flex-1 text-sm font-medium text-ink-900" x-text="item.message"></p>
                    </div>
                </template>
            </div>
        </template>
    </div>

    @if ($added)
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-[-8px] opacity-0" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
            class="pointer-events-auto w-full overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-slate-200">
            <div class="flex items-center gap-2 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800">
                <x-icon name="check-circle" class="size-5" /> Berhasil ditambahkan ke keranjang
                <button type="button" @click="show = false" class="ml-auto rounded p-0.5 hover:bg-emerald-100" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
            </div>
            <div class="flex items-center gap-3 p-4">
                @if ($added['image'])
                    <img src="{{ $added['image'] }}" alt="" class="size-14 rounded-lg object-cover ring-1 ring-slate-200">
                @endif
                <div class="min-w-0 flex-1">
                    <p class="line-clamp-2 text-sm font-semibold text-ink-900">{{ $added['name'] }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $added['quantity'] }} × {{ $added['price'] }}</p>
                </div>
            </div>
            @if (! empty($added['note']))
                <p class="mx-4 mb-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">{{ $added['note'] }}</p>
            @endif
            <div class="grid grid-cols-2 gap-2 px-4 pb-4">
                <button type="button" @click="show = false" class="btn btn-outline btn-sm">Lanjut Belanja</button>
                <a href="{{ route('cart.index') }}" class="btn btn-primary btn-sm">Lihat Keranjang</a>
            </div>
        </div>
    @endif

    @foreach (['success' => ['check-circle', 'text-emerald-600'], 'error' => ['x-circle', 'text-rose-600'], 'info' => ['info', 'text-primary-600']] as $type => [$icon, $color])
        @if (session($type))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition.opacity.duration.300ms
                class="pointer-events-auto flex w-full items-start gap-3 rounded-2xl bg-white p-4 shadow-lift ring-1 ring-slate-200">
                <x-icon :name="$icon" class="size-6 {{ $color }}" />
                <p class="flex-1 text-sm font-medium text-ink-900">{{ session($type) }}</p>
                <button type="button" @click="show = false" class="rounded p-0.5 text-slate-400 hover:text-slate-600" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
    @endforeach
</div>
