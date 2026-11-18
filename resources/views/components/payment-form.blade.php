{{-- Record / edit payment form, shared by the admin and employee pages. Editing keeps the payment's loan. --}}
@props(['payment', 'loans' => null, 'loan' => null, 'selectedLoanId' => null, 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel'])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500';
    // red border and background for a field with an error
    $errorClasses = '!border-red-500 !bg-red-50 focus:!border-red-500 focus:!ring-red-500';
    $paymentDate = $payment->payment_date ? date('Y-m-d', strtotime($payment->payment_date)) : today()->toDateString();

    // the loan shown in the summary: the payment's loan when editing, or the chosen loan when recording
    $summaryLoan = $loan ? $loan : $loans->firstWhere('loan_id', old('loan_id', $selectedLoanId));

    $balance = 0;
    $total = 0;
    if ($summaryLoan) {
        // when editing, this payment's old amount is added back first
        $balance = $loan ? $loan->outstanding_balance + $payment->payment_amount : $summaryLoan->outstanding_balance;
        $total = App\Models\Loan::totalPayable($summaryLoan->loan_amount, $summaryLoan->interest_rate);
    }

    $amount = (float) old('payment_amount', $payment->payment_amount);
    $balanceAfter = max($balance - $amount, 0);
    $paidPercent = $total > 0 ? round(($total - $balanceAfter) / $total * 100) : 0;
@endphp

{{-- novalidate turns off the browser's own popups, so our red error messages are shown instead --}}
<form method="POST" action="{{ $action }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3" novalidate
      x-on:submit="if (tooMuch()) $event.preventDefault()"
      x-data="{
          balance: {{ (float) $balance }},
          total: {{ (float) $total }},
          amount: @js((string) old('payment_amount', $payment->payment_amount)),
          loanId: @js($summaryLoan ? $summaryLoan->loan_id : ''),
          borrower: @js($summaryLoan ? $summaryLoan->borrower_first_name.' '.$summaryLoan->borrower_last_name : ''),
          loanType: @js($summaryLoan ? $summaryLoan->loan_type_name : ''),
          peso(number) { return '₱' + Number(number).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
          balanceAfter() { return Math.max(this.balance - Number(this.amount || 0), 0) },
          paidPercent() { return this.total > 0 ? Math.round((this.total - this.balanceAfter()) / this.total * 100) : 0 },
          tooMuch() { return this.balance > 0 && Number(this.amount) > this.balance },
      }">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white lg:col-span-2">
        <div class="border-b border-brand-100 bg-brand-50 px-6 py-4">
            <h2 class="text-base font-semibold text-brand-900">Payment Information</h2>
            <p class="text-sm text-brand-700">Choose the loan, then enter how much the member paid.</p>
        </div>

        <div class="divide-y divide-gray-100">
            {{-- step 1: the loan --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">1</span>
                    <h3 class="font-semibold text-gray-900">Loan</h3>
                </div>

                @if ($loan)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $loan->borrower_first_name }} {{ $loan->borrower_last_name }}</p>
                            <p class="text-sm text-gray-600">Loan #{{ $loan->loan_id }} · {{ $loan->loan_type_name }}</p>
                        </div>
                        <x-loan-status :status="$loan->status" />
                    </div>
                    <p class="mt-2 text-xs text-gray-500">The loan of a payment cannot be changed.</p>
                @else
                    <div class="mt-4">
                        <x-label for="loan_id" value="Loan" required />
                        <select id="loan_id" name="loan_id" class="{{ $selectClasses }} {{ $errors->has('loan_id') ? $errorClasses : '' }}" required
                                x-on:change="
                                    const option = $event.target.selectedOptions[0].dataset;
                                    balance = Number(option.balance || 0);
                                    total = Number(option.total || 0);
                                    borrower = option.borrower || '';
                                    loanType = option.type || '';
                                    loanId = $event.target.value;
                                "
                                aria-invalid="{{ $errors->has('loan_id') ? 'true' : 'false' }}">
                            <option value="">Choose a loan</option>
                            @foreach ($loans as $payableLoan)
                                <option value="{{ $payableLoan->loan_id }}" @selected(old('loan_id', $selectedLoanId) == $payableLoan->loan_id)
                                        data-balance="{{ $payableLoan->outstanding_balance }}"
                                        data-total="{{ App\Models\Loan::totalPayable($payableLoan->loan_amount, $payableLoan->interest_rate) }}"
                                        data-borrower="{{ $payableLoan->borrower_first_name }} {{ $payableLoan->borrower_last_name }}"
                                        data-type="{{ $payableLoan->loan_type_name }}">
                                    #{{ $payableLoan->loan_id }} – {{ $payableLoan->borrower_first_name }} {{ $payableLoan->borrower_last_name }} ({{ $payableLoan->loan_type_name }})
                                </option>
                            @endforeach
                        </select>
                        @if ($loans->isEmpty())
                            <p class="mt-1 text-xs text-gray-500">There are no approved loans with money still owed.</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500">Only approved loans that still have a balance are listed.</p>
                        @endif
                        <x-input-error for="loan_id" class="mt-1.5" />
                    </div>
                @endif
            </section>

            {{-- step 2: the amount and date --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">2</span>
                    <h3 class="font-semibold text-gray-900">Payment</h3>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between gap-3">
                        <x-label for="payment_amount" value="Amount paid" required />
                        <button type="button" x-show="balance > 0" x-on:click="amount = balance.toFixed(2)"
                                class="rounded-full bg-gold-300/50 px-3 py-1 text-xs font-semibold text-amber-900 hover:bg-gold-300">
                            Pay full balance
                        </button>
                    </div>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-xl font-semibold text-gray-400">₱</span>
                        <x-input id="payment_amount" name="payment_amount" type="number" x-model="amount"
                                 class="block h-14 w-full ps-10 text-2xl font-bold text-gray-900 {{ $errors->has('payment_amount') ? $errorClasses : '' }}"
                                 x-bind:class="tooMuch() ? '!border-red-500 !bg-red-50 focus:!border-red-500 focus:!ring-red-500' : ''"
                                 required step="0.01" placeholder="0.00"
                                 x-bind:aria-invalid="tooMuch() || {{ $errors->has('payment_amount') ? 'true' : 'false' }}" />
                    </div>
                    {{-- shown while typing an amount that is more than the balance --}}
                    <p x-show="tooMuch()" x-cloak class="mt-1.5 text-sm text-red-600"
                       x-text="'The payment cannot be more than the balance of ' + peso(balance) + '.'"></p>
                    <div x-show="! tooMuch()">
                        <x-input-error for="payment_amount" class="mt-1.5" />
                    </div>
                </div>

                <div class="mt-4 sm:w-1/2">
                    <x-label for="payment_date" value="Payment date" required />
                    <x-input id="payment_date" name="payment_date" type="date" :value="old('payment_date', $paymentDate)"
                             class="mt-1.5 block w-full {{ $errors->has('payment_date') ? $errorClasses : '' }}" required max="{{ today()->toDateString() }}"
                             aria-invalid="{{ $errors->has('payment_date') ? 'true' : 'false' }}" />
                    <x-input-error for="payment_date" class="mt-1.5" />
                </div>
            </section>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4 sm:flex-row sm:justify-end">
            <a href="{{ $cancelUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Cancel
            </a>
            <x-button>{{ $submitLabel }}</x-button>
        </div>
    </div>

    {{-- summary of the loan before and after this payment --}}
    <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
        <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

        <div class="relative">
            <p class="text-sm font-semibold text-gold-400">Payment Summary</p>

            <p x-show="! loanId" @if ($summaryLoan) style="display: none;" @endif class="mt-3 text-sm text-brand-200">
                Choose a loan to see its balance.
            </p>

            <div x-show="loanId" @if (! $summaryLoan) style="display: none;" @endif>
                <p class="mt-2 text-lg font-bold" x-text="borrower">{{ $summaryLoan ? $summaryLoan->borrower_first_name.' '.$summaryLoan->borrower_last_name : '' }}</p>
                <p class="text-sm text-brand-200" x-text="'Loan #' + loanId + ' · ' + loanType">{{ $summaryLoan ? 'Loan #'.$summaryLoan->loan_id.' · '.$summaryLoan->loan_type_name : '' }}</p>

                <dl class="mt-5 space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">{{ $loan ? 'Balance before this payment' : 'Current balance' }}</dt>
                        <dd class="font-medium" x-text="peso(balance)">₱{{ number_format($balance, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">This payment</dt>
                        <dd class="font-medium text-gold-400" x-text="'− ' + peso(amount || 0)">− ₱{{ number_format($amount, 2) }}</dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-brand-700 pt-4">
                    <p class="text-sm text-brand-200">Balance after</p>
                    <p class="text-3xl font-bold" x-text="peso(balanceAfter())">₱{{ number_format($balanceAfter, 2) }}</p>
                </div>

                <div class="mt-5">
                    <div class="flex justify-between text-xs text-brand-200">
                        <span>Paid off after this payment</span>
                        <span class="font-semibold text-white" x-text="paidPercent() + '%'">{{ $paidPercent }}%</span>
                    </div>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-brand-800">
                        <div class="h-full rounded-full bg-gold-400 transition-all" style="width: {{ $paidPercent }}%" x-bind:style="'width: ' + paidPercent() + '%'"></div>
                    </div>
                    <p class="mt-1.5 text-xs text-brand-300">Total to pay: <span x-text="peso(total)">₱{{ number_format($total, 2) }}</span></p>
                </div>

                <p x-show="balance > 0 && Number(amount).toFixed(2) == balance.toFixed(2)" x-cloak
                   class="mt-4 rounded-lg bg-gold-400 px-3 py-2 text-sm font-semibold text-brand-900">
                    This loan will be fully paid.
                </p>
                <p x-show="tooMuch()" x-cloak
                   class="mt-4 rounded-lg bg-red-500/20 px-3 py-2 text-sm font-semibold text-red-100">
                    The payment is more than the balance.
                </p>
            </div>
        </div>
    </aside>
</form>
