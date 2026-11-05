<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Create account · {{ config('app.name', 'TagumPay') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="bg-gray-50">
        <div class="font-sans text-gray-900 antialiased">
            <x-auth-shell heading="Become a member" subheading="Create your TagumPay account to apply for loans and track your payments." :wide="true">
                <form method="POST" action="{{ route('register.store') }}" class="space-y-8">
                    @csrf

                    <fieldset>
                        <legend class="text-base font-semibold text-gray-900">Personal information</legend>
                        <p class="mt-1 text-sm text-gray-500">Use your name as it appears on your valid ID.</p>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <x-form-field name="first_name" label="First name" maxlength="255" autocomplete="given-name" autofocus />
                            <x-form-field name="middle_name" label="Middle name" :required="false" maxlength="255" autocomplete="additional-name" />
                            <x-form-field name="last_name" label="Last name" maxlength="255" autocomplete="family-name" />
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-form-field name="contact_no" label="Contact number" type="tel" inputmode="tel" autocomplete="tel"
                                          placeholder="09171234567" pattern="(09|\+639)[0-9]{9}"
                                          title="PH mobile number, e.g. 09171234567 or +639171234567"
                                          hint="PH mobile number starting with 09 or +639." />
                        </div>
                    </fieldset>

                    <fieldset class="border-t border-gray-200 pt-8">
                        <legend class="sr-only">Address</legend>
                        <p class="text-base font-semibold text-gray-900" aria-hidden="true">Address</p>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-6">
                            <div class="sm:col-span-2">
                                <x-form-field name="house_no" label="House no." maxlength="50" autocomplete="address-line1" />
                            </div>
                            <div class="sm:col-span-4">
                                <x-form-field name="street" label="Street" maxlength="255" autocomplete="address-line2" />
                            </div>
                            <div class="sm:col-span-3">
                                <x-form-field name="barangay" label="Barangay" maxlength="255" />
                            </div>
                            <div class="sm:col-span-3">
                                <x-form-field name="city" label="City / Municipality" maxlength="255" autocomplete="address-level2" placeholder="Tagum City" />
                            </div>
                            <div class="sm:col-span-4">
                                <x-form-field name="province" label="Province" maxlength="255" autocomplete="address-level1" placeholder="Davao del Norte" />
                            </div>
                            <div class="sm:col-span-2">
                                <x-form-field name="zip_code" label="ZIP code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="postal-code" placeholder="8100" />
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="border-t border-gray-200 pt-8">
                        <legend class="sr-only">Login details</legend>
                        <p class="text-base font-semibold text-gray-900" aria-hidden="true">Login details</p>
                        <p class="mt-1 text-sm text-gray-500">You can log in with either your username or your email.</p>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-form-field name="username" label="Username" minlength="3" maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false"
                                          hint="3–50 characters: letters, numbers, - and _." />
                            <x-form-field name="email" label="Email" type="email" maxlength="255" autocomplete="email" />
                            <x-form-field name="password" label="Password" type="password" autocomplete="new-password"
                                          hint="At least 8 characters." />
                            <x-form-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" />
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
            </x-auth-shell>

            <x-sweet-alert />
        </div>

        @livewireScripts
    </body>
</html>
