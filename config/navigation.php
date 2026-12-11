<?php

return [
    'dashboard' => [
        'label' => 'Dashboard',
        'icon' => 'home',
        'items' => [
            ['label' => 'Overview', 'icon' => 'home', 'route' => 'dashboard', 'fragment' => 'overview'],
        ],
    ],
    'organisation' => [
        'label' => 'Organization Management',
        'icon' => 'building',
        'items' => [
            ['label' => 'Organisation information', 'icon' => 'settings', 'route' => 'organisation.edit'],
            ['label' => 'Academic Sessions', 'icon' => 'calendar', 'route' => 'academic-sessions.index'],
            ['label' => 'Departments', 'icon' => 'grid', 'route' => 'departments.index'],
            ['label' => 'Courses', 'icon' => 'book', 'route' => 'courses.index'],
            ['label' => 'Classes', 'icon' => 'users', 'route' => 'classes.index'],
            ['label' => 'Sections', 'icon' => 'grid', 'route' => 'sections.index'],
            ['label' => 'Academic Calendar', 'icon' => 'calendar', 'route' => 'academic-content.calendar'],
            ['label' => 'Holiday Management', 'icon' => 'calendar', 'route' => 'academic-content.holidays'],
            ['label' => 'Accreditation Information (NAAC, NBA, ISO, etc.)', 'icon' => 'award', 'route' => 'academic-content.accreditations'],
        ],
    ],
    'students' => [
        'label' => 'Student Management',
        'icon' => 'users',
        'items' => [
            ['label' => 'Student Admission', 'icon' => 'folder', 'children' => [
                ['label' => 'Online Application', 'route' => 'admissions.applications'],
                ['label' => 'Admission Enquiry', 'route' => 'admissions.enquiries'],
                ['label' => 'Admission Approval', 'route' => 'admissions.approvals'],
                ['label' => 'Student Registration', 'route' => 'admissions.registrations'],
                ['label' => 'Student ID Generation', 'route' => 'admissions.student-ids'],
            ]],
            ['label' => 'Student Profile', 'icon' => 'users', 'children' => [
                ['label' => 'Personal Information'],
                ['label' => 'Guardian Information'],
                ['label' => 'Academic Information'],
                ['label' => 'Previous Education'],
                ['label' => 'Medical Information'],
                ['label' => 'Documents Upload'],
            ]],
            ['label' => 'Student Lifecycle', 'icon' => 'chart', 'children' => [
                ['label' => 'Promote Student'],
                ['label' => 'Transfer Student'],
                ['label' => 'Migration Certificate'],
                ['label' => 'TC Generation'],
                ['label' => 'Alumni Management'],
            ]],
        ],
    ],
    'staff' => [
        'label' => 'Staff & HR Management',
        'icon' => 'briefcase',
        'items' => [
            ['label' => 'Employee Management', 'icon' => 'users', 'children' => [
                ['label' => 'Teachers', 'route' => 'employees.teachers'],
                ['label' => 'Non-Teaching Staff', 'route' => 'employees.non-teaching'],
                ['label' => 'Contract Staff', 'route' => 'employees.contractual'],
            ]],
            ['label' => 'HR Features', 'icon' => 'briefcase', 'children' => [
                ['label' => 'Recruitment'],
                ['label' => 'Joining Process'],
                ['label' => 'Staff Documents'],
                ['label' => 'Designation Management', 'route' => 'designations.index'],
                ['label' => 'Department Management'],
                ['label' => 'Service Book'],
            ]],
        ],
    ],
    'payroll' => [
        'label' => 'Payroll',
        'icon' => 'wallet',
        'items' => [
            ['label' => 'Salary Structure', 'icon' => 'grid'],
            ['label' => 'Salary Generation', 'icon' => 'wallet'],
            ['label' => 'PF', 'icon' => 'wallet'],
            ['label' => 'ESI', 'icon' => 'wallet'],
            ['label' => 'TDS', 'icon' => 'wallet'],
            ['label' => 'Pay Slip', 'icon' => 'file'],
        ],
    ],
    'academics' => [
        'label' => 'Course & Academic Management',
        'icon' => 'book',
        'items' => [
            ['label' => 'Course Management', 'icon' => 'book', 'children' => [
                ['label' => 'Course Creation', 'route' => 'courses.create'],
                ['label' => 'Subject Catalog', 'route' => 'academic-content.subjects'],
                ['label' => 'Subject Mapping', 'route' => 'academic-content.subject-mapping'],
                ['label' => 'Syllabus Management', 'route' => 'academic-content.syllabi'],
            ]],
            ['label' => 'Class Management', 'icon' => 'users', 'children' => [
                ['label' => 'Session', 'route' => 'academic-management.sessions'],
                ['label' => 'Semester', 'route' => 'academic-management.semesters'],
                ['label' => 'Batch', 'route' => 'academic-management.batches'],
                ['label' => 'Section', 'route' => 'academic-management.sections'],
            ]],
            ['label' => 'Curriculum', 'icon' => 'folder', 'children' => [
                ['label' => 'Lesson Planning', 'route' => 'academic-content.lessons'],
                ['label' => 'Unit Planning', 'route' => 'academic-content.units'],
                ['label' => 'Course Outcomes', 'route' => 'academic-content.outcomes'],
                ['label' => 'Learning Materials', 'route' => 'academic-content.materials'],
            ]],
        ],
    ],
    'timetable' => [
        'label' => 'Timetable Management',
        'icon' => 'calendar',
        'items' => [
            ['label' => 'Class Routine', 'icon' => 'calendar'],
            ['label' => 'Faculty Routine', 'icon' => 'users'],
            ['label' => 'Lab Routine', 'icon' => 'calendar'],
            ['label' => 'Room Allocation', 'icon' => 'building', 'route' => 'timetable.rooms'],
            ['label' => 'Conflict Detection', 'icon' => 'search'],
            ['label' => 'Auto Timetable Generator', 'icon' => 'clock'],
        ],
    ],
    'hostel' => [
        'label' => 'Hostel Management',
        'icon' => 'bed',
        'items' => [
            ['label' => 'Hostel Setup', 'icon' => 'building', 'children' => [
                ['label' => 'Floors', 'route' => 'hostel.floors'],
                ['label' => 'Rooms & Beds', 'route' => 'hostel.rooms'],
            ]],
            ['label' => 'Bed Allocation', 'icon' => 'bed', 'route' => 'hostel.layout'],
            ['label' => 'Reports', 'icon' => 'chart', 'children' => [
                ['label' => 'Hostel Report', 'route' => 'hostel.reports'],
            ]],
        ],
    ],
    'fees' => [
        'label' => 'Fee Management',
        'icon' => 'credit-card',
        'items' => [
            ['label' => 'Fee Setup', 'icon' => 'settings', 'children' => [
                ['label' => 'Admission Fee (Course wise)'],
                ['label' => 'Hostel Fee'],
            ]],
        ],
    ],
    'reports' => [
        'label' => 'Reports',
        'icon' => 'chart',
        'items' => [
            ['label' => 'Fee Collection Report', 'icon' => 'chart'],
            ['label' => 'Due Report', 'icon' => 'file'],
            ['label' => 'Defaulter Report', 'icon' => 'file'],
            ['label' => 'Receipt Generation', 'icon' => 'file'],
        ],
    ],
    'inventory' => [
        'label' => 'Inventory & Asset Management',
        'icon' => 'box',
        'items' => [
            ['label' => 'Assets', 'icon' => 'box', 'children' => [
                ['label' => 'Computers', 'route' => 'inventory.computers'],
                ['label' => 'Projectors', 'route' => 'inventory.projectors'],
                ['label' => 'Furniture', 'route' => 'inventory.furniture'],
                ['label' => 'Laboratory Equipment', 'route' => 'inventory.laboratory-equipment'],
            ]],
            ['label' => 'Inventory', 'icon' => 'folder', 'children' => [
                ['label' => 'Purchase', 'route' => 'inventory.purchase'],
                ['label' => 'Stock Entry', 'route' => 'inventory.stock'],
                ['label' => 'Consumption', 'route' => 'inventory.consumption'],
                ['label' => 'Asset Tracking', 'route' => 'inventory.tracking'],
            ]],
        ],
    ],
];
