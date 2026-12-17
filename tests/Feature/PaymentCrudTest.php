<?php

use App\Models\Loan;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;

test('the payments list links to record, edit, and delete', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $payment = Payment::factory()->create();

    $this->actingAs($staff)->get("/{$role}/payments")->assertOk()
        ->assertSee([
            route("{$role}.payments.create"),
            route("{$role}.payments.edit", $payment),
            route("{$role}.payments.destroy", $payment),
        ]);
})->with(['admin', 'employee']);

test('the record payment form lists only approved loans with money owed', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Reyes']);
    $approved = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create();
    $pending = Loan::factory()->state(['borrower_id' => $member->member_id])->create();
    $paid = Loan::factory()->paid()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs($admin)->get("/admin/payments/create?loan={$approved->loan_id}")->assertOk()
        ->assertSee("#{$approved->loan_id} – Maria Reyes")
        ->assertSee('value="'.$approved->loan_id.'" selected', false)
        // the summary starts with the chosen loan's balance
        ->assertSee('₱'.number_format($approved->outstanding_balance, 2))
        ->assertDontSee("#{$pending->loan_id} – ")
        ->assertDontSee("#{$paid->loan_id} – ");
});

test('staff can record a partial payment and the loan stays approved', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 10500]);

    $this->actingAs($staff)
        ->post("/{$role}/payments", ['loan_id' => $loan->loan_id, 'payment_amount' => '4000', 'payment_date' => today()->toDateString()])
        ->assertRedirect(route("{$role}.payments.index"))
        ->assertSessionHas('status');

    $loan->refresh();
    $payment = Payment::sole();

    expect((float) $loan->outstanding_balance)->toBe(6500.0)
        ->and($loan->status)->toBe('approved')
        ->and($payment->loan_id)->toBe($loan->loan_id)
        ->and((float) $payment->payment_amount)->toBe(4000.0);
    expect(Log::where('user_id', $staff->user_id)->where('action', "Recorded payment #{$payment->payment_id} of ₱4,000.00 on loan #{$loan->loan_id}")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('paying the whole balance marks the loan as paid', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 10500]);

    $response = $this->actingAs($admin)
        ->post('/admin/payments', ['loan_id' => $loan->loan_id, 'payment_amount' => '10500', 'payment_date' => today()->toDateString()]);

    $loan->refresh();
    $payment = Payment::sole();

    $response->assertSessionHas('status', "Payment #{$payment->payment_id} was recorded. Loan #{$loan->loan_id} is now fully paid.");
    expect($loan->status)->toBe('paid')
        ->and((float) $loan->outstanding_balance)->toBe(0.0);
});

test('a payment is validated and nothing is saved when it is wrong', function (array $input, string $field) {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 1000]);

    $this->actingAs($admin)
        ->post('/admin/payments', array_merge(['loan_id' => $loan->loan_id, 'payment_amount' => '500', 'payment_date' => today()->toDateString()], $input))
        ->assertSessionHasErrors($field);

    expect(Payment::count())->toBe(0)
        ->and((float) $loan->fresh()->outstanding_balance)->toBe(1000.0);
})->with([
    'no loan' => [['loan_id' => ''], 'loan_id'],
    'loan that does not exist' => [['loan_id' => 999], 'loan_id'],
    'no amount' => [['payment_amount' => ''], 'payment_amount'],
    'zero amount' => [['payment_amount' => '0'], 'payment_amount'],
    'three decimal places' => [['payment_amount' => '10.555'], 'payment_amount'],
    'more than the balance' => [['payment_amount' => '1000.01'], 'payment_amount'],
    'no date' => [['payment_date' => ''], 'payment_date'],
    'future date' => [fn () => ['payment_date' => today()->addDay()->toDateString()], 'payment_date'],
]);

test('loans that are not approved or have nothing owed cannot receive payments', function (string $state) {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = $state == 'pending' ? Loan::factory()->create() : Loan::factory()->paid()->create();

    $this->actingAs($admin)
        ->post('/admin/payments', ['loan_id' => $loan->loan_id, 'payment_amount' => '100', 'payment_date' => today()->toDateString()])
        ->assertSessionHasErrors('loan_id');

    expect(Payment::count())->toBe(0);
})->with(['pending', 'paid']);

