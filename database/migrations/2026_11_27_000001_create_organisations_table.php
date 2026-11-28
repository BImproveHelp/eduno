<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('organization_name');
            $table->string('organization_logo')->nullable();
            $table->text('about_organization')->nullable();
            $table->string('organization_type');
            $table->text('website_url')->nullable();
            $table->string('pan_number', 10)->nullable();
            $table->string('gstin_number', 15)->nullable();
            $table->string('msme_registration_number', 100)->nullable();
            $table->string('iso_certificate_number', 100)->nullable();
            $table->string('official_email');
            $table->string('phone_number', 16);
            $table->string('alternative_phone_number', 16)->nullable();
            $table->string('whatsapp_number', 16)->nullable();
            $table->string('address_line_1', 500);
            $table->string('district', 100);
            $table->string('state', 100);
            $table->string('country', 100);
            $table->string('postal_code', 20);
            $table->text('facebook_url')->nullable();
            $table->text('instagram_url')->nullable();
            $table->text('x_twitter_url')->nullable();
            $table->text('linkedin_url')->nullable();
            $table->text('youtube_url')->nullable();
            $table->text('google_map_url')->nullable();
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();
            $table->string('contact_person_name');
            $table->string('contact_person_phone', 16);
            $table->boolean('is_verified')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisations');
    }
};
