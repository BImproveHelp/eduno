
Employee means teacher, non-teaching, contractual staff but they must have common table structure only one column with option of teaching, non-teaching, contractual make the difference here also so much of data in form so maintain tab structure, bin concept too needed and datatable too. below some thought I found just check and what are things needed as per our going project follow and create employee management

employees table
Schema::create('employees', function (Blueprint $table) {
    $table->id();

    $table->foreignId('department_id')
        ->nullable()
        ->constrained()
        ->nullOnDelete();

    $table->foreignId('user_id')
        ->nullable()
        ->constrained()
        ->nullOnDelete();

    $table->string('employee_code')->unique();

    $table->string('first_name');
    $table->string('middle_name')->nullable();
    $table->string('last_name')->nullable();

    $table->enum('gender', ['male','female','other'])->nullable();

    $table->date('date_of_birth')->nullable();
    $table->date('joining_date');

    $table->string('designation');

    $table->enum('employment_type', [
        'permanent',
        'contract',
        'guest',
        'part_time'
    ])->default('permanent');

    $table->string('qualification')->nullable();
    $table->string('experience')->nullable();

    $table->string('email')->nullable();
    $table->string('phone')->nullable();
    $table->string('alternative_phone')->nullable();

    $table->string('aadhar_number')->nullable();
    $table->string('pan_number')->nullable();

    $table->text('current_address')->nullable();
    $table->text('permanent_address')->nullable();

    $table->string('photo')->nullable();

    $table->boolean('is_hod')->default(false);

    $table->enum('status', [
        'active',
        'inactive',
        'resigned',
        'terminated'
    ])->default('active');

    $table->timestamps();
    $table->softDeletes();
});

Recommended Fields
Basic Details
id
organization_id
department_id
user_id

employee_code
first_name
middle_name
last_name
photo

gender
date_of_birth
blood_group
marital_status

Official Details
designation
employment_type
joining_date
relieving_date

is_hod
reporting_manager_id

employee_status

Contact Details
email
phone
alternative_phone

current_address
permanent_address
city
district
state
country
pincode

Identity Details
aadhar_number
pan_number
voter_id
passport_number
driving_license_no

Academic Details
highest_qualification
specialization
experience_years
experience_details

Banking Details
bank_name
branch_name
account_holder_name
account_number
ifsc_code
upi_id

Payroll Details
basic_salary
salary_type
pf_number
esi_number
tds_applicable

Emergency Contact
emergency_contact_name
emergency_contact_relation
emergency_contact_phone

Documents
resume_file
joining_letter
aadhar_file
pan_file
certificates_file

Designation Master Table

Instead of storing designation directly, create a master table:

designations
--------------
id
designation_name
designation_code
description
status


Examples:

Principal
Vice Principal
Dean
HOD
Professor
Associate Professor
Assistant Professor
Lecturer
Lab Assistant
Accountant
Librarian
Receptionist
Clerk
Office Assistant
Driver
Security Guard


Then:

employees
    ->designation_id

Related Tables
employees
    ├── departments
    ├── attendance
    ├── leave_applications
    ├── payrolls
    ├── timetables
    ├── subjects
    └── users

Minimal Production Version
id
organization_id
department_id
user_id

employee_code

first_name
last_name

designation_id

joining_date

email
phone

aadhar_number
pan_number

photo

status

created_at
updated_at
deleted_at

Suggested hierarchy
Organization
 ├── Department
 │    ├── Designation
 │    └── Employee
 │
 ├── Course
 ├── Subject
 ├── Student
 └── Attendance


For a Laravel SaaS institute management system, I would separate these tables:

users
employees
designations
departments
employee_documents
employee_attendance
employee_leaves
employee_payrolls


This keeps the system normalized and scalable as the institute grows.