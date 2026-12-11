<?php

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;

test('the sitemap contains only public content URLs on the configured canonical origin', function () {
    config(['app.url' => 'https://educoapp.org/']);

    $response = $this->get('http://localhost/sitemap.xml');

    $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();
    $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    expect(array_map(fn ($loc) => (string) $loc, $xml->xpath('/s:urlset/s:url/s:loc')))
        ->toBe(['https://educoapp.org/', 'https://educoapp.org/updates']);
});

test('robots advertises the sitemap using the configured origin and restricts internal endpoints', function () {
    config(['app.url' => 'https://educoapp.org']);

    $this->get('/robots.txt')->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee("User-agent: *\nAllow: /", false)
        ->assertSee('Disallow: /superadmin/', false)
        ->assertSee('Disallow: /updates/latest', false)
        ->assertSee('Disallow: /livewire/', false)
        ->assertSee('Sitemap: https://educoapp.org/sitemap.xml', false);
});

test('the homepage shares configured metadata and safe structured data without tracking query parameters', function () {
    config(['app.url' => 'https://educoapp.org']);
    foreach ([
        'meta_title' => 'Eduno | Institution management',
        'meta_description' => 'Manage academics & admissions. </script><script>alert(1)</script>',
        'og_image_url' => 'https://educoapp.org/social.png',
    ] as $key => $value) {
        SiteSetting::query()->create(['key' => $key, 'value' => $value]);
    }

    $response = $this->get('/?utm_source=search');

    $response->assertOk()
        ->assertSee('<title>Eduno | Institution management</title>', false)
        ->assertSee('<link rel="canonical" href="https://educoapp.org/">', false)
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
        ->assertSee('<meta property="og:url" content="https://educoapp.org/">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="twitter:image" content="https://educoapp.org/social.png">', false)
        ->assertDontSee('</script><script>alert(1)</script>', false);
    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
    $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    expect($schema['@context'])->toBe('https://schema.org');
    expect($schema['@graph'][0])->toMatchArray([
        '@type' => 'WebSite',
        'name' => 'Eduno',
        'url' => 'https://educoapp.org/',
    ]);
    expect($schema['@graph'][1])->toMatchArray([
        '@type' => 'SoftwareApplication',
        'name' => 'Eduno',
        'applicationCategory' => 'EducationalApplication',
        'description' => 'Manage academics & admissions. </script><script>alert(1)</script>',
    ]);
});

test('updates have page specific metadata and older pages are not indexed', function () {
    config(['app.url' => 'https://educoapp.org']);
    Http::preventStrayRequests();
    Http::fake(['https://api.github.com/repos/BImproveHelp/eduno/commits*' => Http::response([])]);

    $this->get('/updates?utm_source=search')->assertOk()
        ->assertSee('<title>Eduno | Updates</title>', false)
        ->assertSee('<link rel="canonical" href="https://educoapp.org/updates">', false)
        ->assertSee('<meta name="description" content="Follow Eduno education management software updates', false)
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false);
    $this->get('/updates?page=2')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    Http::assertSentCount(2);
});

test('account pages are not indexed or advertised as public content', function (string $path) {
    $this->get($path)->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertDontSee('rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
})->with(['/login', '/register', '/forgot-password', '/waitlist/thanks']);

test('the superadmin login page is not indexed', function () {
    $this->get('/superadmin/login')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});
