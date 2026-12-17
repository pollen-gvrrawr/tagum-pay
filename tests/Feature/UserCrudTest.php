<?php

use App\Models\Log;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function newUserInput(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Lorna',
        'middle_name' => '',
        'last_name' => 'Santos',
        'username' => 'cashier01',
        'email' => 'lorna@example.com',
        'role' => 'employee',
        'acc_status' => 'active',
        'password' => 'SecretPass1',
        'password_confirmation' => 'SecretPass1',
    ], $overrides);
}

test('the users list links to add, edit, and delete', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();

    $this->actingAs($admin)->get('/admin/users')->assertOk()
        ->assertSee([
            route('admin.users.create'),
            route('admin.users.edit', $user),
            route('admin.users.destroy', $user),
        ])
        // admins cannot delete their own account
        ->assertDontSee('action="'.route('admin.users.destroy', $admin).'"', false);
});

test('an admin can add a user who can log in right away', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/users/create')->assertOk()->assertSee('Add User');

    $this->actingAs($admin)
        ->post('/admin/users', newUserInput())
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'cashier01 was added as employee.');

    $user = User::where('username', 'cashier01')->first();
    expect($user->role)->toBe('employee')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('SecretPass1', $user->password))->toBeTrue();
    expect(Log::where('user_id', $admin->user_id)->where('action', "Added user #{$user->user_id} (cashier01)")->exists())->toBeTrue();
});

test('a user is validated and nothing is saved when it is wrong', function (array $input, string $field) {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'taken', 'email' => 'taken@example.com']);

    $this->actingAs($admin)
        ->post('/admin/users', newUserInput($input))
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe(1);
})->with([
    'no first name' => [['first_name' => ''], 'first_name'],
    'no last name' => [['last_name' => ''], 'last_name'],
    'username too short' => [['username' => 'ab'], 'username'],
    'username with spaces' => [['username' => 'lorna santos'], 'username'],
    'username already used' => [['username' => 'taken'], 'username'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'email already used' => [['email' => 'taken@example.com'], 'email'],
    'unknown role' => [['role' => 'manager'], 'role'],
    'unknown status' => [['acc_status' => 'banned'], 'acc_status'],
    'no password' => [['password' => '', 'password_confirmation' => ''], 'password'],
    'name with numbers' => [['first_name' => 'Juan123'], 'first_name'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'password without an uppercase letter' => [['password' => 'password1', 'password_confirmation' => 'password1'], 'password'],
    'password without a number' => [['password' => 'Password', 'password_confirmation' => 'Password'], 'password'],
    'passwords do not match' => [['password_confirmation' => 'other-pass'], 'password'],
]);

test('an admin can edit a user and a blank password keeps the old one', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'employee', 'username' => 'cashier01']);
    $oldPassword = $user->password;

    $this->actingAs($admin)->get("/admin/users/{$user->user_id}/edit")->assertOk()->assertSee('cashier01');

    $this->actingAs($admin)
        ->put("/admin/users/{$user->user_id}", newUserInput(['email' => $user->email, 'acc_status' => 'inactive', 'password' => '', 'password_confirmation' => '']))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->acc_status)->toBe('inactive')
        ->and($user->first_name)->toBe('Lorna')
        ->and($user->password)->toBe($oldPassword);
    expect(Log::where('action', "Updated user #{$user->user_id} (cashier01)")->exists())->toBeTrue();
});

test('an admin can change a user password', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'employee']);

    $this->actingAs($admin)
        ->put("/admin/users/{$user->user_id}", newUserInput(['username' => $user->username, 'email' => $user->email, 'password' => 'BrandNewPass1', 'password_confirmation' => 'BrandNewPass1']))
        ->assertSessionHasNoErrors();

    expect(Hash::check('BrandNewPass1', $user->fresh()->password))->toBeTrue();
});

test('admins cannot change their own role or make themselves inactive', function (array $input, string $field) {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->put("/admin/users/{$admin->user_id}", newUserInput(array_merge(['username' => $admin->username, 'email' => $admin->email, 'role' => 'admin', 'password' => '', 'password_confirmation' => ''], $input)))
        ->assertSessionHasErrors($field);

    $admin->refresh();
    expect($admin->role)->toBe('admin')
        ->and($admin->acc_status)->toBe('active');
})->with([
    'role' => [['role' => 'employee'], 'role'],
    'status' => [['acc_status' => 'inactive'], 'acc_status'],
]);

test('an account linked to a member must stay a member', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create();
    $user = User::find($member->user_id);

    $this->actingAs($admin)
        ->put("/admin/users/{$user->user_id}", newUserInput(['username' => $user->username, 'email' => $user->email, 'role' => 'employee', 'password' => '', 'password_confirmation' => '']))
        ->assertSessionHasErrors('role');

    expect($user->fresh()->role)->toBe('member');
});

test('an admin can delete a user with no logged actions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['username' => 'cashier01']);

    $this->actingAs($admin)
        ->delete("/admin/users/{$user->user_id}")
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'cashier01 was deleted.');

    expect(User::find($user->user_id))->toBeNull();
    expect(Log::where('action', "Deleted user #{$user->user_id} (cashier01)")->exists())->toBeTrue();
});

