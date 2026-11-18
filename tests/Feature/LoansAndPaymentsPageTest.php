<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;

test('loans page lists every loan with its borrower, type, and status', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['first_name' => 'Juana', 'last_name' => 'Reyes']);
    $loanType = LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);
    Loan::factory()->state(['borrower_id' => $member->member_id])->state(['loan_type_id' => $loanType->loan_type_id])->create(['loan_amount' => 12345]);
    Loan::factory()->approved()->create(['loan_amount' => 67890]);

    $this->actingAs($user)
        ->get("/{$role}/loans")
        ->assertOk()
        ->assertSee(['Juana', 'Reyes', 'Tuition Fee Loan', '₱12,345.00', '₱67,890.00', 'pending', 'approved', 'Date Applied', 'Disbursed']);
})->with(['admin', 'employee']);

test('loans page can be filtered by status', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $pendingLoan = Loan::factory()->create();
    Loan::factory()->approved()->create();

    $loans = $this->actingAs($employee)->get('/employee/loans?status=pending')->assertOk()->viewData('loans');

    expect($loans->pluck('loan_id')->all())->toBe([$pendingLoan->loan_id]);

    $this->actingAs($employee)
        ->get('/employee/loans?status=rejected')
        ->assertOk()
        ->assertSee('No loans match these filters.');
});

test('an unknown status filter shows every loan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Loan::factory()->create(['loan_amount' => 11111]);
    Loan::factory()->paid()->create(['loan_amount' => 22222]);

    $this->actingAs($admin)
        ->get('/admin/loans?status=nonsense')
        ->assertOk()
        ->assertSee(['₱11,111.00', '₱22,222.00']);
});

test('payments page lists every payment with its loan and borrower', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['first_name' => 'Juana', 'last_name' => 'Reyes']);
    $loan = Loan::factory()->approved()->state(['borrower_id' => $member->member_id])->create();
    Payment::factory()->state(['loan_id' => $loan->loan_id])->create(['payment_amount' => 1500]);
    Payment::factory()->state(['loan_id' => $loan->loan_id])->create(['payment_amount' => 2500]);

    $this->actingAs($user)
        ->get("/{$role}/payments")
        ->assertOk()
        ->assertSee(['Juana', 'Reyes', '₱1,500.00', '₱2,500.00', 'Total Collected', '₱4,000.00']);
})->with(['admin', 'employee']);

test('payments page summary cards add up payments and balances', function () {
    $this->travelTo(now()->setDate(2026, 11, 15));

    $admin = User::factory()->create(['role' => 'admin']);
    $approvedLoan = Loan::factory()->approved()->create(['outstanding_balance' => 6000]);
    $paidLoan = Loan::factory()->paid()->create();
    Loan::factory()->create(['loan_amount' => 20000, 'outstanding_balance' => 21000]);

    Payment::factory()->state(['loan_id' => $approvedLoan->loan_id])->create(['payment_amount' => 1000, 'payment_date' => '2026-11-02']);
    Payment::factory()->state(['loan_id' => $approvedLoan->loan_id])->create(['payment_amount' => 3000, 'payment_date' => '2026-10-02']);
    Payment::factory()->state(['loan_id' => $paidLoan->loan_id])->create(['payment_amount' => 500, 'payment_date' => '2026-11-03']);

    $this->actingAs($admin)->get('/admin/payments')->assertOk()
        ->assertSee(['₱4,500.00', 'From 3 payments'])
        ->assertSee(['Total Pending Payments', '₱6,000.00', 'Still owed on 1 approved loan'])
        ->assertSee('₱1,500.00')
        ->assertSee(['₱20,000.00', 'Requested in 1 pending application'])
        ->assertDontSee(['Collected by Loan Type', 'Loans by Status']);
});

test('loans page summary cards count loans by status and ignore the table filters', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    Loan::factory()->approved()->create(['loan_amount' => 10000, 'outstanding_balance' => 4000]);
    Loan::factory()->paid()->create(['loan_amount' => 5000]);
    Loan::factory()->count(2)->create(['loan_amount' => 7500]);
    Loan::factory()->create(['status' => 'rejected', 'loan_amount' => 99999]);

    $response = $this->actingAs($employee)->get('/employee/loans?status=rejected')->assertOk();

    $response->assertSee(['Total Amount Lent', '₱15,000.00', 'Across 2 approved and paid loans'])
        ->assertSee(['Pending Applications', '₱15,000.00 requested, waiting for approval'])
        ->assertSee(['Active Loans', '₱4,000.00 still owed'])
        ->assertSee(['Fully Paid', 'Loan paid off completely']);

    expect($response->viewData('pendingCount'))->toBe(2)
        ->and($response->viewData('activeCount'))->toBe(1)
        ->and($response->viewData('paidCount'))->toBe(1)
        ->and($response->viewData('loans')->total())->toBe(1);
});

