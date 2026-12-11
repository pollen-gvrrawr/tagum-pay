<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;

test('an employee can open the add and edit loan pages', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Reyes']);
    $loanType = LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);
    $loan = Loan::factory()->state(['borrower_id' => $member->member_id, 'loan_type_id' => $loanType->loan_type_id])->create(['loan_amount' => 12345]);

    $this->actingAs($employee)->get('/employee/loans')->assertOk()->assertSee(['Add Loan', route('employee.loans.edit', $loan->loan_id)]);
    $this->actingAs($employee)->get('/employee/loans/create')->assertOk()->assertSee(['Reyes, Maria', 'Tuition Fee Loan', 'Add Loan']);
    $this->actingAs($employee)->get("/employee/loans/{$loan->loan_id}/edit")->assertOk()->assertSee(['Maria', 'Tuition Fee Loan', '₱12,345.00', 'Approve', 'Reject', 'Save Changes']);
});

test('the loans list can be searched by borrower name', function (string $role, string $search) {
    $staff = User::factory()->create(['role' => $role]);
    $maria = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Reyes']);
    $juan = Member::factory()->create(['first_name' => 'Juan', 'last_name' => 'Cruz']);
    $mariaLoan = Loan::factory()->state(['borrower_id' => $maria->member_id])->create();
    Loan::factory()->state(['borrower_id' => $juan->member_id])->create();

    $loans = $this->actingAs($staff)->get("/{$role}/loans?search=".urlencode($search))->assertOk()->viewData('loans');

    expect($loans->pluck('loan_id')->all())->toBe([$mariaLoan->loan_id]);
})->with([
    'employee, first name' => ['employee', 'maria'],
    'employee, full name' => ['employee', 'Maria Reyes'],
    'admin, last name' => ['admin', 'REYES'],
]);

test('an employee can add a loan for a member and it starts as pending', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs($employee)->post('/employee/loans', [
        'borrower_id' => $member->member_id,
        'loan_type_id' => $loanType->loan_type_id,
        'loan_amount' => '20000',
        'loan_term' => 12,
    ])->assertSessionHas('status');

    $loan = Loan::sole();

    expect($loan->borrower_id)->toBe($member->member_id)
        ->and($loan->status)->toBe('pending')
        ->and((float) $loan->outstanding_balance)->toBe(21000.0)
        ->and(Log::where('action', "Added loan #{$loan->loan_id}")->exists())->toBeTrue();
});

test('the add loan form is validated', function (array $input, string $field) {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs($employee)
        ->post('/employee/loans', array_merge(['borrower_id' => $member->member_id, 'loan_type_id' => $loanType->loan_type_id, 'loan_amount' => '20000', 'loan_term' => 12], $input))
        ->assertSessionHasErrors($field);

    expect(Loan::count())->toBe(0);
})->with([
    'no member' => [['borrower_id' => ''], 'borrower_id'],
    'unknown member' => [['borrower_id' => 999], 'borrower_id'],
    'unknown loan type' => [['loan_type_id' => 999], 'loan_type_id'],
    'amount too small' => [['loan_amount' => '500'], 'loan_amount'],
    'amount too big' => [['loan_amount' => '2000000'], 'loan_amount'],
    'term not in the list' => [['loan_term' => 7], 'loan_term'],
]);

test('an employee can edit a pending loan and the balance is recalculated', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->create();

    $this->actingAs($employee)->put("/employee/loans/{$loan->loan_id}", [
        'borrower_id' => $loan->borrower_id,
        'loan_type_id' => $loan->loan_type_id,
        'loan_amount' => '30000',
        'loan_term' => 24,
    ])->assertRedirect(route('employee.loans.edit', $loan->loan_id));

    $loan->refresh();

    expect((float) $loan->loan_amount)->toBe(30000.0)
        ->and($loan->loan_term)->toBe(24)
        ->and((float) $loan->outstanding_balance)->toBe(31500.0);
});

