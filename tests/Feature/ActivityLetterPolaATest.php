<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterAttachment;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityLetterPolaATest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        Storage::fake('local');
    }

    public function test_incomplete_submission_logs_rejected_incomplete_and_supports_rework_loop(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();

        // Submit only 1 of 3 required documents
        $response = $this->actingAs($siswa1)->post(route('letters.activity.store'), [
            'purpose_title' => 'Lomba Robotika Nasional 2026',
            'event_date' => now()->addDays(14)->toDateString(),
            'destination_party' => 'Panitia Robotika',
            'documents' => [
                'invitation_letter' => UploadedFile::fake()->create('undangan.pdf', 100, 'application/pdf'),
            ],
        ]);

        $letter = LetterRequest::query()->where('purpose_title', 'Lomba Robotika Nasional 2026')->firstOrFail();
        $response->assertRedirect(route('letters.show', $letter));
        $response->assertSessionHas('missing_documents');

        $this->assertSame(LetterRequestStatus::RejectedIncomplete, $letter->status);
        $this->assertDatabaseHas('letter_status_logs', [
            'letter_request_id' => $letter->id,
            'from_status' => LetterRequestStatus::Draft->value,
            'to_status' => LetterRequestStatus::RejectedIncomplete->value,
            'actor_id' => $siswa1->id,
        ]);

        // Attachment stored on private local disk
        $attachment = $letter->attachments()->firstOrFail();
        $this->assertSame('local', $attachment->disk);
        Storage::disk('local')->assertExists($attachment->path);

        // Missing items shown on detail page
        $this->actingAs($siswa1)
            ->get(route('letters.show', $letter))
            ->assertOk()
            ->assertSee('Kartu Pelajar / Bukti Identitas Siswa')
            ->assertSee('Surat Izin Orang Tua / Wali');

        // Rework attempt 1: still missing parent_consent -> remains rejected_incomplete & logs rework
        $this->actingAs($siswa1)->put(route('letters.activity.update', $letter), [
            'purpose_title' => 'Lomba Robotika Nasional 2026',
            'documents' => [
                'student_card' => UploadedFile::fake()->image('kartu_pelajar.jpg'),
            ],
        ])->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertSame(LetterRequestStatus::RejectedIncomplete, $letter->status);
        $this->assertSame(2, $letter->attachments()->count());

        // Rework attempt 2: upload remaining doc -> transitions to submitted
        $this->actingAs($siswa1)->put(route('letters.activity.update', $letter), [
            'purpose_title' => 'Lomba Robotika Nasional 2026',
            'documents' => [
                'parent_consent' => UploadedFile::fake()->create('izin_ortu.pdf', 120, 'application/pdf'),
            ],
        ])->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertSame(LetterRequestStatus::Submitted, $letter->status);
        $this->assertNotNull($letter->submitted_at);
        $this->assertSame(3, $letter->attachments()->count());
        $this->assertDatabaseHas('letter_status_logs', [
            'letter_request_id' => $letter->id,
            'from_status' => LetterRequestStatus::RejectedIncomplete->value,
            'to_status' => LetterRequestStatus::Submitted->value,
        ]);
    }

    public function test_inactive_student_cannot_submit_sksa_kegiatan(): void
    {
        $siswa2 = User::query()->where('email', 'siswa2@demo.local')->firstOrFail();

        $this->actingAs($siswa2)
            ->get(route('letters.activity.create'))
            ->assertOk()
            ->assertSee('Pengajuan Diblokir');

        $this->actingAs($siswa2)->post(route('letters.activity.store'), [
            'purpose_title' => 'Kegiatan Uji Siswa Non-Aktif',
        ])->assertSessionHasErrors('student_id');
    }

    public function test_private_attachment_download_prevents_idor(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $siswa2 = User::query()->where('email', 'siswa2@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();

        $this->actingAs($siswa1)->post(route('letters.activity.store'), [
            'purpose_title' => 'Kegiatan Uji IDOR',
            'documents' => [
                'invitation_letter' => UploadedFile::fake()->create('undangan.pdf', 50, 'application/pdf'),
                'student_card' => UploadedFile::fake()->image('ktp_pelajar.png'),
                'parent_consent' => UploadedFile::fake()->create('izin.pdf', 50, 'application/pdf'),
            ],
        ])->assertRedirect();

        /** @var LetterAttachment $att */
        $att = LetterAttachment::query()->latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($att->path);

        // Guest redirected to login
        auth()->logout();
        $this->get(route('attachments.download', $att))->assertRedirect(route('login'));

        // Another student blocked (403 IDOR protection)
        $this->actingAs($siswa2)->get(route('attachments.download', $att))->assertForbidden();

        // Owner & TU can download with nosniff header
        $this->actingAs($siswa1)
            ->get(route('attachments.download', $att))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($tu)
            ->get(route('attachments.download', $att))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_student_cannot_spoof_another_student_id_on_submission(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $nadia = Student::query()->where('nisn', '0081112234')->firstOrFail();

        $this->actingAs($siswa1)->post(route('letters.activity.store'), [
            'student_id' => $nadia->id,
            'purpose_title' => 'Uji Anti Spoof',
            'documents' => [
                'invitation_letter' => UploadedFile::fake()->create('u.pdf', 10, 'application/pdf'),
                'student_card' => UploadedFile::fake()->image('k.jpg'),
                'parent_consent' => UploadedFile::fake()->create('i.pdf', 10, 'application/pdf'),
            ],
        ])->assertRedirect();

        $letter = LetterRequest::query()->where('purpose_title', 'Uji Anti Spoof')->firstOrFail();
        $this->assertSame($siswa1->student->id, $letter->student_id);
    }

    public function test_full_internal_and_external_state_machine_workflow_with_rbac(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $headmaster = User::query()->where('email', 'kepsek@demo.local')->firstOrFail();

        // 1. Submitted (internal)
        $this->actingAs($siswa1)->post(route('letters.activity.store'), [
            'purpose_title' => 'Seminar Kepemimpinan OSIS',
            'event_date' => now()->addDays(7)->toDateString(),
            'destination_party' => 'Dinas Pendidikan',
            'documents' => [
                'invitation_letter' => UploadedFile::fake()->create('undangan.pdf', 40, 'application/pdf'),
                'student_card' => UploadedFile::fake()->image('kartu.jpg'),
                'parent_consent' => UploadedFile::fake()->create('izin.pdf', 40, 'application/pdf'),
            ],
        ])->assertRedirect();

        $letter = LetterRequest::query()->where('purpose_title', 'Seminar Kepemimpinan OSIS')->firstOrFail();
        $this->assertSame(LetterRequestStatus::Submitted, $letter->status);

        // 2. TU validates (internal)
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'tu_validated',
            'note' => 'Dokumen lengkap.',
        ])->assertRedirect(route('letters.show', $letter));
        $letter->refresh();
        $this->assertSame(LetterRequestStatus::TuValidated, $letter->status);
        $this->assertSame(3, $letter->attachments()->whereNotNull('verified_at')->count());

        // 3. Move to waiting_srikandi_number (external)
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'waiting_srikandi_number',
        ])->assertRedirect(route('letters.show', $letter));
        $letter->refresh();
        $this->assertSame(LetterRequestStatus::WaitingSrikandiNumber, $letter->status);
        $this->assertTrue($letter->status->isExternalSrikandi());

        // Duplicate SRIKANDI number blocked
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'waiting_headmaster_acc',
            'srikandi_number' => 'DEMO/SKSA/2026/001',
        ])->assertSessionHasErrors('srikandi_number');

        // 4. Input unique SRIKANDI number -> waiting_headmaster_acc (internal)
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'waiting_headmaster_acc',
            'srikandi_number' => 'DEMO/SKSA/2026/099',
        ])->assertRedirect(route('letters.show', $letter));
        $letter->refresh();
        $this->assertSame(LetterRequestStatus::WaitingHeadmasterAcc, $letter->status);
        $this->assertSame('DEMO/SKSA/2026/099', $letter->srikandi_number);

        // RBAC: TU cannot approve headmaster step
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'waiting_tte',
        ])->assertForbidden();

        // 5. Headmaster approves -> waiting_tte (external)
        $this->actingAs($headmaster)->post(route('letters.transition', $letter), [
            'target_status' => 'waiting_tte',
        ])->assertRedirect(route('letters.show', $letter));
        $letter->refresh();
        $this->assertSame(LetterRequestStatus::WaitingTte, $letter->status);
        $this->assertTrue($letter->status->isExternalSrikandi());

        // 6. TU confirms TTE -> archived_ready_print (internal + auto archive)
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'archived_ready_print',
        ])->assertRedirect(route('letters.show', $letter));
        $letter->refresh();
        $this->assertSame(LetterRequestStatus::ArchivedReadyPrint, $letter->status);
        $this->assertDatabaseHas('letter_archives', [
            'letter_request_id' => $letter->id,
            'letter_number' => 'DEMO/SKSA/2026/099',
            'nisn' => '0081112233',
        ]);

        // 7. TU records handover -> completed
        $this->actingAs($tu)->post(route('letters.transition', $letter), [
            'target_status' => 'completed',
            'received_by_name' => 'Ahmad Fauzan (Demo)',
        ])->assertRedirect(route('letters.show', $letter));
        $letter->refresh();
        $this->assertSame(LetterRequestStatus::Completed, $letter->status);
        $this->assertNotNull($letter->archive->handed_over_at);
        $this->assertSame('Ahmad Fauzan (Demo)', $letter->archive->received_by_name);

        // Verify timeline & scope filter pages render cleanly
        $this->actingAs($siswa1)->get(route('letters.show', $letter))
            ->assertOk()
            ->assertSee('DEMO/SKSA/2026/099')
            ->assertSee('Eksternal (SRIKANDI)');

        $this->actingAs($tu)->get(route('letters.index', ['scope' => 'external']))
            ->assertOk()
            ->assertSee('SKSA-2026-0004');
    }
}
