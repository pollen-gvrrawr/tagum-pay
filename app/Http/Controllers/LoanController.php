<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class LoanController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'loan_id' => ['loans.loan_id'],
        'borrower' => ['members.last_name', 'members.first_name'],
        'loan_type' => ['loan_types.loan_type_name'],
        'loan_amount' => ['loans.loan_amount'],
        'interest_rate' => ['loans.interest_rate'],
        'loan_term' => ['loans.loan_term'],
        'outstanding_balance' => ['loans.outstanding_balance'],
        'date_applied' => ['loans.date_applied'],
        'date_approved' => ['loans.date_approved'],
        'status' => ['loans.status'],
    ];

    // loans list with filters and sorting
    public function index(Request $request)
    {
        // ignore invalid filter values
        $loanTypeId = ctype_digit((string) $request->loan_type) ? $request->loan_type : null;
        $status = in_array($request->status, Loan::STATUSES) ? $request->status : null;

        // search ignores upper/lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'loan_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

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

        // get borrower and loan type names
        $query = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'loans.*',
                'members.first_name as borrower_first_name',
                'members.middle_name as borrower_middle_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name'
            )
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(members.first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(members.last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(members.first_name || ' ' || members.last_name) LIKE ?", [$searchWord])))
            ->when($loanTypeId, fn ($query) => $query->where('loans.loan_type_id', $loanTypeId))
            ->when($status, fn ($query) => $query->where('loans.status', $status))
            ->when($periodRange, fn ($query) => $query
                ->whereDate('loans.date_applied', '>=', $periodRange[0])
                ->whereDate('loans.date_applied', '<=', $periodRange[1]));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // keep filters when changing pages
        $loans = $query->orderBy('loans.loan_id', $direction)->paginate(10)->withQueryString();

        $loanTypes = LoanType::orderBy('loan_type_name')->get();

        // totals for the cards on top
        $totalLent = Loan::whereIn('status', ['approved', 'paid'])->sum('loan_amount');
        $lentLoanCount = Loan::whereIn('status', ['approved', 'paid'])->count();
        $pendingCount = Loan::where('status', 'pending')->count();
        $pendingAmount = Loan::where('status', 'pending')->sum('loan_amount');
        $activeCount = Loan::where('status', 'approved')->count();
        $activeBalance = Loan::where('status', 'approved')->sum('outstanding_balance');
        $paidCount = Loan::where('status', 'paid')->count();

        // admin or employee view
        return view(Auth::user()->role.'.loans.index', compact(
            'loans',
            'loanTypes',
            'periodRange',
            'sort',
            'direction',
            'totalLent',
            'lentLoanCount',
            'pendingCount',
            'pendingAmount',
            'activeCount',
            'activeBalance',
            'paidCount'
        ));
    }

    // add loan form
    public function create()
    {
        $loan = new Loan;
        $members = Member::orderBy('last_name')->orderBy('first_name')->get();
        $loanTypes = LoanType::orderBy('loan_type_name')->get();
        $termOptions = Loan::TERM_OPTIONS;
        $interestRate = Loan::DEFAULT_INTEREST_RATE;

        return view(Auth::user()->role.'.loans.create', compact('loan', 'members', 'loanTypes', 'termOptions', 'interestRate'));
    }

    // save new loan as pending
    public function store(Request $request)
    {
        $inputs = $request->validate([
            'borrower_id' => ['required', 'integer', 'exists:members,member_id,deleted_at,NULL'],
            'loan_type_id' => ['required', 'integer', 'exists:loan_types,loan_type_id,deleted_at,NULL'],
            'loan_amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.Loan::MIN_AMOUNT, 'max:'.Loan::MAX_AMOUNT],
            'loan_term' => ['required', 'integer', 'in:'.implode(',', Loan::TERM_OPTIONS)],
        ], [
            'borrower_id.required' => 'Please choose a member.',
            'borrower_id.integer' => 'Please choose a member from the list.',
            'borrower_id.exists' => 'Please choose a member from the list.',
            'loan_type_id.required' => 'Please choose a loan type.',
            'loan_type_id.integer' => 'Please choose a loan type from the list.',
            'loan_type_id.exists' => 'Please choose a loan type from the list.',
            'loan_amount.required' => 'Please enter the loan amount.',
            'loan_amount.numeric' => 'The loan amount must be a number.',
            'loan_amount.decimal' => 'The loan amount can have at most 2 decimal places.',
            'loan_amount.min' => 'The smallest loan is ₱'.number_format(Loan::MIN_AMOUNT).'.',
            'loan_amount.max' => 'The largest loan is ₱'.number_format(Loan::MAX_AMOUNT).'.',
            'loan_term.required' => 'Please choose a loan term.',
            'loan_term.integer' => 'Please choose a loan term from the list.',
            'loan_term.in' => 'Please choose a loan term from the list.',
        ]);

        $loan = Loan::create([
            'borrower_id' => $inputs['borrower_id'],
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
            'action' => "Added loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
            ->with('status', "Loan #{$loan->loan_id} was added. It is waiting for approval.");
    }

    // view or edit a loan
    // only pending loans can be changed
    public function edit(Loan $loan)
    {
        // get borrower and loan type names
        $loan = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'loans.*',
                'members.first_name as borrower_first_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name'
            )
            ->where('loans.loan_id', $loan->loan_id)
            ->first();

        $payments = Payment::where('loan_id', $loan->loan_id)
            ->orderBy('payment_date', 'desc')
            ->orderBy('payment_id', 'desc')
            ->get();

        $totalPaid = $payments->sum('payment_amount');
        $members = Member::orderBy('last_name')->orderBy('first_name')->get();
        $loanTypes = LoanType::orderBy('loan_type_name')->get();
        $termOptions = Loan::TERM_OPTIONS;
        $interestRate = $loan->interest_rate;

        return view(Auth::user()->role.'.loans.edit', compact('loan', 'payments', 'totalPaid', 'members', 'loanTypes', 'termOptions', 'interestRate'));
    }

    public function update(Request $request, Loan $loan)
    {
        if ($loan->status != 'pending') {
            return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
                ->with('error', 'Only pending loans can be edited.');
        }

        $inputs = $request->validate([
            'borrower_id' => ['required', 'integer', 'exists:members,member_id,deleted_at,NULL'],
            'loan_type_id' => ['required', 'integer', 'exists:loan_types,loan_type_id,deleted_at,NULL'],
            'loan_amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.Loan::MIN_AMOUNT, 'max:'.Loan::MAX_AMOUNT],
            'loan_term' => ['required', 'integer', 'in:'.implode(',', Loan::TERM_OPTIONS)],
        ], [
            'borrower_id.required' => 'Please choose a member.',
            'borrower_id.integer' => 'Please choose a member from the list.',
            'borrower_id.exists' => 'Please choose a member from the list.',
            'loan_type_id.required' => 'Please choose a loan type.',
            'loan_type_id.integer' => 'Please choose a loan type from the list.',
            'loan_type_id.exists' => 'Please choose a loan type from the list.',
            'loan_amount.required' => 'Please enter the loan amount.',
            'loan_amount.numeric' => 'The loan amount must be a number.',
            'loan_amount.decimal' => 'The loan amount can have at most 2 decimal places.',
            'loan_amount.min' => 'The smallest loan is ₱'.number_format(Loan::MIN_AMOUNT).'.',
            'loan_amount.max' => 'The largest loan is ₱'.number_format(Loan::MAX_AMOUNT).'.',
            'loan_term.required' => 'Please choose a loan term.',
            'loan_term.integer' => 'Please choose a loan term from the list.',
            'loan_term.in' => 'Please choose a loan term from the list.',
        ]);

        // no payments yet, so balance is the new total
        $loan->update([
            'borrower_id' => $inputs['borrower_id'],
            'loan_type_id' => $inputs['loan_type_id'],
            'loan_amount' => $inputs['loan_amount'],
            'loan_term' => $inputs['loan_term'],
            'outstanding_balance' => Loan::totalPayable($inputs['loan_amount'], $loan->interest_rate),
        ]);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Updated loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
            ->with('status', 'The loan details were saved.');
    }

    // only pending or rejected loans can be deleted
    public function destroy(Loan $loan)
    {
        if ($loan->status != 'pending' && $loan->status != 'rejected') {
            return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
                ->with('error', 'Approved and paid loans cannot be deleted. Their records must be kept.');
        }

        $loanId = $loan->loan_id;
        $loan->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted loan #{$loanId}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loans.index')
            ->with('status', "Loan #{$loanId} was deleted.");
    }

    // approve a pending loan
    public function approve(Loan $loan)
    {
        if ($loan->status != 'pending') {
            return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
                ->with('error', 'Only pending loans can be approved.');
        }

        $loan->update([
            'status' => 'approved',
            'date_approved' => today(),
        ]);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Approved loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
            ->with('status', "Loan #{$loan->loan_id} was approved. Disburse it once the money is released to the member.");
    }

    // reject a pending loan
    public function reject(Loan $loan)
    {
        if ($loan->status != 'pending') {
            return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
                ->with('error', 'Only pending loans can be rejected.');
        }

        $loan->update([
            'status' => 'rejected',
        ]);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Rejected loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
            ->with('status', "Loan #{$loan->loan_id} was rejected.");
    }

    // release the money, then the member can pay
    public function disburse(Loan $loan)
    {
        if ($loan->status != 'approved' || $loan->date_disbursed != null) {
            return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
                ->with('error', 'Only approved loans that have not been disbursed yet can be disbursed.');
        }

        $loan->update([
            'date_disbursed' => today(),
        ]);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Disbursed loan #{$loan->loan_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loans.edit', $loan)
            ->with('status', "Loan #{$loan->loan_id} was disbursed. The member can now make payments.");
    }
}
