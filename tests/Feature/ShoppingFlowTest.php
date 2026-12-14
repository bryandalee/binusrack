<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ShippingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShoppingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function address(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12120',
            'courier' => 'binusrack',
            'payment_method' => 'bca_va',
        ], $overrides);
    }

    public function test_full_cart_checkout_payment_and_fulfilment_flow(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->category('close-rack')->create(['stock' => 10, 'price' => 5000000, 'weight' => 50]);

        // Tambah ke keranjang lalu ubah jumlah
        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHas('cart_added');
        $item = $user->cartItems()->first();
        $this->patch("/cart/{$item->id}", ['quantity' => 3])->assertRedirect();
        $this->assertSame(3, $item->fresh()->quantity);
        $this->get('/cart')->assertOk()->assertSee($product->name);
        $this->get('/checkout')->assertOk();

        // Ongkir via AJAX: Jakarta gratis dengan armada sendiri
        $this->getJson('/checkout/shipping?province=DKI+Jakarta&city=Jakarta+Selatan')
            ->assertOk()->assertJsonPath('zone', 0)->assertJsonPath('quotes.0.code', 'binusrack')->assertJsonPath('quotes.0.cost', 0);

        // Buat pesanan
        $response = $this->post('/checkout', $this->address());
        $order = Order::first();
        $response->assertRedirect("/orders/{$order->order_number}/payment");
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertEquals(15000000, (float) $order->total);
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(0, $user->cartItems()->count());
        $this->assertStringStartsWith('39012', $order->payment_code);
        $this->get("/orders/{$order->order_number}/payment")->assertOk()->assertSee('Nomor Virtual Account');

        // Upload bukti bayar
        $proof = UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf');
        $this->post("/orders/{$order->order_number}/payment", ['proof' => $proof])->assertRedirect("/orders/{$order->order_number}");
        $this->assertSame(OrderStatus::WaitingVerification, $order->fresh()->status);
        Storage::disk('local')->assertExists($order->fresh()->payment_proof);

        // Admin verifikasi, lalu kirim, lalu update tracking
        $this->actingAs($admin)->get("/admin/orders/{$order->order_number}")->assertOk();
        $this->post("/admin/orders/{$order->order_number}/verify")->assertRedirect();
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->post("/admin/orders/{$order->order_number}/ship", ['tracking_number' => 'BRX123'])->assertRedirect();
        $this->post("/admin/orders/{$order->order_number}/track", ['title' => 'Tiba di kota tujuan', 'location' => 'Jakarta'])->assertRedirect();
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        // Lacak publik dengan nomor resi
        $this->get('/lacak-pesanan?q=BRX123')->assertOk()->assertSee('Tiba di kota tujuan');

        // Pelanggan konfirmasi diterima
        $this->actingAs($user)->post("/orders/{$order->order_number}/complete")->assertRedirect();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertGreaterThanOrEqual(5, $order->trackings()->count());
    }

    public function test_buy_now_checks_out_single_product_without_touching_cart(): void
    {
        $user = User::factory()->create();
        $inCart = Product::factory()->create(['stock' => 5]);
        $buyNow = Product::factory()->category('smart-pdu')->create(['stock' => 5, 'weight' => 2]);

        $this->actingAs($user)->post('/cart', ['product_id' => $inCart->id]);
        $this->post('/cart', ['product_id' => $buyNow->id, 'quantity' => 2, 'buy_now' => 1])->assertRedirect('/checkout?mode=buy_now');
        $this->get('/checkout?mode=buy_now')->assertOk()->assertSee($buyNow->name)->assertDontSee($inCart->name);

        $this->post('/checkout', $this->address(['mode' => 'buy_now', 'province' => 'Bali', 'city' => 'Denpasar', 'courier' => 'jne_reg', 'payment_method' => 'qris']))->assertRedirect();

        $order = Order::first();
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(2, $order->items()->first()->quantity);
        $this->assertSame(1, $user->cartItems()->count(), 'Keranjang tidak boleh berubah saat Beli Sekarang');
    }

    public function test_cannot_order_more_than_stock_and_cancel_restocks(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 2, 'weight' => 5]);

        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $product->update(['stock' => 1]); // stok berkurang setelah masuk keranjang
        $this->post('/checkout', $this->address())->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());

        $product->update(['stock' => 2]);
        $this->post('/checkout', $this->address());
        $order = Order::first();
        $this->assertSame(0, $product->fresh()->stock);

        $this->post("/orders/{$order->order_number}/cancel")->assertRedirect();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_add_to_cart_via_ajax_returns_json_for_the_fly_animation(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($user)
            ->postJson('/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('item.name', $product->name);

        $product->update(['stock' => 0]);
        $this->postJson('/cart', ['product_id' => $product->id])->assertStatus(422);

        auth()->logout();
        $this->postJson('/cart', ['product_id' => $product->id])->assertUnauthorized();
    }

    public function test_unpaid_orders_past_deadline_are_cancelled_and_restocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create(['stock' => 4, 'weight' => 5]);

        $this->actingAs(User::factory()->create())->post('/cart', ['product_id' => $product->id, 'quantity' => 3]);
        $this->post('/checkout', $this->address());
        $first = Order::first();
        $this->assertSame(1, $product->fresh()->stock);

        // Lewat batas bayar: admin membuka dashboard, pesanan otomatis dibatalkan & stok kembali
        $this->travel(config('binusrack.payment_deadline_hours') + 1)->hours();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->assertSame(OrderStatus::Cancelled, $first->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);

        // Jadwal `orders:expire-unpaid` melakukan hal yang sama tanpa ada yang membuka halaman
        $this->actingAs(User::factory()->create())->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->post('/checkout', $this->address());
        $second = Order::latest('id')->first();
        $this->travel(config('binusrack.payment_deadline_hours') + 1)->hours();
        $this->artisan('orders:expire-unpaid')->expectsOutputToContain('1 pesanan kedaluwarsa')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $second->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_customers_cannot_see_other_customers_orders(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create(['stock' => 3]);
        $this->actingAs($owner)->post('/cart', ['product_id' => $product->id]);
        $this->post('/checkout', $this->address());
        $order = Order::first();

        $this->actingAs(User::factory()->create())->get("/orders/{$order->order_number}")->assertNotFound();
    }

    public function test_shipping_zones_and_courier_limits(): void
    {
        $calc = app(ShippingCalculator::class);

        $this->assertSame(0, $calc->zoneFor('Jawa Barat', 'Kota Bekasi'));
        $this->assertSame(1, $calc->zoneFor('Jawa Barat', 'Bandung'));
        $this->assertSame(4, $calc->zoneFor('Papua', 'Jayapura'));
        $this->assertNull($calc->quote('jne_reg', 45, 1), 'JNE REG maksimal 30 kg');
        $this->assertNull($calc->quote('binusrack', 10, 2), 'Armada sendiri hanya Jabodetabek');
        $this->assertSame(45000, $calc->quote('jne_trucking', 3, 1)['cost'], 'Berat minimum 10 kg × Rp4.500');
    }
}
