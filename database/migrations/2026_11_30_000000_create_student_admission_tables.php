<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table) {
            $table->string('application_slug', 80)->nullable()->unique();
            $table->boolean('accepting_applications')->default(false);
        });
        DB::table('organisations')->whereNull('application_slug')->orderBy('id')->each(function ($organisation) {
            DB::table('organisations')->where('id', $organisation->id)->update([
                'application_slug' => Str::slug(Str::limit($organisation->organization_name, 60, '')).'-'.Str::lower(Str::random(6)),
            ]);
        });

        Schema::table('academic_sections', function (Blueprint $table) {
            $table->unique(['user_id', 'id']);
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('next_number')->default(1);
            $table->timestamps();
            $table->unique(['user_id', 'type', 'year']);
        });

        Schema::create('admission_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable();
            $table->foreignId('course_id')->nullable();
            $table->string('enquiry_no', 30);
            $table->string('student_name', 150);
            $table->string('guardian_name', 150)->nullable();
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('source', 20);
            $table->date('enquiry_date');
            $table->date('next_follow_up_on')->nullable();
            $table->string('status', 20)->default('new');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'enquiry_no']);
            $table->index(['user_id', 'status', 'next_follow_up_on']);
            $table->foreign(['user_id', 'academic_session_id'])->references(['user_id', 'id'])->on('academic_sessions')->noActionOnDelete();
            $table->foreign(['user_id', 'course_id'])->references(['user_id', 'id'])->on('courses')->noActionOnDelete();
        });

        Schema::create('admission_enquiry_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_enquiry_id');
            $table->date('followed_up_on');
            $table->string('mode', 20);
            $table->text('remark');
            $table->date('next_follow_up_on')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'admission_enquiry_id']);
            $table->foreign(['user_id', 'admission_enquiry_id'], 'adm_follow_ups_enquiry_foreign')->references(['user_id', 'id'])->on('admission_enquiries')->cascadeOnDelete();
        });

        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_enquiry_id')->nullable();
            $table->string('application_no', 30);
            $table->string('channel', 10);
            $table->foreignId('academic_session_id');
            $table->foreignId('course_id');
            $table->foreignId('academic_class_id')->nullable();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('blood_group', 5)->nullable();
            $table->string('category', 20)->nullable();
            $table->string('religion', 60)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->text('aadhar_number')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->string('father_name', 150)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('guardian_name', 150);
            $table->string('guardian_relation', 50);
            $table->string('guardian_phone', 20);
            $table->string('guardian_email')->nullable();
            $table->string('guardian_occupation', 150)->nullable();
            $table->decimal('annual_income', 12, 2)->nullable();
            $table->text('current_address');
            $table->text('permanent_address');
            $table->string('city', 100);
            $table->string('district', 100);
            $table->string('state', 100);
            $table->string('country', 100);
            $table->string('pincode', 10);
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'application_no']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'academic_session_id', 'course_id'], 'adm_applications_session_course_index');
            $table->foreign(['user_id', 'admission_enquiry_id'])->references(['user_id', 'id'])->on('admission_enquiries')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_session_id'])->references(['user_id', 'id'])->on('academic_sessions')->noActionOnDelete();
            $table->foreign(['user_id', 'course_id'])->references(['user_id', 'id'])->on('courses')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_class_id'])->references(['user_id', 'id'])->on('academic_classes')->noActionOnDelete();
        });

        Schema::create('admission_application_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_application_id');
            $table->string('qualification', 100);
            $table->string('board_or_university', 150);
            $table->string('institution', 150)->nullable();
            $table->unsignedSmallInteger('passing_year');
            $table->string('roll_number', 50)->nullable();
            $table->string('marks_type', 20);
            $table->string('marks', 20);
            $table->timestamps();
            $table->foreign(['user_id', 'admission_application_id'], 'adm_app_educations_application_foreign')->references(['user_id', 'id'])->on('admission_applications')->cascadeOnDelete();
        });

        Schema::create('admission_application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_application_id');
            $table->string('document_type', 30);
            $table->string('file_path');
            $table->string('original_name');
            $table->boolean('verified')->default(false);
            $table->timestamps();
            $table->unique(['admission_application_id', 'document_type'], 'admission_application_documents_type_unique');
            $table->foreign(['user_id', 'admission_application_id'], 'adm_app_documents_application_foreign')->references(['user_id', 'id'])->on('admission_applications')->cascadeOnDelete();
        });

        Schema::create('admission_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_application_id');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('remarks')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'admission_application_id'], 'adm_status_histories_application_index');
            $table->foreign(['user_id', 'admission_application_id'], 'adm_status_histories_application_foreign')->references(['user_id', 'id'])->on('admission_applications')->cascadeOnDelete();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_application_id')->nullable()->unique();
            $table->string('student_code', 30)->nullable();
            $table->string('admission_no', 30);
            $table->date('admission_date');
            $table->foreignId('academic_session_id');
            $table->foreignId('course_id');
            $table->foreignId('academic_class_id');
            $table->foreignId('academic_batch_id')->nullable();
            $table->foreignId('academic_section_id')->nullable();
            $table->foreignId('course_semester_id')->nullable();
            $table->string('roll_number', 30)->nullable();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('blood_group', 5)->nullable();
            $table->string('category', 20)->nullable();
            $table->string('religion', 60)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->text('aadhar_number')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->text('current_address');
            $table->text('permanent_address');
            $table->string('city', 100);
            $table->string('district', 100);
            $table->string('state', 100);
            $table->string('country', 100);
            $table->string('pincode', 10);
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'admission_no']);
            $table->unique(['user_id', 'student_code']);
            $table->unique(['user_id', 'academic_section_id', 'roll_number']);
            $table->index(['user_id', 'academic_session_id', 'academic_class_id']);
            $table->foreign(['user_id', 'admission_application_id'])->references(['user_id', 'id'])->on('admission_applications')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_session_id'])->references(['user_id', 'id'])->on('academic_sessions')->noActionOnDelete();
            $table->foreign(['user_id', 'course_id'])->references(['user_id', 'id'])->on('courses')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_class_id'])->references(['user_id', 'id'])->on('academic_classes')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_batch_id'])->references(['user_id', 'id'])->on('academic_batches')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_section_id'])->references(['user_id', 'id'])->on('academic_sections')->noActionOnDelete();
            $table->foreign(['user_id', 'course_semester_id'])->references(['user_id', 'id'])->on('course_semesters')->noActionOnDelete();
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id');
            $table->string('relation', 50);
            $table->string('name', 150);
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('occupation', 150)->nullable();
            $table->decimal('annual_income', 12, 2)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->foreign(['user_id', 'student_id'])->references(['user_id', 'id'])->on('students')->cascadeOnDelete();
        });

        Schema::create('student_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id');
            $table->string('qualification', 100);
            $table->string('board_or_university', 150);
            $table->string('institution', 150)->nullable();
            $table->unsignedSmallInteger('passing_year');
            $table->string('roll_number', 50)->nullable();
            $table->string('marks_type', 20);
            $table->string('marks', 20);
            $table->timestamps();
            $table->foreign(['user_id', 'student_id'])->references(['user_id', 'id'])->on('students')->cascadeOnDelete();
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id');
            $table->string('document_type', 30);
            $table->string('file_path');
            $table->string('original_name');
            $table->boolean('verified')->default(false);
            $table->timestamps();
            $table->foreign(['user_id', 'student_id'])->references(['user_id', 'id'])->on('students')->cascadeOnDelete();
        });

        Schema::create('student_medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->unique();
            $table->text('allergies')->nullable();
            $table->text('conditions')->nullable();
            $table->text('medications')->nullable();
            $table->string('doctor_name', 150)->nullable();
            $table->string('doctor_phone', 20)->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->timestamps();
            $table->foreign(['user_id', 'student_id'])->references(['user_id', 'id'])->on('students')->cascadeOnDelete();
        });

        Schema::create('student_id_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('prefix', 10)->default('STU');
            $table->boolean('include_year')->default(true);
            $table->boolean('include_course_code')->default(false);
            $table->string('separator', 1)->default('-');
            $table->unsignedTinyInteger('padding')->default(4);
            $table->unsignedInteger('next_number')->default(1);
            $table->unsignedSmallInteger('card_valid_months')->nullable();
            $table->timestamps();
        });

        Schema::create('student_id_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id');
            $table->string('old_code', 30)->nullable();
            $table->string('new_code', 30);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'new_code']);
            $table->foreign(['user_id', 'student_id'])->references(['user_id', 'id'])->on('students')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        foreach ([
            'student_id_histories', 'student_id_settings', 'student_medical_records', 'student_documents',
            'student_educations', 'student_guardians', 'students', 'admission_status_histories',
            'admission_application_documents', 'admission_application_educations', 'admission_applications',
            'admission_enquiry_follow_ups', 'admission_enquiries', 'document_sequences',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('academic_sections', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'id']);
        });

        Schema::table('organisations', function (Blueprint $table) {
            $table->dropUnique(['application_slug']);
            $table->dropColumn(['application_slug', 'accepting_applications']);
        });
    }
};
