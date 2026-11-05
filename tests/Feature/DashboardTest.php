<?php

use App\Models\User;

test('each role sees its own dashboard cards', function (string $role, string $visibleCard, string $hiddenCard) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee($visibleCard)
        ->assertDontSee($hiddenCard);
})->with([
    'admin' => ['admin', 'Activity logs', 'Apply for a loan'],
    'employee' => ['employee', 'Review applications', 'Activity logs'],
    'member' => ['member', 'Apply for a loan', 'Manage users'],
]);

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
