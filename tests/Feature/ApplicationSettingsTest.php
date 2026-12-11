<?php

use App\Livewire\ApplicationSettings;
use App\Models\User;
use Livewire\Livewire;

test('application settings hide unselected modules from the menu', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('settings.application'))->assertOk()
        ->assertSee('Application settings')->assertSee('Always on');

    Livewire::actingAs($user)->test(ApplicationSettings::class)
        ->assertSet('modules', array_values(array_diff(array_keys(config('navigation')), ['dashboard'])))
        ->call('clearAll')->set('modules', ['hostel', 'dashboard-not-a-module'])
        ->call('save')->assertHasErrors('modules.1')
        ->set('modules', ['hostel'])->call('save')->assertHasNoErrors()->assertRedirect(route('settings.application'));

    expect($user->fresh()->enabled_modules)->toBe(['hostel']);

    $this->actingAs($user->fresh())->get(route('organisation.edit'))->assertOk()
        ->assertSee('data-nav-group="hostel"', false)
        ->assertSee('data-nav-group="dashboard" aria-label="Dashboard" aria-controls="nav-dashboard" aria-pressed="true"', false)
        ->assertDontSee('data-nav-group="inventory"', false)
        ->assertDontSee('data-nav-group="organisation"', false)
        ->assertDontSee('Payroll');
});

test('selecting every module stores no restriction so new modules stay visible', function () {
    $user = User::factory()->create(['enabled_modules' => ['hostel']]);

    Livewire::actingAs($user)->test(ApplicationSettings::class)
        ->assertSet('modules', ['hostel'])
        ->call('selectAll')->call('save')->assertHasNoErrors();

    expect($user->fresh()->enabled_modules)->toBeNull();
});

test('pages of a turned-off module cannot be opened by direct link', function () {
    $user = User::factory()->create(['enabled_modules' => ['hostel']]);

    $this->actingAs($user)->get(route('inventory.computers'))
        ->assertRedirect(route('settings.application'))
        ->assertSessionHas('status', 'That module is turned off. Select it in Application settings to use it again.');
    $this->actingAs($user)->get(route('courses.create'))->assertRedirect(route('settings.application'));
    $this->actingAs($user)->get(route('organisation.edit'))->assertOk();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['enabled_modules' => ['academics']])->save();
    $response = $this->actingAs($user->fresh())->get(route('courses.create'));
    expect($response->headers->get('Location'))->not->toBe(route('settings.application'));
});
