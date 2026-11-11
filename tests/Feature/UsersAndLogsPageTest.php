<?php

use App\Models\Log;
use App\Models\User;

test('users page lists every user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = User::factory()->create(['username' => 'juandc', 'role' => 'member']);

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Date Created')
        ->assertSee($admin->username)
        ->assertSee($member->username);
});

test('logs page shows each action with the user who did it', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'adminuser']);

    Log::create([
        'user_id' => $admin->user_id,
        'action' => 'Approved loan #5',
        'date' => now(),
    ]);

    $this->actingAs($admin)
        ->get('/admin/logs')
        ->assertOk()
        ->assertSee('Approved loan #5')
        ->assertSee('adminuser');
});

test('logs page shows a message when there are no logs', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/logs')
        ->assertOk()
        ->assertSee('No activity has been logged yet.');
});

test('sidebar links to the users and logs pages for admins', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertSee(route('admin.users.index'))
        ->assertSee(route('admin.logs.index'));
});

test('users and logs pages show 10 rows per page', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'firstadmin']);
    User::factory()->count(10)->create();

    for ($i = 1; $i <= 11; $i++) {
        Log::create(['user_id' => $admin->user_id, 'action' => 'Action number '.$i, 'date' => now()->subMinutes($i)]);
    }

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('firstadmin')->assertSee('?page=2', false);
    $this->actingAs($admin)->get('/admin/users?page=2')->assertOk()->assertDontSee('firstadmin');

    $this->actingAs($admin)->get('/admin/logs')->assertOk()->assertSee('Action number 10')->assertDontSee('Action number 11');
    $this->actingAs($admin)->get('/admin/logs?page=2')->assertOk()->assertSee('Action number 11');
});
