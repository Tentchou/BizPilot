<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dueDate = $this->faker->optional()->dateTimeBetween('+1 week', '+1 month');

        return [
            'reference' => strtoupper($this->faker->bothify('INV-####')),
            'status' => $this->faker->randomElement(['draft', 'sent', 'paid', 'overdue']),
            'due_date' => $dueDate ? $dueDate->format('Y-m-d') : null,
            'total' => $this->faker->randomFloat(2, 100, 5000),
            'company_id' => null,
            'customer_id' => null,
        ];
    }
}
