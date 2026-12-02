@extends('layouts.member')

@section('title', 'Loan #'.$loan->loan_id)

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- loan details --}}
                <section class="overflow-hidden rounded-2xl border border-brand-100 bg-white">
                    <div class="flex items-start justify-between gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-brand-900">Loan Details</h2>
                            <p class="text-sm text-brand-700">{{ $loan->loan_type_name }}</p>
                        </div>
                        <a href="{{ route('member.loans.index') }}"
                           class="shrink-0 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Back to My Loans
                        </a>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 p-6 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="font-medium text-brand-700">Loan amount</dt>
                            <dd class="mt-1 font-bold text-brand-900">₱{{ number_format($loan->loan_amount, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-brand-700">Interest</dt>
                            <dd class="mt-1 font-bold text-brand-900">{{ number_format($loan->interest_rate, 2) }}%</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-brand-700">Loan term</dt>
                            <dd class="mt-1 font-bold text-brand-900">{{ $loan->loan_term }} months</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-brand-700">Total to pay</dt>
                            <dd class="mt-1 font-bold text-brand-900">₱{{ number_format($total, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-brand-700">Monthly payment</dt>
                            <dd class="mt-1 font-bold text-brand-900">₱{{ number_format($total / $loan->loan_term, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-brand-700">Total paid</dt>
                            <dd class="mt-1 font-semibold text-brand-700">₱{{ number_format($totalPaid, 2) }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- payments on this loan --}}
                <section class="overflow-hidden rounded-2xl border border-brand-100 bg-white">
                    <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-brand-900">Payment History</h2>
                            <p class="text-sm text-brand-700">{{ $payments->count() }} {{ Str::plural('payment', $payments->count()) }} on this loan</p>
                        </div>
                    </div>

                    <div class="relative overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                                <tr>
                                    <th class="w-px px-6 py-3">ID</th>
                                    <th class="px-6 py-3">Amount Paid</th>
                                    <th class="px-6 py-3">Payment Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($payments as $payment)
                                    <tr class="even:bg-gray-50 hover:bg-brand-50">
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $payment->payment_id }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-700">₱{{ number_format($payment->payment_amount, 2) }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($payment->payment_date)) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-10 text-center text-gray-500">No payments on this loan yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- loan summary --}}
            <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
                <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

                <div class="relative">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-semibold text-gold-400">Loan Summary</p>
                        <x-loan-status :status="$loan->status" />
                    </div>

                    <p class="mt-2 text-lg font-bold">{{ $member->first_name }} {{ $member->last_name }}</p>
                    <p class="text-sm text-brand-200">Loan #{{ $loan->loan_id }} · {{ $loan->loan_type_name }}</p>

                    {{-- total to pay or balance left --}}
                    @if ($loan->status == 'pending' || $loan->status == 'rejected')
                        <div class="mt-5 border-t border-brand-700 pt-4">
                            <p class="text-sm text-brand-200">Total to pay</p>
                            <p class="text-3xl font-bold">₱{{ number_format($total, 2) }}</p>
                        </div>
                    @else
                        <div class="mt-5 border-t border-brand-700 pt-4">
                            <p class="text-sm text-brand-200">Balance</p>
                            <p class="text-3xl font-bold">₱{{ number_format($loan->outstanding_balance, 2) }}</p>
                        </div>

                        <div class="mt-5">
                            <div class="flex justify-between text-xs text-brand-200">
                                <span>Paid off so far</span>
                                <span class="font-semibold text-white">{{ $paidPercent }}%</span>
                            </div>
                            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-brand-800">
                                <div class="h-full rounded-full bg-gold-400" x-data x-bind:style="'width: {{ min($paidPercent, 100) }}%'"></div>
                            </div>
                            <p class="mt-1.5 text-xs text-brand-300">Paid ₱{{ number_format($totalPaid, 2) }} of ₱{{ number_format($total, 2) }}</p>
                        </div>

                        {{-- next payment from the schedule --}}
                        @if ($overdueAmount > 0)
                            <div class="mt-5 rounded-lg bg-red-500/20 px-3 py-2">
                                <p class="text-xs text-red-100">Overdue</p>
                                <p class="text-sm font-semibold">₱{{ number_format($overdueAmount, 2) }} from past due dates</p>
                            </div>
                        @elseif ($nextDue)
                            <div class="mt-5 rounded-lg bg-brand-800 px-3 py-2">
                                <p class="text-xs text-brand-200">Next payment due</p>
                                <p class="text-sm font-semibold">
                                    ₱{{ number_format($nextDue['amount_left'], 2) }} on {{ date('M j, Y', strtotime($nextDue['due_date'])) }}
                                </p>
                            </div>
                        @endif
                    @endif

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
                    @elseif ($loan->status == 'pending')
                        <p class="mt-4 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">Waiting for approval.</p>
                    @elseif ($loan->date_disbursed == null)
                        <p class="mt-4 rounded-lg bg-brand-800 px-3 py-2 text-sm text-brand-100">Approved. You can pay once the money is released.</p>
                    @endif

                    {{-- pay form, only for loans that can be paid --}}
                    @if ($loan->canReceivePayment())
                        <form method="POST" action="{{ route('member.loans.payments.store', $loan->loan_id) }}" class="mt-5 border-t border-brand-700 pt-4" novalidate>
                            @csrf
                            <label for="payment_amount" class="text-sm text-brand-200">Make a payment</label>
                            <div class="mt-1.5 flex gap-2">
                                <input id="payment_amount" name="payment_amount" type="number" step="0.01" min="0.01" max="{{ $loan->outstanding_balance }}"
                                       value="{{ old('payment_amount', $loan->outstanding_balance) }}" required
                                       class="block w-full rounded-lg border-0 bg-white text-gray-900 shadow-sm focus:ring-2 focus:ring-gold-400">
                                <button type="submit"
                                        class="shrink-0 rounded-lg bg-gold-400 px-5 py-2 text-sm font-semibold text-brand-900 hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-gold-300 focus:ring-offset-2 focus:ring-offset-brand-900">
                                    Pay
                                </button>
                            </div>
                            @error('payment_amount')
                                <p class="mt-1.5 text-sm text-red-300">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif
                </div>
            </aside>
        </div>

        {{-- amortization schedule --}}
        <section class="overflow-hidden rounded-2xl border border-brand-100 bg-white">
            <div class="flex flex-col gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gold-400 text-brand-900" aria-hidden="true">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-brand-900">Payment Schedule</h2>
                        @if ($loan->date_disbursed)
                            <p class="text-sm text-brand-700">{{ $loan->loan_term }} monthly payments, starting one month after the money was released on {{ date('M j, Y', strtotime($loan->date_disbursed)) }}</p>
                        @else
                            <p class="text-sm text-brand-700">{{ $loan->loan_term }} monthly payments. Due dates will appear once the money is released.</p>
                        @endif
                    </div>
                </div>

                {{-- color key for the table --}}
                <div class="flex shrink-0 gap-4 text-xs font-semibold">
                    <span class="flex items-center gap-1.5 text-brand-700"><span class="size-2.5 rounded-full bg-brand-600"></span> Principal</span>
                    <span class="flex items-center gap-1.5 text-amber-700"><span class="size-2.5 rounded-full bg-gold-400"></span> Interest</span>
                </div>
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <th class="w-px px-6 py-3">Month</th>
                            <th class="px-6 py-3">Due Date</th>
                            <th class="px-6 py-3 text-right">Payment</th>
                            <th class="px-6 py-3 text-right">Principal</th>
                            <th class="px-6 py-3 text-right">Interest</th>
                            <th class="px-6 py-3 text-right">Balance After</th>
                            @if ($loan->date_disbursed)
                                <th class="px-6 py-3">Status</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($schedule as $row)
                            <tr class="even:bg-brand-50/40 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3">
                                    <span class="inline-flex size-7 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">{{ $row['month'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-700">
                                    {{ $row['due_date'] ? date('M j, Y', strtotime($row['due_date'])) : 'Month '.$row['month'] }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-right font-bold text-brand-900">₱{{ number_format($row['payment'], 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right font-medium text-brand-600">₱{{ number_format($row['principal'], 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right font-medium text-amber-700">₱{{ number_format($row['interest'], 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right text-gray-500">₱{{ number_format($row['balance'], 2) }}</td>
                                @if ($loan->date_disbursed)
                                    <td class="whitespace-nowrap px-6 py-3">
                                        @if ($row['status'] == 'paid')
                                            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Paid</span>
                                        @elseif ($row['status'] == 'partly paid')
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">₱{{ number_format($row['amount_left'], 2) }} left</span>
                                        @elseif ($row['status'] == 'overdue')
                                            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Overdue</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">Upcoming</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-brand-200 bg-brand-50 font-bold">
                        <tr>
                            <td colspan="2" class="px-6 py-3 text-brand-900">Total</td>
                            <td class="whitespace-nowrap px-6 py-3 text-right text-brand-900">₱{{ number_format($total, 2) }}</td>
                            <td class="whitespace-nowrap px-6 py-3 text-right text-brand-700">₱{{ number_format($loan->loan_amount, 2) }}</td>
                            <td class="whitespace-nowrap px-6 py-3 text-right text-amber-700">₱{{ number_format($total - $loan->loan_amount, 2) }}</td>
                            <td colspan="{{ $loan->date_disbursed ? 2 : 1 }}"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>
@endsection
