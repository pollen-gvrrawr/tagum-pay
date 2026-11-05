<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - TAGUMPAY</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">

    {{-- Loads the Tailwind CSS styles --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-gray-900 antialiased">
    <div class="min-h-screen flex flex-col sm:justify-center items-center py-10 sm:py-12 bg-gray-100">

        <a href="/" class="text-3xl font-bold tracking-widest text-gray-800">TAGUMPAY</a>

        <div class="w-full sm:max-w-2xl mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">

            <div class="mb-6">
                <h1 class="text-lg font-semibold text-gray-900">Member Registration</h1>
                <p class="mt-1 text-sm text-gray-600">Fields marked <span class="text-red-600">*</span> are required.</p>
            </div>

            <form method="POST" action="{{ route('register') }}" class="space-y-8">
                {{-- Security token that Laravel requires on every form --}}
                @csrf

                {{-- ===== Personal Information ===== --}}
                <fieldset>
                    <legend class="text-sm font-semibold uppercase tracking-wide text-gray-500">Personal Information</legend>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="first_name" class="block font-medium text-sm text-gray-700">First Name <span class="text-red-600">*</span></label>
                            <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" required autofocus maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('first_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="middle_name" class="block font-medium text-sm text-gray-700">Middle Name</label>
                            <input id="middle_name" type="text" name="middle_name" value="{{ old('middle_name') }}" maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('middle_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="last_name" class="block font-medium text-sm text-gray-700">Last Name <span class="text-red-600">*</span></label>
                            <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('last_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="contact_no" class="block font-medium text-sm text-gray-700">Contact Number <span class="text-red-600">*</span></label>
                        <input id="contact_no" type="tel" name="contact_no" value="{{ old('contact_no') }}" required placeholder="09171234567"
                               pattern="(09|\+639)[0-9]{9}" title="PH mobile number, e.g. 09171234567 or +639171234567"
                               class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        @error('contact_no')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </fieldset>

                {{-- ===== Address ===== --}}
                <fieldset>
                    <legend class="text-sm font-semibold uppercase tracking-wide text-gray-500">Address</legend>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="house_no" class="block font-medium text-sm text-gray-700">House No. <span class="text-red-600">*</span></label>
                            <input id="house_no" type="text" name="house_no" value="{{ old('house_no') }}" required maxlength="50"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('house_no')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="street" class="block font-medium text-sm text-gray-700">Street <span class="text-red-600">*</span></label>
                            <input id="street" type="text" name="street" value="{{ old('street') }}" required maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('street')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="barangay" class="block font-medium text-sm text-gray-700">Barangay <span class="text-red-600">*</span></label>
                            <input id="barangay" type="text" name="barangay" value="{{ old('barangay') }}" required maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('barangay')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="city" class="block font-medium text-sm text-gray-700">City / Municipality <span class="text-red-600">*</span></label>
                            <input id="city" type="text" name="city" value="{{ old('city') }}" required maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('city')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="province" class="block font-medium text-sm text-gray-700">Province <span class="text-red-600">*</span></label>
                            <input id="province" type="text" name="province" value="{{ old('province') }}" required maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('province')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="zip_code" class="block font-medium text-sm text-gray-700">ZIP Code <span class="text-red-600">*</span></label>
                            <input id="zip_code" type="text" name="zip_code" value="{{ old('zip_code') }}" required placeholder="8100"
                                   inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('zip_code')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                {{-- ===== Account Login ===== --}}
                <fieldset>
                    <legend class="text-sm font-semibold uppercase tracking-wide text-gray-500">Account Login</legend>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="username" class="block font-medium text-sm text-gray-700">Username <span class="text-red-600">*</span></label>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" required minlength="3" maxlength="50"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('username')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block font-medium text-sm text-gray-700">Email <span class="text-red-600">*</span></label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('email')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block font-medium text-sm text-gray-700">Password <span class="text-red-600">*</span></label>
                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @error('password')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block font-medium text-sm text-gray-700">Confirm Password <span class="text-red-600">*</span></label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                                   class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        </div>
                    </div>
                </fieldset>

                <div class="flex items-center justify-end">
                    <a href="{{ route('login') }}" class="underline text-sm text-gray-600 hover:text-gray-900">Already registered?</a>

                    <button type="submit" class="ms-4 inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Register
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