test('admins cannot delete their own account', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->delete("/admin/users/{$admin->user_id}")->assertSessionHas('error');

    expect(User::find($admin->user_id))->not->toBeNull();
});

test('a user with logged actions can be deleted and their logs and member record are kept', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create(['first_name' => 'Juan', 'last_name' => 'Cruz']);
    $user = User::find($member->user_id);
    $user->update(['username' => 'jcruz']);
    Log::create(['user_id' => $user->user_id, 'action' => 'Applied for loan #1', 'date' => now()]);

    $this->actingAs($admin)->delete("/admin/users/{$user->user_id}")->assertSessionHas('status', 'jcruz was deleted.');

    // soft deleted, logs still show the user
    expect(User::find($user->user_id))->toBeNull()
        ->and(User::withTrashed()->find($user->user_id)->deleted_at)->not->toBeNull()
        ->and(Log::where('user_id', $user->user_id)->count())->toBe(1)
        ->and(Member::find($member->member_id)->user_id)->toBe($user->user_id);

    $this->actingAs($admin)->get('/admin/logs')->assertOk()->assertSee(['Applied for loan #1', 'jcruz', 'Deleted account']);
    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertDontSee('jcruz');
});

test('a deleted user keeps their username and email so no one else can take them', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['username' => 'cashier01', 'email' => 'cashier01@example.com']);

    $this->actingAs($admin)->delete("/admin/users/{$user->user_id}")->assertSessionHas('status', 'cashier01 was deleted.');

    $deleted = User::withTrashed()->find($user->user_id);

    expect($deleted->username)->toBe('cashier01')
        ->and($deleted->email)->toBe('cashier01@example.com');

    $this->actingAs($admin)
        ->post('/admin/users', newUserInput(['username' => 'cashier01', 'email' => 'cashier01@example.com']))
        ->assertSessionHasErrors(['username', 'email']);

    expect(User::withTrashed()->where('username', 'cashier01')->count())->toBe(1);
});

test('a deleted user can no longer log in', function () {
    $user = User::factory()->create(['username' => 'jcruz']);
    $user->delete();

    $this->post('/login', ['login' => 'jcruz', 'password' => 'password'])->assertSessionHasErrors();

    $this->assertGuest();
});

test('employees cannot manage users', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $user = User::factory()->create();

    $this->actingAs($employee)->get('/admin/users/create')->assertForbidden();
    $this->actingAs($employee)->post('/admin/users', newUserInput())->assertForbidden();
    $this->actingAs($employee)->delete("/admin/users/{$user->user_id}")->assertForbidden();

    expect(User::count())->toBe(2);
});

test('users can be searched by name, username, or email, ignoring upper and lower case', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'boss01']);
    User::factory()->create(['first_name' => 'Lorna', 'last_name' => 'Santos', 'username' => 'cashier01', 'email' => 'lorna@example.com']);
    User::factory()->create(['first_name' => 'Pedro', 'last_name' => 'Cruz', 'username' => 'pedroc', 'email' => 'pedro@example.com']);

    foreach (['LORNA', 'lorna santos', 'Cashier', 'lorna@example'] as $search) {
        $this->actingAs($admin)->get('/admin/users?search='.urlencode($search))->assertOk()
            ->assertSee('cashier01')
            ->assertDontSee('pedroc');
    }

    $this->actingAs($admin)->get('/admin/users?search=nobody-has-this')->assertOk()
        ->assertSee('No users match these filters.');
});

test('users can be filtered by role and account status', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'boss01']);
    User::factory()->create(['role' => 'employee', 'username' => 'cashier01']);
    User::factory()->create(['role' => 'employee', 'username' => 'oldcashier', 'acc_status' => 'inactive']);
    User::factory()->create(['role' => 'member', 'username' => 'juandc']);

    $this->actingAs($admin)->get('/admin/users?role=employee')->assertOk()
        ->assertSee(['cashier01', 'oldcashier'])
        ->assertDontSee('juandc')
        ->assertDontSee('boss01</td>', false);

    $this->actingAs($admin)->get('/admin/users?role=employee&acc_status=inactive')->assertOk()
        ->assertSee('oldcashier')
        ->assertDontSee('cashier01');

    // a mistyped role is ignored
    $this->actingAs($admin)->get('/admin/users?role=manager')->assertOk()->assertSee(['cashier01', 'juandc']);
});

test('users can be sorted by a column', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'mmm']);
    User::factory()->create(['username' => 'aaa']);
    User::factory()->create(['username' => 'zzz']);

    $this->actingAs($admin)->get('/admin/users?sort=username&direction=desc')->assertOk()
        ->assertSeeInOrder(['zzz', 'mmm', 'aaa']);

    // a column that cannot be sorted falls back to the ID
    $this->actingAs($admin)->get('/admin/users?sort=password')->assertOk()
        ->assertSeeInOrder(['mmm', 'aaa', 'zzz']);
});
