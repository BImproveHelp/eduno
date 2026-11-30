<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

function organisationDetails(array $overrides = []): array
{
    return array_merge([
        'organization_name' => 'Example Training Centre',
        'organization_type' => 'Training institute',
        'official_email' => 'office@example.com',
        'phone_number' => '+15551234567',
        'address_line_1' => '12 Example Street',
        'district' => 'Example District',
        'state' => 'Example State',
        'country' => 'India',
        'postal_code' => '751001',
        'contact_person_name' => 'Jamie Davis',
        'contact_person_phone' => '+15557654321',
    ], $overrides);
}

test('guests cannot read or save organisation information or logos', function () {
    $this->get(route('organisation.edit'))->assertRedirect(route('login'));
    $this->put(route('organisation.update'), organisationDetails())->assertRedirect(route('login'));
    $this->get(route('organisation.logo'))->assertRedirect(route('login'));

    $this->assertDatabaseCount('organisations', 0);
});

test('the dashboard is locked until organisation information is saved', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('<title>Eduno | Dashboard</title>', false)
        ->assertSee('Complete Registration')
        ->assertSee(route('organisation.edit'))
        ->assertDontSee('Management overview');

    $this->get(route('organisation.edit'))->assertOk()
        ->assertSee('<title>Eduno | Complete registration</title>', false)
        ->assertSee('Organisation name')
        ->assertSee('aria-label="Menu groups"', false)
        ->assertSee('id="dashboard-navigation"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('aria-current="page">Complete registration', false)
        ->assertDontSee('Back to dashboard')
        ->assertSee(route('dashboard').'#overview', false);
});

test('saving organisation details links them to the signed-in user and unlocks the dashboard', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $response = $this->actingAs($user)->put(route('organisation.update'), organisationDetails([
        'user_id' => $otherUser->id,
        'status' => 'verified',
        'is_verified' => true,
        'pan_number' => 'ABCDE1234F',
        'gstin_number' => '22AAAAA0000A1Z5',
        'msme_registration_number' => 'UDYAM-EX-00-0000001',
        'iso_certificate_number' => 'ISO-EXAMPLE-001',
        'opening_time' => '09:00',
        'closing_time' => '18:00',
    ]));

    $response->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('organisations', [
        'user_id' => $user->id,
        'organization_name' => 'Example Training Centre',
        'pan_number' => 'ABCDE1234F',
        'gstin_number' => '22AAAAA0000A1Z5',
        'status' => 'active',
        'is_verified' => false,
    ]);
    $this->assertDatabaseMissing('organisations', ['user_id' => $otherUser->id]);
    $this->get(route('dashboard'))->assertOk()
        ->assertSee('Management overview')
        ->assertDontSee('Demo data')
        ->assertSee('Registered students')
        ->assertSee('Student admissions')
        ->assertSee('Academic setup')
        ->assertSee('Staff & HR')
        ->assertSee('Payroll summary')
        ->assertSee('Fee setup')
        ->assertSee('Inventory & assets')
        ->assertSee('Fee collection report')
        ->assertDontSee('My courses')
        ->assertDontSee('Complete Registration');
});

test('organisation updates remain owner-scoped and invalidate cached details', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherOrganisation = $otherUser->organisation()->create(organisationDetails(['organization_name' => 'Other organisation']));
    $this->actingAs($user)->put(route('organisation.update'), organisationDetails())->assertRedirect(route('dashboard'));
    $this->get(route('organisation.edit'))->assertOk()->assertSee('Example Training Centre');
    expect(Cache::has('users:'.$user->id.':organisation:attributes'))->toBeTrue();

    $this->put(route('organisation.update'), organisationDetails([
        'user_id' => $otherUser->id,
        'id' => $otherOrganisation->id,
        'organization_name' => 'Updated organisation',
    ]))->assertRedirect(route('dashboard'));

    expect(Cache::has('users:'.$user->id.':organisation:attributes'))->toBeFalse();
    $this->assertDatabaseCount('organisations', 2);
    $this->assertDatabaseHas('organisations', ['user_id' => $otherUser->id, 'organization_name' => 'Other organisation']);
    $this->get(route('organisation.edit'))->assertOk()->assertSee('Updated organisation')->assertDontSee('Other organisation');
});

