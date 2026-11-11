<?php

use App\Models\Loan;
use App\Models\Member;
use App\Models\Payment;
use Database\Seeders\LoanSeeder;
use Database\Seeders\LoanTypeSeeder;

test('the loan seeder gives each member loans whose balances match their payments', function () {
    $this->seed(LoanTypeSeeder::class);
    Member::factory()->count(5)->create();

    $this->seed(LoanSeeder::class);
    $this->seed(LoanSeeder::class);

    expect(Loan::count())->toBe(10)
        ->and(Payment::count())->toBeGreaterThan(0)
        ->and(Loan::distinct()->pluck('status')->sort()->values()->all())->toBe(['approved', 'paid', 'pending', 'rejected']);

    foreach (Loan::with('payments')->get() as $loan) {
        $totalPayable = Loan::totalPayable((float) $loan->loan_amount, (float) $loan->interest_rate);
        $paid = round($loan->payments->sum('payment_amount'), 2);

        expect(round($totalPayable - $paid, 2))->toBe((float) $loan->outstanding_balance);

        if ($loan->status === 'paid') {
            expect((float) $loan->outstanding_balance)->toBe(0.0);
        }

        if (in_array($loan->status, ['pending', 'rejected'], true)) {
            expect($loan->payments)->toBeEmpty()->and($loan->date_approved)->toBeNull();
        }

        expect($loan->payments->every(fn (Payment $payment) => $payment->payment_date->lte(today())))->toBeTrue();
    }
});