test('only pending loans can be edited', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->approved()->create(['loan_amount' => 10000]);

    // page opens but the fields are locked
    $this->actingAs($employee)->get("/employee/loans/{$loan->loan_id}/edit")->assertOk()
        ->assertSee(['can no longer be edited', '<fieldset class="divide-y divide-gray-100" disabled>'], false)
        ->assertDontSee('Save Changes');
    $this->actingAs($employee)->put("/employee/loans/{$loan->loan_id}", [
        'borrower_id' => $loan->borrower_id,
        'loan_type_id' => $loan->loan_type_id,
        'loan_amount' => '30000',
        'loan_term' => 24,
    ])->assertSessionHas('error');

    expect((float) $loan->refresh()->loan_amount)->toBe(10000.0);
});

test('approving a pending loan sets the status and date approved', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->create();

    $this->actingAs($employee)->post("/employee/loans/{$loan->loan_id}/approve")->assertSessionHas('status');

    $loan->refresh();

    expect($loan->status)->toBe('approved')
        ->and(date('Y-m-d', strtotime($loan->date_approved)))->toBe(today()->toDateString())
        ->and($loan->date_disbursed)->toBeNull()
        ->and(Log::where('action', "Approved loan #{$loan->loan_id}")->exists())->toBeTrue();
});

test('rejecting a pending loan sets the status to rejected', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->create();

    $this->actingAs($employee)->post("/employee/loans/{$loan->loan_id}/reject")->assertSessionHas('status');

    expect($loan->refresh()->status)->toBe('rejected')
        ->and($loan->date_approved)->toBeNull();
});

test('only pending loans can be approved or rejected', function (string $action) {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->paid()->create();

    $this->actingAs($employee)->post("/employee/loans/{$loan->loan_id}/{$action}")->assertSessionHas('error');

    expect($loan->refresh()->status)->toBe('paid');
})->with(['approve', 'reject']);

test('disbursing an approved loan sets the date disbursed and lets the member pay', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create();
    $loan = Loan::factory()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs($employee)->post("/employee/loans/{$loan->loan_id}/approve");

    // approved but not disbursed yet: the member cannot pay
    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500', 'receipt' => fakeReceipt()])
        ->assertSessionHasErrors('payment_amount');

    $this->actingAs($employee)->post("/employee/loans/{$loan->loan_id}/disburse")->assertSessionHas('status');

    expect(date('Y-m-d', strtotime($loan->refresh()->date_disbursed)))->toBe(today()->toDateString());

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500', 'receipt' => fakeReceipt()])
        ->assertSessionHasNoErrors();

    expect(Payment::where('loan_id', $loan->loan_id)->count())->toBe(1);
});

test('the record payment form only lists loans that were disbursed', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $disbursed = Loan::factory()->approved()->create();
    $notDisbursed = Loan::factory()->approved()->create(['date_disbursed' => null]);

    $loans = $this->actingAs($employee)->get('/employee/payments/create')->assertOk()->viewData('loans');

    expect($loans->pluck('loan_id')->all())->toBe([$disbursed->loan_id])
        ->and($loans->pluck('loan_id')->all())->not->toContain($notDisbursed->loan_id);
});

test('a loan can only be disbursed once and only after approval', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $pending = Loan::factory()->create();
    $disbursed = Loan::factory()->approved()->create(['date_disbursed' => '2026-01-15']);

    $this->actingAs($employee)->post("/employee/loans/{$pending->loan_id}/disburse")->assertSessionHas('error');
    $this->actingAs($employee)->post("/employee/loans/{$disbursed->loan_id}/disburse")->assertSessionHas('error');

    expect($pending->refresh()->date_disbursed)->toBeNull()
        ->and(date('Y-m-d', strtotime($disbursed->refresh()->date_disbursed)))->toBe('2026-01-15');
});

test('pending and rejected loans can be deleted', function (string $status) {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->create(['status' => $status]);

    $this->actingAs($employee)->delete("/employee/loans/{$loan->loan_id}")->assertRedirect(route('employee.loans.index'));

    expect(Loan::count())->toBe(0);
})->with(['pending', 'rejected']);

