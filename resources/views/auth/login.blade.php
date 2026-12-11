<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Log in · TagumPay</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="bg-gray-50">
        <div class="font-sans text-gray-900 antialiased">
            <div class="min-h-screen lg:grid lg:grid-cols-12">
                <aside class="relative hidden overflow-hidden bg-brand-900 text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:justify-between lg:col-span-5 xl:col-span-4 p-10 xl:p-12">
                    <div class="absolute -right-24 -top-24 size-80 rounded-full bg-brand-700/60" aria-hidden="true"></div>
                    <div class="absolute -bottom-32 -left-20 size-96 rounded-full border-[40px] border-brand-800" aria-hidden="true"></div>

                    <a href="/" class="relative inline-flex items-center gap-3 self-start rounded-lg focus:outline-none focus:ring-2 focus:ring-gold-400">
                        <x-application-mark class="size-11" />
                        <span class="text-2xl font-bold tracking-tight">Tagum<span class="text-gold-400">Pay</span></span>
                    </a>

                    <div class="relative">
                        <h2 class="text-3xl xl:text-4xl font-bold leading-tight">
                            Education loans made simple for our cooperative members.
                        </h2>
                        <p class="mt-4 text-brand-100/90 leading-relaxed">
                            Borrow for tuition, school fees, supplies or board exam review, then track your approval and payments in one place.
                        </p>

                        <ul class="mt-8 space-y-3 text-sm">
                            @foreach (['Apply for a school loan online in minutes', 'Get an email when your loan status changes', 'See your monthly payment schedule and history'] as $point)
                                <li class="flex items-start gap-3">
                                    <svg class="mt-0.5 size-5 shrink-0 text-gold-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                    </svg>
                                    <span class="text-brand-50">{{ $point }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="relative text-xs text-brand-200/80">&copy; {{ date('Y') }} TagumPay Lending Cooperative</p>
                </aside>

                <main class="flex min-h-screen items-start justify-center px-4 py-10 sm:px-6 lg:col-span-7 xl:col-span-8 lg:items-center lg:px-10">
                    <div class="w-full max-w-md">
                        <div class="mb-8 lg:hidden">
                            <x-authentication-card-logo />
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">Welcome back</h1>
                        <p class="mt-2 text-sm text-gray-600">Log in with your username or email to continue.</p>

                        <div class="mt-8">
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
                        </div>
                    </div>
                </main>
            </div>

            @if ($errors->any())
                {{-- empty fields, or a login that did not go through --}}
                @php($popupTitle = $errors->has('password') || ! old('login') ? 'Missing details' : 'Unable to log in')
                <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                <script>
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        title: @js($popupTitle),
                        text: @js($errors->first()),
                        confirmButtonText: "OK",
                        confirmButtonColor: "#1a7d54"
                    });
                </script>
            @endif
        </div>

        @livewireScripts
    </body>
</html>
