<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanType;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class LoanController extends Controller
{
    // column name in the URL => what the database sorts by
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

    // every member's loans, filtered by loan type, status, and the week, month, or year
    // they were applied for, and sorted by any column
    public function index(Request $request)
    {
        // bad values in the URL are ignored, so a mistyped link still shows the table
        $loanTypeId = ctype_digit((string) $request->loan_type) ? $request->loan_type : null;
        $status = in_array($request->status, Loan::STATUSES) ? $request->status : null;

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'loan_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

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

        // joined so the table can show and sort by the borrower name and loan type name
        $query = Loan::join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select(
                'loans.*',
                'members.first_name as borrower_first_name',
                'members.middle_name as borrower_middle_name',
                'members.last_name as borrower_last_name',
                'loan_types.loan_type_name'
            )
            ->when($loanTypeId, fn ($query) => $query->where('loans.loan_type_id', $loanTypeId))
            ->when($status, fn ($query) => $query->where('loans.status', $status))
            ->when($periodRange, fn ($query) => $query
                ->whereDate('loans.date_applied', '>=', $periodRange[0])
                ->whereDate('loans.date_applied', '<=', $periodRange[1]));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // withQueryString() keeps the filters and sorting in the page 2, 3, ... links
        $loans = $query->orderBy('loans.loan_id', $direction)->paginate(10)->withQueryString();

        $loanTypes = LoanType::orderBy('loan_type_name')->get();

        // numbers for the cards above the loans table, these always cover every loan
        $totalLent = Loan::whereIn('status', ['approved', 'paid'])->sum('loan_amount');
        $lentLoanCount = Loan::whereIn('status', ['approved', 'paid'])->count();
        $pendingCount = Loan::where('status', 'pending')->count();
        $pendingAmount = Loan::where('status', 'pending')->sum('loan_amount');
        $activeCount = Loan::where('status', 'approved')->count();
        $activeBalance = Loan::where('status', 'approved')->sum('outstanding_balance');
        $paidCount = Loan::where('status', 'paid')->count();

        // admin.loans.index or employee.loans.index, depending on who is logged in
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
}
