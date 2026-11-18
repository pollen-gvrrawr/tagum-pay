<?php

namespace App\Http\Controllers;

use App\Models\LoanType;
use Illuminate\Support\Facades\Auth;

class LoanTypeController extends Controller
{
    public function index()
    {
        // loans_count = how many loans use each loan type
        $loanTypes = LoanType::leftJoin('loans', 'loans.loan_type_id', '=', 'loan_types.loan_type_id')
            ->select('loan_types.*')
            ->selectRaw('count(loans.loan_id) as loans_count')
            ->groupBy('loan_types.loan_type_id', 'loan_types.loan_type_name', 'loan_types.description', 'loan_types.created_at', 'loan_types.updated_at')
            ->orderBy('loan_types.loan_type_id')
            ->paginate(10);

        // admin.loan-types.index or employee.loan-types.index, depending on who is logged in
        return view(Auth::user()->role.'.loan-types.index', compact('loanTypes'));
    }
}
