@extends('layouts.member')

@section('title', 'My Loans')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-2xl border border-brand-200 bg-brand-50 px-6 py-4 text-sm font-medium text-brand-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        @if (! $member)
            <div class="rounded-2xl border border-gold-300 bg-white p-6">
                <h2 class="text-base font-semibold text-gray-900">Your member profile is not set up yet</h2>
                <p class="mt-1 text-sm text-gray-600">Please ask an employee at the cooperative to set it up so you can apply for loans.</p>
            </div>
        @else
            <section>
                <div class="mb-3 flex items-center justify-between gap-4">
                    <h2 class="text-base font-semibold text-gray-900">Loans</h2>
                    <a href="{{ route('member.loans.create') }}"
                       class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Apply for a Loan
                    </a>
                </div>

                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="relative overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                                <tr>
                                    <th class="px-6 py-3">Loan ID</th>
                                    <th class="px-6 py-3">Loan Type</th>
                                    <th class="px-6 py-3">Amount</th>
                                    <th class="px-6 py-3">Interest</th>
                                    <th class="px-6 py-3">Term</th>
                                    <th class="px-6 py-3">Total to Pay</th>
                                    <th class="px-6 py-3">Balance</th>
                                    <th class="px-6 py-3">Date Applied</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3">Payment</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($loans as $loan)
                                    <tr class="even:bg-gray-50 hover:bg-brand-50">
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $loan->loan_id }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">{{ $loan->loan_type_name }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-700">₱{{ number_format($loan->loan_amount, 2) }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ number_format($loan->interest_rate, 2) }}%</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $loan->loan_term }} months</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-700">₱{{ number_format(App\Models\Loan::totalPayable((float) $loan->loan_amount, (float) $loan->interest_rate), 2) }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 font-semibold text-gray-900">₱{{ number_format($loan->outstanding_balance, 2) }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($loan->date_applied)) }}</td>
                                        <td class="whitespace-nowrap px-6 py-3">
                                            <x-loan-status :status="$loan->status" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-3">
                                            @if ($loan->canReceivePayment())
                                                <form method="POST" action="{{ route('member.loans.payments.store', $loan) }}" class="flex items-center gap-2" novalidate>
                                                    @csrf
                                                    <label for="payment_amount_{{ $loan->loan_id }}" class="sr-only">Payment amount for loan {{ $loan->loan_id }}</label>
                                                    <x-input id="payment_amount_{{ $loan->loan_id }}" name="payment_amount" type="number" step="0.01" min="0.01"
                                                             max="{{ $loan->outstanding_balance }}" value="{{ $loan->outstanding_balance }}" required
                                                             class="w-32 py-1.5 text-sm" />
                                                    <button type="submit"
                                                            class="rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                                        Pay
                                                    </button>
                                                </form>
                                            @elseif ($loan->status == 'pending')
                                                <span class="text-xs text-gray-500">Waiting for approval</span>
                                            @elseif ($loan->status == 'approved' && $loan->date_disbursed == null)
                                                <span class="text-xs text-gray-500">Approved, waiting for release</span>
                                            @else
                                                <span class="text-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="px-6 py-10 text-center text-gray-500">You have not applied for any loans yet.</td>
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
            </section>

            <section>
                <h2 class="mb-3 text-base font-semibold text-gray-900">Payment History</h2>

                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="relative overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                                <tr>
                                    <th class="px-6 py-3">Payment ID</th>
                                    <th class="px-6 py-3">Loan ID</th>
                                    <th class="px-6 py-3">Loan Type</th>
                                    <th class="px-6 py-3">Amount Paid</th>
                                    <th class="px-6 py-3">Payment Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($payments as $payment)
                                    <tr class="even:bg-gray-50 hover:bg-brand-50">
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $payment->payment_id }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-700">{{ $payment->loan_id }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-900">{{ $payment->loan_type_name }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-700">₱{{ number_format($payment->payment_amount, 2) }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ date('M j, Y', strtotime($payment->payment_date)) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-gray-500">No payments yet.</td>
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
            </section>
        @endif
    </div>
@endsection
