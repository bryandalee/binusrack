@extends('layouts.admin')

@section('title', 'Produk')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" stroke="2" /> Tambah Produk</a>
@endsection

@section('content')
    <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label for="search" class="form-label">Cari</label>
            <input id="search" name="search" value="{{ request('search') }}" placeholder="Nama, SKU, ukuran…" class="form-input">
        </div>
        <div>
            <label for="category" class="form-label">Kategori</label>
            <select id="category" name="category" class="form-input">
                <option value="">Semua</option>
                @foreach ($categories as $slug => $label)
                    <option value="{{ $slug }}" @selected(request('category') === $slug)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex h-[42px] items-center gap-2 rounded-xl px-3 text-sm ring-1 ring-slate-300">
            <input type="checkbox" name="stock" value="low" @checked(request('stock') === 'low') class="form-check"> Stok &lt; 5
        </label>
        <button class="btn btn-dark">Filter</button>
        @if (request()->hasAny(['search', 'category', 'stock']))<a href="{{ route('admin.products.index') }}" class="btn btn-outline">Reset</a>@endif
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="overflow-x-auto p-2">
            <table class="table-admin">
                <thead><tr><th>Produk</th><th>Kategori</th><th class="text-right">Harga</th><th class="text-center">Stok</th><th class="text-center">Unggulan</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr class="hover:bg-slate-50">
                            <td>
                                <div class="flex items-center gap-3">
                                    @if ($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="" class="size-12 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                    @else
                                        <div class="size-12 shrink-0 rounded-lg bg-slate-100 p-2"><x-rack-illustration :type="$product->category" /></div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="line-clamp-1 font-semibold text-ink-900 hover:text-primary-700">{{ $product->name }}</a>
                                        <p class="font-mono text-xs text-slate-500">{{ $product->sku }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-slate-600">{{ $product->category_label }}</td>
                            <td class="text-right font-semibold whitespace-nowrap">{{ $product->formatted_price }}</td>
                            <td class="text-center"><span @class(['rounded-full px-2.5 py-0.5 font-mono text-xs font-semibold', 'bg-rose-50 text-rose-700' => $product->stock < 5, 'bg-emerald-50 text-emerald-700' => $product->stock >= 5])>{{ $product->stock }}</span></td>
                            <td class="text-center">@if ($product->is_featured)<x-icon name="star" class="mx-auto size-5 text-accent-500" />@endif</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('products.show', $product) }}" target="_blank" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-ink-900" title="Lihat di toko"><x-icon name="eye" class="size-[18px]" /></a>
                                    <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-primary-700" title="Edit"><x-icon name="pencil" class="size-[18px]" /></a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk {{ addslashes($product->name) }}? Riwayat pesanan tetap tersimpan.')">
                                        @csrf @method('DELETE')
                                        <button class="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600" title="Hapus"><x-icon name="trash" class="size-[18px]" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-slate-500">Tidak ada produk yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">{{ $products->links('partials.pagination') }}</div>
@endsection
