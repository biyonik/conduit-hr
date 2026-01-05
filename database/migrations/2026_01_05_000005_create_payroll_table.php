<?php

declare(strict_types=1);

use Conduit\Database\Schema\Migration;
use Conduit\Database\Schema\Schema;
use Conduit\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void {
        Schema::create('payroll', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedInteger('month'); // YYYYMM format (202601)
            $table->decimal('base_salary', 10, 2);
            $table->decimal('bonuses', 10, 2)->default(0);
            $table->decimal('deductions', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('net_salary', 10, 2);
            $table->string('status', 20)->default('pending'); // pending, processed, paid
            $table->string('payslip_path', 500)->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->unsignedInteger('processed_at')->nullable();
            $table->unsignedInteger('created_at');

            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('processed_by')->references('id')->on('users')->onDelete('set null');

            $table->unique(['employee_id', 'month']);
            $table->index('month');
            $table->index('status');
        });
    }

    public function down(): void {
        Schema::dropIfExists('payroll');
    }
};
