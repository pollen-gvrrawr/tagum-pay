@props(['loan', 'schedule', 'total'])

{{-- amortization schedule, used on the member loan page and the staff loan page --}}
<section class="overflow-hidden rounded-2xl border border-brand-100 bg-white">
    <div class="flex flex-col gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gold-400 text-brand-900" aria-hidden="true">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-brand-900">Payment Schedule</h2>
                @if ($loan->date_disbursed)
                    <p class="text-sm text-brand-700">{{ $loan->loan_term }} monthly payments, starting one month after the money was released on {{ date('M j, Y', strtotime($loan->date_disbursed)) }}</p>
                @else
                    <p class="text-sm text-brand-700">{{ $loan->loan_term }} monthly payments. Due dates will appear once the money is released.</p>
                @endif
            </div>
        </div>

        {{-- color key for the table --}}
        <div class="flex shrink-0 gap-4 text-xs font-semibold">
            <span class="flex items-center gap-1.5 text-brand-700"><span class="size-2.5 rounded-full bg-brand-600"></span> Principal</span>
            <span class="flex items-center gap-1.5 text-amber-700"><span class="size-2.5 rounded-full bg-gold-400"></span> Interest</span>
        </div>
    </div>

    <div class="relative overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-800 text-xs font-semibold uppercase tracking-wider text-white">
                <tr>
                    <th class="w-px px-6 py-3">Month</th>
                    <th class="px-6 py-3">Due Date</th>
                    <th class="px-6 py-3 text-right">Payment</th>
                    <th class="px-6 py-3 text-right">Principal</th>
                    <th class="px-6 py-3 text-right">Interest</th>
                    <th class="px-6 py-3 text-right">Balance After</th>
                    @if ($loan->date_disbursed)
                        <th class="px-6 py-3">Status</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($schedule as $row)
                    <tr class="even:bg-brand-50/40 hover:bg-brand-50">
                        <td class="whitespace-nowrap px-6 py-3">
                            <span class="inline-flex size-7 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">{{ $row['month'] }}</span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-3 font-medium text-gray-700">
                            {{ $row['due_date'] ? date('M j, Y', strtotime($row['due_date'])) : 'Month '.$row['month'] }}
                        </td>
                        <td class="whitespace-nowrap px-6 py-3 text-right font-bold text-brand-900">₱{{ number_format($row['payment'], 2) }}</td>
                        <td class="whitespace-nowrap px-6 py-3 text-right font-medium text-brand-600">₱{{ number_format($row['principal'], 2) }}</td>
                        <td class="whitespace-nowrap px-6 py-3 text-right font-medium text-amber-700">₱{{ number_format($row['interest'], 2) }}</td>
                        <td class="whitespace-nowrap px-6 py-3 text-right text-gray-500">₱{{ number_format($row['balance'], 2) }}</td>
                        @if ($loan->date_disbursed)
                            <td class="whitespace-nowrap px-6 py-3">
                                @if ($row['status'] == 'paid')
                                    <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Paid</span>
                                @elseif ($row['status'] == 'partly paid')
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">₱{{ number_format($row['amount_left'], 2) }} left</span>
                                @elseif ($row['status'] == 'overdue')
                                    {{-- a late month that was partly paid also shows what is left --}}
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        Overdue{{ $row['amount_left'] < $row['payment'] ? ' · ₱'.number_format($row['amount_left'], 2).' left' : '' }}
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">Upcoming</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t-2 border-brand-200 bg-brand-50 font-bold">
                <tr>
                    <td colspan="2" class="px-6 py-3 text-brand-900">Total</td>
                    <td class="whitespace-nowrap px-6 py-3 text-right text-brand-900">₱{{ number_format($total, 2) }}</td>
                    <td class="whitespace-nowrap px-6 py-3 text-right text-brand-700">₱{{ number_format($loan->loan_amount, 2) }}</td>
                    <td class="whitespace-nowrap px-6 py-3 text-right text-amber-700">₱{{ number_format($total - $loan->loan_amount, 2) }}</td>
                    <td colspan="{{ $loan->date_disbursed ? 2 : 1 }}"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>
