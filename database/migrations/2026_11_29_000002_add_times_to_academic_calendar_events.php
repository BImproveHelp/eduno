<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_calendar_events', function (Blueprint $table) {
            $table->time('starts_time')->nullable();
            $table->time('ends_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('academic_calendar_events', function (Blueprint $table) {
            $table->dropColumn(['starts_time', 'ends_time']);
        });
    }
};
