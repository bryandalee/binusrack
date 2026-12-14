<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ShippingCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Contoh pesanan dengan berbagai status agar dashboard admin,
 * halaman "Pesanan Saya", dan halaman lacak pesanan langsung berisi data.
 */
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $shipping = app(ShippingCalculator::class);
        $customers = User::where('role', User::ROLE_CUSTOMER)->get()->keyBy('email');

        $scenarios = [
            // [email, [sku => qty], status, hari lalu, provinsi, kota, kurir, metode bayar]
            ['budi@binusrack.test', ['BR-CR42610' => 1, 'BR-SPDU24' => 1], OrderStatus::Shipped, 3, 'DKI Jakarta', 'Jakarta Selatan', 'binusrack', 'bca_va'],
            ['budi@binusrack.test', ['BR-WM645' => 2, 'BR-PP24C6' => 2], OrderStatus::PendingPayment, 0, 'Jawa Barat', 'Bandung', 'jne_trucking', 'mandiri_va'],
            ['budi@binusrack.test', ['BR-FS155' => 3, 'BR-CM1U' => 4], OrderStatus::Delivered, 12, 'DKI Jakarta', 'Jakarta Barat', 'jne_reg', 'qris'],
            ['siti@contoh.test', ['BR-CR2768G' => 2], OrderStatus::WaitingVerification, 1, 'Jawa Timur', 'Surabaya', 'jnt_cargo', 'transfer'],
            ['andi@contoh.test', ['BR-OR4P42' => 3, 'BR-PDU12C' => 3], OrderStatus::Processing, 2, 'Banten', 'Kota Tangerang', 'deliveree', 'bni_va'],
            ['dewi@contoh.test', ['BR-CAC-D12' => 1], OrderStatus::Delivered, 9, 'DKI Jakarta', 'Jakarta Pusat', 'binusrack', 'transfer'],
            ['rizky@contoh.test', ['BR-WM945' => 1, 'BR-FAN4T' => 1], OrderStatus::Cancelled, 6, 'Sumatera Utara', 'Medan', 'sicepat_gokil', 'bri_va'],
            ['siti@contoh.test', ['BR-MPDU16' => 2, 'BR-RS700' => 2], OrderStatus::Delivered, 5, 'Jawa Tengah', 'Semarang', 'jne_reg', 'qris'],
            ['andi@contoh.test', ['BR-CR45811' => 2], OrderStatus::Shipped, 4, 'Bali', 'Denpasar', 'jne_trucking', 'bca_va'],
        ];

        foreach ($scenarios as $i => [$email, $lines, $status, $daysAgo, $province, $city, $courier, $method]) {
            $user = $customers[$email];
            $createdAt = Carbon::now()->subDays($daysAgo)->setTime(9 + $i, 15);
            $products = Product::whereIn('sku', array_keys($lines))->get()->keyBy('sku');

            $subtotal = 0;
            $weight = 0;
            foreach ($lines as $sku => $qty) {
                $subtotal += $products[$sku]->price * $qty;
                $weight += $products[$sku]->weight * $qty;
            }

            $zone = $shipping->zoneFor($province, $city);
            $quote = $shipping->quote($courier, $weight, $zone) ?? $shipping->quotes($weight, $zone)[0];
            $paymentConfig = config("binusrack.payment_methods.{$method}");

            $order = Order::create([
                'order_number' => 'BR-'.$createdAt->format('ymd').'-'.strtoupper(substr(md5($email.$i), 0, 4)),
                'user_id' => $user->id,
                'status' => $status,
                'recipient_name' => $user->name,
                'recipient_phone' => $user->phone,
                'address' => 'Jl. Contoh Alamat No. '.(10 + $i * 7).', RT 0'.($i % 9 + 1).'/RW 0'.($i % 5 + 1),
                'city' => $city,
                'province' => $province,
                'postal_code' => (string) (10110 + $i * 1111),
                'courier' => $quote['code'],
                'courier_service' => $quote['service'],
                'shipping_eta' => $quote['eta'],
                'total_weight' => $weight,
                'shipping_cost' => $quote['cost'],
                'payment_method' => $method,
                'payment_code' => ($paymentConfig['prefix'] ?? '').str_pad((string) (81234567890 + $i), 11, '0', STR_PAD_LEFT),
                'payment_deadline' => $createdAt->copy()->addHours(config('binusrack.payment_deadline_hours')),
                'subtotal' => $subtotal,
                'total' => $subtotal + $quote['cost'],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($lines as $sku => $qty) {
                $product = $products[$sku];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_image' => $product->images[0] ?? null,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $product->price * $qty,
                ]);
            }

            $this->buildTimeline($order, $status, $createdAt, $city, $quote['code']);
        }
    }

    private function buildTimeline(Order $order, OrderStatus $status, Carbon $at, string $city, string $courier): void
    {
        $events = [[OrderStatus::PendingPayment, 'Pesanan dibuat', 'Menunggu pembayaran dari pembeli.', 'Online', $at]];

        if ($status === OrderStatus::Cancelled) {
            $events[] = [OrderStatus::Cancelled, 'Pesanan dibatalkan', 'Pembayaran tidak diterima hingga batas waktu.', null, $at->copy()->addDay()];
        }

        if ($status->step() >= 2) {
            $events[] = [OrderStatus::WaitingVerification, 'Bukti pembayaran diunggah', 'Pembayaran sedang diverifikasi tim finance.', 'Online', $at->copy()->addHours(2)];
        }

        if ($status->step() >= 3) {
            $events[] = [OrderStatus::Processing, 'Pembayaran terverifikasi', 'Pesanan diteruskan ke gudang untuk dikemas.', 'Gudang BinusRack, Jakarta', $at->copy()->addHours(5)];
            $order->update(['paid_at' => $at->copy()->addHours(5)]);
        }

        if ($status->step() >= 4) {
            $prefix = config("binusrack.couriers.{$courier}.tracking_prefix", 'BR');
            $resi = $prefix.$at->format('ymd').str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
            $events[] = [OrderStatus::Shipped, 'Pesanan dikirim', "Diserahkan ke kurir dengan nomor resi {$resi}.", 'Gudang BinusRack, Jakarta', $at->copy()->addDay()];
            $events[] = [OrderStatus::Shipped, 'Dalam perjalanan', 'Paket sedang menuju kota tujuan.', 'Hub Transit Cakung', $at->copy()->addDay()->addHours(6)];
            $order->update(['tracking_number' => $resi, 'shipped_at' => $at->copy()->addDay()]);
        }

        if ($status->step() >= 5) {
            $events[] = [OrderStatus::Shipped, 'Tiba di kota tujuan', 'Paket diteruskan ke kurir pengantar.', $city, $at->copy()->addDays(2)];
            $events[] = [OrderStatus::Delivered, 'Pesanan diterima', 'Diterima oleh '.$order->recipient_name.'.', $city, $at->copy()->addDays(2)->addHours(5)];
            $order->update(['delivered_at' => $at->copy()->addDays(2)->addHours(5)]);
        }

        if ($status === OrderStatus::Cancelled) {
            $order->update(['cancelled_at' => $at->copy()->addDay()]);
        }

        foreach ($events as [$s, $title, $desc, $location, $time]) {
            $order->trackings()->create([
                'status' => $s->value,
                'title' => $title,
                'description' => $desc,
                'location' => $location,
                'happened_at' => $time,
            ]);
        }
    }
}
