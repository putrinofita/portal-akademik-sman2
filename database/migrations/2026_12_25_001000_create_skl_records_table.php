<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skl_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
            $table->string('school_year', 20)->default('2025/2026')->index();

            // Sensus berkas
            $table->boolean('has_kk')->default(false);
            $table->boolean('has_ktp_parent')->default(false);
            $table->boolean('has_diploma_smp')->default(false);
            $table->boolean('has_rapor')->default(false);
            $table->string('census_status', 20)->default('pending')->index(); // pending|incomplete|complete

            // Penanda ketidaksesuaian identitas (KK/KTP/Ijazah/Dapodik)
            $table->boolean('has_identity_mismatch')->default(false)->index();
            $table->json('mismatch_sources_json')->nullable();
            $table->text('mismatch_note')->nullable();

            // Rekap DKN (Daftar Kumpulan Nilai)
            $table->decimal('dkn_average', 5, 2)->nullable();
            $table->string('dkn_status', 20)->default('draft'); // draft|verified

            // Log anti-nomor-ganda sebelum cetak
            $table->string('proposed_skl_number', 100)->nullable()->unique();
            $table->timestamp('number_checked_at')->nullable();
            $table->foreignId('number_checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_print_ready')->default(false)->index();

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skl_records');
    }
};
