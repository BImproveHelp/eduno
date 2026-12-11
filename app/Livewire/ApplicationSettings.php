<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class ApplicationSettings extends Component
{
    /** @var list<string> */
    public array $modules = [];

    public function mount(): void
    {
        $this->modules = $this->user()->enabled_modules ?? $this->optionalModules();
    }

    public function selectAll(): void
    {
        $this->modules = $this->optionalModules();
    }

    public function clearAll(): void
    {
        $this->modules = [];
    }

    public function save(): void
    {
        $optional = $this->optionalModules();
        $this->validate([
            'modules' => ['array'],
            'modules.*' => ['string', Rule::in($optional)],
        ]);

        $selected = array_values(array_intersect($optional, $this->modules));
        $user = $this->user();
        // Storing null keeps modules added in future releases visible automatically.
        $user->enabled_modules = $selected === $optional ? null : $selected;
        $user->save();

        session()->flash('status', 'Application settings saved. Your menu now shows only the selected modules.');
        $this->redirectRoute('settings.application');
    }

    public function render(): View
    {
        return view('livewire.application-settings', [
            'groups' => config('navigation'),
            'alwaysEnabled' => User::ALWAYS_ENABLED_MODULES,
        ]);
    }

    /** @return list<string> */
    private function optionalModules(): array
    {
        return array_values(array_diff(array_keys(config('navigation')), User::ALWAYS_ENABLED_MODULES));
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
