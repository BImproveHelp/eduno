<?php

use App\Livewire\Designations;
use App\Livewire\Employees;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function employeeUser(): User
{
    $user = User::factory()->create();
    $user->organisation()->create([
        'organization_name' => 'Example School', 'organization_type' => 'School',
        'official_email' => 'school@example.com', 'phone_number' => '1234567890',
        'address_line_1' => 'Example Street', 'district' => 'Example District', 'state' => 'Example State',
        'country' => 'India', 'postal_code' => '751001', 'contact_person_name' => 'Example Contact',
        'contact_person_phone' => '1234567890',
    ]);

    return $user;
}

function employeeDepartment(User $user): \App\Models\Department
{
    return $user->departments()->create(['department_code' => 'SCI', 'department_name' => 'Science', 'department_type' => 'Academic']);
}

function employeeDesignation(User $user): \App\Models\Designation
{
    return $user->designations()->create(['designation_code' => 'PROF', 'designation_name' => 'Professor', 'status' => true]);
}

function employeeFields(int $department, int $designation, array $overrides = []): array
{
    return array_merge([
        'category' => 'teaching', 'employee_code' => 'E001', 'first_name' => 'Sam',
        'middle_name' => null, 'last_name' => 'Example', 'gender' => null, 'date_of_birth' => null,
        'department_id' => $department, 'designation_id' => $designation,
        'employment_type' => 'permanent', 'joining_date' => '2024-01-01',
        'qualification' => '', 'experience' => '', 'email' => '', 'phone' => '1234567890',
        'alternative_phone' => '', 'current_address' => '', 'permanent_address' => '', 'status' => 'active',
    ], $overrides);
}

function employeeResume(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('resume.pdf', '%PDF-1.4 example');
}

test('employee and designation pages require authentication and organisation completion', function () {
    $this->get(route('employees.teachers'))->assertRedirect(route('login'));
    $this->get(route('designations.index'))->assertRedirect(route('login'));
    $this->getJson(route('employees.data'))->assertUnauthorized();

    $this->actingAs(User::factory()->create())->get(route('employees.teachers'))->assertRedirect(route('organisation.edit'));
    $this->getJson(route('employees.data'))->assertForbidden();
    Livewire::test(Employees::class, ['category' => 'teaching'])->assertForbidden();
    Livewire::test(Designations::class)->assertForbidden();
});

test('employees are created and edited with categories and required fields', function () {
    Storage::fake('local');
    $user = employeeUser();
    $department = employeeDepartment($user);
    $designation = employeeDesignation($user);
    $this->actingAs($user);

    $this->get(route('employees.teachers'))->assertOk()->assertSee('Teachers');
    $this->get(route('employees.non-teaching'))->assertOk()->assertSee('Non-Teaching Staff');
    $this->get(route('employees.contractual'))->assertOk()->assertSee('Contract Staff');
    $component = Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields($department->id, $designation->id, ['employee_code' => 'e001']))
        ->set('resume', employeeResume())
        ->call('save')->assertHasNoErrors()->assertSee('Employee created.');
    $employee = $user->employees()->firstOrFail();
    $this->assertDatabaseHas('employees', ['id' => $employee->id, 'user_id' => $user->id, 'employee_code' => 'E001', 'category' => 'teaching']);
    $component->call('edit', $employee->id)->set('form.category', 'contractual')->set('form.last_name', 'Updated')
        ->call('save')->assertHasNoErrors()->assertSee('Employee updated.');
    $this->assertDatabaseHas('employees', ['id' => $employee->id, 'category' => 'contractual', 'last_name' => 'Updated']);
});

test('employee form navigation preserves entered data and only shows submit on the last section', function () {
    $this->actingAs(employeeUser());

    $component = Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form.first_name', 'Sam')->assertSet('formSection', 'personal')
        ->assertSeeHtml('>Next</button>')->assertDontSeeHtml('>Previous</button>')->assertDontSeeHtml('type="submit"');
    $component->call('showSection', 'official')->assertSet('form.first_name', 'Sam')
        ->assertSeeHtml('>Previous</button>')->assertSeeHtml('>Next</button>')->assertDontSeeHtml('type="submit"');
    $component->call('showSection', 'contact')->assertSet('form.first_name', 'Sam')
        ->assertSeeHtml('>Previous</button>')->assertSeeHtml('>Next</button>')->assertDontSeeHtml('type="submit"');
    $component->call('showSection', 'photo')->assertSet('form.first_name', 'Sam')
        ->assertSeeHtml('>Previous</button>')->assertDontSeeHtml('>Next</button>')->assertSeeHtml('type="submit"')->assertSee('Cancel');
    $component->call('showSection', 'contact')->assertSet('form.first_name', 'Sam')->assertHasNoErrors();
});

