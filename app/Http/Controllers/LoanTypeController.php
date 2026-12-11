<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Loan types page for admins and employees
class LoanTypeController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'loan_type_id' => 'loan_types.loan_type_id',
        'loan_type_name' => 'loan_types.loan_type_name',
        'loans_count' => 'loans_count',
        'created_at' => 'loan_types.created_at',
    ];

    // loan types list with search and sorting
    public function index(Request $request)
    {
        // ignore invalid filter values
        $usage = in_array($request->usage, ['used', 'unused']) ? $request->usage : null;

        // search ignores upper/lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'loan_type_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

        // count loans per loan type, joined tables don't skip deleted rows on their own
        $loanTypes = LoanType::leftJoin('loans', function ($join) {
            $join->on('loans.loan_type_id', '=', 'loan_types.loan_type_id')
                ->whereNull('loans.deleted_at');
        })
            ->select('loan_types.*')
            ->selectRaw('count(loans.loan_id) as loans_count')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(loan_types.loan_type_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(loan_types.description) LIKE ?', [$searchWord])))
            ->groupBy('loan_types.loan_type_id', 'loan_types.loan_type_name', 'loan_types.description', 'loan_types.created_at', 'loan_types.updated_at', 'loan_types.deleted_at')
            // filter by loan count
            ->when($usage == 'used', fn ($query) => $query->havingRaw('count(loans.loan_id) > 0'))
            ->when($usage == 'unused', fn ($query) => $query->havingRaw('count(loans.loan_id) = 0'))
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('loan_types.loan_type_id', $direction)
            // keep filters when changing pages
            ->paginate(10)
            ->withQueryString();

        // admin or employee view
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
        ], [
            'loan_type_name.required' => 'Please enter the loan type name.',
            'loan_type_name.max' => 'The loan type name must not be more than 255 characters.',
            'loan_type_name.unique' => 'There is already a loan type with this name.',
            'description.max' => 'The description must not be more than 1000 characters.',
        ]);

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
        // loans using this type
        $loansCount = Loan::where('loan_type_id', $loanType->loan_type_id)->count();

        return view(Auth::user()->role.'.loan-types.edit', compact('loanType', 'loansCount'));
    }

    public function update(Request $request, LoanType $loanType)
    {
        $inputs = $request->validate([
            // name must be unique
            'loan_type_name' => ['required', 'string', 'max:255', 'unique:loan_types,loan_type_name,'.$loanType->loan_type_id.',loan_type_id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'loan_type_name.required' => 'Please enter the loan type name.',
            'loan_type_name.max' => 'The loan type name must not be more than 255 characters.',
            'loan_type_name.unique' => 'There is already a loan type with this name.',
            'description.max' => 'The description must not be more than 1000 characters.',
        ]);

        $loanType->update($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Updated loan type #{$loanType->loan_type_id} ({$loanType->loan_type_name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loan-types.index')
            ->with('status', "{$loanType->loan_type_name} was saved.");
    }

    public function destroy(LoanType $loanType)
    {
        // soft delete, old loans keep the name
        $loanType->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted loan type #{$loanType->loan_type_id} ({$loanType->loan_type_name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loan-types.index')
            ->with('status', "{$loanType->loan_type_name} was deleted.");
    }

    // deleted loan types with search
    public function archived(Request $request)
    {
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $loanTypes = LoanType::onlyTrashed()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(loan_type_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(description) LIKE ?', [$searchWord])))
            ->orderBy('deleted_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view(Auth::user()->role.'.loan-types.archived', compact('loanTypes', 'search'));
    }

    public function restore($id)
    {
        $loanType = LoanType::onlyTrashed()->findOrFail($id);
        $loanType->restore();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Restored loan type #{$loanType->loan_type_id} ({$loanType->loan_type_name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.loan-types.archived')
            ->with('status', "{$loanType->loan_type_name} was restored.");
    }
}
