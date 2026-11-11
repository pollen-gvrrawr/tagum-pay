<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrower_id' => Member::factory(),
            'loan_type_id' => LoanType::factory(),
            'loan_amount' => 10000,
            'interest_rate' => Loan::DEFAULT_INTEREST_RATE,
            'loan_term' => 12,
            'date_applied' => now()->toDateString(),
            'date_approved' => null,
            'date_disbursed' => null,
            'outstanding_balance' => Loan::totalPayable(10000, Loan::DEFAULT_INTEREST_RATE),
            'status' => 'pending',
        ];
    }

    /**
     * A loan that staff have approved and the member is paying off.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => 'approved',
            'date_approved' => now()->toDateString(),
            'date_disbursed' => now()->toDateString(),
        ]);
    }

    /**
     * A loan that has been fully paid.
     */
    public function paid(): static
    {
        return $this->approved()->state(fn (): array => [
            'status' => 'paid',
            'outstanding_balance' => 0,
        ]);
    }
}
