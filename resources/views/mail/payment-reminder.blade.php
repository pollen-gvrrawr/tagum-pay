<x-mail::message>
# Good day, {{ $borrower->first_name }}!

@if ($type == 'overdue')
Your payment for your **{{ $borrower->loan_type_name }}** is **overdue**. Please pay as soon as you can.

<x-mail::panel>
**Overdue amount:** ₱{{ number_format($overdueAmount, 2) }}<br>
**Missed due date:** {{ date('M j, Y', strtotime($nextDue['due_date'])) }} (month {{ $nextDue['month'] }} of {{ $loan->loan_term }})<br>
**Remaining balance:** ₱{{ number_format($loan->outstanding_balance, 2) }}
</x-mail::panel>

If you already paid, you can ignore this email.
@else
This is a friendly reminder that your next payment for your **{{ $borrower->loan_type_name }}** is due soon.

<x-mail::panel>
**Amount due:** ₱{{ number_format($nextDue['amount_left'], 2) }}<br>
**Due date:** {{ date('M j, Y', strtotime($nextDue['due_date'])) }} (month {{ $nextDue['month'] }} of {{ $loan->loan_term }})<br>
**Remaining balance:** ₱{{ number_format($loan->outstanding_balance, 2) }}
</x-mail::panel>

Paying on time keeps your loan in good standing.
@endif

<x-mail::button :url="route('member.loans.show', $loan->loan_id)">
Pay Now
</x-mail::button>

Thank you,<br>
{{ config('app.name') }}

<x-slot:subcopy>
Button not working? Copy and paste this link into your browser: <span class="break-all">[{{ route('member.loans.show', $loan->loan_id) }}]({{ route('member.loans.show', $loan->loan_id) }})</span>
</x-slot:subcopy>
</x-mail::message>
