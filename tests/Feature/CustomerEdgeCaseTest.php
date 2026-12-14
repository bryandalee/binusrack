<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Kasus-kasus "aneh" yang biasa dicoba saat user testing sebagai pembeli.
 */
class CustomerEdgeCaseTest extends TestCase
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

    private function placeOrder(User $user, Product $product, int $qty = 1): Order
    {
        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => $qty]);
        $this->post('/checkout', $this->address());

        return $user->orders()->latest('id')->first();
    }

    // ---------------------------------------------------------------- Akun

    public function test_email_with_capital_letters_and_spaces_still_logs_in(): void
    {
        User::factory()->create(['email' => 'budi@binusrack.test']);

        $this->post('/login', ['email' => '  Budi@BinusRack.TEST ', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_register_normalizes_email_and_phone_and_rejects_duplicates(): void
    {
        $form = [
            'name' => '  Siti Rahma ', 'email' => 'Siti@Mail.COM', 'phone' => '0812-3456 7890',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'terms' => '1',
        ];

        $this->post('/register', $form)->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'siti@mail.com', 'phone' => '081234567890', 'name' => 'Siti Rahma']);

        auth()->logout();
        $this->post('/register', [...$form, 'email' => 'SITI@mail.com'])
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk, atau gunakan email lain.']);
    }

    public function test_register_rejects_weak_or_mismatched_password_and_unchecked_terms(): void
    {
        $this->post('/register', [
            'name' => 'Andi', 'email' => 'andi@mail.com', 'phone' => '081234567890',
            'password' => 'abcdefgh', 'password_confirmation' => 'berbeda1',
        ])->assertSessionHasErrors(['password', 'terms']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_wrong_passwords(): void
    {
        User::factory()->create(['email' => 'budi@binusrack.test']);

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['email' => 'budi@binusrack.test', 'password' => 'salah']);
        }

        $this->post('/login', ['email' => 'budi@binusrack.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_is_sent_to_login_and_returns_to_the_product_page(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->from("/products/{$product->slug}")->post('/cart', ['product_id' => $product->id])->assertRedirect('/login');
        $this->get('/checkout')->assertRedirect('/login');
        $this->get('/orders')->assertRedirect('/login');
    }

    public function test_new_password_must_differ_and_current_password_must_match(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/account/password', ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah.']);
        $this->put('/account/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');
    }

    // ---------------------------------------------------------------- Keranjang

    public function test_adding_more_than_stock_is_capped_with_an_explanation(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $this->actingAs(User::factory()->create());

        $this->postJson('/cart', ['product_id' => $product->id, 'quantity' => 5])
            ->assertOk()
            ->assertJsonPath('item.quantity', 3)
            ->assertJsonPath('item.note', 'Stok tersisa 3 unit, jadi hanya 3 unit yang ditambahkan.');

        // Keranjang sudah berisi semua stok: tolak dengan pesan, bukan "berhasil"
        $this->postJson('/cart', ['product_id' => $product->id])
            ->assertStatus(422)
            ->assertJsonPath('message', "Keranjang Anda sudah berisi 3 unit {$product->name}, sama dengan stok yang tersedia.");
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $this->actingAs(User::factory()->create());

        foreach ([0, -2, 'abc', 1.5] as $qty) {
            $this->post('/cart', ['product_id' => $product->id, 'quantity' => $qty])->assertSessionHasErrors('quantity');
        }
        $this->post('/cart', ['product_id' => 99999])->assertSessionHasErrors('product_id');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_updating_cart_quantity_above_stock_is_capped_and_explained(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 4]);
        $this->actingAs($user)->post('/cart', ['product_id' => $product->id]);
        $item = $user->cartItems()->first();

        $this->patch("/cart/{$item->id}", ['quantity' => 50])->assertSessionHas('info');
        $this->assertSame(4, $item->fresh()->quantity);

        $this->patch("/cart/{$item->id}", ['quantity' => 0])->assertSessionHasErrors('quantity');
    }

    public function test_customer_cannot_touch_someone_elses_cart_item(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create(['stock' => 4]);
        $this->actingAs($owner)->post('/cart', ['product_id' => $product->id]);
        $item = $owner->cartItems()->first();

        $this->actingAs(User::factory()->create());
        $this->patch("/cart/{$item->id}", ['quantity' => 2])->assertNotFound();
        $this->delete("/cart/{$item->id}")->assertNotFound();
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_out_of_stock_product_cannot_be_added_or_bought_now(): void
    {
        $product = Product::factory()->create(['stock' => 0]);
        $this->actingAs(User::factory()->create());

        $this->post('/cart', ['product_id' => $product->id])->assertSessionHas('error');
        $this->post('/cart', ['product_id' => $product->id, 'buy_now' => 1])->assertSessionHas('error');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_product_deleted_by_admin_disappears_from_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 4]);
        $this->actingAs($user)->post('/cart', ['product_id' => $product->id]);

        $product->delete();

        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertRedirect('/cart');
    }

    // ---------------------------------------------------------------- Checkout

    public function test_checkout_sends_customer_back_to_cart_when_stock_dropped(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);
        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => 4]);
        $product->update(['stock' => 2]);

        $this->get('/checkout')->assertRedirect('/cart')
            ->assertSessionHas('error', "Stok {$product->name} tinggal 2 unit. Sesuaikan jumlahnya dulu.");
    }

    public function test_double_clicking_create_order_makes_only_one_order(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);
        $this->actingAs($user)->post('/cart', ['product_id' => $product->id]);

        $this->post('/checkout', $this->address());
        $first = Order::first();
        $this->post('/checkout', $this->address())->assertRedirect("/orders/{$first->order_number}/payment");

        $this->assertSame(1, Order::count());
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_double_submitting_buy_now_does_not_order_the_cart(): void
    {
        $user = User::factory()->create();
        $inCart = Product::factory()->create(['stock' => 5]);
        $buyNow = Product::factory()->create(['stock' => 5]);
        $this->actingAs($user)->post('/cart', ['product_id' => $inCart->id]);
        $this->post('/cart', ['product_id' => $buyNow->id, 'buy_now' => 1]);

        $this->post('/checkout', $this->address(['mode' => 'buy_now']));
        $this->post('/checkout', $this->address(['mode' => 'buy_now']))->assertRedirect('/orders');

        $this->assertSame(1, Order::count());
        $this->assertSame(5, $inCart->fresh()->stock, 'Isi keranjang tidak boleh ikut terpesan');
        $this->assertSame(1, $user->cartItems()->count());
    }

    public function test_checkout_validation_for_bad_address_and_tampered_choices(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $this->actingAs(User::factory()->create())->post('/cart', ['product_id' => $product->id]);

        $this->post('/checkout', $this->address([
            'recipient_name' => '', 'recipient_phone' => '12345', 'postal_code' => '12a4',
            'province' => 'Negara Api', 'courier' => 'kurir_palsu', 'payment_method' => 'utang',
        ]))->assertSessionHasErrors(['recipient_name', 'recipient_phone', 'postal_code', 'province', 'courier', 'payment_method']);

        $this->assertSame(0, Order::count());
    }

    public function test_phone_with_dashes_and_spaces_is_accepted_at_checkout(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $this->actingAs(User::factory()->create())->post('/cart', ['product_id' => $product->id]);

        $this->post('/checkout', $this->address(['recipient_phone' => '+62 812-3456-7890']))->assertSessionHasNoErrors();
        $this->assertSame('+6281234567890', Order::first()->recipient_phone);
    }

    public function test_courier_that_cannot_serve_destination_or_weight_is_refused(): void
    {
        $this->actingAs(User::factory()->create());
        $heavy = Product::factory()->create(['stock' => 5, 'weight' => 40]);
        $this->post('/cart', ['product_id' => $heavy->id]);

        // Armada sendiri hanya Jabodetabek; JNE REG maksimal 30 kg
        $this->post('/checkout', $this->address(['province' => 'Bali', 'city' => 'Denpasar', 'courier' => 'binusrack']))->assertSessionHasErrors('courier');
        $this->post('/checkout', $this->address(['courier' => 'jne_reg']))->assertSessionHasErrors('courier');
        $this->assertSame(0, Order::count());
    }

    public function test_last_unit_cannot_be_sold_twice(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        $budi = User::factory()->create();
        $siti = User::factory()->create();

        // Keduanya sempat memasukkan unit terakhir ke keranjang
        $this->actingAs($budi)->post('/cart', ['product_id' => $product->id]);
        $this->actingAs($siti)->post('/cart', ['product_id' => $product->id]);

        $this->actingAs($budi)->post('/checkout', $this->address());
        $this->actingAs($siti)->post('/checkout', $this->address())->assertSessionHasErrors('items');

        $this->assertSame(1, Order::count());
        $this->assertSame(0, $product->fresh()->stock);
    }

    // ---------------------------------------------------------------- Pembayaran & pesanan

    public function test_payment_proof_must_be_image_or_pdf_within_size_limit(): void
    {
        Storage::fake('local');
        $order = $this->placeOrder(User::factory()->create(), Product::factory()->create(['stock' => 5]));
        $url = "/orders/{$order->order_number}/payment";

        $this->post($url, [])->assertSessionHasErrors(['proof' => 'Unggah bukti pembayaran terlebih dahulu.']);
        $this->post($url, ['proof' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('proof');
        $this->post($url, ['proof' => UploadedFile::fake()->create('besar.jpg', 9000, 'image/jpeg')])->assertSessionHasErrors('proof');
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_uploading_after_deadline_explains_the_order_was_cancelled(): void
    {
        Storage::fake('local');
        $product = Product::factory()->create(['stock' => 5]);
        $order = $this->placeOrder(User::factory()->create(), $product, 2);

        $this->travel(25)->hours();
        $this->post("/orders/{$order->order_number}/payment", ['proof' => UploadedFile::fake()->create('bukti.jpg', 120, 'image/jpeg')])
            ->assertRedirect("/orders/{$order->order_number}")
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
        $this->get("/orders/{$order->order_number}/payment")->assertRedirect("/orders/{$order->order_number}");
    }

    public function test_cannot_upload_twice_while_waiting_for_verification(): void
    {
        Storage::fake('local');
        $order = $this->placeOrder(User::factory()->create(), Product::factory()->create(['stock' => 5]));
        $url = "/orders/{$order->order_number}/payment";

        $this->post($url, ['proof' => UploadedFile::fake()->create('bukti.jpg', 120, 'image/jpeg')]);
        $this->post($url, ['proof' => UploadedFile::fake()->create('bukti2.jpg', 120, 'image/jpeg')])->assertSessionHas('info');
        $this->assertCount(1, Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_cancel_rules_follow_order_status(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = $this->placeOrder(User::factory()->create(), $product);

        $this->post("/orders/{$order->order_number}/cancel")->assertSessionHas('success');
        // Klik batal lagi dari halaman lama
        $this->post("/orders/{$order->order_number}/cancel")->assertSessionHas('error', 'Pesanan ini sudah dibatalkan sebelumnya.');
        $this->assertSame(5, $product->fresh()->stock, 'Stok tidak boleh dikembalikan dua kali');

        // Sudah diproses admin: pembeli tidak bisa membatalkan atau konfirmasi terima
        $second = $this->placeOrder($order->user, $product);
        $second->update(['status' => OrderStatus::Processing]);
        $this->post("/orders/{$second->order_number}/cancel")->assertSessionHas('error');
        $this->post("/orders/{$second->order_number}/complete")->assertSessionHas('error');
        $this->assertSame(OrderStatus::Processing, $second->fresh()->status);
    }

    public function test_customer_cannot_open_or_act_on_another_customers_order(): void
    {
        Storage::fake('local');
        $order = $this->placeOrder(User::factory()->create(), Product::factory()->create(['stock' => 5]));

        $this->actingAs(User::factory()->create());
        $this->get("/orders/{$order->order_number}/payment")->assertNotFound();
        $this->post("/orders/{$order->order_number}/cancel")->assertNotFound();
        $this->post("/orders/{$order->order_number}/payment", ['proof' => UploadedFile::fake()->create('x.jpg', 120, 'image/jpeg')])->assertNotFound();
        $this->get("/orders/{$order->order_number}/proof")->assertNotFound();
        $this->get('/admin')->assertForbidden();
    }

    // ---------------------------------------------------------------- Katalog & lacak

    public function test_catalog_handles_odd_filters_and_pages(): void
    {
        $cheap = Product::factory()->create(['price' => 1000000, 'name' => 'Rack Murah']);
        $pricey = Product::factory()->create(['price' => 9000000, 'name' => 'Rack Mahal']);

        // Minimum > maksimum ditukar otomatis
        $this->get('/products?min_price=5000000&max_price=500000')->assertOk()->assertSee($cheap->name)->assertDontSee($pricey->name);
        $this->get('/products?min_price=-5&max_price=abc&sort=hack&category=palsu')->assertOk()->assertSee($pricey->name);
        $this->get('/products?search='.urlencode("'; DROP TABLE products; --"))->assertOk()->assertSee('Produk tidak ditemukan');
        $this->get('/products?page=99')->assertRedirect();
        $this->get('/products/produk-yang-tidak-ada')->assertNotFound();
    }

    public function test_tracking_is_case_and_space_insensitive_and_hides_private_data(): void
    {
        $order = $this->placeOrder(User::factory()->create(), Product::factory()->create(['stock' => 5]));

        $this->get('/lacak-pesanan?q='.urlencode(' '.strtolower($order->order_number).' '))
            ->assertOk()->assertSee($order->order_number)->assertDontSee('081234567890')->assertDontSee('Jl. Contoh No. 1');
        $this->get('/lacak-pesanan?q=BR-000000-XXXX')->assertOk()->assertSee('Pesanan tidak ditemukan');
    }
}
