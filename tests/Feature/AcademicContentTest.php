<?php

use App\Livewire\AcademicContent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function academicContentUser(): User
{
    $user = User::factory()->create();
    $user->organisation()->create([
        'organization_name' => 'Academic Content School', 'organization_type' => 'School',
        'official_email' => 'content@example.com', 'phone_number' => '1234567890',
        'address_line_1' => 'Example Street', 'district' => 'Example District', 'state' => 'Example State',
        'country' => 'India', 'postal_code' => '751001', 'contact_person_name' => 'Example Contact',
        'contact_person_phone' => '1234567890',
    ]);

    return $user;
}

function academicContentSemester(User $user, string $code = 'DCA'): array
{
    $department = $user->departments()->create([
        'department_code' => 'CS-'.$code, 'department_name' => 'Computing '.$code, 'department_type' => 'Academic',
    ]);
    $course = $user->courses()->create([
        'department_id' => $department->id, 'course_code' => $code, 'course_name' => 'Computer Applications '.$code,
        'short_name' => $code, 'registration_under' => 'University', 'course_type' => 'Diploma',
        'duration' => 1, 'duration_type' => 'years', 'total_semesters' => 2, 'course_fee' => '5000.00',
    ]);
    $semester = $user->courseSemesters()->create([
        'course_id' => $course->id, 'number' => 1, 'name' => null,
    ]);

    return [$course, $semester];
}

test('academic setup pages open in their intended sidebar groups', function () {
    $this->actingAs(academicContentUser());
    foreach ([
        'calendar' => ['Academic Calendar', 'organisation'],
        'holidays' => ['Holiday Management', 'organisation'],
        'accreditations' => ['Accreditation Information', 'organisation'],
        'subjects' => ['Subject Catalog', 'academics'],
        'subject-mapping' => ['Subject Mapping', 'academics'],
        'syllabi' => ['Syllabus Management', 'academics'],
        'outcomes' => ['Course Outcomes', 'academics'],
        'units' => ['Unit Planning', 'academics'],
        'lessons' => ['Lesson Planning', 'academics'],
        'materials' => ['Learning Materials', 'academics'],
    ] as $resource => [$title, $group]) {
        $this->get(route('academic-content.'.$resource))->assertOk()->assertSee('<title>Eduno | '.$title.'</title>', false)
            ->assertSee('data-nav-group="'.$group.'"', false);
    }
});

test('calendar dates are validated and optional sessions must belong to the current user', function () {
    $user = academicContentUser();
    $other = academicContentUser();
    $otherSession = $other->academicSessions()->create(['start_year' => '2026', 'end_year' => '2027']);
    $this->actingAs($user);

    Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->set('form.title', 'Term begins')->set('form.starts_on', '2026-09-01')->set('form.ends_on', '2026-08-31')
        ->call('save')->assertHasErrors(['form.ends_on']);

    Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->set('form.title', 'Term begins')->set('form.starts_on', '2026-09-01')->set('form.ends_on', '2026-09-01')
        ->set('form.academic_session_id', $otherSession->id)->call('save')
        ->assertHasErrors(['form.academic_session_id']);

    Livewire::test(AcademicContent::class, ['resource' => 'holidays'])
        ->set('form.title', 'Founders day')->set('form.starts_on', '2026-09-01')->set('form.ends_on', '2026-09-01')
        ->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('academic_calendar_events', [
        'user_id' => $user->id, 'category' => 'holiday', 'title' => 'Founders day',
        'academic_session_id' => null,
    ]);
});

test('the calendar agenda shows only the owners events and holidays that include the selected day', function () {
    $user = academicContentUser();
    $other = academicContentUser();
    $event = $user->academicCalendarEvents()->create([
        'category' => 'event', 'title' => 'Orientation', 'starts_on' => '2026-08-31', 'ends_on' => '2026-09-01',
    ]);
    $holiday = $user->academicCalendarEvents()->create([
        'category' => 'holiday', 'title' => 'Founders day', 'starts_on' => '2026-09-01', 'ends_on' => '2026-09-01',
    ]);
    $user->academicCalendarEvents()->create([
        'category' => 'event', 'title' => 'Later event', 'starts_on' => '2026-09-02', 'ends_on' => '2026-09-02',
    ]);
    $other->academicCalendarEvents()->create([
        'category' => 'holiday', 'title' => 'Another school holiday', 'starts_on' => '2026-09-01', 'ends_on' => '2026-09-01',
    ]);
    $this->actingAs($user);

    Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->call('selectCalendarDate', '2026-09-01')->assertHasNoErrors()
        ->assertViewHas('calendarAgenda', fn ($entries) => $entries->modelKeys() === [$event->getKey(), $holiday->getKey()])
        ->call('selectCalendarDate', '2026-02-30')->assertHasErrors(['calendarDate' => 'date_format'])
        ->assertSet('calendarDate', '2026-09-01');
});

