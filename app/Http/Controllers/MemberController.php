<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Log;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Members page for admins and employees
class MemberController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'member_id' => ['members.member_id'],
        'name' => ['members.last_name', 'members.first_name'],
        'address' => ['members.city', 'members.barangay'],
        'account' => ['users.username'],
        'loans_count' => ['loans_count'],
        'created_at' => ['members.created_at'],
    ];

    // members list with search, account filter, and sorting
    public function index(Request $request)
    {
        // ignore invalid filter values
        $account = in_array($request->account, ['active', 'inactive', 'none']) ? $request->account : null;

        // search ignores upper/lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'member_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

        // get login account and loan count
        // archived accounts show as no account
        $query = Member::leftJoin('users', function ($join) {
            $join->on('users.user_id', '=', 'members.user_id')
                ->whereNull('users.deleted_at');
        })
            // joined tables don't skip deleted rows on their own
            ->leftJoin('loans', function ($join) {
                $join->on('loans.borrower_id', '=', 'members.member_id')
                    ->whereNull('loans.deleted_at');
            })
            ->select('members.*', 'users.username', 'users.acc_status')
            ->selectRaw('count(loans.loan_id) as loans_count')
            // search name, contact, address, or username
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(members.first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(members.last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(members.first_name || ' ' || members.last_name) LIKE ?", [$searchWord])
                ->orWhereRaw('members.contact_no LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(members.barangay) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(members.city) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(users.username) LIKE ?', [$searchWord])))
            ->when($account == 'active', fn ($query) => $query->where('users.acc_status', 'active'))
            ->when($account == 'inactive', fn ($query) => $query->where('users.acc_status', 'inactive'))
            ->when($account == 'none', fn ($query) => $query->whereNull('users.user_id'))
            // one row per member
            ->groupBy('members.member_id', 'users.username', 'users.acc_status');

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // keep filters when changing pages
        $members = $query->orderBy('members.member_id', $direction)->paginate(10)->withQueryString();

        return view(Auth::user()->role.'.members.index', compact('members', 'search', 'account', 'sort', 'direction'));
    }

    public function create()
    {
        $member = new Member;

        // member accounts not linked yet, archived members keep theirs
        $linkedUserIds = Member::withTrashed()->whereNotNull('user_id')->pluck('user_id');
        $accounts = User::where('role', 'member')
            ->whereNotIn('user_id', $linkedUserIds)
            ->orderBy('username')
            ->get();

        return view(Auth::user()->role.'.members.create', compact('member', 'accounts'));
    }

    public function store(Request $request)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'middle_name' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'contact_no' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'house_no' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'zip_code' => ['required', 'digits:4'],
            // optional login account
            'user_id' => ['nullable', 'integer', 'exists:users,user_id', 'unique:members,user_id'],
        ], [
            'first_name.required' => 'First name is required.',
            'first_name.max' => 'First name must not be more than 255 characters.',
            'first_name.regex' => 'First name can only have letters, spaces, dots, apostrophes, and dashes.',
            'middle_name.max' => 'Middle name must not be more than 255 characters.',
            'middle_name.regex' => 'Middle name can only have letters, spaces, dots, apostrophes, and dashes.',
            'last_name.required' => 'Last name is required.',
            'last_name.max' => 'Last name must not be more than 255 characters.',
            'last_name.regex' => 'Last name can only have letters, spaces, dots, apostrophes, and dashes.',
            'contact_no.required' => 'Contact number is required.',
            'contact_no.regex' => 'The contact number must be a valid PH mobile number, e.g. 09171234567 or +639171234567.',
            'house_no.required' => 'House number is required.',
            'house_no.max' => 'House number must not be more than 50 characters.',
            'street.required' => 'Street is required.',
            'street.max' => 'Street must not be more than 255 characters.',
            'barangay.required' => 'Barangay is required.',
            'barangay.max' => 'Barangay must not be more than 255 characters.',
            'city.required' => 'City is required.',
            'city.max' => 'City must not be more than 255 characters.',
            'province.required' => 'Province is required.',
            'province.max' => 'Province must not be more than 255 characters.',
            'zip_code.required' => 'ZIP code is required.',
            'zip_code.digits' => 'ZIP code must be 4 digits.',
            'user_id.integer' => 'Please choose a member account from the list.',
            'user_id.exists' => 'Please choose a member account from the list.',
            'user_id.unique' => 'That account is already linked to another member.',
        ]);

        if ($request->user_id && User::where('user_id', $request->user_id)->where('role', 'member')->doesntExist()) {
            return redirect()->back()
                ->withErrors(['user_id' => 'Please choose a member account from the list.'])
                ->withInput();
        }

        $member = Member::create($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Added member #{$member->member_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.members.edit', $member)
            ->with('status', "{$member->first_name} {$member->last_name} was added as a member.");
    }

    // member details and their loans
    public function edit(Member $member)
    {
        // member's login account, even if it is archived
        $user = User::withTrashed()->where('user_id', $member->user_id)->first();

        // this member's loans, newest first
        $loans = Loan::join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select('loans.*', 'loan_types.loan_type_name')
            ->where('loans.borrower_id', $member->member_id)
            ->orderBy('loans.loan_id', 'desc')
            ->get();

        // total borrowed and still owed
        $totalBorrowed = $loans->whereIn('status', ['approved', 'paid'])->sum('loan_amount');
        $totalOwed = $loans->where('status', 'approved')->sum('outstanding_balance');

        // unlinked accounts plus this member's own, archived members keep theirs
        $linkedUserIds = Member::withTrashed()->whereNotNull('user_id')
            ->where('member_id', '!=', $member->member_id)
            ->pluck('user_id');
        $accounts = User::where('role', 'member')
            ->whereNotIn('user_id', $linkedUserIds)
            ->orderBy('username')
            ->get();

        return view(Auth::user()->role.'.members.edit', compact('member', 'user', 'loans', 'totalBorrowed', 'totalOwed', 'accounts'));
    }

    public function update(Request $request, Member $member)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'middle_name' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'contact_no' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'house_no' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'zip_code' => ['required', 'digits:4'],
            // can't use another member's account
            'user_id' => ['nullable', 'integer', 'exists:users,user_id', 'unique:members,user_id,'.$member->member_id.',member_id'],
        ], [
            'first_name.required' => 'First name is required.',
            'first_name.max' => 'First name must not be more than 255 characters.',
            'first_name.regex' => 'First name can only have letters, spaces, dots, apostrophes, and dashes.',
            'middle_name.max' => 'Middle name must not be more than 255 characters.',
            'middle_name.regex' => 'Middle name can only have letters, spaces, dots, apostrophes, and dashes.',
            'last_name.required' => 'Last name is required.',
            'last_name.max' => 'Last name must not be more than 255 characters.',
            'last_name.regex' => 'Last name can only have letters, spaces, dots, apostrophes, and dashes.',
            'contact_no.required' => 'Contact number is required.',
            'contact_no.regex' => 'The contact number must be a valid PH mobile number, e.g. 09171234567 or +639171234567.',
            'house_no.required' => 'House number is required.',
            'house_no.max' => 'House number must not be more than 50 characters.',
            'street.required' => 'Street is required.',
            'street.max' => 'Street must not be more than 255 characters.',
            'barangay.required' => 'Barangay is required.',
            'barangay.max' => 'Barangay must not be more than 255 characters.',
            'city.required' => 'City is required.',
            'city.max' => 'City must not be more than 255 characters.',
            'province.required' => 'Province is required.',
            'province.max' => 'Province must not be more than 255 characters.',
            'zip_code.required' => 'ZIP code is required.',
            'zip_code.digits' => 'ZIP code must be 4 digits.',
            'user_id.integer' => 'Please choose a member account from the list.',
            'user_id.exists' => 'Please choose a member account from the list.',
            'user_id.unique' => 'That account is already linked to another member.',
        ]);

        // keeping the current account is fine even if it is archived
        if ($request->user_id && $request->user_id != $member->user_id && User::where('user_id', $request->user_id)->where('role', 'member')->doesntExist()) {
            return redirect()->back()
                ->withErrors(['user_id' => 'Please choose a member account from the list.'])
                ->withInput();
        }

        $member->update($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Updated member #{$member->member_id}",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.members.edit', $member)
            ->with('status', 'The member details were saved.');
    }

    // soft delete, loans are kept
    // employees can only delete members with no loans
    public function destroy(Member $member)
    {
        if (Auth::user()->role != 'admin' && Loan::where('borrower_id', $member->member_id)->exists()) {
            return redirect()->route(Auth::user()->role.'.members.index')
                ->with('error', 'This member has loans, so only an admin can delete them.');
        }

        // the login account stays linked so restoring brings it back
        $name = "{$member->first_name} {$member->last_name}";
        $member->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted member #{$member->member_id} ({$name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.members.index')
            ->with('status', "{$name} was deleted.");
    }

    // deleted members with search
    public function archived(Request $request)
    {
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $members = Member::onlyTrashed()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$searchWord])
                ->orWhereRaw('contact_no LIKE ?', [$searchWord])))
            ->orderBy('deleted_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view(Auth::user()->role.'.members.archived', compact('members', 'search'));
    }

    public function restore($id)
    {
        $member = Member::onlyTrashed()->findOrFail($id);
        $member->restore();

        $name = "{$member->first_name} {$member->last_name}";

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Restored member #{$member->member_id} ({$name})",
            'date' => now(),
        ]);

        return redirect()->route(Auth::user()->role.'.members.archived')
            ->with('status', "{$name} was restored.");
    }
}
