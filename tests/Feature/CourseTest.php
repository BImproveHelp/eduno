<?php

use App\Livewire\Courses;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function courseUser(): User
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

function courseDepartment(User $user): \App\Models\Department
{
    return $user->departments()->create(['department_code' => 'CS', 'department_name' => 'Computing', 'department_type' => 'Academic']);
}

function courseFields(int $departmentId, array $overrides = []): array
{
    return array_merge([
        'department_id' => $departmentId, 'course_code' => 'DCA', 'course_name' => 'Computer Applications',
        'short_name' => 'DCA', 'registration_under' => 'University', 'course_type' => 'Diploma',
        'duration' => 2, 'duration_type' => 'years', 'total_semesters' => 4, 'course_fee' => '5000.00',
        'admission_fee' => '0', 'exam_fee' => '0', 'registration_fee' => '0',
        'seat_capacity' => null, 'description' => '', 'status' => true,
    ], $overrides);
}

test('course pages and data require authentication and organisation completion', function () {
    $this->get(route('courses.index'))->assertRedirect(route('login'));
    $this->get(route('courses.create'))->assertRedirect(route('login'));
    $this->getJson(route('courses.data'))->assertUnauthorized();
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('courses.index'))->assertRedirect(route('organisation.edit'));
    $this->getJson(route('courses.data'))->assertForbidden();
    Livewire::test(Courses::class)->assertForbidden();
});

test('a user creates and edits a course with fees and owner-scoped department', function () {
    $user = courseUser();
    $department = courseDepartment($user);
    $this->actingAs($user)->get(route('courses.index'))->assertOk()->assertSee('Courses');
    $this->get(route('courses.create'))->assertOk()->assertSee('Courses');

    $component = Livewire::test(Courses::class)->call('create')
        ->set('form', courseFields($department->id, ['course_code' => 'dca', 'admission_fee' => '']))
        ->call('save')->assertHasNoErrors()->assertSee('Course created.');
    $course = $user->courses()->firstOrFail();
    $this->assertDatabaseHas('courses', [
        'id' => $course->id, 'user_id' => $user->id, 'department_id' => $department->id,
        'course_code' => 'DCA', 'course_fee' => '5000', 'admission_fee' => '0', 'seat_capacity' => null,
    ]);

    $component->call('edit', $course->id)->set('form.course_name', 'Updated course')
        ->set('form.status', false)->call('save')->assertHasNoErrors()->assertSee('Course updated.');
    $this->assertDatabaseHas('courses', ['id' => $course->id, 'course_name' => 'Updated course', 'status' => false]);
});

test('required fields, codes, numeric values and department ownership are validated', function () {
    $user = courseUser();
    $other = courseUser();
    $otherDepartment = courseDepartment($other);
    $this->actingAs($user);

    Livewire::test(Courses::class)->call('create')->call('save')
        ->assertHasErrors(['form.department_id' => 'required', 'form.course_code' => 'required',
            'form.course_name' => 'required', 'form.course_type' => 'required', 'form.course_fee' => 'required'])
        ->assertSee('The course code field is required.')
        ->assertSeeHtml('aria-invalid:border-red-600');
    Livewire::test(Courses::class)->call('create')->set('form', courseFields($otherDepartment->id, [
        'course_code' => 'BAD CODE', 'course_fee' => '3.555', 'total_semesters' => 0,
    ]))->call('save')->assertHasErrors([
        'form.department_id' => 'exists', 'form.course_code' => 'regex',
        'form.course_fee' => 'regex', 'form.total_semesters' => 'min',
    ]);
    $this->assertDatabaseCount('courses', 0);
});

test('course bin permits code reuse but refuses a conflicting restore', function () {
    $user = courseUser();
    $department = courseDepartment($user);
    $original = $user->courses()->create(courseFields($department->id));
    $this->actingAs($user);
    $component = Livewire::test(Courses::class)->call('moveToBin', $original->id);
    $this->assertSoftDeleted('courses', ['id' => $original->id]);
    $component->call('create')->set('form', courseFields($department->id))->call('save')->assertHasNoErrors();
    $component->call('showList', true)->call('restore', $original->id)
        ->assertSee('This course cannot be restored because its code is already in use.');
    $replacement = $user->courses()->firstOrFail();
    $component->call('moveToBin', $replacement->id)->call('restore', $original->id)->assertSee('Course restored.');
    $this->assertDatabaseHas('courses', ['id' => $original->id, 'deleted_at' => null]);
    $component->call('permanentlyDelete', $replacement->id)->assertSee('Course permanently deleted.');
    $this->assertDatabaseMissing('courses', ['id' => $replacement->id]);
});

test('course semesters prevent reducing the configured total or moving the course to the bin', function () {
    $user = courseUser();
    $course = $user->courses()->create(courseFields(courseDepartment($user)->id));
    $user->courseSemesters()->create(['course_id' => $course->id, 'number' => 4]);
    $this->actingAs($user);

    Livewire::test(Courses::class)->call('edit', $course->id)
        ->set('form.total_semesters', 3)->call('save')->assertHasErrors(['form.total_semesters'])
        ->call('showList')->call('moveToBin', $course->id)->assertSee('Move or delete the classes and semesters');

    $this->assertDatabaseHas('courses', ['id' => $course->id, 'total_semesters' => 4, 'deleted_at' => null]);
});

