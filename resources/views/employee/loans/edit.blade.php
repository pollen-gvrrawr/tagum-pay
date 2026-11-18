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
