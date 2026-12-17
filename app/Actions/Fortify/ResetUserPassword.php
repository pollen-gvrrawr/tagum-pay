<?php

namespace App\Actions\Fortify;

use App\Models\Log;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ], [
            'password.regex' => 'The password must have at least one uppercase letter and one number.',
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();

        Log::create([
            'user_id' => $user->user_id,
            'action' => 'Reset password through forgot password',
            'date' => now(),
        ]);
    }
}
