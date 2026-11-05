<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthenticateUser
{
    public function __invoke(Request $request): ?User
    {
        $login = trim((string) $request->input('login'));

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::whereRaw("LOWER({$field}) = ?", [mb_strtolower($login)])->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return null;
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'login' => 'Your account is inactive. Please contact the TagumPay administrator.',
            ]);
        }

        return $user;
    }
}
