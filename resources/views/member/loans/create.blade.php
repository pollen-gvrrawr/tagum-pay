@extends('layouts.member')

@section('title', 'Apply for a Loan')

@section('content')
    @if (! $member)
        <div class="rounded-2xl border border-gold-300 bg-white p-6">
            <h2 class="text-base font-semibold text-gray-900">Your member profile is not set up yet</h2>
            <p class="mt-1 text-sm text-gray-600">You need a member profile before you can apply for a loan. Please ask an employee at the cooperative to set it up for you.</p>
        </div>
    @else
        @php($oldLoanType = $loanTypes->firstWhere('loan_type_id', old('loan_type_id')))

        <form method="POST" action="{{ route('member.loans.store') }}" novalidate
              x-data="{
                  loanType: @js($oldLoanType ? $oldLoanType->loan_type_name : ''),
                  amount: @js(old('loan_amount', '')),
                  term: @js((int) old('loan_term', 12)),
                  rate: @js((float) $interestRate),
                  get total() { const value = parseFloat(this.amount); return isNaN(value) ? 0 : Math.round(value * (1 + this.rate / 100) * 100) / 100; },
                  get monthly() { return this.term ? this.total / this.term : 0; },
                  peso(value) { return '₱' + value.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                  round(value) { return Math.round(value * 100) / 100; },
                  get validAmount() { const value = parseFloat(this.amount); return value >= {{ App\Models\Loan::MIN_AMOUNT }} && value <= {{ App\Models\Loan::MAX_AMOUNT }}; },
                  get schedule() {
                      const rows = [];
                      if (! this.validAmount || ! this.term) return rows;
                      const amount = parseFloat(this.amount);
                      const monthlyPayment = this.round(this.total / this.term);
                      const monthlyPrincipal = this.round(amount / this.term);
                      const today = new Date();
                      let balance = this.total;
                      for (let month = 1; month <= this.term; month++) {
                          const last = month === this.term;
                          {{-- the last month takes the leftover centavos from rounding --}}
                          const payment = last ? this.round(balance) : monthlyPayment;
                          const principal = last ? this.round(amount - monthlyPrincipal * (this.term - 1)) : monthlyPrincipal;
                          balance = this.round(balance - payment);
                          {{-- same day next month, or the last day if that month is shorter --}}
                          const lastDay = new Date(today.getFullYear(), today.getMonth() + month + 1, 0).getDate();
                          const due = new Date(today.getFullYear(), today.getMonth() + month, Math.min(today.getDate(), lastDay));
                          rows.push({
                              month: month,
                              due: due.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
                              payment: payment,
                              principal: principal,
                              interest: this.round(payment - principal),
                              balance: balance,
                          });
                      }
                      return rows;
                  },
              }"
              class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @csrf

            <section class="h-fit overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-2">
                <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-brand-900">Loan Form</h2>
                        <p class="text-sm text-brand-700">Fill out the form below. An employee will review your application before it is approved.</p>
                    </div>
                </div>

                <div class="space-y-5 p-6">
                    <div>
                        <x-label for="loan_type_id" value="Loan type" required />
                        <select id="loan_type_id" name="loan_type_id" required
                                x-on:change="loanType = $event.target.selectedOptions[0].text.trim()"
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
                            <p class="mt-1.5 text-xs text-brand-600">From <span class="font-semibold">₱{{ number_format(App\Models\Loan::MIN_AMOUNT) }}</span> to <span class="font-semibold">₱{{ number_format(App\Models\Loan::MAX_AMOUNT) }}</span></p>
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
                            <p class="mt-1.5 text-xs text-brand-600">Pay in <span class="font-semibold" x-text="term">12</span> equal monthly payments</p>
                            <x-input-error for="loan_term" class="mt-1.5" />
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-brand-100 bg-brand-50/50 px-6 py-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('member.loans.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Cancel
                    </a>
                    <x-button>Submit Application</x-button>
                </div>
            </section>

            {{-- loan summary, updates while typing --}}
            <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
                <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

                <div class="relative">
                    <p class="text-sm font-semibold text-gold-400">Loan Summary</p>

                    <p class="mt-2 text-lg font-bold">{{ $member->first_name }} {{ $member->last_name }}</p>
                    <p class="text-sm text-brand-200" x-text="loanType || 'Choose a loan type'">{{ $oldLoanType ? $oldLoanType->loan_type_name : 'Choose a loan type' }}</p>

                    <dl class="mt-5 space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-brand-200">Loan amount</dt>
                            <dd class="font-medium" x-text="peso(parseFloat(amount) || 0)">₱0.00</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-brand-200">Interest ({{ number_format($interestRate, 2) }}%)</dt>
                            <dd class="font-medium text-gold-400" x-text="'+ ' + peso(total - (parseFloat(amount) || 0))">+ ₱0.00</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-brand-200">Monthly payment</dt>
                            <dd class="font-bold text-gold-300" x-text="peso(monthly)">₱0.00</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-brand-200">Loan term</dt>
                            <dd class="font-medium"><span x-text="term">12</span> months</dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-brand-700 pt-4">
                        <p class="text-sm text-brand-200">Total to pay</p>
                        <p class="text-3xl font-bold" x-text="peso(total)">₱0.00</p>
                    </div>

                    <p class="mt-5 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">
                        The {{ number_format($interestRate, 2) }}% interest is added once. An employee will review your application before it is approved.
                    </p>
                </div>
            </aside>

            {{-- payment schedule preview, updates while typing --}}
            <section class="overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-3">
                <div class="flex flex-col gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gold-400 text-brand-900" aria-hidden="true">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-brand-900">Payment Schedule Preview</h2>
                            <p class="text-sm text-brand-700">Estimated as if the money is released today. Your real due dates start one month after the money is released.</p>
                        </div>
                    </div>

                    {{-- color key for the table --}}
                    <div class="flex shrink-0 gap-4 text-xs font-semibold" x-show="validAmount" x-cloak>
                        <span class="flex items-center gap-1.5 text-brand-700"><span class="size-2.5 rounded-full bg-brand-600"></span> Principal</span>
                        <span class="flex items-center gap-1.5 text-amber-700"><span class="size-2.5 rounded-full bg-gold-400"></span> Interest</span>
                    </div>
                </div>

                <div class="px-6 py-10 text-center text-sm text-brand-700" x-show="! validAmount">
                    Enter a loan amount from <span class="font-semibold">₱{{ number_format(App\Models\Loan::MIN_AMOUNT) }}</span> to <span class="font-semibold">₱{{ number_format(App\Models\Loan::MAX_AMOUNT) }}</span> to see your monthly payments.
                </div>

                <div class="relative max-h-96 overflow-auto" x-show="validAmount" x-cloak>
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <th class="w-px px-6 py-3">Month</th>
                                <th class="px-6 py-3">Est. Due Date</th>
                                <th class="px-6 py-3 text-right">Payment</th>
                                <th class="px-6 py-3 text-right">Principal</th>
                                <th class="px-6 py-3 text-right">Interest</th>
                                <th class="px-6 py-3 text-right">Balance After</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template x-for="row in schedule" :key="row.month">
                                <tr class="even:bg-brand-50/40 hover:bg-brand-50">
                                    <td class="whitespace-nowrap px-6 py-3">
                                        <span class="inline-flex size-7 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800" x-text="row.month"></span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-700" x-text="row.due"></td>
                                    <td class="whitespace-nowrap px-6 py-3 text-right font-bold text-brand-900" x-text="peso(row.payment)"></td>
                                    <td class="whitespace-nowrap px-6 py-3 text-right font-medium text-brand-600" x-text="peso(row.principal)"></td>
                                    <td class="whitespace-nowrap px-6 py-3 text-right font-medium text-amber-700" x-text="peso(row.interest)"></td>
                                    <td class="whitespace-nowrap px-6 py-3 text-right text-gray-500" x-text="peso(row.balance)"></td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="border-t-2 border-brand-200 bg-brand-50 font-bold">
                            <tr>
                                <td colspan="2" class="px-6 py-3 text-brand-900">Total</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right text-brand-900" x-text="peso(total)"></td>
                                <td class="whitespace-nowrap px-6 py-3 text-right text-brand-700" x-text="peso(parseFloat(amount) || 0)"></td>
                                <td class="whitespace-nowrap px-6 py-3 text-right text-amber-700" x-text="peso(total - (parseFloat(amount) || 0))"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </form>
    @endif
@endsection
