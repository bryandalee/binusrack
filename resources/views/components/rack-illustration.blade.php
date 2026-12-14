@props(['type' => 'close-rack'])
{{-- Ilustrasi cadangan bila produk belum punya foto (mis. produk baru dari admin). --}}
<svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi {{ str_replace('-', ' ', $type) }}" {{ $attributes->merge(['class' => 'h-full w-full']) }}>
    <defs>
        <linearGradient id="rk-body-{{ $type }}" x1="0" x2="1">
            <stop offset="0" stop-color="#1a3148" /><stop offset="1" stop-color="#0a1622" />
        </linearGradient>
    </defs>
    @switch($type)
        @case('wallmount-rack')
            <rect x="35" y="55" width="130" height="90" rx="8" fill="url(#rk-body-{{ $type }})" />
            <rect x="45" y="65" width="110" height="70" rx="4" fill="#5fb1ef" opacity=".18" stroke="#93cdf6" stroke-opacity=".4" />
            @foreach ([72, 88, 104, 120] as $y)
                <rect x="55" y="{{ $y }}" width="90" height="10" rx="2" fill="{{ $loop->index === 1 ? '#f5940a' : '#1c8ad9' }}" opacity=".85" />
                <circle cx="62" cy="{{ $y + 5 }}" r="1.8" fill="#bfe1fa" />
            @endforeach
            <rect x="150" y="90" width="4" height="20" rx="2" fill="#94a3b8" />
            @break
        @case('open-rack')
            <rect x="55" y="20" width="10" height="160" rx="2" fill="#1a3148" />
            <rect x="135" y="20" width="10" height="160" rx="2" fill="#1a3148" />
            <rect x="45" y="174" width="110" height="8" rx="2" fill="#0a1622" />
            @foreach ([36, 58, 80, 102, 124, 146] as $y)
                <rect x="65" y="{{ $y }}" width="70" height="14" rx="2" fill="{{ $loop->index % 3 === 1 ? '#f5940a' : '#1c8ad9' }}" opacity="{{ $loop->index % 2 ? '.55' : '.9' }}" />
            @endforeach
            @break
        @case('smart-pdu')
            <rect x="85" y="15" width="30" height="170" rx="6" fill="url(#rk-body-{{ $type }})" />
            <rect x="90" y="24" width="20" height="12" rx="2" fill="#5fb1ef" />
            @foreach (range(0, 9) as $i)
                <rect x="92" y="{{ 46 + $i * 13 }}" width="16" height="9" rx="2" fill="#e2e8f0" />
                <circle cx="100" cy="{{ 50.5 + $i * 13 }}" r="1.6" fill="#0a1622" />
            @endforeach
            @break
        @case('aisle-containment')
            <rect x="20" y="40" width="160" height="10" rx="3" fill="#93cdf6" opacity=".7" />
            @foreach ([25, 52, 79] as $x)
                <rect x="{{ $x }}" y="55" width="22" height="110" rx="3" fill="url(#rk-body-{{ $type }})" />
                <rect x="{{ $x + 128 - 25 }}" y="55" width="22" height="110" rx="3" fill="url(#rk-body-{{ $type }})" />
            @endforeach
            <rect x="105" y="55" width="0" height="0" />
            <path d="M101 160 V70 M95 80 l6-10 6 10" stroke="#1c8ad9" stroke-width="3" fill="none" stroke-linecap="round" />
            @break
        @case('accessories')
            @foreach ([60, 90, 120] as $y)
                <rect x="30" y="{{ $y }}" width="140" height="20" rx="3" fill="url(#rk-body-{{ $type }})" />
                @foreach (range(0, 7) as $i)
                    <rect x="{{ 48 + $i * 14 }}" y="{{ $y + 6 }}" width="9" height="8" rx="1.5" fill="{{ $loop->parent->index === 1 ? '#f5940a' : '#5fb1ef' }}" />
                @endforeach
            @endforeach
            @break
        @default
            <rect x="50" y="15" width="100" height="170" rx="8" fill="url(#rk-body-{{ $type }})" />
            @foreach (range(0, 7) as $i)
                <rect x="60" y="{{ 26 + $i * 19 }}" width="80" height="14" rx="2" fill="{{ $i === 2 ? '#f5940a' : ($i % 2 ? '#2a4560' : '#1c8ad9') }}" opacity=".9" />
                <circle cx="67" cy="{{ 33 + $i * 19 }}" r="1.8" fill="#bfe1fa" />
            @endforeach
    @endswitch
</svg>