test('staff can edit a payment and the loan balance is fixed to match', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    // the loan started at 10,000 and a 4,000 payment brought it down to 6,000
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 6000, 'date_disbursed' => today()->subWeek()->toDateString()]);
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 4000]);

    $this->actingAs($staff)->get("/{$role}/payments/{$payment->payment_id}/edit")->assertOk()
        ->assertSee("Loan #{$loan->loan_id}")
        ->assertSee('₱10,000.00');

    $this->actingAs($staff)
        ->put("/{$role}/payments/{$payment->payment_id}", ['payment_amount' => '2500', 'payment_date' => today()->subDay()->toDateString()])
        ->assertRedirect(route("{$role}.payments.index"))
        ->assertSessionHas('status');

    $payment->refresh();
    $loan->refresh();

    expect((float) $payment->payment_amount)->toBe(2500.0)
        ->and(date('Y-m-d', strtotime($payment->payment_date)))->toBe(today()->subDay()->toDateString())
        ->and((float) $loan->outstanding_balance)->toBe(7500.0)
        ->and($loan->status)->toBe('approved');
    expect(Log::where('action', "Updated payment #{$payment->payment_id} on loan #{$loan->loan_id}")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('editing a payment up to the whole balance marks the loan as paid, and lowering it reopens the loan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 6000]);
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 4000]);
    $date = today()->toDateString();

    $this->actingAs($admin)->put("/admin/payments/{$payment->payment_id}", ['payment_amount' => '10000', 'payment_date' => $date]);
    $loan->refresh();
    expect($loan->status)->toBe('paid')->and((float) $loan->outstanding_balance)->toBe(0.0);

    $this->actingAs($admin)->put("/admin/payments/{$payment->payment_id}", ['payment_amount' => '9000', 'payment_date' => $date]);
    $loan->refresh();
    expect($loan->status)->toBe('approved')->and((float) $loan->outstanding_balance)->toBe(1000.0);
});

test('a payment cannot be edited to more than the loan balance before it', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 6000]);
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 4000]);

    $this->actingAs($admin)
        ->put("/admin/payments/{$payment->payment_id}", ['payment_amount' => '10000.01', 'payment_date' => today()->toDateString()])
        ->assertSessionHasErrors('payment_amount');

    expect((float) $payment->fresh()->payment_amount)->toBe(4000.0)
        ->and((float) $loan->fresh()->outstanding_balance)->toBe(6000.0);
});

test('staff can delete a payment and its amount goes back on the loan', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loan = Loan::factory()->paid()->create();
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 2500]);

    $this->actingAs($staff)
        ->delete("/{$role}/payments/{$payment->payment_id}")
        ->assertRedirect(route("{$role}.payments.index"))
        ->assertSessionHas('status');

    $loan->refresh();

    expect(Payment::count())->toBe(0)
        ->and((float) $loan->outstanding_balance)->toBe(2500.0)
        ->and($loan->status)->toBe('approved');
    expect(Log::where('action', "Deleted payment #{$payment->payment_id} (₱2,500.00) on loan #{$loan->loan_id}")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('members cannot manage payments', function (string $method, string $path) {
    $member = User::factory()->create(['role' => 'member']);
    $payment = Payment::factory()->create();

    $this->actingAs($member)
        ->call($method, str_replace('{id}', $payment->payment_id, $path))
        ->assertNotFound();

    expect(Payment::count())->toBe(1);
})->with([
    ['GET', '/admin/payments/create'],
    ['POST', '/admin/payments'],
    ['GET', '/employee/payments/{id}/edit'],
    ['PUT', '/employee/payments/{id}'],
    ['DELETE', '/admin/payments/{id}'],
    ['DELETE', '/employee/payments/{id}'],
]);

test('employees cannot use the admin payment pages', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $payment = Payment::factory()->create();

    $this->actingAs($employee)->get('/admin/payments/create')->assertNotFound();
    $this->actingAs($employee)->delete("/admin/payments/{$payment->payment_id}")->assertNotFound();

    expect(Payment::count())->toBe(1);
});

test('the payments page shows the success message in a popup and asks before deleting', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 1000]);

    $response = $this->actingAs($admin)
        ->followingRedirects()
        ->post('/admin/payments', ['loan_id' => $loan->loan_id, 'payment_amount' => '400', 'payment_date' => today()->toDateString()])
        ->assertOk();

    $payment = Payment::sole();

    $response->assertSee('sweetalert2', false)
        ->assertSee('Swal.fire', false)
        ->assertSee("Payment #{$payment->payment_id} was recorded.", false)
        ->assertSee('confirmDelete(this', false);
});

