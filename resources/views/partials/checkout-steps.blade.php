{{-- Indikator langkah belanja. Variabel: $current (1–4) --}}
@php($steps = ['Keranjang', 'Pengiriman', 'Pembayaran', 'Selesai'])
<ol class="flex items-center gap-2 text-xs font-semibold sm:gap-3 sm:text-sm" aria-label="Langkah belanja">
    @foreach ($steps as $i => $label)
        @php($n = $i + 1)
        <li class="flex items-center gap-2 sm:gap-3" @if ($n === $current) aria-current="step" @endif>
            <span @class([
                'grid size-7 place-items-center rounded-full font-mono text-xs',
                'bg-emerald-500 text-white' => $n < $current,
                'bg-primary-600 text-white ring-4 ring-primary-100' => $n === $current,
                'bg-slate-200 text-slate-500' => $n > $current,
            ])>
                @if ($n < $current) <x-icon name="check" class="size-3.5" stroke="3" /> @else {{ $n }} @endif
            </span>
            <span @class(['hidden sm:inline', 'text-ink-900' => $n <= $current, 'text-slate-400' => $n > $current])>{{ $label }}</span>
            @unless ($loop->last)
                <span @class(['h-px w-6 sm:w-10', 'bg-emerald-400' => $n < $current, 'bg-slate-200' => $n >= $current])></span>
            @endunless
        </li>
    @endforeach
</ol>
