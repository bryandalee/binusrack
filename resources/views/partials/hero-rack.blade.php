{{--
    Ilustrasi rack untuk hero beranda. Dianimasikan GSAP (resources/js/animations.js):
    rangka tergambar, perangkat masuk satu per satu, LED menyala, kipas berputar,
    dan partikel udara panas/dingin digambar di <canvas>. Tanpa JS tetap tampil utuh.
--}}
@php
    $uh = 406 / 24;
    $top = 130;
    $W = 224;
    $stack = [
        ['patch', 1], ['cable', 1], ['switch', 1], ['switch', 1], ['cable', 1], ['firewall', 1], ['gap', 1],
        ['server', 1], ['server', 1], ['server', 1], ['server', 2], ['server', 2], ['storage', 3], ['gap', 1],
        ['kvm', 1], ['ups', 2], ['battery', 2], ['gap', 1],
    ];
    $cursor = 0;
    $f = fn ($n) => round($n, 2);
@endphp

<svg viewBox="-60 0 540 600" class="block h-auto w-full overflow-visible" role="img" aria-label="Ilustrasi close rack 42U BinusRack berisi server, switch, storage, dan UPS">
    <defs>
        <radialGradient id="rkGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0" stop-color="#1c8ad9" stop-opacity=".32" />
            <stop offset="1" stop-color="#1c8ad9" stop-opacity="0" />
        </radialGradient>
        <linearGradient id="rkFront" x1="0" x2="0" y1="0" y2="1">
            <stop offset="0" stop-color="#16263a" /><stop offset="1" stop-color="#0b141d" />
        </linearGradient>
        <linearGradient id="rkSide" x1="0" x2="1">
            <stop offset="0" stop-color="#0c1824" /><stop offset="1" stop-color="#060c12" />
        </linearGradient>
        <linearGradient id="rkTop" x1="0" x2="1">
            <stop offset="0" stop-color="#1f3449" /><stop offset="1" stop-color="#132435" />
        </linearGradient>
        <linearGradient id="rkDev" x1="0" x2="0" y1="0" y2="1">
            <stop offset="0" stop-color="#1f3044" /><stop offset="1" stop-color="#162434" />
        </linearGradient>
        <linearGradient id="rkLcd" x1="0" x2="0" y1="0" y2="1">
            <stop offset="0" stop-color="#1d8fa9" /><stop offset="1" stop-color="#0f5c6f" />
        </linearGradient>
        <linearGradient id="rkSheen" x1="0" x2="1">
            <stop offset="0" stop-color="#fff" stop-opacity="0" />
            <stop offset=".5" stop-color="#fff" stop-opacity=".16" />
            <stop offset="1" stop-color="#fff" stop-opacity="0" />
        </linearGradient>
        <radialGradient id="rkCold" cx="50%" cy="50%" r="50%">
            <stop offset="0" stop-color="#5fb1ef" stop-opacity=".45" />
            <stop offset="1" stop-color="#5fb1ef" stop-opacity="0" />
        </radialGradient>
        <pattern id="rkHoles" width="7" height="7" patternUnits="userSpaceOnUse">
            <circle cx="3.5" cy="3.5" r="1.3" fill="#5fb1ef" fill-opacity=".35" />
        </pattern>
        <clipPath id="rkClip"><rect x="72" y="120" width="256" height="426" rx="5" /></clipPath>
    </defs>

    <ellipse cx="215" cy="330" rx="250" ry="270" fill="url(#rkGlow)" />

    {{-- Garis dimensi ala blueprint --}}
    <g class="rk-dim" stroke="#4d6a88" stroke-width="1" fill="none">
        <path class="rk-draw" d="M48 118 V548" />
        <path class="rk-draw" d="M40 118 H56 M40 548 H56" />
        <text x="34" y="333" transform="rotate(-90 34 333)" text-anchor="middle" fill="#6f8aa6" stroke="none" font-family="JetBrains Mono, monospace" font-size="10">42U · 2.000 mm</text>
    </g>

    <g class="rk-body">
        {{-- Ubin lantai perforated (cold aisle) --}}
        <ellipse class="rk-cold" cx="200" cy="574" rx="170" ry="22" fill="url(#rkCold)" />
        <polygon points="60,553 340,553 372,594 28,594" fill="#0e1d2c" stroke="#24405c" stroke-width="1" />
        <polygon points="60,553 340,553 372,594 28,594" fill="url(#rkHoles)" />

        {{-- Sisi & atap (perspektif) --}}
        <polygon points="330,118 360,100 360,530 330,548" fill="url(#rkSide)" />
        <polygon points="70,118 100,100 360,100 330,118" fill="url(#rkTop)" />
        @foreach ([165, 265] as $cx)
            <g transform="translate({{ $cx }} 109) scale(1 0.3)">
                <circle r="26" fill="#08111a" stroke="#2a4560" stroke-width="2" />
                <g class="rk-fan">
                    @for ($b = 0; $b < 5; $b++)
                        <path d="M0 0 C 6 -6, 18 -8, 22 -2 C 14 2, 6 4, 0 0Z" fill="#3a5876" transform="rotate({{ $b * 72 }})" />
                    @endfor
                </g>
                <circle r="5" fill="#2a4560" />
            </g>
        @endforeach

        {{-- Rangka depan --}}
        <rect x="70" y="118" width="260" height="430" rx="6" fill="url(#rkFront)" />
        <rect class="rk-draw" x="70" y="118" width="260" height="430" rx="6" fill="none" stroke="#3a5a7a" stroke-width="1.5" />

        {{-- Rel 19" + penanda U --}}
        <rect x="80" y="128" width="12" height="410" fill="#14212f" />
        <rect x="308" y="128" width="12" height="410" fill="#14212f" />
        @for ($i = 0; $i <= 24; $i++)
            @php $ty = $f($top + $i * $uh); @endphp
            <line class="rk-tick" x1="80" x2="86" y1="{{ $ty }}" y2="{{ $ty }}" stroke="#3d5875" stroke-width="1" />
            <line class="rk-tick" x1="314" x2="320" y1="{{ $ty }}" y2="{{ $ty }}" stroke="#3d5875" stroke-width="1" />
        @endfor

        {{-- Perangkat --}}
        @foreach ($stack as [$type, $u])
            @php
                $y = $f($top + $cursor * $uh + 0.6);
                $h = $f($u * $uh - 1.2);
                $cursor += $u;
            @endphp
            @continue($type === 'gap')
            <g class="rk-dev" transform="translate(88 {{ $y }})">
                <rect width="{{ $W }}" height="{{ $h }}" rx="1.5" fill="url(#rkDev)" stroke="#2c4360" stroke-width=".7" />
                <rect width="5" height="{{ $h }}" fill="#243a52" /><rect x="{{ $W - 5 }}" width="5" height="{{ $h }}" fill="#243a52" />
                @switch($type)
                    @case('patch')
                        <rect x="12" y="1.8" width="200" height="2.4" fill="#dfe6ee" opacity=".75" />
                        @for ($i = 0; $i < 24; $i++)
                            <rect x="{{ $f(14 + $i * 8.3 + intdiv($i, 6) * 1.5) }}" y="{{ $f($h * 0.42) }}" width="6" height="5.5" rx=".6" fill="#c9d3dd" />
                            <rect x="{{ $f(15 + $i * 8.3 + intdiv($i, 6) * 1.5) }}" y="{{ $f($h * 0.42 + 1) }}" width="4" height="3.5" fill="#0b1520" />
                        @endfor
                        @break
                    @case('cable')
                        @for ($k = 0; $k < 5; $k++)
                            @php $cx = 24 + $k * 44; @endphp
                            <path d="M{{ $cx - 7 }} 2 V{{ $f($h - 5) }} Q{{ $cx - 7 }} {{ $f($h - 2) }} {{ $cx - 4 }} {{ $f($h - 2) }} H{{ $cx + 4 }} Q{{ $cx + 7 }} {{ $f($h - 2) }} {{ $cx + 7 }} {{ $f($h - 5) }} V2" fill="none" stroke="#3b5470" stroke-width="1.6" />
                        @endfor
                        @break
                    @case('switch')
                        @for ($i = 0; $i < 24; $i++)
                            <rect x="{{ $f(16 + $i * 7.2) }}" y="{{ $f($h * 0.3) }}" width="5.2" height="4" fill="#08111a" stroke="#4a6079" stroke-width=".4" />
                            <rect x="{{ $f(16 + $i * 7.2) }}" y="{{ $f($h * 0.62) }}" width="5.2" height="4" fill="#08111a" stroke="#4a6079" stroke-width=".4" />
                            @if ($i % 2 === 0)
                                <circle class="rk-led act" cx="{{ $f(18.6 + $i * 7.2) }}" cy="2.6" r=".95" fill="{{ $i % 6 === 4 ? '#f5a524' : '#37d67a' }}" />
                            @endif
                        @endfor
                        <rect x="194" y="{{ $f($h * 0.3) }}" width="8" height="4" fill="#08111a" stroke="#7d8a99" stroke-width=".4" />
                        <rect x="194" y="{{ $f($h * 0.62) }}" width="8" height="4" fill="#08111a" stroke="#7d8a99" stroke-width=".4" />
                        <rect x="205" y="{{ $f($h * 0.3) }}" width="8" height="4" fill="#08111a" stroke="#7d8a99" stroke-width=".4" />
                        @break
                    @case('firewall')
                        <text x="12" y="{{ $f($h * 0.72) }}" font-family="JetBrains Mono, monospace" font-size="7" font-weight="700" fill="#8fc4ff">FW</text>
                        @for ($i = 0; $i < 8; $i++)
                            <rect x="{{ 40 + $i * 9 }}" y="{{ $f($h * 0.3) }}" width="6.5" height="6" fill="#08111a" stroke="#4a6079" stroke-width=".4" />
                        @endfor
                        <circle class="rk-led act" cx="196" cy="{{ $f($h / 2) }}" r="1.3" fill="#3aa0ff" />
                        <circle class="rk-led" cx="204" cy="{{ $f($h / 2) }}" r="1.3" fill="#37d67a" />
                        @break
                    @case('server')
                        @for ($k = 0; $k < 7; $k++)
                            <line x1="{{ 10 + $k * 3 }}" x2="{{ 10 + $k * 3 }}" y1="2.5" y2="{{ $f($h - 2.5) }}" stroke="#0a1119" stroke-width="1.4" />
                        @endfor
                        @for ($r = 0; $r < $u; $r++)
                            @for ($i = 0; $i < 8; $i++)
                                @php $by = $f(2 + $r * ($h - 3) / $u); $bh = $f(($h - 3) / $u - 1.5); @endphp
                                <rect x="{{ 36 + $i * 19.5 }}" y="{{ $by }}" width="17" height="{{ $bh }}" rx=".8" fill="#24384e" stroke="#30486a" stroke-width=".4" />
                                <circle class="rk-led act" cx="{{ 50 + $i * 19.5 }}" cy="{{ $f($by + 2.4) }}" r=".9" fill="#37d67a" />
                            @endfor
                        @endfor
                        <circle class="rk-led" cx="200" cy="{{ $f($h / 2) }}" r="1.5" fill="#3aa0ff" />
                        <circle cx="210" cy="{{ $f($h / 2) }}" r="2.4" fill="none" stroke="#7d8a99" stroke-width=".7" />
                        @break
                    @case('storage')
                        @for ($r = 0; $r < 3; $r++)
                            @for ($i = 0; $i < 4; $i++)
                                @php $by = $f(3 + $r * ($h - 4) / 3); $bh = $f(($h - 4) / 3 - 2); @endphp
                                <rect x="{{ 14 + $i * 44 }}" y="{{ $by }}" width="40" height="{{ $bh }}" rx="1" fill="#24384e" stroke="#30486a" stroke-width=".4" />
                                <line x1="{{ 18 + $i * 44 }}" x2="{{ 42 + $i * 44 }}" y1="{{ $f($by + $bh - 2.5) }}" y2="{{ $f($by + $bh - 2.5) }}" stroke="#4a6079" stroke-width="1" />
                                <circle class="rk-led act" cx="{{ 49 + $i * 44 }}" cy="{{ $f($by + 3) }}" r="1" fill="{{ ($r + $i) % 5 === 3 ? '#f5a524' : '#37d67a' }}" />
                            @endfor
                        @endfor
                        <text x="192" y="{{ $f($h / 2 + 3) }}" font-family="JetBrains Mono, monospace" font-size="8" font-weight="700" fill="#9fb0c2">NAS</text>
                        @break
                    @case('kvm')
                        <rect x="8" y="2" width="4" height="{{ $f($h - 4) }}" rx="1.5" fill="#3b5470" /><rect x="212" y="2" width="4" height="{{ $f($h - 4) }}" rx="1.5" fill="#3b5470" />
                        <text x="112" y="{{ $f($h * 0.7) }}" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="6.5" fill="#9fb0c2">KVM CONSOLE</text>
                        @break
                    @case('ups')
                        @for ($k = 0; $k < 14; $k++)
                            <line x1="{{ 10 + $k * 4 }}" x2="{{ 10 + $k * 4 }}" y1="3" y2="{{ $f($h - 3) }}" stroke="#0a1119" stroke-width="1.6" />
                        @endfor
                        <rect x="80" y="3" width="64" height="{{ $f($h - 6) }}" rx="2" fill="url(#rkLcd)" />
                        <text class="rk-lcd-text" x="112" y="{{ $f($h * 0.46) }}" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="7" font-weight="700" fill="#d4fbff">ONLINE</text>
                        <text class="rk-temp" x="112" y="{{ $f($h * 0.82) }}" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="6" fill="#bff3ff">24,1°C</text>
                        <circle cx="160" cy="{{ $f($h / 2) }}" r="2.6" fill="#d94d4d" /><circle cx="170" cy="{{ $f($h / 2) }}" r="2.6" fill="#3b5470" /><circle cx="180" cy="{{ $f($h / 2) }}" r="2.6" fill="#3b5470" />
                        <circle class="rk-led" cx="204" cy="{{ $f($h / 2) }}" r="1.4" fill="#37d67a" />
                        @break
                    @case('battery')
                        @for ($k = 0; $k < 40; $k++)
                            <line x1="{{ 12 + $k * 4.5 }}" x2="{{ 12 + $k * 4.5 }}" y1="4" y2="{{ $f($h - 4) }}" stroke="#0a1119" stroke-width="1.6" />
                        @endfor
                        <circle class="rk-led" cx="204" cy="{{ $f($h / 2) }}" r="1.4" fill="#37d67a" />
                        @break
                @endswitch
            </g>
        @endforeach

        {{-- Plinth & roda --}}
        <rect x="74" y="548" width="252" height="8" fill="#08111a" />
        <circle cx="92" cy="560" r="5" fill="#0b151f" stroke="#24405c" /><circle cx="308" cy="560" r="5" fill="#0b151f" stroke="#24405c" />

        {{-- Kilau kaca yang menyapu --}}
        <g clip-path="url(#rkClip)">
            <rect class="rk-sheen" x="20" y="90" width="70" height="500" fill="url(#rkSheen)" transform="skewX(-18)" />
        </g>
    </g>

    {{-- Callout spesifikasi --}}
    @foreach ([
        ['M330 178 L370 152 H472', [330, 178], [374, 134, 98], '42U · 600×1000'],
        ['M360 340 L392 364 H472', [360, 340], [376, 346, 96], 'Beban 1.000 kg'],
        ['M72 470 L38 492 H-54', [72, 470], [-54, 474, 92], 'Airflow > 75%'],
    ] as [$path, $dot, $box, $label])
        <path class="rk-callout-line" d="{{ $path }}" fill="none" stroke="#f9a532" stroke-width="1" stroke-opacity=".8" />
        <circle class="rk-ping" cx="{{ $dot[0] }}" cy="{{ $dot[1] }}" r="6" fill="none" stroke="#f9a532" stroke-opacity=".6" />
        <circle cx="{{ $dot[0] }}" cy="{{ $dot[1] }}" r="2.6" fill="#f9a532" />
        <g class="rk-callout">
            <rect x="{{ $box[0] }}" y="{{ $box[1] }}" width="{{ $box[2] }}" height="17" rx="4" fill="#0b1a28" stroke="#f9a532" stroke-opacity=".55" />
            <text x="{{ $box[0] + $box[2] / 2 }}" y="{{ $box[1] + 11.8 }}" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="9.5" font-weight="600" fill="#e8eef4">{{ $label }}</text>
        </g>
    @endforeach
</svg>
