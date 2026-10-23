<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Station>
 */
class StationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Estación '.fake()->unique()->city(),
            'city' => fake()->city(),
            'address' => fake()->streetAddress(),
            'active' => true,
        ];
    }
}
