<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('department_code', 50);
            $table->string('department_name');
            $table->string('short_name', 100)->nullable();
            $table->string('department_type', 20);
            $table->text('description')->nullable();
            $table->string('head_of_department')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 16)->nullable();
            $table->string('office_location')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->string('active_code', 50)->nullable()->storedAs('case when deleted_at is null then upper(department_code) else null end');
            $table->unique(['user_id', 'active_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
