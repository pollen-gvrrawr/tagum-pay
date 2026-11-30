@extends('layouts.member')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-brand-900 px-6 py-8 text-white sm:px-10">
            <div class="absolute -right-16 -top-16 size-56 rounded-full bg-brand-700/50" aria-hidden="true"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-gold-400">Member account</p>
                    <h2 class="mt-1 text-xl font-bold sm:text-2xl">
                        Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->first_name }}
                    </h2>
                    <p class="mt-2 text-brand-100">Here is how your loans are doing.</p>
                </div>

                @if ($member)
                    <a href="{{ route('member.loans.create') }}"
                       class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-brand-900 shadow-sm hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-gold-400 focus:ring-offset-2 focus:ring-offset-brand-900">
                        Apply for a Loan
                    </a>
                @endif
            </div>
        </section>

        @if (! $member)
            <div class="rounded-2xl border border-gold-300 bg-white p-6">
                <h2 class="text-base font-semibold text-gray-900">Your member profile is not set up yet</h2>
                <p class="mt-1 text-sm text-gray-600">Please ask an employee at the cooperative to set it up so you can apply for loans.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-gold-300 bg-white p-5">
                    <p class="text-sm font-medium text-gray-500">Remaining Balance</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">₱{{ number_format($remainingBalance, 2) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Still owed on your active loans</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5">
                    <p class="text-sm font-medium text-gray-500">Total Paid</p>
                    <p class="mt-2 text-3xl font-bold text-brand-700">₱{{ number_format($totalPaid, 2) }}</p>
                    <p class="mt-1 text-xs text-gray-500">All the payments you have made</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5">
                    <p class="text-sm font-medium text-gray-500">Active Loans</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($activeLoans->count()) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Approved and still being paid</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5">
                    <p class="text-sm font-medium text-gray-500">Awaiting Approval</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($pendingCount) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Loan {{ Str::plural('application', $pendingCount) }} being reviewed</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                {{-- how much of each active loan is paid off --}}
                <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white lg:col-span-3">
                    <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-6 py-4">
                        <h2 class="text-base font-semibold text-gray-900">Active Loans</h2>
                        <a href="{{ route('member.loans.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all loans</a>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse ($activeLoans as $loan)
                            @php
                                $total = App\Models\Loan::totalPayable($loan->loan_amount, $loan->interest_rate);
                                $paidPercent = $total > 0 ? round(($total - $loan->outstanding_balance) / $total * 100) : 0;
                            @endphp
                            <div class="px-6 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-900">{{ $loan->loan_type_name }}</p>
                                        <p class="text-xs text-gray-500">Loan #{{ $loan->loan_id }} · ₱{{ number_format($loan->loan_amount, 2) }} for {{ $loan->loan_term }} months</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-xs text-gray-500">Balance</p>
                                        <p class="font-bold text-gray-900">₱{{ number_format($loan->outstanding_balance, 2) }}</p>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <div class="flex flex-wrap justify-between gap-x-3 text-xs text-gray-500">
                                        <span>{{ $paidPercent }}% paid off</span>
                                        <span>Total to pay: ₱{{ number_format($total, 2) }}</span>
                                    </div>
                                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-full rounded-full bg-brand-600" x-data x-bind:style="'width: {{ min($paidPercent, 100) }}%'"></div>
                                    </div>
                                </div>

                                @if ($loan->canReceivePayment())
                                    <a href="{{ route('member.loans.show', $loan->loan_id) }}"
                                       class="mt-3 inline-block rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                        Pay
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="px-6 py-10 text-center text-sm text-gray-500">You have no active loans right now.</p>
                        @endforelse
                    </div>
                </section>

                {{-- the last 5 payments --}}
                <section class="h-fit overflow-hidden rounded-2xl border border-gray-200 bg-white lg:col-span-2">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h2 class="text-base font-semibold text-gray-900">Recent Payments</h2>
                    </div>

                    <ul class="divide-y divide-gray-100">
                        @forelse ($recentPayments as $payment)
                            <li class="flex items-center justify-between gap-3 px-6 py-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $payment->loan_type_name }}</p>
                                    <p class="text-xs text-gray-500">Loan #{{ $payment->loan_id }} · {{ date('M j, Y', strtotime($payment->payment_date)) }}</p>
                                </div>
                                <p class="whitespace-nowrap font-semibold text-brand-700">₱{{ number_format($payment->payment_amount, 2) }}</p>
                            </li>
                        @empty
                            <li class="px-6 py-10 text-center text-sm text-gray-500">No payments yet.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        @endif
    </div>
@endsection
