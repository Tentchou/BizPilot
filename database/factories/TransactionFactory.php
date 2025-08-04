<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => null, // défini dans le seeder
            'type' => $this->faker->randomElement(['income', 'expense']),
            'amount' => $this->faker->randomFloat(2, 10, 5000),
            'category' => $this->faker->randomElement(['Sales', 'Utilities', 'Supplies', 'Salaries', 'Misc']),
            'description' => $this->faker->optional()->sentence,
            'transaction_date' => $this->faker->date(),
        ];
    }
}
