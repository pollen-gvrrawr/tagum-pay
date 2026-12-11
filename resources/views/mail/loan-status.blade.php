<x-mail::message>
# Good day, {{ $borrower->first_name }}!

@if ($type == 'approved')
Good news! Your **{{ $borrower->loan_type_name }}** application was approved.

<x-mail::panel>
**Loan amount:** ₱{{ number_format($loan->loan_amount, 2) }}<br>
**Loan term:** {{ $loan->loan_term }} months<br>
**Total to pay:** ₱{{ number_format($loan->outstanding_balance, 2) }}<br>
**Monthly payment:** ₱{{ number_format($loan->outstanding_balance / $loan->loan_term, 2) }}
</x-mail::panel>

We will email you again once the money is released. Your first payment will be due one month after that.
@elseif ($type == 'rejected')
We're sorry, your **{{ $borrower->loan_type_name }}** application for ₱{{ number_format($loan->loan_amount, 2) }} was not approved.

You can still apply for a new loan from your TagumPay account at any time.
@else
The money for your **{{ $borrower->loan_type_name }}** was released on {{ date('M j, Y', strtotime($loan->date_disbursed)) }}.

<x-mail::panel>
**Amount released:** ₱{{ number_format($loan->loan_amount, 2) }}<br>
**Total to pay:** ₱{{ number_format($loan->outstanding_balance, 2) }}<br>
**First payment due:** {{ date('M j, Y', strtotime($schedule[0]['due_date'])) }}
</x-mail::panel>

Here is your payment schedule:

<x-mail::table>
| Month | Due Date | Payment | Balance After |
|:-----:|:---------|--------:|--------------:|
@foreach ($schedule as $row)
| {{ $row['month'] }} | {{ date('M j, Y', strtotime($row['due_date'])) }} | ₱{{ number_format($row['payment'], 2) }} | ₱{{ number_format($row['balance'], 2) }} |
@endforeach
</x-mail::table>

We will also send you a reminder when a payment is due soon.
@endif

<x-mail::button :url="route('member.loans.show', $loan->loan_id)">
View My Loan
</x-mail::button>

Thank you,<br>
{{ config('app.name') }}

<x-slot:subcopy>
Button not working? Copy and paste this link into your browser: <span class="break-all">[{{ route('member.loans.show', $loan->loan_id) }}]({{ route('member.loans.show', $loan->loan_id) }})</span>
</x-slot:subcopy>
</x-mail::message>
