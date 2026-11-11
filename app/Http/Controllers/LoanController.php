<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanTableFilterRequest;
use App\Models\Loan;
use App\Models\LoanType;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoanController extends Controller
{
    /**
     * Column name in the URL => what the database sorts by.
     *
     * @var array<string, list<string>>
     */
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

    /**
     * Every member's loans, filtered by loan type, status, and the week, month, or year
     * they were applied for, and sorted by any column.
     */
    public function index(LoanTableFilterRequest $request): View
    {
        $sort = $request->sortColumn(array_keys(self::SORTABLE_COLUMNS), 'loan_id');
        $direction = $request->sortDirection('asc');
        $periodRange = $request->periodRange();

        // joined so the table can be sorted by borrower name and loan type name
        $query = Loan::query()
            ->select('loans.*')
            ->join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->with(['borrower', 'loanType'])
            ->when($request->loanTypeId(), fn ($query, $loanTypeId) => $query->where('loans.loan_type_id', $loanTypeId))
            ->when($request->status(), fn ($query, $status) => $query->where('loans.status', $status))
            ->when($periodRange, fn ($query, $range) => $query
                ->whereDate('loans.date_applied', '>=', $range[0])
                ->whereDate('loans.date_applied', '<=', $range[1]));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        $loans = $query->orderBy('loans.loan_id', $direction)->paginate(10)->withQueryString();

        // admin.loans.index or employee.loans.index, depending on who is logged in
        return view(Auth::user()->role.'.loans.index', [
            'loans' => $loans,
            'loanTypes' => LoanType::orderBy('loan_type_name')->get(['loan_type_id', 'loan_type_name']),
            'periodRange' => $periodRange,
            'sort' => $sort,
            'direction' => $direction,
            ...$this->summary(),
        ]);
    }

    /**
     * Numbers for the cards above the loans table. These always cover every loan.
     *
     * @return array{totalLent: float, lentLoanCount: int, pendingCount: int, pendingAmount: float, activeCount: int, activeBalance: float, paidCount: int}
     */
    private function summary(): array
    {
        $lentLoans = Loan::whereIn('status', ['approved', 'paid']);
        $pendingLoans = Loan::where('status', 'pending');
        $activeLoans = Loan::where('status', 'approved');

        return [
            'totalLent' => (float) (clone $lentLoans)->sum('loan_amount'),
            'lentLoanCount' => (clone $lentLoans)->count(),
            'pendingCount' => (clone $pendingLoans)->count(),
            'pendingAmount' => (float) (clone $pendingLoans)->sum('loan_amount'),
            'activeCount' => (clone $activeLoans)->count(),
            'activeBalance' => (float) (clone $activeLoans)->sum('outstanding_balance'),
            'paidCount' => Loan::where('status', 'paid')->count(),
        ];
    }
}
