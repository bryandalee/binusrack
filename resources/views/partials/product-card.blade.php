{{-- Kartu produk. Variabel: $product --}}
<article class="group relative flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/80 transition duration-300 hover:-translate-y-1 hover:shadow-lift hover:ring-slate-300">
    <a href="{{ route('products.show', $product) }}" class="relative block aspect-square overflow-hidden bg-slate-100">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="grid size-full place-items-center p-10"><x-rack-illustration :type="$product->category" /></div>
        @endif

        <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
            @if ($product->is_featured)
                <span class="chip bg-accent-400 text-ink-950 shadow-sm"><x-icon name="star" class="size-3.5" stroke="2" /> Terlaris</span>
            @endif
            @if (! $product->in_stock)
                <span class="chip bg-ink-900/90 text-white">Stok habis</span>
            @elseif ($product->stock < 5)
                <span class="chip bg-rose-600 text-white">Sisa {{ $product->stock }}</span>
            @endif
        </div>
        @if ($product->height)
            <span class="absolute right-3 bottom-3 rounded-md bg-ink-950/80 px-2 py-1 font-mono text-[11px] font-semibold text-white backdrop-blur">{{ $product->height }}</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <p class="font-mono text-[11px] font-medium tracking-wider text-primary-600 uppercase">{{ $product->category_label }}</p>
        <h3 class="mt-1.5 line-clamp-2 text-[15px] leading-snug font-semibold text-ink-900">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0 hover:text-primary-700">{{ $product->name }}</a>
        </h3>
        @if ($product->footprint || ($product->load_capacity && $product->load_capacity !== '-'))
            <p class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500">
                @if ($product->footprint)
                    <span class="flex items-center gap-1"><x-icon name="cube" class="size-3.5" /> {{ $product->footprint }}</span>
                @endif
                @if ($product->load_capacity && $product->load_capacity !== '-')
                    <span class="flex items-center gap-1"><x-icon name="scale" class="size-3.5" /> {{ $product->load_capacity }}</span>
                @endif
            </p>
        @endif

        <div class="mt-auto flex items-end justify-between gap-3 pt-4">
            <div>
                <p class="text-lg font-bold tracking-tight text-ink-900">{{ $product->formatted_price }}</p>
                <p @class(['mt-0.5 flex items-center gap-1.5 text-xs font-medium', 'text-emerald-700' => $product->in_stock, 'text-slate-400' => ! $product->in_stock])>
                    <span @class(['size-1.5 rounded-full', 'bg-emerald-500 animate-blink' => $product->in_stock, 'bg-slate-300' => ! $product->in_stock])></span>
                    {{ $product->in_stock ? 'Ready stock' : 'Inden' }}
                </p>
            </div>
            @if ($product->in_stock)
                <form method="POST" action="{{ route('cart.store') }}" data-cart-form class="relative z-10">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="grid size-10 place-items-center rounded-xl bg-ink-900 text-white transition hover:bg-primary-600" aria-label="Tambah {{ $product->name }} ke keranjang" title="Tambah ke keranjang">
                        <x-icon name="plus" class="size-5" stroke="2" />
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>
