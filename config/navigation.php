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
            ['label' => 'Classes', 'icon' => 'users'],
            ['label' => 'Sections', 'icon' => 'grid'],
            ['label' => 'Academic Calendar', 'icon' => 'calendar'],
            ['label' => 'Holiday Management', 'icon' => 'calendar'],
            ['label' => 'Accreditation Information (NAAC, NBA, ISO, etc.)', 'icon' => 'award'],
        ],
    ],
    'students' => [
        'label' => 'Student Management',
        'icon' => 'users',
        'items' => [
            ['label' => 'Student Admission', 'icon' => 'folder', 'children' => [
                ['label' => 'Online Application'],
                ['label' => 'Admission Enquiry'],
                ['label' => 'Admission Approval'],
                ['label' => 'Student Registration'],
                ['label' => 'Student ID Generation'],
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
                ['label' => 'Subject Mapping'],
                ['label' => 'Syllabus Management'],
            ]],
            ['label' => 'Class Management', 'icon' => 'users', 'children' => [
                ['label' => 'Session'],
                ['label' => 'Semester'],
                ['label' => 'Batch'],
                ['label' => 'Section'],
            ]],
            ['label' => 'Curriculum', 'icon' => 'folder', 'children' => [
                ['label' => 'Lesson Planning'],
                ['label' => 'Unit Planning'],
                ['label' => 'Course Outcomes'],
                ['label' => 'Learning Materials'],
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
            ['label' => 'Room Allocation', 'icon' => 'building'],
            ['label' => 'Conflict Detection', 'icon' => 'search'],
            ['label' => 'Auto Timetable Generator', 'icon' => 'clock'],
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
                ['label' => 'Computers'],
                ['label' => 'Projectors'],
                ['label' => 'Furniture'],
                ['label' => 'Laboratory Equipment'],
            ]],
            ['label' => 'Inventory', 'icon' => 'folder', 'children' => [
                ['label' => 'Purchase'],
                ['label' => 'Stock Entry'],
                ['label' => 'Consumption'],
                ['label' => 'Asset Tracking'],
            ]],
        ],
    ],
];
