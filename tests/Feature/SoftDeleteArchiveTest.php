<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;

test('a deleted loan type goes to the archive and can be restored', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loanType = LoanType::factory()->create(['loan_type_name' => 'Thesis Loan']);

    $this->actingAs($staff)->delete("/{$role}/loan-types/{$loanType->loan_type_id}");

    $this->assertSoftDeleted($loanType);
    $this->actingAs($staff)->get("/{$role}/loan-types")->assertDontSee(route("{$role}.loan-types.edit", $loanType));
    $this->actingAs($staff)->get("/{$role}/loan-types/archived")->assertOk()
        ->assertSee(['Thesis Loan', route("{$role}.loan-types.restore", $loanType->loan_type_id)]);

    $this->actingAs($staff)->post("/{$role}/loan-types/{$loanType->loan_type_id}/restore")
        ->assertRedirect(route("{$role}.loan-types.archived"))
        ->assertSessionHas('status', 'Thesis Loan was restored.');

    $this->assertNotSoftDeleted($loanType);
    $this->actingAs($staff)->get("/{$role}/loan-types")->assertSee(route("{$role}.loan-types.edit", $loanType));
    expect(Log::where('action', "Restored loan type #{$loanType->loan_type_id} (Thesis Loan)")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('a deleted member goes to the archive and can be restored', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['first_name' => 'Lorna', 'last_name' => 'Villar']);

    $this->actingAs($staff)->delete("/{$role}/members/{$member->member_id}");

    $this->assertSoftDeleted($member);
    $this->actingAs($staff)->get("/{$role}/members/archived")->assertOk()->assertSee('Lorna');

    $this->actingAs($staff)->post("/{$role}/members/{$member->member_id}/restore")
        ->assertRedirect(route("{$role}.members.archived"))
        ->assertSessionHas('status');

    $this->assertNotSoftDeleted($member);
    $this->actingAs($staff)->get("/{$role}/members")->assertSee('Lorna');
})->with(['admin', 'employee']);

test('a deleted pending loan goes to the archive and can be restored', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loan = Loan::factory()->create(['loan_amount' => 7654]);

    $this->actingAs($staff)->delete("/{$role}/loans/{$loan->loan_id}");

    $this->assertSoftDeleted($loan);
    $this->actingAs($staff)->get("/{$role}/loans/archived")->assertOk()->assertSee('₱7,654.00');

    $this->actingAs($staff)->post("/{$role}/loans/{$loan->loan_id}/restore")
        ->assertRedirect(route("{$role}.loans.archived"))
        ->assertSessionHas('status', "Loan #{$loan->loan_id} was restored.");

    $this->assertNotSoftDeleted($loan);
})->with(['admin', 'employee']);

test('a loan cannot be restored while its borrower is deleted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->create();
    $loan->delete();
    Member::find($loan->borrower_id)->delete();

    $this->actingAs($admin)->post("/admin/loans/{$loan->loan_id}/restore")->assertSessionHas('error');

    $this->assertSoftDeleted($loan);
});

test('archived loans are not counted on the loan types page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loanType = LoanType::factory()->create();
    Loan::factory()->create(['loan_type_id' => $loanType->loan_type_id])->delete();

    $this->actingAs($admin)->get('/admin/loan-types?usage=used')->assertDontSee($loanType->loan_type_name);
    $this->actingAs($admin)->get('/admin/loan-types?usage=unused')->assertSee($loanType->loan_type_name);
});

test('a deleted payment goes to the archive and restoring takes it off the balance again', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 4000]);
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 1500]);

    $this->actingAs($staff)->delete("/{$role}/payments/{$payment->payment_id}");

    $this->assertSoftDeleted($payment);
    expect((float) $loan->refresh()->outstanding_balance)->toBe(5500.0);
    $this->actingAs($staff)->get("/{$role}/payments/archived")->assertOk()->assertSee('₱1,500.00');

    $this->actingAs($staff)->post("/{$role}/payments/{$payment->payment_id}/restore")
        ->assertRedirect(route("{$role}.payments.archived"))
        ->assertSessionHas('status');

    $this->assertNotSoftDeleted($payment);
    expect((float) $loan->refresh()->outstanding_balance)->toBe(4000.0)
        ->and($loan->status)->toBe('approved');
})->with(['admin', 'employee']);

