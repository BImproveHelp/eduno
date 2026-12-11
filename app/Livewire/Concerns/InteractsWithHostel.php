<?php

namespace App\Livewire\Concerns;

use App\Models\User;

trait InteractsWithHostel
{
    public function bootInteractsWithHostel(): void
    {
        abort_unless(auth()->user()?->cachedOrganisation() !== null, 403);
    }

    protected function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
