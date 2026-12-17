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

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/members/archived', [MemberController::class, 'archived'])->name('members.archived');
        Route::post('/members/{id}/restore', [MemberController::class, 'restore'])->name('members.restore');
        Route::resource('members', MemberController::class)->except(['show']);
        Route::get('/loans/archived', [LoanController::class, 'archived'])->name('loans.archived');
        Route::post('/loans/{id}/restore', [LoanController::class, 'restore'])->name('loans.restore');
        Route::resource('loans', LoanController::class)->except(['show']);
        Route::post('/loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
        Route::post('/loans/{loan}/reject', [LoanController::class, 'reject'])->name('loans.reject');
        Route::post('/loans/{loan}/disburse', [LoanController::class, 'disburse'])->name('loans.disburse');
        Route::post('/loans/{loan}/remind', [LoanController::class, 'remind'])->name('loans.remind');
        Route::get('/loan-types/archived', [LoanTypeController::class, 'archived'])->name('loan-types.archived');
        Route::post('/loan-types/{id}/restore', [LoanTypeController::class, 'restore'])->name('loan-types.restore');
        Route::resource('loan-types', LoanTypeController::class)->except(['show']);
        Route::get('/payments/archived', [PaymentController::class, 'archived'])->name('payments.archived');
        Route::post('/payments/{id}/restore', [PaymentController::class, 'restore'])->name('payments.restore');
        Route::resource('payments', PaymentController::class)->except(['show']);
        Route::get('/users/cards', [UserController::class, 'cards'])->name('users.cards');
        Route::get('/users/archived', [UserController::class, 'archived'])->name('users.archived');
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
    });

    Route::middleware('role:employee')->prefix('employee')->name('employee.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'employee'])->name('dashboard');
        Route::get('/members/archived', [MemberController::class, 'archived'])->name('members.archived');
        Route::post('/members/{id}/restore', [MemberController::class, 'restore'])->name('members.restore');
        Route::resource('members', MemberController::class)->except(['show']);
        Route::get('/loans/archived', [LoanController::class, 'archived'])->name('loans.archived');
        Route::post('/loans/{id}/restore', [LoanController::class, 'restore'])->name('loans.restore');
        Route::resource('loans', LoanController::class)->except(['show']);
        Route::post('/loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
        Route::post('/loans/{loan}/reject', [LoanController::class, 'reject'])->name('loans.reject');
        Route::post('/loans/{loan}/disburse', [LoanController::class, 'disburse'])->name('loans.disburse');
        Route::post('/loans/{loan}/remind', [LoanController::class, 'remind'])->name('loans.remind');
        Route::get('/loan-types/archived', [LoanTypeController::class, 'archived'])->name('loan-types.archived');
        Route::post('/loan-types/{id}/restore', [LoanTypeController::class, 'restore'])->name('loan-types.restore');
        Route::resource('loan-types', LoanTypeController::class)->except(['show']);
        Route::get('/payments/archived', [PaymentController::class, 'archived'])->name('payments.archived');
        Route::post('/payments/{id}/restore', [PaymentController::class, 'restore'])->name('payments.restore');
        Route::resource('payments', PaymentController::class)->except(['show']);
    });

    Route::middleware('role:member')->prefix('member')->name('member.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'member'])->name('dashboard');
        Route::get('/loans', [MemberLoanController::class, 'index'])->name('loans.index');
        Route::get('/loans/apply', [MemberLoanController::class, 'create'])->name('loans.create');
        Route::post('/loans', [MemberLoanController::class, 'store'])->name('loans.store');
        Route::get('/loans/{loan}', [MemberLoanController::class, 'show'])->name('loans.show');
        Route::post('/loans/{loan}/payments', [MemberLoanController::class, 'pay'])->name('loans.payments.store');
    });
});

Route::fallback(function () {
    return response()->view('fallback', [], 404);
});
