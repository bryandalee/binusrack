@props(['seed' => 'binusrack'])
{{-- Pola QR SIMULASI (bukan QR sungguhan), dibuat deterministik dari kode pembayaran. --}}
@php
    $n = 29;
    $hash = '';
    for ($i = 0; strlen($hash) < $n * $n; $i++) {
        $hash .= implode('', array_map(fn ($c) => str_pad(base_convert($c, 16, 2), 4, '0', STR_PAD_LEFT), str_split(md5($seed.$i))));
    }
    $finder = function ($x, $y) use ($n) {
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$fx, $fy]) {
            if ($x >= $fx && $x < $fx + 7 && $y >= $fy && $y < $fy + 7) {
                $dx = $x - $fx; $dy = $y - $fy;
                return ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4)) ? 1 : 0;
            }
            if ($x >= $fx - 1 && $x <= $fx + 7 && $y >= $fy - 1 && $y <= $fy + 7) {
                return 0;
            }
        }
        return null;
    };
@endphp
<svg viewBox="0 0 {{ $n + 2 }} {{ $n + 2 }}" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges" role="img" aria-label="Kode QR simulasi" {{ $attributes->merge(['class' => 'size-48']) }}>
    <rect width="100%" height="100%" fill="#fff" />
    @for ($y = 0; $y < $n; $y++)
        @for ($x = 0; $x < $n; $x++)
            @php($f = $finder($x, $y))
            @if ($f === 1 || ($f === null && $hash[$y * $n + $x] === '1'))
                <rect x="{{ $x + 1 }}" y="{{ $y + 1 }}" width="1" height="1" fill="#0a1622" />
            @endif
        @endfor
    @endfor
</svg>
