<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Semua halaman publik bisa dibuka dengan data seeder lengkap. */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render(): void
    {
        $product = Product::where('sku', 'BR-CR42610')->first();
        $order = Order::whereNotNull('tracking_number')->first();

        foreach ([
            '/',
            '/products',
            '/products?category=close-rack&sort=price_asc',
            '/products?search=42U&in_stock=1&min_price=1000000',
            '/products/'.$product->slug,
            '/about',
            '/contact',
            '/kredit-gambar',
            '/lacak-pesanan',
            '/lacak-pesanan?q='.$order->order_number,
            '/lacak-pesanan?q='.$order->tracking_number,
            '/lacak-pesanan?q=TIDAK-ADA',
            '/login',
            '/register',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_product_detail_shows_specs_and_no_availability_button(): void
    {
        $product = Product::where('sku', 'BR-CR42610')->first();

        $this->get('/products/'.$product->slug)
            ->assertOk()
            ->assertSee('Ketebalan Plat')
            ->assertSee('Kapasitas Beban Statis')
            ->assertSee('Tambah ke Keranjang')
            ->assertSee('Beli Sekarang')
            ->assertDontSee('Tanya Ketersediaan');
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->get('/products/tidak-ada')->assertNotFound()->assertSee('Slot rack ini kosong');
    }

    public function test_contact_form_is_stored(): void
    {
        $this->post('/contact', [
            'name' => 'Rina', 'email' => 'rina@contoh.test', 'subject' => 'Konsultasi Produk',
            'message' => 'Butuh rekomendasi rack untuk 10 server.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', ['email' => 'rina@contoh.test']);
    }
}
