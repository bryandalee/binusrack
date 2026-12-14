<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rack Demo 42U',
            'sku' => 'BR-DEMO-01',
            'category' => array_key_first(Product::CATEGORIES),
            'short_description' => 'Rack untuk demo.',
            'description' => 'Deskripsi lengkap rack demo.',
            'price' => 2500500,
            'stock' => 5,
            'weight' => 12.5,
            'specifications_text' => "Tinggi: 42U\nWarna: Hitam",
            'features_text' => "Pintu kaca\nKunci",
            'included_text' => 'Kunci 2 buah',
        ], $overrides);
    }

    public function test_renaming_a_product_redirects_to_its_new_address(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/products', $this->payload(['name' => '12341432']))
            ->assertRedirect('/admin/products/12341432/edit');

        $response = $this->put('/admin/products/12341432', $this->payload(['name' => 'Barang Baru']));

        // Dulu kembali ke /admin/products/12341432/edit yang sudah tidak ada (404).
        $response->assertRedirect('/admin/products/barang-baru/edit')->assertSessionHas('success');
        $this->followRedirects($response)->assertOk()->assertSee('Barang Baru');
        $this->get('/products/barang-baru')->assertOk();
        $this->get('/admin/products/12341432/edit')->assertNotFound();
    }

    public function test_update_without_renaming_keeps_the_address(): void
    {
        $this->actingAs($this->admin())->post('/admin/products', $this->payload());

        $this->put('/admin/products/rack-demo-42u', $this->payload(['stock' => 9, 'price' => 1999999]))
            ->assertRedirect('/admin/products/rack-demo-42u/edit');

        $product = Product::where('slug', 'rack-demo-42u')->firstOrFail();
        $this->assertSame(9, (int) $product->stock);
        $this->assertSame(1999999.0, (float) $product->price);
    }

    public function test_odd_product_names_still_get_a_working_address(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/products', $this->payload(['name' => '!!!', 'sku' => 'X-1']))->assertRedirect('/admin/products/produk/edit');
        $this->post('/admin/products', $this->payload(['name' => '###', 'sku' => 'X-2']))->assertRedirect('/admin/products/produk-2/edit');
        $this->post('/admin/products', $this->payload(['name' => 'Create', 'sku' => 'X-3']))->assertRedirect('/admin/products/produk-create/edit');
        $this->get('/admin/products/create')->assertOk()->assertSee('Tambah Produk');
        $this->get('/products/produk-create')->assertOk();
    }

    public function test_same_name_gets_a_numbered_address_and_sku_is_unique_ignoring_case(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/products', $this->payload())->assertRedirect('/admin/products/rack-demo-42u/edit');
        $this->post('/admin/products', $this->payload(['sku' => 'br-demo-02']))->assertRedirect('/admin/products/rack-demo-42u-2/edit');
        $this->assertDatabaseHas('products', ['slug' => 'rack-demo-42u-2', 'sku' => 'BR-DEMO-02']);

        // SKU sama tapi beda huruf besar/kecil: ditolak dengan pesan, bukan error 500.
        $this->from('/admin/products/create')
            ->post('/admin/products', $this->payload(['sku' => ' br-demo-01 ']))
            ->assertRedirect('/admin/products/create')
            ->assertSessionHasErrors('sku');
    }

    public function test_invalid_update_returns_to_form_with_errors(): void
    {
        $this->actingAs($this->admin())->post('/admin/products', $this->payload());

        $this->from('/admin/products/rack-demo-42u/edit')
            ->put('/admin/products/rack-demo-42u', $this->payload(['name' => '', 'price' => -5]))
            ->assertRedirect('/admin/products/rack-demo-42u/edit')
            ->assertSessionHasErrors(['name', 'price']);
    }

    public function test_deleting_a_product_keeps_order_history_and_its_photo(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();

        File::ensureDirectoryExists(public_path('uploads/products'));
        $photo = 'uploads/products/test-keep-'.uniqid().'.jpg';
        File::put(public_path($photo), 'x');

        $product = Product::factory()->create(['images' => [$photo], 'image' => $photo, 'stock' => 3]);
        $order = Order::create([
            'order_number' => 'BR-TEST-0001', 'user_id' => $customer->id, 'status' => 'pending_payment',
            'recipient_name' => 'Budi', 'recipient_phone' => '0812', 'address' => 'Jl. A', 'province' => 'DKI Jakarta',
            'city' => 'Jakarta', 'postal_code' => '12120', 'courier' => 'binusrack', 'courier_service' => 'Reguler',
            'payment_method' => 'bca_va', 'subtotal' => 100, 'shipping_cost' => 0, 'total' => 100,
            'total_weight' => 1, 'payment_deadline' => now()->addDay(),
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'product_sku' => $product->sku,
            'product_image' => $photo, 'price' => 100, 'quantity' => 1, 'subtotal' => 100,
        ]);

        $this->actingAs($admin)->delete("/admin/products/{$product->slug}")->assertRedirect('/admin/products');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertFileExists(public_path($photo), 'Foto yang dipakai riwayat pesanan tidak boleh ikut terhapus.');
        $this->actingAs($customer)->get('/orders/BR-TEST-0001')->assertOk()->assertSee($product->name);
        $this->actingAs($admin)->get('/admin/orders/BR-TEST-0001')->assertOk();

        File::delete(public_path($photo));
    }

    public function test_customers_cannot_open_admin_product_pages(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/admin/products')->assertForbidden();
        $this->put("/admin/products/{$product->slug}", $this->payload())->assertForbidden();
        $this->delete("/admin/products/{$product->slug}")->assertForbidden();
    }
}
