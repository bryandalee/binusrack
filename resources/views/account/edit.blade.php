@extends('layouts.app')

@section('title', 'Akun Saya')

@section('content')
    <div class="bg-slate-50">
        <div class="container-page py-10">
            <div class="flex flex-wrap items-center gap-5">
                <span class="grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-xl font-bold text-white">{{ $user->initials }}</span>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">{{ $user->name }}</h1>
                    <p class="text-slate-500">Bergabung sejak {{ $user->created_at->translatedFormat('F Y') }}</p>
                </div>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                @foreach ([['archive-box', 'Total pesanan', $stats['orders']], ['truck', 'Pesanan aktif', $stats['active']], ['credit-card', 'Total belanja selesai', \App\Models\Product::rupiah($stats['spent'])]] as [$icon, $label, $value])
                    <div class="card flex items-center gap-4 p-5">
                        <span class="grid size-12 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon :name="$icon" class="size-6" /></span>
                        <div><p class="text-sm text-slate-500">{{ $label }}</p><p class="text-xl font-bold text-ink-900">{{ $value }}</p></div>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                <form method="POST" action="{{ route('account.profile') }}" class="card space-y-5 p-6 sm:p-7">
                    @csrf @method('PUT')
                    <h2 class="text-lg font-semibold">Profil</h2>
                    <div>
                        <label for="name" class="form-label">Nama lengkap</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-input" @error('name') aria-invalid="true" @enderror>
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-input" @error('email') aria-invalid="true" @enderror>
                        @error('email') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="form-label">Nomor HP</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required class="form-input" @error('phone') aria-invalid="true" @enderror>
                        @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <button class="btn btn-primary">Simpan Profil</button>
                </form>

                <form method="POST" action="{{ route('account.password') }}" class="card space-y-5 p-6 sm:p-7">
                    @csrf @method('PUT')
                    <h2 class="text-lg font-semibold">Ganti kata sandi</h2>
                    <div>
                        <label for="current_password" class="form-label">Kata sandi saat ini</label>
                        <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="form-input" @error('current_password') aria-invalid="true" @enderror>
                        @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="new_password" class="form-label">Kata sandi baru</label>
                        <input id="new_password" type="password" name="password" required autocomplete="new-password" class="form-input" @error('password') aria-invalid="true" @enderror>
                        @error('password') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-input">
                    </div>
                    <button class="btn btn-dark">Ganti Kata Sandi</button>
                </form>
            </div>
        </div>
    </div>
@endsection
