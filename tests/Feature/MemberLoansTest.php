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

    $this->actingAs($member->user)
        ->get('/member/loans/apply')
        ->assertOk()
        ->assertSee(['Loan Form', 'Tuition Fee Loan', 'Submit Application']);
});

test('a member can apply for a loan and it is saved as pending', function () {
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs($member->user)
        ->post('/member/loans', ['loan_type_id' => $loanType->loan_type_id, 'loan_amount' => '20000', 'loan_term' => 12])
        ->assertRedirect(route('member.loans.index'))
        ->assertSessionHas('status');

    $loan = Loan::sole();

    expect($loan->borrower_id)->toBe($member->member_id)
        ->and($loan->status)->toBe('pending')
        ->and((float) $loan->interest_rate)->toBe(Loan::DEFAULT_INTEREST_RATE)
        ->and((float) $loan->outstanding_balance)->toBe(21000.0)
        ->and($loan->date_applied->isToday())->toBeTrue();

    expect(Log::where('action', "Applied for loan #{$loan->loan_id}")->exists())->toBeTrue();
});

test('the loan application is validated', function (array $input, string $field) {
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs($member->user)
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
    Loan::factory()->for($member, 'borrower')->create(['loan_amount' => 11111]);
    Loan::factory()->approved()->for($member, 'borrower')->create(['loan_amount' => 22222]);
    Loan::factory()->paid()->for($member, 'borrower')->create(['loan_amount' => 33333]);
    Loan::factory()->create(['loan_amount' => 44444]);

    $this->actingAs($member->user)
        ->get('/member/loans')
        ->assertOk()
        ->assertSee(['₱11,111.00', '₱22,222.00', '₱33,333.00', 'pending', 'approved', 'paid'])
        ->assertDontSee('₱44,444.00');
});

test('a partial payment lowers the balance and keeps the loan approved', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->for($member, 'borrower')->create(['outstanding_balance' => 10500]);

    $this->actingAs($member->user)
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '4000'])
        ->assertRedirect(route('member.loans.index'));

    $loan->refresh();
    $payment = Payment::sole();

    expect((float) $loan->outstanding_balance)->toBe(6500.0)
        ->and($loan->status)->toBe('approved')
        ->and($payment->loan_id)->toBe($loan->loan_id)
        ->and((float) $payment->payment_amount)->toBe(4000.0)
        ->and($payment->payment_date->isToday())->toBeTrue();
});

test('paying the full balance marks the loan as paid', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->for($member, 'borrower')->create(['outstanding_balance' => 10500]);

    $this->actingAs($member->user)
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '10500'])
        ->assertSessionHas('status', "Loan #{$loan->loan_id} is now fully paid. Thank you!");

    $loan->refresh();

    expect($loan->status)->toBe('paid')
        ->and((float) $loan->outstanding_balance)->toBe(0.0);

    $this->actingAs($member->user)->get('/member/loans')->assertSee('₱10,500.00');
});

test('a member cannot pay more than the balance', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->for($member, 'borrower')->create(['outstanding_balance' => 1000]);

    $this->actingAs($member->user)
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '1000.01'])
        ->assertSessionHasErrors('payment_amount', null, 'payment');

    expect(Payment::count())->toBe(0);
});

test('a member cannot pay a loan that is not approved', function (string $status) {
    $member = Member::factory()->create();
    $loan = Loan::factory()->for($member, 'borrower')->create(['status' => $status, 'outstanding_balance' => 1000]);

    $this->actingAs($member->user)
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500'])
        ->assertSessionHasErrors('payment_amount', null, 'payment');

    expect(Payment::count())->toBe(0);
})->with(['pending', 'rejected']);

test('a member cannot pay someone else\'s loan', function () {
    $member = Member::factory()->create();
    $otherLoan = Loan::factory()->approved()->create();

    $this->actingAs($member->user)
        ->post("/member/loans/{$otherLoan->loan_id}/payments", ['payment_amount' => '500'])
        ->assertForbidden();

    expect(Payment::count())->toBe(0);
});
