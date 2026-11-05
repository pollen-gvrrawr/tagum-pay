<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Login logic used by Fortify (Jetstream's auth backend).
 *
 * Accepts either a username or an email in the single "login" field.
 * Returning null makes Fortify show its standard "These credentials do
 * not match our records." message.
 */
class AuthenticateUser
{
    public function __invoke(Request $request): ?User
    {
        $login = trim((string) $request->input('login'));

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Accounts may be stored in mixed case, so compare in lowercase.
        $user = User::whereRaw("LOWER({$field}) = ?", [mb_strtolower($login)])->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return null;
        }

        // Only reveal the account status once the password is confirmed,
        // so strangers can't use this message to discover accounts.
        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'login' => 'Your account is inactive. Please contact the TagumPay administrator.',
            ]);
        }

        return $user;
    }
}
