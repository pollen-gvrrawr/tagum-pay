@extends('layouts.employee')

@php($routePrefix = 'employee')

@section('title', $member->first_name.' '.$member->last_name)

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <x-member-form :member="$member" :accounts="$accounts" :user="$user" :loans="$loans"
                       :total-borrowed="$totalBorrowed" :total-owed="$totalOwed"
                       :action="route($routePrefix.'.members.update', $member)" method="PUT"
                       :cancel-url="route($routePrefix.'.members.index')"
                       submit-label="Save Changes" />

        {{-- member's loans --}}
        <section>
            <h2 class="mb-3 text-base font-semibold text-gray-900">Loans</h2>
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <th class="w-px px-6 py-3">ID</th>
                                <th class="px-6 py-3">Loan Type</th>
                                <th class="px-6 py-3">Amount</th>
                                <th class="px-6 py-3">Balance</th>
                                <th class="px-6 py-3">Date Applied</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="w-px px-6 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($loans as $loan)
                                <tr class="even:bg-gray-50 hover:bg-brand-50">
                                    <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->loan_id }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">{{ $loan->loan_type_name }}</td>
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
                                        <a href="{{ route($routePrefix.'.loans.edit', $loan->loan_id) }}" title="{{ $loan->status == 'pending' ? 'Edit' : 'View' }}"
                                           class="inline-block rounded-lg p-2 text-gray-500 hover:bg-brand-100 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                            <span class="sr-only">Open loan {{ $loan->loan_id }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-gray-500">This member has no loans yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection
