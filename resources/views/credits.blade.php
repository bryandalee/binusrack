@extends('layouts.app')

@section('title', 'Kredit Gambar')

@section('content')
    <div class="container-page max-w-5xl py-14">
        <p class="eyebrow">Atribusi</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Kredit gambar</h1>
        <p class="mt-3 max-w-2xl text-slate-600">
            Foto produk & ilustrasi di situs ini diambil dari Wikimedia Commons dan Flickr dengan lisensi Creative Commons / domain publik.
            Gambar telah dipotong dan dikompres agar seragam. Terima kasih kepada para fotografer berikut.
        </p>

        <div class="mt-10 grid gap-4 sm:grid-cols-2">
            @foreach ($credits as $credit)
                <article class="card flex gap-4 p-4">
                    <img src="{{ asset($credit['files'][0]) }}" alt="" class="size-20 shrink-0 rounded-xl object-cover" loading="lazy">
                    <div class="min-w-0 text-sm">
                        <a href="{{ $credit['source'] }}" target="_blank" rel="noopener" class="line-clamp-2 font-semibold text-ink-900 hover:text-primary-700">{{ $credit['title'] }}</a>
                        <p class="mt-1 text-slate-500">oleh {{ $credit['author'] }}</p>
                        <p class="mt-2 flex flex-wrap items-center gap-2">
                            @if ($credit['license_url'])
                                <a href="{{ $credit['license_url'] }}" target="_blank" rel="noopener license" class="chip bg-primary-50 text-primary-700 hover:bg-primary-100">{{ $credit['license'] }}</a>
                            @else
                                <span class="chip bg-slate-100 text-slate-600">{{ $credit['license'] }}</span>
                            @endif
                            <span class="text-xs text-slate-400">{{ $credit['note'] }}</span>
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
        <p class="mt-10 text-sm text-slate-500">Logo BinusRack dan ikon antarmuka (Heroicons, lisensi MIT) digunakan untuk keperluan tugas kuliah.</p>
    </div>
@endsection
