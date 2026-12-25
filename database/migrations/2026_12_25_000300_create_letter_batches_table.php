<?php

use App\Enums\BatchStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->string('service_type', 20)->index(); // pkh|pip
            $table->string('period_label', 120);
            $table->timestamp('deadline_at')->nullable();
            $table->string('export_path')->nullable();
            $table->string('status', 30)->default(BatchStatus::Draft->value)->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_batches');
    }
};
