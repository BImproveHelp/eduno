<?php

use App\Livewire\ClassManagement;
use App\Models\Course;
use App\Models\User;
use Livewire\Livewire;

function classManagementUser(): User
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

function classManagementCourse(User $user, string $name = 'Computer Applications'): Course
{
    $department = $user->departments()->create([
        'department_code' => 'CS', 'department_name' => 'Computing', 'department_type' => 'Academic',
    ]);

    return $user->courses()->create([
        'department_id' => $department->id, 'course_code' => 'DCA', 'course_name' => $name,
        'short_name' => 'DCA', 'registration_under' => 'University', 'course_type' => 'Diploma',
        'duration' => 1, 'duration_type' => 'years', 'total_semesters' => 2, 'course_fee' => '5000.00',
    ]);
}

test('class management pages require organisation completion and open the correct sidebar group', function () {
    $this->get(route('classes.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('academic-management.batches'))
        ->assertRedirect(route('organisation.edit'));
    Livewire::test(ClassManagement::class, ['resource' => 'classes'])->assertForbidden();

    $this->actingAs(classManagementUser());
    foreach ([
        'classes.index' => ['Add class', 'Organization Management'],
        'sections.index' => ['Add section', 'Organization Management'],
        'academic-management.sessions' => ['Add session', 'Course &amp; Academic Management'],
        'academic-management.semesters' => ['Add semester', 'Course &amp; Academic Management'],
        'academic-management.batches' => ['Add batch', 'Course &amp; Academic Management'],
        'academic-management.sections' => ['Add section', 'Course &amp; Academic Management'],
    ] as $route => [$heading, $group]) {
        $this->get(route($route))->assertOk()->assertSee($heading)
            ->assertSeeHtml('data-nav-title class="px-3 py-2 font-semibold">'.$group.'</p>');
    }
});

test('classes batches and sections can be managed without deleting records still in use', function () {
    $user = classManagementUser();
    $course = classManagementCourse($user);
    $session = $user->academicSessions()->create(['start_year' => '2026', 'end_year' => '2027']);
    $this->actingAs($user);

    $classes = Livewire::test(ClassManagement::class, ['resource' => 'classes'])
        ->set('form.course_id', $course->id)->set('form.name', 'First year')->call('save')->assertHasNoErrors();
    $class = $user->academicClasses()->firstOrFail();
    $batches = Livewire::test(ClassManagement::class, ['resource' => 'batches'])
        ->set('form.academic_class_id', $class->getKey())->set('form.academic_session_id', $session->id)
        ->set('form.name', '2026 Intake')->call('save')->assertHasNoErrors();
    $batch = $user->academicBatches()->firstOrFail();
    $sections = Livewire::test(ClassManagement::class, ['resource' => 'sections'])
        ->set('form.academic_batch_id', $batch->getKey())->set('form.name', 'Section A')->call('save')->assertHasNoErrors();
    $section = $user->academicSections()->firstOrFail();

    $this->assertDatabaseHas('academic_batches', ['id' => $batch->getKey(), 'academic_class_id' => $class->getKey(), 'academic_session_id' => $session->id]);
    $this->assertDatabaseHas('academic_sections', ['id' => $section->getKey(), 'academic_batch_id' => $batch->getKey()]);
    $sections->call('edit', $section->getKey())->set('form.name', 'Section B')->call('save')->assertSee('Section updated.');
    $this->assertDatabaseHas('academic_sections', ['id' => $section->getKey(), 'name' => 'Section B']);
    $batches->call('delete', $batch->getKey())->assertSee('Move or delete its sections');
    $classes->call('delete', $class->getKey())->assertSee('Move or delete its batches');
    $sections->call('delete', $section->getKey())->assertSee('Section deleted.');
    $batches->call('delete', $batch->getKey())->assertSee('Batch deleted.');
    $classes->call('delete', $class->getKey())->assertSee('Class deleted.');
    $this->assertModelMissing($class);
    $this->assertModelMissing($batch);
    $this->assertModelMissing($section);
});

test('semester numbers must be unique within the course and no higher than its total', function () {
    $user = classManagementUser();
    $course = classManagementCourse($user);
    $this->actingAs($user);

    Livewire::test(ClassManagement::class, ['resource' => 'semesters'])
        ->set('form.course_id', $course->id)->set('form.number', '3')
        ->call('save')->assertHasErrors(['form.number'])->assertSee('The selected course allows up to 2 semesters.')
        ->set('form.number', '2')->call('save')->assertHasNoErrors()
        ->set('form.course_id', $course->id)->set('form.number', '2')
        ->call('save')->assertHasErrors(['form.number'])->assertSee('Semester already exists for the selected course.');

    $this->assertDatabaseCount('course_semesters', 1);
    $this->assertDatabaseHas('course_semesters', ['user_id' => $user->id, 'course_id' => $course->id, 'number' => 2, 'name' => null]);
});

test('class management does not show or modify records or accept parents from another user', function () {
    $other = classManagementUser();
    $course = classManagementCourse($other, 'Other course');
    $class = $other->academicClasses()->create(['course_id' => $course->id, 'name' => 'Other class']);
    $this->actingAs(classManagementUser());

    Livewire::test(ClassManagement::class, ['resource' => 'classes'])
        ->assertDontSee('Other course')->assertDontSee('Other class')
        ->set('form.course_id', $course->id)->set('form.name', 'Invalid class')
        ->call('save')->assertHasErrors(['form.course_id'])->assertSee('Select an available course.');
    Livewire::test(ClassManagement::class, ['resource' => 'classes'])->call('edit', $class->getKey())->assertNotFound();
    Livewire::test(ClassManagement::class, ['resource' => 'classes'])->call('delete', $class->getKey())->assertNotFound();
    $this->assertDatabaseCount('academic_classes', 1);
    $this->assertModelExists($class);
});

test('class lists paginate search and refresh after a write', function () {
    $user = classManagementUser();
    $course = classManagementCourse($user);
    for ($i = 1; $i <= 11; $i++) {
        $user->academicClasses()->create(['course_id' => $course->id, 'name' => sprintf('Class %02d', $i)]);
    }
    $this->actingAs($user);

    Livewire::test(ClassManagement::class, ['resource' => 'classes'])
        ->assertSee('Class 01')->assertDontSee('Class 11')
        ->call('setPage', 2)->assertSee('Class 11')->assertDontSee('Class 01')
        ->set('search', 'Class 03')->assertSee('Class 03')->assertDontSee('Class 11')
        ->set('search', '')->set('form.course_id', $course->id)->set('form.name', 'Class 00')
        ->call('save')->assertHasNoErrors()->assertSee('Class 00')->assertDontSee('Class 11');
});
