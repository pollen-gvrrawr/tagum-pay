<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\Payment;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Run LoanTypeSeeder and MemberSeeder first.
     * Every loan has 5% interest, and payments are made monthly after the loan is released.
     */
    public function run(): void
    {
        // Sylus Qin: Tuition Fee Loan, paid, 12 of 12 payments made
        $loan1 = Loan::create([
            'borrower_id' => Member::where('first_name', 'Sylus')->where('last_name', 'Qin')->value('member_id'),
            'loan_type_id' => LoanType::where('loan_type_name', 'Tuition Fee Loan')->value('loan_type_id'),
            'loan_amount' => 25000,
            'interest_rate' => 5,
            'loan_term' => 12,
            'date_applied' => '2025-10-06',
            'date_approved' => '2025-10-09',
            'date_disbursed' => '2025-10-11',
            'outstanding_balance' => 0,
            'status' => 'paid',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2025-11-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2025-12-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-01-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-02-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-03-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-04-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-05-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-06-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-07-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-08-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-09-11',
        ]);
        Payment::create([
            'loan_id' => $loan1->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-10-11',
        ]);

        // Sylus Qin: School Supplies and Equipment Loan, approved, 4 of 6 payments made
        $loan2 = Loan::create([
            'borrower_id' => Member::where('first_name', 'Sylus')->where('last_name', 'Qin')->value('member_id'),
            'loan_type_id' => LoanType::where('loan_type_name', 'School Supplies and Equipment Loan')->value('loan_type_id'),
            'loan_amount' => 15000,
            'interest_rate' => 5,
            'loan_term' => 6,
            'date_applied' => '2026-06-08',
            'date_approved' => '2026-06-11',
            'date_disbursed' => '2026-06-13',
            'outstanding_balance' => 5250,
            'status' => 'approved',
        ]);
        Payment::create([
            'loan_id' => $loan2->loan_id,
            'payment_amount' => 2625,
            'payment_date' => '2026-07-13',
        ]);
        Payment::create([
            'loan_id' => $loan2->loan_id,
            'payment_amount' => 2625,
            'payment_date' => '2026-08-13',
        ]);
        Payment::create([
            'loan_id' => $loan2->loan_id,
            'payment_amount' => 2625,
            'payment_date' => '2026-09-13',
        ]);
        Payment::create([
            'loan_id' => $loan2->loan_id,
            'payment_amount' => 2625,
            'payment_date' => '2026-10-13',
        ]);

        // Christopher Bang: Board Exam Review Loan, pending
        $loan3 = Loan::create([
            'borrower_id' => Member::where('first_name', 'Christopher')->where('last_name', 'Bang')->value('member_id'),
            'loan_type_id' => LoanType::where('loan_type_name', 'Board Exam Review Loan')->value('loan_type_id'),
            'loan_amount' => 30000,
            'interest_rate' => 5,
            'loan_term' => 12,
            'date_applied' => '2026-11-05',
            'date_approved' => null,
            'date_disbursed' => null,
            'outstanding_balance' => 31500,
            'status' => 'pending',
        ]);

        // Christopher Bang: Enrollment and Miscellaneous Fee Loan, rejected
        $loan4 = Loan::create([
            'borrower_id' => Member::where('first_name', 'Christopher')->where('last_name', 'Bang')->value('member_id'),
            'loan_type_id' => LoanType::where('loan_type_name', 'Enrollment and Miscellaneous Fee Loan')->value('loan_type_id'),
            'loan_amount' => 8000,
            'interest_rate' => 5,
            'loan_term' => 3,
            'date_applied' => '2026-09-14',
            'date_approved' => null,
            'date_disbursed' => null,
            'outstanding_balance' => 8400,
            'status' => 'rejected',
        ]);

        // Penelope Delos Reyes: Thesis and Research Loan, approved, 2 of 6 payments made
        $loan5 = Loan::create([
            'borrower_id' => Member::where('first_name', 'Penelope')->where('last_name', 'Delos Reyes')->value('member_id'),
            'loan_type_id' => LoanType::where('loan_type_name', 'Thesis and Research Loan')->value('loan_type_id'),
            'loan_amount' => 12000,
            'interest_rate' => 5,
            'loan_term' => 6,
            'date_applied' => '2026-08-10',
            'date_approved' => '2026-08-13',
            'date_disbursed' => '2026-08-15',
            'outstanding_balance' => 8400,
            'status' => 'approved',
        ]);
        Payment::create([
            'loan_id' => $loan5->loan_id,
            'payment_amount' => 2100,
            'payment_date' => '2026-09-15',
        ]);
        Payment::create([
            'loan_id' => $loan5->loan_id,
            'payment_amount' => 2100,
            'payment_date' => '2026-10-15',
        ]);

        // Penelope Delos Reyes: Graduate Studies Loan, approved, 7 of 24 payments made
        $loan6 = Loan::create([
            'borrower_id' => Member::where('first_name', 'Penelope')->where('last_name', 'Delos Reyes')->value('member_id'),
            'loan_type_id' => LoanType::where('loan_type_name', 'Graduate Studies Loan')->value('loan_type_id'),
            'loan_amount' => 50000,
            'interest_rate' => 5,
            'loan_term' => 24,
            'date_applied' => '2026-03-02',
            'date_approved' => '2026-03-05',
            'date_disbursed' => '2026-03-07',
            'outstanding_balance' => 37187.5,
            'status' => 'approved',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-04-07',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-05-07',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-06-07',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-07-07',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-08-07',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-09-07',
        ]);
        Payment::create([
            'loan_id' => $loan6->loan_id,
            'payment_amount' => 2187.5,
            'payment_date' => '2026-10-07',
        ]);
    }
}
