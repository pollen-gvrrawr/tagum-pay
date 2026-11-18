<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Log;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Members tab for admins and employees. Each page renders admin.members.* or
// employee.members.*, depending on who is logged in.
class MemberController extends Controller
{
    public function index()
    {
        // joined so the table can show each member's login account
        $members = Member::leftJoin('users', 'users.user_id', '=', 'members.user_id')
            ->select('members.*', 'users.username', 'users.acc_status')
            ->orderBy('members.member_id')
            ->paginate(10);

        return view(Auth::user()->role.'.members.index', compact('members'));
    }

    public function create()
    {
        $member = new Member;

        // member-role accounts that are not linked to a member yet
        $linkedUserIds = Member::whereNotNull('user_id')->pluck('user_id');
        $accounts = User::where('role', 'member')
            ->whereNotIn('user_id', $linkedUserIds)
            ->orderBy('username')
            ->get();

        return view(Auth::user()->role.'.members.create', compact('member', 'accounts'));
    }

    public function store(Request $request)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'house_no' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'zip_code' => ['required', 'digits:4'],
            // optional: a member-role login account that is not linked to another member yet
            'user_id' => ['nullable', 'integer', 'exists:users,user_id', 'unique:members,user_id'],
        ], $this->messages());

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

        return redirect()->route(Auth::user()->role.'.members.show', $member)
            ->with('status', "{$member->first_name} {$member->last_name} was added as a member.");
    }

    public function show(Member $member)
    {
        // the login account of this member, null if it has none
        $user = User::where('user_id', $member->user_id)->first();

        // this member's loans, newest first
        $loans = Loan::join('loan_types', 'loan_types.loan_type_id', '=', 'loans.loan_type_id')
            ->select('loans.*', 'loan_types.loan_type_name')
            ->where('loans.borrower_id', $member->member_id)
            ->orderBy('loans.loan_id', 'desc')
            ->get();

        return view(Auth::user()->role.'.members.show', compact('member', 'user', 'loans'));
    }

    public function edit(Member $member)
    {
        // member-role accounts that are not linked to a member yet, plus this member's own account
        $linkedUserIds = Member::whereNotNull('user_id')
            ->where('member_id', '!=', $member->member_id)
            ->pluck('user_id');
        $accounts = User::where('role', 'member')
            ->whereNotIn('user_id', $linkedUserIds)
            ->orderBy('username')
            ->get();

        return view(Auth::user()->role.'.members.edit', compact('member', 'accounts'));
    }

    public function update(Request $request, Member $member)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'house_no' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'zip_code' => ['required', 'digits:4'],
            // the account can stay linked to this member, but not to another one
            'user_id' => ['nullable', 'integer', 'exists:users,user_id', 'unique:members,user_id,'.$member->member_id.',member_id'],
        ], $this->messages());

        if ($request->user_id && User::where('user_id', $request->user_id)->where('role', 'member')->doesntExist()) {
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

        return redirect()->route(Auth::user()->role.'.members.show', $member)
            ->with('status', 'The member details were saved.');
    }

    // members with loans are kept, because deleting them would also delete their loans and payment history
    public function destroy(Member $member)
    {
        if (Loan::where('borrower_id', $member->member_id)->exists()) {
            return redirect()->route(Auth::user()->role.'.members.show', $member)
                ->with('error', 'This member has loans, so they cannot be deleted. Their loan and payment records must be kept.');
        }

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

    // error messages for the add and edit member forms
    private function messages()
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'contact_no.required' => 'Contact number is required.',
            'contact_no.regex' => 'The contact number must be a valid PH mobile number, e.g. 09171234567 or +639171234567.',
            'house_no.required' => 'House number is required.',
            'house_no.max' => 'House number must not be more than 50 characters.',
            'street.required' => 'Street is required.',
            'barangay.required' => 'Barangay is required.',
            'city.required' => 'City is required.',
            'province.required' => 'Province is required.',
            'zip_code.required' => 'ZIP code is required.',
            'zip_code.digits' => 'ZIP code must be 4 digits.',
            'user_id.exists' => 'Please choose a member account from the list.',
            'user_id.unique' => 'That account is already linked to another member.',
        ];
    }
}
