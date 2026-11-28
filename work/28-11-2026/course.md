# plan

This is registration of course basically means creation of course as per this user and organisation

id
user_id
department_id

course_code
course_name
short_name

registration_under -> like NIELIT, University Name or any other

course_type -> Undergraduate, Postgraduate, Diploma etc.

duration
duration_type -> days, month, year

total_semesters

course_fee
$table->decimal('admission_fee',10,2)->nullable(); -> default 0
$table->decimal('exam_fee',10,2)->nullable(); -> default 0
$table->decimal('registration_fee',10,2)->nullable(); -> default 0

seat_capacity -> blank possible

description
$table->string('course_image')->nullable();
$table->string('course_brochure')->nullable();

status -> active or not (switch input use)

created_at
updated_at
deleted_at -> bin concept needed here too

As the form is big you can maintain tab for form and table