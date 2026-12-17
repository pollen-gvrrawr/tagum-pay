<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>TagumPay</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="bg-gray-50">
        <div class="font-sans text-gray-900 antialiased">
            {{-- back button for phones without one, logs out since every other page needs a verified email --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="absolute start-4 top-4 z-10 inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50 focus:outline-none focus:ring-2 focus:ring-brand-500 sm:start-6 sm:top-6">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    {{ __('Back to login') }}
                </button>
            </form>

            <x-authentication-card>
                <x-slot name="logo">
                    <x-authentication-card-logo />
                </x-slot>

                <div class="mb-4 text-sm text-gray-600">
                    {{ __('Before continuing, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
                </div>

                @if (session('status') == 'verification-link-sent')
                    <div class="mb-4 font-medium text-sm text-green-600">
                        {{ __('A new verification link has been sent to the email address you provided in your profile settings.') }}
                    </div>
                @endif

                {{-- stacked on phones, side by side from sm up --}}
                <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf

                        <x-button type="submit" class="w-full justify-center sm:w-auto">
                            {{ __('Resend Verification Email') }}
                        </x-button>
                    </form>

                    <div class="flex items-center justify-center gap-4 sm:justify-end">
                        <a
                            href="{{ route('profile.show') }}"
                            class="whitespace-nowrap underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500"
                        >
                            {{ __('Edit Profile') }}</a>

                        <form method="POST" action="{{ route('logout') }}" class="flex">
                            @csrf

                            <button type="submit" class="whitespace-nowrap underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500">
                                {{ __('Log Out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </x-authentication-card>
        </div>

        @livewireScripts
    </body>
</html>
