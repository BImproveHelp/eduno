<?php

namespace App\Support;

use App\Models\AcademicCalendarEvent;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DashboardOverview
{
    public static function for(User $user): array
    {
        $today = now()->toDateString();
        $inventoryReady = Schema::hasTable('inventory_items')
            && Schema::hasTable('inventory_movements')
            && Schema::hasTable('inventory_assignments');
        $version = Cache::get(self::versionKey($user->id), 'initial');
        $key = 'users:'.$user->id.':dashboard:'.$today.':'.($inventoryReady ? 'inventory-ready' : 'inventory-pending').':'.$version;

        return Cache::remember($key, 300, function () use ($user, $today, $inventoryReady) {
            $students = $user->students()
                ->selectRaw('count(*) as total, count(distinct course_id) as course_count')->firstOrFail();
            $applications = $user->admissionApplications()
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $staff = $user->employees()
                ->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');
            $events = $user->academicCalendarEvents()
                ->whereDate('ends_on', '>=', $today)
                ->whereIn('category', ['event', 'holiday'])
                ->orderBy('starts_on')->orderBy('starts_time')->orderBy('id')
                ->limit(5)->get(['title', 'category', 'starts_on', 'ends_on'])
                ->map(fn (AcademicCalendarEvent $event) => [
                    'title' => $event->title,
                    'category' => $event->category,
                    'starts_on' => $event->starts_on->toDateString(),
                    'ends_on' => $event->ends_on->toDateString(),
                ])->all();

            $inventory = null;
            if ($inventoryReady) {
                $inventory = [
                    'asset_types' => $user->inventoryItems()->where('category', '!=', 'supplies')->count(),
                    'other_items' => $user->inventoryItems()->where('category', 'supplies')->count(),
                    'assignments' => $user->inventoryAssignments()->count(),
                ];
            }

            return [
                'students' => (int) $students->getAttribute('total'),
                'student_courses' => (int) $students->getAttribute('course_count'),
                'staff' => (int) $staff->sum(),
                'staff_categories' => [
                    'teaching' => (int) $staff->get('teaching', 0),
                    'non_teaching' => (int) $staff->get('non_teaching', 0),
                    'contractual' => (int) $staff->get('contractual', 0),
                ],
                'applications_received' => (int) $applications->except('draft')->sum(),
                'pending_approvals' => (int) $applications->get('submitted', 0) + (int) $applications->get('under_review', 0),
                'pending_registration' => (int) $applications->get('approved', 0),
                'courses' => $user->courses()->count(),
                'classes' => $user->academicClasses()->count(),
                'sections' => $user->academicSections()->count(),
                'follow_ups_due' => $user->admissionEnquiries()->whereNotIn('status', ['converted', 'closed'])
                    ->whereNotNull('next_follow_up_on')->whereDate('next_follow_up_on', '<=', $today)->count(),
                'inventory' => $inventory,
                'events' => $events,
            ];
        });
    }

    public static function invalidate(int $userId): void
    {
        Cache::put(self::versionKey($userId), (string) Str::uuid(), 86400);
    }

    private static function versionKey(int $userId): string
    {
        return 'users:'.$userId.':dashboard:version';
    }
}
