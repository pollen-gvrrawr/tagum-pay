{{-- add/edit loan form --}}
{{-- only pending loans can be changed, others are view only --}}
@props(['loan', 'members', 'loanTypes', 'termOptions', 'interestRate', 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel', 'totalPaid' => 0])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500';
    $errorClasses = '!border-red-500 !bg-red-50 focus:!border-red-500 focus:!ring-red-500';

    $isNew = ! $loan->loan_id;
    $locked = ! $isNew && $loan->status != 'pending';

    $memberId = old('borrower_id', $loan->borrower_id);
    $loanTypeId = old('loan_type_id', $loan->loan_type_id);
    $amount = old('loan_amount', $loan->loan_amount);
    $term = old('loan_term', $loan->loan_term);

    // names for the summary
    $chosenMember = $members->firstWhere('member_id', $memberId);
    $chosenLoanType = $loanTypes->firstWhere('loan_type_id', $loanTypeId);
    $borrowerName = $chosenMember ? $chosenMember->first_name.' '.$chosenMember->last_name : '';
    $loanTypeName = $chosenLoanType ? $chosenLoanType->loan_type_name : '';

    // borrower was deleted
    $deletedMember = $loan->borrower_id && $memberId == $loan->borrower_id && ! $chosenMember;
    if ($deletedMember) {
        $borrowerName = $loan->borrower_first_name.' '.$loan->borrower_last_name;
    }

    // loan type was deleted
    $deletedLoanType = $loan->loan_type_id && $loanTypeId == $loan->loan_type_id && ! $chosenLoanType;
    if ($deletedLoanType) {
        $loanTypeName = $loan->loan_type_name;
    }

    $total = App\Models\Loan::totalPayable((float) $amount, $interestRate);
    $monthly = $term ? $total / $term : 0;
    $paidPercent = ! $isNew && $total > 0 ? round($totalPaid / $total * 100) : 0;
@endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
         amount: @js((string) $amount),
         term: @js((string) $term),
         rate: {{ (float) $interestRate }},
         borrower: @js($borrowerName),
         loanType: @js($loanTypeName),
         peso(number) { return '₱' + Number(number).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
         total() { return Math.round(Number(this.amount || 0) * (1 + this.rate / 100) * 100) / 100 },
         monthly() { return Number(this.term) > 0 ? this.total() / Number(this.term) : 0 },
     }">

    {{-- show error messages --}}
    <form method="POST" action="{{ $action }}" class="h-fit overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-2" novalidate>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-brand-900">Loan Information</h2>
                <p class="text-sm text-brand-700">Choose the member, then enter the loan details.</p>
            </div>
        </div>

        @if ($locked)
            <div class="flex items-start gap-3 border-b border-amber-200 bg-amber-50 px-6 py-3 text-sm text-amber-900" role="status">
                <svg class="mt-0.5 size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                <p>This loan is <span class="font-semibold">{{ $loan->status }}</span>, so it can no longer be edited. Only pending loans can be changed.</p>
            </div>
        @endif

        {{-- locks the fields --}}
        <fieldset class="divide-y divide-gray-100" @disabled($locked)>
            {{-- step 1: the borrower --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">1</span>
                    <h3 class="font-semibold text-brand-900">Borrower</h3>
                </div>

                <div class="mt-4">
                    <x-label for="borrower_id" value="Member" required />
                    <select id="borrower_id" name="borrower_id" class="{{ $selectClasses }} {{ $errors->has('borrower_id') ? $errorClasses : '' }}" required
                            x-on:change="borrower = $event.target.selectedOptions[0].dataset.name"
                            aria-invalid="{{ $errors->has('borrower_id') ? 'true' : 'false' }}">
                        <option value="" disabled @selected(! $memberId)>Choose a member...</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->member_id }}" @selected($memberId == $member->member_id)
                                    data-name="{{ $member->first_name }} {{ $member->last_name }}">
                                {{ $member->last_name }}, {{ $member->first_name }} {{ $member->middle_name }} (#{{ $member->member_id }})
                            </option>
                        @endforeach
                        @if ($deletedMember)
                            {{-- deleted member can't be picked --}}
                            <option value="{{ $loan->borrower_id }}" selected disabled>{{ $borrowerName }} (deleted member)</option>
                        @endif
                    </select>
                    <x-input-error for="borrower_id" class="mt-1.5" />
                </div>
            </section>

            {{-- step 2: the loan details --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">2</span>
                    <h3 class="font-semibold text-brand-900">Loan Details</h3>
                </div>

                <div class="mt-4">
                    <x-label for="loan_amount" value="Loan amount" required />
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-xl font-semibold text-gray-400">₱</span>
                        <x-input id="loan_amount" name="loan_amount" type="number" step="0.01" x-model="amount"
                                 min="{{ App\Models\Loan::MIN_AMOUNT }}" max="{{ App\Models\Loan::MAX_AMOUNT }}"
                                 class="block h-14 w-full ps-10 text-2xl font-bold text-gray-900 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500 {{ $errors->has('loan_amount') ? $errorClasses : '' }}"
                                 required placeholder="0.00"
                                 aria-invalid="{{ $errors->has('loan_amount') ? 'true' : 'false' }}" aria-describedby="loan_amount-hint" />
                    </div>
                    <p id="loan_amount-hint" class="mt-1 text-xs text-brand-600">
                        ₱{{ number_format(App\Models\Loan::MIN_AMOUNT) }} to ₱{{ number_format(App\Models\Loan::MAX_AMOUNT) }}
                    </p>
                    <x-input-error for="loan_amount" class="mt-1.5" />
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-label for="loan_type_id" value="Loan type" required />
                        <select id="loan_type_id" name="loan_type_id" class="{{ $selectClasses }} {{ $errors->has('loan_type_id') ? $errorClasses : '' }}" required
                                x-on:change="loanType = $event.target.selectedOptions[0].text.trim()"
                                aria-invalid="{{ $errors->has('loan_type_id') ? 'true' : 'false' }}">
                            <option value="" disabled @selected(! $loanTypeId)>Choose a loan type...</option>
                            @foreach ($loanTypes as $loanType)
                                <option value="{{ $loanType->loan_type_id }}" @selected($loanTypeId == $loanType->loan_type_id)>
                                    {{ $loanType->loan_type_name }}
                                </option>
                            @endforeach
                            @if ($deletedLoanType)
                                {{-- deleted loan type can't be picked --}}
                                <option value="{{ $loan->loan_type_id }}" selected disabled>{{ $loan->loan_type_name }} (no longer offered)</option>
                            @endif
                        </select>
                        <x-input-error for="loan_type_id" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="loan_term" value="Loan term" required />
                        <select id="loan_term" name="loan_term" class="{{ $selectClasses }} {{ $errors->has('loan_term') ? $errorClasses : '' }}" required
                                x-model="term"
                                aria-invalid="{{ $errors->has('loan_term') ? 'true' : 'false' }}">
                            <option value="" disabled @selected(! $term)>Choose a term...</option>
                            @foreach ($termOptions as $months)
                                <option value="{{ $months }}" @selected($term == $months)>{{ $months }} months</option>
                            @endforeach
                        </select>
                        <x-input-error for="loan_term" class="mt-1.5" />
                    </div>
                </div>

                <p class="mt-4 text-sm text-brand-700">
                    Interest is a flat {{ number_format($interestRate, 2) }}%. The total to pay is the loan amount plus interest.
                    @if ($isNew)
                        The loan is saved as <span class="font-semibold">pending</span> until it is approved.
                    @endif
                </p>
            </section>
        </fieldset>

        <div class="flex flex-col-reverse gap-3 border-t border-brand-100 bg-brand-50/50 px-6 py-4 sm:flex-row sm:justify-end">
            <a href="{{ $cancelUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                {{ $locked ? 'Back to loans' : 'Cancel' }}
            </a>
            @if (! $locked)
                <x-button>{{ $submitLabel }}</x-button>
            @endif
        </div>
    </form>

    {{-- loan summary and actions --}}
    <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
        <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

        <div class="relative">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-semibold text-gold-400">Loan Summary</p>
                @if (! $isNew)
                    <x-loan-status :status="$loan->status" />
                @endif
            </div>

            <p x-show="! borrower" @if ($borrowerName) style="display: none;" @endif class="mt-3 text-sm text-brand-200">
                Choose a member to start.
            </p>

            <p x-show="borrower" @if (! $borrowerName) style="display: none;" @endif class="mt-2 text-lg font-bold" x-text="borrower">{{ $borrowerName }}</p>
            <p class="text-sm text-brand-200">
                @if (! $isNew)
                    Loan #{{ $loan->loan_id }}<span x-show="loanType"> · </span>
                @endif
                <span x-text="loanType">{{ $loanTypeName }}</span>
            </p>

            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Loan amount</dt>
                    <dd class="font-medium" x-text="peso(amount || 0)">₱{{ number_format((float) $amount, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Interest ({{ number_format($interestRate, 2) }}%)</dt>
                    <dd class="font-medium text-gold-400" x-text="'+ ' + peso(total() - Number(amount || 0))">+ ₱{{ number_format($total - (float) $amount, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Monthly payment</dt>
                    <dd class="font-medium" x-text="peso(monthly())">₱{{ number_format($monthly, 2) }}</dd>
                </div>
            </dl>

            {{-- total to pay or balance left --}}
            @if ($isNew || $loan->status == 'pending' || $loan->status == 'rejected')
                <div class="mt-4 border-t border-brand-700 pt-4">
                    <p class="text-sm text-brand-200">Total to pay</p>
                    <p class="text-3xl font-bold" x-text="peso(total())">₱{{ number_format($total, 2) }}</p>
                </div>
            @else
                <div class="mt-4 border-t border-brand-700 pt-4">
                    <p class="text-sm text-brand-200">Balance</p>
                    <p class="text-3xl font-bold">₱{{ number_format($loan->outstanding_balance, 2) }}</p>
                </div>

                <div class="mt-5">
                    <div class="flex justify-between text-xs text-brand-200">
                        <span>Paid off so far</span>
                        <span class="font-semibold text-white">{{ $paidPercent }}%</span>
                    </div>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-brand-800">
                        <div class="h-full rounded-full bg-gold-400" x-bind:style="'width: {{ min($paidPercent, 100) }}%'"></div>
                    </div>
                    <p class="mt-1.5 text-xs text-brand-300">Paid ₱{{ number_format($totalPaid, 2) }} of ₱{{ number_format($total, 2) }}</p>
                </div>
            @endif

            @if (! $isNew)
                <dl class="mt-5 space-y-1.5 border-t border-brand-700 pt-4 text-xs">
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">Applied</dt>
                        <dd>{{ date('M j, Y', strtotime($loan->date_applied)) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">Approved</dt>
                        <dd>{{ $loan->date_approved ? date('M j, Y', strtotime($loan->date_approved)) : '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">Disbursed</dt>
                        <dd>{{ $loan->date_disbursed ? date('M j, Y', strtotime($loan->date_disbursed)) : '-' }}</dd>
                    </div>
                </dl>

                {{-- what happens next with this loan --}}
                @if ($loan->status == 'paid')
                    <p class="mt-4 rounded-lg bg-gold-400 px-3 py-2 text-sm font-semibold text-brand-900">This loan was fully paid.</p>
                @elseif ($loan->status == 'rejected')
                    <p class="mt-4 rounded-lg bg-red-500/20 px-3 py-2 text-sm font-semibold text-red-100">This application was rejected.</p>
                @elseif ($loan->status == 'approved' && $loan->date_disbursed == null)
                    <p class="mt-4 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">Approved. Disburse it once the money is released. The member can only pay after that.</p>
                @elseif ($loan->status == 'pending')
                    <p class="mt-4 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">Waiting for approval.</p>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($loan->status == 'pending')
                        <form method="POST" action="{{ route(Auth::user()->role.'.loans.approve', $loan->loan_id) }}" class="flex-1"
                              data-confirm="Approve loan #{{ $loan->loan_id }}?"
                              data-confirm-text="₱{{ number_format($loan->loan_amount, 2) }} for {{ $borrowerName }}. You can disburse it after."
                              data-confirm-button="Yes, approve">
                            @csrf
                            <button type="submit" class="w-full rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-900 hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-gold-300 focus:ring-offset-2 focus:ring-offset-brand-900">
                                Approve
                            </button>
                        </form>
                        <form method="POST" action="{{ route(Auth::user()->role.'.loans.reject', $loan->loan_id) }}" class="flex-1"
                              data-confirm="Reject loan #{{ $loan->loan_id }}?"
                              data-confirm-text="The application will be marked as rejected."
                              data-confirm-button="Yes, reject"
                              data-confirm-type="danger">
                            @csrf
                            <button type="submit" class="w-full rounded-lg border border-red-300/60 px-4 py-2 text-sm font-semibold text-red-100 hover:bg-red-500/20 focus:outline-none focus:ring-2 focus:ring-red-300 focus:ring-offset-2 focus:ring-offset-brand-900">
                                Reject
                            </button>
                        </form>
                    @endif

                    @if ($loan->status == 'approved' && $loan->date_disbursed == null)
                        <form method="POST" action="{{ route(Auth::user()->role.'.loans.disburse', $loan->loan_id) }}" class="flex-1"
                              data-confirm="Disburse loan #{{ $loan->loan_id }}?"
                              data-confirm-text="Only do this once the money has been released to the member. After this, they can start paying."
                              data-confirm-button="Yes, disburse">
                            @csrf
                            <button type="submit" class="w-full rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-900 hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-gold-300 focus:ring-offset-2 focus:ring-offset-brand-900">
                                Disburse
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </aside>
</div>
