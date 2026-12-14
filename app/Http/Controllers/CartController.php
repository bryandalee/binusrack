<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()->cartItems()->with('product')->latest()->get();
        $subtotal = $items->sum(fn (CartItem $item) => $item->subtotal);
        $weight = $items->sum(fn (CartItem $item) => $item->product->weight * $item->quantity);
        $hasStockIssue = $items->contains(fn (CartItem $item) => $item->quantity > $item->product->stock);

        $recommended = Product::where('category', 'accessories')
            ->whereNotIn('id', $items->pluck('product_id'))
            ->inRandomOrder()->take(4)->get();

        return view('cart.index', compact('items', 'subtotal', 'weight', 'hasStockIssue', 'recommended'));
    }

    /** Tambah ke keranjang, atau "Beli Sekarang" (langsung ke checkout tanpa mengubah keranjang). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $quantity = (int) ($data['quantity'] ?? 1);

        if (! $product->in_stock) {
            $message = "Maaf, {$product->name} sedang habis.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        if ($request->boolean('buy_now')) {
            $request->session()->put('buy_now', [
                'product_id' => $product->id,
                'quantity' => min($quantity, $product->stock),
            ]);

            $redirect = redirect()->route('checkout', ['mode' => 'buy_now']);

            return $quantity > $product->stock
                ? $redirect->with('info', "Stok {$product->name} tersisa {$product->stock} unit, jumlah pesanan disesuaikan.")
                : $redirect;
        }

        $item = CartItem::firstOrNew(['user_id' => $request->user()->id, 'product_id' => $product->id]);
        $before = $item->exists ? $item->quantity : 0;
        $addedQty = min($before + $quantity, $product->stock) - $before;

        // Keranjang sudah berisi semua stok yang ada: jangan pura-pura "berhasil".
        if ($addedQty <= 0) {
            $message = "Keranjang Anda sudah berisi {$before} unit {$product->name}, sama dengan stok yang tersedia.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $item->quantity = $before + $addedQty;
        $item->save();

        $added = [
            'name' => $product->name,
            'image' => $product->image_url,
            'price' => $product->formatted_price,
            'quantity' => $addedQty,
            'note' => $addedQty < $quantity
                ? "Stok tersisa {$product->stock} unit, jadi hanya {$addedQty} unit yang ditambahkan."
                : null,
        ];

        // Permintaan AJAX (animasi "terbang ke keranjang") cukup dibalas JSON tanpa reload halaman.
        if ($request->expectsJson()) {
            return response()->json([
                'message' => "{$product->name} ditambahkan ke keranjang.",
                'count' => (int) $request->user()->cartItems()->sum('quantity'),
                'item' => $added,
            ]);
        }

        return back()->with('cart_added', $added);
    }

    /** Tambah beberapa produk sekaligus (dipakai Simulasi Rack 3D: rack + aksesoris). */
    public function storeMany(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $added = 0;
        $skipped = [];
        foreach ($data['items'] as $line) {
            $product = Product::find($line['product_id']);
            if (! $product->in_stock) {
                $skipped[] = $product->name;

                continue;
            }

            $item = CartItem::firstOrNew(['user_id' => $request->user()->id, 'product_id' => $product->id]);
            $item->quantity = min(($item->exists ? $item->quantity : 0) + (int) $line['quantity'], $product->stock);
            $item->save();
            $added++;
        }

        $redirect = redirect()->route('cart.index')->with('success', "{$added} produk dari Simulasi Rack 3D masuk ke keranjang.");

        return $skipped
            ? $redirect->with('info', 'Stok habis, tidak dimasukkan: '.implode(', ', $skipped).'.')
            : $redirect;
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $this->authorizeItem($request, $cartItem);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:999']], [
            'quantity.min' => 'Jumlah minimal 1. Untuk mengeluarkan produk, tekan tombol hapus.',
        ]);
        $product = $cartItem->product;
        $cartItem->update(['quantity' => min($data['quantity'], max($product->stock, 1))]);

        if ($product->stock < 1) {
            return back()->with('error', "{$product->name} sedang habis. Hapus dari keranjang untuk melanjutkan checkout.");
        }

        return $data['quantity'] > $product->stock
            ? back()->with('info', "Stok {$product->name} tersisa {$product->stock} unit, jumlah disesuaikan.")
            : back();
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        $this->authorizeItem($request, $cartItem);
        $name = $cartItem->product->name;
        $cartItem->delete();

        return back()->with('success', "{$name} dihapus dari keranjang.");
    }

    private function authorizeItem(Request $request, CartItem $cartItem): void
    {
        abort_unless($cartItem->user_id === $request->user()->id, 404);
    }
}
