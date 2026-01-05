<?php

declare(strict_types=1);

use Conduit\Database\Schema\Migration;
use Conduit\Database\Schema\Schema;
use Conduit\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->string('employee_code', 20)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 255)->unique();
            $table->string('phone', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('hire_date');
            $table->string('position', 100);
            $table->string('employment_type', 20); // full_time, part_time, contract
            $table->string('status', 20)->default('active'); // active, inactive, terminated
            $table->decimal('salary', 10, 2);
            $table->text('address')->nullable();
            $table->string('emergency_contact_name', 100)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->unsignedInteger('annual_leave_balance')->default(15);
            $table->string('profile_photo', 255)->nullable();
            $table->unsignedInteger('created_at');
            $table->unsignedInteger('updated_at');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('restrict');
            $table->foreign('manager_id')->references('id')->on('employees')->onDelete('set null');

            $table->index('employee_code');
            $table->index('email');
            $table->index(['department_id', 'status']);
            $table->index('manager_id');
        });
    }

    public function down(): void {
        Schema::dropIfExists('employees');
    }
};
