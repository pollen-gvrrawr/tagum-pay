<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberLoanController extends Controller
{
    // member's loans and payments
    public function index()
    {
        $member = Member::where('user_id', Auth::user()->user_id)->first();

        $loans = null;
        $payments = null;

        if ($member) {
            // separate page numbers for each table
            $loans = Loan::join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
                ->select('loans.*', 'loan_types.loan_type_name')
                ->where('loans.borrower_id', $member->member_id)
                ->orderBy('loans.loan_id', 'desc')
                ->paginate(10, ['*'], 'loans_page');

            $payments = Payment::join('loans', 'loans.loan_id', '=', 'payments.loan_id')
                ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
                ->select('payments.*', 'loan_types.loan_type_name')
                ->where('loans.borrower_id', $member->member_id)
                ->orderBy('payments.payment_date', 'desc')
                ->orderBy('payments.payment_id', 'desc')
                ->paginate(10, ['*'], 'payments_page');
        }

        return view('member.loans.index', compact('member', 'loans', 'payments'));
    }

    // loan application form
    public function create()
    {
        $member = Member::where('user_id', Auth::user()->user_id)->first();
        $loanTypes = LoanType::orderBy('loan_type_name')->get();
        $termOptions = Loan::TERM_OPTIONS;
        $interestRate = Loan::DEFAULT_INTEREST_RATE;

        return view('member.loans.create', compact('member', 'loanTypes', 'termOptions', 'interestRate'));
    }

    // save application as pending
    public function store(Request $request)
    {
        // must have a member profile
        $member = Member::where('user_id', Auth::user()->user_id)->first();

        if ($member == null) {
            abort(403);
        }

        $inputs = $request->validate([
            'loan_type_id' => ['required', 'integer', 'exists:loan_types,loan_type_id,deleted_at,NULL'],
            'loan_amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.Loan::MIN_AMOUNT, 'max:'.Loan::MAX_AMOUNT],
            'loan_term' => ['required', 'integer', 'in:'.implode(',', Loan::TERM_OPTIONS)],
        ], [
            'loan_type_id.required' => 'Please choose a loan type.',
            'loan_type_id.integer' => 'Please choose a loan type from the list.',
            'loan_type_id.exists' => 'Please choose a loan type from the list.',
            'loan_amount.required' => 'Please enter how much you want to borrow.',
            'loan_amount.numeric' => 'The loan amount must be a number.',
            'loan_amount.decimal' => 'The loan amount can have at most 2 decimal places.',
            'loan_amount.min' => 'The smallest loan you can apply for is ₱'.number_format(Loan::MIN_AMOUNT).'.',
            'loan_amount.max' => 'The largest loan you can apply for is ₱'.number_format(Loan::MAX_AMOUNT).'.',
            'loan_term.required' => 'Please choose how many months you need to pay.',
            'loan_term.integer' => 'Please choose a loan term from the list.',
            'loan_term.in' => 'Please choose a loan term from the list.',
        ]);

        $loan = Loan::create([
            'borrower_id' => $member->member_id,
            'loan_type_id' => $inputs['loan_type_id'],
            'loan_amount' => $inputs['loan_amount'],
            'interest_rate' => Loan::DEFAULT_INTEREST_RATE,
            'loan_term' => $inputs['loan_term'],
            'date_applied' => today(),
            'outstanding_balance' => Loan::totalPayable($inputs['loan_amount'], Loan::DEFAULT_INTEREST_RATE),
            'status' => 'pending',
        ]);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Applied for loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route('member.loans.index')
            ->with('status', "Your loan application #{$loan->loan_id} was sent. Please wait for an employee to approve it.");
    }

    // pay a loan, marked paid when nothing is owed
    public function pay(Request $request, Loan $loan)
    {
        // members can only pay their own loans
        $member = Member::where('user_id', Auth::user()->user_id)->first();

        if ($member == null || $loan->borrower_id != $member->member_id) {
            abort(403);
        }

        $inputs = $request->validate([
            'payment_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:'.$loan->outstanding_balance],
        ], [
            'payment_amount.required' => 'Please enter how much you want to pay.',
            'payment_amount.numeric' => 'The payment amount must be a number.',
            'payment_amount.decimal' => 'The payment can have at most 2 decimal places.',
            'payment_amount.min' => 'The payment must be more than ₱0.',
            'payment_amount.max' => 'You cannot pay more than the remaining balance of ₱'.number_format($loan->outstanding_balance, 2).'.',
        ]);

        if (! $loan->canReceivePayment()) {
            return redirect()->back()->withErrors(['payment_amount' => 'This loan cannot be paid right now.']);
        }

        $paymentAmount = round($inputs['payment_amount'], 2);

        Payment::create([
            'loan_id' => $loan->loan_id,
            'payment_amount' => $paymentAmount,
            'payment_date' => today(),
        ]);

        $remainingBalance = round($loan->outstanding_balance - $paymentAmount, 2);

        if ($remainingBalance <= 0) {
            $status = 'paid';
        } else {
            $status = 'approved';
        }

        $loan->update([
            'outstanding_balance' => $remainingBalance,
            'status' => $status,
        ]);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => 'Paid ₱'.number_format($paymentAmount, 2)." on loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        if ($status == 'paid') {
            return redirect()->route('member.loans.index')
                ->with('status', "Loan #{$loan->loan_id} is now fully paid. Thank you!");
        }

        return redirect()->route('member.loans.index')
            ->with('status', 'Your payment of ₱'.number_format($paymentAmount, 2)." on loan #{$loan->loan_id} was recorded.");
    }
}
