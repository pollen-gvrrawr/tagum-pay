<?php

namespace App\Actions\Fortify;

use App\Models\Log;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Register a new member and their login account.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'middle_name' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'contact_no' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'house_no' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'zip_code' => ['required', 'digits:4'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ], [
            'first_name.regex' => 'First name can only have letters, spaces, dots, apostrophes, and dashes.',
            'middle_name.regex' => 'Middle name can only have letters, spaces, dots, apostrophes, and dashes.',
            'last_name.regex' => 'Last name can only have letters, spaces, dots, apostrophes, and dashes.',
            'contact_no.regex' => __('The contact number must be a valid PH mobile number, e.g. 09171234567 or +639171234567.'),
            'username.regex' => __('The username can only have letters, numbers, dots, dashes, and underscores.'),
            'zip_code.digits' => __('ZIP code must be 4 digits.'),
            'password.regex' => 'The password must have at least one uppercase letter and one number.',
        ], [
            'contact_no' => __('contact number'),
            'house_no' => __('house number'),
            'zip_code' => __('ZIP code'),
        ])->validate();

        $user = DB::transaction(function () use ($input): User {
            $user = User::create([
                'first_name' => $input['first_name'],
                'middle_name' => $input['middle_name'] ?? null,
                'last_name' => $input['last_name'],
                'username' => $input['username'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
                'role' => 'member',
                'acc_status' => 'active',
            ]);

            $user->member()->create([
                'first_name' => $input['first_name'],
                'middle_name' => $input['middle_name'] ?? null,
                'last_name' => $input['last_name'],
                'contact_no' => $input['contact_no'],
                'house_no' => $input['house_no'],
                'street' => $input['street'],
                'barangay' => $input['barangay'],
                'city' => $input['city'],
                'province' => $input['province'],
                'zip_code' => $input['zip_code'],
            ]);

            return $user;
        });

        Log::create([
            'user_id' => $user->user_id,
            'action' => "Registered as a member (user #{$user->user_id})",
            'date' => now(),
        ]);

        return $user;
    }
}
