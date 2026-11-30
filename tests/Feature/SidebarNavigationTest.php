<?php

use App\Models\User;

test('the sidebar renders the management groups and their nested menus', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

    foreach ([
        'Organization Management', 'Student Management', 'Staff & HR Management',
        'Payroll', 'Course & Academic Management', 'Timetable Management',
        'Fee Management', 'Reports', 'Inventory & Asset Management',
    ] as $group) {
        $response->assertSee($group);
    }

    $response->assertSeeInOrder([
        'Student Admission', 'Online Application', 'Admission Approval',
        'Student Profile', 'Guardian Information', 'Student Lifecycle', 'Alumni Management',
        'Employee Management', 'Contract Staff', 'HR Features', 'Service Book',
        'Course Management', 'Syllabus Management', 'Class Management', 'Semester',
        'Curriculum', 'Learning Materials', 'Fee Setup', 'Admission Fee (Course wise)',
        'Hostel Fee', 'Fee Collection Report', 'Receipt Generation',
        'Assets', 'Laboratory Equipment', 'Inventory', 'Stock Entry', 'Asset Tracking',
    ]);
    $response->assertSee('disabled title="Coming soon"', false)
        ->assertSee('Locked items are coming soon.');
});

test('organisation pages initially show their organisation menu group', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('organisation.edit'))->assertOk()
        ->assertSee('data-nav-group="organisation" aria-label="Organization Management" aria-controls="nav-organisation" aria-pressed="true"', false)
        ->assertSee('data-nav-title class="px-3 py-2 font-semibold">Organization Management', false)
        ->assertSee(route('profile.edit'))
        ->assertSee(route('dashboard').'#overview', false);
});

test('quick search exposes available menu destinations and their parent labels', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertSee('aria-label="View announcements"', false)
        ->assertSee('data-search-text="Admission Approval Student Management Student Admission"', false)
        ->assertSee('data-search-text="Computers Inventory &amp; Asset Management Assets"', false)
        ->assertSee('data-search-text="Update profile Account"', false)
        ->assertDontSee('data-search-text="Salary Generation Payroll', false);

    $response->assertSeeInOrder([
        'data-search-text="Admission Approval Student Management Student Admission"',
        'href="'.route('admissions.approvals').'"',
        'data-search-text="Computers Inventory &amp; Asset Management Assets"',
        'href="'.route('inventory.computers').'"',
    ], false);
});
