@php
    $wa = config('binusrack.company.whatsapp');
    $context = trim($__env->yieldContent('chat_context'));
    $topics = array_values(array_filter([
        $context ? ['label' => 'Tanya stok & detail produk ini', 'text' => "Halo BinusRack, saya ingin menanyakan ketersediaan & detail produk: {$context}."] : null,
        ['label' => 'Konsultasi ukuran rack', 'text' => 'Halo BinusRack, saya butuh rekomendasi ukuran rack untuk ruang server saya.'],
        ['label' => 'Minta penawaran proyek', 'text' => 'Halo BinusRack, saya ingin meminta penawaran harga untuk proyek.'],
        ['label' => 'Status pesanan saya', 'text' => 'Halo BinusRack, saya ingin menanyakan status pesanan dengan nomor: '],
    ]));
@endphp

<div x-data="{ open: false }" @keydown.escape.window="open = false" class="fixed right-4 bottom-4 z-40 sm:right-6 sm:bottom-6">
    <div x-cloak x-show="open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-3 opacity-0" x-transition:leave="transition duration-150" x-transition:leave-end="translate-y-3 opacity-0"
        class="absolute right-0 bottom-[4.5rem] w-[calc(100vw-2rem)] max-w-sm overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-slate-200" role="dialog" aria-label="Chat Customer Service">
        <div class="relative overflow-hidden bg-ink-900 px-5 py-4 text-white">
            <div class="bg-blueprint absolute inset-0"></div>
            <div class="relative flex items-center gap-3">
                <div class="relative">
                    <span class="grid size-11 place-items-center rounded-full bg-gradient-to-br from-accent-400 to-accent-600 font-bold text-ink-950">CS</span>
                    <span class="absolute right-0 bottom-0 size-3 rounded-full bg-emerald-400 ring-2 ring-ink-900"></span>
                </div>
                <div>
                    <p class="font-semibold">Customer Service BinusRack</p>
                    <p class="text-xs text-slate-300">Biasanya membalas dalam ±5 menit</p>
                </div>
            </div>
        </div>
        <div class="space-y-3 bg-slate-50 p-4">
            <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-white p-3 text-sm text-slate-700 shadow-soft">
                Halo! Ada yang bisa kami bantu? Pilih topik di bawah untuk langsung chat via WhatsApp.
            </div>
            <div class="space-y-2">
                @foreach ($topics as $topic)
                    <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($topic['text']) }}" target="_blank" rel="noopener"
                        class="group flex items-center justify-between rounded-xl bg-white px-4 py-3 text-sm font-semibold text-ink-900 ring-1 ring-slate-200 transition hover:ring-primary-400">
                        {{ $topic['label'] }} <x-icon name="arrow-up-right" class="size-4 text-slate-400 transition group-hover:text-primary-600" />
                    </a>
                @endforeach
            </div>
            <p class="pt-1 text-center text-xs text-slate-500">Lebih suka email? <a href="{{ route('contact') }}" class="link">Kirim pesan lewat formulir</a></p>
        </div>
    </div>

    <button type="button" @click="open = !open" :aria-expanded="open" aria-label="Chat Customer Service"
        class="group flex items-center gap-2 rounded-full bg-accent-400 py-2 pr-2 pl-2 text-ink-950 shadow-lg shadow-accent-700/30 ring-4 ring-white/70 transition hover:bg-accent-300 sm:pr-5">
        <span class="relative grid size-10 place-items-center rounded-full bg-ink-950 text-white">
            <x-icon name="chat" class="size-5" x-show="!open" />
            <x-icon name="x" class="size-5" x-show="open" x-cloak />
            <span x-show="!open" class="absolute -top-0.5 -right-0.5 size-3 rounded-full bg-emerald-400 ring-2 ring-accent-400"></span>
        </span>
        <span class="hidden text-sm font-bold sm:inline">Chat CS</span>
    </button>
</div>
