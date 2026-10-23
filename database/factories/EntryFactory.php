<?php

namespace Database\Factories;

use App\Models\Entry;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Entry>
 */
class EntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'SRT-'.strtoupper(fake()->unique()->bothify('??####')),
            'full_name' => fake()->firstName().' '.fake()->lastName(),
            'document_number' => (string) fake()->unique()->numberBetween(1000000, 7999999),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-19 years'),
            'phone' => '0981'.fake()->numerify('######'),
            'email' => fake()->unique()->safeEmail(),
            'station_id' => Station::factory(),
            'invoice_number' => '001-001-'.fake()->unique()->numerify('#######'),
            'invoice_date' => now()->subDays(2),
            'amount' => fake()->numberBetween(100000, 900000),
            'receipt_path' => 'receipts/test.jpg',
            'receipt_hash' => hash('sha256', fake()->unique()->uuid()),
            'terms_accepted_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => Entry::APPROVED, 'reviewed_at' => now()]);
    }
}
