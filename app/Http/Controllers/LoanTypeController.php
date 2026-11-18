<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Loan Types tab for admins and employees. Each page renders admin.loan-types.* or
// employee.loan-types.*, depending on who is logged in.
class LoanTypeController extends Controller
{
    // column name in the URL => what the database sorts by
    private const SORTABLE_COLUMNS = [
        'loan_type_id' => 'loan_types.loan_type_id',
        'loan_type_name' => 'loan_types.loan_type_name',
        'loans_count' => 'loans_count',
        'created_at' => 'loan_types.created_at',
    ];

    // every loan type, filtered by a search word and whether loans use it, and sorted by any column
    public function index(Request $request)
    {
        // bad values in the URL are ignored, so a mistyped link still shows the table
        $usage = in_array($request->usage, ['used', 'unused']) ? $request->usage : null;

        // LOWER() on both sides makes the search ignore upper and lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'loan_type_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

        // loans_count = how many loans use each loan type
        $loanTypes = LoanType::leftJoin('loans', 'loans.loan_type_id', '=', 'loan_types.loan_type_id')
            ->select('loan_types.*')
            ->selectRaw('count(loans.loan_id) as loans_count')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(loan_types.loan_type_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(loan_types.description) LIKE ?', [$searchWord])))
            ->groupBy('loan_types.loan_type_id', 'loan_types.loan_type_name', 'loan_types.description', 'loan_types.created_at', 'loan_types.updated_at')
            // havingRaw because the count is only known after grouping
            ->when($usage == 'used', fn ($query) => $query->havingRaw('count(loans.loan_id) > 0'))
            ->when($usage == 'unused', fn ($query) => $query->havingRaw('count(loans.loan_id) = 0'))
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('loan_types.loan_type_id', $direction)
            // withQueryString() keeps the filters and sorting in the page 2, 3, ... links
            ->paginate(10)
            ->withQueryString();

        // admin.loan-types.index or employee.loan-types.index, depending on who is logged in
        return view(Auth::user()->role.'.loan-types.index', compact('loanTypes', 'search', 'usage', 'sort', 'direction'));
    }

    public function create()
    {
        $loanType = new LoanType;

        return view(Auth::user()->role.'.loan-types.create', compact('loanType'));
    }

    public function store(Request $request)
    {
        $inputs = $request->validate([
            'loan_type_name' => ['required', 'string', 'max:255', 'unique:loan_types,loan_type_name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], $this->messages());

        $loanType = LoanType::create($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Added loan type #{$loanType->loan_type_id} ({$loanType->loan_type_name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loan-types.index')
            ->with('status', "{$loanType->loan_type_name} was added.");
    }

    public function edit(LoanType $loanType)
    {
        // shown on the form, so staff know the change also shows on these loans
        $loansCount = Loan::where('loan_type_id', $loanType->loan_type_id)->count();

        return view(Auth::user()->role.'.loan-types.edit', compact('loanType', 'loansCount'));
    }

    public function update(Request $request, LoanType $loanType)
    {
        $inputs = $request->validate([
            // the name can stay the same, but cannot be the name of another loan type
            'loan_type_name' => ['required', 'string', 'max:255', 'unique:loan_types,loan_type_name,'.$loanType->loan_type_id.',loan_type_id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], $this->messages());

        $loanType->update($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Updated loan type #{$loanType->loan_type_id} ({$loanType->loan_type_name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loan-types.index')
            ->with('status', "{$loanType->loan_type_name} was saved.");
    }

    // loan types used by loans are kept, because the loans need them
    public function destroy(LoanType $loanType)
    {
        if (Loan::where('loan_type_id', $loanType->loan_type_id)->exists()) {
            return redirect()->route(Auth::user()->role.'.loan-types.index')
                ->with('error', "{$loanType->loan_type_name} is used by loans, so it cannot be deleted.");
        }

        $loanType->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted loan type #{$loanType->loan_type_id} ({$loanType->loan_type_name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loan-types.index')
            ->with('status', "{$loanType->loan_type_name} was deleted.");
    }

    // error messages for the add and edit loan type forms
    private function messages()
    {
        return [
            'loan_type_name.required' => 'Please enter the loan type name.',
            'loan_type_name.max' => 'The loan type name must not be more than 255 characters.',
            'loan_type_name.unique' => 'There is already a loan type with this name.',
            'description.max' => 'The description must not be more than 1000 characters.',
        ];
    }
}
