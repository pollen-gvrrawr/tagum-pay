<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Create account · TagumPay</title>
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
                    <div class="w-full max-w-2xl">
                        <div class="mb-8 lg:hidden">
                            <x-authentication-card-logo />
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">Become a member</h1>
                        <p class="mt-2 text-sm text-gray-600">Create your TagumPay account to apply for loans and track your payments.</p>

                        <div class="mt-8">
                        <form method="POST" action="{{ route('register.store') }}" class="space-y-8">
                            @csrf

                            <fieldset>
                                <legend class="text-base font-semibold text-gray-900">Personal information</legend>
                                <p class="mt-1 text-sm text-gray-500">Use your name as it appears on your valid ID.</p>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <x-label for="first_name" value="First name" required />
                                        <x-input id="first_name" name="first_name" type="text"
                                                 :value="old('first_name')"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 maxlength="255"
                                                 autocomplete="given-name"
                                                 autofocus
                                                 aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}" />
                                        <x-input-error for="first_name" class="mt-1.5" />
                                    </div>
                                    <div>
                                        <x-label for="middle_name" value="Middle name" />
                                        <x-input id="middle_name" name="middle_name" type="text"
                                                 :value="old('middle_name')"
                                                 class="block mt-1.5 w-full"
                                                 maxlength="255"
                                                 autocomplete="additional-name"
                                                 aria-invalid="{{ $errors->has('middle_name') ? 'true' : 'false' }}" />
                                        <x-input-error for="middle_name" class="mt-1.5" />
                                    </div>
                                    <div>
                                        <x-label for="last_name" value="Last name" required />
                                        <x-input id="last_name" name="last_name" type="text"
                                                 :value="old('last_name')"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 maxlength="255"
                                                 autocomplete="family-name"
                                                 aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}" />
                                        <x-input-error for="last_name" class="mt-1.5" />
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <x-label for="contact_no" value="Contact number" required />
                                        <x-input id="contact_no" name="contact_no" type="tel"
                                                 :value="old('contact_no')"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 inputmode="tel"
                                                 autocomplete="tel"
                                                 placeholder="09171234567"
                                                 pattern="(09|\+639)[0-9]{9}"
                                                 title="PH mobile number, e.g. 09171234567 or +639171234567"
                                                 aria-invalid="{{ $errors->has('contact_no') ? 'true' : 'false' }}"
                                                 aria-describedby="contact_no-hint" />
                                        <p id="contact_no-hint" class="mt-1 text-xs text-gray-500">PH mobile number starting with 09 or +639.</p>
                                        <x-input-error for="contact_no" class="mt-1.5" />
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="border-t border-gray-200 pt-8">
                                <legend class="sr-only">Address</legend>
                                <p class="text-base font-semibold text-gray-900" aria-hidden="true">Address</p>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-6">
                                    <div class="sm:col-span-2">
                                        <div>
                                            <x-label for="house_no" value="House no." required />
                                            <x-input id="house_no" name="house_no" type="text"
                                                     :value="old('house_no')"
                                                     class="block mt-1.5 w-full"
                                                     required
                                                     maxlength="50"
                                                     autocomplete="address-line1"
                                                     aria-invalid="{{ $errors->has('house_no') ? 'true' : 'false' }}" />
                                            <x-input-error for="house_no" class="mt-1.5" />
                                        </div>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <div>
                                            <x-label for="street" value="Street" required />
                                            <x-input id="street" name="street" type="text"
                                                     :value="old('street')"
                                                     class="block mt-1.5 w-full"
                                                     required
                                                     maxlength="255"
                                                     autocomplete="address-line2"
                                                     aria-invalid="{{ $errors->has('street') ? 'true' : 'false' }}" />
                                            <x-input-error for="street" class="mt-1.5" />
                                        </div>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <div>
                                            <x-label for="barangay" value="Barangay" required />
                                            <x-input id="barangay" name="barangay" type="text"
                                                     :value="old('barangay')"
                                                     class="block mt-1.5 w-full"
                                                     required
                                                     maxlength="255"
                                                     aria-invalid="{{ $errors->has('barangay') ? 'true' : 'false' }}" />
                                            <x-input-error for="barangay" class="mt-1.5" />
                                        </div>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <div>
                                            <x-label for="city" value="City / Municipality" required />
                                            <x-input id="city" name="city" type="text"
                                                     :value="old('city')"
                                                     class="block mt-1.5 w-full"
                                                     required
                                                     maxlength="255"
                                                     autocomplete="address-level2"
                                                     placeholder="Tagum City"
                                                     aria-invalid="{{ $errors->has('city') ? 'true' : 'false' }}" />
                                            <x-input-error for="city" class="mt-1.5" />
                                        </div>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <div>
                                            <x-label for="province" value="Province" required />
                                            <x-input id="province" name="province" type="text"
                                                     :value="old('province')"
                                                     class="block mt-1.5 w-full"
                                                     required
                                                     maxlength="255"
                                                     autocomplete="address-level1"
                                                     placeholder="Davao del Norte"
                                                     aria-invalid="{{ $errors->has('province') ? 'true' : 'false' }}" />
                                            <x-input-error for="province" class="mt-1.5" />
                                        </div>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <div>
                                            <x-label for="zip_code" value="ZIP code" required />
                                            <x-input id="zip_code" name="zip_code" type="text"
                                                     :value="old('zip_code')"
                                                     class="block mt-1.5 w-full"
                                                     required
                                                     inputmode="numeric"
                                                     pattern="[0-9]{4}"
                                                     maxlength="4"
                                                     autocomplete="postal-code"
                                                     placeholder="8100"
                                                     aria-invalid="{{ $errors->has('zip_code') ? 'true' : 'false' }}" />
                                            <x-input-error for="zip_code" class="mt-1.5" />
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="border-t border-gray-200 pt-8">
                                <legend class="sr-only">Login details</legend>
                                <p class="text-base font-semibold text-gray-900" aria-hidden="true">Login details</p>
                                <p class="mt-1 text-sm text-gray-500">You can log in with either your username or your email.</p>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <x-label for="username" value="Username" required />
                                        <x-input id="username" name="username" type="text"
                                                 :value="old('username')"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 minlength="3"
                                                 maxlength="50"
                                                 autocomplete="username"
                                                 autocapitalize="none"
                                                 spellcheck="false"
                                                 aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                                                 aria-describedby="username-hint" />
                                        <p id="username-hint" class="mt-1 text-xs text-gray-500">3–50 characters: letters, numbers, - and _.</p>
                                        <x-input-error for="username" class="mt-1.5" />
                                    </div>
                                    <div>
                                        <x-label for="email" value="Email" required />
                                        <x-input id="email" name="email" type="email"
                                                 :value="old('email')"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 maxlength="255"
                                                 autocomplete="email"
                                                 aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
                                        <x-input-error for="email" class="mt-1.5" />
                                    </div>
                                    <div>
                                        <x-label for="password" value="Password" required />
                                        <x-input id="password" name="password" type="password"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 autocomplete="new-password"
                                                 aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                                 aria-describedby="password-hint" />
                                        <p id="password-hint" class="mt-1 text-xs text-gray-500">At least 8 characters.</p>
                                        <x-input-error for="password" class="mt-1.5" />
                                    </div>
                                    <div>
                                        <x-label for="password_confirmation" value="Confirm password" required />
                                        <x-input id="password_confirmation" name="password_confirmation" type="password"
                                                 class="block mt-1.5 w-full"
                                                 required
                                                 autocomplete="new-password"
                                                 aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" />
                                        <x-input-error for="password_confirmation" class="mt-1.5" />
                                    </div>
                                </div>
                            </fieldset>

                            @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                                <label for="terms" class="flex items-start gap-2">
                                    <x-checkbox name="terms" id="terms" required class="mt-0.5" />
                                    <span class="text-sm text-gray-600">
                                        {!! __('I agree to the :terms_of_service and :privacy_policy', [
                                                'terms_of_service' => '<a target="_blank" href="'.route('terms.show').'" class="font-medium text-brand-700 underline hover:text-brand-800">'.__('Terms of Service').'</a>',
                                                'privacy_policy' => '<a target="_blank" href="'.route('policy.show').'" class="font-medium text-brand-700 underline hover:text-brand-800">'.__('Privacy Policy').'</a>',
                                        ]) !!}
                                    </span>
                                </label>
                            @endif

                            <div class="flex flex-col-reverse gap-4 border-t border-gray-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm text-gray-600">
                                    {{ __('Already a member?') }}
                                    <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline rounded focus:outline-none focus:ring-2 focus:ring-brand-500">
                                        {{ __('Log in') }}
                                    </a>
                                </p>

                                <x-button class="w-full sm:w-auto">
                                    {{ __('Create account') }}
                                </x-button>
                            </div>
                        </form>
                        </div>
                    </div>
                </main>
            </div>

            @if ($errors->any())
                <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                <script>
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        title: "Validation Error",
                        text: "Please check the highlighted fields and try again.",
                        confirmButtonText: "OK",
                        confirmButtonColor: "#1a7d54"
                    });
                </script>
            @endif
        </div>

        @livewireScripts
    </body>
</html>