test('missing required organisation details do not unlock the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('organisation.update'), [])
        ->assertSessionHasErrors([
            'organization_name', 'organization_type', 'official_email', 'phone_number',
            'address_line_1', 'district', 'state', 'country', 'postal_code',
            'contact_person_name', 'contact_person_phone',
        ]);

    $this->assertDatabaseCount('organisations', 0);
    $this->get(route('dashboard'))->assertOk()->assertSee('Complete Registration');
});

test('organisation validation errors are displayed inline beside the fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('organisation.edit'))
        ->put(route('organisation.update'), [])
        ->assertRedirect(route('organisation.edit'));

    $this->get(route('organisation.edit'))->assertOk()
        ->assertSee('aria-describedby="organization_name-error"', false)
        ->assertSee('id="organization_name-error" role="alert" class="mt-1 text-xs text-red-600"', false)
        ->assertSee('The organisation name field is required.')
        ->assertSee('aria-invalid:border-red-600', false);
});

test('invalid optional organisation data is rejected', function (array $invalid, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('organisation.update'), organisationDetails($invalid))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('organisations', 0);
})->with([
    'unsafe website URL' => [['website_url' => 'javascript:alert(1)'], 'website_url'],
    'invalid PAN' => [['pan_number' => '123'], 'pan_number'],
    'invalid GSTIN' => [['gstin_number' => '123'], 'gstin_number'],
    'invalid phone' => [['whatsapp_number' => 'not-a-phone'], 'whatsapp_number'],
    'missing closing time' => [['opening_time' => '09:00'], 'closing_time'],
]);

test('logos are private and cannot be read by another account', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)->put(route('organisation.update'), organisationDetails([
        'organization_logo' => UploadedFile::fake()->image('logo.png'),
    ]))->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

    $organisation = $user->organisation()->firstOrFail();
    Storage::disk('local')->assertExists($organisation->organization_logo);
    $this->get(route('organisation.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->actingAs($otherUser)->get(route('organisation.logo'))->assertNotFound();
});

test('updating without a logo preserves it and replacing it removes the old file', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $this->actingAs($user)->put(route('organisation.update'), organisationDetails([
        'organization_logo' => UploadedFile::fake()->image('old.png'),
    ]))->assertRedirect(route('dashboard'));
    $oldLogo = $user->organisation()->firstOrFail()->organization_logo;
    $this->put(route('organisation.update'), organisationDetails())->assertRedirect(route('dashboard'));
    Storage::disk('local')->assertExists($oldLogo);

    $this->put(route('organisation.update'), organisationDetails([
        'organization_logo' => UploadedFile::fake()->image('new.png'),
    ]))->assertRedirect(route('dashboard'));

    Storage::disk('local')->assertMissing($oldLogo);
    Storage::disk('local')->assertExists($user->organisation()->firstOrFail()->organization_logo);
});

test('non-image logo uploads are rejected', function () {
    Storage::fake('local');
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('organisation.update'), organisationDetails([
        'organization_logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'),
    ]))->assertSessionHasErrors('organization_logo');

    $this->assertDatabaseCount('organisations', 0);
});

test('logos larger than 2 MB are rejected', function () {
    Storage::fake('local');
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('organisation.update'), organisationDetails([
        'organization_logo' => UploadedFile::fake()->image('logo.png')->size(2049),
    ]))->assertSessionHasErrors('organization_logo');

    $this->assertDatabaseCount('organisations', 0);
});

test('organisation form escapes saved free-text values', function () {
    $user = User::factory()->create();
    $name = '<script>alert(1)</script>';
    $user->organisation()->create(organisationDetails(['organization_name' => $name]));

    $this->actingAs($user)->get(route('organisation.edit'))
        ->assertOk()
        ->assertSee($name)
        ->assertDontSee($name, false);
});

test('organisation pages work when the cache disallows serialized classes', function () {
    config([
        'cache.default' => 'organisation-test',
        'cache.stores.organisation-test' => ['driver' => 'array', 'serialize' => true],
        'cache.serializable_classes' => false,
    ]);
    $user = User::factory()->create();
    $user->organisation()->create(organisationDetails());
    $this->actingAs($user)->get(route('organisation.edit'))->assertOk();

    $this->get(route('organisation.edit'))->assertOk()->assertSee('Example Training Centre');
    $this->get(route('dashboard'))->assertOk()->assertSee('Management overview');
});
