<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_or_outdated_admin_actions_show_a_message_instead_of_an_error_page(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@binusrack.test')->firstOrFail();
        $order = Order::where('status', OrderStatus::WaitingVerification)->firstOrFail();
        $url = "/admin/orders/{$order->order_number}";

        $this->actingAs($admin)->from($url)->post("{$url}/verify")->assertRedirect($url)->assertSessionHas('success');

        // Klik "Verifikasi" kedua kali (double click / halaman lama)
        $this->from($url)->post("{$url}/verify")->assertRedirect($url)->assertSessionHas('error');
        $this->from($url)->post("{$url}/reject", ['payment_note' => 'x'])->assertRedirect($url)->assertSessionHas('error');
        $this->from($url)->post("{$url}/deliver")->assertRedirect($url)->assertSessionHas('error');
        $this->from($url)->post("{$url}/track", ['title' => 'x'])->assertRedirect($url)->assertSessionHas('error');

        $this->from($url)->post("{$url}/ship", ['tracking_number' => 'RESI1'])->assertSessionHas('success');
        $this->from($url)->post("{$url}/ship", ['tracking_number' => 'RESI2'])->assertSessionHas('error');
        $this->assertSame('RESI1', $order->fresh()->tracking_number);

        $this->from($url)->post("{$url}/deliver")->assertSessionHas('success');
        $this->from($url)->post("{$url}/cancel")->assertRedirect($url)->assertSessionHas('error');
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);

        $this->get($url)->assertOk();
    }
}
