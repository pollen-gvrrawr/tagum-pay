<?php

use App\Models\Log;
use App\Models\User;
use Laravel\Jetstream\Features;

test('logging in is recorded in the logs', function () {
    $user = User::factory()->create(['username' => 'jcruz']);

    $this->post('/login', ['login' => 'jcruz', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
    expect(Log::where('user_id', $user->user_id)->where('action', 'Logged in')->count())->toBe(1);
});

test('logging out is recorded in the logs', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
    expect(Log::where('user_id', $user->user_id)->where('action', 'Logged out')->count())->toBe(1);
});

test('a wrong password is not recorded as a login', function () {
    User::factory()->create(['username' => 'jcruz']);

    $this->post('/login', ['login' => 'jcruz', 'password' => 'wrong-password']);

    $this->assertGuest();
    expect(Log::count())->toBe(0);
});

test('registering, updating the profile, and changing the password are recorded in the logs', function () {
    $this->post('/register', [
        'first_name' => 'Juan',
        'last_name' => 'Cruz',
        'username' => 'jcruz',
        'email' => 'jcruz@example.com',
        'contact_no' => '09171234567',
        'house_no' => '12',
        'street' => 'Rizal Street',
        'barangay' => 'Magugpo Poblacion',
        'city' => 'Tagum City',
        'province' => 'Davao del Norte',
        'zip_code' => '8100',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms' => true,
    ]);

    $user = User::where('username', 'jcruz')->first();

    $this->actingAs($user)->put('/user/profile-information', [
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'username' => 'jcruz',
        'email' => 'jcruz@example.com',
    ]);

    $this->actingAs($user)->put('/user/password', [
        'current_password' => 'Password123!',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ]);

    expect(Log::where('user_id', $user->user_id)->orderBy('log_id')->pluck('action')->all())->toBe([
        "Registered as a member (user #{$user->user_id})",
        'Updated own profile',
        'Changed own password',
    ]);
});

test('users cannot delete their own account from the profile page', function () {
    $member = User::factory()->create(['role' => 'member']);

    expect(Features::hasAccountDeletionFeatures())->toBeFalse();

    $this->actingAs($member)->get('/user/profile')->assertOk()->assertDontSee('Delete Account');
});

test('the logs can be sorted by a column and are newest first by default', function () {
    $admin = User::factory()->create(['role' => 'admin', 'first_name' => 'Ana', 'last_name' => 'Bautista']);
    $employee = User::factory()->create(['role' => 'employee', 'first_name' => 'Carlo', 'last_name' => 'Zamora']);
    Log::create(['user_id' => $employee->user_id, 'action' => 'Approved loan #1', 'date' => '2026-11-01 09:00:00']);
    Log::create(['user_id' => $admin->user_id, 'action' => 'Deleted user #9', 'date' => '2026-11-10 09:00:00']);

    $actions = fn (string $url) => $this->actingAs($admin)->get($url)->assertOk()->viewData('logs')->pluck('action')->all();

    expect($actions('/admin/logs'))->toBe(['Deleted user #9', 'Approved loan #1'])
        ->and($actions('/admin/logs?sort=date&direction=asc'))->toBe(['Approved loan #1', 'Deleted user #9'])
        ->and($actions('/admin/logs?sort=user&direction=desc'))->toBe(['Approved loan #1', 'Deleted user #9'])
        ->and($actions('/admin/logs?sort=action&direction=asc'))->toBe(['Approved loan #1', 'Deleted user #9'])
        ->and($actions('/admin/logs?sort=not-a-column'))->toBe(['Deleted user #9', 'Approved loan #1']);
});
