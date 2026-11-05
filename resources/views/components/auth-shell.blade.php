@props(['heading', 'subheading' => null, 'wide' => false])

{{--
    Split-screen layout for the login and registration pages.
    Left: brand panel (large screens only). Right: the form.
--}}
<div class="min-h-screen lg:grid lg:grid-cols-12">
    {{-- Brand panel --}}
    <aside class="relative hidden overflow-hidden bg-brand-900 text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:justify-between lg:col-span-5 xl:col-span-4 p-10 xl:p-12">
        <div class="absolute -right-24 -top-24 size-80 rounded-full bg-brand-700/60" aria-hidden="true"></div>
        <div class="absolute -bottom-32 -left-20 size-96 rounded-full border-[40px] border-brand-800" aria-hidden="true"></div>

        <a href="/" class="relative inline-flex items-center gap-3 self-start rounded-lg focus:outline-none focus:ring-2 focus:ring-gold-400">
            <x-application-mark class="size-11" />
            <span class="text-2xl font-bold tracking-tight">Tagum<span class="text-gold-400">Pay</span></span>
        </a>

        <div class="relative">
            <h2 class="text-3xl xl:text-4xl font-bold leading-tight">
                Loans made simple for our cooperative members.
            </h2>
            <p class="mt-4 text-brand-100/90 leading-relaxed">
                Apply for a loan, track its approval, and see every payment you've made, all in one place.
            </p>

            <ul class="mt-8 space-y-3 text-sm">
                @foreach (['Apply for a loan online in minutes', 'See your loan status as soon as it changes', 'Keep a full history of your payments'] as $point)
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

    {{-- Form panel --}}
    <main class="flex min-h-screen items-start justify-center px-4 py-10 sm:px-6 lg:col-span-7 xl:col-span-8 lg:items-center lg:px-10">
        <div class="w-full {{ $wide ? 'max-w-2xl' : 'max-w-md' }}">
            <div class="mb-8 lg:hidden">
                <x-authentication-card-logo />
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">{{ $heading }}</h1>
            @if ($subheading)
                <p class="mt-2 text-sm text-gray-600">{{ $subheading }}</p>
            @endif

            <div class="mt-8">
                {{ $slot }}
            </div>
        </div>
    </main>
</div>
