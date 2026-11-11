<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LoanSeeder extends Seeder
{
    /**
     * Sample loans, handed out two per member in member ID order.
     * "payments" is how many monthly payments have been made so far.
     *
     * @var list<array{type: string, amount: int, term: int, status: string, applied: string, payments: int}>
     */
    private const SAMPLE_LOANS = [
        ['type' => 'Tuition Fee Loan', 'amount' => 25000, 'term' => 12, 'status' => 'paid', 'applied' => '2025-10-06', 'payments' => 12],
        ['type' => 'School Supplies and Equipment Loan', 'amount' => 15000, 'term' => 6, 'status' => 'approved', 'applied' => '2026-06-08', 'payments' => 4],
        ['type' => 'Board Exam Review Loan', 'amount' => 30000, 'term' => 12, 'status' => 'pending', 'applied' => '2026-11-05', 'payments' => 0],
        ['type' => 'Enrollment and Miscellaneous Fee Loan', 'amount' => 8000, 'term' => 3, 'status' => 'rejected', 'applied' => '2026-09-14', 'payments' => 0],
        ['type' => 'Thesis and Research Loan', 'amount' => 12000, 'term' => 6, 'status' => 'approved', 'applied' => '2026-08-10', 'payments' => 2],
        ['type' => 'Graduate Studies Loan', 'amount' => 50000, 'term' => 24, 'status' => 'approved', 'applied' => '2026-03-02', 'payments' => 7],
        ['type' => 'Tuition Fee Loan', 'amount' => 20000, 'term' => 6, 'status' => 'pending', 'applied' => '2026-11-09', 'payments' => 0],
        ['type' => 'School Supplies and Equipment Loan', 'amount' => 5000, 'term' => 3, 'status' => 'paid', 'applied' => '2026-04-06', 'payments' => 3],
        ['type' => 'Enrollment and Miscellaneous Fee Loan', 'amount' => 10000, 'term' => 6, 'status' => 'approved', 'applied' => '2026-10-05', 'payments' => 0],
        ['type' => 'Board Exam Review Loan', 'amount' => 18000, 'term' => 12, 'status' => 'pending', 'applied' => '2026-11-10', 'payments' => 0],
    ];

    /**
     * Fill the loans and payments tables with sample data for the existing members.
     * Run LoanTypeSeeder and MemberSeeder first. Loans that were already seeded
     * are skipped, so this is safe to run again.
     */
    public function run(): void
    {
        $members = Member::orderBy('member_id')->get();
        $loanTypeIds = LoanType::pluck('loan_type_id', 'loan_type_name');

        foreach ($members as $memberIndex => $member) {
            foreach (array_slice(self::SAMPLE_LOANS, ($memberIndex * 2) % count(self::SAMPLE_LOANS), 2) as $sample) {
                $loanTypeId = $loanTypeIds[$sample['type']] ?? null;

                if ($loanTypeId === null) {
                    continue;
                }

                DB::transaction(fn () => $this->createLoanWithPayments($member, $loanTypeId, $sample));
            }
        }
    }

    /**
     * @param  array{type: string, amount: int, term: int, status: string, applied: string, payments: int}  $sample
     */
    private function createLoanWithPayments(Member $member, int $loanTypeId, array $sample): void
    {
        $dateApplied = Carbon::parse($sample['applied']);

        $alreadySeeded = Loan::where('borrower_id', $member->member_id)
            ->where('loan_type_id', $loanTypeId)
            ->whereDate('date_applied', $dateApplied)
            ->exists();

        if ($alreadySeeded) {
            return;
        }

        $totalPayable = Loan::totalPayable($sample['amount'], Loan::DEFAULT_INTEREST_RATE);
        $monthlyPayment = round($totalPayable / $sample['term'], 2);
        $isApproved = in_array($sample['status'], ['approved', 'paid'], true);
        $dateApproved = $isApproved ? $dateApplied->copy()->addDays(3) : null;

        $loan = $member->loans()->create([
            'loan_type_id' => $loanTypeId,
            'loan_amount' => $sample['amount'],
            'interest_rate' => Loan::DEFAULT_INTEREST_RATE,
            'loan_term' => $sample['term'],
            'date_applied' => $dateApplied,
            'date_approved' => $dateApproved,
            'date_disbursed' => $dateApproved?->copy()->addDays(2),
            'outstanding_balance' => $totalPayable,
            'status' => $sample['status'],
        ]);

        $balance = $totalPayable;

        for ($month = 1; $month <= $sample['payments']; $month++) {
            // the last payment of a paid loan clears whatever is left after rounding
            $isFinalPayment = $sample['status'] === 'paid' && $month === $sample['payments'];
            $paymentAmount = $isFinalPayment ? $balance : min($monthlyPayment, $balance);

            $loan->payments()->create([
                'payment_amount' => $paymentAmount,
                'payment_date' => $loan->date_disbursed->copy()->addMonthsNoOverflow($month),
            ]);

            $balance = round($balance - $paymentAmount, 2);
        }

        $loan->update(['outstanding_balance' => $balance]);
    }
}
