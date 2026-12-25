<?php

use App\Enums\LetterRequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_code', 40)->unique();
            $table->string('service_type', 20)->index(); // activity|pkh|pip|skl
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('letter_batches')->nullOnDelete();
            $table->string('purpose_title');
            $table->date('event_date')->nullable();
            $table->string('destination_party')->nullable();
            $table->string('status', 40)->default(LetterRequestStatus::Draft->value)->index();
            $table->string('srikandi_number', 100)->nullable()->unique();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('tu_validated_at')->nullable();
            $table->timestamp('srikandi_requested_at')->nullable();
            $table->timestamp('headmaster_approved_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'service_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_requests');
    }
};