test('employee validation rejects missing fields and other users references', function () {
    $user = employeeUser();
    $other = employeeUser();
    $this->actingAs($user);
    Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')->call('save')
        ->assertHasErrors(['form.employee_code' => 'required', 'form.first_name' => 'required', 'form.last_name' => 'required',
            'form.department_id' => 'required', 'form.designation_id' => 'required', 'form.joining_date' => 'required', 'form.phone' => 'required'])
        ->assertSet('formSection', 'personal')->assertSeeHtml('aria-invalid:border-red-600');
    Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields(employeeDepartment($other)->id, employeeDesignation($other)->id, ['phone' => 'invalid']))
        ->call('save')->assertHasErrors(['form.department_id' => 'exists', 'form.designation_id' => 'exists', 'form.phone' => 'regex']);
    $this->assertDatabaseCount('employees', 0);
});

test('employee form ignores unvalidated owner and photo paths', function () {
    Storage::fake('local');
    $user = employeeUser();
    $other = employeeUser();
    $this->actingAs($user);

    Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id, [
            'user_id' => $other->id, 'photo' => 'employee-photos/forged.webp', 'resume' => 'employee-resumes/forged.pdf',
        ]))->set('resume', employeeResume())->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('employees', ['user_id' => $user->id, 'employee_code' => 'E001', 'photo' => null]);
    expect($user->employees()->firstOrFail()->resume)->not->toBe('employee-resumes/forged.pdf');
});

test('employee codes stay reserved in the bin until permanent deletion', function () {
    Storage::fake('local');
    $user = employeeUser();
    $fields = employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id);
    $employee = $user->employees()->create($fields);
    $this->actingAs($user);
    $component = Livewire::test(Employees::class, ['category' => 'teaching'])->call('moveToBin', $employee->id);
    $component->call('create')->set('form', array_merge($fields, ['employee_code' => 'e001']))
        ->call('save')->assertHasErrors(['form.employee_code' => 'unique']);
    $component->call('showList', true)->call('restore', $employee->id)->assertSee('Employee restored.');
    $component->call('moveToBin', $employee->id)->call('permanentlyDelete', $employee->id)->assertSee('Employee permanently deleted.');
    $component->call('create')->set('form', $fields)->set('resume', employeeResume())->call('save')->assertHasNoErrors();
});

test('employee actions and photos cannot access another users records', function () {
    Storage::fake('local');
    $user = employeeUser();
    $other = employeeUser();
    $employee = $other->employees()->create(employeeFields(employeeDepartment($other)->id, employeeDesignation($other)->id, ['photo' => 'employee-photos/private.webp', 'resume' => 'employee-resumes/private.pdf']));
    Storage::disk('local')->put('employee-photos/private.webp', 'private');
    Storage::disk('local')->put('employee-resumes/private.pdf', 'private');
    $this->actingAs($user);

    Livewire::test(Employees::class, ['category' => 'teaching'])->call('edit', $employee->id)->assertNotFound();
    Livewire::test(Employees::class, ['category' => 'teaching'])->call('moveToBin', $employee->id)->assertNotFound();
    $this->get(route('employees.photo', $employee->id))->assertNotFound();
    $this->get(route('employees.resume', $employee->id))->assertNotFound();
    $employee->delete();
    Livewire::test(Employees::class, ['category' => 'teaching'])->call('restore', $employee->id)->assertNotFound();
    Livewire::test(Employees::class, ['category' => 'teaching'])->call('permanentlyDelete', $employee->id)->assertNotFound();
});

