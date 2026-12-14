<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_simulator_page_renders_with_rack_data(): void
    {
        $this->get('/simulasi-rack')
            ->assertOk()
            ->assertSee('Simulasi Rack 3D')
            ->assertSee('data-rack-simulator', false)
            ->assertSee('"usableDepth":820', false)
            ->assertSee('Cluster GPU / AI');
    }

    public function test_rack_specs_are_parsed_for_the_simulator(): void
    {
        $close = Product::where('sku', 'BR-CR42610')->first()->simulatorSpec();
        $this->assertSame(['close', 42, 600, 1000, 820, 1000, 'perforated'], [$close['type'], $close['units'], $close['width'], $close['depth'], $close['usableDepth'], $close['load'], $close['door']]);

        $wall = Product::where('sku', 'BR-WM945')->first()->simulatorSpec();
        $this->assertSame(['wallmount', 9, 350, 60, 'glass'], [$wall['type'], $wall['units'], $wall['usableDepth'], $wall['load'], $wall['door']]);

        $twoPost = Product::where('sku', 'BR-OR2P42')->first()->simulatorSpec();
        $this->assertSame(['open2', 500], [$twoPost['type'], $twoPost['usableDepth']]);

        $adjustable = Product::where('sku', 'BR-OR4P42')->first()->simulatorSpec();
        $this->assertSame(['open4', 900], [$adjustable['type'], $adjustable['usableDepth']]);

        $this->assertNull(Product::where('sku', 'BR-SPDU24')->first()->simulatorSpec(), 'PDU bukan rack');
    }

    public function test_rack_product_page_links_to_simulator(): void
    {
        $rack = Product::where('sku', 'BR-CR42610')->first();
        $pdu = Product::where('sku', 'BR-SPDU24')->first();

        $this->get('/products/'.$rack->slug)->assertSee('Uji muat di Simulasi Rack 3D');
        $this->get('/products/'.$pdu->slug)->assertDontSee('Uji muat di Simulasi Rack 3D');
    }

    public function test_simulator_configuration_can_be_added_to_cart(): void
    {
        $user = User::factory()->create();
        $rack = Product::where('sku', 'BR-CR32610')->first();
        $patch = Product::where('sku', 'BR-PP24C6')->first();

        $this->actingAs($user)->post('/cart/bulk', ['items' => [
            ['product_id' => $rack->id, 'quantity' => 1],
            ['product_id' => $patch->id, 'quantity' => 2],
        ]])->assertRedirect('/cart')->assertSessionHas('success');

        $this->assertSame(2, $user->cartItems()->count());
        $this->assertSame(2, $user->cartItems()->where('product_id', $patch->id)->value('quantity'));
    }
}
