<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanTableFilterRequest;
use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Column name in the URL => what the database sorts by.
     *
     * @var array<string, list<string>>
     */
    private const SORTABLE_COLUMNS = [
        'payment_id' => ['payments.payment_id'],
        'loan_id' => ['payments.loan_id'],
        'borrower' => ['members.last_name', 'members.first_name'],
        'loan_type' => ['loan_types.loan_type_name'],
        'payment_amount' => ['payments.payment_amount'],
        'payment_date' => ['payments.payment_date'],
        'status' => ['loans.status'],
    ];

    /**
     * Every payment, filtered by loan type, loan status, and the week, month, or year
     * it was paid, and sorted by any column. Summary cards sit above the table.
     */
    public function index(LoanTableFilterRequest $request): View
    {
        $sort = $request->sortColumn(array_keys(self::SORTABLE_COLUMNS), 'payment_date');
        $direction = $request->sortDirection('desc');
        $periodRange = $request->periodRange();

        // joined so the table can be filtered and sorted by the loan, borrower, and loan type
        $query = Payment::query()
            ->select('payments.*')
            ->with(['loan.borrower', 'loan.loanType'])
            ->join('loans', 'loans.loan_id', '=', 'payments.loan_id')
            ->join('members', 'members.member_id', '=', 'loans.borrower_id')
            ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->when($request->loanTypeId(), fn ($query, $loanTypeId) => $query->where('loans.loan_type_id', $loanTypeId))
            ->when($request->status(), fn ($query, $status) => $query->where('loans.status', $status))
            ->when($periodRange, fn ($query, $range) => $query
                ->whereDate('payments.payment_date', '>=', $range[0])
                ->whereDate('payments.payment_date', '<=', $range[1]));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        $payments = $query->orderBy('payments.payment_id', $direction)->paginate(10)->withQueryString();

        // admin.payments.index or employee.payments.index, depending on who is logged in
        return view(Auth::user()->role.'.payments.index', [
            'payments' => $payments,
            'loanTypes' => LoanType::orderBy('loan_type_name')->get(['loan_type_id', 'loan_type_name']),
            'periodRange' => $periodRange,
            'sort' => $sort,
            'direction' => $direction,
            ...$this->summary(),
        ]);
    }

    /**
     * Numbers for the cards above the payments table. These always cover every payment.
     *
     * @return array{totalCollected: float, paymentCount: int, pendingPayments: float, loansBeingPaid: int, collectedThisMonth: float, awaitingApprovalAmount: float, awaitingApprovalCount: int}
     */
    private function summary(): array
    {
        // money still owed on loans that have been approved and are being paid off
        $approvedLoans = Loan::where('status', 'approved');
        $pendingLoans = Loan::where('status', 'pending');

        return [
            'totalCollected' => (float) Payment::sum('payment_amount'),
            'paymentCount' => Payment::count(),
            'pendingPayments' => (float) (clone $approvedLoans)->sum('outstanding_balance'),
            'loansBeingPaid' => (clone $approvedLoans)->where('outstanding_balance', '>', 0)->count(),
            'collectedThisMonth' => (float) Payment::whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('payment_amount'),
            'awaitingApprovalAmount' => (float) (clone $pendingLoans)->sum('loan_amount'),
            'awaitingApprovalCount' => (clone $pendingLoans)->count(),
        ];
    }
}
