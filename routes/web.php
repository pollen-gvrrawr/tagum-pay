<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\LoginController;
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
        Route::view('/members', 'admin.members.index')->name('members.index');
        Route::view('/loans', 'admin.loans.index')->name('loans.index');
        Route::view('/loan-types', 'admin.loan-types.index')->name('loan-types.index');
        Route::view('/payments', 'admin.payments.index')->name('payments.index');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
    });

    Route::middleware('role:employee')->prefix('employee')->name('employee.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'employee'])->name('dashboard');
        Route::view('/members', 'employee.members.index')->name('members.index');
        Route::view('/loans', 'employee.loans.index')->name('loans.index');
        Route::view('/loan-types', 'employee.loan-types.index')->name('loan-types.index');
        Route::view('/payments', 'employee.payments.index')->name('payments.index');
    });

    Route::middleware('role:member')->prefix('member')->name('member.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'member'])->name('dashboard');
        Route::view('/loans', 'member.loans.index')->name('loans.index');
        Route::view('/loans/apply', 'member.loans.create')->name('loans.create');
    });
});
