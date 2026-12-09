<?php

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

function departmentUser(): User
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

test('departments require authentication and completed organisation information', function () {
    $this->get(route('departments.index'))->assertRedirect(route('login'));
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('departments.index'))->assertRedirect(route('organisation.edit'));
    Livewire::test('departments')->assertForbidden();
});

test('an existing Livewire page cannot save departments after account deactivation', function () {
    $user = departmentUser();
    $user->status = 'active';
    $user->save();
    $page = $this->actingAs($user)->get(route('departments.index'));
    $page->assertOk()->assertSee('wire:snapshot="', false);
    $snapshot = html_entity_decode(
        str($page->getContent())->betweenFirst('wire:snapshot="', '"')->toString(),
        ENT_QUOTES,
        'UTF-8',
    );
    $user->status = 'inactive';
    $user->save();

    $this->postJson(Livewire::getUpdateUri(), [
        'components' => [[
            'snapshot' => $snapshot,
            'updates' => [
                'form.department_code' => 'CSE',
                'form.department_name' => 'Computer Science',
                'form.department_type' => 'Academic',
            ],
            'calls' => [['method' => 'save', 'params' => []]],
        ]],
    ], ['X-Livewire' => 'true'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest('web');
    $this->assertDatabaseCount('departments', 0);
});

test('users can create and edit departments with all fields and status', function () {
    $user = departmentUser();
    $this->actingAs($user)->get(route('departments.index'))->assertOk()->assertSee('Departments');

    $component = Livewire::test('departments')
        ->set('form.department_code', ' cse ')
        ->set('form.department_name', 'Computer Science')
        ->set('form.department_type', 'Academic')
        ->set('form.short_name', 'CS')
        ->set('form.description', 'Computing courses')
        ->set('form.head_of_department', 'Sam')
        ->set('form.contact_email', 'cs@example.com')
        ->set('form.contact_phone', '+911234567890')
        ->set('form.office_location', 'Room 1')
        ->set('form.status', false)
        ->call('save')->assertHasNoErrors()->assertSee('Department created.')->assertSee('Inactive');

    $department = $user->departments()->firstOrFail();
    $this->assertDatabaseHas('departments', [
        'id' => $department->id, 'user_id' => $user->id, 'department_code' => 'CSE',
        'department_name' => 'Computer Science', 'department_type' => 'Academic',
        'short_name' => 'CS', 'description' => 'Computing courses', 'head_of_department' => 'Sam',
        'contact_email' => 'cs@example.com', 'contact_phone' => '+911234567890',
        'office_location' => 'Room 1', 'status' => false,
    ]);

    $component->call('edit', $department->id)->set('form.department_name', 'Computing')
        ->set('form.status', true)->call('save')->assertHasNoErrors()->assertSee('Department updated.');
    $this->assertDatabaseHas('departments', ['id' => $department->id, 'department_name' => 'Computing', 'status' => true]);
});

test('invalid department information produces inline errors and is not saved', function () {
    $this->actingAs(departmentUser());

    Livewire::test('departments')->call('save')
        ->assertHasErrors(['form.department_code' => 'required', 'form.department_name' => 'required', 'form.department_type' => 'required'])
        ->assertSee('The department code field is required.')
        ->assertSeeHtml('aria-describedby="department_code-error" aria-invalid="true"')
        ->assertSeeHtml('aria-invalid:border-red-600');

    Livewire::test('departments')->set('form.department_code', 'C SE')
        ->set('form.department_name', 'Example')->set('form.department_type', 'Other')
        ->set('form.contact_email', 'not-an-email')->set('form.contact_phone', '123')
        ->call('save')->assertHasErrors([
            'form.department_code' => 'regex', 'form.department_type' => 'in',
            'form.contact_email' => 'email', 'form.contact_phone' => 'regex',
        ]);
    $this->assertDatabaseCount('departments', 0);
});

test('active department codes are unique per user and deleted codes can be reused', function () {
    $user = departmentUser();
    $other = departmentUser();
    $original = $user->departments()->create(['department_code' => 'CSE', 'department_name' => 'Original', 'department_type' => 'Academic']);
    $other->departments()->create(['department_code' => 'CSE', 'department_name' => 'Other', 'department_type' => 'Academic']);
    $this->actingAs($user);

    $component = Livewire::test('departments')->set('form.department_code', 'cse')
        ->set('form.department_name', 'Replacement')->set('form.department_type', 'Academic')
        ->call('save')->assertHasErrors(['form.department_code' => 'unique'])
        ->assertSee('This department code is already in use.');
    $component->call('moveToBin', $original->id)->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('departments', ['user_id' => $user->id, 'department_name' => 'Replacement', 'deleted_at' => null]);

    $component->call('showList', true)->call('restore', $original->id)
        ->assertSee('This department cannot be restored because its code is already in use.');
    $this->assertSoftDeleted('departments', ['id' => $original->id]);

    $replacement = $user->departments()->where('department_code', 'CSE')->firstOrFail();
    $component->call('moveToBin', $replacement->id)->call('restore', $original->id)
        ->assertSee('Department restored.');
    $this->assertDatabaseHas('departments', ['id' => $original->id, 'deleted_at' => null]);
});

test('database prevents case-insensitive duplicate active codes for the same user', function () {
    $user = departmentUser();
    $user->departments()->create(['department_code' => 'CSE', 'department_name' => 'Computing', 'department_type' => 'Academic']);

    expect(fn () => $user->departments()->create(['department_code' => 'cse', 'department_name' => 'Duplicate', 'department_type' => 'Academic']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('bin supports restoring and permanently deleting departments', function () {
    $user = departmentUser();
    $department = $user->departments()->create(['department_code' => 'ADM', 'department_name' => 'Administration', 'department_type' => 'Admin']);
    $this->actingAs($user);

    $component = Livewire::test('departments')->call('moveToBin', $department->id)
        ->assertSee('Department moved to the bin.')->assertDontSee('Administration');
    $this->assertSoftDeleted('departments', ['id' => $department->id]);

    $component->call('showList', true)->assertSee('Administration')->call('restore', $department->id)
        ->assertSee('Department restored.')->assertDontSee('Administration');
    $this->assertDatabaseHas('departments', ['id' => $department->id, 'deleted_at' => null]);

    $component->call('showList', false)->call('moveToBin', $department->id)
        ->call('showList', true)->call('permanentlyDelete', $department->id)
        ->assertSee('Department permanently deleted.');
    $this->assertDatabaseMissing('departments', ['id' => $department->id]);
});

test('users cannot view or modify another user departments including the bin', function () {
    $user = departmentUser();
    $other = departmentUser();
    $active = $other->departments()->create(['department_code' => 'OTHER', 'department_name' => 'Other department', 'department_type' => 'Support']);
    $trashed = $other->departments()->create(['department_code' => 'BIN', 'department_name' => 'Other deleted', 'department_type' => 'Support']);
    $trashed->delete();
    $this->actingAs($user);

    Livewire::test('departments')->assertDontSee('Other department')->call('edit', $active->id)->assertNotFound();
    Livewire::test('departments')->call('moveToBin', $active->id)->assertNotFound();
    Livewire::test('departments')->call('showList', true)->assertDontSee('Other deleted')->call('restore', $trashed->id)->assertNotFound();
    Livewire::test('departments')->call('permanentlyDelete', $trashed->id)->assertNotFound();
    $this->assertDatabaseHas('departments', ['id' => $active->id, 'deleted_at' => null]);
    $this->assertSoftDeleted('departments', ['id' => $trashed->id]);
});

test('search and pagination work for departments', function () {
    $user = departmentUser();
    for ($i = 1; $i <= 12; $i++) {
        $user->departments()->create(['department_code' => 'D'.$i, 'department_name' => sprintf('Department %02d', $i), 'department_type' => 'Academic']);
    }
    $this->actingAs($user);

    $component = Livewire::test('departments')->assertSee('Department 01')->assertDontSee('Department 12');
    $component->call('nextPage')->assertSee('Department 12')->assertDontSee('Department 01');
    $component->set('search', 'Department 01')->assertSee('Department 01')->assertDontSee('Department 12');
    $component->set('search', 'D12')->assertSee('Department 12')->assertDontSee('Department 01');
});

test('department cache uses plain data and is invalidated across bin operations', function () {
    config([
        'cache.default' => 'department-test',
        'cache.stores.department-test' => ['driver' => 'array', 'serialize' => true],
        'cache.serializable_classes' => false,
    ]);
    $user = departmentUser();
    $department = $user->departments()->create(['department_code' => 'CSE', 'department_name' => 'Computing', 'department_type' => 'Academic']);
    $this->actingAs($user);

    $component = Livewire::test('departments')->assertSee('Computing');
    expect(Cache::has(Department::firstPageCacheKey($user->id, false)))->toBeTrue();
    $component->call('showList', true)->assertDontSee('Computing');
    $component->call('showList', false)->call('moveToBin', $department->id)->assertDontSee('Computing');
    $component->call('showList', true)->assertSee('Computing')->call('restore', $department->id)->assertDontSee('Computing');
    $component->call('showList', false)->assertSee('Computing');
    Livewire::test('departments')->assertSee('Computing');
});

test('department actions require organisation information on every request', function () {
    $user = departmentUser();
    $this->actingAs($user);
    $component = Livewire::test('departments');
    $user->organisation()->firstOrFail()->delete();

    $component->call('save')->assertForbidden();
    $this->assertDatabaseCount('departments', 0);
});

test('department names are escaped in the table', function () {
    $user = departmentUser();
    $user->departments()->create(['department_code' => 'TEST', 'department_name' => '<script>alert(1)</script>', 'department_type' => 'Support']);
    $this->actingAs($user);

    Livewire::test('departments')->assertSee('<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', false);
});
