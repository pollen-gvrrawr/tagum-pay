<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// Users page, admins only
class UserController extends Controller
{
    // columns the table can be sorted by
    private const SORTABLE_COLUMNS = [
        'user_id' => ['user_id'],
        'name' => ['last_name', 'first_name'],
        'username' => ['username'],
        'email' => ['email'],
        'role' => ['role'],
        'acc_status' => ['acc_status'],
        'created_at' => ['created_at'],
    ];

    // users list with filters and sorting
    public function index(Request $request)
    {
        // ignore invalid filter values
        $role = in_array($request->role, ['admin', 'employee', 'member']) ? $request->role : null;
        $status = in_array($request->acc_status, ['active', 'inactive']) ? $request->acc_status : null;

        // search ignores upper/lower case
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $sort = array_key_exists((string) $request->sort, self::SORTABLE_COLUMNS) ? $request->sort : 'user_id';
        $direction = in_array($request->direction, ['asc', 'desc']) ? $request->direction : 'asc';

        $query = User::query()
            // search name, username, or email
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

        // keep filters when changing pages
        $users = $query->orderBy('user_id', $direction)->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'role', 'status', 'sort', 'direction'));
    }

    // same list as cards with profile pictures
    public function cards(Request $request)
    {
        $role = in_array($request->role, ['admin', 'employee', 'member']) ? $request->role : null;
        $status = in_array($request->acc_status, ['active', 'inactive']) ? $request->acc_status : null;

        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $users = User::when($search, fn ($query) => $query->where(fn ($query) => $query
            ->whereRaw('LOWER(first_name) LIKE ?', [$searchWord])
            ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchWord])
            ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$searchWord])
            ->orWhereRaw('LOWER(username) LIKE ?', [$searchWord])
            ->orWhereRaw('LOWER(email) LIKE ?', [$searchWord])))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($status, fn ($query) => $query->where('acc_status', $status))
            ->orderBy('user_id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.cards', compact('users', 'search', 'role', 'status'));
    }

    public function create()
    {
        $user = new User;

        return view('admin.users.create', compact('user'));
    }

    public function store(Request $request)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'middle_name' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,employee,member'],
            'acc_status' => ['required', 'in:active,inactive'],
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'confirmed'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'first_name.required' => 'First name is required.',
            'first_name.max' => 'First name must not be more than 255 characters.',
            'first_name.regex' => 'First name can only have letters, spaces, dots, apostrophes, and dashes.',
            'middle_name.max' => 'Middle name must not be more than 255 characters.',
            'middle_name.regex' => 'Middle name can only have letters, spaces, dots, apostrophes, and dashes.',
            'last_name.required' => 'Last name is required.',
            'last_name.max' => 'Last name must not be more than 255 characters.',
            'last_name.regex' => 'Last name can only have letters, spaces, dots, apostrophes, and dashes.',
            'username.required' => 'Username is required.',
            'username.min' => 'The username must be at least 3 characters.',
            'username.max' => 'The username must not be more than 50 characters.',
            'username.regex' => 'The username can only have letters, numbers, dots, dashes, and underscores.',
            'username.unique' => 'That username is already taken.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email must not be more than 255 characters.',
            'email.unique' => 'That email is already used by another account.',
            'role.required' => 'Please choose a role.',
            'role.in' => 'Please choose a role from the list.',
            'acc_status.required' => 'Please choose an account status.',
            'acc_status.in' => 'Please choose an account status from the list.',
            'password.required' => 'Password is required.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.regex' => 'The password must have at least one uppercase letter and one number.',
            'password.confirmed' => 'The passwords do not match.',
            'profile_picture.image' => 'The profile picture must be an image.',
            'profile_picture.mimes' => 'The profile picture must be a JPG or PNG file.',
            'profile_picture.max' => 'The profile picture must not be bigger than 2MB.',
        ]);

        $inputs['password'] = Hash::make($inputs['password']);
        // no email verification needed
        $inputs['email_verified_at'] = now();

        // saved in storage/app/public/profile_pictures
        if ($request->hasFile('profile_picture')) {
            $inputs['profile_picture'] = $request->file('profile_picture')->store('profile_pictures', 'public');
        }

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
        // linked member
        $member = Member::where('user_id', $user->user_id)->first();

        return view('admin.users.edit', compact('user', 'member'));
    }

    public function update(Request $request, User $user)
    {
        $inputs = $request->validate([
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'middle_name' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            // must be unique
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username,'.$user->user_id.',user_id'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->user_id.',user_id'],
            'role' => ['required', 'in:admin,employee,member'],
            'acc_status' => ['required', 'in:active,inactive'],
            // blank keeps the old password
            'password' => ['nullable', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'confirmed'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'first_name.required' => 'First name is required.',
            'first_name.max' => 'First name must not be more than 255 characters.',
            'first_name.regex' => 'First name can only have letters, spaces, dots, apostrophes, and dashes.',
            'middle_name.max' => 'Middle name must not be more than 255 characters.',
            'middle_name.regex' => 'Middle name can only have letters, spaces, dots, apostrophes, and dashes.',
            'last_name.required' => 'Last name is required.',
            'last_name.max' => 'Last name must not be more than 255 characters.',
            'last_name.regex' => 'Last name can only have letters, spaces, dots, apostrophes, and dashes.',
            'username.required' => 'Username is required.',
            'username.min' => 'The username must be at least 3 characters.',
            'username.max' => 'The username must not be more than 50 characters.',
            'username.regex' => 'The username can only have letters, numbers, dots, dashes, and underscores.',
            'username.unique' => 'That username is already taken.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email must not be more than 255 characters.',
            'email.unique' => 'That email is already used by another account.',
            'role.required' => 'Please choose a role.',
            'role.in' => 'Please choose a role from the list.',
            'acc_status.required' => 'Please choose an account status.',
            'acc_status.in' => 'Please choose an account status from the list.',
            'password.required' => 'Password is required.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.regex' => 'The password must have at least one uppercase letter and one number.',
            'password.confirmed' => 'The passwords do not match.',
            'profile_picture.image' => 'The profile picture must be an image.',
            'profile_picture.mimes' => 'The profile picture must be a JPG or PNG file.',
            'profile_picture.max' => 'The profile picture must not be bigger than 2MB.',
        ]);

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

        if ($inputs['role'] != 'member' && Member::withTrashed()->where('user_id', $user->user_id)->exists()) {
            return redirect()->back()
                ->withErrors(['role' => 'This account is linked to a member, so its role must stay member.'])
                ->withInput();
        }

        if ($request->password) {
            $inputs['password'] = Hash::make($inputs['password']);
        } else {
            unset($inputs['password']);
        }

        // replace the old picture, no new file keeps the old one
        if ($request->hasFile('profile_picture')) {
            if ($user->profile_picture) {
                Storage::disk('public')->delete($user->profile_picture);
            }
            $inputs['profile_picture'] = $request->file('profile_picture')->store('profile_pictures', 'public');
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

    public function destroy(User $user)
    {
        if ($user->user_id == Auth::user()->user_id) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $username = $user->username;

        // soft delete, logs are kept. the username and email stay taken until restored
        $user->delete();

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Deleted user #{$user->user_id} ({$username})",
            'date' => now(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "{$username} was deleted.");
    }

    // deleted users with search
    public function archived(Request $request)
    {
        $search = trim((string) $request->search);
        $searchWord = '%'.mb_strtolower($search).'%';

        $users = User::onlyTrashed()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(first_name) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(last_name) LIKE ?', [$searchWord])
                ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$searchWord])
                ->orWhereRaw('LOWER(username) LIKE ?', [$searchWord])
                ->orWhereRaw('LOWER(email) LIKE ?', [$searchWord])))
            ->orderBy('deleted_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.archived', compact('users', 'search'));
    }

    public function restore($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        $username = $user->username;

        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => "Restored user #{$user->user_id} ({$username})",
            'date' => now(),
        ]);

        return redirect()->route('admin.users.archived')
            ->with('status', "{$username} was restored.");
    }
}
