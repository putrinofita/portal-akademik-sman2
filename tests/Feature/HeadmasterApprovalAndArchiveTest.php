<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Enums\ServiceType;
use App\Models\LetterArchive;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\User;
use App\Notifications\HeadmasterSlaReminderNotification;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeadmasterApprovalAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        Storage::fake('local');
    }

    public function test_headmaster_batch_approval_transitions_with_audit_note_and_enforces_rbac(): void
    {
        $headmaster = User::query()->where('email', 'kepsek@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $student = Student::query()->where('nisn', '0081112233')->firstOrFail();

        $overdue = LetterRequest::query()->where('tracking_code', 'SKSA-2026-0002')->firstOrFail();
        $fresh = LetterRequest::query()->create([
            'tracking_code' => 'SKSA-ACC-TEST',
            'service_type' => ServiceType::Activity,
            'student_id' => $student->id,
            'purpose_title' => 'Uji Batch Approval',
            'status' => LetterRequestStatus::WaitingHeadmasterAcc,
            'srikandi_number' => 'DEMO/SKSA/2026/555',
            'srikandi_requested_at' => now()->subHours(4),
        ]);
        $notReady = LetterRequest::query()->where('tracking_code', 'SKSA-2026-0004')->firstOrFail(); // waiting_srikandi_number

        // Non-headmaster blocked from batch approve
        $this->actingAs($tu)->post(route('headmaster.batch-approve'), [
            'request_ids' => [$overdue->id],
        ])->assertForbidden();
        $this->actingAs($studentUser)->get(route('headmaster.dashboard'))->assertForbidden();

        // Dashboard displays both items & SLA indicator
        $this->actingAs($headmaster)->get(route('headmaster.dashboard'))
            ->assertOk()
            ->assertSee('SKSA-2026-0002')
            ->assertSee('SKSA-ACC-TEST')
            ->assertSee('Eskalasi');

        // Batch approve includes 2 eligible + 1 non-eligible (skipped)
        $this->actingAs($headmaster)->post(route('headmaster.batch-approve'), [
            'request_ids' => [$overdue->id, $fresh->id, $notReady->id],
            'note' => 'ACC rapat pagi pimpinan.',
        ])->assertRedirect(route('headmaster.dashboard'));

        $this->assertSame(LetterRequestStatus::WaitingTte, $overdue->fresh()->status);
        $this->assertSame(LetterRequestStatus::WaitingTte, $fresh->fresh()->status);
        $this->assertNotNull($overdue->fresh()->headmaster_approved_at);
        $this->assertSame(LetterRequestStatus::WaitingSrikandiNumber, $notReady->fresh()->status);

        $this->assertDatabaseHas('letter_status_logs', [
            'letter_request_id' => $overdue->id,
            'from_status' => LetterRequestStatus::WaitingHeadmasterAcc->value,
            'to_status' => LetterRequestStatus::WaitingTte->value,
            'actor_id' => $headmaster->id,
            'note' => 'ACC rapat pagi pimpinan.',
        ]);
    }

    public function test_sla_reminder_command_sends_database_notifications_without_duplicates_and_is_scheduled(): void
    {
        $headmaster = User::query()->where('email', 'kepsek@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();

        // Verify scheduler registration
        $events = collect(app(Schedule::class)->events());
        $this->assertTrue(
            $events->contains(fn ($event) => str_contains((string) $event->command, 'portal:check-headmaster-sla')),
            'Command portal:check-headmaster-sla harus terdaftar di Laravel Scheduler.',
        );

        // First run sends notifications to active headmaster & TU
        $this->artisan('portal:check-headmaster-sla')->assertSuccessful();
        $this->assertSame(1, $headmaster->unreadNotifications()->count());
        $this->assertSame(1, $tu->unreadNotifications()->count());

        $notif = $headmaster->unreadNotifications()->firstOrFail();
        $this->assertSame(HeadmasterSlaReminderNotification::class, $notif->type);
        $this->assertSame(['SKSA-2026-0002'], $notif->data['tracking_codes']);

        // Immediate rerun skips duplicate unread notification
        $this->artisan('portal:check-headmaster-sla')->assertSuccessful();
        $this->assertSame(1, $headmaster->unreadNotifications()->count());

        // Headmaster sees reminder banner and marks it read
        $this->actingAs($headmaster)->get(route('headmaster.dashboard'))
            ->assertOk()
            ->assertSee('SKSA-2026-0002')
            ->assertSee('Tandai Sudah Dibaca');

        $this->actingAs($headmaster)->post(route('headmaster.reminders.read'))
            ->assertRedirect(route('headmaster.dashboard'));
        $this->assertSame(0, $headmaster->fresh()->unreadNotifications()->count());
    }

    public function test_archive_index_print_handover_and_private_pdf_download(): void
    {
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $archive = LetterArchive::query()->where('letter_number', 'DEMO/PIP/2026/001')->firstOrFail();

        // Student blocked from staff archive management
        $this->actingAs($studentUser)->get(route('archives.index'))->assertForbidden();
        $this->actingAs($studentUser)->get(route('archives.print', $archive))->assertForbidden();

        // Index & print view
        $this->actingAs($tu)->get(route('archives.index', ['q' => 'DEMO/PIP/2026/001']))
            ->assertOk()
            ->assertSee('DEMO/PIP/2026/001');

        $this->actingAs($tu)->get(route('archives.print', $archive))
            ->assertOk()
            ->assertSee('DEMO/PIP/2026/001')
            ->assertSee('MODE DEMO / DATA SIMULASI')
            ->assertSee('Tanda Terima Serah Terima Hard File');

        // Record handover + upload private scanned PDF
        $pdf = UploadedFile::fake()->create('arsip_pip_001.pdf', 80, 'application/pdf');
        $this->actingAs($tu)->post(route('archives.handover', $archive), [
            'received_by_name' => 'Budi Santoso (Wali)',
            'handed_over_at' => '2026-12-25 10:30:00',
            'archive_pdf' => $pdf,
        ])->assertRedirect(route('archives.show', $archive));

        $archive->refresh();
        $this->assertSame('Budi Santoso (Wali)', $archive->received_by_name);
        $this->assertNotNull($archive->handed_over_at);
        $this->assertNotNull($archive->archive_pdf_path);
        Storage::disk('local')->assertExists($archive->archive_pdf_path);
        $this->assertSame(LetterRequestStatus::Completed, $archive->letterRequest->fresh()->status);

        // Private PDF download succeeds for TU with nosniff and blocks student
        $this->actingAs($tu)->get(route('archives.pdf', $archive))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($studentUser)->get(route('archives.pdf', $archive))->assertForbidden();
    }
}
