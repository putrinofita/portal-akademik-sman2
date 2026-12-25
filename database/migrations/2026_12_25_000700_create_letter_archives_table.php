<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->unique()->constrained('letter_requests')->cascadeOnDelete();
            $table->string('letter_number', 100)->unique();
            $table->string('service_type', 20)->index();
            $table->string('nisn', 20)->index();
            $table->string('activity_name')->nullable();
            $table->string('archive_pdf_path')->nullable();
            $table->string('received_by_name')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_archives');
    }
};
