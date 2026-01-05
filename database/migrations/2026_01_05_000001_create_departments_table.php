<?php

declare(strict_types=1);

use Conduit\Database\Schema\Migration;
use Conduit\Database\Schema\Schema;
use Conduit\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 20)->unique();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->text('description')->nullable();
            $table->decimal('budget', 12, 2)->default(0);
            $table->unsignedInteger('created_at');
            $table->unsignedInteger('updated_at');

            $table->index('code');
            $table->index('manager_id');
        });
    }

    public function down(): void {
        Schema::dropIfExists('departments');
    }
};
