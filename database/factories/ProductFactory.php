<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'sku' => strtoupper($this->faker->unique()->bothify('SKU-####-??')),
            'barcode' => null,
            'name' => ucfirst($this->faker->unique()->words(3, true)),
            'description' => $this->faker->sentence(),
            'category_id' => Category::factory(),
            'supplier_id' => null,
            'unit' => 'un',
            'cost_price' => '10.00',
            'sale_price' => '20.00',
            'stock_quantity' => '0.000',   // use ->withStock() ou StockService nos testes
            'min_stock' => '5.000',
            'active' => true,
        ];
    }

    /** Atalho APENAS para testes: define o saldo direto (sem movimentação). */
    public function withStock(string|int|float $quantity): static
    {
        return $this->state(fn () => ['stock_quantity' => number_format((float) $quantity, 3, '.', '')]);
    }
}
