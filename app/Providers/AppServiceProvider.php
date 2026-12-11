<?php

namespace App\Providers;

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureModuleEnabled;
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
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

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
        $this->configureVite();
        Livewire::addPersistentMiddleware([EnsureActiveUser::class, EnsureModuleEnabled::class]);
        foreach ([
            AcademicCalendarEvent::class, AcademicClass::class, AcademicSection::class,
            AdmissionApplication::class, AdmissionEnquiry::class, Course::class, Employee::class,
            InventoryAssignment::class, InventoryItem::class, Student::class,
        ] as $model) {
            $model::observe(DashboardOverviewObserver::class);
        }
    }

    /**
     * Use compiled assets when a stale "hot" file points to a dev server the visitor cannot reach.
     */
    protected function configureVite(): void
    {
        $hotFile = public_path('hot');

        if (! is_file($hotFile)) {
            return;
        }

        $devServerHost = (string) parse_url(trim((string) file_get_contents($hotFile)), PHP_URL_HOST);

        // A loopback dev server is only reachable from a browser on the same machine.
        if ($this->isLoopback($devServerHost) && ! $this->isLoopback((string) request()->ip())) {
            Vite::useHotFile(storage_path('framework/vite.hot'));
        }
    }

    private function isLoopback(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        return in_array($host, ['localhost', '::1'], true)
            || str_starts_with($host, '127.')
            || str_starts_with($host, '::ffff:127.');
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
