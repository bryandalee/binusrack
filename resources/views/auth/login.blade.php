@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Selamat datang kembali</h1>
    <p class="mt-2 text-slate-500">Masuk untuk melanjutkan belanja dan memantau pesanan Anda.</p>

    @if (session('url.intended') && str_contains(session('url.intended'), '/products/'))
        <div class="mt-6 flex gap-3 rounded-xl bg-primary-50 p-4 text-sm text-primary-900 ring-1 ring-primary-200">
            <x-icon name="info" class="size-5 text-primary-600" /> Silakan masuk terlebih dahulu untuk menambahkan produk ke keranjang.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" x-data="{ show: false }">
        @csrf
        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@perusahaan.com" class="form-input py-3" @error('email') aria-invalid="true" @enderror>
            @error('email') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="form-label">Kata sandi</label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" class="form-input py-3 pr-12" @error('password') aria-invalid="true" @enderror>
                <button type="button" @click="show = !show" class="absolute top-1/2 right-3 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-ink-900" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"><x-icon name="eye" class="size-5" /></button>
            </div>
            @error('password') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="form-check"> Ingat saya
        </label>
        <button type="submit" class="btn btn-primary btn-lg w-full">Masuk</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar gratis</a></p>

    @if (app()->environment('local'))
        {{-- Hanya tampil di mode development untuk memudahkan demo tugas. --}}
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 p-4 text-sm">
            <p class="font-semibold text-ink-900">Akun demo (mode development)</p>
            <p class="mt-1 text-slate-500">Lihat <span class="kbd">database/seeders/DatabaseSeeder.php</span> untuk email & kata sandi akun admin dan pelanggan contoh.</p>
        </div>
    @endif
@endsection
