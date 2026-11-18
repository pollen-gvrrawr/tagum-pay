<?php

use App\Models\Loan;
use App\Models\LoanType;
use App\Models\Member;
use App\Models\User;

function createMember(array $overrides = []): Member
{
    $user = User::factory()->create(['role' => 'member']);

    return Member::create(array_merge([
        'user_id' => $user->user_id,
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'contact_no' => '09171234567',
        'house_no' => '12',
        'street' => 'Rizal Street',
        'barangay' => 'Magugpo Poblacion',
        'city' => 'Tagum City',
        'province' => 'Davao del Norte',
        'zip_code' => '8100',
    ], $overrides));
}

test('members page lists members with their contact, address, and account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = createMember();

    $this->actingAs($admin)
        ->get('/admin/members')
        ->assertOk()
        ->assertSee('Date Joined')
        ->assertSee('Juan')
        ->assertSee('Dela Cruz')
        ->assertSee('09171234567')
        ->assertSee('Magugpo Poblacion')
        ->assertSee('Tagum City')
        ->assertSee(User::find($member->user_id)->username);
});

test('members page shows a message when there are no members', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/members')
        ->assertOk()
        ->assertSee('No members found.');
});

test('loan types page lists each loan type with how many loans use it', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tuition = LoanType::create(['loan_type_name' => 'Tuition Fee Loan', 'description' => 'Covers tuition fees.']);
    LoanType::create(['loan_type_name' => 'Thesis and Research Loan', 'description' => null]);

    $member = createMember();
    foreach (['pending', 'approved'] as $status) {
        Loan::create([
            'borrower_id' => $member->member_id,
            'loan_type_id' => $tuition->loan_type_id,
            'loan_amount' => 10000,
            'interest_rate' => 5,
            'loan_term' => 6,
            'date_applied' => now(),
            'outstanding_balance' => 10000,
            'status' => $status,
        ]);
    }

    $response = $this->actingAs($admin)->get('/admin/loan-types');

    $response->assertOk()
        ->assertSee('Tuition Fee Loan')
        ->assertSee('Covers tuition fees.')
        ->assertSee('Thesis and Research Loan')
        ->assertSee('No. of Loans');

    $counts = $response->viewData('loanTypes')->pluck('loans_count', 'loan_type_name');
    expect($counts['Tuition Fee Loan'])->toBe(2)
        ->and($counts['Thesis and Research Loan'])->toBe(0);
});

test('loan types page shows a message when there are no loan types', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/loan-types')
        ->assertOk()
        ->assertSee('No loan types found.');
});

test('sidebar links to the members and loan types pages for admins and employees', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get("/{$role}/dashboard")
        ->assertSee(route("{$role}.members.index"))
        ->assertSee(route("{$role}.loan-types.index"));
})->with(['admin', 'employee']);

test('employees see the same members and loan types tables', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    createMember();
    LoanType::create(['loan_type_name' => 'Tuition Fee Loan']);

    $this->actingAs($employee)->get('/employee/members')->assertOk()->assertSee('Magugpo Poblacion');
    $this->actingAs($employee)->get('/employee/loan-types')->assertOk()->assertSee('Tuition Fee Loan');
});

test('members cannot open the members and loan types pages', function (string $path) {
    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)->get($path)->assertForbidden();
})->with(['/admin/members', '/admin/loan-types', '/employee/members', '/employee/loan-types']);

test('employees cannot open the admin pages', function (string $path) {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get($path)->assertForbidden();
})->with(['/admin/members', '/admin/loan-types']);

test('guests are redirected to login', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/admin/members', '/admin/loan-types', '/employee/members', '/employee/loan-types']);

test('members and loan types pages show 10 rows per page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    for ($i = 1; $i <= 11; $i++) {
        createMember(['first_name' => 'Member'.$i]);
        LoanType::create(['loan_type_name' => 'Loan Type '.$i]);
    }

    $this->actingAs($admin)->get('/admin/members')->assertOk()->assertSee('Member10')->assertDontSee('Member11');
    $this->actingAs($admin)->get('/admin/members?page=2')->assertOk()->assertSee('Member11');

    $this->actingAs($admin)->get('/admin/loan-types')->assertOk()->assertSee('Loan Type 10')->assertDontSee('Loan Type 11');
    $this->actingAs($admin)->get('/admin/loan-types?page=2')->assertOk()->assertSee('Loan Type 11');
});

test('members can be searched, filtered by account, and sorted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $juan = createMember(['first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'city' => 'Tagum City']);
    $maria = createMember(['first_name' => 'Maria', 'last_name' => 'Santos', 'city' => 'Panabo City']);
    $noAccount = createMember(['first_name' => 'Pedro', 'last_name' => 'Abad', 'user_id' => null]);
    User::find($maria->user_id)->update(['acc_status' => 'inactive']);

    $ids = fn (string $url) => $this->actingAs($admin)->get($url)->assertOk()->viewData('members')->pluck('member_id')->all();

    expect($ids('/admin/members?search=juan dela'))->toBe([$juan->member_id])
        ->and($ids('/admin/members?search=PANABO'))->toBe([$maria->member_id])
        ->and($ids('/admin/members?account=inactive'))->toBe([$maria->member_id])
        ->and($ids('/admin/members?account=none'))->toBe([$noAccount->member_id])
        ->and($ids('/admin/members?sort=name&direction=asc'))->toBe([$noAccount->member_id, $juan->member_id, $maria->member_id]);

    $this->actingAs($admin)->get('/admin/members?search=nobody')->assertOk()->assertSee('No members match these filters.');
});

test('members with loans show their loan count and cannot be deleted from the list', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $borrower = createMember(['first_name' => 'Juan']);
    $newMember = createMember(['first_name' => 'Maria']);
    Loan::factory()->count(2)->state(['borrower_id' => $borrower->member_id])->create();

    $members = $this->actingAs($employee)->get('/employee/members?sort=loans_count&direction=desc')->assertOk()
        ->assertSee('Juan Dela Cruz cannot be deleted')
        ->assertSee('Delete Maria Dela Cruz?')
        ->assertDontSee('Delete Juan Dela Cruz?')
        ->viewData('members');

    expect($members->pluck('loans_count', 'member_id')->map(fn ($count) => (int) $count)->all())
        ->toBe([$borrower->member_id => 2, $newMember->member_id => 0]);
});
