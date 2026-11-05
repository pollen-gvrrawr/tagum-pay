<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Jetstream\Jetstream;

class RegisterController extends Controller
{
    use PasswordValidationRules;

    public function index(): View
    {
        return view('auth.register');
    }

    /**
     * Create a member account. Public sign-ups are always members, so the role
     * is set here and never read from the form.
     */
    public function submit(Request $request): RedirectResponse
    {
        // Usernames and emails are stored in lowercase so login is case-insensitive.
        foreach (['username', 'email'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => Str::lower($request->input($field))]);
            }
        }

        $request->validate(
            [
                'first_name' => ['required', 'string', 'max:100', 'regex:/^[\pL\s.\'-]+$/u'],
                'middle_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\s.\'-]+$/u'],
                'last_name' => ['required', 'string', 'max:100', 'regex:/^[\pL\s.\'-]+$/u'],
                'username' => 'required|string|min:4|max:30|alpha_dash:ascii|unique:users,username',
                'email' => 'required|string|email|max:255|unique:users,email',
                'contact_no' => ['required', 'regex:/^(09|\+639)\d{9}$/'],
                'house_no' => 'required|string|max:50',
                'street' => 'required|string|max:100',
                'barangay' => 'required|string|max:100',
                'city' => 'required|string|max:100',
                'province' => 'required|string|max:100',
                'zip_code' => 'required|digits:4',
                'password' => $this->passwordRules(),
                'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
            ],
            [
                'first_name.regex' => 'First name may only contain letters, spaces, periods, hyphens, and apostrophes.',
                'middle_name.regex' => 'Middle name may only contain letters, spaces, periods, hyphens, and apostrophes.',
                'last_name.regex' => 'Last name may only contain letters, spaces, periods, hyphens, and apostrophes.',
                'username.alpha_dash' => 'Username may only contain letters, numbers, dashes, and underscores.',
                'username.unique' => 'That username is already taken.',
                'email.unique' => 'An account with this email already exists.',
                'contact_no.regex' => 'Enter a valid mobile number, e.g. 09171234567 or +639171234567.',
                'zip_code.digits' => 'ZIP code must be exactly 4 digits.',
            ]
        );

        // Create both records together: if the member row fails, the user row is rolled back.
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'member',
                'acc_status' => 'active',
            ]);

            Member::create([
                'user_id' => $user->user_id,
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'contact_no' => $request->contact_no,
                'house_no' => $request->house_no,
                'street' => $request->street,
                'barangay' => $request->barangay,
                'city' => $request->city,
                'province' => $request->province,
                'zip_code' => $request->zip_code,
                'acc_status' => 'active',
            ]);

            return $user;
        });

        // Sends the verification email.
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')->with('success', 'Member account created');
    }
}
