<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\User;

/**
 * @return array<string, string|null>
 */
function memberFormInput(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Maria',
        'middle_name' => 'Santos',
        'last_name' => 'Reyes',
        'contact_no' => '09171234567',
        'house_no' => '45',
        'street' => 'Apitong Street',
        'barangay' => 'Visayan Village',
        'city' => 'Tagum City',
        'province' => 'Davao del Norte',
        'zip_code' => '8100',
        'user_id' => null,
    ], $overrides);
}

test('the members list links to add, edit, and delete', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create();

    $this->actingAs($staff)->get("/{$role}/members")->assertOk()
        ->assertSee([
            route("{$role}.members.create"),
            route("{$role}.members.edit", $member),
            route("{$role}.members.destroy", $member),
        ]);
})->with(['admin', 'employee']);

test('staff can add a member', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);

    $this->actingAs($staff)->get("/{$role}/members/create")->assertOk()->assertSee(['Personal Information', 'Address', 'Login Account']);

    $response = $this->actingAs($staff)->post("/{$role}/members", memberFormInput());

    $member = Member::sole();
    $response->assertRedirect(route("{$role}.members.edit", $member))->assertSessionHas('status');

    expect($member->only(['first_name', 'last_name', 'contact_no', 'zip_code', 'user_id']))->toBe([
        'first_name' => 'Maria',
        'last_name' => 'Reyes',
        'contact_no' => '09171234567',
        'zip_code' => '8100',
        'user_id' => null,
    ]);
    expect(Log::where('user_id', $staff->user_id)->where('action', "Added member #{$member->member_id}")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('a new member can be linked to a member account without a profile', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $account = User::factory()->create(['role' => 'member', 'username' => 'freeaccount']);
    $takenAccount = User::find(Member::factory()->create()->user_id);

    $this->actingAs($admin)->get('/admin/members/create')->assertOk()
        ->assertSee('freeaccount')
        ->assertDontSee($takenAccount->username);

    $this->actingAs($admin)->post('/admin/members', memberFormInput(['user_id' => $account->user_id]))->assertSessionHasNoErrors();

    expect(Member::where('user_id', $account->user_id)->exists())->toBeTrue();
});

test('the member form is validated', function (array $input, string $field) {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/members', memberFormInput($input))->assertSessionHasErrors($field);

    expect(Member::count())->toBe(0);
})->with([
    'missing first name' => [['first_name' => ''], 'first_name'],
    'missing last name' => [['last_name' => ''], 'last_name'],
    'bad contact number' => [['contact_no' => '12345'], 'contact_no'],
    'contact number in +63 format' => [['contact_no' => '+639171234567'], 'contact_no'],
    'name with numbers' => [['first_name' => 'Juan123'], 'first_name'],
    'missing street' => [['street' => ''], 'street'],
    'zip code not 4 digits' => [['zip_code' => '81000'], 'zip_code'],
    'unknown account' => [['user_id' => 9999], 'user_id'],
]);

test('the member form shows a friendly message when a name is too long', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post('/admin/members', memberFormInput(['first_name' => str_repeat('a', 256)]))
        ->assertSessionHasErrors(['first_name' => 'First name must not be more than 255 characters.']);
});

test('a member cannot be linked to a staff account or one that is already taken', function (string $accountKind) {
    $admin = User::factory()->create(['role' => 'admin']);
    $account = $accountKind === 'employee'
        ? User::factory()->create(['role' => 'employee'])
        : User::find(Member::factory()->create()->user_id);

    $this->actingAs($admin)->post('/admin/members', memberFormInput(['user_id' => $account->user_id]))->assertSessionHasErrors('user_id');
})->with(['employee', 'already linked']);

test('the member page shows their details, account, and loans', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['first_name' => 'Maria', 'contact_no' => '09998887777']);
    Loan::factory()->state(['borrower_id' => $member->member_id])->create(['loan_amount' => 12345]);

    $this->actingAs($staff)->get("/{$role}/members/{$member->member_id}/edit")->assertOk()
        ->assertSee(['Maria', '09998887777', User::find($member->user_id)->username, '₱12,345.00', 'pending', 'Save Changes', route("{$role}.loans.edit", Loan::sole()->loan_id)]);
})->with(['admin', 'employee']);

