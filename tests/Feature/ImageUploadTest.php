<?php

use App\Models\Loan;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// form input for a new employee account
function newAccountInput(array $overrides = [])
{
    return array_merge([
        'first_name' => 'Lorna',
        'last_name' => 'Santos',
        'username' => 'cashier01',
        'email' => 'lorna@example.com',
        'role' => 'employee',
        'acc_status' => 'active',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ], $overrides);
}

test('an admin can add a user with a profile picture', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post('/admin/users', newAccountInput(['profile_picture' => UploadedFile::fake()->create('lorna.png', 100, 'image/png')]))
        ->assertSessionHasNoErrors();

    $user = User::where('username', 'cashier01')->first();

    expect($user->profile_picture)->toStartWith('profile_pictures/');
    Storage::disk('public')->assertExists($user->profile_picture);

    $this->actingAs($admin)->get('/admin/users')->assertSee('storage/'.$user->profile_picture);
});

test('the profile picture is optional', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/users', newAccountInput())->assertSessionHasNoErrors();

    expect(User::where('username', 'cashier01')->value('profile_picture'))->toBeNull();
});

test('a new profile picture replaces the old one', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'employee', 'username' => 'cashier01', 'email' => 'lorna@example.com']);

    $this->actingAs($admin)->put("/admin/users/{$user->user_id}", newAccountInput(['profile_picture' => UploadedFile::fake()->create('old.png', 100, 'image/png')]));
    $oldPicture = $user->refresh()->profile_picture;

    $this->actingAs($admin)->put("/admin/users/{$user->user_id}", newAccountInput(['profile_picture' => UploadedFile::fake()->create('new.png', 100, 'image/png')]))
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($oldPicture);
    Storage::disk('public')->assertExists($user->refresh()->profile_picture);

    // saving without a file keeps the picture
    $this->actingAs($admin)->put("/admin/users/{$user->user_id}", newAccountInput());
    expect($user->refresh()->profile_picture)->not->toBeNull();
});

test('the profile picture must be a JPG or PNG image', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post('/admin/users', newAccountInput(['profile_picture' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf')]))
        ->assertSessionHasErrors(['profile_picture' => 'The profile picture must be an image.']);

    expect(User::where('username', 'cashier01')->exists())->toBeFalse();
});

test('the users card view shows each user with the same filters', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'employee', 'first_name' => 'Lorna', 'profile_picture' => 'profile_pictures/lorna.png']);
    User::factory()->create(['role' => 'member', 'first_name' => 'Pedro']);

    $this->actingAs($admin)->get('/admin/users/cards')->assertOk()
        ->assertSee(['Lorna', 'Pedro', 'storage/profile_pictures/lorna.png', route('admin.users.index')]);

    $this->actingAs($admin)->get('/admin/users/cards?role=employee')->assertOk()
        ->assertSee('Lorna')
        ->assertDontSee('Pedro');

    $this->actingAs($admin)->get('/admin/users')->assertSee(route('admin.users.cards'));
});

test('only admins can open the users card view', function () {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get('/admin/users/cards')->assertForbidden();
});

test('a member must upload a receipt when paying', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->create(['borrower_id' => $member->member_id]);

    $this->actingAs(User::find($member->user_id))
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500'])
        ->assertSessionHasErrors(['receipt' => 'Please upload a photo of your payment receipt.']);

    expect(Payment::count())->toBe(0);
});

test('a member payment saves the receipt and shows it on the loan page', function () {
    $member = Member::factory()->create();
    $loan = Loan::factory()->approved()->create(['borrower_id' => $member->member_id]);
    $memberUser = User::find($member->user_id);

    $this->actingAs($memberUser)
        ->post("/member/loans/{$loan->loan_id}/payments", ['payment_amount' => '500', 'receipt' => fakeReceipt()])
        ->assertSessionHasNoErrors();

    $payment = Payment::sole();

    expect($payment->receipt)->toStartWith('receipts/');
    Storage::disk('public')->assertExists($payment->receipt);

    $this->actingAs($memberUser)->get("/member/loans/{$loan->loan_id}")->assertSee(['View receipt', 'storage/'.$payment->receipt]);
});

test('staff can record a payment with or without a receipt', function (string $role) {
    $staff = User::factory()->create(['role' => $role]);
    $loan = Loan::factory()->approved()->create();

    $this->actingAs($staff)->post("/{$role}/payments", [
        'loan_id' => $loan->loan_id,
        'payment_amount' => '500',
        'payment_date' => today()->toDateString(),
        'receipt' => fakeReceipt(),
    ])->assertSessionHasNoErrors();

    $this->actingAs($staff)->post("/{$role}/payments", [
        'loan_id' => $loan->loan_id,
        'payment_amount' => '300',
        'payment_date' => today()->toDateString(),
    ])->assertSessionHasNoErrors();

    $withReceipt = Payment::where('payment_amount', 500)->first();

    Storage::disk('public')->assertExists($withReceipt->receipt);
    expect(Payment::where('payment_amount', 300)->value('receipt'))->toBeNull();

    $this->actingAs($staff)->get("/{$role}/payments")->assertSee('storage/'.$withReceipt->receipt);
})->with(['admin', 'employee']);

test('staff can replace the receipt of a payment', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $loan = Loan::factory()->approved()->create();

    $this->actingAs($admin)->post('/admin/payments', [
        'loan_id' => $loan->loan_id,
        'payment_amount' => '500',
        'payment_date' => today()->toDateString(),
        'receipt' => fakeReceipt('first.jpg'),
    ]);
    $payment = Payment::sole();
    $oldReceipt = $payment->receipt;

    $this->actingAs($admin)->put("/admin/payments/{$payment->payment_id}", [
        'payment_amount' => '500',
        'payment_date' => today()->toDateString(),
        'receipt' => UploadedFile::fake()->create('second.jpg', 100, 'image/jpeg'),
    ])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($oldReceipt);
    Storage::disk('public')->assertExists($payment->refresh()->receipt);
});
