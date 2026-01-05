<?php

declare(strict_types=1);

use Conduit\Database\Schema\Migration;
use Conduit\Database\Schema\Schema;
use Conduit\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('content');
            $table->string('type', 50)->default('general'); // general, urgent, department
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedInteger('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('created_at');
            $table->unsignedInteger('updated_at');

            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');

            $table->index(['is_active', 'created_at']);
            $table->index('department_id');
        });
    }

    public function down(): void {
        Schema::dropIfExists('announcements');
    }
};
