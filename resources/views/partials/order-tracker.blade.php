{{-- Progress tracker 5 langkah + timeline. Variabel: $order --}}
@php
    $step = $order->status->step();
    $cancelled = $order->status === \App\Enums\OrderStatus::Cancelled;
@endphp

@if ($cancelled)
    <div class="flex items-center gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200">
        <x-icon name="x-circle" class="size-6 text-rose-500" /> Pesanan ini dibatalkan{{ $order->cancelled_at ? ' pada '.$order->cancelled_at->translatedFormat('d M Y, H:i') : '' }}.
    </div>
@else
    @php($progress = max(0, ($step - 1) / 4 * 100))
    <ol class="relative grid grid-cols-5" aria-label="Progres pesanan" data-tracker data-step="{{ $step }}">
        <div class="absolute top-5 right-[10%] left-[10%] h-1 rounded-full bg-slate-200" aria-hidden="true">
            <div data-tracker-fill class="h-full rounded-full bg-gradient-to-r from-primary-500 to-emerald-500" style="width: {{ $progress }}%"></div>
            @if ($step >= 2)
                {{-- Truk "berjalan" di garis progres sampai ke status saat ini --}}
                <div data-tracker-truck class="absolute -top-3.5 -ml-[58px] hidden h-8 w-8 place-items-center rounded-full bg-ink-900 text-white shadow-lg ring-4 ring-white sm:grid" style="left: {{ $progress }}%">
                    <x-icon name="truck" class="size-4" />
                </div>
            @endif
        </div>
        @foreach (\App\Enums\OrderStatus::trackerSteps() as $n => $s)
            <li class="relative flex flex-col items-center text-center" @if ($n === $step) aria-current="step" @endif>
                <span data-tracker-dot @class([
                    'relative z-10 grid size-11 place-items-center rounded-full ring-4 ring-white',
                    'bg-emerald-500 text-white' => $n < $step || ($n === 5 && $step === 5),
                    'bg-primary-600 text-white shadow-lg shadow-primary-600/30' => $n === $step && $step < 5,
                    'bg-slate-200 text-slate-400' => $n > $step,
                ])>
                    <x-icon :name="$s['icon']" class="size-5" />
                </span>
                <span @class(['mt-2 text-[11px] font-semibold sm:text-xs', 'text-ink-900' => $n <= $step, 'text-slate-400' => $n > $step])>{{ $s['label'] }}</span>
            </li>
        @endforeach
    </ol>
@endif

@if ($order->trackings->isNotEmpty())
    <ol class="mt-8 space-y-0">
        @foreach ($order->trackings as $t)
            <li class="relative flex gap-4 pb-6 last:pb-0">
                @unless ($loop->last)<span class="absolute top-4 left-[7px] h-full w-px bg-slate-200" aria-hidden="true"></span>@endunless
                <span @class(['relative mt-1 size-[15px] shrink-0 rounded-full ring-4', 'bg-primary-600 ring-primary-100' => $loop->first, 'bg-slate-300 ring-white' => ! $loop->first])></span>
                <div class="flex-1">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <p @class(['font-semibold', 'text-ink-900' => $loop->first, 'text-slate-600' => ! $loop->first])>{{ $t->title }}</p>
                        <time class="font-mono text-xs text-slate-500" datetime="{{ $t->happened_at->toIso8601String() }}">{{ $t->happened_at->translatedFormat('d M Y · H:i') }}</time>
                    </div>
                    @if ($t->description)<p class="mt-0.5 text-sm text-slate-500">{{ $t->description }}</p>@endif
                    @if ($t->location)<p class="mt-1 flex items-center gap-1 text-xs text-slate-400"><x-icon name="map-pin" class="size-3.5" /> {{ $t->location }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
