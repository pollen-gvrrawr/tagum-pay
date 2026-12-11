<?php

namespace App\Http\Controllers;

use App\Mail\PaymentReceivedMail;
use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Payment;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'payment_id' => ['payments.payment_id'],
        'loan_id' => ['payments.loan_id'],
        'borrower' => ['members.last_name', 'members.first_name'],
        'loan_type' => ['loan_types.loan_type_name'],
        'payment_amount' => ['payments.payment_amount'],
        'payment_date' => ['payments.payment_date'],
        'status' => ['loans.status'],
    ];

    // payments list with filters and sorting
    public function index(Request $request)
    {
        // ignore invalid filter values
        $loanTypeId = ctype_digit((string) $request->loan_type) ? $request->loan_type : null;
        $status = in_array($request->status, Loan::STATUSES) ? $request->status : null;

        // search ignores upper/lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'payment_date';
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

        // get loan, borrower, and loan type
        $query = Payment::join('loans', 'loans.loan_id', '=', 'payments.loan_id')
            ->join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'payments.*',
                'loans.status as loan_status',
                'members.first_name as borrower_first_name',
                'members.middle_name as borrower_middle_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name'
            )
            // first, last, or full name
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(members.first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(members.last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(members.first_name || ' ' || members.last_name) LIKE ?", [$searchWord])))
            ->when($loanTypeId, fn ($query) => $query->where('loans.loan_type_id', $loanTypeId))
            ->when($status, fn ($query) => $query->where('loans.status', $status))
            ->when($periodRange, fn ($query) => $query
                ->whereDate('payments.payment_date', '>=', $periodRange[0])
                ->whereDate('payments.payment_date', '<=', $periodRange[1]));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // keep filters when changing pages
        $payments = $query->orderBy('payments.payment_id', $direction)->paginate(10)->withQueryString();

        $loanTypes = LoanType::orderBy('loan_type_name')->get();

        // totals for the cards on top
        $totalCollected = Payment::sum('payment_amount');
        $paymentCount = Payment::count();
        // total still owed
        $pendingPayments = Loan::where('status', 'approved')->sum('outstanding_balance');
        $loansBeingPaid = Loan::where('status', 'approved')->where('outstanding_balance', '>', 0)->count();
        $collectedThisMonth = Payment::whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('payment_amount');
        $awaitingApprovalAmount = Loan::where('status', 'pending')->sum('loan_amount');
        $awaitingApprovalCount = Loan::where('status', 'pending')->count();

        // admin or employee view
        return view(Auth::user()->role.'.payments.index', compact(
            'payments',
            'loanTypes',
            'periodRange',
            'sort',
            'direction',
            'totalCollected',
            'paymentCount',
            'pendingPayments',
            'loansBeingPaid',
            'collectedThisMonth',
            'awaitingApprovalAmount',
            'awaitingApprovalCount'
        ));
    }

    // record payment form
    public function create(Request $request)
    {
        $payment = new Payment;

        // get borrower and loan type names
        $loans = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'loans.*',
                'members.first_name as borrower_first_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name'
            )
            ->where('loans.status', 'approved')
            // only disbursed loans can be paid
            ->whereNotNull('loans.date_disbursed')
            ->where('loans.outstanding_balance', '>', 0)
            ->orderBy('loans.loan_id')
            ->get();

        // preselect a loan from the URL
        $selectedLoanId = $request->loan;

        return view(Auth::user()->role.'.payments.create', compact('payment', 'loans', 'selectedLoanId'));
    }

    // save payment and lower the balance
    public function store(Request $request)
    {
        $inputs = $request->validate([
            'loan_id' => ['required', 'integer', 'exists:loans,loan_id,deleted_at,NULL'],
            'payment_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            // staff can record a payment without a receipt
            'receipt' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'loan_id.required' => 'Please choose a loan.',
            'loan_id.integer' => 'Please choose a loan from the list.',
            'loan_id.exists' => 'Please choose a loan from the list.',
            'payment_amount.required' => 'Please enter the payment amount.',
            'payment_amount.numeric' => 'The payment amount must be a number.',
            'payment_amount.decimal' => 'The payment can have at most 2 decimal places.',
            'payment_amount.min' => 'The payment must be more than ₱0.',
            'payment_date.required' => 'Please enter the payment date.',
            'payment_date.date' => 'Please enter a valid payment date.',
            'payment_date.before_or_equal' => 'The payment date cannot be in the future.',
            'receipt.image' => 'The receipt must be an image.',
            'receipt.mimes' => 'The receipt must be a JPG or PNG file.',
            'receipt.max' => 'The receipt must not be bigger than 2MB.',
        ]);

        $loan = Loan::find($inputs['loan_id']);

        if (! $loan->canReceivePayment()) {
            return redirect()->back()
                ->withErrors(['loan_id' => 'Only approved loans with a remaining balance can receive payments.'])
                ->withInput();
        }

        if (strtotime($inputs['payment_date']) < strtotime($loan->date_disbursed)) {
            return redirect()->back()
                ->withErrors(['payment_date' => 'The payment date cannot be before the loan was disbursed on '.date('M j, Y', strtotime($loan->date_disbursed)).'.'])
                ->withInput();
        }

        $paymentAmount = round($inputs['payment_amount'], 2);

        if ($paymentAmount > $loan->outstanding_balance) {
            return redirect()->back()
                ->withErrors(['payment_amount' => 'The payment cannot be more than the remaining balance of ₱'.number_format($loan->outstanding_balance, 2).'.'])
                ->withInput();
        }

        // saved in storage/app/public/receipts
        $receipt = null;
        if ($request->hasFile('receipt')) {
            $receipt = $request->file('receipt')->store('receipts', 'public');
        }

        $payment = Payment::create([
            'loan_id' => $loan->loan_id,
            'payment_amount' => $paymentAmount,
            'payment_date' => $inputs['payment_date'],
            'receipt' => $receipt,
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
            'action' => "Recorded payment #{$payment->payment_id} of ₱".number_format($paymentAmount, 2)." on loan #{$loan->loan_id}",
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

        // members added without a login account have no email
        $emailError = null;
        if ($borrower) {
            try {
                Mail::to($borrower->email)->send(new PaymentReceivedMail($borrower, $loan, $payment));
            } catch (Exception $e) {
                $emailError = 'The payment receipt could not be emailed to the member.';
            }
        }

        if ($status == 'paid') {
            return redirect()->route(Auth::user()->role.'.payments.index')
                ->with('status', "Payment #{$payment->payment_id} was recorded. Loan #{$loan->loan_id} is now fully paid.")
                ->with('error', $emailError);
        }

        return redirect()->route(Auth::user()->role.'.payments.index')
            ->with('status', "Payment #{$payment->payment_id} was recorded. Loan #{$loan->loan_id} has ₱".number_format($remainingBalance, 2).' left to pay.')
            ->with('error', $emailError);
    }

    // edit payment form
    public function edit(Payment $payment)
    {
        $loan = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'loans.*',
                'members.first_name as borrower_first_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name'
            )
            ->where('loans.loan_id', $payment->loan_id)
            ->first();

        return view(Auth::user()->role.'.payments.edit', compact('payment', 'loan'));
    }

    // update payment and fix the balance
    public function update(Request $request, Payment $payment)
    {
        $inputs = $request->validate([
            'payment_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'receipt' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'payment_amount.required' => 'Please enter the payment amount.',
            'payment_amount.numeric' => 'The payment amount must be a number.',
            'payment_amount.decimal' => 'The payment can have at most 2 decimal places.',
            'payment_amount.min' => 'The payment must be more than ₱0.',
            'payment_date.required' => 'Please enter the payment date.',
            'payment_date.date' => 'Please enter a valid payment date.',
            'payment_date.before_or_equal' => 'The payment date cannot be in the future.',
            'receipt.image' => 'The receipt must be an image.',
            'receipt.mimes' => 'The receipt must be a JPG or PNG file.',
            'receipt.max' => 'The receipt must not be bigger than 2MB.',
        ]);

        $loan = Loan::find($payment->loan_id);

        if ($loan->date_disbursed && strtotime($inputs['payment_date']) < strtotime($loan->date_disbursed)) {
            return redirect()->back()
                ->withErrors(['payment_date' => 'The payment date cannot be before the loan was disbursed on '.date('M j, Y', strtotime($loan->date_disbursed)).'.'])
                ->withInput();
        }

        // max amount, counting the old payment
        $balanceBeforePayment = round($loan->outstanding_balance + $payment->payment_amount, 2);
        $paymentAmount = round($inputs['payment_amount'], 2);

        if ($paymentAmount > $balanceBeforePayment) {
            return redirect()->back()
                ->withErrors(['payment_amount' => 'The payment cannot be more than ₱'.number_format($balanceBeforePayment, 2).', the balance of loan #'.$loan->loan_id.' before this payment.'])
                ->withInput();
        }

        // replace the old receipt, no new file keeps the old one
        $receipt = $payment->receipt;
        if ($request->hasFile('receipt')) {
            if ($payment->receipt) {
                Storage::disk('public')->delete($payment->receipt);
            }
            $receipt = $request->file('receipt')->store('receipts', 'public');
        }

        $payment->update([
            'payment_amount' => $paymentAmount,
            'payment_date' => $inputs['payment_date'],
            'receipt' => $receipt,
        ]);

        $remainingBalance = round($balanceBeforePayment - $paymentAmount, 2);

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
            'action' => "Updated payment #{$payment->payment_id} on loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.payments.index')
            ->with('status', "Payment #{$payment->payment_id} was saved. Loan #{$loan->loan_id} now has ₱".number_format($remainingBalance, 2).' left to pay.');
    }

    // delete payment and add it back to the balance
    public function destroy(Payment $payment)
    {
        $loan = Loan::find($payment->loan_id);

        // paid loan goes back to approved
        $loan->update([
            'outstanding_balance' => round($loan->outstanding_balance + $payment->payment_amount, 2),
            'status' => 'approved',
        ]);

        $payment->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted payment #{$payment->payment_id} (₱".number_format($payment->payment_amount, 2).") on loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.payments.index')
            ->with('status', "Payment #{$payment->payment_id} was deleted. ₱".number_format($payment->payment_amount, 2)." was added back to loan #{$loan->loan_id}.");
    }

    // deleted payments with search
    public function archived(Request $request)
    {
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $payments = Payment::onlyTrashed()
            ->join('loans', 'loans.loan_id', '=', 'payments.loan_id')
            ->join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'payments.*',
                'members.first_name as borrower_first_name',
                'members.middle_name as borrower_middle_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name',
                'loans.outstanding_balance as loan_balance'
            )
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(members.first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(members.last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(members.first_name || ' ' || members.last_name) LIKE ?", [$searchWord])
                ->orWhereRaw('LOWER(loan_types.loan_type_name) LIKE ?', [$searchWord])))
            ->orderBy('payments.deleted_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view(Auth::user()->role.'.payments.archived', compact('payments', 'search'));
    }

    // the amount comes off the loan balance again
    public function restore($id)
    {
        $payment = Payment::onlyTrashed()->findOrFail($id);
        $loan = Loan::find($payment->loan_id);

        if (! $loan || ! $loan->canReceivePayment()) {
            return redirect()->route(Auth::user()->role.'.payments.archived')
                ->with('error', "Payment #{$payment->payment_id} cannot be restored because loan #{$payment->loan_id} can no longer receive payments.");
        }

        if ($payment->payment_amount > $loan->outstanding_balance) {
            return redirect()->route(Auth::user()->role.'.payments.archived')
                ->with('error', "Payment #{$payment->payment_id} cannot be restored because ₱".number_format($payment->payment_amount, 2).' is more than the remaining balance of ₱'.number_format($loan->outstanding_balance, 2).'.');
        }

        $payment->restore();

        $remainingBalance = round($loan->outstanding_balance - $payment->payment_amount, 2);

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
            'action' => "Restored payment #{$payment->payment_id} (₱".number_format($payment->payment_amount, 2).") on loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.payments.archived')
            ->with('status', "Payment #{$payment->payment_id} was restored. ₱".number_format($payment->payment_amount, 2)." was taken off loan #{$loan->loan_id} again.");
    }
}