test('fields with an error are shown in red on the record payment form', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Loan::factory()->approved()->create(['outstanding_balance' => 1000]);

    $this->actingAs($admin)
        ->from('/admin/payments/create')
        ->followingRedirects()
        ->post('/admin/payments', ['loan_id' => '', 'payment_amount' => '', 'payment_date' => ''])
        ->assertOk()
        ->assertSee('!border-red-500', false)
        ->assertSee('Please choose a loan.')
        ->assertSee('Please enter the payment amount.')
        ->assertSee('Please enter the payment date.');
});

test('the delete popup names the borrower and loan type', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create(['first_name' => 'Sylus', 'last_name' => 'Qin']);
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create();
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 1000, 'payment_date' => '2026-11-18']);

    $this->actingAs($admin)->get('/admin/payments')->assertOk()
        ->assertSee('paid by Sylus Qin on Nov 18, 2026 will be added back to their', false);
});

test('payments can be searched by borrower name, ignoring upper and lower case', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $juan = Member::factory()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
    $maria = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
    Payment::factory()->create(['loan_id' => Loan::factory()->approved()->create(['borrower_id' => $juan->member_id])->loan_id, 'payment_amount' => 111]);
    Payment::factory()->create(['loan_id' => Loan::factory()->approved()->create(['borrower_id' => $maria->member_id])->loan_id, 'payment_amount' => 222]);

    $amounts = fn (string $search) => $this->actingAs($staff)->get("/{$role}/payments?search=".urlencode($search))->assertOk()
        ->viewData('payments')->pluck('payment_amount')->map(fn ($amount) => (int) $amount)->all();

    expect($amounts('juan'))->toBe([111])
        ->and($amounts('SANTOS'))->toBe([222])
        ->and($amounts('juan dela cruz'))->toBe([111])
        ->and($amounts('a'))->toHaveCount(2)
        ->and($amounts('nobody'))->toBe([]);

    $this->actingAs($staff)->get("/{$role}/payments?search=nobody")->assertOk()
        ->assertSee('No payments match these filters.')
        ->assertSee('value="nobody"', false)
        ->assertSee('Clear filters');
})->with(['admin', 'employee']);

test('the borrower search works together with the other filters and stays in the page links', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $juan = Member::factory()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
    $activeLoan = Loan::factory()->approved()->create(['borrower_id' => $juan->member_id]);
    $paidLoan = Loan::factory()->paid()->create(['borrower_id' => $juan->member_id]);
    Payment::factory()->create(['loan_id' => $activeLoan->loan_id, 'payment_amount' => 111]);
    Payment::factory()->create(['loan_id' => $paidLoan->loan_id, 'payment_amount' => 222]);

    $payments = $this->actingAs($admin)->get('/admin/payments?search=juan&status=paid')->assertOk()->viewData('payments');
    expect($payments->pluck('payment_amount')->map(fn ($amount) => (int) $amount)->all())->toBe([222]);

    for ($i = 0; $i < 10; $i++) {
        Payment::factory()->create(['loan_id' => $activeLoan->loan_id]);
    }

    $this->actingAs($admin)->get('/admin/payments?search=juan')->assertOk()
        ->assertSee('search=juan&amp;page=2', false);
});

test('the payments and loans pages both have the search box', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('Search borrower...');
    $this->actingAs($admin)->get('/admin/loans')->assertOk()->assertSee('Search borrower...');
});

test('a payment cannot be dated before the loan was disbursed', function () {
    $staff = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->approved()->create(['date_disbursed' => today()->toDateString()]);
    $payment = Payment::factory()->state(['loan_id' => $loan->loan_id, 'payment_amount' => 100])->create();
    $balance = (float) $loan->outstanding_balance;

    $this->actingAs($staff)
        ->post('/employee/payments', ['loan_id' => $loan->loan_id, 'payment_amount' => '500', 'payment_date' => today()->subDay()->toDateString()])
        ->assertSessionHasErrors('payment_date');

    $this->put("/employee/payments/{$payment->payment_id}", ['payment_amount' => '100', 'payment_date' => today()->subDay()->toDateString()])
        ->assertSessionHasErrors('payment_date');

    expect(Payment::count())->toBe(1)
        ->and((float) $loan->refresh()->outstanding_balance)->toBe($balance);
});
