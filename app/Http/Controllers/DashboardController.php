<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Send the user to the dashboard for their role.
     *
     * Fortify's home is `/dashboard`, so this is where users land after
     * logging in, registering, or verifying their email.
     */
    public function index(): RedirectResponse
    {
        $routeName = Auth::user()->dashboardRouteName();

        if ($routeName === null) {
            abort(403, 'Your account has no role assigned.');
        }

        return redirect()->route($routeName);
    }

    public function admin(): View
    {
        return view('admin.dashboard', [
            'user' => Auth::user(),
            ...$this->cooperativeSummary(),
            'totalUsers' => User::count(),
            'logsToday' => Log::whereDate('date', today())->count(),
        ]);
    }

    public function employee(): View
    {
        return view('employee.dashboard', [
            'user' => Auth::user(),
            ...$this->cooperativeSummary(),
        ]);
    }

    public function member(): View
    {
        return view('member.dashboard', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Summary numbers shown on both the admin and employee dashboards.
     *
     * @return array{totalMembers: int, activeLoans: int, pendingLoans: int, totalCollected: float|int|string, outstandingBalance: float|int|string, paymentsToday: int}
     */
    private function cooperativeSummary(): array
    {
        return [
            'totalMembers' => Member::count(),
            'activeLoans' => Loan::where('status', 'approved')->count(),
            'pendingLoans' => Loan::where('status', 'pending')->count(),
            'totalCollected' => Payment::sum('payment_amount'),
            'outstandingBalance' => Loan::where('status', 'approved')->sum('outstanding_balance'),
            'paymentsToday' => Payment::whereDate('payment_date', today())->count(),
        ];
    }
}