test('the summary cards ignore the table filters', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tuition = LoanType::factory()->create();
    Payment::factory()->state(['loan_id' => Loan::factory()->approved()->state(['loan_type_id' => $tuition->loan_type_id])])->create(['payment_amount' => 1000]);
    Payment::factory()->create(['payment_amount' => 3000]);

    $response = $this->actingAs($admin)->get("/admin/payments?loan_type={$tuition->loan_type_id}")->assertOk();

    expect($response->viewData('totalCollected'))->toEqual(4000)
        ->and($response->viewData('payments')->total())->toBe(1);

    $response->assertDontSee('totaling');
});

test('loans and payments can be filtered by loan type', function (string $path, string $model) {
    $employee = User::factory()->create(['role' => 'employee']);
    $tuition = LoanType::factory()->create();
    $supplies = LoanType::factory()->create();

    $tuitionLoan = Loan::factory()->approved()->state(['loan_type_id' => $tuition->loan_type_id])->create();
    $suppliesLoan = Loan::factory()->approved()->state(['loan_type_id' => $supplies->loan_type_id])->create();
    $tuitionPayment = Payment::factory()->state(['loan_id' => $tuitionLoan->loan_id])->create();
    Payment::factory()->state(['loan_id' => $suppliesLoan->loan_id])->create();

    $rows = $this->actingAs($employee)->get("{$path}?loan_type={$tuition->loan_type_id}")->assertOk()->viewData($model);

    expect($rows->pluck($model === 'loans' ? 'loan_id' : 'payment_id')->all())
        ->toBe([$model === 'loans' ? $tuitionLoan->loan_id : $tuitionPayment->payment_id]);
})->with([
    'loans' => ['/employee/loans', 'loans'],
    'payments' => ['/employee/payments', 'payments'],
]);

test('payments can be filtered by the status of their loan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $paidLoanPayment = Payment::factory()->state(['loan_id' => Loan::factory()->paid()])->create();
    Payment::factory()->state(['loan_id' => Loan::factory()->approved()])->create();

    $payments = $this->actingAs($admin)->get('/admin/payments?status=paid')->assertOk()->viewData('payments');

    expect($payments->pluck('payment_id')->all())->toBe([$paidLoanPayment->payment_id]);
});

test('loans are filtered by the week, month, or year they were applied', function (string $period, array $expectedAmounts) {
    $admin = User::factory()->create(['role' => 'admin']);

    // Wednesday, November 11, 2026: its week runs Monday Nov 9 to Sunday Nov 15
    foreach (['2026-11-08' => 1001, '2026-11-09' => 1002, '2026-11-15' => 1003, '2026-11-20' => 1004, '2026-03-01' => 1005, '2025-12-31' => 1006] as $date => $amount) {
        Loan::factory()->create(['date_applied' => $date, 'loan_amount' => $amount]);
    }

    $response = $this->actingAs($admin)->get("/admin/loans?period={$period}&date=2026-11-11")->assertOk();

    expect($response->viewData('loans')->pluck('loan_amount')->map(fn ($amount) => (int) $amount)->sort()->values()->all())
        ->toBe($expectedAmounts);
})->with([
    'week' => ['week', [1002, 1003]],
    'month' => ['month', [1001, 1002, 1003, 1004]],
    'year' => ['year', [1001, 1002, 1003, 1004, 1005]],
]);

test('payments are filtered by the month they were paid and the range is shown', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $octoberPayment = Payment::factory()->create(['payment_date' => '2026-10-31']);
    Payment::factory()->create(['payment_date' => '2026-11-01']);

    $response = $this->actingAs($admin)->get('/admin/payments?period=month&date=2026-10-15')->assertOk();

    expect($response->viewData('payments')->pluck('payment_id')->all())->toBe([$octoberPayment->payment_id]);
    $response->assertSee(['payments made', 'Oct 1, 2026', 'Oct 31, 2026']);
});

test('a broken date or unknown period shows every loan', function (string $query) {
    $admin = User::factory()->create(['role' => 'admin']);
    Loan::factory()->create(['date_applied' => '2020-01-01']);
    Loan::factory()->create(['date_applied' => '2026-11-11']);

    expect($this->actingAs($admin)->get("/admin/loans?{$query}")->assertOk()->viewData('loans')->total())
        ->toBe($query === 'period=year&date=not-a-date' ? 1 : 2);
})->with(['period=decade', 'period=year&date=not-a-date']);

