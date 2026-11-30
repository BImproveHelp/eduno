<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unique(['user_id', 'id']);
        });

        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->unique(['user_id', 'id']);
        });

        Schema::create('academic_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'course_id', 'name']);
            $table->foreign(['user_id', 'course_id'])->references(['user_id', 'id'])->on('courses')->noActionOnDelete();
        });

        Schema::create('course_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id');
            $table->unsignedInteger('number');
            $table->string('name', 120)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_id', 'number']);
            $table->foreign(['user_id', 'course_id'])->references(['user_id', 'id'])->on('courses')->noActionOnDelete();
        });

        Schema::create('academic_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id');
            $table->foreignId('academic_session_id');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'academic_class_id', 'academic_session_id', 'name'], 'academic_batches_class_session_name_unique');
            $table->index(['user_id', 'academic_session_id']);
            $table->foreign(['user_id', 'academic_class_id'])->references(['user_id', 'id'])->on('academic_classes')->noActionOnDelete();
            $table->foreign(['user_id', 'academic_session_id'])->references(['user_id', 'id'])->on('academic_sessions')->noActionOnDelete();
        });

        Schema::create('academic_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_batch_id');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['user_id', 'academic_batch_id', 'name']);
            $table->foreign(['user_id', 'academic_batch_id'])->references(['user_id', 'id'])->on('academic_batches')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_sections');
        Schema::dropIfExists('academic_batches');
        Schema::dropIfExists('course_semesters');
        Schema::dropIfExists('academic_classes');

        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'id']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'id']);
        });
    }
};
