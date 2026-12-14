@extends('layouts.app')

@section('title', 'Hubungi Kami')

@section('content')
    @php($company = config('binusrack.company'))
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="container-page relative py-16 lg:py-20">
            <p class="eyebrow text-accent-400">Kontak</p>
            <h1 class="mt-3 max-w-2xl text-4xl font-extrabold tracking-tight text-white sm:text-5xl">Ceritakan kebutuhan ruang server Anda.</h1>
            <p class="mt-4 max-w-xl text-slate-300">Konsultasi gratis, penawaran proyek, atau pertanyaan garansi, tim kami membalas dalam 1×24 jam kerja.</p>
        </div>
    </section>

    <section class="container-page -mt-8 grid gap-8 pb-20 lg:grid-cols-12">
        <form method="POST" action="{{ route('contact.store') }}" class="card relative space-y-5 p-6 shadow-lift sm:p-8 lg:col-span-7">
            @csrf
            <h2 class="text-xl font-semibold">Kirim pesan</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="form-label">Nama</label>
                    <input id="name" name="name" value="{{ old('name', auth()->user()?->name) }}" required autocomplete="name" class="form-input" @error('name') aria-invalid="true" @enderror>
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email" class="form-input" @error('email') aria-invalid="true" @enderror>
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="form-label">Nomor HP <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" autocomplete="tel" class="form-input">
                </div>
                <div>
                    <label for="company" class="form-label">Perusahaan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="company" name="company" value="{{ old('company') }}" autocomplete="organization" class="form-input">
                </div>
            </div>
            <fieldset>
                <legend class="form-label">Topik</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($subjects as $subject)
                        <label class="cursor-pointer">
                            <input type="radio" name="subject" value="{{ $subject }}" @checked(old('subject', $subjects[0]) === $subject) class="peer sr-only">
                            <span class="inline-flex rounded-full px-4 py-2 text-sm font-medium text-slate-600 ring-1 ring-slate-300 transition peer-checked:bg-ink-900 peer-checked:text-white peer-checked:ring-ink-900 peer-focus-visible:outline-2 peer-focus-visible:outline-primary-500 hover:ring-slate-400">{{ $subject }}</span>
                        </label>
                    @endforeach
                </div>
                @error('subject') <p class="form-error">{{ $message }}</p> @enderror
            </fieldset>
            <div>
                <label for="message" class="form-label">Pesan</label>
                <textarea id="message" name="message" rows="5" required minlength="10" placeholder="Contoh: Kami butuh 3 unit close rack 42U untuk ruang server di Bekasi, lengkap dengan PDU." class="form-input" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                @error('message') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn btn-primary btn-lg"><x-icon name="paper-airplane" class="size-5" /> Kirim Pesan</button>
        </form>

        <div class="space-y-4 lg:col-span-5 lg:pt-16">
            <a href="https://wa.me/{{ $company['whatsapp'] }}" target="_blank" rel="noopener" class="group flex items-center gap-4 rounded-2xl bg-emerald-600 p-5 text-white transition hover:bg-emerald-700">
                <span class="grid size-12 place-items-center rounded-xl bg-white/15"><x-icon name="chat" class="size-6" /></span>
                <span class="flex-1"><span class="block font-semibold">Chat WhatsApp</span><span class="text-sm text-emerald-100">{{ $company['whatsapp_display'] }} · respons ±5 menit</span></span>
                <x-icon name="arrow-up-right" class="size-5 transition group-hover:translate-x-0.5" />
            </a>
            @foreach ([
                ['phone', 'Telepon', $company['phone']],
                ['envelope', 'Email', $company['email']],
                ['map-pin', 'Kantor & gudang', $company['address']],
                ['clock', 'Jam operasional', $company['hours']],
            ] as [$icon, $label, $value])
                <div class="card flex items-start gap-4 p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon :name="$icon" class="size-5" /></span>
                    <div><p class="text-sm text-slate-500">{{ $label }}</p><p class="font-semibold text-ink-900">{{ $value }}</p></div>
                </div>
            @endforeach
            <div class="card p-5">
                <p class="text-sm text-slate-500">Cabang & area layanan</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($company['branches'] as $branch)
                        <span class="chip bg-slate-100 text-slate-700">{{ $branch }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
