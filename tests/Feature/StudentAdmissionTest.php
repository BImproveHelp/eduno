<?php

use App\Livewire\AdmissionApplications;
use App\Livewire\AdmissionApprovals;
use App\Livewire\AdmissionEnquiries;
use App\Livewire\PublicApplication;
use App\Livewire\StudentIdGeneration;
use App\Livewire\StudentRegistrations;
use App\Models\AdmissionApplication;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function admissionUser(): User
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

/** @return array{session: int, course: int, class: int} */
function admissionSetup(User $user): array
{
    $department = $user->departments()->create(['department_code' => 'CS', 'department_name' => 'Computing', 'department_type' => 'Academic']);
    $course = $user->courses()->create([
        'department_id' => $department->id, 'course_code' => 'DCA', 'course_name' => 'Computer Applications',
        'short_name' => 'DCA', 'registration_under' => 'University', 'course_type' => 'Diploma',
        'duration' => 1, 'duration_type' => 'years', 'total_semesters' => 2, 'course_fee' => '5000.00',
    ]);
    $session = $user->academicSessions()->create(['start_year' => '2026', 'end_year' => '2027']);
    $class = $user->academicClasses()->create(['course_id' => $course->id, 'name' => 'Year 1']);

    return ['session' => $session->id, 'course' => $course->id, 'class' => $class->id];
}

function applicationForm(array $ids, array $overrides = []): array
{
    return array_merge([
        'academic_session_id' => (string) $ids['session'], 'course_id' => (string) $ids['course'], 'academic_class_id' => (string) $ids['class'],
        'first_name' => 'Asha', 'middle_name' => '', 'last_name' => 'Rao', 'gender' => 'female', 'date_of_birth' => '2010-05-04',
        'blood_group' => 'O+', 'category' => '', 'religion' => '', 'nationality' => 'Indian', 'aadhar_number' => '',
        'email' => '', 'phone' => '9876543210', 'father_name' => 'Ravi Rao', 'mother_name' => 'Mira Rao', 'guardian_name' => 'Ravi Rao',
        'guardian_relation' => 'Father', 'guardian_phone' => '9876500000', 'guardian_email' => '', 'guardian_occupation' => '',
        'annual_income' => '', 'current_address' => '1 Main Road', 'permanent_address' => '1 Main Road', 'city' => 'Bhubaneswar',
        'district' => 'Khordha', 'state' => 'Odisha', 'country' => 'India', 'pincode' => '751001',
    ], $overrides);
}

