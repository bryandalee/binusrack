@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')

@section('actions')
    @if ($product->exists)
        <a href="{{ route('products.show', $product) }}" target="_blank" class="btn btn-outline btn-sm"><x-icon name="eye" class="size-4" /> Lihat di toko</a>
    @endif
@endsection

@section('content')
    @php
        $specText = old('specifications_text', collect($product->specifications ?? [])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n"));
        $featuresText = old('features_text', implode("\n", $product->features ?? []));
        $includedText = old('included_text', implode("\n", $product->included ?? []));
        $field = fn ($name) => $errors->has($name) ? 'aria-invalid=true' : '';
    @endphp

    <a href="{{ route('admin.products.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Daftar produk</a>

    @if ($errors->any())
        <div class="mt-4 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200">Periksa kembali isian yang ditandai merah ({{ $errors->count() }} kesalahan).</div>
    @endif

    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-6 xl:grid-cols-3">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="space-y-6 xl:col-span-2">
            <section class="card space-y-5 p-6">
                <h2 class="font-semibold text-ink-900">Informasi dasar</h2>
                <div>
                    <label for="name" class="form-label">Nama produk</label>
                    <input id="name" name="name" value="{{ old('name', $product->name) }}" required class="form-input" {{ $field('name') }}>
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="sku" class="form-label">SKU</label>
                        <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required class="form-input font-mono uppercase" {{ $field('sku') }}>
                        @error('sku') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="category" class="form-label">Kategori</label>
                        <select id="category" name="category" required class="form-input" {{ $field('category') }}>
                            @foreach (\App\Models\Product::CATEGORIES as $slug => $label)
                                <option value="{{ $slug }}" @selected(old('category', $product->category) === $slug)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="short_description" class="form-label">Deskripsi singkat</label>
                    <input id="short_description" name="short_description" value="{{ old('short_description', $product->short_description) }}" maxlength="255" required class="form-input" {{ $field('short_description') }}>
                    @error('short_description') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="form-label">Deskripsi lengkap</label>
                    <textarea id="description" name="description" rows="6" required class="form-input" {{ $field('description') }}>{{ old('description', $product->description) }}</textarea>
                    <p class="form-hint">Pisahkan paragraf dengan baris kosong.</p>
                    @error('description') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card space-y-5 p-6">
                <h2 class="font-semibold text-ink-900">Detail bahan, kekuatan & dimensi</h2>
                <div class="grid gap-5 sm:grid-cols-3">
                    @foreach (['height' => ['Tinggi', 'mis. 42U'], 'width' => ['Lebar', 'mis. 600 mm'], 'depth' => ['Kedalaman', 'mis. 1000 mm'], 'load_capacity' => ['Kapasitas beban', 'mis. 1000 kg'], 'material' => ['Material', 'mis. Baja SPCC 2,0 mm'], 'warranty' => ['Garansi', 'mis. 3 Tahun']] as $name => [$label, $ph])
                        <div>
                            <label for="{{ $name }}" class="form-label">{{ $label }}</label>
                            <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $product->$name) }}" placeholder="{{ $ph }}" class="form-input" {{ $field($name) }}>
                            @error($name) <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
                <div>
                    <label for="specifications_text" class="form-label">Spesifikasi teknis lengkap</label>
                    <textarea id="specifications_text" name="specifications_text" rows="8" class="form-input font-mono text-xs" placeholder="Material: Baja SPCC&#10;Ketebalan Plat: Mounting profile 2,0 mm&#10;Kapasitas Beban Statis: 1000 kg">{{ $specText }}</textarea>
                    <p class="form-hint">Satu baris satu spesifikasi, format <span class="kbd">Label: Nilai</span>. Tampil sebagai tabel di halaman produk.</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="features_text" class="form-label">Keunggulan</label>
                        <textarea id="features_text" name="features_text" rows="5" class="form-input text-sm" placeholder="Satu keunggulan per baris">{{ $featuresText }}</textarea>
                    </div>
                    <div>
                        <label for="included_text" class="form-label">Isi paket</label>
                        <textarea id="included_text" name="included_text" rows="5" class="form-input text-sm" placeholder="Satu item per baris">{{ $includedText }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card space-y-5 p-6">
                <h2 class="font-semibold text-ink-900">Harga & stok</h2>
                <div>
                    <label for="price" class="form-label">Harga (Rp)</label>
                    <input id="price" type="number" name="price" min="0" step="1" value="{{ old('price', $product->price ? (int) $product->price : '') }}" required class="form-input font-mono" {{ $field('price') }}>
                    @error('price') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="stock" class="form-label">Stok</label>
                        <input id="stock" type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" required class="form-input font-mono" {{ $field('stock') }}>
                        @error('stock') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="weight" class="form-label">Berat (kg)</label>
                        <input id="weight" type="number" name="weight" min="0.1" step="0.1" value="{{ old('weight', $product->weight) }}" required class="form-input font-mono" {{ $field('weight') }}>
                        @error('weight') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="form-hint -mt-2">Berat dipakai untuk menghitung ongkos kirim.</p>
                <label class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                    <span class="text-sm font-medium text-ink-800">Tampilkan sebagai produk unggulan</span>
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="form-check size-5">
                </label>
            </section>

            <section class="card space-y-4 p-6" x-data="filePreview({ maxBytes: {{ \App\Support\Input::uploadLimitKb(3072) * 1024 }}, maxLabel: @js(\App\Support\Input::uploadLimitLabel(3072)) })">
                <h2 class="font-semibold text-ink-900">Gambar produk</h2>
                @if ($product->images)
                    <div class="grid grid-cols-3 gap-3">
                        @foreach ($product->images as $path)
                            <label class="group relative cursor-pointer">
                                <img src="{{ asset($path) }}" alt="" class="aspect-square w-full rounded-xl object-cover ring-1 ring-slate-200">
                                <input type="checkbox" name="remove_images[]" value="{{ $path }}" class="peer sr-only">
                                <span class="absolute inset-0 hidden place-items-center rounded-xl bg-rose-600/70 text-xs font-semibold text-white peer-checked:grid">Dihapus</span>
                                @if ($loop->first)<span class="absolute top-1.5 left-1.5 rounded bg-ink-900/80 px-1.5 py-0.5 text-[10px] font-semibold text-white">Utama</span>@endif
                            </label>
                        @endforeach
                    </div>
                    <p class="form-hint -mt-1">Klik gambar untuk menandai hapus.</p>
                @endif
                <label for="new_images" class="flex cursor-pointer flex-col items-center rounded-2xl border-2 border-dashed border-slate-300 p-6 text-center hover:border-primary-400 hover:bg-slate-50">
                    <x-icon name="photo" class="size-8 text-slate-400" />
                    <span class="mt-2 text-sm font-semibold text-ink-900">Unggah gambar baru</span>
                    <span class="text-xs text-slate-500">JPG/PNG/WEBP, maks. {{ \App\Support\Input::uploadLimitLabel(3072) }} per file, hingga 6 file</span>
                    <input id="new_images" type="file" name="new_images[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event)">
                </label>
                <div class="grid grid-cols-3 gap-3" x-show="previews.length" x-cloak>
                    <template x-for="p in previews" :key="p.url"><img :src="p.url" :alt="p.name" class="aspect-square w-full rounded-xl object-cover ring-2 ring-primary-400"></template>
                </div>
                <p class="form-error" x-show="error" x-text="error" x-cloak></p>
                @error('new_images') <p class="form-error">{{ $message }}</p> @enderror
                @error('new_images.*') <p class="form-error">{{ $message }}</p> @enderror
            </section>

            <button type="submit" class="btn btn-primary btn-lg w-full">{{ $product->exists ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
        </div>
    </form>
@endsection
