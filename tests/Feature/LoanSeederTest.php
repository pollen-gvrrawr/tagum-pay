<?php

use App\Models\Loan;
use App\Models\Payment;
use Database\Seeders\LoanSeeder;
use Database\Seeders\LoanTypeSeeder;
use Database\Seeders\MemberSeeder;
use Database\Seeders\UserSeeder;

test('the loan seeder gives each member loans whose balances match their payments', function () {
    $this->seed(UserSeeder::class);
    $this->seed(LoanTypeSeeder::class);
    $this->seed(MemberSeeder::class);
    $this->seed(LoanSeeder::class);

    expect(Loan::count())->toBe(6)
        ->and(Loan::whereNull('borrower_id')->count())->toBe(0)
        ->and(Payment::count())->toBe(25)
        ->and(Loan::distinct()->pluck('status')->sort()->values()->all())->toBe(['approved', 'paid', 'pending', 'rejected']);

    foreach (Loan::all() as $loan) {
        $totalPayable = Loan::totalPayable($loan->loan_amount, $loan->interest_rate);
        $paid = round(Payment::where('loan_id', $loan->loan_id)->sum('payment_amount'), 2);

        expect(round($totalPayable - $paid, 2))->toBe(round($loan->outstanding_balance, 2));

        if ($loan->status === 'paid') {
            expect((float) $loan->outstanding_balance)->toBe(0.0);
        }

        if (in_array($loan->status, ['pending', 'rejected'], true)) {
            expect(Payment::where('loan_id', $loan->loan_id)->count())->toBe(0)
                ->and($loan->date_approved)->toBeNull();
        }
    }

    expect(Payment::where('payment_date', '>', today()->toDateString())->count())->toBe(0);
});
