@extends('layouts.employee')

@section('title', 'Payments')

@php($routePrefix = 'employee.payments')
@php($hasFilters = request('search') || request('loan_type') || request('status') || request('period'))

@section('content')
    <div class="space-y-6">
        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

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

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
            <div class="space-y-4 border-b border-gray-200 px-6 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Payment History</h2>
                        <p class="text-sm text-gray-500">{{ number_format($payments->total()) }} {{ Str::plural('payment', $payments->total()) }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:shrink-0 sm:justify-end">
                        <a href="{{ route($routePrefix.'.archived') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            View Archive
                        </a>
                        <a href="{{ route($routePrefix.'.create') }}"
                           class="flex-1 whitespace-nowrap text-center sm:flex-none rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            + Record Payment
                        </a>
                    </div>
                </div>

                <x-table-filters :loan-types="$loanTypes" date-label="Payment date" range-label="payments made" :period-range="$periodRange" :search="true" />
            </div>


            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                        <tr>
                            <x-sortable-header column="payment_id" :sort="$sort" :direction="$direction" class="w-px">ID</x-sortable-header>
                            <x-sortable-header column="borrower" :sort="$sort" :direction="$direction" class="w-[30%]">Borrower</x-sortable-header>
                            <x-sortable-header column="payment_amount" :sort="$sort" :direction="$direction" class="w-[18%]">Amount Paid</x-sortable-header>
                            <x-sortable-header column="payment_date" :sort="$sort" :direction="$direction" class="w-[18%]">Payment Date</x-sortable-header>
                            <x-sortable-header column="status" :sort="$sort" :direction="$direction" class="w-[18%]">Loan Status</x-sortable-header>
                            <th class="px-6 py-3">Receipt</th>
                            <th class="w-px px-6 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($payments as $payment)
                            <tr class="even:bg-gray-50 hover:bg-brand-50">
                                <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $payment->payment_id }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="font-medium text-gray-900">{{ $payment->borrower_first_name }} {{ $payment->borrower_middle_name }} {{ $payment->borrower_last_name }}</p>
                                    <p class="text-xs text-gray-500">Loan #{{ $payment->loan_id }} · {{ $payment->loan_type_name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-700">₱{{ number_format($payment->payment_amount, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <p class="text-gray-700">{{ date('M j, Y', strtotime($payment->payment_date)) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3"><x-loan-status :status="$payment->loan_status" /></td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    @if ($payment->receipt)
                                        {{-- if the file is missing (e.g. Render cleared its disk), say so instead of a broken image --}}
                                        <a href="{{ asset('storage/'.$payment->receipt) }}" target="_blank" rel="noopener" title="View receipt">
                                            <img src="{{ asset('storage/'.$payment->receipt) }}" alt="Receipt for payment {{ $payment->payment_id }}" class="size-10 rounded-lg border border-gray-200 object-cover hover:ring-2 hover:ring-brand-500"
                                                 onerror="this.parentElement.style.display = 'none'; this.parentElement.nextElementSibling.style.display = 'inline';">
                                        </a>
                                        <span style="display: none" class="text-xs text-gray-400">Receipt unavailable</span>
                                    @else
                                        <span class="text-gray-400">None</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route($routePrefix.'.edit', $payment) }}" title="Edit"
                                           class="rounded-lg p-2 text-gray-500 hover:bg-brand-100 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        <form method="POST" action="{{ route($routePrefix.'.destroy', $payment) }}"
                                              data-message="₱{{ number_format($payment->payment_amount, 2) }} paid by {{ $payment->borrower_first_name }} {{ $payment->borrower_last_name }} on {{ date('M j, Y', strtotime($payment->payment_date)) }} will be added back to their {{ $payment->loan_type_name }} balance."
                                              onsubmit="event.preventDefault(); confirmDelete(this);">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete"
                                                    class="rounded-lg p-2 text-gray-500 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                <span class="sr-only">Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                    {{ $hasFilters ? 'No payments match these filters.' : 'No payments found.' }}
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // confirm before deleting
        function confirmDelete(form) {
            Swal.fire({
                icon: "warning",
                title: "Delete this payment?",
                text: form.dataset.message,
                showCancelButton: true,
                confirmButtonText: "Yes, delete it",
                cancelButtonText: "Cancel",
                confirmButtonColor: "#b91c1c",
                cancelButtonColor: "#6b7280"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>

    @if (session('status'))
        <script>
            Swal.fire({
                position: "center",
                icon: "success",
                title: "Success!",
                text: "{{ session('status') }}",
                showConfirmButton: false,
                timer: 2500
            });
        </script>
    @endif
@endsection
