@extends('layouts.employee')

@php($routePrefix = 'employee.loans')

@section('title', ($loan->status == 'pending' ? 'Edit Loan #' : 'Loan #').$loan->loan_id)

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <x-loan-form :loan="$loan" :members="$members" :loan-types="$loanTypes"
                     :term-options="$termOptions" :interest-rate="$interestRate" :total-paid="$totalPaid"
                     :action="route($routePrefix.'.update', $loan->loan_id)" method="PUT"
                     :cancel-url="route($routePrefix.'.index')"
                     submit-label="Save Changes" />

        {{-- payment schedule once the loan is approved --}}
        @if ($loan->status == 'approved' || $loan->status == 'paid')
            @if ($overdueAmount > 0)
                <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">
                    This borrower is behind by ₱{{ number_format($overdueAmount, 2) }} from past due dates.
                </div>
            @endif

            {{-- email reminder: overdue, or starting 3 days before the next due date --}}
            @if ($loan->canReceivePayment())
                @php($canRemind = $overdueAmount > 0 || ($nextDue && $nextDue['due_date'] <= today()->addDays(3)->toDateString()))
                <section class="flex flex-col gap-4 rounded-2xl border border-brand-100 bg-white px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-brand-900">Payment Reminder</h2>
                        @if ($loan->borrower_email == null)
                            <p class="text-sm text-gray-500">This member has no login account, so reminders cannot be emailed.</p>
                        @elseif ($overdueAmount > 0)
                            <p class="text-sm text-gray-500">Email an overdue notice for ₱{{ number_format($overdueAmount, 2) }} to {{ $loan->borrower_email }}.</p>
                        @elseif ($canRemind)
                            <p class="text-sm text-gray-500">Month {{ $nextDue['month'] }} is due on {{ date('M j, Y', strtotime($nextDue['due_date'])) }}. Email a reminder to {{ $loan->borrower_email }}.</p>
                        @elseif ($nextDue)
                            <p class="text-sm text-gray-500">Reminders can be sent starting 3 days before the next due date on {{ date('M j, Y', strtotime($nextDue['due_date'])) }}.</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route($routePrefix.'.remind', $loan->loan_id) }}" class="shrink-0">
                        @csrf
                        <button type="submit" @disabled($loan->borrower_email == null || ! $canRemind)
                                class="inline-flex items-center justify-center rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                            {{ $overdueAmount > 0 ? 'Send Overdue Notice' : 'Send Reminder' }}
                        </button>
                    </form>
                </section>
            @endif

            <x-payment-schedule :loan="$loan" :schedule="$schedule" :total="$total" />
        @endif

        <section>
            <h2 class="mb-3 text-base font-semibold text-gray-900">Payments</h2>
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <th class="px-6 py-3">Payment ID</th>
                                <th class="px-6 py-3">Amount</th>
                                <th class="px-6 py-3">Payment Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($payments as $payment)
                                <tr class="even:bg-gray-50 hover:bg-brand-50">
                                    <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $payment->payment_id }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">₱{{ number_format($payment->payment_amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($payment->payment_date)) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-gray-500">No payments yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection
