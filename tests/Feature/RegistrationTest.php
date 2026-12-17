<?php

use App\Models\User;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Jetstream;

/**
 * @return array<string, mixed>
 */
function validRegistrationData(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Juan',
        'middle_name' => 'Santos',
        'last_name' => 'Dela Cruz',
        'contact_no' => '09171234567',
        'house_no' => '12',
        'street' => 'Rizal Street',
        'barangay' => 'Magugpo Poblacion',
        'city' => 'Tagum City',
        'province' => 'Davao del Norte',
        'zip_code' => '8100',
        'username' => 'juandc',
        'email' => 'juan@example.com',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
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

test('new members can register', function () {
    $response = $this->post('/register', validRegistrationData());

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'juan@example.com')->firstOrFail();

    expect($user)
        ->first_name->toBe('Juan')
        ->middle_name->toBe('Santos')
        ->last_name->toBe('Dela Cruz')
        ->username->toBe('juandc')
        ->role->toBe('member')
        ->acc_status->toBe('active');

    expect($user->member)
        ->not->toBeNull()
        ->contact_no->toBe('09171234567')
        ->house_no->toBe('12')
        ->street->toBe('Rizal Street')
        ->barangay->toBe('Magugpo Poblacion')
        ->city->toBe('Tagum City')
        ->province->toBe('Davao del Norte')
        ->zip_code->toBe('8100');
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('middle name is optional', function () {
    $this->post('/register', validRegistrationData(['middle_name' => '']));

    $this->assertAuthenticated();
    expect(User::firstOrFail()->middle_name)->toBeNull();
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('registration rejects invalid input', function (array $overrides, string $invalidField) {
    $response = $this->post('/register', validRegistrationData($overrides));

    $response->assertSessionHasErrors($invalidField);
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('members', 0);
})->with([
    'missing first name' => [['first_name' => ''], 'first_name'],
    'missing last name' => [['last_name' => ''], 'last_name'],
    'contact number too short' => [['contact_no' => '0917123'], 'contact_no'],
    'contact number not a mobile number' => [['contact_no' => '08171234567'], 'contact_no'],
    'missing house number' => [['house_no' => ''], 'house_no'],
    'missing street' => [['street' => ''], 'street'],
    'missing barangay' => [['barangay' => ''], 'barangay'],
    'missing city' => [['city' => ''], 'city'],
    'missing province' => [['province' => ''], 'province'],
    'zip code not 4 digits' => [['zip_code' => '81000'], 'zip_code'],
    'zip code with letters' => [['zip_code' => '81a0'], 'zip_code'],
    'name with numbers' => [['first_name' => 'Juan123'], 'first_name'],
    'username with spaces' => [['username' => 'juan dc'], 'username'],
    'username with @' => [['username' => 'juan@dc'], 'username'],
    'invalid email' => [['email' => 'not-an-email'], 'email'],
    'password without an uppercase letter' => [['password' => 'password1', 'password_confirmation' => 'password1'], 'password'],
    'password without a number' => [['password' => 'Password', 'password_confirmation' => 'Password'], 'password'],
    'password mismatch' => [['password_confirmation' => 'different'], 'password'],
])->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('usernames can have dots, like the staff accounts', function () {
    $this->post('/register', validRegistrationData(['username' => 'juan.dela-cruz_1']));

    $this->assertAuthenticated();
    expect(User::firstOrFail()->username)->toBe('juan.dela-cruz_1');
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('rejects contact numbers in +63 format', function () {
    $this->post('/register', validRegistrationData(['contact_no' => '+639171234567']))
        ->assertSessionHasErrors(['contact_no' => 'The contact number must be an 11-digit PH mobile number starting with 09, e.g. 09171234567.']);

    $this->assertGuest();
})->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');

test('username and email must be unique', function (string $field) {
    User::factory()->create(['username' => 'juandc', 'email' => 'juan@example.com']);

    $response = $this->post('/register', validRegistrationData());

    $response->assertSessionHasErrors($field);
    $this->assertDatabaseCount('members', 0);
})->with(['username', 'email'])->skip(function () {
    return ! Features::enabled(Features::registration());
}, 'Registration support is not enabled.');
