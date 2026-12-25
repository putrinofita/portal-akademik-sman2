<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imported_by')->constrained('users')->restrictOnDelete();
            $table->string('source_name');
            $table->string('source_type', 10); // csv|xlsx
            $table->string('disk', 30)->default('local');
            $table->string('stored_path')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('inserted_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->string('status', 30)->default('completed')->index(); // completed|completed_with_errors|failed
            $table->json('error_summary_json')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_import_logs');
    }
};
