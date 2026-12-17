<?php

use App\Models\Loan;
use App\Models\Member;
use App\Models\User;

test('a page that does not exist shows the fallback page', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertSee(['Page not found', 'Go to login']);
});

test('logged in users are sent back to their dashboard from the fallback page', function () {
    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)->get('/member/nothing-here')
        ->assertNotFound()
        ->assertSee(['Page not found', route('dashboard')]);
});

test('a record that does not exist shows the fallback page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/loans/9999/edit')
        ->assertNotFound()
        ->assertSee('Page not found');
});

test('a page for another role looks like a page that does not exist', function (string $role, string $url) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get($url)
        ->assertNotFound()
        ->assertSee(['Page not found', 'Go to my dashboard'])
        ->assertDontSee('access');
})->with([
    'member opening admin users' => ['member', '/admin/users'],
    'member opening employee loans' => ['member', '/employee/loans'],
    'employee opening admin logs' => ['employee', '/admin/logs'],
    'admin opening member loans' => ['admin', '/member/loans'],
]);

test("another member's loan looks the same as a loan that does not exist", function () {
    $loan = Loan::factory()->create();
    $otherMember = Member::factory()->create();
    $otherUser = User::find($otherMember->user_id);

    $this->actingAs($otherUser)->get("/member/loans/{$loan->loan_id}")->assertNotFound()->assertSee('Page not found');
    $this->actingAs($otherUser)->get('/member/loans/9999')->assertNotFound()->assertSee('Page not found');
});
