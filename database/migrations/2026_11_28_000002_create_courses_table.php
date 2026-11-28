<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->unique(['user_id', 'id']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('department_id');
            $table->string('course_code', 50);
            $table->string('course_name');
            $table->string('short_name', 100);
            $table->string('registration_under');
            $table->string('course_type', 100);
            $table->unsignedInteger('duration');
            $table->string('duration_type', 10);
            $table->unsignedInteger('total_semesters');
            $table->decimal('course_fee', 10, 2);
            $table->decimal('admission_fee', 10, 2)->default(0);
            $table->decimal('exam_fee', 10, 2)->default(0);
            $table->decimal('registration_fee', 10, 2)->default(0);
            $table->unsignedInteger('seat_capacity')->nullable();
            $table->text('description')->nullable();
            $table->string('course_image')->nullable();
            $table->string('course_brochure')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->string('active_code', 50)->nullable()->storedAs('case when deleted_at is null then upper(course_code) else null end');
            $table->unique(['user_id', 'active_code']);
            $table->foreign(['user_id', 'department_id'])->references(['user_id', 'id'])->on('departments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'id']);
        });
    }
};
