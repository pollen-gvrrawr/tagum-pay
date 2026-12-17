<?php

use App\Models\User;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;

test('current profile information is available', function () {
    $this->actingAs($user = User::factory()->create());

    $component = Livewire::test(UpdateProfileInformationForm::class);

    expect($component->state['first_name'])->toEqual($user->first_name);
    expect($component->state['username'])->toEqual($user->username);
    expect($component->state['email'])->toEqual($user->email);
});

test('profile information can be updated', function () {
    $this->actingAs($user = User::factory()->create());

    Livewire::test(UpdateProfileInformationForm::class)
        ->set('state', [
            'first_name' => 'Maria',
            'middle_name' => null,
            'last_name' => 'Clara',
            'username' => 'MariaClara',
            'email' => 'test@example.com',
        ])
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->fresh())
        ->name->toEqual('Maria Clara')
        ->username->toEqual('mariaclara')
        ->email->toEqual('test@example.com');
});

test('profile username must be unique', function () {
    User::factory()->create(['username' => 'taken']);
    $this->actingAs($user = User::factory()->create());

    Livewire::test(UpdateProfileInformationForm::class)
        ->set('state', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'username' => 'taken',
            'email' => $user->email,
        ])
        ->call('updateProfileInformation')
        ->assertHasErrors(['username']);
});

test('users with a dot in their username can save their profile', function () {
    $this->actingAs($user = User::factory()->create(['username' => 'ong.jeremiah']));

    Livewire::test(UpdateProfileInformationForm::class)
        ->set('state', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'username' => 'ong.jeremiah',
            'email' => 'new.email@example.com',
        ])
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->fresh())
        ->username->toEqual('ong.jeremiah')
        ->email->toEqual('new.email@example.com');
});

test('profile username cannot have spaces or symbols', function (string $username) {
    $this->actingAs($user = User::factory()->create());

    Livewire::test(UpdateProfileInformationForm::class)
        ->set('state', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'username' => $username,
            'email' => $user->email,
        ])
        ->call('updateProfileInformation')
        ->assertHasErrors(['username' => 'regex']);
})->with(['maria clara', 'maria@clara']);

test('a profile with a 3 letter username can be saved', function () {
    $this->actingAs($user = User::factory()->create(['username' => 'ong']));

    Livewire::test(UpdateProfileInformationForm::class)
        ->set('state', [
            'first_name' => 'Jeremiah',
            'last_name' => 'Ong',
            'username' => 'ong',
            'email' => $user->email,
        ])
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->fresh()->first_name)->toBe('Jeremiah');
});
