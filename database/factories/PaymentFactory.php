<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => fake()->randomFloat(2, 50, 5000),
            'payment_date' => now(),
            'payment_method' => fake()->randomElement(['cash', 'bank_transfer', 'card', 'other']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
