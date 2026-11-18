<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Symfony\Component\HttpFoundation\Response;

class LoginController extends Controller
{
    public function index(): View
    {
        return view('auth.login');
    }

    /**
     * Check the login form and log the user in.
     */
    public function submit(Request $request): Response
    {
        $request->validate(
            [
                'login' => 'required|string|max:255',
                'password' => 'required|string',
                'remember' => 'sometimes',
            ],
            [
                'login.required' => 'Please enter your username or email address.',
                'login.max' => 'Your username or email is too long.',
                'password.required' => 'Please enter your password.',
            ]
        );

        $response = (new Pipeline(app()))
            ->send($request)
            ->through([
                CanonicalizeUsername::class,
                RedirectsIfTwoFactorAuthenticatable::class,
                AttemptToAuthenticate::class,
                PrepareAuthenticatedSession::class,
            ])
            ->then(fn () => app(LoginResponse::class));

        // only log successful logins
        if (Auth::check()) {
            Log::create([
                'user_id' => Auth::user()->user_id,
                'action' => 'Logged in',
                'date' => now(),
            ]);
        }

        return $response;
    }

    // log the logout, then end the session
    public function logout(Request $request)
    {
        Log::create([
            'user_id' => Auth::user()->user_id,
            'action' => 'Logged out',
            'date' => now(),
        ]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
