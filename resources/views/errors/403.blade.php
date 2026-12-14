@extends('layouts.app')

@section('title', 'Akses ditolak')

@section('content')
    <section class="bg-grid-light">
        <div class="container-page flex flex-col items-center py-24 text-center">
            <span class="grid size-20 place-items-center rounded-3xl bg-ink-900 text-accent-400"><x-icon name="lock" class="size-10" /></span>
            <h1 class="mt-6 text-2xl font-bold">Akses ditolak</h1>
            <p class="mt-2 max-w-md text-slate-500">{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.' }}</p>
            <a href="{{ route('home') }}" class="btn btn-primary mt-8">Kembali ke beranda</a>
        </div>
    </section>
@endsection
