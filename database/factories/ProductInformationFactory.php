<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductInformation>
 */
class ProductInformationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_code' => fake()->name(),
            'image_path' => fake()->name(),
            'name' => fake()->name(),
            'qty' => fake()->phoneNumber(),
            'price' => fake()->phoneNumber(),
            'category' => fake()->company(),
            'measurement' => fake()->company(),
            'critical_stacks' => fake()->phoneNumber(),
            'user_id' => User::factory(),
        ];
    }
}