test('staff can edit a member and keep their linked account', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create();

    $this->actingAs($staff)->get("/{$role}/members/{$member->member_id}/edit")->assertOk()
        ->assertSee(['Save Changes', $member->first_name, User::find($member->user_id)->username]);

    $this->actingAs($staff)
        ->put("/{$role}/members/{$member->member_id}", memberFormInput(['contact_no' => '09181112222', 'user_id' => $member->user_id]))
        ->assertRedirect(route("{$role}.members.edit", $member));

    $member->refresh();
    expect($member->contact_no)->toBe('09181112222')
        ->and($member->street)->toBe('Apitong Street')
        ->and(Log::where('action', "Updated member #{$member->member_id}")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('editing can unlink a member from their account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create();

    $this->actingAs($admin)->put("/admin/members/{$member->member_id}", memberFormInput(['user_id' => null]))->assertSessionHasNoErrors();

    expect($member->refresh()->user_id)->toBeNull();
});

test('staff can delete a member without loans', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Reyes']);
    $account = User::find($member->user_id);

    $this->actingAs($staff)->delete("/{$role}/members/{$member->member_id}")
        ->assertRedirect(route("{$role}.members.index"))
        ->assertSessionHas('status', 'Maria Reyes was deleted.');

    // soft deleted, the login account stays linked for when it is restored
    expect(Member::count())->toBe(0)
        ->and(Member::withTrashed()->find($member->member_id)->user_id)->toBe($account->user_id)
        ->and($account->fresh())->not->toBeNull()
        ->and(Log::where('action', "Deleted member #{$member->member_id} (Maria Reyes)")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('an employee cannot delete a member with loans', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $loan = Loan::factory()->paid()->create();

    $this->actingAs($employee)->delete("/employee/members/{$loan->borrower_id}")
        ->assertRedirect(route('employee.members.index'))
        ->assertSessionHas('error');

    expect(Member::whereKey($loan->borrower_id)->exists())->toBeTrue()
        ->and($loan->fresh())->not->toBeNull();
});

test('an admin can delete a member with loans and the loans are kept', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create(['first_name' => 'Maria', 'last_name' => 'Reyes']);
    $loan = Loan::factory()->paid()->state(['borrower_id' => $member->member_id])->create();

    $this->actingAs($admin)->delete("/admin/members/{$member->member_id}")
        ->assertSessionHas('status', 'Maria Reyes was deleted.');

    // the member is hidden, but the loan still shows who borrowed
    expect(Member::find($member->member_id))->toBeNull()
        ->and($loan->fresh())->not->toBeNull();

    $this->actingAs($admin)->get('/admin/loans')->assertOk()->assertSee('Maria');
    expect($this->actingAs($admin)->get('/admin/members')->viewData('members')->pluck('member_id')->all())->not->toContain($member->member_id);
});

test('a deleted member cannot get a new loan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create();
    $member->delete();

    $this->actingAs($admin)->post('/admin/loans', [
        'borrower_id' => $member->member_id,
        'loan_type_id' => LoanType::factory()->create()->loan_type_id,
        'loan_amount' => '20000',
        'loan_term' => 12,
    ])->assertSessionHasErrors('borrower_id');

    expect(Loan::count())->toBe(0);
});

test('members cannot manage members', function (string $method, string $path) {
    $memberUser = User::factory()->create(['role' => 'member']);
    $member = Member::factory()->create();

    $this->actingAs($memberUser)->call($method, str_replace('{id}', (string) $member->member_id, $path), memberFormInput())->assertNotFound();
    expect(Member::count())->toBe(1);
})->with([
    ['GET', '/admin/members/create'],
    ['POST', '/employee/members'],
    ['GET', '/employee/members/{id}/edit'],
    ['PUT', '/employee/members/{id}'],
    ['DELETE', '/admin/members/{id}'],
]);

test('opening a member that does not exist shows a not found page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/members/9999/edit')->assertNotFound();
});
