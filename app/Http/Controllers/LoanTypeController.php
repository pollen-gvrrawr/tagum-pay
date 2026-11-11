<?php

namespace App\Http\Controllers;

use App\Models\LoanType;
use Illuminate\Support\Facades\Auth;

class LoanTypeController extends Controller
{
    public function index()
    {
        // loans_count = how many loans use each loan type
        $loanTypes = LoanType::withCount('loans')->orderBy('loan_type_id')->paginate(10);

        // admin.loan-types.index or employee.loan-types.index, depending on who is logged in
        return view(Auth::user()->role.'.loan-types.index', compact('loanTypes'));
    }
}
