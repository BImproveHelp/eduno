<?php

use App\Models\User;

test('the home page welcomes guests and links to authentication and the complete structure', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<title>Eduno | Education management, in one place</title>', false)
        ->assertSee('href="'.asset('favicon.svg').'?v=eduno"', false)
        ->assertSee('href="'.url('/login').'"', false)
        ->assertSee('href="'.route('register').'"', false)
        ->assertSee('Explore the complete structure')
        ->assertSeeInOrder(['Explore the complete structure', 'Less switching. More getting things done.', 'Built with tools you know'])
        ->assertSee('Create your Eduno account')
        ->assertSee('Join the Eduno waitlist')
        ->assertSee('Our team reviews requests before activating accounts.')
        ->assertSee('Organization Management')
        ->assertSee('Student Management')
        ->assertSee('Staff &amp; HR Management', false)
        ->assertSee('Course &amp; Academic Management', false)
        ->assertSee('Timetable Management')
        ->assertSee('Fee Management')
        ->assertSee('Reports')
        ->assertSee('Inventory &amp; Asset Management', false)
        ->assertSee('href="'.route('admissions.applications').'"', false)
        ->assertSee('Coming soon')
        ->assertSee('educoapp.org')
        ->assertSee('href="https://github.com/BImproveHelp/eduno"', false)
        ->assertSee('href="https://github.com/BImproveHelp/eduno/issues/new/choose"', false)
        ->assertSee('href="'.route('updates').'"', false)
        ->assertSee('<details class="group/folder">', false)
        ->assertDontSee('name="password"', false);
});

test('signed-in users can visit the landing page and return to their dashboard', function () {
    $user = User::factory()->create(['status' => 'active']);

    $this->actingAs($user)->get('/')
        ->assertOk()
        ->assertSee('Open dashboard')
        ->assertSee('Open your workspace')
        ->assertSee('Continue to your dashboard')
        ->assertDontSee('Join the Eduno waitlist')
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('href="'.route('login').'"', false)
        ->assertDontSee('href="'.route('register').'"', false);
});

test('not found pages use Eduno branding', function () {
    $this->get('/page-that-does-not-exist')->assertNotFound()
        ->assertSee('<title>Eduno | Not Found</title>', false)
        ->assertSee('href="'.asset('favicon.svg').'?v=eduno"', false);
});

test('the debug error layout keeps its diagnostic content and uses the Eduno favicon', function () {
    $html = view('vendor.laravel-exceptions-renderer.components.layout', ['slot' => 'Diagnostic details'])->render();

    expect($html)->toContain('<title>Eduno | Application Error</title>')
        ->toContain('href="'.asset('favicon.svg').'?v=eduno"')
        ->toContain('Diagnostic details');
});
