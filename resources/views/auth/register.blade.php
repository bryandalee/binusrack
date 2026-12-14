@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Buat akun BinusRack</h1>
    <p class="mt-2 text-slate-500">Gratis, hanya butuh 1 menit. Nikmati checkout cepat dan lacak pesanan kapan saja.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5" x-data="{ show: false, pw: '' }">
        @csrf
        <div>
            <label for="name" class="form-label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="form-input py-3" @error('name') aria-invalid="true" @enderror>
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-input py-3" @error('email') aria-invalid="true" @enderror>
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="form-label">Nomor HP</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="0812…" class="form-input py-3" @error('phone') aria-invalid="true" @enderror>
                @error('phone') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <label for="password" class="form-label">Kata sandi</label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" x-model="pw" required autocomplete="new-password" class="form-input py-3 pr-12" @error('password') aria-invalid="true" @enderror>
                <button type="button" @click="show = !show" class="absolute top-1/2 right-3 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-ink-900" aria-label="Tampilkan kata sandi"><x-icon name="eye" class="size-5" /></button>
            </div>
            <div class="mt-2 grid grid-cols-3 gap-1.5" aria-hidden="true">
                <span class="h-1 rounded-full" :class="pw.length >= 8 ? 'bg-emerald-500' : 'bg-slate-200'"></span>
                <span class="h-1 rounded-full" :class="/[A-Za-z]/.test(pw) && /\d/.test(pw) ? 'bg-emerald-500' : 'bg-slate-200'"></span>
                <span class="h-1 rounded-full" :class="pw.length >= 12 ? 'bg-emerald-500' : 'bg-slate-200'"></span>
            </div>
            <p class="form-hint">Minimal 8 karakter, kombinasi huruf dan angka.</p>
            @error('password') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Ulangi kata sandi</label>
            <input id="password_confirmation" :type="show ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password" class="form-input py-3">
        </div>
        <label class="flex items-start gap-2 text-sm text-slate-600">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="form-check mt-0.5"> Saya menyetujui syarat & ketentuan serta kebijakan privasi BinusRack.
        </label>
        @error('terms') <p class="form-error -mt-3">{{ $message }}</p> @enderror
        <button type="submit" class="btn btn-primary btn-lg w-full">Daftar Sekarang</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
@endsection
