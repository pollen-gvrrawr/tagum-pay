<?php

use App\Mail\LoanStatusMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\PaymentReminderMail;
use App\Models\Loan;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
});

test('approving, rejecting and disbursing a loan emails the member', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create();
    $email = User::find($member->user_id)->email;
    $approved = Loan::factory()->state(['borrower_id' => $member->member_id])->create();
    $rejected = Loan::factory()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs($employee)->post("/employee/loans/{$approved->loan_id}/approve");
    $this->actingAs($employee)->post("/employee/loans/{$rejected->loan_id}/reject");
    $this->actingAs($employee)->post("/employee/loans/{$approved->loan_id}/disburse");

    Mail::assertSent(LoanStatusMail::class, 3);
    Mail::assertSent(LoanStatusMail::class, fn ($mail) => $mail->hasTo($email) && $mail->type == 'approved' && $mail->loan->loan_id == $approved->loan_id);
    Mail::assertSent(LoanStatusMail::class, fn ($mail) => $mail->hasTo($email) && $mail->type == 'rejected' && $mail->loan->loan_id == $rejected->loan_id);
    Mail::assertSent(LoanStatusMail::class, fn ($mail) => $mail->type == 'disbursed'
        && count($mail->schedule) == 12
        && $mail->schedule[0]['due_date'] == today()->addMonthsNoOverflow(1)->toDateString()
        && $mail->schedule[11]['balance'] == 0.0);
});

test('the loan released email shows the payment schedule', function () {
    $member = Member::factory()->create(['first_name' => 'Maria']);
    $loan = Loan::factory()->state(['borrower_id' => $member->member_id])->create(['status' => 'approved', 'loan_term' => 3]);

    $this->actingAs(User::factory()->create(['role' => 'admin']))->post("/admin/loans/{$loan->loan_id}/disburse");

    Mail::assertSent(LoanStatusMail::class, function ($mail) {
        $mail->assertHasSubject('Your TagumPay loan money has been released');
        $mail->assertSeeInHtml('Good day, Maria!');
        $mail->assertSeeInHtml('₱3,500.00');
        $mail->assertSeeInHtml(date('M j, Y', strtotime(today()->addMonthsNoOverflow(3)->toDateString())));

        return true;
    });
});

test('no email is sent when the member has no login account', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create(['user_id' => null]);
    $loan = Loan::factory()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs($employee)->post("/employee/loans/{$loan->loan_id}/approve")
        ->assertSessionHas('status')
        ->assertSessionMissing('error');

    Mail::assertNothingSent();
    expect($loan->fresh()->status)->toBe('approved');
});

test('the member gets a receipt when they pay or when staff record a payment', function () {
    $member = Member::factory()->create();
    $email = User::find($member->user_id)->email;
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs(User::find($member->user_id))->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => 500, 'receipt' => fakeReceipt()]);
    $this->actingAs(User::factory()->create(['role' => 'employee']))->post('/employee/payments', [
        'loan_id' => $loan->loan_id,
        'payment_amount' => 10000,
        'payment_date' => today()->toDateString(),
    ]);

    Mail::assertSent(PaymentReceivedMail::class, 2);
    Mail::assertSent(PaymentReceivedMail::class, fn ($mail) => $mail->hasTo($email) && $mail->payment->payment_amount == 500 && $mail->loan->status == 'approved');
    Mail::assertSent(PaymentReceivedMail::class, function ($mail) {
        return $mail->payment->payment_amount == 10000
            && $mail->loan->status == 'paid'
            && $mail->envelope()->subject == 'Your TagumPay loan is fully paid';
    });
});

test('staff can send an overdue notice', function (string $role) {
    $member = Member::factory()->create();
    $disbursed = today()->subMonthsNoOverflow(3)->subDay()->toDateString();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])
        ->create(['date_disbursed' => $disbursed, 'outstanding_balance' => 9225]);
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 1275]);

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get("/{$role}/loans/{$loan->loan_id}/edit")
        ->assertSee(['Payment Reminder', 'Send Overdue Notice']);

    $this->post("/{$role}/loans/{$loan->loan_id}/remind")
        ->assertRedirect(route($role.'.loans.edit', $loan->loan_id))
        ->assertSessionHas('status');

    Mail::assertSent(PaymentReminderMail::class, function ($mail) use ($member) {
        $mail->assertSeeInHtml('₱1,350.00');

        return $mail->hasTo(User::find($member->user_id)->email)
            && $mail->type == 'overdue'
            && $mail->overdueAmount == 1350.0
            && $mail->nextDue['month'] == 2
            && $mail->nextDue['amount_left'] == 475.0;
    });
    expect(Log::where('action', "Sent a payment reminder for loan #{$loan->loan_id}")->count())->toBe(1);
})->with(['admin', 'employee']);

test('staff can send a reminder starting 3 days before the due date', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create();
    $dueSoon = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])
        ->create(['date_disbursed' => today()->subMonthsNoOverflow(1)->addDays(3)->toDateString()]);
    $notYet = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])
        ->create(['date_disbursed' => today()->subMonthsNoOverflow(1)->addDays(4)->toDateString()]);

    $this->actingAs($employee)->post("/employee/loans/{$dueSoon->loan_id}/remind")->assertSessionHas('status');
    $this->actingAs($employee)->post("/employee/loans/{$notYet->loan_id}/remind")
        ->assertSessionHas('error', 'Reminders can only be sent starting 3 days before the next due date.');

    Mail::assertSent(PaymentReminderMail::class, 1);
    Mail::assertSent(PaymentReminderMail::class, function ($mail) use ($dueSoon) {
        $mail->assertHasSubject('Your TagumPay payment is due soon');
        $mail->assertSeeInHtml('₱875.00');

        return $mail->type == 'due soon' && $mail->loan->loan_id == $dueSoon->loan_id && $mail->nextDue['month'] == 1;
    });
});

test('reminders are not sent for loans that cannot be paid or members without an email', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $pending = Loan::factory()->create();
    $noLogin = Loan::factory()->approved()
        ->state(['borrower_id' => Member::factory()->create(['user_id' => null])->member_id])
        ->create(['date_disbursed' => today()->subMonths(2)->toDateString()]);

    $this->actingAs($employee)->post("/employee/loans/{$pending->loan_id}/remind")->assertSessionHas('error');
    $this->actingAs($employee)->post("/employee/loans/{$noLogin->loan_id}/remind")->assertSessionHas('error');
    $this->actingAs($employee)->get("/employee/loans/{$noLogin->loan_id}/edit")->assertSee('This member has no login account');

    Mail::assertNothingSent();
});

test('members cannot send reminders', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs(User::find($member->user_id))->post("/employee/loans/{$loan->loan_id}/remind")->assertForbidden();

    Mail::assertNothingSent();
});
