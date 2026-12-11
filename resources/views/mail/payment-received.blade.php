<x-mail::message>
# Good day, {{ $borrower->first_name }}!

@if ($loan->status == 'paid')
Congratulations! We received your final payment and your **{{ $borrower->loan_type_name }}** is now **fully paid**.
@else
We received your payment for your **{{ $borrower->loan_type_name }}**.
@endif

<x-mail::panel>
**Amount paid:** ₱{{ number_format($payment->payment_amount, 2) }}<br>
**Payment date:** {{ date('M j, Y', strtotime($payment->payment_date)) }}<br>
**Remaining balance:** ₱{{ number_format($loan->outstanding_balance, 2) }}
</x-mail::panel>

@if ($loan->status == 'paid')
Thank you for paying your loan in full.
@else
You can see your updated payment schedule on your loan page.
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
