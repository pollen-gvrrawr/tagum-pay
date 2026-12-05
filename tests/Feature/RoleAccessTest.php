<?php

use App\Models\User;

test('logging in sends each role to its own dashboard', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->post('/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->get('/dashboard')->assertRedirect(route("{$role}.dashboard"));
})->with(['admin', 'employee', 'member']);

test('a user with an unknown role cannot open the dashboard', function () {
    $user = User::factory()->create(['role' => 'guest']);

    $this->actingAs($user)->get('/dashboard')->assertForbidden();
});

test('each role can open its own pages', function (string $role, array $paths) {
    $user = User::factory()->create(['role' => $role]);

    foreach ($paths as $path) {
        $this->actingAs($user)->get($path)->assertOk();
    }
})->with([
    'admin' => ['admin', ['/admin/dashboard', '/admin/members', '/admin/loans', '/admin/loan-types', '/admin/payments', '/admin/users', '/admin/logs']],
    'employee' => ['employee', ['/employee/dashboard', '/employee/members', '/employee/loans', '/employee/loan-types', '/employee/payments']],
    'member' => ['member', ['/member/dashboard', '/member/loans', '/member/loans/apply']],
]);

test('users cannot open pages for another role', function (string $role, string $path) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get($path)->assertForbidden();
})->with([
    'employee on admin users' => ['employee', '/admin/users'],
    'employee on admin logs' => ['employee', '/admin/logs'],
    'employee on admin dashboard' => ['employee', '/admin/dashboard'],
    'employee on member loan form' => ['employee', '/member/loans/apply'],
    'member on admin dashboard' => ['member', '/admin/dashboard'],
    'member on employee loans' => ['member', '/employee/loans'],
    'admin on member loan form' => ['admin', '/member/loans/apply'],
]);

test('guests are sent to the login page', function () {
    $this->get('/admin/dashboard')->assertRedirect('/login');
});

test('member sidebar links to the loan form and loan status pages only', function () {
    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)
        ->get('/member/dashboard')
        ->assertOk()
        ->assertSee([route('member.loans.create'), route('member.loans.index')])
        ->assertDontSee(['Loan Types', 'Payments', 'Administration']);
});

test('a user made inactive while logged in is logged out', function () {
    $user = User::factory()->create(['role' => 'employee']);

    $this->actingAs($user)->get('/employee/dashboard')->assertOk();

    $user->update(['acc_status' => 'inactive']);

    $this->get('/employee/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest('web');
});
