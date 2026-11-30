<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unique(['user_id', 'id'], 'employees_owner_id_unique');
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('category', 30);
            $table->string('unit', 30);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'code']);
            $table->unique(['user_id', 'id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id');
            $table->string('type', 20);
            $table->unsignedInteger('quantity');
            $table->date('occurred_on');
            $table->string('supplier', 150)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'type', 'occurred_on'], 'inv_movements_owner_type_date_idx');
            $table->foreign(['user_id', 'inventory_item_id'], 'inv_movements_item_fk')
                ->references(['user_id', 'id'])->on('inventory_items')->restrictOnDelete();
        });

        Schema::create('inventory_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id');
            $table->foreignId('department_id')->nullable();
            $table->foreignId('employee_id')->nullable();
            $table->unsignedInteger('quantity');
            $table->date('assigned_on');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign(['user_id', 'inventory_item_id'], 'inv_assignments_item_fk')
                ->references(['user_id', 'id'])->on('inventory_items')->restrictOnDelete();
            $table->foreign(['user_id', 'department_id'], 'inv_assignments_department_fk')
                ->references(['user_id', 'id'])->on('departments')->restrictOnDelete();
            $table->foreign(['user_id', 'employee_id'], 'inv_assignments_employee_fk')
                ->references(['user_id', 'id'])->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_assignments');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_items');
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique('employees_owner_id_unique');
        });
    }
};
