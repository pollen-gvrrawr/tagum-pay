<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;

test('each role sees its own dashboard', function (string $role, string $visibleText, string $hiddenText) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->followingRedirects()
        ->get('/dashboard')
        ->assertOk()
        ->assertSee($visibleText)
        ->assertDontSee($hiddenText);
})->with([
    'admin' => ['admin', 'Admin Dashboard', 'Apply for a Loan'],
    'employee' => ['employee', 'Employee Dashboard', 'Admin Dashboard'],
    'member' => ['member', 'Apply for a Loan', 'Pending Applications'],
]);

test('admin dashboard shows the summary cards and the full sidebar', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee(['Total Members', 'Active Loans', 'Pending Applications', 'Total Collected', 'Outstanding Balance', 'System Users'])
        ->assertSee(['Members', 'Loans', 'Loan Types', 'Payments', 'Users', 'Logs']);
});

test('employee sidebar has no Users or Logs links', function () {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)
        ->get('/employee/dashboard')
        ->assertOk()
        ->assertSee(['Members', 'Loans', 'Loan Types', 'Payments'])
        ->assertDontSee(['Administration', 'System Users', '>Users<', '>Logs<'], false)
        ->assertDontSeeText('Logs');
});

test('guest pages render exactly one doctype', function (string $path) {
    expect(substr_count($this->get($path)->assertOk()->getContent(), '<!DOCTYPE html>'))->toBe(1);
})->with(['/login', '/register', '/forgot-password']);

test('logged in pages render exactly one doctype', function (string $path) {
    $response = $this->actingAs(User::factory()->create())->get($path)->assertOk();

    expect(substr_count($response->getContent(), '<!DOCTYPE html>'))->toBe(1);
})->with(['/member/dashboard', '/user/profile', '/user/confirm-password']);

test('admin and employee dashboards render exactly one doctype', function (string $role) {
    $response = $this->actingAs(User::factory()->create(['role' => $role]))->get("/{$role}/dashboard")->assertOk();

    expect(substr_count($response->getContent(), '<!DOCTYPE html>'))->toBe(1);
})->with(['admin', 'employee']);

test('the seeder creates one verified account per role and can run twice', function () {
    $this->seed();
    $this->seed();

    expect(User::orderBy('username')->pluck('role', 'username')->all())->toBe([
        'admin' => 'admin',
        'employee' => 'employee',
        'testuser' => 'member',
    ]);

    expect(User::whereNull('email_verified_at')->count())->toBe(0);
});

test('member dashboard shows their balance, payments, and active loans', function () {
    $member = Member::factory()->create();
    $tuition = LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);
    // 10,000 at 5% = 10,500 to pay, 4,200 already paid
    $loan = Loan::factory()->approved()->create([
        'borrower_id' => $member->member_id,
        'loan_type_id' => $tuition->loan_type_id,
        'loan_amount' => 10000,
        'interest_rate' => 5,
        'outstanding_balance' => 6300,
    ]);
    Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 4200]);
    Loan::factory()->create(['borrower_id' => $member->member_id]);

    // another member's loan is not counted
    Loan::factory()->approved()->create(['outstanding_balance' => 99999]);

    $this->actingAs(User::find($member->user_id))
        ->get('/member/dashboard')
        ->assertOk()
        ->assertSee(['Remaining Balance', '₱6,300.00', 'Total Paid', '₱4,200.00', 'Awaiting Approval'])
        ->assertSee(['Tuition Fee Loan', '40% paid off', 'Recent Payments'])
        ->assertDontSee('₱99,999.00');
});

test('member dashboard asks to set up the member profile when there is none', function () {
    $user = User::factory()->create(['role' => 'member']);

    $this->actingAs($user)
        ->get('/member/dashboard')
        ->assertOk()
        ->assertSee('Your member profile is not set up yet')
        ->assertDontSee('Remaining Balance');
});