test('loan columns can be sorted ascending and descending', function (string $column, string $direction, array $expectedAmounts) {
    $admin = User::factory()->create(['role' => 'admin']);
    $bravo = Member::factory()->create(['last_name' => 'Bravo']);
    $alpha = Member::factory()->create(['last_name' => 'Alpha']);
    Loan::factory()->state(['borrower_id' => $bravo->member_id])->create(['loan_amount' => 3000, 'date_applied' => '2026-01-01']);
    Loan::factory()->state(['borrower_id' => $alpha->member_id])->create(['loan_amount' => 1000, 'date_applied' => '2026-03-01']);
    Loan::factory()->state(['borrower_id' => $bravo->member_id])->create(['loan_amount' => 2000, 'date_applied' => '2026-02-01']);

    $loans = $this->actingAs($admin)->get("/admin/loans?sort={$column}&direction={$direction}")->assertOk()->viewData('loans');

    expect($loans->pluck('loan_amount')->map(fn ($amount) => (int) $amount)->all())->toBe($expectedAmounts);
})->with([
    'amount ascending' => ['loan_amount', 'asc', [1000, 2000, 3000]],
    'amount descending' => ['loan_amount', 'desc', [3000, 2000, 1000]],
    'date applied descending' => ['date_applied', 'desc', [1000, 2000, 3000]],
    'borrower ascending' => ['borrower', 'asc', [1000, 3000, 2000]],
]);

test('payment columns can be sorted, newest payment first by default', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Payment::factory()->create(['payment_amount' => 200, 'payment_date' => '2026-01-01']);
    Payment::factory()->create(['payment_amount' => 100, 'payment_date' => '2026-03-01']);
    Payment::factory()->create(['payment_amount' => 300, 'payment_date' => '2026-02-01']);

    $amounts = fn (string $query) => $this->actingAs($admin)->get("/admin/payments{$query}")->assertOk()
        ->viewData('payments')->pluck('payment_amount')->map(fn ($amount) => (int) $amount)->all();

    expect($amounts(''))->toBe([100, 300, 200])
        ->and($amounts('?sort=payment_amount&direction=asc'))->toBe([100, 200, 300])
        ->and($amounts('?sort=payment_amount&direction=desc'))->toBe([300, 200, 100]);
});

test('an unknown sort column falls back to the default order', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $first = Loan::factory()->create();
    $second = Loan::factory()->create();

    $loans = $this->actingAs($admin)->get('/admin/loans?sort=password&direction=sideways')->assertOk()->viewData('loans');

    expect($loans->pluck('loan_id')->all())->toBe([$first->loan_id, $second->loan_id]);
});

test('column headers link to the opposite sort direction and keep the filters', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/loans?status=pending&sort=loan_amount&direction=asc')->assertOk()
        ->assertSee('status=pending&amp;sort=loan_amount&amp;direction=desc', false)
        ->assertSee('aria-sort="ascending"', false);
});

test('loans and payments pages show a message when empty', function (string $path, string $message) {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get($path)->assertOk()->assertSee($message);
})->with([
    ['/admin/loans', 'No loans found.'],
    ['/admin/payments', 'No payments found.'],
]);

test('loans and payments pages show 10 rows per page and keep the status filter', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loans = Loan::factory()->approved()->count(11)->sequence(fn ($sequence) => ['loan_amount' => 1000 + $sequence->index + 1])->create();

    $this->actingAs($admin)->get('/admin/loans?status=approved')->assertOk()
        ->assertSee('₱1,010.00')->assertDontSee('₱1,011.00')
        ->assertSee('status=approved&amp;page=2', false);
    $this->actingAs($admin)->get('/admin/loans?status=approved&page=2')->assertOk()->assertSee('₱1,011.00');

    Payment::factory()->count(11)->state(['loan_id' => $loans->first()->loan_id])->sequence(fn ($sequence) => ['payment_amount' => 100 + $sequence->index + 1])->create();

    $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('?page=2', false);
});

test('members cannot open the staff loans and payments pages', function (string $path) {
    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)->get($path)->assertForbidden();
})->with(['/admin/loans', '/admin/payments', '/employee/loans', '/employee/payments']);

test('employees cannot open the admin loans and payments pages', function (string $path) {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get($path)->assertForbidden();
})->with(['/admin/loans', '/admin/payments']);
