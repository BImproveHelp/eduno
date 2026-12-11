<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hostel_residents', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('occupation');
            $table->string('guardian_name', 120)->nullable()->change();
            $table->string('guardian_phone', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('hostel_residents')->whereNull('guardian_name')->update(['guardian_name' => '']);
        DB::table('hostel_residents')->whereNull('guardian_phone')->update(['guardian_phone' => '']);
        Schema::table('hostel_residents', function (Blueprint $table) {
            $table->dropColumn('age');
            $table->string('guardian_name', 120)->nullable(false)->change();
            $table->string('guardian_phone', 20)->nullable(false)->change();
        });
    }
};
