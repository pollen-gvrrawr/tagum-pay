<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    // column name in the URL => what the database sorts by
    private const SORTABLE_COLUMNS = [
        'payment_id' => ['payments.payment_id'],
        'loan_id' => ['payments.loan_id'],
        'borrower' => ['members.last_name', 'members.first_name'],
        'loan_type' => ['loan_types.loan_type_name'],
        'payment_amount' => ['payments.payment_amount'],
        'payment_date' => ['payments.payment_date'],
        'status' => ['loans.status'],
    ];

    // every payment, filtered by loan type, loan status, and the week, month, or year
    // it was paid, and sorted by any column; summary cards sit above the table
    public function index(Request $request)
    {
        // bad values in the URL are ignored, so a mistyped link still shows the table
        $loanTypeId = ctype_digit((string) $request->loan_type) ? $request->loan_type : null;
        $status = in_array($request->status, Loan::STATUSES) ? $request->status : null;

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'payment_date';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'desc';

        // the day that picks which week, month, or year to show, today if none was chosen
        $date = today();
        if ($request->date && strtotime($request->date)) {
            $date = Carbon::parse($request->date)->startOfDay();
        }

        // first and last day of the chosen week, month, or year, or null for all time
        $periodRange = null;
        if ($request->period == 'week') {
            $periodRange = [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()->startOfDay()];
        } elseif ($request->period == 'month') {
            $periodRange = [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()->startOfDay()];
        } elseif ($request->period == 'year') {
            $periodRange = [$date->copy()->startOfYear(), $date->copy()->endOfYear()->startOfDay()];
        }

        // joined so the table can show, filter, and sort by the loan, borrower, and loan type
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
            ->when($loanTypeId, fn ($query) => $query->where('loans.loan_type_id', $loanTypeId))
            ->when($status, fn ($query) => $query->where('loans.status', $status))
            ->when($periodRange, fn ($query) => $query
                ->whereDate('payments.payment_date', '>=', $periodRange[0])
                ->whereDate('payments.payment_date', '<=', $periodRange[1]));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // withQueryString() keeps the filters and sorting in the page 2, 3, ... links
        $payments = $query->orderBy('payments.payment_id', $direction)->paginate(10)->withQueryString();

        $loanTypes = LoanType::orderBy('loan_type_name')->get();

        // numbers for the cards above the payments table, these always cover every payment
        $totalCollected = Payment::sum('payment_amount');
        $paymentCount = Payment::count();
        // money still owed on loans that have been approved and are being paid off
        $pendingPayments = Loan::where('status', 'approved')->sum('outstanding_balance');
        $loansBeingPaid = Loan::where('status', 'approved')->where('outstanding_balance', '>', 0)->count();
        $collectedThisMonth = Payment::whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('payment_amount');
        $awaitingApprovalAmount = Loan::where('status', 'pending')->sum('loan_amount');
        $awaitingApprovalCount = Loan::where('status', 'pending')->count();

        // admin.payments.index or employee.payments.index, depending on who is logged in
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
}
