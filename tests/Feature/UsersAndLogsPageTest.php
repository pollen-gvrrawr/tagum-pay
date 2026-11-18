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

test('logs can be searched by action or by user, ignoring upper and lower case', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'adminuser']);
    $employee = User::factory()->create(['role' => 'employee', 'username' => 'cashier01', 'first_name' => 'Lorna']);

    Log::create(['user_id' => $admin->user_id, 'action' => 'Added member #3', 'date' => now()]);
    Log::create(['user_id' => $employee->user_id, 'action' => 'Recorded payment #7 of ₱500.00 on loan #2', 'date' => now()]);

    $this->actingAs($admin)->get('/admin/logs?search=PAYMENT')->assertOk()
        ->assertSee('Recorded payment #7')
        ->assertDontSee('Added member #3');

    $this->actingAs($admin)->get('/admin/logs?search=Cashier')->assertOk()
        ->assertSee('Recorded payment #7')
        ->assertDontSee('Added member #3');

    $this->actingAs($admin)->get('/admin/logs?search=lorna')->assertOk()
        ->assertSee('Recorded payment #7')
        ->assertDontSee('Added member #3');
});

test('logs can be filtered from one date to another', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Log::create(['user_id' => $admin->user_id, 'action' => 'October action', 'date' => '2026-10-20 09:00:00']);
    Log::create(['user_id' => $admin->user_id, 'action' => 'Early November action', 'date' => '2026-11-02 15:30:00']);
    Log::create(['user_id' => $admin->user_id, 'action' => 'Late November action', 'date' => '2026-11-15 08:00:00']);

    $this->actingAs($admin)->get('/admin/logs?from=2026-11-01&to=2026-11-10')->assertOk()
        ->assertSee('Early November action')
        ->assertDontSee('October action')
        ->assertDontSee('Late November action')
        ->assertSee('Nov 1, 2026')
        ->assertSee('Nov 10, 2026');

    // only a From date: everything on or after it
    $this->actingAs($admin)->get('/admin/logs?from=2026-11-02')->assertOk()
        ->assertSee('Early November action')
        ->assertSee('Late November action')
        ->assertDontSee('October action');

    // dates picked the wrong way around are swapped
    $this->actingAs($admin)->get('/admin/logs?from=2026-11-10&to=2026-11-01')->assertOk()
        ->assertSee('Early November action')
        ->assertDontSee('Late November action');
});

test('a broken date in the logs filter is ignored', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Log::create(['user_id' => $admin->user_id, 'action' => 'Approved loan #5', 'date' => now()]);

    $this->actingAs($admin)->get('/admin/logs?from=not-a-date&to=2026-99-99')->assertOk()
        ->assertSee('Approved loan #5');
});

test('logs page shows a message when no logs match the filters', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Log::create(['user_id' => $admin->user_id, 'action' => 'Approved loan #5', 'date' => now()]);

    $this->actingAs($admin)->get('/admin/logs?search=nothing-matches-this')->assertOk()
        ->assertSee('No logs match these filters.');
});

test('the logs search and dates stay in the page links', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    for ($i = 1; $i <= 11; $i++) {
        Log::create(['user_id' => $admin->user_id, 'action' => 'Payment number '.$i, 'date' => now()->subMinutes($i)]);
    }

    $this->actingAs($admin)->get('/admin/logs?search=payment&from='.today()->subDay()->toDateString())->assertOk()
        ->assertSee('search=payment', false)
        ->assertSee('page=2', false);
});

test('employees cannot open the logs page', function () {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get('/admin/logs?search=payment')->assertForbidden();
});
