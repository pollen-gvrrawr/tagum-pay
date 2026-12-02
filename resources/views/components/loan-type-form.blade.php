{{-- add/edit loan type form --}}
@props(['loanType', 'loansCount' => 0, 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel'])

@php
    $errorClasses = '!border-red-500 !bg-red-50 focus:!border-red-500 focus:!ring-red-500';
    $editing = $method !== 'POST';
@endphp

{{-- show our own error messages --}}
<form method="POST" action="{{ $action }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3" novalidate
      x-data="{
          name: @js((string) old('loan_type_name', $loanType->loan_type_name)),
          description: @js((string) old('description', $loanType->description)),
      }">
    @csrf
    @if ($editing)
        @method($method)
    @endif

    <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-2">
        <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3ZM6 6h.008v.008H6V6Z" /></svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-brand-900">Loan Type Information</h2>
                <p class="text-sm text-brand-700">Members pick a loan type when they apply for a loan.</p>
            </div>
        </div>

        <section class="space-y-4 p-6">
            <div>
                <x-label for="loan_type_name" value="Loan type name" required />
                <x-input id="loan_type_name" name="loan_type_name" type="text" x-model="name"
                         class="mt-1.5 block w-full {{ $errors->has('loan_type_name') ? $errorClasses : '' }}" required maxlength="255" autocomplete="off"
                         placeholder="Tuition Fee Loan"
                         aria-invalid="{{ $errors->has('loan_type_name') ? 'true' : 'false' }}" />
                <x-input-error for="loan_type_name" class="mt-1.5" />
            </div>

            <div>
                <div class="flex items-center justify-between gap-3">
                    <x-label for="description" value="Description" />
                    <span class="text-xs text-brand-600" x-text="description.length + ' / 1000'"></span>
                </div>
                <textarea id="description" name="description" rows="5" maxlength="1000" x-model="description"
                          class="mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-brand-500 focus:ring-brand-500 {{ $errors->has('description') ? $errorClasses : '' }}"
                          placeholder="What this loan is for, e.g. covers tuition and school fees."
                          aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}">{{ old('description', $loanType->description) }}</textarea>
                <p class="mt-1 text-xs text-brand-600">Optional.</p>
                <x-input-error for="description" class="mt-1.5" />
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 border-t border-brand-100 bg-brand-50/50 px-6 py-4 sm:flex-row sm:justify-end">
            <a href="{{ $cancelUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Cancel
            </a>
            <x-button>{{ $submitLabel }}</x-button>
        </div>
    </div>

    {{-- loan type preview --}}
    <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
        <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

        <div class="relative">
            <p class="text-sm font-semibold text-gold-400">Loan Type Preview</p>

            <p class="mt-2 text-lg font-bold" x-text="name || 'New loan type'">{{ $loanType->loan_type_name ?: 'New loan type' }}</p>
            <p class="mt-1 text-sm text-brand-200" x-text="description || 'No description.'">{{ $loanType->description ?: 'No description.' }}</p>

            @if ($editing)
                <div class="mt-4 border-t border-brand-700 pt-4">
                    <p class="text-sm text-brand-200">Loans using this type</p>
                    <p class="text-3xl font-bold">{{ number_format($loansCount) }}</p>
                </div>

                @if ($loansCount > 0)
                    <p class="mt-4 rounded-lg bg-gold-400 px-3 py-2 text-sm font-semibold text-brand-900">
                        The new name and description will also show on these {{ Str::plural('loan', $loansCount) }}.
                    </p>
                @endif
            @endif
        </div>
    </aside>
</form>