function submitApplication(User $user, array $ids): AdmissionApplication
{
    Livewire::actingAs($user)->test(AdmissionApplications::class)
        ->call('create')
        ->set('form', applicationForm($ids))
        ->set('educations', [['qualification' => 'Class 10', 'board_or_university' => 'BSE', 'institution' => '', 'passing_year' => '2025', 'roll_number' => '', 'marks_type' => 'percentage', 'marks' => '88']])
        ->set('photo', UploadedFile::fake()->image('photo.jpg', 200, 200))
        ->set('documents.birth_certificate', UploadedFile::fake()->create('birth.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasNoErrors();

    return $user->admissionApplications()->latest('id')->firstOrFail();
}

beforeEach(fn () => Storage::fake('local'));

test('admission pages require login and an organisation, and open the student sidebar group', function () {
    $this->get(route('admissions.enquiries'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admissions.approvals'))->assertRedirect(route('organisation.edit'));

    $this->actingAs(admissionUser());
    foreach (['enquiries' => 'Admission Enquiry', 'applications' => 'Online Application', 'approvals' => 'Admission Approval', 'registrations' => 'Student Registration', 'student-ids' => 'Student ID Generation'] as $page => $title) {
        $this->get(route('admissions.'.$page))->assertOk()->assertSee('<title>Eduno | '.$title.'</title>', false)->assertSee('Student Management');
    }
});

test('enquiries are numbered per owner and convert into a linked application', function () {
    $user = admissionUser();
    $ids = admissionSetup($user);
    $component = Livewire::actingAs($user)->test(AdmissionEnquiries::class)->call('create')
        ->set('form.student_name', 'Asha Rao')->set('form.phone', '98765')->call('save')
        ->assertHasErrors(['form.phone' => 'regex']);
    $component->set('form.phone', '9876543210')->call('save')->assertHasNoErrors();
    $enquiry = $user->admissionEnquiries()->sole();
    expect($enquiry->enquiry_no)->toBe('ENQ-'.now()->year.'-0001');

    $component->call('convert', $enquiry->id)->assertRedirect(route('admissions.applications', ['enquiry' => $enquiry->id]));

    Livewire::actingAs($user)->test(AdmissionApplications::class, ['enquiry' => $enquiry->id])
        ->assertSet('tab', 'form')->assertSet('form.first_name', 'Asha')
        ->set('form', applicationForm($ids))->set('photo', UploadedFile::fake()->image('photo.jpg'))
        ->call('save')->assertHasNoErrors();
    expect($enquiry->fresh()->status)->toBe('converted')
        ->and($user->admissionApplications()->sole()->admission_enquiry_id)->toBe($enquiry->id);

    $other = admissionUser();
    Livewire::actingAs($other)->test(AdmissionEnquiries::class)->call('edit', $enquiry->id)->assertNotFound();
});

test('staff applications store the photo and documents privately and only for the owner', function () {
    $user = admissionUser();
    $application = submitApplication($user, admissionSetup($user));

    expect($application->status)->toBe('submitted')
        ->and($application->educations()->count())->toBe(1)
        ->and($application->statusHistories()->count())->toBe(1);
    Storage::disk('local')->assertExists($application->photo_path);
    $document = $application->documents()->sole();

    $this->actingAs($user)->get(route('admissions.files.application-photo', $application->id))->assertOk();
    $this->get(route('admissions.files.application-document', $document->id))->assertOk()->assertDownload('birth.pdf');
    $this->actingAs(admissionUser())->get(route('admissions.files.application-photo', $application->id))->assertNotFound();
    $this->get(route('admissions.files.application-document', $document->id))->assertNotFound();
});

test('the public form is available only while applications are open and supports status checks', function () {
    $user = admissionUser();
    $ids = admissionSetup($user);
    $organisation = $user->organisation;
    $this->get(route('admissions.public', $organisation->application_slug))->assertNotFound();

    Livewire::actingAs($user)->test(AdmissionApplications::class)->call('toggleAcceptingApplications');
    expect($organisation->fresh()->accepting_applications)->toBeTrue();
    auth()->logout();
    $this->get(route('admissions.public', $organisation->application_slug))->assertOk()->assertSee('Example School');

    Livewire::test(PublicApplication::class, ['slug' => $organisation->application_slug])
        ->set('form', applicationForm($ids))->set('photo', UploadedFile::fake()->image('photo.jpg'))
        ->call('save')->assertHasErrors('declaration')
        ->set('declaration', true)->call('save')->assertHasNoErrors()
        ->assertSet('submittedNumber', fn ($number) => str_starts_with((string) $number, 'APP'));
    $application = $user->admissionApplications()->sole();
    expect($application->channel)->toBe('online')->and($application->status)->toBe('submitted');

    Livewire::test(PublicApplication::class, ['slug' => $organisation->application_slug])
        ->set('form', applicationForm($ids))->set('photo', UploadedFile::fake()->image('photo.jpg'))
        ->set('declaration', true)->set('website', 'spam')->call('save')->assertSet('submittedNumber', 'RECEIVED');
    expect($user->admissionApplications()->count())->toBe(1);

    $this->post(route('admissions.public.status.check', $organisation->application_slug), ['application_no' => $application->application_no, 'date_of_birth' => '2010-05-04'])
        ->assertOk()->assertSee('Submitted');
    $this->post(route('admissions.public.status.check', $organisation->application_slug), ['application_no' => $application->application_no, 'date_of_birth' => '2011-01-01'])
        ->assertOk()->assertDontSee('Asha');
});

test('approvals follow allowed transitions and rejection requires remarks', function () {
    $user = admissionUser();
    $application = submitApplication($user, admissionSetup($user));
    $component = Livewire::actingAs($user)->test(AdmissionApprovals::class)->call('review', $application->id);

    $component->call('decide', 'rejected')->assertHasErrors('remarks');
    $component->call('decide', 'approved')->assertHasNoErrors();
    $application->refresh();
    expect($application->status)->toBe('approved')->and($application->reviewed_by)->toBe($user->id)
        ->and($application->statusHistories()->where('to_status', 'approved')->exists())->toBeTrue();

    $component->call('review', $application->id)->set('remarks', 'Too late')->call('decide', 'rejected');
    expect($application->fresh()->status)->toBe('approved');
});

test('registering an approved application creates the student and copies its records', function () {
    $user = admissionUser();
    $application = submitApplication($user, admissionSetup($user));
    $application->forceFill(['status' => 'approved'])->save();

    Livewire::actingAs($user)->test(StudentRegistrations::class)
        ->call('register', $application->id)
        ->assertSet('form.first_name', 'Asha')
        ->assertCount('guardians', 2)
        ->call('save')->assertHasNoErrors()->assertSet('tab', 'students');

    $student = $user->students()->sole();
    expect($student->admission_application_id)->toBe($application->id)
        ->and($application->fresh()->status)->toBe('registered')
        ->and($student->guardians()->where('is_primary', true)->sole()->name)->toBe('Ravi Rao')
        ->and($student->educations()->count())->toBe(1)
        ->and($student->documents()->count())->toBe(1);
    Storage::disk('local')->assertExists($student->photo_path);
    expect($student->photo_path)->not->toBe($application->photo_path);

    Livewire::actingAs($user)->test(StudentRegistrations::class)->call('register', $application->id)->assertNotFound();
});

test('student ids are unique, skip existing codes and keep history on regeneration', function () {
    $user = admissionUser();
    $ids = admissionSetup($user);
    $students = collect(['Asha', 'Bina'])->map(fn ($name, $index) => $user->students()->create([
        ...collect(applicationForm($ids, ['first_name' => $name]))->only(AdmissionApplication::PERSON_FIELDS)->map(fn ($value) => $value === '' ? null : $value)->all(),
        'academic_session_id' => $ids['session'], 'course_id' => $ids['course'], 'academic_class_id' => $ids['class'],
        'admission_no' => 'ADM-'.$index, 'admission_date' => now()->toDateString(), 'status' => 'active',
    ]));

    $component = Livewire::actingAs($user)->test(StudentIdGeneration::class)
        ->set('selected', $students->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->call('generateSelected');
    $codes = $students->map(fn ($student) => $student->fresh()->student_code);
    expect($codes->all())->toBe(['STU-2026-0001', 'STU-2026-0002']);

    $component->call('generate', $students[0]->id)->assertSee('skipped');
    expect($students[0]->fresh()->student_code)->toBe('STU-2026-0001');

    $component->call('regenerate', $students[0]->id);
    expect($students[0]->fresh()->student_code)->toBe('STU-2026-0003')
        ->and($students[0]->idHistories()->latest('id')->first()->old_code)->toBe('STU-2026-0001');

    $this->actingAs($user)->get(route('admissions.id-cards', ['ids' => $students->pluck('id')->implode(',')]))
        ->assertOk()->assertSee('STU-2026-0003')->assertSee('STU-2026-0002');
    $this->actingAs(admissionUser())->get(route('admissions.id-cards', ['ids' => $students[0]->id]))->assertNotFound();
});
