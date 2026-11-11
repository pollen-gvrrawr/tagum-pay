<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanApplicationRequest;
use App\Http\Requests\StoreLoanPaymentRequest;
use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberLoanController extends Controller
{
    /**
     * The logged in member's loans and payment history.
     */
    public function index(): View
    {
        $member = Auth::user()->member;

        $loans = $member
            ? $member->loans()->with('loanType')->orderByDesc('loan_id')->paginate(10, ['*'], 'loans_page')
            : null;

        $payments = $member
            ? Payment::with('loan.loanType')
                ->whereHas('loan', fn ($query) => $query->where('borrower_id', $member->member_id))
                ->orderByDesc('payment_date')
                ->orderByDesc('payment_id')
                ->paginate(10, ['*'], 'payments_page')
            : null;

        return view('member.loans.index', compact('member', 'loans', 'payments'));
    }

    /**
     * The loan application form.
     */
    public function create(): View
    {
        return view('member.loans.create', [
            'member' => Auth::user()->member,
            'loanTypes' => LoanType::orderBy('loan_type_name')->get(),
            'termOptions' => Loan::TERM_OPTIONS,
            'interestRate' => Loan::DEFAULT_INTEREST_RATE,
        ]);
    }

    /**
     * Save a new loan application. It waits as "pending" until an employee approves it.
     */
    public function store(StoreLoanApplicationRequest $request): RedirectResponse
    {
        $loanAmount = (float) $request->validated('loan_amount');

        $loan = $request->user()->member->loans()->create([
            'loan_type_id' => $request->validated('loan_type_id'),
            'loan_amount' => $loanAmount,
            'interest_rate' => Loan::DEFAULT_INTEREST_RATE,
            'loan_term' => $request->validated('loan_term'),
            'date_applied' => today(),
            'outstanding_balance' => Loan::totalPayable($loanAmount, Loan::DEFAULT_INTEREST_RATE),
            'status' => 'pending',
        ]);

        Log::create([
            'user_id' => $request->user()->user_id,
            'action' => "Applied for loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route('member.loans.index')
            ->with('status', "Your loan application #{$loan->loan_id} was sent. Please wait for an employee to approve it.");
    }

    /**
     * Record a payment on an approved loan. The loan becomes "paid" once nothing is owed.
     */
    public function pay(StoreLoanPaymentRequest $request, Loan $loan): RedirectResponse
    {
        $paymentAmount = round((float) $request->validated('payment_amount'), 2);

        $isFullyPaid = DB::transaction(function () use ($loan, $paymentAmount, $request): ?bool {
            $loan = Loan::whereKey($loan->loan_id)->lockForUpdate()->first();

            if (! $loan->canReceivePayment() || $paymentAmount > (float) $loan->outstanding_balance) {
                return null;
            }

            $loan->payments()->create([
                'payment_amount' => $paymentAmount,
                'payment_date' => today(),
            ]);

            $remainingBalance = round((float) $loan->outstanding_balance - $paymentAmount, 2);

            $loan->update([
                'outstanding_balance' => $remainingBalance,
                'status' => $remainingBalance <= 0 ? 'paid' : 'approved',
            ]);

            Log::create([
                'user_id' => $request->user()->user_id,
                'action' => 'Paid ₱'.number_format($paymentAmount, 2)." on loan #{$loan->loan_id}",
                'date' => now(),
            ]);

            return $remainingBalance <= 0;
        });

        if ($isFullyPaid === null) {
            return back()->withErrors(['payment_amount' => 'This loan cannot be paid right now.'], 'payment');
        }

        return redirect()->route('member.loans.index')->with('status', $isFullyPaid
            ? "Loan #{$loan->loan_id} is now fully paid. Thank you!"
            : 'Your payment of ₱'.number_format($paymentAmount, 2)." on loan #{$loan->loan_id} was recorded.");
    }
}
