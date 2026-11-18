@extends('layouts.employee')

@section('title', 'Loans')

@section('content')
    <div class="space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Total Amount Lent</p>
                <p class="mt-2 text-3xl font-bold text-brand-700">₱{{ number_format($totalLent, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">Across {{ number_format($lentLoanCount) }} approved and paid {{ Str::plural('loan', $lentLoanCount) }}</p>
            </div>

            <div class="rounded-2xl border border-gold-300 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Pending Applications</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($pendingCount) }}</p>
                <p class="mt-1 text-xs text-gray-500">₱{{ number_format($pendingAmount, 2) }} requested, waiting for approval</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Active Loans</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($activeCount) }}</p>
                <p class="mt-1 text-xs text-gray-500">₱{{ number_format($activeBalance, 2) }} still owed</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <p class="text-sm font-medium text-gray-500">Fully Paid</p>
                <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($paidCount) }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ Str::plural('Loan', $paidCount) }} paid off completely</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            {{-- table title, how many loans match, and the filters --}}
            <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 xl:flex-row xl:items-start xl:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">All Loans</h2>
                    <p class="mt-0.5 text-sm text-gray-500">
                        {{ number_format($loans->total()) }} {{ Str::plural('loan', $loans->total()) }}{{ (request('loan_type') || request('status') || request('period')) ? ' match these filters' : ' in total' }}
                    </p>
                </div>

                <x-table-filters :loan-types="$loanTypes" date-label="Date applied" range-label="loans applied" :period-range="$periodRange" />
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <x-sortable-header column="loan_id" :sort="$sort" :direction="$direction">Loan ID</x-sortable-header>
                            <x-sortable-header column="borrower" :sort="$sort" :direction="$direction">Borrower</x-sortable-header>
                            <x-sortable-header column="loan_type" :sort="$sort" :direction="$direction">Loan Type</x-sortable-header>
                            <x-sortable-header column="loan_amount" :sort="$sort" :direction="$direction">Amount</x-sortable-header>
                            <x-sortable-header column="interest_rate" :sort="$sort" :direction="$direction">Interest</x-sortable-header>
                            <x-sortable-header column="loan_term" :sort="$sort" :direction="$direction">Term</x-sortable-header>
                            <x-sortable-header column="outstanding_balance" :sort="$sort" :direction="$direction">Balance</x-sortable-header>
                            <x-sortable-header column="date_applied" :sort="$sort" :direction="$direction">Date Applied</x-sortable-header>
                            <x-sortable-header column="date_approved" :sort="$sort" :direction="$direction">Date Approved</x-sortable-header>
                            <x-sortable-header column="status" :sort="$sort" :direction="$direction">Status</x-sortable-header>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($loans as $loan)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->loan_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">
                                    {{ $loan->borrower_first_name }} {{ $loan->borrower_middle_name }} {{ $loan->borrower_last_name }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $loan->loan_type_name }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">₱{{ number_format($loan->loan_amount, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ number_format($loan->interest_rate, 2) }}%</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $loan->loan_term }} months</td>
                                <td class="whitespace-nowrap px-6 py-3 font-semibold text-gray-900">₱{{ number_format($loan->outstanding_balance, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($loan->date_applied)) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->date_approved ? date('M j, Y', strtotime($loan->date_approved)) : '-' }}</td>
                                <td class="whitespace-nowrap px-6 py-3"><x-loan-status :status="$loan->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-10 text-center text-gray-500">
                                    {{ (request('loan_type') || request('status') || request('period')) ? 'No loans match these filters.' : 'No loans found.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($loans->hasPages())
                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $loans->links('elements.pagination') }}
                </div>
            @endif
        </div>
    </div>
@endsection
