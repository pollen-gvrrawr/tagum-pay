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

        return view('member.dashboard', compact('user'));
    }
}
