<?php

use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\AcademicContentController;
use App\Http\Controllers\ClassManagementController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HostelController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicApplicationController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdminRegistrationController;
use App\Http\Controllers\SuperAdminSettingsController;
use App\Http\Controllers\WaitlistActivationController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\StudentAdmissionController;
use App\Http\Controllers\UpdatesController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\TrackSiteVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->middleware(TrackSiteVisit::class)->name('home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/updates', UpdatesController::class)->middleware(TrackSiteVisit::class)->name('updates');
Route::get('/updates/latest', [UpdatesController::class, 'latest'])->name('updates.latest');
Route::view('/waitlist/thanks', 'waitlist-thanks')->name('waitlist.thanks');

Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::middleware('guest:superadmin')->group(function () {
        Route::get('/login', [SuperAdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [SuperAdminAuthController::class, 'store'])
            ->middleware('throttle:5,1,superadmin-')
            ->name('login.store');
    });

    Route::middleware('auth:superadmin')->group(function () {
        Route::get('/', SuperAdminDashboardController::class)->name('dashboard');
        Route::get('/registrations', [SuperAdminRegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/registrations/data', [SuperAdminRegistrationController::class, 'data'])->name('registrations.data');
        Route::post('/registrations/{user}/activate', [WaitlistActivationController::class, 'store'])
            ->name('registrations.activate');
        Route::get('/settings', [SuperAdminSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SuperAdminSettingsController::class, 'update'])->name('settings.update');
        Route::post('/logout', [SuperAdminAuthController::class, 'destroy'])->name('logout');
    });
});

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1,login-')->name('login.store');
    Route::view('/register', 'register')->middleware(TrackSiteVisit::class)->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:5,1,registration-')->name('register.store');
    Route::view('/forgot-password', 'forgot-password')->name('forgot-password');
    Route::get('/otp', [RegistrationController::class, 'showOtp'])->name('otp');
    Route::post('/otp', [RegistrationController::class, 'verifyOtp'])->middleware('throttle:10,1,verification-')->name('otp.verify');
});

Route::middleware(['auth:web', EnsureActiveUser::class, EnsureModuleEnabled::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:5,1,profile-')->name('profile.update');
    Route::view('/settings/application', 'application-settings')->name('settings.application');
    Route::get('/help', HelpController::class)->name('help');
    Route::get('/organisation', [OrganisationController::class, 'edit'])->name('organisation.edit');
    Route::put('/organisation', [OrganisationController::class, 'update'])->name('organisation.update');
    Route::get('/organisation/logo', [OrganisationController::class, 'logo'])->name('organisation.logo');
    Route::controller(ClassManagementController::class)->group(function () {
        Route::get('/academic-sessions', 'sessions')->name('academic-sessions.index');
        Route::get('/classes', 'index')->defaults('resource', 'classes')->name('classes.index');
        Route::get('/sections', 'index')->defaults('resource', 'sections')->name('sections.index');

        Route::prefix('academic-management')->name('academic-management.')->group(function () {
            Route::get('/sessions', 'sessions')->name('sessions');
            foreach (['semesters', 'batches', 'sections'] as $resource) {
                Route::get('/'.$resource, 'index')->defaults('resource', $resource)->name($resource);
            }
        });
        Route::controller(AcademicContentController::class)->prefix('academic-content')->name('academic-content.')->group(function () {
            foreach ([
                'calendar' => 'academic-calendar',
                'holidays' => 'holidays',
                'accreditations' => 'accreditations',
                'subjects' => 'subjects',
                'subject-mapping' => 'subject-mapping',
                'syllabi' => 'syllabi',
                'outcomes' => 'outcomes',
                'units' => 'units',
                'lessons' => 'lessons',
                'materials' => 'materials',
            ] as $resource => $path) {
                Route::get('/'.$path, 'index')->defaults('resource', $resource)->name($resource);
            }
            Route::get('/learning-materials/{id}/download', 'download')->whereNumber('id')->name('material-download');
        });
    });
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
    Route::get('/timetable/rooms', function (Request $request) {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        return view('timetable-rooms');
    })->name('timetable.rooms');
    Route::controller(InventoryController::class)->prefix('inventory')->name('inventory.')->group(function () {
        foreach (['computers', 'projectors', 'furniture', 'laboratory-equipment', 'supplies', 'purchase', 'stock', 'consumption', 'tracking'] as $resource) {
            Route::get('/'.$resource, 'index')->defaults('resource', $resource)->name($resource);
        }
    });
    Route::controller(StudentAdmissionController::class)->prefix('student-admission')->name('admissions.')->group(function () {
        foreach (['enquiries', 'applications', 'approvals', 'registrations', 'student-ids'] as $page) {
            Route::get('/'.$page, 'index')->defaults('page', $page)->name($page);
        }
        Route::get('/id-cards', 'idCards')->name('id-cards');
        Route::get('/files/applications/{id}/photo', 'applicationPhoto')->whereNumber('id')->name('files.application-photo');
        Route::get('/files/application-documents/{id}', 'applicationDocument')->whereNumber('id')->name('files.application-document');
        Route::get('/files/students/{id}/photo', 'studentPhoto')->whereNumber('id')->name('files.student-photo');
        Route::get('/files/student-documents/{id}', 'studentDocument')->whereNumber('id')->name('files.student-document');
    });
    Route::controller(HostelController::class)->prefix('hostel')->name('hostel.')->group(function () {
        foreach (['floors', 'rooms', 'layout', 'reports'] as $page) {
            Route::get('/'.$page, 'index')->defaults('page', $page)->name($page);
        }
        Route::get('/residents/{id}/{kind}', 'file')->whereNumber('id')->whereIn('kind', ['photo', 'aadhaar', 'pan'])->name('resident-file');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::controller(PublicApplicationController::class)->prefix('apply/{slug}')->where(['slug' => '[a-z0-9-]+'])->name('admissions.public')->group(function () {
    Route::get('/', 'create')->middleware('throttle:60,1');
    Route::get('/status', 'status')->middleware('throttle:30,1')->name('.status');
    Route::post('/status', 'checkStatus')->middleware('throttle:10,1,application-status-')->name('.status.check');
});

