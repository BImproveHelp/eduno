<?php

use App\Models\AcademicSession;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

function academicSessionUser(): User
{
    $user = User::factory()->create();
    $user->organisation()->create([
        'organization_name' => 'Example School',
        'organization_type' => 'School',
        'official_email' => 'school@example.com',
        'phone_number' => '1234567890',
        'address_line_1' => 'Example Street',
        'district' => 'Example District',
        'state' => 'Example State',
        'country' => 'India',
        'postal_code' => '751001',
        'contact_person_name' => 'Example Contact',
        'contact_person_phone' => '1234567890',
    ]);

    return $user;
}

test('academic sessions require authentication and completed organisation information', function () {
    $this->get(route('academic-sessions.index'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('academic-sessions.index'))->assertRedirect(route('organisation.edit'));
    Livewire::test('academic-sessions')->assertForbidden();
});

test('a user can create and edit sessions and cannot create duplicates', function () {
    $user = academicSessionUser();
    $this->actingAs($user)->get(route('academic-sessions.index'))->assertOk()
        ->assertSee('Academic sessions')
        ->assertDontSee('Delete');

    $component = Livewire::test('academic-sessions')
        ->set('startYear', '2026')->set('endYear', '2027')
        ->call('save')->assertHasNoErrors()->assertSee('Academic session created.');

    $session = $user->academicSessions()->firstOrFail();
    $this->assertDatabaseHas('academic_sessions', ['id' => $session->id, 'user_id' => $user->id, 'start_year' => '2026', 'end_year' => '2027']);

    $component->set('startYear', '2026')->set('endYear', '2027')
        ->call('save')->assertHasErrors(['startYear' => 'unique'])
        ->assertSee('This academic session already exists.');
    $this->assertDatabaseCount('academic_sessions', 1);

    $component->call('edit', $session->id)
        ->set('endYear', '2028')->call('save')
        ->assertHasNoErrors()->assertSee('Academic session updated.');
    $this->assertDatabaseHas('academic_sessions', ['id' => $session->id, 'user_id' => $user->id, 'start_year' => '2026', 'end_year' => '2028']);
});

test('year fields are required, valid four-digit years and ordered', function () {
    $this->actingAs(academicSessionUser());

    Livewire::test('academic-sessions')->call('save')
        ->assertHasErrors(['startYear' => 'required', 'endYear' => 'required'])
        ->assertSee('The start year field is required.')
        ->assertSee('The end year field is required.')
        ->assertSeeHtml('aria-describedby="start-year-error" aria-invalid="true"')
        ->assertSeeHtml('aria-invalid:border-red-600');

    Livewire::test('academic-sessions')->set('startYear', '26')->set('endYear', '2027')
        ->call('save')->assertHasErrors(['startYear' => 'digits']);

    Livewire::test('academic-sessions')->set('startYear', '2026')->set('endYear', '2026')
        ->call('save')->assertHasErrors(['endYear' => 'gt'])
        ->assertSee('The end year must be later than the start year.');

    $this->assertDatabaseCount('academic_sessions', 0);
});

test('overlapping years and identical sessions owned by different users are allowed', function () {
    $user = academicSessionUser();
    $other = academicSessionUser();
    $other->academicSessions()->create(['start_year' => '2026', 'end_year' => '2027']);
    $user->academicSessions()->create(['start_year' => '2025', 'end_year' => '2027']);
    $this->actingAs($user);

    Livewire::test('academic-sessions')->set('startYear', '2026')->set('endYear', '2027')
        ->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('academic_sessions', ['user_id' => $user->id, 'start_year' => '2026', 'end_year' => '2027']);
    $this->assertDatabaseCount('academic_sessions', 3);
});

test('sessions are isolated and another user cannot edit them', function () {
    $user = academicSessionUser();
    $other = academicSessionUser();
    $otherSession = $other->academicSessions()->create(['start_year' => '2080', 'end_year' => '2081']);
    $this->actingAs($user);

    Livewire::test('academic-sessions')->assertDontSee('2080')
        ->call('edit', $otherSession->id)->assertNotFound();

    $this->assertDatabaseHas('academic_sessions', ['id' => $otherSession->id, 'user_id' => $other->id, 'start_year' => '2080']);
});

test('search and pagination show only matching sessions for the current user', function () {
    $user = academicSessionUser();
    for ($year = 2010; $year <= 2021; $year++) {
        $user->academicSessions()->create(['start_year' => (string) $year, 'end_year' => (string) ($year + 1)]);
    }
    $other = academicSessionUser();
    $other->academicSessions()->create(['start_year' => '2080', 'end_year' => '2081']);
    $this->actingAs($user);

    $component = Livewire::test('academic-sessions')->assertSee('2021')->assertDontSee('2010')->assertDontSee('2080');
    $component->call('nextPage')->assertSee('2010')->assertDontSee('2021');
    $component->set('search', '2021')->assertSee('2021')->assertDontSee('2010');
    $component->set('search', '%')->assertSee('Enter up to four digits to search.')->assertSee('No academic sessions found.');
});

test('cached first page is refreshed after saving and uses serializable data', function () {
    config([
        'cache.default' => 'academic-sessions-test',
        'cache.stores.academic-sessions-test' => ['driver' => 'array', 'serialize' => true],
        'cache.serializable_classes' => false,
    ]);
    $user = academicSessionUser();
    $this->actingAs($user);

    $component = Livewire::test('academic-sessions')->assertSee('No academic sessions found.');
    expect(Cache::has(AcademicSession::firstPageCacheKey($user->id)))->toBeTrue();

    $component->set('startYear', '2026')->set('endYear', '2027')->call('save')
        ->assertHasNoErrors()->assertSee('2026')->assertDontSee('No academic sessions found.');
    Livewire::test('academic-sessions')->assertSee('2026');
});

test('livewire actions require organisation information on every request', function () {
    $user = academicSessionUser();
    $this->actingAs($user);
    $component = Livewire::test('academic-sessions');
    $user->organisation()->firstOrFail()->delete();

    $component->call('save')->assertForbidden();
    $this->assertDatabaseCount('academic_sessions', 0);
});
