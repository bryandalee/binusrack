<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->search($request->search)
            ->when($request->category, fn ($q, $c) => $q->where('category', $c))
            ->when($request->stock === 'low', fn ($q) => $q->where('stock', '<', 5))
            ->orderBy('category')->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Product::CATEGORIES,
        ]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['stock' => 10, 'weight' => 1, 'warranty' => '1 Tahun'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['images'] = $this->uploadImages($request);
        $data['image'] = $data['images'][0] ?? null;

        $product = Product::create($data);

        return redirect()->route('admin.products.edit', $product)->with('success', "Produk {$product->name} berhasil ditambahkan.");
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        // Gambar lama yang tidak dicentang "hapus" tetap dipertahankan, lalu tambahkan gambar baru.
        // Hanya path yang memang milik produk ini yang boleh dihapus.
        $remove = array_values(array_intersect((array) $request->input('remove_images', []), $product->images ?? []));
        $kept = array_values(array_diff($product->images ?? [], $remove));
        $data['images'] = array_values(array_merge($kept, $this->uploadImages($request)));
        $data['image'] = $data['images'][0] ?? null;

        if ($product->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product->id);
        }

        $product->update($data);
        $this->deleteImageFiles($remove);

        // Alamat produk (slug) ikut berubah saat nama diganti, jadi arahkan ke alamat yang baru,
        // bukan back() ke alamat lama yang sudah tidak ada (404).
        return redirect()->route('admin.products.edit', $product)->with('success', 'Perubahan produk disimpan.');
    }

    public function destroy(Product $product)
    {
        $images = $product->images ?? [];
        $product->delete();
        $this->deleteImageFiles($images);

        return redirect()->route('admin.products.index')->with('success', "Produk {$product->name} dihapus.");
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        // Rapikan dulu sebelum validasi supaya cek SKU unik membandingkan bentuk yang sama dengan yang disimpan.
        $request->merge([
            'name' => is_string($request->name) ? trim(preg_replace('/\s+/', ' ', $request->name)) : $request->name,
            'sku' => is_string($request->sku) ? strtoupper(trim($request->sku)) : $request->sku,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:40', Rule::unique('products')->ignore($product?->id)],
            'category' => ['required', Rule::in(array_keys(Product::CATEGORIES))],
            'short_description' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight' => ['required', 'numeric', 'min:0.1'],
            'height' => ['nullable', 'string', 'max:50'],
            'width' => ['nullable', 'string', 'max:50'],
            'depth' => ['nullable', 'string', 'max:50'],
            'load_capacity' => ['nullable', 'string', 'max:50'],
            'material' => ['nullable', 'string', 'max:100'],
            'warranty' => ['nullable', 'string', 'max:50'],
            'specifications_text' => ['nullable', 'string'],
            'features_text' => ['nullable', 'string'],
            'included_text' => ['nullable', 'string'],
            'new_images' => ['nullable', 'array', 'max:6'],
            'new_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.\App\Support\Input::uploadLimitKb(3072)],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');
        $data['specifications'] = $this->parseSpecs($data['specifications_text'] ?? '');
        $data['features'] = $this->parseLines($data['features_text'] ?? '');
        $data['included'] = $this->parseLines($data['included_text'] ?? '');
        unset($data['specifications_text'], $data['features_text'], $data['included_text'], $data['new_images']);

        return $data;
    }

    /** Ubah teks "Label: Nilai" per baris menjadi array asosiatif. */
    private function parseSpecs(string $text): array
    {
        $specs = [];
        foreach ($this->parseLines($text) as $line) {
            [$label, $value] = array_pad(explode(':', $line, 2), 2, '');
            if (trim($label) !== '' && trim($value) !== '') {
                $specs[trim($label)] = trim($value);
            }
        }

        return $specs;
    }

    private function parseLines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
    }

    /** Simpan gambar ke public/uploads/products agar langsung bisa diakses tanpa storage:link. */
    private function uploadImages(Request $request): array
    {
        $paths = [];
        foreach ($request->file('new_images', []) as $file) {
            $name = Str::uuid().'.'.$file->extension();
            $file->move(public_path('uploads/products'), $name);
            $paths[] = 'uploads/products/'.$name;
        }

        return $paths;
    }

    /**
     * Hapus file gambar unggahan, kecuali yang masih dipakai sebagai foto di riwayat pesanan
     * (order_items menyimpan salinan path gambar saat pesanan dibuat).
     */
    private function deleteImageFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! is_string($path) || ! str_starts_with($path, 'uploads/products/') || str_contains($path, '..')) {
                continue;
            }
            if (OrderItem::where('product_image', $path)->exists()) {
                continue;
            }
            File::delete(public_path($path));
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        // Nama yang hanya berisi simbol menghasilkan slug kosong, dan "create" bentrok dengan halaman tambah produk.
        if ($base === '' || $base === 'create') {
            $base = trim('produk-'.$base, '-');
        }
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
