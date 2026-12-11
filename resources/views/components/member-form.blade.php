{{-- add/edit member form --}}
@props(['member', 'accounts', 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel', 'user' => null, 'loans' => null, 'totalBorrowed' => 0, 'totalOwed' => 0])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500';
    $isNew = ! $member->member_id;
@endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
         firstName: @js((string) old('first_name', $member->first_name)),
         lastName: @js((string) old('last_name', $member->last_name)),
         contactNo: @js((string) old('contact_no', $member->contact_no)),
     }">

    {{-- show our own error messages --}}
    <form method="POST" action="{{ $action }}" class="h-fit overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-2" novalidate>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-brand-900">Member Information</h2>
                <p class="text-sm text-brand-700">Enter the member's personal details and address, then link a login account if they have one.</p>
            </div>
        </div>

        <div class="divide-y divide-gray-100">
            {{-- step 1: personal information --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">1</span>
                    <h3 class="font-semibold text-brand-900">Personal Information</h3>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <x-label for="first_name" value="First name" required />
                        <x-input id="first_name" name="first_name" type="text" :value="old('first_name', $member->first_name)" x-model="firstName"
                                 class="mt-1.5 block w-full" required maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}" />
                        <x-input-error for="first_name" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="middle_name" value="Middle name" />
                        <x-input id="middle_name" name="middle_name" type="text" :value="old('middle_name', $member->middle_name)"
                                 class="mt-1.5 block w-full" maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('middle_name') ? 'true' : 'false' }}" />
                        <x-input-error for="middle_name" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="last_name" value="Last name" required />
                        <x-input id="last_name" name="last_name" type="text" :value="old('last_name', $member->last_name)" x-model="lastName"
                                 class="mt-1.5 block w-full" required maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}" />
                        <x-input-error for="last_name" class="mt-1.5" />
                    </div>
                </div>

                <div class="mt-4 sm:w-1/2">
                    <x-label for="contact_no" value="Contact number" required />
                    <x-input id="contact_no" name="contact_no" type="tel" :value="old('contact_no', $member->contact_no)" x-model="contactNo"
                             class="mt-1.5 block w-full" required inputmode="tel" placeholder="09171234567"
                             pattern="(09|\+639)[0-9]{9}" title="PH mobile number, e.g. 09171234567 or +639171234567"
                             aria-invalid="{{ $errors->has('contact_no') ? 'true' : 'false' }}" aria-describedby="contact_no-hint" />
                    <p id="contact_no-hint" class="mt-1 text-xs text-brand-600">PH mobile number starting with 09 or +639.</p>
                    <x-input-error for="contact_no" class="mt-1.5" />
                </div>
            </section>

            {{-- step 2: address --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">2</span>
                    <h3 class="font-semibold text-brand-900">Address</h3>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-6">
                    <div class="sm:col-span-2">
                        <x-label for="house_no" value="House no." required />
                        <x-input id="house_no" name="house_no" type="text" :value="old('house_no', $member->house_no)"
                                 class="mt-1.5 block w-full" required maxlength="50"
                                 aria-invalid="{{ $errors->has('house_no') ? 'true' : 'false' }}" />
                        <x-input-error for="house_no" class="mt-1.5" />
                    </div>
                    <div class="sm:col-span-4">
                        <x-label for="street" value="Street" required />
                        <x-input id="street" name="street" type="text" :value="old('street', $member->street)"
                                 class="mt-1.5 block w-full" required maxlength="255"
                                 aria-invalid="{{ $errors->has('street') ? 'true' : 'false' }}" />
                        <x-input-error for="street" class="mt-1.5" />
                    </div>
                    <div class="sm:col-span-3">
                        <x-label for="barangay" value="Barangay" required />
                        <x-input id="barangay" name="barangay" type="text" :value="old('barangay', $member->barangay)"
                                 class="mt-1.5 block w-full" required maxlength="255"
                                 aria-invalid="{{ $errors->has('barangay') ? 'true' : 'false' }}" />
                        <x-input-error for="barangay" class="mt-1.5" />
                    </div>
                    <div class="sm:col-span-3">
                        <x-label for="city" value="City / Municipality" required />
                        <x-input id="city" name="city" type="text" :value="old('city', $member->city)"
                                 class="mt-1.5 block w-full" required maxlength="255" placeholder="Tagum City"
                                 aria-invalid="{{ $errors->has('city') ? 'true' : 'false' }}" />
                        <x-input-error for="city" class="mt-1.5" />
                    </div>
                    <div class="sm:col-span-4">
                        <x-label for="province" value="Province" required />
                        <x-input id="province" name="province" type="text" :value="old('province', $member->province)"
                                 class="mt-1.5 block w-full" required maxlength="255" placeholder="Davao del Norte"
                                 aria-invalid="{{ $errors->has('province') ? 'true' : 'false' }}" />
                        <x-input-error for="province" class="mt-1.5" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-label for="zip_code" value="ZIP code" required />
                        <x-input id="zip_code" name="zip_code" type="text" :value="old('zip_code', $member->zip_code)"
                                 class="mt-1.5 block w-full" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="8100"
                                 aria-invalid="{{ $errors->has('zip_code') ? 'true' : 'false' }}" />
                        <x-input-error for="zip_code" class="mt-1.5" />
                    </div>
                </div>
            </section>

            {{-- step 3: login account --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">3</span>
                    <h3 class="font-semibold text-brand-900">Login Account</h3>
                </div>
                <p class="mt-2 text-sm text-brand-700">Optional. Link a member account so this person can log in, apply for loans, and see their loans.</p>

                <div class="mt-4 sm:w-1/2">
                    <x-label for="user_id" value="Account" />
                    <select id="user_id" name="user_id" class="{{ $selectClasses }}"
                            aria-invalid="{{ $errors->has('user_id') ? 'true' : 'false' }}">
                        <option value="">No account</option>
                        {{-- an archived account stays linked until it is changed here --}}
                        @if ($user && $user->deleted_at)
                            <option value="{{ $user->user_id }}" @selected(old('user_id', $member->user_id) == $user->user_id)>
                                {{ $user->username }} ({{ $user->first_name }} {{ $user->last_name }}) · archived
                            </option>
                        @endif
                        @foreach ($accounts as $account)
                            <option value="{{ $account->user_id }}" @selected(old('user_id', $member->user_id) == $account->user_id)>
                                {{ $account->username }} ({{ $account->first_name }} {{ $account->last_name }})
                            </option>
                        @endforeach
                    </select>
                    @if ($accounts->isEmpty())
                        <p class="mt-1 text-xs text-brand-600">Every member account is already linked to a member.</p>
                    @endif
                    <x-input-error for="user_id" class="mt-1.5" />
                </div>
            </section>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-brand-100 bg-brand-50/50 px-6 py-4 sm:flex-row sm:justify-end">
            <a href="{{ $cancelUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Cancel
            </a>
            <x-button>{{ $submitLabel }}</x-button>
        </div>
    </form>

    {{-- member summary --}}
    <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
        <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

        <div class="relative">
            <p class="text-sm font-semibold text-gold-400">Member Summary</p>

            <p class="mt-2 text-lg font-bold" x-text="(firstName + ' ' + lastName).trim() || 'New member'">
                {{ trim($member->first_name.' '.$member->last_name) ?: 'New member' }}
            </p>
            <p class="text-sm text-brand-200">
                {{ $isNew ? 'Not saved yet' : 'Member #'.$member->member_id.' · Joined '.date('M j, Y', strtotime($member->created_at)) }}
            </p>

            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Contact</dt>
                    <dd class="font-medium" x-text="contactNo || '-'">{{ $member->contact_no ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Login account</dt>
                    <dd class="font-medium">
                        @if ($user)
                            {{ $user->username }}
                            @if ($user->deleted_at)
                                <span class="text-red-300">· archived</span>
                            @else
                                <span class="{{ $user->acc_status == 'active' ? 'text-gold-400' : 'text-red-300' }} capitalize">· {{ $user->acc_status }}</span>
                            @endif
                        @else
                            None
                        @endif
                    </dd>
                </div>
            </dl>

            @if ($isNew)
                <p class="mt-5 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">Their loans will show here once they borrow.</p>
            @else
                <div class="mt-4 border-t border-brand-700 pt-4">
                    <p class="text-sm text-brand-200">Still owed</p>
                    <p class="text-3xl font-bold">₱{{ number_format($totalOwed, 2) }}</p>
                </div>

                <dl class="mt-4 space-y-1.5 text-xs">
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">Loans</dt>
                        <dd>{{ $loans->count() }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">Total borrowed</dt>
                        <dd>₱{{ number_format($totalBorrowed, 2) }}</dd>
                    </div>
                </dl>
            @endif
        </div>
    </aside>
</div>
