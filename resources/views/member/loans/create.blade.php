@extends('layouts.member')

@section('title', 'Apply for a Loan')

@section('content')
    @if (! $member)
        <div class="rounded-2xl border border-gold-300 bg-white p-6">
            <h2 class="text-base font-semibold text-gray-900">Your member profile is not set up yet</h2>
            <p class="mt-1 text-sm text-gray-600">You need a member profile before you can apply for a loan. Please ask an employee at the cooperative to set it up for you.</p>
        </div>
    @else
        <form method="POST" action="{{ route('member.loans.store') }}" novalidate
              x-data="{
                  amount: @js(old('loan_amount', '')),
                  term: @js((int) old('loan_term', 12)),
                  rate: @js((float) $interestRate),
                  get total() { const value = parseFloat(this.amount); return isNaN(value) ? 0 : Math.round(value * (1 + this.rate / 100) * 100) / 100; },
                  get monthly() { return this.term ? this.total / this.term : 0; },
                  peso(value) { return '₱' + value.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
              }"
              class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @csrf

            <section class="rounded-2xl border border-gray-200 bg-white p-6 lg:col-span-2">
                <h2 class="text-base font-semibold text-gray-900">Loan Form</h2>
                <p class="mt-1 text-sm text-gray-500">Fill out the form below. An employee will review your application before it is approved.</p>

                <div class="mt-6 space-y-5">
                    <div>
                        <x-label for="loan_type_id" value="Loan type" required />
                        <select id="loan_type_id" name="loan_type_id" required
                                class="mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="" disabled @selected(! old('loan_type_id'))>Choose a loan type</option>
                            @foreach ($loanTypes as $loanType)
                                <option value="{{ $loanType->loan_type_id }}" @selected(old('loan_type_id') == $loanType->loan_type_id)>
                                    {{ $loanType->loan_type_name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error for="loan_type_id" class="mt-1.5" />
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-label for="loan_amount" value="Loan amount (₱)" required />
                            <x-input id="loan_amount" name="loan_amount" type="number" step="0.01"
                                     min="{{ App\Models\Loan::MIN_AMOUNT }}" max="{{ App\Models\Loan::MAX_AMOUNT }}"
                                     x-model="amount" placeholder="e.g. 15000" required class="mt-1.5 block w-full" />
                            <p class="mt-1.5 text-xs text-gray-500">From ₱{{ number_format(App\Models\Loan::MIN_AMOUNT) }} to ₱{{ number_format(App\Models\Loan::MAX_AMOUNT) }}</p>
                            <x-input-error for="loan_amount" class="mt-1.5" />
                        </div>

                        <div>
                            <x-label for="loan_term" value="Loan term" required />
                            <select id="loan_term" name="loan_term" x-model.number="term" required
                                    class="mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                @foreach ($termOptions as $months)
                                    <option value="{{ $months }}">{{ $months }} months</option>
                                @endforeach
                            </select>
                            <x-input-error for="loan_term" class="mt-1.5" />
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('member.loans.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Cancel
                    </a>
                    <x-button>Submit Application</x-button>
                </div>
            </section>

            <aside class="h-fit rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="text-base font-semibold text-gray-900">Summary</h2>
                <dl class="mt-4 divide-y divide-gray-100 text-sm">
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Loan amount</dt>
                        <dd class="font-medium text-gray-900" x-text="peso(parseFloat(amount) || 0)">₱0.00</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Interest rate</dt>
                        <dd class="font-medium text-gray-900">{{ number_format($interestRate, 2) }}%</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Loan term</dt>
                        <dd class="font-medium text-gray-900"><span x-text="term">12</span> months</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Total to pay</dt>
                        <dd class="font-bold text-brand-700" x-text="peso(total)">₱0.00</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">About per month</dt>
                        <dd class="font-medium text-gray-900" x-text="peso(monthly)">₱0.00</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs text-gray-500">The {{ number_format($interestRate, 2) }}% interest is added once to the amount you borrow.</p>
            </aside>
        </form>
    @endif
@endsection
