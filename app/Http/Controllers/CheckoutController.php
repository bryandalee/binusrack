<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\ShippingCalculator;
use App\Support\Input;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private ShippingCalculator $shipping) {}

    public function create(Request $request)
    {
        $mode = $this->mode($request);
        $items = $this->items($request, $mode);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        // Stok berubah sejak produk dimasukkan: perbaiki dulu di keranjang, jangan sampai gagal di akhir.
        $short = $items->first(fn ($i) => $i['quantity'] > $i['product']->stock);
        if ($short) {
            $message = $short['product']->stock > 0
                ? "Stok {$short['product']->name} tinggal {$short['product']->stock} unit. Sesuaikan jumlahnya dulu."
                : "{$short['product']->name} sedang habis. Hapus dari keranjang untuk melanjutkan.";

            return $mode === 'buy_now'
                ? redirect()->route('products.show', $short['product'])->with('error', $message)
                : redirect()->route('cart.index')->with('error', $message);
        }

        return view('checkout.create', [
            'mode' => $mode,
            'items' => $items,
            'subtotal' => $items->sum(fn ($i) => $i['product']->price * $i['quantity']),
            'weight' => $items->sum(fn ($i) => $i['product']->weight * $i['quantity']),
            'lastOrder' => $request->user()->orders()->latest()->first(),
            'provinces' => array_keys(config('binusrack.provinces')),
            'paymentMethods' => collect(config('binusrack.payment_methods'))->groupBy('group', preserveKeys: true),
        ]);
    }

    /** Endpoint AJAX: daftar ongkir berdasarkan provinsi & kota tujuan. */
    public function shipping(Request $request)
    {
        $request->validate([
            'province' => ['required', Rule::in(array_keys(config('binusrack.provinces')))],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $items = $this->items($request, $this->mode($request));
        $weight = $items->sum(fn ($i) => $i['product']->weight * $i['quantity']);
        $zone = $this->shipping->zoneFor($request->province, $request->city);

        return response()->json([
            'zone' => $zone,
            'zone_label' => config('binusrack.zones.'.$zone),
            'weight' => round($weight, 1),
            'quotes' => $this->shipping->quotes($weight, $zone),
        ]);
    }

    public function store(Request $request)
    {
        // Form "Beli Sekarang" dikirim dua kali (klik ganda / tombol Back): sesi beli sekarang sudah
        // dipakai pesanan pertama. Jangan diam-diam beralih ke isi keranjang.
        if ($request->input('mode') === 'buy_now' && ! $request->session()->has('buy_now')) {
            return redirect()->route('orders.index')->with('info', 'Pesanan Beli Sekarang ini sudah dibuat sebelumnya. Cek di Pesanan Saya.');
        }

        $request->merge(['recipient_phone' => Input::phone($request->input('recipient_phone'))]);

        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'address' => ['required', 'string', 'max:500'],
            'province' => ['required', Rule::in(array_keys(config('binusrack.provinces')))],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'digits:5'],
            'notes' => ['nullable', 'string', 'max:500'],
            'courier' => ['required', Rule::in(array_keys(config('binusrack.couriers')))],
            'payment_method' => ['required', Rule::in(array_keys(config('binusrack.payment_methods')))],
        ], ['recipient_phone.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).']);

        $mode = $this->mode($request);
        $items = $this->items($request, $mode);

        if ($items->isEmpty()) {
            // Biasanya karena tombol "Buat Pesanan" terkirim dua kali: pesanan pertama sudah mengosongkan keranjang.
            $recent = $request->user()->orders()->where('created_at', '>=', now()->subMinutes(2))->latest()->first();

            return $recent
                ? redirect()->route('orders.payment', $recent)->with('info', 'Pesanan Anda sudah dibuat. Silakan selesaikan pembayaran.')
                : redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $weight = $items->sum(fn ($i) => $i['product']->weight * $i['quantity']);
        $zone = $this->shipping->zoneFor($data['province'], $data['city']);
        $quote = $this->shipping->quote($data['courier'], $weight, $zone);

        if (! $quote) {
            throw ValidationException::withMessages(['courier' => 'Kurir ini tidak melayani tujuan atau berat pesanan Anda. Pilih kurir lain.']);
        }

        $order = DB::transaction(function () use ($request, $data, $items, $weight, $quote) {
            $subtotal = 0;

            // Kunci baris produk agar stok tidak terjual dua kali.
            foreach ($items as $line) {
                $product = Product::lockForUpdate()->find($line['product']->id);
                if ($product->stock < $line['quantity']) {
                    throw ValidationException::withMessages(['items' => "Stok {$product->name} tersisa {$product->stock} unit. Silakan ubah jumlah pesanan."]);
                }
                $subtotal += $product->price * $line['quantity'];
            }

            $order = Order::create([
                ...$data,
                'order_number' => Order::generateNumber(),
                'user_id' => $request->user()->id,
                'status' => OrderStatus::PendingPayment,
                'courier_service' => $quote['service'],
                'shipping_eta' => $quote['eta'],
                'total_weight' => $weight,
                'shipping_cost' => $quote['cost'],
                'subtotal' => $subtotal,
                'total' => $subtotal + $quote['cost'],
                'payment_deadline' => now()->addHours(config('binusrack.payment_deadline_hours')),
            ]);

            foreach ($items as $line) {
                $product = $line['product'];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_image' => $product->images[0] ?? $product->image,
                    'price' => $product->price,
                    'quantity' => $line['quantity'],
                    'subtotal' => $product->price * $line['quantity'],
                ]);

                // Kurangi stok hanya jika masih cukup (aman walau dua pembeli checkout di detik yang sama).
                $taken = Product::whereKey($product->id)->where('stock', '>=', $line['quantity'])->decrement('stock', $line['quantity']);
                if (! $taken) {
                    throw ValidationException::withMessages(['items' => "Stok {$product->name} baru saja habis dibeli pelanggan lain. Silakan ubah jumlah pesanan."]);
                }
            }

            $order->update(['payment_code' => $this->paymentCode($order)]);
            $order->addTracking('Pesanan dibuat', 'Menunggu pembayaran melalui '.$order->paymentMethod()['label'].'.', 'Online');

            return $order;
        });

        if ($mode === 'buy_now') {
            $request->session()->forget('buy_now');
        } else {
            $request->user()->cartItems()->whereIn('product_id', $items->pluck('product.id'))->delete();
        }

        return redirect()->route('orders.payment', $order)->with('success', 'Pesanan berhasil dibuat! Selesaikan pembayaran sebelum batas waktu.');
    }

    private function mode(Request $request): string
    {
        return $request->input('mode') === 'buy_now' && $request->session()->has('buy_now') ? 'buy_now' : 'cart';
    }

    /** @return Collection<int, array{product: Product, quantity: int}> */
    private function items(Request $request, string $mode): Collection
    {
        if ($mode === 'buy_now') {
            $buyNow = $request->session()->get('buy_now');
            $product = Product::find($buyNow['product_id']);

            return $product ? collect([['product' => $product, 'quantity' => (int) $buyNow['quantity']]]) : collect();
        }

        return $request->user()->cartItems()->with('product')->get()
            ->map(fn ($item) => ['product' => $item->product, 'quantity' => $item->quantity]);
    }

    private function paymentCode(Order $order): ?string
    {
        $method = $order->paymentMethod();

        return match ($method['type']) {
            'va' => $method['prefix'].str_pad((string) $order->id, 4, '0', STR_PAD_LEFT).substr(preg_replace('/\D/', '', $order->recipient_phone), -7),
            'qris' => 'QRIS'.now()->format('ymdHis').$order->id,
            default => null,
        };
    }
}
