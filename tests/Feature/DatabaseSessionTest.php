<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['session.driver' => 'database']);
});

test('logging in saves the session in the sessions table for that user', function () {
    $user = User::factory()->create(['role' => 'member']);

    $this->post('/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $session = DB::table('sessions')->where('user_id', $user->user_id)->sole();

    expect($session->ip_address)->not->toBeNull()
        ->and($session->last_activity)->toBeGreaterThan(0);
});

test('logging out removes the user from the sessions table', function () {
    $user = User::factory()->create(['role' => 'member']);

    $this->post('/login', ['login' => $user->username, 'password' => 'password']);
    $sessionId = DB::table('sessions')->where('user_id', $user->user_id)->value('id');

    // send the session cookie back, like a browser does
    $this->withCookie(config('session.cookie'), $sessionId)->post('/logout')->assertRedirect();

    expect(DB::table('sessions')->where('user_id', $user->user_id)->count())->toBe(0);
});
