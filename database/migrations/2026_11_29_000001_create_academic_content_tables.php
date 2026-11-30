<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_semesters', function (Blueprint $table) {
            $table->unique(['user_id', 'id']);
        });

        Schema::create('academic_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable();
            $table->string('category', 20);
            $table->string('title', 255);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('details')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'starts_on', 'category']);
            $table->foreign(['user_id', 'academic_session_id'])->references(['user_id', 'id'])->on('academic_sessions')->noActionOnDelete();
        });

        Schema::create('accreditations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('agency', 120);
            $table->string('reference', 120)->nullable();
            $table->string('title', 255);
            $table->date('awarded_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->text('details')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'agency', 'expires_on']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject_code', 50);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'subject_code']);
            $table->unique(['user_id', 'id']);
        });

        Schema::create('course_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_semester_id');
            $table->foreignId('subject_id');
            $table->unsignedInteger('credits')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_semester_id', 'subject_id']);
            $table->foreign(['user_id', 'course_semester_id'])->references(['user_id', 'id'])->on('course_semesters')->cascadeOnDelete();
            $table->foreign(['user_id', 'subject_id'])->references(['user_id', 'id'])->on('subjects')->noActionOnDelete();
        });

        Schema::create('syllabi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_semester_id');
            $table->string('title', 255);
            $table->longText('content')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_semester_id']);
            $table->foreign(['user_id', 'course_semester_id'])->references(['user_id', 'id'])->on('course_semesters')->cascadeOnDelete();
        });

        Schema::create('course_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_semester_id');
            $table->string('code', 50);
            $table->string('title', 255);
            $table->text('description');
            $table->timestamps();
            $table->unique(['user_id', 'course_semester_id', 'code']);
            $table->foreign(['user_id', 'course_semester_id'])->references(['user_id', 'id'])->on('course_semesters')->cascadeOnDelete();
        });

        Schema::create('curriculum_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_semester_id');
            $table->string('title', 255);
            $table->longText('content')->nullable();
            $table->unsignedInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'course_semester_id', 'position']);
            $table->foreign(['user_id', 'course_semester_id'])->references(['user_id', 'id'])->on('course_semesters')->cascadeOnDelete();
        });

        Schema::create('curriculum_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_unit_id');
            $table->string('title', 255);
            $table->longText('content')->nullable();
            $table->unsignedInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'curriculum_unit_id', 'position']);
            $table->foreign(['user_id', 'curriculum_unit_id'])->references(['user_id', 'id'])->on('curriculum_units')->cascadeOnDelete();
        });

        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_lesson_id');
            $table->string('title', 255);
            $table->string('material_type', 20);
            $table->string('url', 2048)->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
            $table->foreign(['user_id', 'curriculum_lesson_id'])->references(['user_id', 'id'])->on('curriculum_lessons')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('curriculum_lessons');
        Schema::dropIfExists('curriculum_units');
        Schema::dropIfExists('course_outcomes');
        Schema::dropIfExists('syllabi');
        Schema::dropIfExists('course_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('accreditations');
        Schema::dropIfExists('academic_calendar_events');

        Schema::table('course_semesters', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'id']);
        });
    }
};
