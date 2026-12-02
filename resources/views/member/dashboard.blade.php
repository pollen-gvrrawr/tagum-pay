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
                <x-stat-card label="Remaining Balance" :value="'₱'.number_format($remainingBalance, 2)" hint="Still owed on your active loans" color="brand"
                             icon="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />

                <x-stat-card label="Total Paid" :value="'₱'.number_format($totalPaid, 2)" hint="All the payments you have made" color="brand"
                             icon="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />

                <x-stat-card label="Active Loans" :value="number_format($activeLoans->count())" hint="Approved and still being paid" color="brand"
                             icon="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />

                <x-stat-card label="Awaiting Approval" :value="number_format($pendingCount)" :hint="'Loan '.Str::plural('application', $pendingCount).' being reviewed'" color="gold"
                             icon="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                {{-- how much of each active loan is paid off --}}
                <section class="overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-3">
                    <div class="flex items-center justify-between gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                            </span>
                            <h2 class="text-base font-semibold text-brand-900">Active Loans</h2>
                        </div>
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
                                        <p class="font-semibold text-brand-900">{{ $loan->loan_type_name }}</p>
                                        <p class="text-xs text-brand-600">Loan #{{ $loan->loan_id }} · ₱{{ number_format($loan->loan_amount, 2) }} for {{ $loan->loan_term }} months</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-xs text-gray-500">Balance</p>
                                        <p class="font-bold text-brand-900">₱{{ number_format($loan->outstanding_balance, 2) }}</p>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <div class="flex flex-wrap justify-between gap-x-3 text-xs">
                                        <span class="font-semibold text-brand-700">{{ $paidPercent }}% paid off</span>
                                        <span class="text-gray-500">Total to pay: ₱{{ number_format($total, 2) }}</span>
                                    </div>
                                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-brand-100">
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
                <section class="h-fit overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-2">
                    <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gold-400 text-brand-900" aria-hidden="true">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>
                        </span>
                        <h2 class="text-base font-semibold text-brand-900">Recent Payments</h2>
                    </div>

                    <ul class="divide-y divide-gray-100">
                        @forelse ($recentPayments as $payment)
                            <li class="flex items-center justify-between gap-3 px-6 py-3 hover:bg-brand-50/50">
                                <div>
                                    <p class="text-sm font-medium text-brand-900">{{ $payment->loan_type_name }}</p>
                                    <p class="text-xs text-brand-600">Loan #{{ $payment->loan_id }} · {{ date('M j, Y', strtotime($payment->payment_date)) }}</p>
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