test('restoring the last payment marks the loan as paid', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->paid()->create();
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 2000]);

    $this->actingAs($admin)->delete("/admin/payments/{$payment->payment_id}");
    expect($loan->refresh()->status)->toBe('approved');

    $this->actingAs($admin)->post("/admin/payments/{$payment->payment_id}/restore");

    expect($loan->refresh()->status)->toBe('paid')
        ->and((float) $loan->outstanding_balance)->toBe(0.0);
});

test('a payment cannot be restored when it is more than the remaining balance', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create(['outstanding_balance' => 3000]);
    $payment = Payment::factory()->create(['loan_id' => $loan->loan_id, 'payment_amount' => 2000]);

    $this->actingAs($admin)->delete("/admin/payments/{$payment->payment_id}");
    // the balance was paid down by another payment in the meantime
    $loan->update(['outstanding_balance' => 1000]);

    $this->actingAs($admin)->post("/admin/payments/{$payment->payment_id}/restore")->assertSessionHas('error');

    $this->assertSoftDeleted($payment);
    expect((float) $loan->refresh()->outstanding_balance)->toBe(1000.0);
});

test('a deleted user goes to the archive and can be restored', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'employee', 'username' => 'cashier01', 'email' => 'cashier01@example.com']);

    $this->actingAs($admin)->delete("/admin/users/{$user->user_id}");

    $this->assertSoftDeleted($user);
    $this->actingAs($admin)->get('/admin/users/archived')->assertOk()
        ->assertSee(['cashier01', 'cashier01@example.com']);

    $this->actingAs($admin)->post("/admin/users/{$user->user_id}/restore")
        ->assertRedirect(route('admin.users.archived'))
        ->assertSessionHas('status', 'cashier01 was restored.');

    $this->assertNotSoftDeleted($user);
});

test('members cannot open the archive or restore records', function () {
    $member = User::factory()->create(['role' => 'member']);
    $loanType = LoanType::factory()->create();
    $loanType->delete();

    $this->actingAs($member)->get('/admin/loan-types/archived')->assertForbidden();
    $this->actingAs($member)->post("/admin/loan-types/{$loanType->loan_type_id}/restore")->assertForbidden();
    $this->assertSoftDeleted($loanType);
});

test('employees cannot open the users archive', function () {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get('/admin/users/archived')->assertForbidden();
});

test('a restored member is still linked to their login account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create();
    $account = User::find($member->user_id);

    $this->actingAs($admin)->delete("/admin/members/{$member->member_id}");

    // the account cannot be given to another member while archived
    $this->actingAs($admin)->get('/admin/members/create')->assertDontSee($account->username);

    $this->actingAs($admin)->post("/admin/members/{$member->member_id}/restore");

    expect($member->refresh()->user_id)->toBe($account->user_id);
    $this->actingAs($admin)->get('/admin/members')->assertSee($account->username);
});

test('a member keeps their archived login account until it is restored', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = Member::factory()->create();
    $account = User::find($member->user_id);

    $this->actingAs($admin)->delete("/admin/users/{$account->user_id}");
    // the success message has the username in it
    $this->flushSession();

    // shown as no account on the list, as archived on the member page
    $this->actingAs($admin)->get('/admin/members')->assertDontSee($account->username);
    $this->actingAs($admin)->get("/admin/members/{$member->member_id}/edit")->assertOk()->assertSee('archived');

    // saving the member keeps the link
    $this->actingAs($admin)->put("/admin/members/{$member->member_id}", [
        'first_name' => $member->first_name,
        'last_name' => $member->last_name,
        'contact_no' => '09171234567',
        'house_no' => '12',
        'street' => 'Rizal St.',
        'barangay' => 'Magugpo',
        'city' => 'Tagum',
        'province' => 'Davao del Norte',
        'zip_code' => '8100',
        'user_id' => $account->user_id,
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post("/admin/users/{$account->user_id}/restore");

    expect($member->refresh()->user_id)->toBe($account->user_id);
    $this->actingAs($admin)->get('/admin/members')->assertSee($account->username);
});
