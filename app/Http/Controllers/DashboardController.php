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
    public function index()
    {
        $user = Auth::user();

        if ($user->role == 'admin' || $user->role == 'employee') {
            $totalMembers = Member::count();
            $activeLoans = Loan::where('status', 'approved')->count();
            $pendingLoans = Loan::where('status', 'pending')->count();
            $totalCollected = Payment::sum('payment_amount');
            $outstandingBalance = Loan::where('status', 'approved')->sum('outstanding_balance');
            $paymentsToday = Payment::whereDate('payment_date', today())->count();

            // for admin only
            $totalUsers = User::count();
            $logsToday = Log::whereDate('date', today())->count();

            return view('staff.dashboard', compact(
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

        return view('dashboard');
    }
}
