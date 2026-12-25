<?php

use App\Enums\StudentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nisn', 20)->unique();
            $table->string('nik', 20)->unique();
            $table->string('full_name');
            $table->string('gender', 1);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('rombel', 50)->index();
            $table->unsignedSmallInteger('entry_year')->index();
            $table->string('student_number', 30)->nullable()->index();
            $table->string('status', 20)->default(StudentStatus::Active->value)->index();
            $table->json('parent_meta_json')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
