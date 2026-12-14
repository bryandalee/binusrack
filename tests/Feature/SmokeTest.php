<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Buka setiap halaman dengan data demo (seeder) sebagai tamu, pembeli, dan admin.
 * Tujuannya menangkap error 500 atau teks Blade yang bocor sebelum demo.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function assertPageFine(string $url, int $status = 200): void
    {
        $response = $this->get($url);
        $this->assertSame($status, $response->status(), "{$url} mengembalikan {$response->status()}");

        if ($status === 200) {
            $html = $response->getContent();
            foreach (['{{', '}}', '@endif', '@foreach', 'Undefined', 'ErrorException', 'App\\Models'] as $leak) {
                $this->assertStringNotContainsString($leak, $this->visibleText($html), "{$url} menampilkan teks mentah: {$leak}");
            }
        }
    }

    /** Teks yang terlihat pengguna (tanpa isi <script>/<style> dan atribut x-data Alpine). */
    private function visibleText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#si', '', $html);

        return html_entity_decode(strip_tags($html));
    }

    public function test_public_pages_as_guest(): void
    {
        foreach (['/', '/about', '/contact', '/products', '/simulasi-rack', '/lacak-pesanan', '/kredit-gambar', '/login', '/register'] as $url) {
            $this->assertPageFine($url);
        }

        foreach (Product::all() as $product) {
            $this->assertPageFine("/products/{$product->slug}");
        }
        foreach (array_keys(Product::CATEGORIES) as $category) {
            $this->assertPageFine("/products?category={$category}");
        }
        $this->assertPageFine('/products?search=rack&sort=price_asc');
        $this->assertPageFine('/products?search=tidak-ada-yang-cocok-xyz');
        $this->assertPageFine('/products/produk-yang-tidak-ada', 404);

        $order = Order::whereNotNull('tracking_number')->first();
        $this->assertPageFine('/lacak-pesanan?q='.$order->tracking_number);
        $this->assertPageFine('/lacak-pesanan?q='.$order->order_number);
        $this->assertPageFine('/lacak-pesanan?q=TIDAKADA123');

        foreach (['/cart', '/checkout', '/orders', '/account', '/admin'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_every_customer_page_for_every_order_status(): void
    {
        $budi = User::where('email', 'budi@binusrack.test')->firstOrFail();
        $this->actingAs($budi);

        foreach (['/', '/products', '/cart', '/orders', '/account', '/simulasi-rack', '/contact'] as $url) {
            $this->assertPageFine($url);
        }
        $this->get('/checkout')->assertRedirect(); // keranjang kosong -> dialihkan
        $this->get('/admin')->assertForbidden();

        $this->post('/cart', ['product_id' => Product::where('stock', '>', 2)->first()->id, 'quantity' => 1]);
        $this->assertPageFine('/cart');
        $this->assertPageFine('/checkout');

        foreach (Order::where('user_id', '!=', $budi->id)->get()->merge($budi->orders()->get()) as $order) {
            $own = $order->user_id === $budi->id;
            $this->assertPageFine("/orders/{$order->order_number}", $own ? 200 : 404);
            if ($own && in_array($order->status->value, ['pending_payment', 'waiting_verification'], true)) {
                $this->assertPageFine("/orders/{$order->order_number}/payment");
            } elseif ($own) {
                // Pesanan yang sudah lewat tahap bayar diarahkan ke detail pesanan.
                $this->get("/orders/{$order->order_number}/payment")->assertRedirect("/orders/{$order->order_number}");
            }
        }
    }

    public function test_every_admin_page(): void
    {
        $this->actingAs(User::where('email', 'admin@binusrack.test')->firstOrFail());

        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/products/create', '/admin/customers', '/admin/messages', '/'] as $url) {
            $this->assertPageFine($url);
        }
        foreach (['pending_payment', 'waiting_verification', 'processing', 'shipped', 'delivered', 'completed', 'cancelled'] as $status) {
            $this->assertPageFine("/admin/orders?status={$status}");
        }
        $this->assertPageFine('/admin/orders?search=BR-');
        $this->assertPageFine('/admin/products?stock=low');
        $this->assertPageFine('/admin/customers?search=budi');

        foreach (Order::all() as $order) {
            $this->assertPageFine("/admin/orders/{$order->order_number}");
        }
        foreach (Product::all() as $product) {
            $this->assertPageFine("/admin/products/{$product->slug}/edit");
        }
        foreach (ContactMessage::all() as $message) {
            $this->assertPageFine("/admin/messages/{$message->id}");
        }
    }
}
