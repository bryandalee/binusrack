@extends('layouts.app')

@section('title', 'Simulasi Rack 3D')
@section('meta_description', 'Uji apakah server dan perangkat jaringan Anda muat di rack BinusRack lewat simulasi 3D: cek slot U, kedalaman, berat, dan daya sebelum membeli.')

@section('content')
    @php
        $ledColor = ['server' => 'bg-emerald-400', 'gpu' => 'bg-accent-400', 'storage' => 'bg-sky-400', 'kvm' => 'bg-slate-400', 'switch' => 'bg-emerald-400', 'router' => 'bg-primary-400', 'patch' => 'bg-slate-200', 'cable' => 'bg-transparent', 'shelf' => 'bg-amber-400', 'ups' => 'bg-cyan-300', 'pdu' => 'bg-rose-400', 'fan' => 'bg-emerald-300', 'blank' => 'bg-transparent'];
        $num = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
        $simData = ['racks' => $racks, 'presets' => $devices, 'scenarios' => $scenarios, 'accessories' => $accessories];
    @endphp

    <script type="application/json" id="rack-sim-data">@json($simData)</script>

    {{-- Header --}}
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <div class="bg-blueprint absolute inset-0"></div>
        <div class="container-page relative flex flex-wrap items-end justify-between gap-6 py-9">
            <div class="max-w-2xl">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-slate-400">
                    <a href="{{ route('home') }}" class="hover:text-white">Beranda</a>
                    <x-icon name="chevron-right" class="size-3.5" /> <span class="text-white">Simulasi Rack 3D</span>
                </nav>
                <h1 class="mt-3 flex flex-wrap items-center gap-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Simulasi Rack 3D
                    <span class="rounded-full bg-accent-400 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wider text-ink-950 uppercase">Inovasi</span>
                </h1>
                <p class="mt-2 text-slate-300">Susun server & perangkat jaringan Anda di rack pilihan, lalu lihat langsung apakah muat (dari slot U, kedalaman, hingga kekuatan beban) sebelum membeli.</p>
            </div>
            <ol class="flex flex-wrap gap-2 text-sm">
                @foreach (['Pilih rack', 'Tambah perangkat', 'Cek hasil & pesan'] as $step)
                    <li class="flex items-center gap-2 rounded-full bg-white/5 py-1.5 pr-4 pl-1.5 ring-1 ring-white/10">
                        <span class="grid size-6 place-items-center rounded-full bg-primary-600 font-mono text-xs font-semibold">{{ $loop->iteration }}</span>{{ $step }}
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="bg-slate-100" x-data="rackSimulator" data-rack-simulator @keydown.window="onKey($event)">
        <div class="container-page grid gap-5 py-6 lg:grid-cols-2 xl:grid-cols-[300px_minmax(0,1fr)_350px]">

            {{-- ===================================================== VIEWPORT 3D --}}
            <div class="order-1 min-w-0 lg:col-span-2 xl:order-2 xl:col-span-1">
                <div class="relative h-[460px] overflow-hidden rounded-3xl bg-[#e6ebf0] ring-1 ring-slate-300/70 sm:h-[580px] xl:sticky xl:top-[172px] xl:h-[calc(100vh-196px)] xl:min-h-[620px]">
                    <div x-ref="viewport" class="absolute inset-0" role="img" :aria-label="`Model 3D ${rack.name} berisi ${devices.length} perangkat`"></div>

                    {{-- Status --}}
                    <div class="pointer-events-none absolute inset-x-0 top-4 flex justify-center px-16 sm:px-24">
                        <div class="flex items-center gap-2 rounded-full px-4 py-2 text-sm font-bold shadow-lift transition"
                            :class="!devices.length ? 'bg-white text-ink-900' : { ok: 'bg-emerald-600 text-white', warn: 'bg-accent-400 text-ink-950', error: 'bg-rose-600 text-white' }[analysis.status]">
                            <x-icon name="check-circle" class="size-5" x-show="devices.length && analysis.status === 'ok'" />
                            <x-icon name="warning" class="size-5" x-show="devices.length && analysis.status === 'warn'" x-cloak />
                            <x-icon name="x-circle" class="size-5" x-show="devices.length && analysis.status === 'error'" x-cloak />
                            <span x-text="verdict.title"></span>
                        </div>
                    </div>

                    {{-- Sudut pandang --}}
                    <div class="absolute bottom-3 left-3 flex flex-row gap-0.5 rounded-2xl bg-white/90 p-1 text-[11px] font-semibold shadow-soft ring-1 ring-slate-200 backdrop-blur sm:top-4 sm:bottom-auto sm:left-4 sm:flex-col sm:gap-1 sm:text-xs">
                        @foreach (['iso' => '3D', 'front' => 'Depan', 'side' => 'Samping', 'back' => 'Belakang', 'top' => 'Atas'] as $key => $label)
                            <button type="button" @click="setView('{{ $key }}')" :class="view === '{{ $key }}' ? 'bg-ink-900 text-white' : 'text-slate-600 hover:bg-slate-100'" class="rounded-xl px-2.5 py-1.5 transition sm:px-3 sm:py-2">{{ $label }}</button>
                        @endforeach
                    </div>

                    {{-- Alat --}}
                    <div class="absolute top-4 right-4 flex flex-col gap-1 rounded-2xl bg-white/90 p-1 shadow-soft ring-1 ring-slate-200 backdrop-blur">
                        <button type="button" @click="doorOpen = !doorOpen" x-show="rack.type === 'close' || rack.type === 'wallmount'" :class="doorOpen && 'bg-primary-50 text-primary-700'" class="grid size-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" :title="doorOpen ? 'Tutup pintu' : 'Buka pintu'" aria-label="Buka/tutup pintu"><x-icon name="arrow-left" class="size-5" /></button>
                        <button type="button" @click="xray = !xray" :class="xray && 'bg-primary-50 text-primary-700'" class="grid size-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" title="Mode X-Ray (panel transparan)" aria-label="Mode X-Ray"><x-icon name="eye" class="size-5" /></button>
                        <button type="button" @click="autoArrange()" class="grid size-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" title="Susun otomatis" aria-label="Susun otomatis"><x-icon name="sparkles" class="size-5" /></button>
                        <button type="button" @click="photo()" class="grid size-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" title="Simpan gambar PNG" aria-label="Simpan gambar"><x-icon name="photo" class="size-5" /></button>
                        <button type="button" @click="share()" class="grid size-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" title="Salin link konfigurasi" aria-label="Salin link konfigurasi"><x-icon name="copy" class="size-5" /></button>
                    </div>

                    {{-- Tooltip perangkat --}}
                    <div x-show="tooltip && tooltip.device" x-cloak class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-xl bg-ink-900/95 px-3 py-2 text-xs whitespace-nowrap text-white shadow-lift"
                        :style="tooltip ? `left:${tooltip.x}px; top:${tooltip.y - 8}px` : ''">
                        <template x-if="tooltip && tooltip.device">
                            <div>
                                <p class="font-semibold" x-text="tooltip.device.name"></p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-300" x-text="(tooltip.device.pos ? `U${tooltip.device.pos}–U${tooltip.device.pos + tooltip.device.u - 1}` : 'Tanpa slot') + ` · ${tooltip.device.depth} mm · ${fmt(tooltip.device.weight, 1)} kg`"></p>
                                <template x-for="r in (analysis.per[tooltip.device.uid]?.reasons || [])"><p class="mt-0.5 text-[11px] text-accent-300" x-text="'Peringatan: ' + r"></p></template>
                            </div>
                        </template>
                    </div>

                    {{-- Notifikasi kecil --}}
                    <div x-show="toast" x-transition.opacity x-cloak class="pointer-events-none absolute inset-x-0 bottom-16 flex justify-center px-4">
                        <p class="rounded-full bg-ink-900/95 px-4 py-2 text-sm text-white shadow-lift" x-text="toast"></p>
                    </div>

                    {{-- Petunjuk --}}
                    <div class="pointer-events-none absolute right-4 bottom-4 left-4 hidden flex-wrap items-end justify-between gap-2 sm:flex">
                        <p class="rounded-xl bg-white/85 px-3 py-2 text-[11px] leading-relaxed text-slate-600 ring-1 ring-slate-200 backdrop-blur">
                            <span class="font-semibold text-ink-900">Seret</span> perangkat untuk pindah slot · <span class="font-semibold text-ink-900">Putar</span> dengan drag area kosong · scroll untuk zoom
                        </p>
                        <div class="flex gap-3 rounded-xl bg-white/85 px-3 py-2 text-[11px] text-slate-600 ring-1 ring-slate-200 backdrop-blur">
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm border-2 border-[#1c8ad9]"></span> Dipilih</span>
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm border-2 border-[#f5a524]"></span> Perhatian</span>
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#e5484d]"></span> Tidak muat</span>
                        </div>
                    </div>

                    <div x-show="webglError" x-cloak class="absolute inset-0 grid place-items-center bg-white p-8 text-center">
                        <div>
                            <x-icon name="warning" class="mx-auto size-10 text-amber-500" />
                            <p class="mt-3 font-semibold">Browser Anda tidak mendukung WebGL</p>
                            <p class="mt-1 text-sm text-slate-500">Pengecekan muat tetap berjalan di panel hasil. Coba buka di Chrome, Edge, atau Firefox terbaru untuk melihat model 3D.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===================================================== PANEL KIRI --}}
            <aside class="order-2 min-w-0 space-y-5 xl:order-1">
                <div class="card p-5">
                    <h2 class="flex items-center gap-2 font-semibold"><span class="grid size-6 place-items-center rounded-md bg-primary-600 font-mono text-xs text-white">1</span> Pilih rack</h2>
                    <label for="sim-rack" class="sr-only">Rack</label>
                    <select id="sim-rack" x-model="rackSlug" class="form-input mt-4">
                        @foreach ($racksByCategory as $category => $items)
                            <optgroup label="{{ $category }}">
                                @foreach ($items as $r)
                                    <option value="{{ $r['slug'] }}">{{ $r['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <div class="mt-4 flex gap-3">
                        <img :src="rack.image" :alt="rack.name" class="size-16 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                        <div class="min-w-0">
                            <p class="font-mono text-[11px] text-primary-600 uppercase" x-text="rack.sku"></p>
                            <p class="line-clamp-2 text-sm leading-snug font-semibold text-ink-900" x-text="rack.name"></p>
                            <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="rack.priceLabel"></p>
                        </div>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-slate-50 p-2.5 ring-1 ring-slate-200/70"><dt class="text-[11px] text-slate-500">Tinggi</dt><dd class="font-mono text-sm font-semibold" x-text="rack.units + 'U'"></dd></div>
                        <div class="rounded-xl bg-slate-50 p-2.5 ring-1 ring-slate-200/70"><dt class="text-[11px] text-slate-500">Lebar × Dalam</dt><dd class="font-mono text-sm font-semibold" x-text="rack.width + '×' + rack.depth"></dd></div>
                        <div class="rounded-xl bg-slate-50 p-2.5 ring-1 ring-slate-200/70"><dt class="text-[11px] text-slate-500">Ruang pasang</dt><dd class="font-mono text-sm font-semibold" x-text="rack.usableDepth + ' mm'"></dd></div>
                        <div class="rounded-xl bg-slate-50 p-2.5 ring-1 ring-slate-200/70"><dt class="text-[11px] text-slate-500">Beban maks.</dt><dd class="font-mono text-sm font-semibold" x-text="fmt(rack.load) + ' kg'"></dd></div>
                    </dl>
                    <a :href="rack.url" class="link mt-3 inline-flex items-center gap-1 text-sm">Detail produk <x-icon name="arrow-right" class="size-4" /></a>
                </div>

                <div class="card p-5">
                    <h2 class="flex items-center gap-2 font-semibold"><span class="grid size-6 place-items-center rounded-md bg-primary-600 font-mono text-xs text-white">2</span> Tambah perangkat</h2>
                    <p class="mt-1 text-xs text-slate-500">Ukuran mengikuti perangkat umum di pasaran. Punya perangkat lain? Pakai perangkat custom.</p>
                    @foreach ($deviceGroups as $group => $items)
                        <p class="eyebrow mt-5 mb-2 text-slate-500">{{ $group }}</p>
                        <div class="space-y-1.5">
                            @foreach ($items as $key => $d)
                                <button type="button" @click="addDevice('{{ $key }}')" class="group flex w-full items-center gap-3 rounded-xl p-2 text-left ring-1 ring-slate-200 transition hover:bg-primary-50/50 hover:ring-primary-400">
                                    <span class="flex w-11 shrink-0 flex-col gap-[2px] rounded-md bg-ink-950 p-[3px]" aria-hidden="true">
                                        @for ($i = 0; $i < $d['u']; $i++)
                                            <span class="flex h-[6px] items-center justify-end rounded-[2px] bg-ink-700 pr-[3px]"><span class="size-[3px] rounded-full {{ $ledColor[$d['type']] ?? 'bg-emerald-400' }}"></span></span>
                                        @endfor
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-ink-900">{{ $d['name'] }}</span>
                                        <span class="block font-mono text-[11px] text-slate-500">{{ $d['u'] }}U · {{ $d['depth'] }} mm · {{ $num($d['weight']) }} kg</span>
                                    </span>
                                    <x-icon name="plus" class="size-4 text-slate-400 group-hover:text-primary-600" stroke="2" />
                                </button>
                            @endforeach
                        </div>
                    @endforeach

                    <button type="button" @click="showCustom = !showCustom" :aria-expanded="showCustom" class="mt-5 flex w-full items-center justify-between rounded-xl border-2 border-dashed border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-600 hover:border-primary-400 hover:text-primary-700">
                        Perangkat custom (ukur sendiri) <x-icon name="chevron-down" class="size-4 transition" ::class="showCustom && 'rotate-180'" />
                    </button>
                    <form x-show="showCustom" x-collapse x-cloak @submit.prevent="addCustom()" class="mt-3 grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label for="c-name" class="form-label text-xs">Nama perangkat</label>
                            <input id="c-name" x-model="custom.name" required maxlength="40" class="form-input py-2">
                        </div>
                        <div>
                            <label for="c-u" class="form-label text-xs">Tinggi (U)</label>
                            <input id="c-u" type="number" min="1" max="20" x-model.number="custom.u" required class="form-input py-2 font-mono">
                        </div>
                        <div>
                            <label for="c-depth" class="form-label text-xs">Kedalaman (mm)</label>
                            <input id="c-depth" type="number" min="10" max="1500" x-model.number="custom.depth" required class="form-input py-2 font-mono">
                        </div>
                        <div>
                            <label for="c-weight" class="form-label text-xs">Berat (kg)</label>
                            <input id="c-weight" type="number" min="0" max="300" step="0.1" x-model.number="custom.weight" required class="form-input py-2 font-mono">
                        </div>
                        <div>
                            <label for="c-power" class="form-label text-xs">Daya (watt)</label>
                            <input id="c-power" type="number" min="0" max="10000" x-model.number="custom.power" required class="form-input py-2 font-mono">
                        </div>
                        <p class="col-span-2 text-[11px] text-slate-500">Kedalaman = jarak dari panel depan sampai ujung belakang bodi (lihat datasheet perangkat).</p>
                        <button class="btn btn-dark btn-sm col-span-2">Tambah ke rack</button>
                    </form>
                </div>

                <div class="card p-5">
                    <h2 class="font-semibold">Coba skenario contoh</h2>
                    <div class="mt-3 space-y-2">
                        @foreach ($scenarios as $key => $s)
                            <button type="button" @click="applyScenario('{{ $key }}')" class="w-full rounded-xl p-3 text-left ring-1 ring-slate-200 transition hover:ring-primary-400">
                                <span class="block text-sm font-semibold text-ink-900">{{ $s['label'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $s['desc'] }}</span>
                                <span class="mt-1 block font-mono text-[11px] text-primary-600">{{ $s['rackName'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </aside>

            {{-- ===================================================== PANEL KANAN --}}
            <aside class="order-3 min-w-0 space-y-5">
                {{-- Hasil --}}
                <div class="card overflow-hidden">
                    <div class="p-5" :class="!devices.length ? 'bg-slate-50' : { ok: 'bg-emerald-600 text-white', warn: 'bg-accent-400 text-ink-950', error: 'bg-rose-600 text-white' }[analysis.status]">
                        <p class="font-mono text-[11px] tracking-[0.18em] uppercase opacity-80">Hasil pengecekan</p>
                        <p class="mt-1 text-2xl font-extrabold tracking-tight" x-text="verdict.title"></p>
                        <p class="mt-1 text-sm opacity-90" x-text="verdict.text"></p>
                    </div>
                    <div class="space-y-4 p-5">
                        <template x-for="m in [
                            { label: 'Slot U', value: `${analysis.totalU} / ${rack.units} U`, pct: analysis.uPct },
                            { label: 'Berat', value: `${fmt(analysis.weight, 1)} / ${fmt(rack.load)} kg`, pct: analysis.wPct },
                            { label: 'Kedalaman terdalam', value: `${analysis.maxDepth} / ${rack.usableDepth} mm`, pct: analysis.dPct },
                        ]" :key="m.label">
                            <div>
                                <div class="flex items-baseline justify-between text-sm">
                                    <span class="text-slate-500" x-text="m.label"></span>
                                    <span class="font-mono font-semibold text-ink-900" x-text="m.value"></span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full transition-all duration-500" :class="m.pct > 100 ? 'bg-rose-500' : m.pct > 80 ? 'bg-accent-500' : 'bg-primary-500'" :style="`width:${Math.min(100, m.pct)}%`"></div>
                                </div>
                            </div>
                        </template>
                        <div class="grid grid-cols-3 gap-2 border-t border-dashed border-slate-200 pt-4 text-center">
                            <div><p class="font-mono text-sm font-semibold text-ink-900" x-text="fmt(analysis.power) + ' W'"></p><p class="text-[11px] text-slate-500">Daya</p></div>
                            <div><p class="font-mono text-sm font-semibold text-ink-900" x-text="fmt(analysis.btu)"></p><p class="text-[11px] text-slate-500">BTU/jam</p></div>
                            <div><p class="font-mono text-sm font-semibold text-ink-900" x-text="analysis.pdus + '×'"></p><p class="text-[11px] text-slate-500">PDU 16 A</p></div>
                        </div>
                    </div>
                </div>

                {{-- Masalah & saran --}}
                <div class="card p-5" x-show="analysis.issues.length" x-cloak>
                    <h2 class="font-semibold">Catatan pengecekan</h2>
                    <ul class="mt-3 space-y-2">
                        <template x-for="(issue, i) in analysis.issues" :key="i">
                            <li>
                                <button type="button" @click="issue.uid ? (select(issue.uid), issue.depth && setView('side')) : (issue.action === 'arrange' && autoArrange())" class="flex w-full gap-2.5 rounded-xl p-2.5 text-left text-sm transition hover:bg-slate-50"
                                    :class="{ error: 'text-rose-800', warn: 'text-amber-900', info: 'text-slate-600' }[issue.level]">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="{ error: 'bg-rose-500', warn: 'bg-accent-500', info: 'bg-primary-400' }[issue.level]"></span>
                                    <span>
                                        <span x-text="issue.text"></span>
                                        <span x-show="issue.action === 'arrange'" class="mt-1 flex items-center gap-1 text-xs font-semibold text-primary-700">Klik untuk susun otomatis <x-icon name="arrow-right" class="size-3" /></span>
                                    </span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Rekomendasi --}}
                <template x-if="recommendation">
                    <div class="card overflow-hidden ring-2 ring-primary-300">
                        <div class="flex items-center gap-2 bg-primary-50 px-5 py-3 text-sm font-semibold text-primary-900"><x-icon name="sparkles" class="size-4" /> Rekomendasi BinusRack</div>
                        <div class="p-5">
                            <template x-if="recommendation.none">
                                <p class="text-sm text-slate-600">Tidak ada satu rack di katalog yang memuat semua perangkat sekaligus. Bagi perangkat ke 2 rack, atau <a href="{{ route('contact') }}" class="link">minta rack custom</a>.</p>
                            </template>
                            <template x-if="!recommendation.none">
                                <div>
                                    <div class="flex gap-3">
                                        <img :src="recommendation.rack.image" alt="" class="size-14 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                                        <div class="min-w-0">
                                            <p class="line-clamp-2 text-sm font-semibold text-ink-900" x-text="recommendation.rack.name"></p>
                                            <p class="font-mono text-[11px] text-slate-500" x-text="`${recommendation.rack.units}U · ruang pasang ${recommendation.rack.usableDepth} mm · ${fmt(recommendation.rack.load)} kg`"></p>
                                            <p class="mt-0.5 text-sm font-bold" x-text="recommendation.rack.priceLabel"></p>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-xs text-slate-500" x-text="recommendation.a.status === 'ok' ? 'Semua perangkat muat tanpa catatan.' : 'Semua perangkat muat (dengan catatan kecil).'"></p>
                                    <button type="button" @click="useRack(recommendation.rack.slug)" class="btn btn-primary btn-sm mt-3 w-full">Coba rack ini di simulasi</button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Daftar perangkat --}}
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-5 pt-5">
                        <h2 class="font-semibold">Isi rack <span class="font-mono text-sm text-slate-400" x-text="`(${devices.length})`"></span></h2>
                        <button type="button" x-show="devices.length" @click="clearAll()" class="text-xs font-semibold text-slate-500 hover:text-rose-600">Kosongkan</button>
                    </div>
                    <p x-show="!devices.length" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada perangkat. Klik perangkat di panel “Tambah perangkat”.</p>
                    <ul class="mt-3 max-h-[420px] divide-y divide-slate-100 overflow-y-auto">
                        <template x-for="d in sortedDevices" :key="d.uid">
                            <li :class="selectedUid === d.uid && 'bg-primary-50/60'">
                                <button type="button" @click="select(selectedUid === d.uid ? null : d.uid)" class="flex w-full items-center gap-3 px-5 py-2.5 text-left">
                                    <span class="size-2 shrink-0 rounded-full" :class="{ ok: 'bg-emerald-500', warn: 'bg-accent-500', error: 'bg-rose-500' }[analysis.per[d.uid]?.level || 'ok']"></span>
                                    <span class="w-16 shrink-0 font-mono text-[11px] text-slate-500" x-text="d.pos ? (d.u > 1 ? `U${d.pos}–${d.pos + d.u - 1}` : `U${d.pos}`) : 'tanpa slot'"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-ink-900" x-text="d.name"></span>
                                        <span class="block font-mono text-[11px] text-slate-500" x-text="`${d.u}U · ${d.depth} mm · ${fmt(d.weight, 1)} kg`"></span>
                                    </span>
                                </button>
                                <div x-show="selectedUid === d.uid" x-cloak class="flex flex-wrap items-center gap-1.5 px-5 pb-3">
                                    <button type="button" @click="move(d.uid, 1)" :disabled="!d.pos" class="btn btn-outline btn-sm" aria-label="Naikkan 1U"><x-icon name="chevron-left" class="size-4 rotate-90" /> Naik</button>
                                    <button type="button" @click="move(d.uid, -1)" :disabled="!d.pos" class="btn btn-outline btn-sm" aria-label="Turunkan 1U"><x-icon name="chevron-right" class="size-4 rotate-90" /> Turun</button>
                                    <button type="button" @click="duplicate(d.uid)" class="btn btn-outline btn-sm" aria-label="Duplikat"><x-icon name="copy" class="size-4" /></button>
                                    <button type="button" @click="remove(d.uid)" class="btn btn-outline btn-sm text-rose-600" aria-label="Hapus"><x-icon name="trash" class="size-4" /></button>
                                    <template x-for="r in (analysis.per[d.uid]?.reasons || [])"><p class="w-full text-xs text-rose-700" x-text="'Peringatan: ' + r"></p></template>
                                </div>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Pesan --}}
                <form method="POST" action="{{ route('cart.store-many') }}" class="card p-5">
                    @csrf
                    <h2 class="flex items-center gap-2 font-semibold"><span class="grid size-6 place-items-center rounded-md bg-primary-600 font-mono text-xs text-white">3</span> Pesan konfigurasi ini</h2>
                    <template x-for="(line, i) in cartLines" :key="line.id">
                        <div>
                            <input type="hidden" :name="`items[${i}][product_id]`" :value="line.id">
                            <input type="hidden" :name="`items[${i}][quantity]`" :value="line.qty">
                        </div>
                    </template>
                    <ul class="mt-4 space-y-2 text-sm">
                        <template x-for="line in cartLines" :key="'l' + line.id">
                            <li class="flex justify-between gap-3">
                                <span class="min-w-0 truncate text-slate-600"><span class="font-mono text-xs text-slate-400" x-text="line.qty + '×'"></span> <span x-text="line.name"></span></span>
                                <span class="shrink-0 font-semibold" x-text="rupiah(line.price * line.qty)"></span>
                            </li>
                        </template>
                    </ul>
                    <label class="mt-4 flex items-start gap-2 text-xs text-slate-600">
                        <input type="checkbox" x-model="includeAccessories" class="form-check mt-0.5"> Sertakan aksesoris BinusRack yang ada di simulasi (patch panel, cable manager, PDU, fan tray)
                    </label>
                    <div class="mt-4 flex items-end justify-between border-t border-dashed border-slate-200 pt-4">
                        <span class="text-sm text-slate-500">Total</span>
                        <span class="text-xl font-extrabold tracking-tight text-ink-900" x-text="rupiah(cartTotal)"></span>
                    </div>
                    <p x-show="devices.length && analysis.status === 'error'" x-cloak class="mt-3 rounded-xl bg-rose-50 p-3 text-xs text-rose-800">Konfigurasi belum muat. Sebaiknya ganti rack sesuai rekomendasi sebelum memesan.</p>
                    <button type="submit" class="btn btn-accent mt-4 w-full"><x-icon name="cart" class="size-5" /> Masukkan ke keranjang</button>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button type="button" @click="share()" class="btn btn-outline btn-sm"><x-icon name="copy" class="size-4" /> Salin link</button>
                        <button type="button" @click="photo()" class="btn btn-outline btn-sm"><x-icon name="download" class="size-4" /> Gambar PNG</button>
                    </div>
                </form>
            </aside>
        </div>
    </section>
@endsection
