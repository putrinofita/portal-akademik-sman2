<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Enums\ServiceType;
use App\Enums\StudentStatus;
use App\Models\LetterArchive;
use App\Models\LetterBatch;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\LetterStatusTransitionService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DemoSeederAndSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_idempotent_and_loads_expected_records(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('users', 7);
        $this->assertDatabaseCount('students', 3);
        $this->assertDatabaseCount('letter_batches', 2);
        $this->assertDatabaseCount('letter_requests', 5);
        $this->assertDatabaseCount('letter_archives', 2);

        $this->assertSame(2, Student::query()->where('status', StudentStatus::Active->value)->count());
        $this->assertSame(1, Student::query()->where('status', StudentStatus::Inactive->value)->count());

        $this->assertDatabaseHas('letter_requests', ['srikandi_number' => 'DEMO/SKSA/2026/001']);
        $this->assertDatabaseHas('letter_requests', ['srikandi_number' => 'DEMO/PKH/2026/001']);
        $this->assertDatabaseHas('letter_requests', ['srikandi_number' => 'DEMO/PIP/2026/001']);

        $waitingAcc = LetterRequest::query()->where('tracking_code', 'SKSA-2026-0002')->firstOrFail();
        $this->assertTrue($waitingAcc->isHeadmasterSlaBreached(48));

        $this->assertFileExists(storage_path('app/demo/students_sample.csv'));
    }

    public function test_srikandi_number_must_be_unique_when_not_null(): void
    {
        $this->seed(DemoDataSeeder::class);
        $student = Student::query()->where('nisn', '0081112233')->firstOrFail();

        // Multiple NULLs are allowed
        LetterRequest::query()->create([
            'tracking_code' => 'SKSA-TEST-NULL-1',
            'service_type' => ServiceType::Activity,
            'student_id' => $student->id,
            'purpose_title' => 'Test Null 1',
            'status' => LetterRequestStatus::Draft,
            'srikandi_number' => null,
        ]);

        LetterRequest::query()->create([
            'tracking_code' => 'SKSA-TEST-NULL-2',
            'service_type' => ServiceType::Activity,
            'student_id' => $student->id,
            'purpose_title' => 'Test Null 2',
            'status' => LetterRequestStatus::Draft,
            'srikandi_number' => null,
        ]);

        // Duplicate non-null must fail
        $this->expectException(QueryException::class);

        LetterRequest::query()->create([
            'tracking_code' => 'SKSA-TEST-DUP',
            'service_type' => ServiceType::Activity,
            'student_id' => $student->id,
            'purpose_title' => 'Duplicate Number Test',
            'status' => LetterRequestStatus::WaitingHeadmasterAcc,
            'srikandi_number' => 'DEMO/SKSA/2026/001',
        ]);
    }

    public function test_transition_service_writes_status_log_and_rejects_invalid_transition(): void
    {
        $this->seed(DemoDataSeeder::class);
        $student = Student::query()->where('nisn', '0081112233')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $service = app(LetterStatusTransitionService::class);

        $request = LetterRequest::query()->create([
            'tracking_code' => 'SKSA-TEST-FLOW',
            'service_type' => ServiceType::Activity,
            'student_id' => $student->id,
            'purpose_title' => 'Uji State Machine',
            'status' => LetterRequestStatus::Draft,
        ]);

        $updated = $service->transition($request, LetterRequestStatus::Submitted, $tu, 'Pengajuan awal');
        $this->assertSame(LetterRequestStatus::Submitted, $updated->status);
        $this->assertNotNull($updated->submitted_at);
        $this->assertDatabaseHas('letter_status_logs', [
            'letter_request_id' => $request->id,
            'from_status' => LetterRequestStatus::Draft->value,
            'to_status' => LetterRequestStatus::Submitted->value,
            'actor_id' => $tu->id,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $service->transition($updated, LetterRequestStatus::Completed, $tu, 'Lompat tidak valid');
    }
}
