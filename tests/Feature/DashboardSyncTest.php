<?php

use App\Models\User;

function dashboardSyncUser(): User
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

function dashboardSyncSetup(User $user): array
{
    $department = $user->departments()->create(['department_code' => 'SCI', 'department_name' => 'Science', 'department_type' => 'Academic']);
    $designation = $user->designations()->create(['designation_code' => 'TCH', 'designation_name' => 'Teacher']);
    $course = $user->courses()->create([
        'department_id' => $department->id, 'course_code' => 'DCA', 'course_name' => 'Computing',
        'short_name' => 'DCA', 'registration_under' => 'University', 'course_type' => 'Diploma',
        'duration' => 1, 'duration_type' => 'years', 'total_semesters' => 2, 'course_fee' => '5000.00',
    ]);
    $session = $user->academicSessions()->create(['start_year' => '2026', 'end_year' => '2027']);
    $class = $user->academicClasses()->create(['course_id' => $course->id, 'name' => 'First year']);
    $batch = $user->academicBatches()->create(['academic_class_id' => $class->getKey(), 'academic_session_id' => $session->id, 'name' => 'Batch A']);
    $user->academicSections()->create(['academic_batch_id' => $batch->getKey(), 'name' => 'Section A']);

    return compact('department', 'designation', 'course', 'session', 'class');
}

function dashboardSyncPerson(): array
{
    return [
        'first_name' => 'Asha', 'last_name' => 'Rao', 'gender' => 'female', 'date_of_birth' => '2010-05-04',
        'phone' => '9876543210', 'current_address' => 'Main Road', 'permanent_address' => 'Main Road',
        'city' => 'Bhubaneswar', 'district' => 'Khordha', 'state' => 'Odisha', 'country' => 'India', 'pincode' => '751001',
    ];
}

function dashboardSyncApplication(User $user, array $setup, string $number, string $status): \App\Models\AdmissionApplication
{
    return $user->admissionApplications()->create([
        ...dashboardSyncPerson(), 'application_no' => $number, 'channel' => 'staff',
        'academic_session_id' => $setup['session']->id, 'course_id' => $setup['course']->id,
        'guardian_name' => 'Ravi', 'guardian_relation' => 'Father', 'guardian_phone' => '9876500000',
        'status' => $status,
    ]);
}

function dashboardSyncStudent(User $user, array $setup, string $number): \App\Models\Student
{
    return $user->students()->create([
        ...dashboardSyncPerson(), 'admission_no' => $number, 'admission_date' => '2026-01-01',
        'academic_session_id' => $setup['session']->id, 'course_id' => $setup['course']->id,
        'academic_class_id' => $setup['class']->id, 'status' => 'active',
    ]);
}

