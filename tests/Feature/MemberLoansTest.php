<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;

test('the loan form lists the loan types', function () {
    $member = Member::factory()->create();
    LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);

    $this->actingAs(User::find($member->user_id))
        ->get('/member/loans/apply')
        ->assertOk()
        ->assertSee(['Loan Form', 'Tuition Fee Loan', 'Submit Application']);
});

test('a member can apply for a loan and it is saved as pending', function () {
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs(User::find($member->user_id))
        ->post('/member/loans', ['loan_type_id' => $loanType->loan_type_id, 'loan_amount' => '20000', 'loan_term' => 12])
        ->assertRedirect(route('member.loans.index'))
        ->assertSessionHas('status');

    $loan = Loan::sole();

    expect($loan->borrower_id)->toBe($member->member_id)
        ->and($loan->status)->toBe('pending')
        ->and((float) $loan->interest_rate)->toBe(Loan::DEFAULT_INTEREST_RATE)
        ->and((float) $loan->outstanding_balance)->toBe(21000.0)
        ->and(date('Y-m-d', strtotime($loan->date_applied)) == today()->toDateString())->toBeTrue();

    expect(Log::where('action', "Applied for loan #{$loan->loan_id}")->exists())->toBeTrue();
});

test('the loan application is validated', function (array $input, string $field) {
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs(User::find($member->user_id))
        ->post('/member/loans', array_merge(['loan_type_id' => $loanType->loan_type_id, 'loan_amount' => '20000', 'loan_term' => 12], $input))
        ->assertSessionHasErrors($field);

    expect(Loan::count())->toBe(0);
})->with([
    'missing loan type' => [['loan_type_id' => null], 'loan_type_id'],
    'unknown loan type' => [['loan_type_id' => 999], 'loan_type_id'],
    'amount too small' => [['loan_amount' => '500'], 'loan_amount'],
    'amount too large' => [['loan_amount' => '2000000'], 'loan_amount'],
    'term not offered' => [['loan_term' => 7], 'loan_term'],
]);

test('a member without a member profile cannot apply', function () {
    $user = User::factory()->create(['role' => 'member']);
    $loanType = LoanType::factory()->create();

    $this->actingAs($user)->get('/member/loans/apply')->assertOk()->assertSee('Your member profile is not set up yet');

    $this->actingAs($user)
        ->post('/member/loans', ['loan_type_id' => $loanType->loan_type_id, 'loan_amount' => '20000', 'loan_term' => 12])
        ->assertForbidden();
});

test('my loans shows only the member\'s own loans with their status', function () {
    $member = Member::factory()->create();
    Loan::factory()->state(['borrower_id' => $member->member_id])->create(['loan_amount' => 11111]);
    Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create(['loan_amount' => 22222]);
    Loan::factory()->paid()->state(['borrower_id' => $member->member_id])->create(['loan_amount' => 33333]);
    Loan::factory()->create(['loan_amount' => 44444]);

    $this->actingAs(User::find($member->user_id))
        ->get('/member/loans')
        ->assertOk()
        ->assertSee(['₱11,111.00', '₱22,222.00', '₱33,333.00', 'pending', 'approved', 'paid'])
        ->assertDontSee('₱44,444.00');
});

test('a partial payment lowers the balance and keeps the loan approved', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create(['outstanding_balance' => 10500]);

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '4000', 'receipt' => fakeReceipt()])
        ->assertRedirect(route('member.loans.show', $loan->loan_id));

    $loan->refresh();
    $payment = Payment::sole();

    expect((float) $loan->outstanding_balance)->toBe(6500.0)
        ->and($loan->status)->toBe('approved')
        ->and($payment->loan_id)->toBe($loan->loan_id)
        ->and((float) $payment->payment_amount)->toBe(4000.0)
        ->and(date('Y-m-d', strtotime($payment->payment_date)) == today()->toDateString())->toBeTrue();
});

test('paying the full balance marks the loan as paid', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create(['outstanding_balance' => 10500]);

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '10500', 'receipt' => fakeReceipt()])
        ->assertSessionHas('status', "Loan #{$loan->loan_id} is now fully paid. Thank you!");

    $loan->refresh();

    expect($loan->status)->toBe('paid')
        ->and((float) $loan->outstanding_balance)->toBe(0.0);

    $this->actingAs(User::find($member->user_id))->get('/member/loans')->assertSee('₱10,500.00');
});

test('a member cannot pay more than the balance', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create(['outstanding_balance' => 1000]);

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '1000.01', 'receipt' => fakeReceipt()])
        ->assertSessionHasErrors('payment_amount');

    expect(Payment::count())->toBe(0);
});

test('a member cannot pay a loan that is not approved', function (string $status) {
    $member = Member::factory()->create();
    $loan = Loan::factory()->state(['borrower_id' => $member->member_id])->create(['status' => $status, 'outstanding_balance' => 1000]);

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500', 'receipt' => fakeReceipt()])
        ->assertSessionHasErrors('payment_amount');

    expect(Payment::count())->toBe(0);
})->with(['pending', 'rejected']);

test('a member cannot pay someone else\'s loan', function () {
    $member = Member::factory()->create();
    $otherLoan = Loan::factory()->approved()->create();

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$otherLoan->loan_id}/payments", ['payment_amount' => '500', 'receipt' => fakeReceipt()])
        ->assertForbidden();

    expect(Payment::count())->toBe(0);
});

