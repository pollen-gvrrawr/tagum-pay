<?php

namespace App\Actions\Fortify;

use App\Models\Log;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        foreach (['username', 'email'] as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $input[$key] = mb_strtolower(trim($input[$key]));
            }
        }

        $name = ['required', 'string', 'max:100', 'regex:/^[\pL\s.\'-]+$/u'];

        Validator::make($input, [
            'first_name' => $name,
            'middle_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\s.\'-]+$/u'],
            'last_name' => $name,
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->user_id, 'user_id')],
            'email' => ['required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png', 'max:1024'],
        ], [
            'first_name.regex' => 'First name can only have letters, spaces, dots, apostrophes, and dashes.',
            'middle_name.regex' => 'Middle name can only have letters, spaces, dots, apostrophes, and dashes.',
            'last_name.regex' => 'Last name can only have letters, spaces, dots, apostrophes, and dashes.',
            'username.regex' => 'The username can only have letters, numbers, dots, dashes, and underscores.',
            'photo.mimes' => 'The photo must be a JPG or PNG image.',
            'photo.max' => 'The photo must not be bigger than 1 MB.',
            'username.unique' => 'That username is already taken.',
            'email.unique' => 'An account with this email already exists.',
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        $attributes = [
            'first_name' => $input['first_name'],
            'middle_name' => $input['middle_name'] ?? null,
            'last_name' => $input['last_name'],
            'username' => $input['username'],
            'email' => $input['email'],
        ];

        if ($input['email'] !== $user->email && $user instanceof MustVerifyEmail) {
            $user->forceFill($attributes + ['email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();
        } else {
            $user->forceFill($attributes)->save();
        }

        // update the member's name too
        $user->member?->update([
            'first_name' => $attributes['first_name'],
            'middle_name' => $attributes['middle_name'],
            'last_name' => $attributes['last_name'],
        ]);

        Log::create([
            'user_id' => $user->user_id,
            'action' => 'Updated own profile',
            'date' => now(),
        ]);
    }
}
