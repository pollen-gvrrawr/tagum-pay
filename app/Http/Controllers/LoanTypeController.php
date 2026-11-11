<?php

namespace App\Http\Controllers;

use App\Models\LoanType;

class LoanTypeController extends Controller
{
    public function index()
    {
        // loans_count = how many loans use each loan type
        $loanTypes = LoanType::withCount('loans')->orderBy('loan_type_id')->paginate(10);

        return view('loan-types.index', compact('loanTypes'));
    }
}