test('my loans can be filtered by status and loan type', function () {
    $member = Member::factory()->create();
    $tuition = LoanType::factory()->create();
    $pending = Loan::factory()->state(['borrower_id' => $member->member_id, 'loan_type_id' => $tuition->loan_type_id])->create();
    Loan::factory()->paid()->state(['borrower_id' => $member->member_id, 'loan_type_id' => $tuition->loan_type_id])->create();
    Loan::factory()->state(['borrower_id' => $member->member_id])->create();

    $loans = $this->actingAs(User::find($member->user_id))
        ->get("/member/loans?status=pending&loan_type={$tuition->loan_type_id}")
        ->assertOk()
        ->viewData('loans');

    expect($loans->pluck('loan_id')->all())->toBe([$pending->loan_id]);
});

test('a member can open their loan and see its payment history', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create(['loan_amount' => 10000, 'outstanding_balance' => 6500]);
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 4000, 'payment_date' => '2026-11-20']);

    $this->actingAs(User::find($member->user_id))
        ->get("/member/loans/{$loan->loan_id}")
        ->assertOk()
        ->assertSee(['Loan #'.$loan->loan_id, '₱6,500.00', '₱4,000.00', 'Nov 20, 2026', 'Make a payment']);
});

test('the loan form shows the payment schedule preview', function () {
    $member = Member::factory()->create();

    $this->actingAs(User::find($member->user_id))
        ->get('/member/loans/apply')
        ->assertOk()
        ->assertSee(['Payment Schedule Preview', 'Est. Due Date', 'Balance After']);
});

test('the payment schedule splits the total into equal monthly payments', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->state(['borrower_id' => $member->member_id])->create(['loan_amount' => 10000, 'loan_term' => 12]);

    $response = $this->actingAs(User::find($member->user_id))
        ->get("/member/loans/{$loan->loan_id}")
        ->assertOk()
        ->assertSee(['Payment Schedule', 'Due dates will appear once the money is released.']);

    $schedule = $response->viewData('schedule');
    $first = $schedule[0];
    $last = $schedule[11];

    expect(count($schedule))->toBe(12)
        ->and($first['payment'])->toBe(875.0)
        ->and($first['principal'])->toBe(833.33)
        ->and($first['interest'])->toBe(41.67)
        ->and($first['balance'])->toBe(9625.0)
        ->and($first['due_date'])->toBeNull()
        ->and($first['status'])->toBeNull()
        // the last month absorbs the rounding so the totals match exactly
        ->and($last['principal'])->toBe(833.37)
        ->and($last['interest'])->toBe(41.63)
        ->and($last['balance'])->toBe(0.0)
        ->and(round(array_sum(array_column($schedule, 'payment')), 2))->toBe(10500.0)
        ->and(round(array_sum(array_column($schedule, 'principal')), 2))->toBe(10000.0);
});

test('the payment schedule marks months as paid, overdue or upcoming', function () {
    $member = Member::factory()->create();
    $disbursed = today()->subMonthsNoOverflow(3)->subDay()->toDateString();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])
        ->create(['loan_amount' => 10000, 'loan_term' => 12, 'date_disbursed' => $disbursed, 'outstanding_balance' => 9225]);
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 1275]);

    $response = $this->actingAs(User::find($member->user_id))
        ->get("/member/loans/{$loan->loan_id}")
        ->assertOk();

    $schedule = $response->viewData('schedule');

    // 1,275 paid covers month 1 (875) and 400 of month 2, which is already late
    expect($schedule[0]['status'])->toBe('paid')
        ->and($schedule[1]['status'])->toBe('overdue')
        ->and($schedule[1]['amount_left'])->toBe(475.0)
        ->and($schedule[2]['status'])->toBe('overdue')
        ->and($schedule[3]['status'])->toBe('upcoming')
        ->and($schedule[0]['due_date'])->toBe(Carbon\Carbon::parse($disbursed)->addMonthsNoOverflow(1)->toDateString())
        // 3 months are past due (2,625) minus 1,275 paid
        ->and($response->viewData('overdueAmount'))->toBe(1350.0)
        ->and($response->viewData('nextDue')['month'])->toBe(2);

    $response->assertSee(['₱475.00 left', 'Overdue', '₱1,350.00 from past due dates']);
});

test('every month is marked paid on a fully paid loan', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->paid()->state(['borrower_id' => $member->member_id])->create(['loan_term' => 6]);

    $response = $this->actingAs(User::find($member->user_id))->get("/member/loans/{$loan->loan_id}")->assertOk();

    expect(array_unique(array_column($response->viewData('schedule'), 'status')))->toBe(['paid'])
        ->and($response->viewData('nextDue'))->toBeNull()
        ->and($response->viewData('overdueAmount'))->toBe(0);
});

test('a member cannot open someone else\'s loan', function () {
    $member = Member::factory()->create();
    $otherLoan = Loan::factory()->create();

    $this->actingAs(User::find($member->user_id))->get("/member/loans/{$otherLoan->loan_id}")->assertForbidden();
});

test('a member paying a fully paid loan is told it cannot be paid', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->paid()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500', 'receipt' => fakeReceipt()])
        ->assertSessionHasErrors(['payment_amount' => 'This loan cannot be paid right now.']);

    expect(Payment::count())->toBe(0);
});

test('a month that is partly paid but not yet due is marked partly paid', function () {
    $member = Member::factory()->create();
    $disbursed = today()->subDays(10)->toDateString();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])
        ->create(['loan_amount' => 10000, 'loan_term' => 12, 'date_disbursed' => $disbursed, 'outstanding_balance' => 10100]);
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 400]);

    $response = $this->actingAs(User::find($member->user_id))->get("/member/loans/{$loan->loan_id}")->assertOk();

    $schedule = $response->viewData('schedule');

    expect($schedule[0]['status'])->toBe('partly paid')
        ->and($schedule[0]['amount_left'])->toBe(475.0)
        ->and($schedule[1]['status'])->toBe('upcoming');
});
