<?php

namespace App\Observers;

use App\Support\DashboardOverview;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

class DashboardOverviewObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(Model $model): void
    {
        DashboardOverview::invalidate((int) $model->getAttribute('user_id'));
    }

    public function deleted(Model $model): void
    {
        DashboardOverview::invalidate((int) $model->getAttribute('user_id'));
    }

    public function restored(Model $model): void
    {
        DashboardOverview::invalidate((int) $model->getAttribute('user_id'));
    }
}
