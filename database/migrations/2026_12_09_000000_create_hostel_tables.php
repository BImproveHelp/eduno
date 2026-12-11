<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->smallInteger('level');
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'level']);
            $table->unique(['user_id', 'name']);
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('hostel_floor_id');
            $table->string('room_number', 20);
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'room_number']);
            $table->foreign(['user_id', 'hostel_floor_id'], 'hostel_rooms_floor_foreign')->references(['user_id', 'id'])->on('hostel_floors')->cascadeOnDelete();
        });

        Schema::create('hostel_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('hostel_room_id');
            $table->string('bed_number', 20);
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'bed_number']);
            $table->foreign(['user_id', 'hostel_room_id'], 'hostel_beds_room_foreign')->references(['user_id', 'id'])->on('hostel_rooms')->cascadeOnDelete();
        });

        Schema::create('hostel_residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_bed_id')->nullable()->constrained('hostel_beds')->nullOnDelete();
            $table->foreignId('occupied_bed_id')->nullable()->unique()->constrained('hostel_beds')->nullOnDelete();
            $table->string('name', 120);
            $table->string('occupation', 150);
            $table->string('gender', 10);
            $table->string('phone', 20);
            $table->string('guardian_name', 120);
            $table->string('guardian_phone', 20);
            $table->text('address');
            $table->text('aadhaar_number');
            $table->text('pan_number');
            $table->string('photo');
            $table->string('aadhaar_document');
            $table->string('pan_document');
            $table->dateTime('allocated_at');
            $table->dateTime('vacated_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_residents');
        Schema::dropIfExists('hostel_beds');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostel_floors');
    }
};
