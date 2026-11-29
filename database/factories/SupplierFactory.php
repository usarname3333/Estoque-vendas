<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Supplier> */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->company(),
            'trade_name' => $this->faker->companySuffix(),
            'document' => null,
            'email' => $this->faker->safeEmail(),
            'phone' => '(45) 9' . $this->faker->numerify('####-####'),
            'city' => 'Marechal Cândido Rondon',
            'state' => 'PR',
            'active' => true,
        ];
    }
}
