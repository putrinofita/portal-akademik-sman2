<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterAttachment;
use App\Models\LetterBatch;
use App\Models\LetterRequest;
use App\Models\SklRecord;
use App\Models\Student;
use App\Models\User;
use App\Services\CollectiveBatchService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SklFoundationAndCoreAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        Storage::fake('local');
    }

    public function test_skl_foundation_draft_census_mismatch_dkn_and_anti_duplicate_number(): void
    {
        $curriculum = User::query()->where('email', 'kurikulum@demo.local')->firstOrFail();
        $studentA = Student::query()->where('nisn', '0081112233')->firstOrFail();
        $studentB = Student::query()->where('nisn', '0081112234')->firstOrFail();

        $this->actingAs($curriculum)->get(route('skl.index'))
            ->assertOk()
            ->assertSee('Fase Lanjutan / Draft');

        // 1. Mismatch flagged -> not print ready even with complete census & DKN
        $this->actingAs($curriculum)->post(route('skl.upsert', $studentA), [
            'school_year' => '2025/2026',
            'has_kk' => 1,
            'has_ktp_parent' => 1,
            'has_diploma_smp' => 1,
            'has_rapor' => 1,
            'mismatch_sources' => ['kk', 'ijazah'],
            'mismatch_note' => 'Ejaan nama berbeda pada KK dan Ijazah SMP.',
            'dkn_average' => 89.45,
            'proposed_skl_number' => 'DEMO/SKL/2026/001',
        ])->assertRedirect(route('skl.index'));

        $recA = SklRecord::query()->where('student_id', $studentA->id)->firstOrFail();
        $this->assertSame('complete', $recA->census_status);
        $this->assertTrue($recA->has_identity_mismatch);
        $this->assertSame(['kk', 'ijazah'], $recA->mismatch_sources_json);
        $this->assertFalse($recA->is_print_ready);
        $this->assertNotNull($recA->number_checked_at);

        // 2. Duplicate number against existing SKL draft blocked
        $this->actingAs($curriculum)->post(route('skl.upsert', $studentB), [
            'school_year' => '2025/2026',
            'proposed_skl_number' => 'DEMO/SKL/2026/001',
        ])->assertSessionHasErrors('proposed_skl_number');

        // 3. Duplicate number against existing archive/SKSA blocked
        $this->actingAs($curriculum)->post(route('skl.upsert', $studentB), [
            'school_year' => '2025/2026',
            'proposed_skl_number' => 'DEMO/SKSA/2026/001',
        ])->assertSessionHasErrors('proposed_skl_number');

        // 4. Clean complete record with unique number -> print ready
        $this->actingAs($curriculum)->post(route('skl.upsert', $studentB), [
            'school_year' => '2025/2026',
            'has_kk' => 1,
            'has_ktp_parent' => 1,
            'has_diploma_smp' => 1,
            'has_rapor' => 1,
            'dkn_average' => 91.20,
            'proposed_skl_number' => 'DEMO/SKL/2026/002',
        ])->assertRedirect(route('skl.index'));

        $recB = SklRecord::query()->where('student_id', $studentB->id)->firstOrFail();
        $this->assertTrue($recB->is_print_ready);
    }

    public function test_core_audit_invariants_end_to_end(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $siswa2 = User::query()->where('email', 'siswa2@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $headmaster = User::query()->where('email', 'kepsek@demo.local')->firstOrFail();

        // A. Incomplete documents rejected & logged
        $this->actingAs($siswa1)->post(route('letters.activity.store'), [
            'purpose_title' => 'Audit Berkas Kurang',
            'documents' => [
                'invitation_letter' => UploadedFile::fake()->create('undangan.pdf', 30, 'application/pdf'),
            ],
        ])->assertRedirect();

        $incomplete = LetterRequest::query()->where('purpose_title', 'Audit Berkas Kurang')->firstOrFail();
        $this->assertSame(LetterRequestStatus::RejectedIncomplete, $incomplete->status);
        $this->assertDatabaseHas('letter_status_logs', [
            'letter_request_id' => $incomplete->id,
            'to_status' => LetterRequestStatus::RejectedIncomplete->value,
        ]);

        // B. Cross-student IDOR blocked on private attachment download
        $attachment = LetterAttachment::query()->where('letter_request_id', $incomplete->id)->firstOrFail();
        $this->actingAs($siswa2)->get(route('attachments.download', $attachment))->assertForbidden();

        // C. Inactive student excluded from PKH batch
        $allIds = Student::query()->pluck('id')->all();
        $this->actingAs($tu)->post(route('batches.store'), [
            'service_type' => 'pkh',
            'period_label' => 'Audit Batch 2026',
            'student_ids' => $allIds,
        ])->assertRedirect();

        $batch = LetterBatch::query()->where('period_label', 'Audit Batch 2026')->firstOrFail();
        $inactiveStudent = Student::query()->where('nisn', '0081112235')->firstOrFail();
        $this->assertDatabaseHas('letter_requests', [
            'batch_id' => $batch->id,
            'student_id' => $inactiveStudent->id,
            'status' => LetterRequestStatus::ExcludedInactive->value,
        ]);

        // D. Duplicate letter number blocked (and bulk lookup avoids N+1 queries)
        $eligible = $batch->requests()->where('status', LetterRequestStatus::TuValidated->value)->get();
        $numbers = [
            $eligible[0]->id => 'DEMO/PKH/2026/901',
            $eligible[1]->id => 'DEMO/PKH/2026/902',
        ];

        DB::flushQueryLog();
        DB::enableQueryLog();
        app(CollectiveBatchService::class)->recordSrikandiNumbers($batch, $numbers, $tu);
        $selectConflictQueries = collect(DB::getQueryLog())
            ->filter(fn (array $q) => str_starts_with(strtolower(ltrim($q['query'])), 'select')
                && str_contains($q['query'], 'srikandi_number'))
            ->count();
        DB::disableQueryLog();

        // Must be a single bulk conflict lookup, NOT 1 query per item
        $this->assertSame(1, $selectConflictQueries);

        $this->actingAs($tu)->post(route('batches.srikandi-numbers.store', $batch), [
            'numbers' => [
                $eligible[0]->id => 'DEMO/PKH/2026/001',
            ],
        ])->assertSessionHasErrors("numbers.{$eligible[0]->id}");

        // E. Cross-role access blocked
        $this->actingAs($siswa1)->get(route('skl.index'))->assertForbidden();
        $this->actingAs($siswa1)->get(route('batches.index'))->assertForbidden();
        $this->actingAs($siswa1)->get(route('archives.index'))->assertForbidden();
        $this->actingAs($siswa1)->get(route('headmaster.dashboard'))->assertForbidden();
        $this->actingAs($siswa1)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($headmaster)->get(route('skl.index'))->assertForbidden();
    }
}
