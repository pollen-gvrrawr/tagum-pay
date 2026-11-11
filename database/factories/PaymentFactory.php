<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory()->approved(),
            'payment_amount' => fake()->randomFloat(2, 100, 1000),
            'payment_date' => now()->toDateString(),
        ];
    }
}
