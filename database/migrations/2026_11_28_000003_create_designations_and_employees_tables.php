<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('designation_code', 50);
            $table->string('designation_name');
            $table->text('description')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->string('normalized_code', 50)->storedAs('upper(designation_code)');
            $table->unique(['user_id', 'normalized_code']);
            $table->unique(['user_id', 'id']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('designation_id');
            $table->string('category', 20);
            $table->string('employee_code', 50);
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('employment_type', 20)->default('permanent');
            $table->date('joining_date');
            $table->string('qualification')->nullable();
            $table->string('experience')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 16);
            $table->string('alternative_phone', 16)->nullable();
            $table->text('current_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->string('photo')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->string('normalized_code', 50)->storedAs('upper(employee_code)');
            $table->unique(['user_id', 'normalized_code']);
            $table->index(['user_id', 'category', 'deleted_at']);
            $table->foreign(['user_id', 'department_id'])->references(['user_id', 'id'])->on('departments')->restrictOnDelete();
            $table->foreign(['user_id', 'designation_id'])->references(['user_id', 'id'])->on('designations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
        Schema::dropIfExists('designations');
    }
};
