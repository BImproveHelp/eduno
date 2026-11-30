<?php

test('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<title>Eduno | Login</title>', false)
        ->assertSee('href="'.asset('favicon.svg').'?v=eduno"', false);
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
