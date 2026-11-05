<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Log in · {{ config('app.name', 'TagumPay') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="bg-gray-50">
        <div class="font-sans text-gray-900 antialiased">
            <x-auth-shell heading="Welcome back" subheading="Log in with your username or email to continue.">
                @session('status')
                    <div class="mb-6 rounded-lg border border-brand-200 bg-brand-50 p-4 text-sm font-medium text-brand-800" role="status">
                        {{ $value }}
                    </div>
                @endsession

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <x-label for="login" value="{{ __('Username or email') }}" />
                        <x-input id="login" class="block mt-1.5 w-full" type="text" name="login" :value="old('login')"
                                 required autofocus autocomplete="username" autocapitalize="none" spellcheck="false"
                                 placeholder="juandelacruz or juan@email.com"
                                 aria-invalid="{{ $errors->has('login') ? 'true' : 'false' }}" />
                        <x-input-error for="login" class="mt-1.5" />
                    </div>

                    <div x-data="{ show: false }">
                        <div class="flex items-center justify-between">
                            <x-label for="password" value="{{ __('Password') }}" />
                            @if (Route::has('password.request'))
                                <a class="text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline rounded focus:outline-none focus:ring-2 focus:ring-brand-500" href="{{ route('password.request') }}">
                                    {{ __('Forgot password?') }}
                                </a>
                            @endif
                        </div>
                        <div class="relative mt-1.5">
                            <x-input id="password" class="block w-full pe-16" type="password" x-bind:type="show ? 'text' : 'password'" name="password"
                                     required autocomplete="current-password"
                                     aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" />
                            <button type="button" x-on:click="show = !show"
                                    class="absolute inset-y-0 end-0 px-3 text-sm font-medium text-gray-500 hover:text-gray-700 focus:outline-none focus:text-brand-700"
                                    x-bind:aria-label="show ? 'Hide password' : 'Show password'"
                                    x-text="show ? 'Hide' : 'Show'">Show</button>
                        </div>
                        <x-input-error for="password" class="mt-1.5" />
                    </div>

                    <label for="remember_me" class="flex items-center gap-2">
                        <x-checkbox id="remember_me" name="remember" />
                        <span class="text-sm text-gray-600">{{ __('Keep me logged in') }}</span>
                    </label>

                    <x-button class="w-full">
                        {{ __('Log in') }}
                    </x-button>
                </form>

                @if (Route::has('register'))
                    <p class="mt-8 text-center text-sm text-gray-600">
                        {{ __('New to TagumPay?') }}
                        <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline rounded focus:outline-none focus:ring-2 focus:ring-brand-500">
                            {{ __('Create a member account') }}
                        </a>
                    </p>
                @endif
            </x-auth-shell>

            <x-sweet-alert />
        </div>

        @livewireScripts
    </body>
</html>
