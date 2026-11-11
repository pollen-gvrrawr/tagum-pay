@extends('layouts.employee')

@section('title', 'Payments')

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Total Collected</p>
                <p class="mt-2 text-3xl font-bold text-brand-700">₱{{ number_format($totalCollected, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">From {{ number_format($paymentCount) }} {{ Str::plural('payment', $paymentCount) }}</p>
            </div>

            <div class="rounded-2xl border border-gold-300 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Total Pending Payments</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">₱{{ number_format($pendingPayments, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">Still owed on {{ number_format($loansBeingPaid) }} approved {{ Str::plural('loan', $loansBeingPaid) }}</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Collected This Month</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">₱{{ number_format($collectedThisMonth, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">Payments made in {{ now()->format('F Y') }}</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Awaiting Approval</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">₱{{ number_format($awaitingApprovalAmount, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">Requested in {{ number_format($awaitingApprovalCount) }} pending {{ Str::plural('application', $awaitingApprovalCount) }}</p>
            </div>
        </div>

        <x-table-filters :loan-types="$loanTypes" date-label="Payment date" range-label="payments made" :period-range="$periodRange" />

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <x-sortable-header column="payment_id" :sort="$sort" :direction="$direction">Payment ID</x-sortable-header>
                            <x-sortable-header column="loan_id" :sort="$sort" :direction="$direction">Loan ID</x-sortable-header>
                            <x-sortable-header column="borrower" :sort="$sort" :direction="$direction">Borrower</x-sortable-header>
                            <x-sortable-header column="loan_type" :sort="$sort" :direction="$direction">Loan Type</x-sortable-header>
                            <x-sortable-header column="payment_amount" :sort="$sort" :direction="$direction">Amount Paid</x-sortable-header>
                            <x-sortable-header column="payment_date" :sort="$sort" :direction="$direction">Payment Date</x-sortable-header>
                            <x-sortable-header column="status" :sort="$sort" :direction="$direction">Loan Status</x-sortable-header>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($payments as $payment)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $payment->payment_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $payment->loan_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">
                                    {{ $payment->loan->borrower->first_name }} {{ $payment->loan->borrower->middle_name }} {{ $payment->loan->borrower->last_name }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $payment->loan->loanType->loan_type_name }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-700">₱{{ number_format($payment->payment_amount, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $payment->payment_date->format('M j, Y') }}</td>
                                <td class="whitespace-nowrap px-6 py-3"><x-loan-status :status="$payment->loan->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                    {{ request()->hasAny(['loan_type', 'status', 'period']) ? 'No payments match these filters.' : 'No payments found.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $payments->links('elements.pagination') }}
                </div>
            @endif
        </div>
    </div>
@endsection