test('approved and paid loans cannot be deleted', function (string $state) {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->{$state}()->create();

    $this->actingAs($employee)->delete("/employee/loans/{$loan->loan_id}")->assertSessionHas('error');

    expect(Loan::count())->toBe(1);
})->with(['approved', 'paid']);

test('admins and members cannot use the employee loan actions', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $loan = Loan::factory()->create();

    $this->actingAs($user)->get('/employee/loans/create')->assertForbidden();
    $this->actingAs($user)->post("/employee/loans/{$loan->loan_id}/approve")->assertForbidden();

    expect($loan->refresh()->status)->toBe('pending');
})->with(['admin', 'member']);

test('admins can add, edit, approve, disburse, and delete loans like employees', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create();
    $loanType = LoanType::factory()->create();

    $this->actingAs($admin)->get('/admin/loans')->assertOk()->assertSee(['Add Loan', route('admin.loans.create')]);
    $this->actingAs($admin)->get('/admin/loans/create')->assertOk();

    $this->actingAs($admin)->post('/admin/loans', [
        'borrower_id' => $member->member_id,
        'loan_type_id' => $loanType->loan_type_id,
        'loan_amount' => '20000',
        'loan_term' => 12,
    ]);
    $loan = Loan::sole();

    $this->actingAs($admin)->get("/admin/loans/{$loan->loan_id}/edit")->assertOk()
        ->assertSee([route('admin.loans.approve', $loan->loan_id), route('admin.loans.reject', $loan->loan_id)]);

    $this->actingAs($admin)->post("/admin/loans/{$loan->loan_id}/approve")->assertRedirect(route('admin.loans.edit', $loan->loan_id));
    $this->actingAs($admin)->post("/admin/loans/{$loan->loan_id}/disburse")->assertSessionHas('status');

    expect($loan->refresh()->status)->toBe('approved')
        ->and($loan->date_disbursed)->not->toBeNull();

    $pending = Loan::factory()->create();
    $this->actingAs($admin)->delete("/admin/loans/{$pending->loan_id}")->assertRedirect(route('admin.loans.index'));

    expect(Loan::find($pending->loan_id))->toBeNull();
});

test('employees cannot open the users and logs pages', function (string $path) {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get($path)->assertForbidden();
})->with(['/admin/users', '/admin/logs']);

test('a loan whose borrower was deleted still shows the borrower name', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $member = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Reyes']);
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create();
    $member->delete();

    $this->actingAs($employee)->get("/employee/loans/{$loan->loan_id}/edit")
        ->assertOk()
        ->assertSee('Maria Reyes (deleted member)');
});

test('staff see the payment schedule and overdue amount on an approved loan', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create();
    $disbursed = today()->subMonthsNoOverflow(3)->subDay()->toDateString();
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])
        ->create(['loan_amount' => 10000, 'loan_term' => 12, 'date_disbursed' => $disbursed, 'outstanding_balance' => 9225]);
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 1275]);

    $response = $this->actingAs($staff)->get("/{$role}/loans/{$loan->loan_id}/edit")->assertOk();

    $schedule = $response->viewData('schedule');

    expect(count($schedule))->toBe(12)
        ->and($schedule[0]['status'])->toBe('paid')
        ->and($schedule[1]['status'])->toBe('overdue')
        ->and($schedule[1]['amount_left'])->toBe(475.0)
        ->and($schedule[3]['status'])->toBe('upcoming')
        ->and($response->viewData('overdueAmount'))->toBe(1350.0);

    $response->assertSee(['Payment Schedule', 'Overdue · ₱475.00 left', 'behind by ₱1,350.00']);
})->with(['admin', 'employee']);

test('staff do not see a payment schedule on a pending loan', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->create();

    $this->actingAs($employee)->get("/employee/loans/{$loan->loan_id}/edit")
        ->assertOk()
        ->assertDontSee('Payment Schedule');
});