test('calendar popup validates times and edits holidays without changing their category', function () {
    $user = academicContentUser();
    $this->actingAs($user);
    $component = Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->call('createCalendarEvent', '2026-11-29', '10:00', '11:00')
        ->assertSet('calendarFormOpen', true)->assertSet('form.all_day', false)
        ->set('form.title', 'Faculty meeting')->set('form.ends_time', '09:00')
        ->call('save')->assertHasErrors(['form.ends_time'])
        ->set('form.ends_time', '11:00')->call('save')->assertHasNoErrors()
        ->assertSet('calendarFormOpen', false);
    $this->assertDatabaseHas('academic_calendar_events', [
        'user_id' => $user->id, 'title' => 'Faculty meeting', 'starts_time' => '10:00', 'ends_time' => '11:00',
    ]);
    $holiday = $user->academicCalendarEvents()->create([
        'category' => 'holiday', 'title' => 'Founders day', 'starts_on' => '2026-11-29', 'ends_on' => '2026-11-29',
    ]);
    $component->call('edit', $holiday->getKey())->assertSet('form.all_day', true)
        ->set('form.title', 'School holiday')->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('academic_calendar_events', ['id' => $holiday->getKey(), 'category' => 'holiday', 'starts_time' => null]);
});

test('dragging calendar events preserves date spans and rejects foreign records and invalid times', function () {
    $user = academicContentUser();
    $other = academicContentUser();
    $event = $user->academicCalendarEvents()->create([
        'category' => 'event', 'title' => 'Induction', 'starts_on' => '2026-11-29', 'ends_on' => '2026-12-01',
    ]);
    $foreign = $other->academicCalendarEvents()->create([
        'category' => 'event', 'title' => 'Other induction', 'starts_on' => '2026-11-29', 'ends_on' => '2026-11-29',
    ]);
    $this->actingAs($user);
    Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->call('moveCalendarEvent', $event->getKey(), '2026-11-30', '2026-12-02')
        ->assertHasNoErrors()
        ->call('moveCalendarEvent', $event->getKey(), '2026-12-01', '2026-12-03', '11:00', '10:00')
        ->assertHasErrors(['end']);
    $event->refresh();
    expect($event->starts_on->toDateString())->toBe('2026-12-01')
        ->and($event->ends_on->toDateString())->toBe('2026-12-03')
        ->and($event->starts_time)->toBeNull();
    Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->call('moveCalendarEvent', $foreign->getKey(), '2026-11-29', '2026-11-30')->assertNotFound();
});

test('calendar creation and moves normalize the end of day to next day midnight', function () {
    $user = academicContentUser();
    $this->actingAs($user);

    $component = Livewire::test(AcademicContent::class, ['resource' => 'calendar'])
        ->call('createCalendarEvent', '2026-11-30', '23:00', '24:00')
        ->assertSet('form.ends_on', '2026-12-01')->assertSet('form.ends_time', '00:00')
        ->set('form.title', 'Late study')->call('save')->assertHasNoErrors();
    $late = $user->academicCalendarEvents()->where('title', 'Late study')->sole();
    expect($late->starts_on->toDateString())->toBe('2026-11-30')
        ->and($late->ends_on->toDateString())->toBe('2026-12-01')
        ->and(substr($late->starts_time, 0, 5))->toBe('23:00')
        ->and(substr($late->ends_time, 0, 5))->toBe('00:00');
    $event = $user->academicCalendarEvents()->create([
        'category' => 'event', 'title' => 'Evening meeting', 'starts_on' => '2026-11-30',
        'ends_on' => '2026-11-30', 'starts_time' => '21:00', 'ends_time' => '22:00',
    ]);

    $component->call('moveCalendarEvent', $event->getKey(), '2026-11-30', '2026-12-02', '23:00', '24:00')
        ->assertHasNoErrors()->assertDispatched('academic-calendar-refresh');

    $event->refresh();
    expect($event->starts_on->toDateString())->toBe('2026-12-02')
        ->and($event->ends_on->toDateString())->toBe('2026-12-03')
        ->and(substr($event->starts_time, 0, 5))->toBe('23:00')
        ->and(substr($event->ends_time, 0, 5))->toBe('00:00');
});

