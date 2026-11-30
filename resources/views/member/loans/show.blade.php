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
                <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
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
                            <dt class="text-gray-500">Loan amount</dt>
                            <dd class="mt-1 font-semibold text-gray-900">₱{{ number_format($loan->loan_amount, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Interest</dt>
                            <dd class="mt-1 font-semibold text-gray-900">{{ number_format($loan->interest_rate, 2) }}%</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Loan term</dt>
                            <dd class="mt-1 font-semibold text-gray-900">{{ $loan->loan_term }} months</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Total to pay</dt>
                            <dd class="mt-1 font-semibold text-gray-900">₱{{ number_format($total, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Monthly payment</dt>
                            <dd class="mt-1 font-semibold text-gray-900">₱{{ number_format($total / $loan->loan_term, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Total paid</dt>
                            <dd class="mt-1 font-semibold text-brand-700">₱{{ number_format($totalPaid, 2) }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- payments on this loan --}}
                <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h2 class="text-base font-semibold text-gray-900">Payment History</h2>
                        <p class="mt-0.5 text-sm text-gray-500">{{ $payments->count() }} {{ Str::plural('payment', $payments->count()) }} on this loan</p>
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
    </div>
@endsection