test('employee table is bounded, category filtered, tenant scoped and cache invalidated', function () {
    config(['cache.default' => 'employee-test', 'cache.stores.employee-test' => ['driver' => 'array', 'serialize' => true], 'cache.serializable_classes' => false]);
    $user = employeeUser();
    $other = employeeUser();
    $department = employeeDepartment($user);
    $designation = employeeDesignation($user);
    for ($i = 1; $i <= 12; $i++) {
        $user->employees()->create(employeeFields($department->id, $designation->id, ['employee_code' => 'E'.$i, 'first_name' => sprintf('Name %02d', $i)]));
    }
    $user->employees()->create(employeeFields($department->id, $designation->id, ['employee_code' => 'N1', 'category' => 'non_teaching']));
    $other->employees()->create(employeeFields(employeeDepartment($other)->id, employeeDesignation($other)->id, ['employee_code' => 'SECRET']));
    $this->actingAs($user);
    $url = route('employees.data', ['category' => 'teaching', 'draw' => 1, 'start' => 0, 'length' => 10, 'bin' => 0]);

    $this->getJson($url)->assertOk()->assertJsonPath('recordsTotal', 12)->assertJsonCount(10, 'data')
        ->assertJsonMissing(['employee_code' => 'SECRET'])->assertJsonMissing(['employee_code' => 'N1']);
    expect(Cache::has(Employee::listCacheKey($user->id, 'teaching', false)))->toBeTrue();
    $designation->update(['designation_name' => 'Lecturer']);
    $this->getJson($url)->assertJsonPath('data.0.designation', 'Lecturer');
    $this->getJson(route('employees.data', ['category' => 'teaching', 'draw' => 2, 'start' => 10, 'length' => 10, 'bin' => 0]))->assertJsonCount(2, 'data');
    $this->getJson(route('employees.data', ['category' => 'teaching', 'draw' => 3, 'start' => 0, 'length' => 101, 'bin' => 0]))->assertUnprocessable();
    $this->getJson(route('employees.data', ['category' => 'teaching', 'draw' => 4, 'start' => 0, 'length' => 10, 'bin' => 0, 'search' => ['value' => 'Name 12']]))->assertJsonPath('recordsFiltered', 1);
    $this->getJson(route('employees.data', ['category' => 'teaching', 'draw' => 5, 'start' => 0, 'length' => 10, 'bin' => 0, 'order' => [['column' => 0, 'dir' => 'invalid']]]))->assertUnprocessable();
});

test('department and designation bins protect employees and restoration requires both', function () {
    $user = employeeUser();
    $department = employeeDepartment($user);
    $designation = employeeDesignation($user);
    $employee = $user->employees()->create(employeeFields($department->id, $designation->id));
    $this->actingAs($user);
    $departments = Livewire::test('departments')->call('moveToBin', $department->id)->assertSee('Move or reassign employees');
    $designations = Livewire::test(Designations::class)->call('moveToBin', $designation->id)->assertSee('Move or reassign employees');
    $employees = Livewire::test(Employees::class, ['category' => 'teaching'])->call('moveToBin', $employee->id);
    $departments->call('moveToBin', $department->id)->call('permanentlyDelete', $department->id)->assertSee('Permanently delete or reassign employees');
    $designations->call('moveToBin', $designation->id)->call('permanentlyDelete', $designation->id)->assertSee('Permanently delete or reassign all employees');
    $employees->call('restore', $employee->id)->assertSee('Restore the department');
    $departments->call('restore', $department->id);
    $employees->call('restore', $employee->id)->assertSee('Restore the designation');
    $designations->call('restore', $designation->id);
    $employees->call('restore', $employee->id)->assertSee('Employee restored.');
});

test('designation codes are user-scoped and remain reserved in the bin', function () {
    $user = employeeUser();
    $designation = employeeDesignation($user);
    $this->actingAs($user);
    $component = Livewire::test(Designations::class)->call('moveToBin', $designation->id)
        ->set('form', ['designation_code' => 'prof', 'designation_name' => 'Other', 'description' => '', 'status' => true])
        ->call('save')->assertHasErrors(['form.designation_code' => 'unique']);
    $component->call('restore', $designation->id)->call('edit', $designation->id)
        ->set('form.designation_name', 'Senior professor')->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('designations', ['id' => $designation->id, 'designation_name' => 'Senior professor']);
});

