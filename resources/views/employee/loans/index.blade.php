@extends('layouts.employee')

@php($routePrefix = 'employee.loans')

@section('title', 'Loans')

@php($hasFilters = request('search') || request('loan_type') || request('status') || request('period'))

@section('content')
    <div class="space-y-4">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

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
            {{-- title, count, and filters --}}
            <div class="space-y-4 border-b border-gray-200 px-6 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">All Loans</h2>
                        <p class="mt-0.5 text-sm text-gray-500">
                            {{ number_format($loans->total()) }} {{ Str::plural('loan', $loans->total()) }}{{ $hasFilters ? ($loans->total() == 1 ? ' matches' : ' match').' these filters' : ' in total' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:shrink-0 sm:justify-end">
                        <a href="{{ route($routePrefix.'.archived') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            View Archive
                        </a>
                        <a href="{{ route($routePrefix.'.create') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            + Add Loan
                        </a>
                    </div>
                </div>

                <x-table-filters :loan-types="$loanTypes" date-label="Date applied" range-label="loans applied" :period-range="$periodRange" :search="true" />
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <x-sortable-header column="loan_id" :sort="$sort" :direction="$direction" class="w-px">ID</x-sortable-header>
                            <x-sortable-header column="borrower" :sort="$sort" :direction="$direction" class="w-[26%]">Borrower</x-sortable-header>
                            <x-sortable-header column="loan_amount" :sort="$sort" :direction="$direction" class="w-[16%]">Amount</x-sortable-header>
                            <x-sortable-header column="outstanding_balance" :sort="$sort" :direction="$direction" class="w-[14%]">Balance</x-sortable-header>
                            <x-sortable-header column="date_applied" :sort="$sort" :direction="$direction" class="w-[16%]">Date Applied</x-sortable-header>
                            <x-sortable-header column="status" :sort="$sort" :direction="$direction" class="w-[14%]">Status</x-sortable-header>
                            <th class="w-px px-6 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($loans as $loan)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->loan_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="font-medium text-gray-900">{{ $loan->borrower_first_name }} {{ $loan->borrower_middle_name }} {{ $loan->borrower_last_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $loan->loan_type_name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="text-gray-900">₱{{ number_format($loan->loan_amount, 2) }}</p>
                                    <p class="text-xs text-gray-500">{{ number_format($loan->interest_rate, 2) }}% · {{ $loan->loan_term }} months</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-700">₱{{ number_format($loan->outstanding_balance, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="text-gray-700">{{ date('M j, Y', strtotime($loan->date_applied)) }}</p>
                                    @if ($loan->date_approved)
                                        <p class="text-xs text-gray-500">Approved {{ date('M j, Y', strtotime($loan->date_approved)) }}</p>
                                    @endif
                                    @if ($loan->date_disbursed)
                                        <p class="text-xs text-gray-500">Disbursed {{ date('M j, Y', strtotime($loan->date_disbursed)) }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3"><x-loan-status :status="$loan->status" /></td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        {{-- edit or view loan --}}
                                        <a href="{{ route($routePrefix.'.edit', $loan->loan_id) }}" title="{{ $loan->status == 'pending' ? 'Edit' : 'View' }}"
                                           class="rounded-lg p-2 text-gray-500 hover:bg-brand-100 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                            <span class="sr-only">Open loan {{ $loan->loan_id }}</span>
                                        </a>

                                        {{-- only pending or rejected loans can be deleted --}}
                                        @if ($loan->status == 'pending' || $loan->status == 'rejected')
                                            <form method="POST" action="{{ route($routePrefix.'.destroy', $loan->loan_id) }}"
                                                  data-confirm="Delete loan #{{ $loan->loan_id }}?"
                                                  data-confirm-text="₱{{ number_format($loan->loan_amount, 2) }} {{ $loan->loan_type_name }} for {{ $loan->borrower_first_name }} {{ $loan->borrower_last_name }}. It will be moved to the archive, where it can be restored."
                                                  data-confirm-button="Yes, delete"
                                                  data-confirm-type="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete"
                                                        class="rounded-lg p-2 text-gray-500 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                    <span class="sr-only">Delete loan {{ $loan->loan_id }}</span>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" disabled title="Approved and paid loans cannot be deleted"
                                                    class="cursor-not-allowed rounded-lg p-2 text-gray-300">
                                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                <span class="sr-only">Loan {{ $loan->loan_id }} cannot be deleted</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                    {{ $hasFilters ? 'No loans match these filters.' : 'No loans found.' }}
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
