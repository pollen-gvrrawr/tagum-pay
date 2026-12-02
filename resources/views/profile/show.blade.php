{{-- use the same layout as the rest of the user's pages --}}
@extends('layouts.'.Auth::user()->role)

@section('title', 'Profile')

@section('content')
    @php($user = Auth::user())

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- account summary --}}
        <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white lg:sticky lg:top-24">
            <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

            <div class="relative">
                <p class="text-sm font-semibold text-gold-400">My Account</p>

                <div class="mt-4 flex items-center gap-4">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-full bg-gold-400 text-lg font-bold text-brand-900">
                        {{ mb_strtoupper(mb_substr($user->first_name, 0, 1).mb_substr($user->last_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-lg font-bold">{{ $user->name }}</p>
                        <span class="mt-1 inline-block rounded-full bg-brand-700 px-2.5 py-0.5 text-xs font-semibold capitalize text-brand-100">{{ $user->role }}</span>
                    </div>
                </div>

                <dl class="mt-6 space-y-3 border-t border-brand-700 pt-4 text-sm">
                    <div>
                        <dt class="text-xs text-brand-200">Username</dt>
                        <dd class="mt-0.5 truncate font-medium">{{ $user->username }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-brand-200">Email</dt>
                        <dd class="mt-0.5 break-all font-medium">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-brand-200">Email status</dt>
                        <dd class="mt-1">
                            @if ($user->email_verified_at)
                                <span class="rounded-full bg-gold-400 px-2.5 py-0.5 text-xs font-semibold text-brand-900">Verified</span>
                            @else
                                <span class="rounded-full bg-red-500/20 px-2.5 py-0.5 text-xs font-semibold text-red-100">Not verified</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <p class="mt-5 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">
                    Keep your details up to date so the cooperative can reach you about your loans.
                </p>
            </div>
        </aside>

        {{-- account settings --}}
        <div class="space-y-6 lg:col-span-2">
            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                @livewire('profile.update-profile-information-form')
            @endif

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                @livewire('profile.update-password-form')
            @endif

            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                @livewire('profile.two-factor-authentication-form')
            @endif

            @livewire('profile.logout-other-browser-sessions-form')

            @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                @livewire('profile.delete-user-form')
            @endif
        </div>
    </div>
@endsection
