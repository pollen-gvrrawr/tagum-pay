<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Log;
use App\Models\User;

test('the loan types list links to add, edit, and delete', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loanType = LoanType::factory()->create();

    $this->actingAs($staff)->get("/{$role}/loan-types")->assertOk()
        ->assertSee([
            route("{$role}.loan-types.create"),
            route("{$role}.loan-types.edit", $loanType),
            route("{$role}.loan-types.destroy", $loanType),
        ]);
})->with(['admin', 'employee']);

test('staff can add a loan type', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);

    $this->actingAs($staff)->get("/{$role}/loan-types/create")->assertOk()->assertSee('Add Loan Type');

    $this->actingAs($staff)
        ->post("/{$role}/loan-types", ['loan_type_name' => 'Gadget Loan', 'description' => 'For laptops and tablets.'])
        ->assertRedirect(route("{$role}.loan-types.index"))
        ->assertSessionHas('status', 'Gadget Loan was added.');

    $loanType = LoanType::sole();
    expect($loanType->loan_type_name)->toBe('Gadget Loan')
        ->and($loanType->description)->toBe('For laptops and tablets.');
    expect(Log::where('user_id', $staff->user_id)->where('action', "Added loan type #{$loanType->loan_type_id} (Gadget Loan)")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('a loan type is validated and nothing is saved when it is wrong', function (array $input, string $field) {
    $admin = User::factory()->create(['role' => 'admin']);
    LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);

    $this->actingAs($admin)
        ->post('/admin/loan-types', array_merge(['loan_type_name' => 'Gadget Loan', 'description' => ''], $input))
        ->assertSessionHasErrors($field);

    expect(LoanType::count())->toBe(1);
})->with([
    'no name' => [['loan_type_name' => ''], 'loan_type_name'],
    'name already used' => [['loan_type_name' => 'Tuition Fee Loan'], 'loan_type_name'],
    'name too long' => [['loan_type_name' => str_repeat('a', 256)], 'loan_type_name'],
    'description too long' => [['description' => str_repeat('a', 1001)], 'description'],
]);

test('staff can edit a loan type and keep its name', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loanType = LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);

    $this->actingAs($staff)->get("/{$role}/loan-types/{$loanType->loan_type_id}/edit")->assertOk()
        ->assertSee('Tuition Fee Loan');

    $this->actingAs($staff)
        ->put("/{$role}/loan-types/{$loanType->loan_type_id}", ['loan_type_name' => 'Tuition Fee Loan', 'description' => 'New description.'])
        ->assertRedirect(route("{$role}.loan-types.index"))
        ->assertSessionHasNoErrors();

    expect($loanType->fresh()->description)->toBe('New description.');
    expect(Log::where('action', "Updated loan type #{$loanType->loan_type_id} (Tuition Fee Loan)")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('a loan type cannot be renamed to the name of another loan type', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);
    $loanType = LoanType::factory()->create(['loan_type_name' => 'Gadget Loan']);

    $this->actingAs($admin)
        ->put("/admin/loan-types/{$loanType->loan_type_id}", ['loan_type_name' => 'Tuition Fee Loan'])
        ->assertSessionHasErrors('loan_type_name');

    expect($loanType->fresh()->loan_type_name)->toBe('Gadget Loan');
});

test('staff can delete a loan type that no loan uses', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loanType = LoanType::factory()->create(['loan_type_name' => 'Gadget Loan']);

    $this->actingAs($staff)
        ->delete("/{$role}/loan-types/{$loanType->loan_type_id}")
        ->assertRedirect(route("{$role}.loan-types.index"))
        ->assertSessionHas('status', 'Gadget Loan was deleted.');

    expect(LoanType::count())->toBe(0);
    expect(Log::where('action', "Deleted loan type #{$loanType->loan_type_id} (Gadget Loan)")->exists())->toBeTrue();
})->with(['admin', 'employee']);

test('a loan type used by loans cannot be deleted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->create();

    $this->actingAs($admin)
        ->delete("/admin/loan-types/{$loan->loan_type_id}")
        ->assertRedirect(route('admin.loan-types.index'))
        ->assertSessionHas('error');

    expect(LoanType::find($loan->loan_type_id))->not->toBeNull();
});

test('members cannot change loan types', function () {
    $member = User::factory()->create(['role' => 'member']);
    $loanType = LoanType::factory()->create();

    $this->actingAs($member)->get('/employee/loan-types/create')->assertForbidden();
    $this->actingAs($member)->post('/admin/loan-types', ['loan_type_name' => 'Gadget Loan'])->assertForbidden();
    $this->actingAs($member)->delete("/admin/loan-types/{$loanType->loan_type_id}")->assertForbidden();

    expect(LoanType::count())->toBe(1);
});

test('loan types can be searched by name or description', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan', 'description' => 'Covers school fees.']);
    LoanType::factory()->create(['loan_type_name' => 'Gadget Loan', 'description' => 'For laptops.']);

    $this->actingAs($staff)->get("/{$role}/loan-types?search=TUITION")->assertOk()
        ->assertSee('Tuition Fee Loan')
        ->assertDontSee('Gadget Loan');

    $this->actingAs($staff)->get("/{$role}/loan-types?search=laptop")->assertOk()
        ->assertSee('Gadget Loan')
        ->assertDontSee('Tuition Fee Loan');

    $this->actingAs($staff)->get("/{$role}/loan-types?search=nothing-matches")->assertOk()
        ->assertSee('No loan types match these filters.');
})->with(['admin', 'employee']);

test('loan types can be filtered by whether loans use them and sorted by loan count', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tuition = LoanType::factory()->create(['loan_type_name' => 'Tuition Fee Loan']);
    $gadget = LoanType::factory()->create(['loan_type_name' => 'Gadget Loan']);
    LoanType::factory()->create(['loan_type_name' => 'Thesis Loan']);
    Loan::factory()->count(2)->create(['loan_type_id' => $tuition->loan_type_id]);
    Loan::factory()->create(['loan_type_id' => $gadget->loan_type_id]);

    $this->actingAs($admin)->get('/admin/loan-types?usage=used')->assertOk()
        ->assertSee(['Tuition Fee Loan', 'Gadget Loan'])
        ->assertDontSee('Thesis Loan');

    $this->actingAs($admin)->get('/admin/loan-types?usage=unused')->assertOk()
        ->assertSee('Thesis Loan')
        ->assertDontSee('Tuition Fee Loan');

    $this->actingAs($admin)->get('/admin/loan-types?sort=loans_count&direction=desc')->assertOk()
        ->assertSeeInOrder(['Tuition Fee Loan', 'Gadget Loan', 'Thesis Loan']);
});
