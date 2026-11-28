<?php

use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Http\Request;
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
    Route::get('/academic-sessions', function (Request $request) {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('academic-sessions');
    })->name('academic-sessions.index');
    Route::get('/departments', function (Request $request) {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('departments');
    })->name('departments.index');
    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/course-management', [CourseController::class, 'index'])->name('courses.create');
    Route::get('/course-table', [CourseController::class, 'data'])->name('courses.data');
    Route::get('/courses/{id}/attachment/{kind}', [CourseController::class, 'attachment'])->name('courses.attachment');
    Route::get('/employees/teachers', [EmployeeController::class, 'index'])->defaults('category', 'teaching')->name('employees.teachers');
    Route::get('/employees/non-teaching', [EmployeeController::class, 'index'])->defaults('category', 'non_teaching')->name('employees.non-teaching');
    Route::get('/employees/contractual', [EmployeeController::class, 'index'])->defaults('category', 'contractual')->name('employees.contractual');
    Route::get('/employee-table', [EmployeeController::class, 'data'])->name('employees.data');
    Route::get('/employees/{id}/photo', [EmployeeController::class, 'photo'])->name('employees.photo');
    Route::get('/employees/{id}/resume', [EmployeeController::class, 'resume'])->name('employees.resume');
    Route::get('/designations', function (Request $request) {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('designations');
    })->name('designations.index');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

