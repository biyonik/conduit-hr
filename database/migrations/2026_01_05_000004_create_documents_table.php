<?php

declare(strict_types=1);

use Conduit\Database\Schema\Migration;
use Conduit\Database\Schema\Schema;
use Conduit\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('document_type', 50); // contract, id, certificate, other
            $table->string('title', 255);
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->unsignedInteger('file_size'); // bytes
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('uploaded_by');
            $table->text('description')->nullable();
            $table->unsignedInteger('created_at');

            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('restrict');

            $table->index(['employee_id', 'document_type']);
            $table->index('created_at');
        });
    }

    public function down(): void {
        Schema::dropIfExists('documents');
    }
};
