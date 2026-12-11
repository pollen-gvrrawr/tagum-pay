<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200)->assertSee('Username or email');
});

test('users can authenticate with their email', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can authenticate with their username', function () {
    $user = User::factory()->create(['username' => 'juandelacruz']);

    $response = $this->post('/login', [
        'login' => 'juandelacruz',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('username login is case-insensitive', function () {
    $user = User::factory()->create(['username' => 'juandelacruz']);

    $this->post('/login', [
        'login' => 'JuanDelaCruz',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('accounts stored in mixed case can log in', function (string $login) {
    $user = User::factory()->create(['username' => 'JuanDC', 'email' => 'Juan@Example.com']);

    $this->post('/login', [
        'login' => $login,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
})->with(['JuanDC', 'juandc', 'Juan@Example.com', 'juan@example.com']);

test('users cannot authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'login' => $user->username,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors(['login' => 'The username, email, or password you entered is incorrect. Please try again.']);

    $this->assertGuest();
});

test('failed logins show a friendly popup instead of a validation error', function () {
    $user = User::factory()->create();

    $this->from('/login')->followingRedirects()
        ->post('/login', ['login' => $user->username, 'password' => 'wrong-password'])
        ->assertSee('Unable to log in')
        ->assertDontSee('Validation Error');

    $this->from('/login')->followingRedirects()
        ->post('/login', ['login' => '', 'password' => ''])
        ->assertSee('Missing details');
});

test('a deleted account gets the same message as a wrong password', function () {
    $user = User::factory()->create(['password' => bcrypt('password')]);
    $user->delete();

    $this->post('/login', [
        'login' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors(['login' => 'The username, email, or password you entered is incorrect. Please try again.']);

    $this->assertGuest();
});

test('inactive users cannot log in', function () {
    $user = User::factory()->create(['acc_status' => 'inactive']);

    $this->post('/login', [
        'login' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors(['login' => 'Your account is inactive. Please contact the TagumPay administrator.']);

    $this->assertGuest();
});

test('inactive status is not revealed when the password is wrong', function () {
    $user = User::factory()->create(['acc_status' => 'inactive']);

    $this->post('/login', [
        'login' => $user->username,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors(['login' => __('auth.failed')]);

    $this->assertGuest();
});

test('users with two factor enabled are sent to the challenge screen', function () {
    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->post('/login', [
        'login' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login', absolute: false));

    $this->assertGuest();
});

test('login is blocked after too many failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['login' => $user->username, 'password' => 'wrong-password']);
    }

    $this->post('/login', ['login' => $user->username, 'password' => 'password'])
        ->assertStatus(429);

    $this->assertGuest();
});

test('logging out redirects to the login page', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('login fields are required', function () {
    $this->post('/login', ['login' => '', 'password' => ''])
        ->assertSessionHasErrors([
            'login' => 'Please enter your username or email address.',
            'password' => 'Please enter your password.',
        ]);

    $this->assertGuest();
});
