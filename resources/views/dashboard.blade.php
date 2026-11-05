<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'TagumPay') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="font-sans antialiased">
        @php
            $user = Auth::user();

            $abilities = [
                'admin' => [
                    ['title' => 'Manage users', 'text' => 'Add, edit, and deactivate admin, employee, and member accounts.'],
                    ['title' => 'Members & loans', 'text' => 'Add, edit, and view every member, loan, loan type, and payment.'],
                    ['title' => 'Activity logs', 'text' => 'Review who did what, and when, across the system.'],
                ],
                'employee' => [
                    ['title' => 'Review applications', 'text' => 'Approve or reject member loan applications.'],
                    ['title' => 'Members & loans', 'text' => 'Add and update members, loans, loan types, and payments.'],
                    ['title' => 'Record payments', 'text' => 'Post member payments and keep balances up to date.'],
                ],
                'member' => [
                    ['title' => 'Apply for a loan', 'text' => 'Fill out the loan form and submit it for approval.'],
                    ['title' => 'Track your loans', 'text' => 'See if each loan is pending, approved, or paid.'],
                    ['title' => 'Payment history', 'text' => 'Check every payment you have made and your remaining balance.'],
                ],
            ][$user->role] ?? [];
        @endphp

        <x-banner />

        <div class="min-h-screen bg-gray-50">
            @livewire('navigation-menu')

            <header class="bg-white border-b border-gray-200">
                <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-sm font-medium text-brand-700">{{ now()->format('l, F j, Y') }}</p>
                            <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">
                                Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->first_name }}
                            </h1>
                        </div>
                        <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold capitalize text-brand-800">
                            <span class="size-1.5 rounded-full bg-brand-600" aria-hidden="true"></span>
                            {{ $user->role }} account
                        </span>
                    </div>
                </div>
            </header>

            <main>
                <div class="py-8 sm:py-10">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                        <section class="relative overflow-hidden rounded-2xl bg-brand-900 px-6 py-8 text-white sm:px-10">
                            <div class="absolute -right-16 -top-16 size-56 rounded-full bg-brand-700/50" aria-hidden="true"></div>
                            <div class="absolute -bottom-20 right-24 size-40 rounded-full border-[24px] border-brand-800" aria-hidden="true"></div>
                            <div class="relative max-w-2xl">
                                <h2 class="text-xl sm:text-2xl font-bold">Welcome to Tagum<span class="text-gold-400">Pay</span></h2>
                                <p class="mt-2 text-brand-100">
                                    @if ($user->role === 'member')
                                        Your one place to apply for loans and keep track of your payments.
                                    @else
                                        Manage the cooperative's members, loans, and payments from here.
                                    @endif
                                </p>
                            </div>
                        </section>

                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                            <section class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-6">
                                <h2 class="text-base font-semibold text-gray-900">What you can do</h2>
                                <ul class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    @foreach ($abilities as $ability)
                                        <li class="rounded-xl border border-gray-100 bg-gray-50 p-4">
                                            <p class="font-semibold text-gray-900">{{ $ability['title'] }}</p>
                                            <p class="mt-1 text-sm text-gray-600">{{ $ability['text'] }}</p>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>

                            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                                <div class="flex items-center justify-between">
                                    <h2 class="text-base font-semibold text-gray-900">Your account</h2>
                                    <a href="{{ route('profile.show') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline rounded focus:outline-none focus:ring-2 focus:ring-brand-500">Edit</a>
                                </div>
                                <dl class="mt-4 divide-y divide-gray-100 text-sm">
                                    <div class="flex justify-between gap-4 py-2.5">
                                        <dt class="text-gray-500">Name</dt>
                                        <dd class="text-end font-medium text-gray-900">{{ $user->name }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4 py-2.5">
                                        <dt class="text-gray-500">Username</dt>
                                        <dd class="text-end font-medium text-gray-900">{{ $user->username }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4 py-2.5">
                                        <dt class="text-gray-500">Email</dt>
                                        <dd class="min-w-0 truncate text-end font-medium text-gray-900">{{ $user->email }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4 py-2.5">
                                        <dt class="text-gray-500">Status</dt>
                                        <dd class="text-end font-medium capitalize text-brand-700">{{ $user->acc_status }}</dd>
                                    </div>
                                </dl>
                            </section>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        @stack('modals')

        @livewireScripts
    </body>
</html>
