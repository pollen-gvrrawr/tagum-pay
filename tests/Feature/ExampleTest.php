<?php

use App\Models\User;

it('sends visitors from the home page to the login page', function () {
    $this->get('/')->assertRedirect('/login');
});

it('sends logged in users from the home page to the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->followingRedirects()
        ->get('/')
        ->assertOk()
        ->assertSee('What you can do');
});
