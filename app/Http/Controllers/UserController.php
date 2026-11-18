<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// Users tab, admins only. Admins add, edit, and delete the login accounts of every role.
class UserController extends Controller
{
    // column name in the URL => what the database sorts by
    private const SORTABLE_COLUMNS = [
        'user_id' => ['user_id'],
        'name' => ['last_name', 'first_name'],
        'username' => ['username'],
        'email' => ['email'],
        'role' => ['role'],
        'acc_status' => ['acc_status'],
        'created_at' => ['created_at'],
    ];

    // every user, filtered by a search word, role, and account status, and sorted by any column
    public function index(Request $request)
    {
        // bad values in the URL are ignored, so a mistyped link still shows the table
        $role = in_array($request->role, ['admin', 'employee', 'member']) ? $request->role : null;
        $status = in_array($request->acc_status, ['active', 'inactive']) ? $request->acc_status : null;

        // LOWER() on both sides makes the search ignore upper and lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'user_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

        $query = User::query()
            // the first name, last name, whole name, username, or email
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$searchWord])
                ->orWhereRaw('LOWER(username) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(email) LIKE ?', [$searchWord])))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($status, fn ($query) => $query->where('acc_status', $status));

        foreach (self::SORTABLE_COLUMNS[$sort] as $column) {
            $query->orderBy($column, $direction);
        }

        // withQueryString() keeps the filters and sorting in the page 2, 3, ... links
        $users = $query->orderBy('user_id', $direction)->paginate(10)->withQueryString();

        // users who have done something in the logs cannot be deleted, so their delete button is turned off
        $usersWithLogs = Log::whereIn('user_id', $users->pluck('user_id'))
            ->distinct()
            ->pluck('user_id')
            ->toArray();

        return view('admin.users.index', compact('users', 'usersWithLogs', 'search', 'role', 'status', 'sort', 'direction'));
    }

    public function create()
    {
        $user = new User;

        return view('admin.users.create', compact('user'));
    }

    public function store(Request $request)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,employee,member'],
            'acc_status' => ['required', 'in:active,inactive'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->messages());

        $inputs['password'] = Hash::make($inputs['password']);
        // the admin made this account, so it does not need to verify its email first
        $inputs['email_verified_at'] = now();

        $user = User::create($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Added user #{$user->user_id} ({$user->username})",
            'date' => now(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "{$user->username} was added as {$user->role}.");
    }

    public function edit(User $user)
    {
        // the member this account is linked to, null if it has none
        $member = Member::where('user_id', $user->user_id)->first();

        return view('admin.users.edit', compact('user', 'member'));
    }

    public function update(Request $request, User $user)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            // the username and email can stay the same, but cannot be another user's
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username,'.$user->user_id.',user_id'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->user_id.',user_id'],
            'role' => ['required', 'in:admin,employee,member'],
            'acc_status' => ['required', 'in:active,inactive'],
            // left blank to keep the old password
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], $this->messages());

        // admins cannot lock themselves out
        if ($user->user_id == Auth::user()->user_id && $inputs['role'] != 'admin') {
            return redirect()->back()
                ->withErrors(['role' => 'You cannot change your own role.'])
                ->withInput();
        }

        if ($user->user_id == Auth::user()->user_id && $inputs['acc_status'] != 'active') {
            return redirect()->back()
                ->withErrors(['acc_status' => 'You cannot make your own account inactive.'])
                ->withInput();
        }

        if ($inputs['role'] != 'member' && Member::where('user_id', $user->user_id)->exists()) {
            return redirect()->back()
                ->withErrors(['role' => 'This account is linked to a member, so its role must stay member.'])
                ->withInput();
        }

        if ($request->password) {
            $inputs['password'] = Hash::make($inputs['password']);
        } else {
            unset($inputs['password']);
        }

        $user->update($inputs);

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Updated user #{$user->user_id} ({$user->username})",
            'date' => now(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "{$user->username} was saved.");
    }

    // users with logged actions are kept, so the logs still show who did what
    public function destroy(User $user)
    {
        if ($user->user_id == Auth::user()->user_id) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        if (Log::where('user_id', $user->user_id)->exists()) {
            return redirect()->route('admin.users.index')
                ->with('error', "{$user->username} has actions in the logs, so it cannot be deleted. Set the account to inactive instead.");
        }

        // a linked member is kept, it just has no login account anymore
        $user->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted user #{$user->user_id} ({$user->username})",
            'date' => now(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "{$user->username} was deleted.");
    }

    // error messages for the add and edit user forms
    private function messages()
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'username.required' => 'Username is required.',
            'username.min' => 'The username must be at least 3 characters.',
            'username.max' => 'The username must not be more than 50 characters.',
            'username.regex' => 'The username can only have letters, numbers, dots, dashes, and underscores.',
            'username.unique' => 'That username is already taken.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'That email is already used by another account.',
            'role.required' => 'Please choose a role.',
            'role.in' => 'Please choose a role from the list.',
            'acc_status.required' => 'Please choose an account status.',
            'acc_status.in' => 'Please choose an account status from the list.',
            'password.required' => 'Password is required.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.confirmed' => 'The passwords do not match.',
        ];
    }
}