test('designation actions cannot change another users records', function () {
    $user = employeeUser();
    $other = employeeUser();
    $designation = employeeDesignation($other);
    $this->actingAs($user);

    Livewire::test(Designations::class)->call('edit', $designation->id)->assertNotFound();
    Livewire::test(Designations::class)->call('moveToBin', $designation->id)->assertNotFound();
    $designation->delete();
    Livewire::test(Designations::class)->call('restore', $designation->id)->assertNotFound();
    Livewire::test(Designations::class)->call('permanentlyDelete', $designation->id)->assertNotFound();
});

test('employee photos are resized, private and removed after permanent deletion', function () {
    Storage::fake('local');
    $user = employeeUser();
    $this->actingAs($user);
    $component = Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id))
        ->set('photo', UploadedFile::fake()->image('photo.jpg', 2000, 1000))
        ->set('resume', employeeResume())
        ->call('save')->assertHasNoErrors();
    $employee = $user->employees()->firstOrFail();
    Storage::disk('local')->assertExists($employee->photo);
    $dimensions = getimagesize(Storage::disk('local')->path($employee->photo));
    expect($dimensions[0])->toBe(1600)->and($dimensions[1])->toBe(800);
    $this->get(route('employees.photo', $employee->id))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $component->call('moveToBin', $employee->id)->call('permanentlyDelete', $employee->id);
    Storage::disk('local')->assertMissing($employee->photo);
    Storage::disk('local')->assertMissing($employee->resume);
});

test('invalid employee photos are rejected without saving the employee', function () {
    Storage::fake('local');
    $user = employeeUser();
    $this->actingAs($user);

    Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id))
        ->set('photo', UploadedFile::fake()->create('photo.svg', 1, 'image/svg+xml'))
        ->call('save')->assertHasErrors(['photo'])->assertSet('formSection', 'photo');
    $this->assertDatabaseCount('employees', 0);
});

test('a resume is required for new employees and existing employees without one', function () {
    $user = employeeUser();
    $fields = employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id);
    $this->actingAs($user);

    Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')->set('form', $fields)
        ->call('save')->assertHasErrors(['resume' => 'required'])->assertSet('formSection', 'photo')
        ->assertSee('The resume field is required.');
    $this->assertDatabaseCount('employees', 0);
    $employee = $user->employees()->create($fields);
    Livewire::test(Employees::class, ['category' => 'teaching'])->call('edit', $employee->id)
        ->call('save')->assertHasErrors(['resume' => 'required'])->assertSet('formSection', 'photo');
});

test('pdf and docx resumes can be replaced and downloaded privately', function (string $filename, string $mime) {
    Storage::fake('local');
    $user = employeeUser();
    $this->actingAs($user);
    $component = Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id))
        ->set('resume', UploadedFile::fake()->create($filename, 2048, $mime))
        ->call('save')->assertHasNoErrors();
    $employee = $user->employees()->firstOrFail();
    $oldResume = $employee->resume;
    Storage::disk('local')->assertExists($oldResume);
    $response = $this->get(route('employees.resume', $employee->id))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;');
    $component->call('edit', $employee->id)->set('resume', employeeResume())->call('save')->assertHasNoErrors();
    $employee->refresh();
    expect($employee->resume)->not->toBe($oldResume);
    Storage::disk('local')->assertMissing($oldResume);
    Storage::disk('local')->assertExists($employee->resume);
    $component->call('edit', $employee->id)->set('form.first_name', 'Updated')->call('save')->assertHasNoErrors();
    expect($employee->fresh()->resume)->toBe($employee->resume);
})->with([
    'PDF' => ['resume.pdf', 'application/pdf'],
    'DOCX' => ['resume.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
]);

test('resume validation rejects disallowed types and files larger than 2 MB', function (string $filename, int $size, string $mime, string $rule) {
    Storage::fake('local');
    $user = employeeUser();
    $this->actingAs($user);

    Livewire::test(Employees::class, ['category' => 'teaching'])->call('create')
        ->set('form', employeeFields(employeeDepartment($user)->id, employeeDesignation($user)->id))
        ->set('resume', UploadedFile::fake()->create($filename, $size, $mime))
        ->call('save')->assertHasErrors(['resume' => $rule]);
    $this->assertDatabaseCount('employees', 0);
})->with([
    'wrong type' => ['resume.txt', 1, 'text/plain', 'mimes'],
    'too large' => ['resume.pdf', 2049, 'application/pdf', 'max'],
]);
