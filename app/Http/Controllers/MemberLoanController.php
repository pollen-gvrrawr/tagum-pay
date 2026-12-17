<?php

namespace App\Http\Controllers;

use App\Mail\PaymentReceivedMail;
use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class MemberLoanController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'loan_id' => ['loans.loan_id'],
        'loan_type' => ['loan_types.loan_type_name'],
        'loan_amount' => ['loans.loan_amount'],
        'outstanding_balance' => ['loans.outstanding_balance'],
        'date_applied' => ['loans.date_applied'],
        'status' => ['loans.status'],
    ];

    // member's loans with filters, and their payment history
    public function index(Request $request)
    {
        $member = Member::where('user_id', Auth::user()->user_id)->first();

        // ignore invalid filter values
        $loanTypeId = ctype_digit((string) $request->loan_type) ? $request->loan_type : null;
        $status = in_array($request->status, Loan::STATUSES) ? $request->status : null;

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'loan_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'desc';

        // chosen date, today by default
        $date = today();
        if ($request->date && strtotime($request->date)) {
            $date = Carbon::parse($request->date)->startOfDay();
        }

        // start and end of the chosen period
        $periodRange = null;
        if ($request->period == 'week') {
            $periodRange = [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()->startOfDay()];
        } elseif ($request->period == 'month') {
            $periodRange = [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()->startOfDay()];
        } elseif ($request->period == 'year') {
            $periodRange = [$date->copy()->startOfYear(), $date->copy()->endOfYear()->startOfDay()];
        }

        $loanTypes = LoanType::orderBy('loan_type_name')->get();

        $loans = null;
        $payments = null;

        if ($member) {
            $query = Loan::join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
                ->select('loans.*', 'loan_types.loan_type_name')
                ->where('loans.borrower_id', $member->member_id)
                ->when($loanTypeId, fn ($query) => $query->where('loans.loan_type_id', $loanTypeId))
                ->when($status, fn ($query) => $query->where('loans.status', $status))
                ->when($periodRange, fn ($query) => $query
                    ->whereDate('loans.date_applied', '>=', $periodRange[0])
                    ->whereDate('loans.date_applied', '<=', $periodRange[1]));

            foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
                $query->orderBy($column, $direction);
            }

            $loans = $query->orderBy('loans.loan_id', $direction)->paginate(10, ['*'], 'loans_page')->withQueryString();

            $payments = Payment::join('loans', 'loans.loan_id', '=', 'payments.loan_id')
                ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
                ->select('payments.*', 'loan_types.loan_type_name')
                ->where('loans.borrower_id', $member->member_id)
                ->orderBy('payments.payment_date', 'desc')
                ->orderBy('payments.payment_id', 'desc')
                ->paginate(10, ['*'], 'payments_page')
                ->withQueryString();
        }

        return view('member.loans.index', compact('member', 'loans', 'payments', 'loanTypes', 'periodRange', 'sort', 'direction'));
    }

    // one loan with its status and payment history
    public function show(Loan $loan)
    {
        // members can only see their own loans
        $member = Member::where('user_id', Auth::user()->user_id)->first();

        // same as a missing loan, so other members' loan numbers stay hidden
        if ($member == null || $loan->borrower_id != $member->member_id) {
            abort(404);
        }

        // get the loan type name
        $loan = Loan::join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select('loans.*', 'loan_types.loan_type_name')
            ->where('loans.loan_id', $loan->loan_id)
            ->first();

        $payments = Payment::where('loan_id', $loan->loan_id)
            ->orderBy('payment_date', 'desc')
            ->orderBy('payment_id', 'desc')
            ->get();

        $total = Loan::totalPayable((float) $loan->loan_amount, (float) $loan->interest_rate);
        $totalPaid = $payments->sum('payment_amount');
        $paidPercent = $total > 0 ? round($totalPaid / $total * 100) : 0;

        // amortization schedule: the total is split into equal monthly payments
        $schedule = [];
        $nextDue = null;
        $monthlyPayment = round($total / $loan->loan_term, 2);
        $monthlyPrincipal = round($loan->loan_amount / $loan->loan_term, 2);
        $balance = $total;
        $dueSoFar = 0;
        $owedByToday = 0;

        for ($month = 1; $month <= $loan->loan_term; $month++) {
            // the last month takes the leftover centavos from rounding
            if ($month == $loan->loan_term) {
                $payment = round($balance, 2);
                $principal = round($loan->loan_amount - $monthlyPrincipal * ($loan->loan_term - 1), 2);
            } else {
                $payment = $monthlyPayment;
                $principal = $monthlyPrincipal;
            }

            $balance = round($balance - $payment, 2);
            $dueSoFar = round($dueSoFar + $payment, 2);

            // due dates start one month after the money is released
            $dueDate = null;
            if ($loan->date_disbursed) {
                $dueDate = Carbon::parse($loan->date_disbursed)->addMonthsNoOverflow($month)->toDateString();
            }

            // compare what was paid with what should be paid by this month
            $status = null;
            $amountLeft = $payment;
            if ($loan->status == 'paid' || $totalPaid >= $dueSoFar) {
                $status = 'paid';
                $amountLeft = 0;
            } elseif ($dueDate) {
                // part of this month was already paid
                if ($totalPaid > $dueSoFar - $payment) {
                    $amountLeft = round($dueSoFar - $totalPaid, 2);
                }

                // a late month is overdue even if part of it was paid
                if ($dueDate < today()->toDateString()) {
                    $status = 'overdue';
                } elseif ($amountLeft < $payment) {
                    $status = 'partly paid';
                } else {
                    $status = 'upcoming';
                }
            }

            $row = [
                'month' => $month,
                'due_date' => $dueDate,
                'payment' => $payment,
                'principal' => $principal,
                'interest' => round($payment - $principal, 2),
                'balance' => $balance,
                'status' => $status,
                'amount_left' => $amountLeft,
            ];

            // first month that still needs a payment
            if ($nextDue == null && $dueDate && $status != 'paid') {
                $nextDue = $row;
            }

            // how much should have been paid by today
            if ($dueDate && $dueDate < today()->toDateString()) {
                $owedByToday = $dueSoFar;
            }

            $schedule[] = $row;
        }

        // unpaid amount from months that are already past their due date
        $overdueAmount = 0;
        if ($loan->status == 'approved' && $owedByToday > $totalPaid) {
            $overdueAmount = round($owedByToday - $totalPaid, 2);
        }

        return view('member.loans.show', compact('member', 'loan', 'payments', 'total', 'totalPaid', 'paidPercent', 'schedule', 'nextDue', 'overdueAmount'));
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
            ->with('status', 'Your loan application was sent. Please wait for an employee to approve it.');
    }

    // pay a loan, marked paid when nothing is owed
    public function pay(Request $request, Loan $loan)
    {
        // members can only pay their own loans
        $member = Member::where('user_id', Auth::user()->user_id)->first();

        // same as a missing loan, so other members' loan numbers stay hidden
        if ($member == null || $loan->borrower_id != $member->member_id) {
            abort(404);
        }

        if (! $loan->canReceivePayment()) {
            return redirect()->back()->withErrors(['payment_amount' => 'This loan cannot be paid right now.']);
        }

        $inputs = $request->validate([
            'payment_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:'.$loan->outstanding_balance],
            // proof of payment
            'receipt' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'payment_amount.required' => 'Please enter how much you want to pay.',
            'payment_amount.numeric' => 'The payment amount must be a number.',
            'payment_amount.decimal' => 'The payment can have at most 2 decimal places.',
            'payment_amount.min' => 'The payment must be more than ₱0.',
            'payment_amount.max' => 'You cannot pay more than the remaining balance of ₱'.number_format($loan->outstanding_balance, 2).'.',
            'receipt.required' => 'Please upload a photo of your payment receipt.',
            'receipt.image' => 'The receipt must be an image.',
            'receipt.mimes' => 'The receipt must be a JPG or PNG file.',
            'receipt.max' => 'The receipt must not be bigger than 2MB.',
        ]);

        $paymentAmount = round($inputs['payment_amount'], 2);

        $payment = Payment::create([
            'loan_id' => $loan->loan_id,
            'payment_amount' => $paymentAmount,
            'payment_date' => today(),
            // saved in storage/app/public/receipts
            'receipt' => $request->file('receipt')->store('receipts', 'public'),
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

        // borrower's first name and email for the receipt
        $borrower = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('users', 'users.user_id', '=', 'members.user_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select('members.first_name', 'users.email', 'loan_types.loan_type_name')
            ->where('loans.loan_id', $loan->loan_id)
            ->whereNull('members.deleted_at')
            ->whereNull('users.deleted_at')
            ->first();

        // the payment is still saved even if the receipt email fails
        if ($borrower) {
            try {
                Mail::to($borrower->email)->send(new PaymentReceivedMail($borrower, $loan, $payment));
            } catch (Exception $e) {
                // nothing else to do, the member can see the payment on the loan page
            }
        }

        if ($status == 'paid') {
            return redirect()->route('member.loans.show', $loan->loan_id)
                ->with('status', "Loan #{$loan->loan_id} is now fully paid. Thank you!");
        }

        return redirect()->route('member.loans.show', $loan->loan_id)
            ->with('status', 'Your payment of ₱'.number_format($paymentAmount, 2)." on loan #{$loan->loan_id} was recorded.");
    }
}
