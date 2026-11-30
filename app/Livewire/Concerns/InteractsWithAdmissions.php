<?php

namespace App\Livewire\Concerns;

use App\Models\User;

trait InteractsWithAdmissions
{
    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    protected function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** @return array<int, string> */
    protected function sessionOptions(?User $owner = null): array
    {
        return ($owner ?? $this->owner())->academicSessions()->orderByDesc('start_year')->get(['id', 'start_year', 'end_year'])
            ->mapWithKeys(fn ($session) => [$session->id => $session->start_year.'-'.$session->end_year])->all();
    }

    /** @return array<int, string> */
    protected function courseOptions(?User $owner = null): array
    {
        return ($owner ?? $this->owner())->courses()->where('status', true)->orderBy('course_name')->get(['id', 'course_name', 'course_code'])
            ->mapWithKeys(fn ($course) => [$course->id => $course->course_name.' ('.$course->course_code.')'])->all();
    }

    /** @return array<string, mixed> */
    protected function nullEmpty(array $data): array
    {
        return array_map(fn ($value) => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $data);
    }
}
