<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanTypeController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberLoanController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'submit'])->middleware('throttle:login')->name('login.store');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    // Redirects to the dashboard for the user's role (admin, employee, or member).
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::resource('members', MemberController::class);
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('/loan-types', [LoanTypeController::class, 'index'])->name('loan-types.index');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
    });

    Route::middleware('role:employee')->prefix('employee')->name('employee.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'employee'])->name('dashboard');
        Route::resource('members', MemberController::class);
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('/loan-types', [LoanTypeController::class, 'index'])->name('loan-types.index');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    });

    Route::middleware('role:member')->prefix('member')->name('member.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'member'])->name('dashboard');
        Route::get('/loans', [MemberLoanController::class, 'index'])->name('loans.index');
        Route::get('/loans/apply', [MemberLoanController::class, 'create'])->name('loans.create');
        Route::post('/loans', [MemberLoanController::class, 'store'])->name('loans.store');
        Route::post('/loans/{loan}/payments', [MemberLoanController::class, 'pay'])->name('loans.payments.store');
    });
});
