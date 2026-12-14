@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan')

@section('content')
    <section class="bg-grid-light">
        <div class="container-page flex flex-col items-center py-24 text-center">
            <p class="font-mono text-8xl font-bold tracking-tighter text-ink-900">4<span class="text-accent-500">0</span>4</p>
            <h1 class="mt-6 text-2xl font-bold">Slot rack ini kosong</h1>
            <p class="mt-2 max-w-md text-slate-500">Halaman yang Anda cari tidak ditemukan atau sudah dipindahkan. Coba cari produk atau kembali ke beranda.</p>
            <form action="{{ route('products.index') }}" class="mt-8 flex w-full max-w-md gap-2">
                <input name="search" placeholder="Cari produk…" aria-label="Cari produk" class="form-input">
                <button class="btn btn-dark">Cari</button>
            </form>
            <a href="{{ route('home') }}" class="link mt-6">Kembali ke beranda</a>
        </div>
    </section>
@endsection
