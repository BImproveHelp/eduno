<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SuperAdminUsers extends Component
{
    #[Locked]
    public string $initialSearch = '';

    public string $notice = '';

    public function boot(): void
    {
        abort_unless(Auth::guard('superadmin')->check(), 403);
    }

    public function mount(string $initialSearch = ''): void
    {
        $this->initialSearch = $initialSearch;
    }

    public function setActive(int $id, mixed $active): void
    {
        $data = validator(['active' => $active], ['active' => ['required', 'boolean']])->validate();
        $active = (bool) $data['active'];

        DB::transaction(function () use ($id, $active): void {
            User::query()->lockForUpdate()->findOrFail($id)->setAccountActive($active);
        });

        $this->notice = $active
            ? 'Account activated. The user can now sign in.'
            : 'Account deactivated. The user can no longer access the application.';
        $this->dispatch('user-table-refresh');
    }

    public function refreshTable(): void
    {
        $this->dispatch('user-table-refresh');
    }

    public function render(): View
    {
        return view('livewire.super-admin-users');
    }
}
