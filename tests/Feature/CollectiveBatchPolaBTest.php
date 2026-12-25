<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\LetterRequestStatus;
use App\Enums\StudentStatus;
use App\Models\LetterBatch;
use App\Models\Student;
use App\Models\User;
use App\Services\SpreadsheetReaderService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CollectiveBatchPolaBTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        Storage::fake('local');
    }

    public function test_rbac_for_batch_routes(): void
    {
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $operator = User::query()->where('email', 'operator@demo.local')->firstOrFail();
        $headmaster = User::query()->where('email', 'kepsek@demo.local')->firstOrFail();
        $student = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $batch = LetterBatch::query()->where('batch_code', 'BATCH-PKH-2026-01')->firstOrFail();

        $this->actingAs($tu)->get(route('batches.index'))->assertOk();
        $this->actingAs($tu)->get(route('batches.create'))->assertOk();
        $this->actingAs($tu)->get(route('batches.show', $batch))->assertOk();

        // Operator & headmaster can view, cannot manage/export
        foreach ([$operator, $headmaster] as $viewer) {
            $this->actingAs($viewer)->get(route('batches.index'))->assertOk();
            $this->actingAs($viewer)->get(route('batches.show', $batch))->assertOk();
            $this->actingAs($viewer)->get(route('batches.create'))->assertForbidden();
            $this->actingAs($viewer)->get(route('batches.export', [$batch, 'csv']))->assertForbidden();
            $this->actingAs($viewer)->post(route('batches.srikandi-numbers.store', $batch), ['numbers' => []])->assertForbidden();
        }

        // Student blocked from batches
        $this->actingAs($student)->get(route('batches.index'))->assertForbidden();
    }

    public function test_batch_creation_separates_active_from_inactive_and_graduated(): void
    {
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();

        $graduated = Student::query()->create([
            'nisn' => '0079998877',
            'nik' => '3513000000008877',
            'full_name' => 'Fajar Lulus (Demo)',
            'gender' => 'L',
            'birth_place' => 'Probolinggo',
            'birth_date' => '2007-06-15',
            'rombel' => 'XII-IPS-1',
            'entry_year' => 2022,
            'status' => StudentStatus::Graduated,
        ]);

        $allStudentIds = Student::query()->pluck('id')->all();

        $response = $this->actingAs($tu)->post(route('batches.store'), [
            'service_type' => 'pkh',
            'period_label' => 'Tahap 2 Tahun 2026',
            'deadline_at' => now()->addDays(10)->toDateString(),
            'destination_party' => 'Pendamping PKH Kraksaan',
            'student_ids' => $allStudentIds,
        ]);

        $batch = LetterBatch::query()->where('period_label', 'Tahap 2 Tahun 2026')->firstOrFail();
        $response->assertRedirect(route('batches.show', $batch));
        $this->assertSame(BatchStatus::ReadyExport, $batch->status);

        // 2 active -> tu_validated, 2 blocked (inactive + graduated) -> excluded_inactive
        $this->assertSame(2, $batch->requests()->where('status', LetterRequestStatus::TuValidated->value)->count());
        $excluded = $batch->requests()->where('status', LetterRequestStatus::ExcludedInactive->value)->get();
        $this->assertCount(2, $excluded);

        $gradReq = $excluded->firstWhere('student_id', $graduated->id);
        $this->assertNotNull($gradReq);
        $this->assertDatabaseHas('letter_status_logs', [
            'letter_request_id' => $gradReq->id,
            'to_status' => LetterRequestStatus::ExcludedInactive->value,
        ]);

        $this->actingAs($tu)->get(route('batches.show', $batch))
            ->assertOk()
            ->assertSee('Fajar Lulus (Demo)')
            ->assertSee('excluded_inactive');
    }

    public function test_export_csv_and_xlsx_contain_only_active_items_and_stage_status(): void
    {
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $studentIds = Student::query()->pluck('id')->all(); // 2 active + 1 inactive

        $this->actingAs($tu)->post(route('batches.store'), [
            'service_type' => 'pip',
            'period_label' => 'PIP Ekspor Uji 2026',
            'student_ids' => $studentIds,
        ])->assertRedirect();

        $batch = LetterBatch::query()->where('period_label', 'PIP Ekspor Uji 2026')->firstOrFail();

        // Export CSV
        $csvResponse = $this->actingAs($tu)->get(route('batches.export', [$batch, 'csv']));
        $csvResponse->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $batch->refresh();
        $this->assertSame(BatchStatus::ExportedForSrikandi, $batch->status);
        $this->assertNotNull($batch->export_path);
        Storage::disk('local')->assertExists($batch->export_path);

        $csvContent = Storage::disk('local')->get($batch->export_path);
        $this->assertStringContainsString('0081112233', $csvContent);
        $this->assertStringContainsString('0081112234', $csvContent);
        $this->assertStringNotContainsString('0081112235', $csvContent); // inactive excluded!

        // Active items transitioned to waiting_srikandi_number
        $this->assertSame(
            2,
            $batch->requests()->where('status', LetterRequestStatus::WaitingSrikandiNumber->value)->count(),
        );

        // Export XLSX and round-trip read via SpreadsheetReaderService
        $xlsxResponse = $this->actingAs($tu)->get(route('batches.export', [$batch, 'xlsx']));
        $xlsxResponse->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $batch->refresh();
        $this->assertStringEndsWith('.xlsx', $batch->export_path);
        Storage::disk('local')->assertExists($batch->export_path);

        $parsed = app(SpreadsheetReaderService::class)->read(Storage::disk('local')->path($batch->export_path), 'xlsx');
        $this->assertSame('xlsx', $parsed['source_type']);
        $this->assertCount(2, $parsed['rows']);
        $nisns = array_column(array_column($parsed['rows'], 'data'), 'nisn');
        $this->assertContains('0081112233', $nisns);
        $this->assertContains('0081112234', $nisns);
        $this->assertNotContains('0081112235', $nisns);
    }

    public function test_record_srikandi_numbers_enforces_uniqueness_atomically(): void
    {
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $activeIds = Student::query()->active()->pluck('id')->all();

        $this->actingAs($tu)->post(route('batches.store'), [
            'service_type' => 'pkh',
            'period_label' => 'PKH Nomor Uji 2026',
            'student_ids' => $activeIds,
        ])->assertRedirect();

        $batch = LetterBatch::query()->where('period_label', 'PKH Nomor Uji 2026')->firstOrFail();
        $requests = $batch->requests()->get();
        $r1 = $requests[0];
        $r2 = $requests[1];

        // 1. In-batch duplicate -> rejected, zero partial writes
        $this->actingAs($tu)->post(route('batches.srikandi-numbers.store', $batch), [
            'numbers' => [
                $r1->id => 'DEMO/PKH/2026/100',
                $r2->id => 'DEMO/PKH/2026/100',
            ],
        ])->assertSessionHasErrors("numbers.{$r2->id}");

        $this->assertNull($r1->fresh()->srikandi_number);
        $this->assertNull($r2->fresh()->srikandi_number);

        // 2. Duplicate against existing DB record -> rejected, zero partial writes
        $this->actingAs($tu)->post(route('batches.srikandi-numbers.store', $batch), [
            'numbers' => [
                $r1->id => 'DEMO/PKH/2026/101',
                $r2->id => 'DEMO/PKH/2026/001', // already seeded!
            ],
        ])->assertSessionHasErrors("numbers.{$r2->id}");

        $this->assertNull($r1->fresh()->srikandi_number);
        $this->assertNull($r2->fresh()->srikandi_number);

        // 3. Valid unique numbers -> committed atomically, moved to waiting_headmaster_acc
        $this->actingAs($tu)->post(route('batches.srikandi-numbers.store', $batch), [
            'numbers' => [
                $r1->id => 'DEMO/PKH/2026/101',
                $r2->id => 'DEMO/PKH/2026/102',
            ],
        ])->assertRedirect(route('batches.show', $batch));

        $r1->refresh();
        $r2->refresh();
        $batch->refresh();

        $this->assertSame('DEMO/PKH/2026/101', $r1->srikandi_number);
        $this->assertSame('DEMO/PKH/2026/102', $r2->srikandi_number);
        $this->assertSame(LetterRequestStatus::WaitingHeadmasterAcc, $r1->status);
        $this->assertSame(LetterRequestStatus::WaitingHeadmasterAcc, $r2->status);
        $this->assertSame(BatchStatus::InProgress, $batch->status);
    }
}
