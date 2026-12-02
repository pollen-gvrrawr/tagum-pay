@extends('layouts.member')

@section('title', 'My Loans')

@php($hasFilters = request('loan_type') || request('status') || request('period'))

@section('content')
    <div class="space-y-6">
        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        @if (! $member)
            <div class="rounded-2xl border border-gold-300 bg-white p-6">
                <h2 class="text-base font-semibold text-gray-900">Your member profile is not set up yet</h2>
                <p class="mt-1 text-sm text-gray-600">Please ask an employee at the cooperative to set it up so you can apply for loans.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white">
                {{-- title, count, and filters --}}
                <div class="space-y-4 border-b border-brand-100 bg-brand-50 px-6 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-brand-900">My Loans</h2>
                                <p class="text-sm text-brand-700">
                                    {{ number_format($loans->total()) }} {{ Str::plural('loan', $loans->total()) }}{{ $hasFilters ? ($loans->total() == 1 ? ' matches' : ' match').' these filters' : ' in total' }}
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('member.loans.create') }}"
                           class="shrink-0 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            + Apply for a Loan
                        </a>
                    </div>

                    <x-table-filters :loan-types="$loanTypes" date-label="Date applied" range-label="loans applied" :period-range="$periodRange" />
                </div>

                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <x-sortable-header column="loan_id" :sort="$sort" :direction="$direction" class="w-px">ID</x-sortable-header>
                                <x-sortable-header column="loan_type" :sort="$sort" :direction="$direction" class="w-[24%]">Loan Type</x-sortable-header>
                                <x-sortable-header column="loan_amount" :sort="$sort" :direction="$direction" class="w-[18%]">Amount</x-sortable-header>
                                <x-sortable-header column="outstanding_balance" :sort="$sort" :direction="$direction" class="w-[14%]">Balance</x-sortable-header>
                                <x-sortable-header column="date_applied" :sort="$sort" :direction="$direction" class="w-[16%]">Date Applied</x-sortable-header>
                                <x-sortable-header column="status" :sort="$sort" :direction="$direction" class="w-[14%]">Status</x-sortable-header>
                                <th class="w-px px-6 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($loans as $loan)
                                <tr class="even:bg-brand-50/40 hover:bg-brand-50">
                                    <td class="whitespace-nowrap px-6 py-3">
                                        <span class="inline-flex min-w-7 items-center justify-center rounded-full bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-800">{{ $loan->loan_id }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-900">{{ $loan->loan_type_name }}</td>
                                    <td class="whitespace-nowrap px-6 py-3">
                                        <p class="font-medium text-gray-900">₱{{ number_format($loan->loan_amount, 2) }}</p>
                                        <p class="text-xs text-gray-500">{{ number_format($loan->interest_rate, 2) }}% · {{ $loan->loan_term }} months</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3 font-bold {{ $loan->outstanding_balance > 0 ? 'text-brand-900' : 'text-gray-400' }}">₱{{ number_format($loan->outstanding_balance, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-3">
                                        <p class="font-medium text-gray-700">{{ date('M j, Y', strtotime($loan->date_applied)) }}</p>
                                        @if ($loan->date_approved)
                                            <p class="text-xs text-gray-500">Approved {{ date('M j, Y', strtotime($loan->date_approved)) }}</p>
                                        @endif
                                        @if ($loan->date_disbursed)
                                            <p class="text-xs text-gray-500">Disbursed {{ date('M j, Y', strtotime($loan->date_disbursed)) }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3"><x-loan-status :status="$loan->status" /></td>
                                    <td class="whitespace-nowrap px-6 py-3">
                                        {{-- loan details and payments --}}
                                        <a href="{{ route('member.loans.show', $loan->loan_id) }}" title="View"
                                           class="inline-block rounded-lg p-2 text-gray-500 hover:bg-brand-100 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                            <span class="sr-only">View loan {{ $loan->loan_id }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                        {{ $hasFilters ? 'No loans match these filters.' : 'You have not applied for any loans yet.' }}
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

            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white">
                <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gold-400 text-brand-900" aria-hidden="true">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-brand-900">Payment History</h2>
                        <p class="text-sm text-brand-700">{{ number_format($payments->total()) }} {{ Str::plural('payment', $payments->total()) }} in total</p>
                    </div>
                </div>

                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <th class="w-px px-6 py-3">ID</th>
                                <th class="px-6 py-3">Loan</th>
                                <th class="px-6 py-3">Amount Paid</th>
                                <th class="px-6 py-3">Payment Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($payments as $payment)
                                <tr class="even:bg-brand-50/40 hover:bg-brand-50">
                                    <td class="whitespace-nowrap px-6 py-3">
                                        <span class="inline-flex min-w-7 items-center justify-center rounded-full bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-800">{{ $payment->payment_id }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3">
                                        <a href="{{ route('member.loans.show', $payment->loan_id) }}" class="font-semibold text-brand-800 hover:text-brand-600 hover:underline">Loan #{{ $payment->loan_id }}</a>
                                        <p class="text-xs text-brand-600">{{ $payment->loan_type_name }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3 font-bold text-brand-700">₱{{ number_format($payment->payment_amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-700">{{ date('M j, Y', strtotime($payment->payment_date)) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-gray-500">No payments yet.</td>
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
        @endif
    </div>

    {{-- success popup, e.g. after applying for a loan --}}
    @if (session('status'))
        <script>
            // wait for the page to load, SweetAlert is added at the bottom of the layout
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    position: "center",
                    icon: "success",
                    title: "Application Sent!",
                    text: @js(session('status')),
                    confirmButtonText: "OK",
                    confirmButtonColor: "#156446"
                });
            });
        </script>
    @endif
@endsection
