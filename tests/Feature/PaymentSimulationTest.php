<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentSimulationTest extends TestCase
{
    use RefreshDatabase;

    private function placeOrder(User $user, string $method): Order
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => 1500000, 'weight' => 5]);

        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->post('/checkout', [
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12120',
            'courier' => 'binusrack',
            'payment_method' => $method,
        ])->assertRedirect();

        return $user->orders()->latest('id')->firstOrFail();
    }

    public function test_va_payment_is_confirmed_automatically_without_proof(): void
    {
        $budi = User::factory()->create();
        $order = $this->placeOrder($budi, 'bca_va');
        $stockAfterCheckout = Product::first()->stock;

        $this->get("/orders/{$order->order_number}/payment")
            ->assertOk()->assertSee('Bayar Sekarang (Simulasi)')->assertSee('Sudah bayar tapi status belum berubah?');

        $this->post("/orders/{$order->order_number}/payment/simulate")
            ->assertRedirect("/orders/{$order->order_number}")
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertNull($order->payment_proof);
        $this->assertSame($stockAfterCheckout, Product::first()->stock, 'Stok tidak boleh berubah lagi saat bayar.');
        $this->assertTrue($order->trackings()->where('title', Order::AUTO_PAID_TITLE)->exists());

        $this->get("/orders/{$order->order_number}")->assertOk()->assertSee('Lunas (otomatis)');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get("/admin/orders/{$order->order_number}")
            ->assertOk()->assertSee('Otomatis (simulasi gateway)')->assertSee('Nomor resi');
    }

    public function test_qris_can_also_be_simulated(): void
    {
        $order = $this->placeOrder(User::factory()->create(), 'qris');

        $this->get("/orders/{$order->order_number}/payment")->assertSee('penyedia QRIS');
        $this->post("/orders/{$order->order_number}/payment/simulate")->assertSessionHas('success');
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_double_click_only_processes_once(): void
    {
        $order = $this->placeOrder(User::factory()->create(), 'mandiri_va');

        $this->post("/orders/{$order->order_number}/payment/simulate")->assertSessionHas('success');
        $this->post("/orders/{$order->order_number}/payment/simulate")
            ->assertRedirect("/orders/{$order->order_number}")
            ->assertSessionHas('info', 'Pembayaran pesanan ini sudah diterima.');

        $this->assertSame(1, $order->trackings()->where('title', Order::AUTO_PAID_TITLE)->count());

        // Halaman bayar setelah lunas mengarah ke detail pesanan, bukan menampilkan tombol lagi.
        $this->get("/orders/{$order->order_number}/payment")->assertRedirect("/orders/{$order->order_number}");
    }

    public function test_manual_transfer_still_needs_proof(): void
    {
        $order = $this->placeOrder(User::factory()->create(), 'transfer');

        $this->get("/orders/{$order->order_number}/payment")
            ->assertOk()->assertDontSee('Bayar Sekarang (Simulasi)')->assertSee('Sudah bayar? Unggah bukti pembayaran');

        $this->post("/orders/{$order->order_number}/payment/simulate")
            ->assertRedirect("/orders/{$order->order_number}/payment")
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_cannot_simulate_after_deadline_or_for_someone_else(): void
    {
        $budi = User::factory()->create();
        $order = $this->placeOrder($budi, 'bni_va');

        $this->actingAs(User::factory()->create())
            ->post("/orders/{$order->order_number}/payment/simulate")->assertNotFound();
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);

        $this->travel(25)->hours();
        $this->actingAs($budi)->post("/orders/{$order->order_number}/payment/simulate")
            ->assertRedirect("/orders/{$order->order_number}")
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_simulation_can_be_turned_off(): void
    {
        config(['binusrack.payment_simulation' => false]);
        $order = $this->placeOrder(User::factory()->create(), 'bri_va');

        $this->get("/orders/{$order->order_number}/payment")
            ->assertOk()->assertDontSee('Bayar Sekarang (Simulasi)')->assertSee('Sudah bayar? Unggah bukti pembayaran');
        $this->post("/orders/{$order->order_number}/payment/simulate")->assertNotFound();
    }
}
