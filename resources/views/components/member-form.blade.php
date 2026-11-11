{{-- Add / edit member form, shared by the admin and employee pages. --}}
@props(['member', 'accounts', 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel'])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <section class="rounded-2xl border border-gray-200 bg-white p-6">
        <h2 class="text-base font-semibold text-gray-900">Personal Information</h2>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <x-label for="first_name" value="First name" required />
                <x-input id="first_name" name="first_name" type="text" :value="old('first_name', $member->first_name)"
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
                <x-input id="last_name" name="last_name" type="text" :value="old('last_name', $member->last_name)"
                         class="mt-1.5 block w-full" required maxlength="255" autocomplete="off"
                         aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}" />
                <x-input-error for="last_name" class="mt-1.5" />
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-label for="contact_no" value="Contact number" required />
                <x-input id="contact_no" name="contact_no" type="tel" :value="old('contact_no', $member->contact_no)"
                         class="mt-1.5 block w-full" required inputmode="tel" placeholder="09171234567"
                         pattern="(09|\+639)[0-9]{9}" title="PH mobile number, e.g. 09171234567 or +639171234567"
                         aria-invalid="{{ $errors->has('contact_no') ? 'true' : 'false' }}" aria-describedby="contact_no-hint" />
                <p id="contact_no-hint" class="mt-1 text-xs text-gray-500">PH mobile number starting with 09 or +639.</p>
                <x-input-error for="contact_no" class="mt-1.5" />
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-6">
        <h2 class="text-base font-semibold text-gray-900">Address</h2>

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

    <section class="rounded-2xl border border-gray-200 bg-white p-6">
        <h2 class="text-base font-semibold text-gray-900">Login Account</h2>
        <p class="mt-1 text-sm text-gray-500">Optional. Link a member account so this person can log in, apply for loans, and see their loans.</p>

        <div class="mt-4 sm:w-1/2">
            <x-label for="user_id" value="Account" />
            <select id="user_id" name="user_id" class="{{ $selectClasses }}"
                    aria-invalid="{{ $errors->has('user_id') ? 'true' : 'false' }}">
                <option value="">No account</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->user_id }}" @selected(old('user_id', $member->user_id) == $account->user_id)>
                        {{ $account->username }} ({{ $account->first_name }} {{ $account->last_name }})
                    </option>
                @endforeach
            </select>
            @if ($accounts->isEmpty())
                <p class="mt-1 text-xs text-gray-500">Every member account is already linked to a member.</p>
            @endif
            <x-input-error for="user_id" class="mt-1.5" />
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ $cancelUrl }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            Cancel
        </a>
        <x-button>{{ $submitLabel }}</x-button>
    </div>
</form>
