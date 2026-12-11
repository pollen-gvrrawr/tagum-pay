<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Dashboard') · TagumPay</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="font-sans antialiased text-gray-900">
        <x-banner />

        <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-gray-50">
            <div x-show="sidebarOpen" x-on:click="sidebarOpen = false" x-transition.opacity
                 class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden" style="display: none;" aria-hidden="true"></div>

            {{-- Sidebar --}}
            <aside class="fixed inset-y-0 start-0 z-40 flex w-64 -translate-x-full flex-col bg-brand-900 text-white transition-transform lg:translate-x-0"
                   x-bind:class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }">
                <div class="flex h-16 items-center justify-between px-5">
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-gold-400">
                        <x-application-mark class="size-9" />
                        <span class="text-xl font-bold tracking-tight">Tagum<span class="text-gold-400">Pay</span></span>
                    </a>
                    <button type="button" x-on:click="sidebarOpen = false" class="rounded-md p-1.5 text-brand-100 hover:bg-brand-800 lg:hidden" aria-label="Close menu">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-4 text-sm font-medium">
                    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-brand-300">Main</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('admin.dashboard') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.dashboard') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>
                                Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.members.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.members.*') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                                Members
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.loans.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.loans.*') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                Loans
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.loan-types.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.loan-types.*') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" /></svg>
                                Loan Types
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.payments.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.payments.*') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>
                                Payments
                            </a>
                        </li>
                    </ul>
                    <p class="mt-6 px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-brand-300">Administration</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('admin.users.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.users.*') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                                Users
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.logs.index') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('admin.logs.*') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                Logs
                            </a>
                        </li>
                    </ul>

                    <p class="mt-6 px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-brand-300">Account</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs('profile.show') ? 'bg-brand-700 text-white' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                Profile
                            </a>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-brand-100 hover:bg-brand-800 hover:text-white">
                                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" /></svg>
                                    Log out
                                </button>
                            </form>
                        </li>
                    </ul>
                </nav>

                <div class="border-t border-brand-800 px-5 py-4">
                    <p class="truncate text-sm font-semibold">{{ Auth::user()->name }}</p>
                    <p class="text-xs capitalize text-brand-300">{{ Auth::user()->role }}</p>
                </div>
            </aside>

            {{-- Page content --}}
            <div class="lg:ps-64">
                <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-gray-200 bg-white px-4 sm:px-6 lg:px-8">
                    <button type="button" x-on:click="sidebarOpen = true" class="rounded-md p-1.5 text-gray-600 hover:bg-gray-100 lg:hidden" aria-label="Open menu">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                    </button>
                    <h1 class="text-lg font-semibold text-gray-900">@yield('title', 'Dashboard')</h1>
                    <span class="ms-auto hidden text-sm text-gray-500 sm:block">{{ now()->format('l, F j, Y') }}</span>
                </header>

                <main class="px-4 py-8 sm:px-6 lg:px-8">
                    @yield('content')
                </main>
            </div>
        </div>

        @stack('modals')

        @livewireScripts

        @include('elements.sweetalert')
    </body>
</html>
