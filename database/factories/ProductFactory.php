<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->buildFor($this->faker->randomElement(array_keys(Product::CATEGORIES)));
    }

    /**
     * Force every attribute (name, sku, slug, height) to be consistent with a given category,
     * instead of overriding 'category' alone after a random name was already generated.
     */
    public function category(string $category): static
    {
        return $this->state(fn (array $attributes) => $this->buildFor($category));
    }

    private function buildFor(string $category): array
    {
        $units = $this->faker->randomElement([6, 9, 12, 15, 24, 27, 36, 42, 45]);
        $series = strtoupper($this->faker->bothify('BR-###??'));
        $name = match ($category) {
            'wallmount-rack' => "Wallmount Rack {$units}U {$series}",
            'open-rack' => "Open Rack {$units}U {$series}",
            'close-rack' => "Close Rack {$units}U {$series}",
            'smart-pdu' => "Smart PDU {$this->faker->randomElement([8, 16, 24])} Outlet {$series}",
            'aisle-containment' => $this->faker->randomElement(['Hot Aisle Containment', 'Cold Aisle Containment'])." {$series}",
            'accessories' => $this->faker->randomElement(['Fixed Shelf 1U', 'Cable Manager 1U', 'Patch Panel 24 Port'])." {$series}",
        };

        return [
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name).'-'.strtolower(\Illuminate\Support\Str::random(5)),
            'sku' => $series,
            'category' => $category,
            'short_description' => $this->faker->sentence(10),
            'description' => $this->faker->paragraphs(3, true),
            'height' => $units.'U',
            'width' => $this->faker->randomElement(['480mm', '550mm', '600mm']),
            'depth' => $this->faker->randomElement(['450mm', '600mm', '800mm', '1000mm']),
            'load_capacity' => $this->faker->randomElement(['60 kg', '150 kg', '300 kg', '500 kg']),
            'material' => $this->faker->randomElement(['Cold Rolled Steel (SPCC)', 'Powder Coated Steel', 'Tempered Glass + Steel Frame']),
            'price' => $this->faker->numberBetween(15, 450) * 100000,
            'stock' => $this->faker->numberBetween(5, 40),
            'weight' => $this->faker->randomElement([2, 8, 15, 55, 105]),
            'warranty' => '2 Tahun',
            'specifications' => ['Material' => 'Baja SPCC', 'Finishing' => 'Powder coating'],
            'features' => ['Rangka kokoh', 'Ventilasi optimal'],
            'included' => ['Baut & cage nut'],
            'image' => null,
            'images' => [],
            'is_featured' => $this->faker->boolean(25),
        ];
    }
}
