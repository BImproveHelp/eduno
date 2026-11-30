<?php

namespace App\Providers;

use App\Models\AcademicCalendarEvent;
use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AdmissionApplication;
use App\Models\AdmissionEnquiry;
use App\Models\Course;
use App\Models\Employee;
use App\Models\InventoryAssignment;
use App\Models\InventoryItem;
use App\Models\Student;
use App\Observers\DashboardOverviewObserver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        foreach ([
            AcademicCalendarEvent::class, AcademicClass::class, AcademicSection::class,
            AdmissionApplication::class, AdmissionEnquiry::class, Course::class, Employee::class,
            InventoryAssignment::class, InventoryItem::class, Student::class,
        ] as $model) {
            $model::observe(DashboardOverviewObserver::class);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
