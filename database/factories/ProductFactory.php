<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => (string) fake()->unique()->numerify('089#########'),
            'name' => 'Produk '.fake()->unique()->numberBetween(1, 99999),
            'category_id' => Category::factory(),
            'unit' => 'pcs',
            'selling_price' => 5000,
            'min_stock' => 5,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