test('courses and attachments belonging to another user cannot be accessed or changed', function () {
    Storage::fake('local');
    $user = courseUser();
    $other = courseUser();
    $course = $other->courses()->create(courseFields(courseDepartment($other)->id, ['course_image' => 'course-images/private.webp']));
    Storage::disk('local')->put('course-images/private.webp', 'private');
    $this->actingAs($user);

    Livewire::test(Courses::class)->call('edit', $course->id)->assertNotFound();
    Livewire::test(Courses::class)->call('moveToBin', $course->id)->assertNotFound();
    $this->get(route('courses.attachment', [$course->id, 'image']))->assertNotFound();
    $course->delete();
    Livewire::test(Courses::class)->call('restore', $course->id)->assertNotFound();
    Livewire::test(Courses::class)->call('permanentlyDelete', $course->id)->assertNotFound();
    $this->assertSoftDeleted('courses', ['id' => $course->id]);
});

test('table returns bounded filtered and sorted data only for the current user', function () {
    $user = courseUser();
    $other = courseUser();
    $department = courseDepartment($user);
    for ($i = 1; $i <= 12; $i++) {
        $user->courses()->create(courseFields($department->id, ['course_code' => 'C'.$i, 'course_name' => sprintf('Course %02d', $i)]));
    }
    $other->courses()->create(courseFields(courseDepartment($other)->id, ['course_code' => 'SECRET', 'course_name' => 'Private course']));
    $this->actingAs($user);

    $this->getJson(route('courses.data', ['draw' => 2, 'start' => 0, 'length' => 10, 'bin' => 0]))
        ->assertOk()->assertJsonPath('draw', 2)->assertJsonPath('recordsTotal', 12)
        ->assertJsonPath('recordsFiltered', 12)->assertJsonCount(10, 'data')
        ->assertJsonMissing(['course_name' => 'Private course']);
    $this->getJson(route('courses.data', ['draw' => 3, 'start' => 0, 'length' => 10, 'bin' => 0, 'search' => ['value' => 'Course 12']]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.course_name', 'Course 12');
    $this->getJson(route('courses.data', ['draw' => 4, 'start' => 10, 'length' => 10, 'bin' => 0]))
        ->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('courses.data', ['draw' => 5, 'start' => 0, 'length' => -1, 'bin' => 0]))
        ->assertUnprocessable();
});

test('table cache is invalidated on course and department changes', function () {
    config(['cache.default' => 'course-test', 'cache.stores.course-test' => ['driver' => 'array', 'serialize' => true], 'cache.serializable_classes' => false]);
    $user = courseUser();
    $department = courseDepartment($user);
    $course = $user->courses()->create(courseFields($department->id));
    $this->actingAs($user);
    $url = route('courses.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'bin' => 0]);

    $this->getJson($url)->assertJsonPath('data.0.department', 'Computing');
    expect(Cache::has(Course::listCacheKey($user->id, false)))->toBeTrue();
    $department->update(['department_name' => 'Technology']);
    $this->getJson($url)->assertJsonPath('data.0.department', 'Technology');
    $course->delete();
    $this->getJson($url)->assertJsonPath('recordsTotal', 0);
});

test('department cannot be binned with live courses or permanently deleted with binned courses', function () {
    $user = courseUser();
    $department = courseDepartment($user);
    $course = $user->courses()->create(courseFields($department->id));
    $this->actingAs($user);

    $component = Livewire::test('departments')->call('moveToBin', $department->id)
        ->assertSee('Move or delete the courses in this department');
    $this->assertDatabaseHas('departments', ['id' => $department->id, 'deleted_at' => null]);
    $course->delete();
    $component->call('moveToBin', $department->id)->call('showList', true)
        ->call('permanentlyDelete', $department->id)
        ->assertSee('Permanently delete or reassign the courses in this department first.');
    Livewire::test(Courses::class)->call('restore', $course->id)->assertSee('Restore the department before restoring this course.');
    $this->assertSoftDeleted('departments', ['id' => $department->id]);
});

test('images are resized and brochures are private and removed on permanent deletion', function () {
    Storage::fake('local');
    $user = courseUser();
    $department = courseDepartment($user);
    $this->actingAs($user);

    $component = Livewire::test(Courses::class)->call('create')->set('form', courseFields($department->id))
        ->set('image', UploadedFile::fake()->image('course.jpg', 2000, 1000))
        ->set('brochure', UploadedFile::fake()->createWithContent('brochure.pdf', '%PDF-1.4 example'))
        ->call('save')->assertHasNoErrors();
    $course = $user->courses()->firstOrFail();
    Storage::disk('local')->assertExists($course->course_image);
    Storage::disk('local')->assertExists($course->course_brochure);
    $dimensions = getimagesize(Storage::disk('local')->path($course->course_image));
    expect($dimensions[0])->toBe(1600)->and($dimensions[1])->toBe(800);
    $this->get(route('courses.attachment', [$course->id, 'brochure']))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $component->call('moveToBin', $course->id)->call('permanentlyDelete', $course->id);
    Storage::disk('local')->assertMissing($course->course_image);
    Storage::disk('local')->assertMissing($course->course_brochure);
});

test('invalid and oversized attachments are rejected', function () {
    Storage::fake('local');
    $user = courseUser();
    $department = courseDepartment($user);
    $this->actingAs($user);

    Livewire::test(Courses::class)->call('create')->set('form', courseFields($department->id))
        ->set('image', UploadedFile::fake()->create('image.svg', 1, 'image/svg+xml'))
        ->set('brochure', UploadedFile::fake()->create('brochure.pdf', 2049, 'application/pdf'))
        ->call('save')->assertHasErrors(['image', 'brochure']);
    $this->assertDatabaseCount('courses', 0);
});
