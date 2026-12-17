{{-- page not found, also used by errors/404 and errors/403 with their own title and message --}}
@php
    $code = isset($code) ? $code : 404;
    $title = isset($title) ? $title : 'Page not found';
    $message = isset($message) ? $message : 'The page you are looking for does not exist or may have been moved. Check the link, or go back to your dashboard.';
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title }} · TagumPay</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12 font-sans text-gray-900 antialiased">
            <x-authentication-card-logo />

            <div class="mt-8 w-full max-w-md rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-sm">
                <p class="text-6xl font-bold text-brand-700">{{ $code }}</p>
                <h1 class="mt-4 text-xl font-semibold text-gray-900">{{ $title }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $message }}</p>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Go to my dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Go to login
                        </a>
                    @endauth
                    <button type="button" onclick="history.back()"
                            class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Go back
                    </button>
                </div>
            </div>
        </div>
    </body>
</html>
