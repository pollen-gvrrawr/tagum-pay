<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Jetstream;

function validRegistration(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Juan',
        'middle_name' => 'Santos',
        'last_name' => 'Dela Cruz',
        'contact_no' => '09171234567',
        'house_no' => '123',
        'street' => 'Rizal St.',
        'barangay' => 'Magugpo Poblacion',
        'city' => 'Tagum City',
        'province' => 'Davao del Norte',
        'zip_code' => '8100',
        'username' => 'JuanDC',
        'email' => 'Juan@Example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ], $overrides);
}

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('registration screen cannot be rendered if support is disabled', function () {
    $response = $this->get('/register');

    $response->assertStatus(404);
})->skip(function () {
    return Features::enabled(Features::registration());
}, 'Registration support is enabled.');

test('new users can register as members', function () {
    $response = $this->post('/register', validRegistration());

    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false))
        ->assertSessionHas('success', 'Member account created');

    $user = User::where('username', 'juandc')->first();

    expect($user)->not->toBeNull()
        ->email->toBe('juan@example.com')
        ->role->toBe('member')
        ->acc_status->toBe('active')
        ->name->toBe('Juan S. Dela Cruz');

    expect($user->member)->not->toBeNull()
        ->contact_no->toBe('09171234567')
        ->city->toBe('Tagum City');
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('new users must verify their email before seeing the dashboard', function () {
    Notification::fake();

    $this->post('/register', validRegistration());

    $user = User::where('username', 'juandc')->first();

    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get('/dashboard')->assertRedirect(route('verification.notice', absolute: false));
});

test('registration cannot set a role other than member', function () {
    $this->post('/register', validRegistration(['role' => 'admin']));

    expect(User::where('username', 'juandc')->value('role'))->toBe('member');
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('registration validates member details', function () {
    User::factory()->create(['username' => 'taken', 'email' => 'taken@example.com']);

    $this->post('/register', validRegistration([
        'first_name' => 'Juan123',
        'username' => 'TAKEN',
        'email' => 'taken@example.com',
        'contact_no' => '12345',
        'zip_code' => '81000',
    ]))->assertSessionHasErrors(['first_name', 'username', 'email', 'contact_no', 'zip_code']);

    $this->assertGuest();
    expect(Member::count())->toBe(0);
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');