test('the holiday calendar lists only holidays and creates or moves them as all-day entries', function () {
    $user = academicContentUser();
    $this->actingAs($user);
    $holiday = $user->academicCalendarEvents()->create([
        'category' => 'holiday', 'title' => 'Founders day', 'starts_on' => '2026-11-30', 'ends_on' => '2026-11-30',
    ]);
    $event = $user->academicCalendarEvents()->create([
        'category' => 'event', 'title' => 'Orientation', 'starts_on' => '2026-11-30', 'ends_on' => '2026-11-30',
    ]);

    $component = Livewire::test(AcademicContent::class, ['resource' => 'holidays']);
    expect(collect($component->instance()->calendarEvents('2026-11-30', 'week'))->pluck('id')->all())->toBe([$holiday->id]);

    $component->call('createCalendarEvent', '2026-12-02', '10:00', '11:00')
        ->assertSet('calendarFormOpen', true)->assertSet('form.all_day', true)->assertSet('form.starts_time', '')
        ->set('form.title', 'Winter break')->call('save')->assertHasNoErrors()
        ->call('moveCalendarEvent', $holiday->id, '2026-11-30', '2026-12-01')->assertHasNoErrors()
        ->call('moveCalendarEvent', $event->id, '2026-11-30', '2026-12-01')->assertNotFound();

    expect($user->academicCalendarEvents()->where('title', 'Winter break')->sole())
        ->category->toBe('holiday')->starts_time->toBeNull()
        ->and($holiday->refresh()->starts_on->toDateString())->toBe('2026-12-01')
        ->and($event->refresh()->starts_on->toDateString())->toBe('2026-11-30');
});

test('subject mapping and syllabus records stay inside the owner course semester', function () {
    $user = academicContentUser();
    $other = academicContentUser();
    [, $semester] = academicContentSemester($user);
    [, $otherSemester] = academicContentSemester($other, 'OTHER');
    $subject = $user->subjects()->create(['subject_code' => 'CS101', 'name' => 'Computer Science', 'status' => true]);
    $this->actingAs($user);

    Livewire::test(AcademicContent::class, ['resource' => 'subject-mapping'])
        ->set('form.course_semester_id', $otherSemester->id)->set('form.subject_id', $subject->id)
        ->call('save')->assertHasErrors(['form.course_semester_id']);

    Livewire::test(AcademicContent::class, ['resource' => 'subject-mapping'])
        ->set('form.course_semester_id', $semester->id)->set('form.subject_id', $subject->id)
        ->set('form.credits', '3')->call('save')->assertHasNoErrors();

    Livewire::test(AcademicContent::class, ['resource' => 'syllabi'])
        ->set('form.course_semester_id', $semester->id)->set('form.title', 'Semester syllabus')
        ->set('form.content', '<script>alert(1)</script> Plain-text content')
        ->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('course_subjects', [
        'user_id' => $user->id, 'course_semester_id' => $semester->id, 'subject_id' => $subject->id,
    ]);
    $this->assertDatabaseHas('syllabi', ['user_id' => $user->id, 'course_semester_id' => $semester->id]);
    $this->assertDatabaseMissing('course_subjects', ['user_id' => $other->id]);
});

test('learning materials keep uploads private and prevent cross-owner downloads', function () {
    Storage::fake('local');
    $user = academicContentUser();
    $other = academicContentUser();
    [, $semester] = academicContentSemester($user);
    $unit = $user->curriculumUnits()->create(['course_semester_id' => $semester->id, 'title' => 'Unit one', 'position' => 1]);
    $lesson = $user->curriculumLessons()->create(['curriculum_unit_id' => $unit->id, 'title' => 'Lesson one', 'position' => 1]);
    $this->actingAs($user);

    $component = Livewire::test(AcademicContent::class, ['resource' => 'materials'])
        ->set('form.curriculum_lesson_id', $lesson->id)->set('form.title', 'Reading')
        ->set('form.material_type', 'file')->set('upload', UploadedFile::fake()->create('reading.pdf', 200, 'application/pdf'))
        ->call('save')->assertHasNoErrors();

    $material = $user->learningMaterials()->firstOrFail();
    $oldPath = $material->file_path;
    Storage::disk('local')->assertExists($material->file_path);
    $this->get(route('academic-content.material-download', $material->id))->assertOk();
    $this->actingAs($other)->get(route('academic-content.material-download', $material->id))->assertNotFound();

    $this->actingAs($user);
    $component->call('edit', $material->id)
        ->set('upload', UploadedFile::fake()->create('replacement.pdf', 150, 'application/pdf'))
        ->call('save')->assertHasNoErrors();
    $replacement = $user->learningMaterials()->findOrFail($material->id);
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($replacement->file_path);
    $component->call('delete', $replacement->id)->assertSee('Learning material deleted.');
    Storage::disk('local')->assertMissing($replacement->file_path);
});
