<?php

use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1,login-')->name('login.store');
    Route::view('/register', 'register')->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:5,1,registration-')->name('register.store');
    Route::view('/forgot-password', 'forgot-password')->name('forgot-password');
    Route::get('/otp', [RegistrationController::class, 'showOtp'])->name('otp');
    Route::post('/otp', [RegistrationController::class, 'verifyOtp'])->middleware('throttle:10,1,verification-')->name('otp.verify');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:5,1,profile-')->name('profile.update');
    Route::get('/organisation', [OrganisationController::class, 'edit'])->name('organisation.edit');
    Route::put('/organisation', [OrganisationController::class, 'update'])->name('organisation.update');
    Route::get('/organisation/logo', [OrganisationController::class, 'logo'])->name('organisation.logo');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

