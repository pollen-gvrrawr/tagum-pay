<?php

namespace Database\Factories;

use App\Models\LoanType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoanType>
 */
class LoanTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_type_name' => fake()->unique()->words(2, true).' Loan',
            'description' => fake()->sentence(),
        ];
    }
}