test('the unlocked dashboard uses owner-scoped records and excludes binned data and drafts', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
    $user = dashboardSyncUser();
    $setup = dashboardSyncSetup($user);
    $other = dashboardSyncUser();
    $otherSetup = dashboardSyncSetup($other);
    dashboardSyncStudent($user, $setup, 'ADM-1');
    dashboardSyncStudent($user, $setup, 'ADM-BIN')->delete();
    dashboardSyncStudent($other, $otherSetup, 'ADM-OTHER');
    foreach (['draft', 'submitted', 'under_review', 'approved', 'registered'] as $status) {
        dashboardSyncApplication($user, $setup, 'APP-'.$status, $status);
    }
    dashboardSyncApplication($user, $setup, 'APP-BIN', 'submitted')->delete();
    dashboardSyncApplication($other, $otherSetup, 'APP-OTHER', 'submitted');
    foreach (['teaching', 'non_teaching', 'contractual'] as $category) {
        $user->employees()->create([
            'department_id' => $setup['department']->id, 'designation_id' => $setup['designation']->id,
            'employee_code' => $category, 'category' => $category, 'first_name' => 'Sam',
            'last_name' => 'Example', 'joining_date' => '2026-01-01', 'phone' => '1234567890',
        ]);
    }
    $user->admissionEnquiries()->create([
        'enquiry_no' => 'ENQ-1', 'student_name' => 'Student', 'phone' => '1234567890',
        'source' => 'walk_in', 'status' => 'follow_up', 'enquiry_date' => '2026-11-01', 'next_follow_up_on' => '2026-11-30',
    ]);
    $item = $user->inventoryItems()->create(['code' => 'PC', 'name' => 'Computer', 'category' => 'computers', 'unit' => 'piece', 'active' => true]);
    $user->inventoryItems()->create(['code' => 'INK', 'name' => 'Ink', 'category' => 'supplies', 'unit' => 'bottle', 'active' => true]);
    $user->inventoryAssignments()->create(['inventory_item_id' => $item->id, 'department_id' => $setup['department']->id, 'quantity' => 1, 'assigned_on' => '2026-11-01']);
    $other->inventoryItems()->create(['code' => 'OTHER', 'name' => 'Private asset', 'category' => 'computers', 'unit' => 'piece', 'active' => true]);
    $user->academicCalendarEvents()->create(['title' => 'Owner event', 'category' => 'event', 'starts_on' => '2026-11-29', 'ends_on' => '2026-12-01']);
    $user->academicCalendarEvents()->create(['title' => 'Past event', 'category' => 'event', 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-02']);
    $other->academicCalendarEvents()->create(['title' => 'Other event', 'category' => 'event', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-01']);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['students'] === 1 && $data['student_courses'] === 1
            && $data['staff'] === 3 && $data['pending_approvals'] === 2 && $data['applications_received'] === 4
            && $data['pending_registration'] === 1 && $data['courses'] === 1 && $data['classes'] === 1
            && $data['sections'] === 1 && $data['follow_ups_due'] === 1
            && $data['inventory'] === ['asset_types' => 1, 'other_items' => 1, 'assignments' => 1])
        ->assertSee('Owner event')->assertDontSee('Other event')->assertDontSee('Past event')
        ->assertDontSee('Demo data')->assertDontSee('1,248')->assertSee('Coming soon');
});

test('dashboard cache refreshes after relevant changes and when the date changes', function () {
    $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
    $user = dashboardSyncUser();
    $setup = dashboardSyncSetup($user);
    $application = dashboardSyncApplication($user, $setup, 'APP-1', 'submitted');
    $student = dashboardSyncStudent($user, $setup, 'ADM-1');
    $event = $user->academicCalendarEvents()->create(['title' => 'Today only', 'category' => 'event', 'starts_on' => '2026-11-30', 'ends_on' => '2026-11-30']);
    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['pending_approvals'] === 1 && $data['students'] === 1)
        ->assertSee('Today only');

    $application->forceFill(['status' => 'approved'])->save();
    $student->delete();
    $event->update(['title' => 'Updated event']);
    $this->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['pending_approvals'] === 0 && $data['pending_registration'] === 1 && $data['students'] === 0)
        ->assertSee('Updated event')->assertDontSee('Today only');
    $student->restore();
    $this->travel(1)->days();
    $this->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['students'] === 1 && $data['events'] === [])
        ->assertDontSee('Updated event')->assertSee('No ongoing or upcoming events.');
});

test('dashboard refreshes cached staff and inventory summaries after committed writes', function () {
    $user = dashboardSyncUser();
    $setup = dashboardSyncSetup($user);
    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['staff'] === 0 && $data['inventory']['asset_types'] === 0);

    [$employee, $item, $assignment] = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $setup) {
        $employee = $user->employees()->create([
            'department_id' => $setup['department']->id, 'designation_id' => $setup['designation']->id,
            'employee_code' => 'T1', 'category' => 'teaching', 'first_name' => 'Sam', 'last_name' => 'Example',
            'joining_date' => '2026-01-01', 'phone' => '1234567890',
        ]);
        $item = $user->inventoryItems()->create(['code' => 'PC', 'name' => 'Computer', 'category' => 'computers', 'unit' => 'piece', 'active' => true]);
        $assignment = $user->inventoryAssignments()->create([
            'inventory_item_id' => $item->id, 'department_id' => $setup['department']->id,
            'quantity' => 1, 'assigned_on' => '2026-01-01',
        ]);

        return [$employee, $item, $assignment];
    });
    $this->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['staff_categories']['teaching'] === 1
            && $data['inventory']['asset_types'] === 1 && $data['inventory']['assignments'] === 1);
    $employee->delete();
    $assignment->delete();
    $item->update(['category' => 'supplies']);
    $this->get(route('dashboard'))->assertOk()
        ->assertViewHas('overview', fn (array $data) => $data['staff'] === 0 && $data['inventory'] === [
            'asset_types' => 0, 'other_items' => 1, 'assignments' => 0,
        ]);
});
