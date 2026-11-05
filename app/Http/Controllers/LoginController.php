<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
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
     * Validate the login form, then log the user in through Jetstream's backend (Fortify).
     *
     * The steps run in order: lowercase the login, send 2FA users to their code
     * screen, check the credentials (App\Actions\Fortify\AuthenticateUser), and
     * start the session.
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

        return (new Pipeline(app()))
            ->send($request)
            ->through([
                CanonicalizeUsername::class,
                RedirectsIfTwoFactorAuthenticatable::class,
                AttemptToAuthenticate::class,
                PrepareAuthenticatedSession::class,
            ])
            ->then(fn () => app(LoginResponse::class));
    }
}
