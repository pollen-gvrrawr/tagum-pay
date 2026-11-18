{{-- Record / edit payment form, shared by the admin and employee pages. Editing keeps the payment's loan. --}}
@props(['payment', 'loans' => null, 'loan' => null, 'selectedLoanId' => null, 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel'])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500';
    $errorClasses = '!border-red-500 !bg-red-50';
    $paymentDate = $payment->payment_date ? date('Y-m-d', strtotime($payment->payment_date)) : today()->toDateString();

    // the most this payment can be: the loan balance, plus this payment's old amount when editing
    $balance = 0;
    if ($loan) {
        $balance = $loan->outstanding_balance + $payment->payment_amount;
    } else {
        $chosenLoan = $loans->firstWhere('loan_id', old('loan_id', $selectedLoanId));
        if ($chosenLoan) {
            $balance = $chosenLoan->outstanding_balance;
        }
    }

    $amount = (float) old('payment_amount', $payment->payment_amount);
@endphp

{{-- novalidate turns off the browser's own popups so our error messages show instead --}}
<form method="POST" action="{{ $action }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3" novalidate
      x-data="{ balance: {{ (float) $balance }}, amount: @js((string) old('payment_amount', $payment->payment_amount)) }"
      x-on:submit="if (balance > 0 && Number(amount) > balance) $event.preventDefault()">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="space-y-6 lg:col-span-2">
        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="text-base font-semibold text-gray-900">Loan</h2>

            @if ($loan)
                <dl class="mt-4 divide-y divide-gray-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 py-2.5">
                        <dt class="text-gray-500">Borrower</dt>
                        <dd class="col-span-2 font-medium text-gray-900">{{ $loan->borrower_first_name }} {{ $loan->borrower_last_name }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 py-2.5">
                        <dt class="text-gray-500">Loan</dt>
                        <dd class="col-span-2 font-medium text-gray-900">Loan #{{ $loan->loan_id }} · {{ $loan->loan_type_name }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 py-2.5">
                        <dt class="text-gray-500">Status</dt>
                        <dd class="col-span-2"><x-loan-status :status="$loan->status" /></dd>
                    </div>
                </dl>
                <p class="mt-2 text-xs text-gray-500">The loan of a payment cannot be changed.</p>
            @else
                <p class="mt-1 text-sm text-gray-500">Only approved loans that still have a balance are listed.</p>

                <div class="mt-4">
                    <x-label for="loan_id" value="Loan" required />
                    <select id="loan_id" name="loan_id" class="{{ $selectClasses }} {{ $errors->has('loan_id') ? $errorClasses : '' }}" required
                            x-on:change="balance = Number($event.target.selectedOptions[0].dataset.balance || 0)"
                            aria-invalid="{{ $errors->has('loan_id') ? 'true' : 'false' }}">
                        <option value="">Choose a loan</option>
                        @foreach ($loans as $payableLoan)
                            <option value="{{ $payableLoan->loan_id }}" @selected(old('loan_id', $selectedLoanId) == $payableLoan->loan_id)
                                    data-balance="{{ $payableLoan->outstanding_balance }}">
                                #{{ $payableLoan->loan_id }} – {{ $payableLoan->borrower_first_name }} {{ $payableLoan->borrower_last_name }} ({{ $payableLoan->loan_type_name }})
                            </option>
                        @endforeach
                    </select>
                    @if ($loans->isEmpty())
                        <p class="mt-1 text-xs text-gray-500">There are no approved loans with money still owed.</p>
                    @endif
                    <x-input-error for="loan_id" class="mt-1.5" />
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="text-base font-semibold text-gray-900">Payment Details</h2>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <div class="flex items-center justify-between">
                        <x-label for="payment_amount" value="Amount paid (₱)" required />
                        <button type="button" x-show="balance > 0" x-on:click="amount = balance.toFixed(2)"
                                class="text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline">
                            Pay full balance
                        </button>
                    </div>
                    <x-input id="payment_amount" name="payment_amount" type="number" x-model="amount"
                             class="mt-1.5 block w-full {{ $errors->has('payment_amount') ? $errorClasses : '' }}"
                             x-bind:class="balance > 0 && Number(amount) > balance ? '!border-red-500 !bg-red-50' : ''"
                             required step="0.01" placeholder="0.00"
                             aria-invalid="{{ $errors->has('payment_amount') ? 'true' : 'false' }}" />
                    <p x-show="balance > 0 && Number(amount) > balance" x-cloak class="mt-1.5 text-sm text-red-600">
                        The payment cannot be more than the balance.
                    </p>
                    <x-input-error for="payment_amount" class="mt-1.5" />
                </div>
                <div>
                    <x-label for="payment_date" value="Payment date" required />
                    <x-input id="payment_date" name="payment_date" type="date" :value="old('payment_date', $paymentDate)"
                             class="mt-1.5 block w-full {{ $errors->has('payment_date') ? $errorClasses : '' }}" required max="{{ today()->toDateString() }}"
                             aria-invalid="{{ $errors->has('payment_date') ? 'true' : 'false' }}" />
                    <x-input-error for="payment_date" class="mt-1.5" />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ $cancelUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Cancel
            </a>
            <x-button>{{ $submitLabel }}</x-button>
        </div>
    </div>

    <section class="h-fit rounded-2xl border border-gray-200 bg-white p-6">
        <h2 class="text-base font-semibold text-gray-900">Summary</h2>

        <dl class="mt-4 divide-y divide-gray-100 text-sm">
            <div class="flex justify-between gap-4 py-2.5">
                <dt class="text-gray-500">{{ $loan ? 'Balance before this payment' : 'Current balance' }}</dt>
                <dd class="font-medium text-gray-900" x-text="'₱' + balance.toLocaleString('en-PH', { minimumFractionDigits: 2 })">₱{{ number_format($balance, 2) }}</dd>
            </div>
            <div class="flex justify-between gap-4 py-2.5">
                <dt class="text-gray-500">This payment</dt>
                <dd class="font-medium text-brand-700" x-text="'₱' + (Number(amount) || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })">₱{{ number_format($amount, 2) }}</dd>
            </div>
            <div class="flex justify-between gap-4 py-2.5">
                <dt class="font-semibold text-gray-900">Balance after</dt>
                <dd class="font-semibold text-gray-900" x-text="'₱' + Math.max(balance - (Number(amount) || 0), 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })">₱{{ number_format(max($balance - $amount, 0), 2) }}</dd>
            </div>
        </dl>

        <p x-show="balance > 0 && Number(amount) == balance" x-cloak class="mt-3 text-sm font-medium text-brand-700">
            This loan will be fully paid.
        </p>
    </section>
</form>
