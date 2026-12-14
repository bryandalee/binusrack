<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public const SORTS = [
        'popular' => 'Paling Populer',
        'newest' => 'Terbaru',
        'price_asc' => 'Harga Terendah',
        'price_desc' => 'Harga Tertinggi',
        'name' => 'Nama A–Z',
    ];

    public function index(Request $request)
    {
        $categories = Product::CATEGORIES;
        $activeCategory = array_key_exists((string) $request->category, $categories) ? $request->category : null;
        $sort = array_key_exists((string) $request->sort, self::SORTS) ? $request->sort : 'popular';
        $search = mb_substr(trim((string) $request->search), 0, 100);

        // Harga: abaikan nilai negatif/bukan angka, dan tukar bila minimum > maksimum.
        $min = is_numeric($request->min_price) && $request->min_price >= 0 ? (int) $request->min_price : null;
        $max = is_numeric($request->max_price) && $request->max_price >= 0 ? (int) $request->max_price : null;
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $query = Product::query()
            ->when($activeCategory, fn ($q) => $q->where('category', $activeCategory))
            ->search($search)
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->when($min !== null, fn ($q) => $q->where('price', '>=', $min))
            ->when($max !== null, fn ($q) => $q->where('price', '<=', $max));

        match ($sort) {
            'newest' => $query->latest(),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name' => $query->orderBy('name'),
            // Populer: unggulan dulu, lalu urutan kategori seperti di menu, lalu harga.
            default => $query->orderByDesc('is_featured')
                ->orderByRaw("CASE category WHEN 'close-rack' THEN 1 WHEN 'wallmount-rack' THEN 2 WHEN 'open-rack' THEN 3 WHEN 'smart-pdu' THEN 4 WHEN 'aisle-containment' THEN 5 ELSE 6 END")
                ->orderBy('price'),
        };

        $products = $query->paginate(12)->withQueryString();

        // Nomor halaman melebihi jumlah halaman (mis. ?page=99): arahkan ke halaman terakhir.
        if ($products->isEmpty() && $products->currentPage() > 1 && $products->total() > 0) {
            return redirect($products->url($products->lastPage()));
        }
        $categoryCounts = Product::selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'activeCategory' => $activeCategory,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'search' => $search,
        ]);
    }

    public function show(Product $product)
    {
        $related = Product::where('category', $product->category)
            ->whereKeyNot($product->id)
            ->orderByDesc('is_featured')
            ->take(4)
            ->get();

        $accessories = $product->category === 'accessories'
            ? collect()
            : Product::where('category', 'accessories')->take(3)->get();

        return view('products.show', compact('product', 'related', 'accessories'));
    }
}
