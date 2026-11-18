<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    // after logging in, send the user to the dashboard for their role
    public function index()
    {
        // e.g. admin.dashboard, employee.dashboard, or member.dashboard
        $routeName = Auth::user()->dashboardRouteName();

        if ($routeName == null) {
            abort(403, 'Your account has no role assigned.');
        }

        return redirect()->route($routeName);
    }

    public function admin()
    {
        $user = Auth::user();

        $totalMembers = Member::count();
        $activeLoans = Loan::where('status', 'approved')->count();
        $pendingLoans = Loan::where('status', 'pending')->count();
        $totalCollected = Payment::sum('payment_amount');
        $outstandingBalance = Loan::where('status', 'approved')->sum('outstanding_balance');
        $paymentsToday = Payment::whereDate('payment_date', today())->count();

        // for admin only
        $totalUsers = User::count();
        $logsToday = Log::whereDate('date', today())->count();

        return view('admin.dashboard', compact(
            'user',
            'totalMembers',
            'activeLoans',
            'pendingLoans',
            'totalCollected',
            'outstandingBalance',
            'paymentsToday',
            'totalUsers',
            'logsToday'
        ));
    }

    public function employee()
    {
        $user = Auth::user();

        $totalMembers = Member::count();
        $activeLoans = Loan::where('status', 'approved')->count();
        $pendingLoans = Loan::where('status', 'pending')->count();
        $totalCollected = Payment::sum('payment_amount');
        $outstandingBalance = Loan::where('status', 'approved')->sum('outstanding_balance');
        $paymentsToday = Payment::whereDate('payment_date', today())->count();

        return view('employee.dashboard', compact(
            'user',
            'totalMembers',
            'activeLoans',
            'pendingLoans',
            'totalCollected',
            'outstandingBalance',
            'paymentsToday'
        ));
    }

    public function member()
    {
        $user = Auth::user();
        $member = Member::where('user_id', $user->user_id)->first();

        $activeLoans = collect();
        $recentPayments = collect();
        $remainingBalance = 0;
        $totalPaid = 0;
        $pendingCount = 0;

        if ($member) {
            // every loan of this member, the cards are counted from this list so the page needs fewer queries
            $loans = Loan::join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
                ->select('loans.*', 'loan_types.loan_type_name')
                ->where('loans.borrower_id', $member->member_id)
                ->orderBy('loans.loan_id', 'desc')
                ->get();

            // every payment of this member, newest first
            $payments = Payment::join('loans', 'loans.loan_id', '=', 'payments.loan_id')
                ->join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
                ->select('payments.*', 'loan_types.loan_type_name')
                ->where('loans.borrower_id', $member->member_id)
                ->orderBy('payments.payment_date', 'desc')
                ->orderBy('payments.payment_id', 'desc')
                ->get();

            // approved loans are the ones still being paid
            $activeLoans = $loans->where('status', 'approved');
            $remainingBalance = $activeLoans->sum('outstanding_balance');
            $pendingCount = $loans->where('status', 'pending')->count();
            $totalPaid = $payments->sum('payment_amount');
            $recentPayments = $payments->take(5);
        }

        return view('member.dashboard', compact(
            'user',
            'member',
            'activeLoans',
            'recentPayments',
            'remainingBalance',
            'totalPaid',
            'pendingCount'
        ));
    }
}
