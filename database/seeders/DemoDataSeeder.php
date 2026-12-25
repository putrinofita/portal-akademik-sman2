<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\LetterRequestStatus;
use App\Enums\ServiceType;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\LetterArchive;
use App\Models\LetterBatch;
use App\Models\LetterRequest;
use App\Models\LetterStatusLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoDataSeeder dilewati pada environment production.');

            return;
        }

        $demoPassword = (string) config('portal.demo_user_password', 'password');

        DB::transaction(function () use ($demoPassword): void {
            $users = $this->seedUsers($demoPassword);
            $students = $this->seedStudentsFromCsv($users);
            $batches = $this->seedBatches($users['tu']);
            $this->seedLetterRequestsAndArchives($users, $students, $batches);
        });
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(string $demoPassword): array
    {
        $definitions = [
            'admin' => ['name' => 'Administrator (Demo)', 'email' => 'admin@demo.local', 'role' => UserRole::Admin],
            'tu' => ['name' => 'Petugas TU (Demo)', 'email' => 'tu@demo.local', 'role' => UserRole::Tu],
            'operator' => ['name' => 'Operator Sekolah (Demo)', 'email' => 'operator@demo.local', 'role' => UserRole::Operator],
            'headmaster' => ['name' => 'Kepala Sekolah (Demo)', 'email' => 'kepsek@demo.local', 'role' => UserRole::Headmaster],
            'curriculum' => ['name' => 'Wakasek Kurikulum (Demo)', 'email' => 'kurikulum@demo.local', 'role' => UserRole::Curriculum],
            'siswa1' => ['name' => 'Ahmad Fauzan (Demo)', 'email' => 'siswa1@demo.local', 'role' => UserRole::Student],
            'siswa2' => ['name' => 'Rizky Pratama (Demo)', 'email' => 'siswa2@demo.local', 'role' => UserRole::Student],
        ];

        $users = [];

        foreach ($definitions as $key => $data) {
            $users[$key] = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($demoPassword),
                    'role' => $data['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, Student>
     */
    private function seedStudentsFromCsv(array $users): array
    {
        $csvPath = storage_path('app/demo/students_sample.csv');
        $rows = $this->readCsvRows($csvPath);

        $userMapByNisn = [
            '0081112233' => $users['siswa1']->id, // active
            '0081112235' => $users['siswa2']->id, // inactive
        ];

        $studentNumberMap = [
            '0081112233' => '24001',
            '0081112234' => '24002',
            '0081112235' => '23015',
        ];

        $students = [];

        foreach ($rows as $row) {
            $nisn = trim($row['nisn']);
            $students[$nisn] = Student::query()->updateOrCreate(
                ['nisn' => $nisn],
                [
                    'user_id' => $userMapByNisn[$nisn] ?? null,
                    'nik' => trim($row['nik']),
                    'full_name' => trim($row['full_name']),
                    'gender' => trim($row['gender']),
                    'birth_place' => trim($row['birth_place']),
                    'birth_date' => trim($row['birth_date']),
                    'rombel' => trim($row['rombel']),
                    'entry_year' => (int) trim($row['entry_year']),
                    'student_number' => $studentNumberMap[$nisn] ?? null,
                    'status' => StudentStatus::from(trim($row['status'])),
                    'parent_meta_json' => [
                        'father_name' => trim($row['father_name']),
                        'mother_name' => trim($row['mother_name']),
                    ],
                    'imported_at' => now(),
                ],
            );
        }

        return $students;
    }

    /**
     * @return array<string, LetterBatch>
     */
    private function seedBatches(User $tuUser): array
    {
        return [
            'pkh' => LetterBatch::query()->updateOrCreate(
                ['batch_code' => 'BATCH-PKH-2026-01'],
                [
                    'service_type' => ServiceType::Pkh,
                    'period_label' => 'Tahap 1 Tahun 2026 (Demo)',
                    'deadline_at' => now()->addDays(7),
                    'export_path' => null,
                    'status' => BatchStatus::ExportedForSrikandi,
                    'created_by' => $tuUser->id,
                ],
            ),
            'pip' => LetterBatch::query()->updateOrCreate(
                ['batch_code' => 'BATCH-PIP-2026-01'],
                [
                    'service_type' => ServiceType::Pip,
                    'period_label' => 'Semester Genap 2025/2026 (Demo)',
                    'deadline_at' => now()->addDays(14),
                    'export_path' => null,
                    'status' => BatchStatus::ReadyExport,
                    'created_by' => $tuUser->id,
                ],
            ),
        ];
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Student>  $students
     * @param  array<string, LetterBatch>  $batches
     */
    private function seedLetterRequestsAndArchives(array $users, array $students, array $batches): void
    {
        $now = now();

        // 1. Pola A - SKSA Kegiatan selesai & terarsip lengkap
        $reqActivity = LetterRequest::query()->updateOrCreate(
            ['tracking_code' => 'SKSA-2026-0001'],
            [
                'service_type' => ServiceType::Activity,
                'student_id' => $students['0081112233']->id,
                'batch_id' => null,
                'purpose_title' => 'Keikutsertaan Olimpiade Sains Kabupaten 2026',
                'event_date' => $now->copy()->addDays(10)->toDateString(),
                'destination_party' => 'Panitia OSN Kabupaten Probolinggo',
                'status' => LetterRequestStatus::Completed,
                'srikandi_number' => 'DEMO/SKSA/2026/001',
                'submitted_at' => $now->copy()->subDays(5),
                'tu_validated_at' => $now->copy()->subDays(4)->subHours(20),
                'srikandi_requested_at' => $now->copy()->subDays(4),
                'headmaster_approved_at' => $now->copy()->subDays(3),
                'archived_at' => $now->copy()->subDays(2),
                'completed_at' => $now->copy()->subDay(),
            ],
        );

        LetterArchive::query()->updateOrCreate(
            ['letter_request_id' => $reqActivity->id],
            [
                'letter_number' => 'DEMO/SKSA/2026/001',
                'service_type' => ServiceType::Activity,
                'nisn' => $students['0081112233']->nisn,
                'activity_name' => $reqActivity->purpose_title,
                'archive_pdf_path' => null,
                'received_by_name' => 'Ahmad Fauzan (Demo)',
                'handed_over_at' => $now->copy()->subDay(),
            ],
        );

        $this->seedLogsIfEmpty($reqActivity, [
            [null, LetterRequestStatus::Draft, $users['siswa1'], 'Draf pengajuan dibuat siswa.', $now->copy()->subDays(5)->subMinutes(30)],
            [LetterRequestStatus::Draft, LetterRequestStatus::Submitted, $users['siswa1'], 'Pengajuan dikirim lengkap dengan dokumen syarat.', $now->copy()->subDays(5)],
            [LetterRequestStatus::Submitted, LetterRequestStatus::TuValidated, $users['tu'], 'Berkas diverifikasi lengkap oleh TU.', $now->copy()->subDays(4)->subHours(20)],
            [LetterRequestStatus::TuValidated, LetterRequestStatus::WaitingSrikandiNumber, $users['tu'], 'Diajukan penomoran manual di SRIKANDI (eksternal).', $now->copy()->subDays(4)],
            [LetterRequestStatus::WaitingSrikandiNumber, LetterRequestStatus::WaitingHeadmasterAcc, $users['tu'], 'Nomor uji DEMO/SKSA/2026/001 diinput balik ke sistem.', $now->copy()->subDays(3)->subHours(12)],
            [LetterRequestStatus::WaitingHeadmasterAcc, LetterRequestStatus::WaitingTte, $users['headmaster'], 'Disetujui Kepala Sekolah, menunggu TTE SRIKANDI.', $now->copy()->subDays(3)],
            [LetterRequestStatus::WaitingTte, LetterRequestStatus::ArchivedReadyPrint, $users['tu'], 'TTE selesai (eksternal), siap cetak dan serah terima.', $now->copy()->subDays(2)],
            [LetterRequestStatus::ArchivedReadyPrint, LetterRequestStatus::Completed, $users['tu'], 'Hard file diserahkan kepada siswa.', $now->copy()->subDay()],
        ]);

        // 2. Pola B - PKH menunggu ACC Kepala Sekolah (> 48 jam untuk uji reminder SLA)
        $reqPkh = LetterRequest::query()->updateOrCreate(
            ['tracking_code' => 'SKSA-2026-0002'],
            [
                'service_type' => ServiceType::Pkh,
                'student_id' => $students['0081112234']->id,
                'batch_id' => $batches['pkh']->id,
                'purpose_title' => 'Verifikasi Siswa Aktif Penerima PKH Tahap 1',
                'event_date' => null,
                'destination_party' => 'Pendamping PKH Kecamatan Kraksaan',
                'status' => LetterRequestStatus::WaitingHeadmasterAcc,
                'srikandi_number' => 'DEMO/PKH/2026/001',
                'submitted_at' => $now->copy()->subHours(72),
                'tu_validated_at' => $now->copy()->subHours(64),
                'srikandi_requested_at' => $now->copy()->subHours(52),
                'headmaster_approved_at' => null,
                'archived_at' => null,
                'completed_at' => null,
            ],
        );

        $this->seedLogsIfEmpty($reqPkh, [
            [null, LetterRequestStatus::Draft, $users['tu'], 'Dimasukkan ke batch BATCH-PKH-2026-01.', $now->copy()->subHours(74)],
            [LetterRequestStatus::Draft, LetterRequestStatus::Submitted, $users['tu'], 'Daftar kolektif PKH diajukan.', $now->copy()->subHours(72)],
            [LetterRequestStatus::Submitted, LetterRequestStatus::TuValidated, $users['tu'], 'Status siswa terverifikasi aktif.', $now->copy()->subHours(64)],
            [LetterRequestStatus::TuValidated, LetterRequestStatus::WaitingSrikandiNumber, $users['tu'], 'Daftar CSV diekspor untuk penomoran manual SRIKANDI.', $now->copy()->subHours(56)],
            [LetterRequestStatus::WaitingSrikandiNumber, LetterRequestStatus::WaitingHeadmasterAcc, $users['tu'], 'Nomor uji DEMO/PKH/2026/001 diinput, menunggu ACC Kepala Sekolah (> 48 jam).', $now->copy()->subHours(52)],
        ]);

        // 3. Pola B - PIP sudah diarsipkan & siap cetak
        $reqPip = LetterRequest::query()->updateOrCreate(
            ['tracking_code' => 'SKSA-2026-0003'],
            [
                'service_type' => ServiceType::Pip,
                'student_id' => $students['0081112233']->id,
                'batch_id' => $batches['pip']->id,
                'purpose_title' => 'Pengajuan Pencairan PIP Semester Genap',
                'event_date' => null,
                'destination_party' => 'Bank Penyalur PIP (Demo)',
                'status' => LetterRequestStatus::ArchivedReadyPrint,
                'srikandi_number' => 'DEMO/PIP/2026/001',
                'submitted_at' => $now->copy()->subDays(4),
                'tu_validated_at' => $now->copy()->subDays(3),
                'srikandi_requested_at' => $now->copy()->subDays(2),
                'headmaster_approved_at' => $now->copy()->subDay(),
                'archived_at' => $now->copy()->subHours(6),
                'completed_at' => null,
            ],
        );

        LetterArchive::query()->updateOrCreate(
            ['letter_request_id' => $reqPip->id],
            [
                'letter_number' => 'DEMO/PIP/2026/001',
                'service_type' => ServiceType::Pip,
                'nisn' => $students['0081112233']->nisn,
                'activity_name' => $reqPip->purpose_title,
                'archive_pdf_path' => null,
                'received_by_name' => null,
                'handed_over_at' => null,
            ],
        );

        $this->seedLogsIfEmpty($reqPip, [
            [null, LetterRequestStatus::Draft, $users['tu'], 'Dimasukkan ke batch BATCH-PIP-2026-01.', $now->copy()->subDays(4)->subHour()],
            [LetterRequestStatus::Draft, LetterRequestStatus::Submitted, $users['tu'], 'Daftar kolektif PIP diajukan.', $now->copy()->subDays(4)],
            [LetterRequestStatus::Submitted, LetterRequestStatus::TuValidated, $users['tu'], 'Status siswa terverifikasi aktif.', $now->copy()->subDays(3)],
            [LetterRequestStatus::TuValidated, LetterRequestStatus::WaitingSrikandiNumber, $users['tu'], 'Menunggu penomoran eksternal SRIKANDI.', $now->copy()->subDays(2)],
            [LetterRequestStatus::WaitingSrikandiNumber, LetterRequestStatus::WaitingHeadmasterAcc, $users['tu'], 'Nomor uji DEMO/PIP/2026/001 dicatat.', $now->copy()->subDays(1)->subHours(12)],
            [LetterRequestStatus::WaitingHeadmasterAcc, LetterRequestStatus::WaitingTte, $users['headmaster'], 'Disetujui Kepala Sekolah.', $now->copy()->subDay()],
            [LetterRequestStatus::WaitingTte, LetterRequestStatus::ArchivedReadyPrint, $users['tu'], 'Arsip dibuat dan dokumen siap dicetak.', $now->copy()->subHours(6)],
        ]);

        // 4. Pola A - Menunggu penomoran SRIKANDI (eksternal, belum ada nomor)
        $reqWaitingSrikandi = LetterRequest::query()->updateOrCreate(
            ['tracking_code' => 'SKSA-2026-0004'],
            [
                'service_type' => ServiceType::Activity,
                'student_id' => $students['0081112233']->id,
                'batch_id' => null,
                'purpose_title' => 'Delegasi Lomba Debat Bahasa Indonesia',
                'event_date' => $now->copy()->addDays(21)->toDateString(),
                'destination_party' => 'Cabang Dinas Pendidikan Wilayah Probolinggo',
                'status' => LetterRequestStatus::WaitingSrikandiNumber,
                'srikandi_number' => null,
                'submitted_at' => $now->copy()->subHours(18),
                'tu_validated_at' => $now->copy()->subHours(10),
                'srikandi_requested_at' => $now->copy()->subHours(6),
            ],
        );

        $this->seedLogsIfEmpty($reqWaitingSrikandi, [
            [null, LetterRequestStatus::Submitted, $users['siswa1'], 'Pengajuan dikirim lengkap.', $now->copy()->subHours(18)],
            [LetterRequestStatus::Submitted, LetterRequestStatus::TuValidated, $users['tu'], 'Dokumen syarat disetujui TU.', $now->copy()->subHours(10)],
            [LetterRequestStatus::TuValidated, LetterRequestStatus::WaitingSrikandiNumber, $users['tu'], 'Sedang diproses penomoran manual di SRIKANDI.', $now->copy()->subHours(6)],
        ]);

        // 5. Exception flow - siswa tidak aktif dikecualikan
        $reqExcluded = LetterRequest::query()->updateOrCreate(
            ['tracking_code' => 'SKSA-2026-0005'],
            [
                'service_type' => ServiceType::Pkh,
                'student_id' => $students['0081112235']->id,
                'batch_id' => $batches['pkh']->id,
                'purpose_title' => 'Usulan Verifikasi PKH Tahap 1',
                'event_date' => null,
                'destination_party' => 'Pendamping PKH Kecamatan Kraksaan',
                'status' => LetterRequestStatus::ExcludedInactive,
                'srikandi_number' => null,
                'submitted_at' => $now->copy()->subDays(2),
            ],
        );

        $this->seedLogsIfEmpty($reqExcluded, [
            [null, LetterRequestStatus::Draft, $users['operator'], 'Terdeteksi pada data usulan awal.', $now->copy()->subDays(2)->subHour()],
            [LetterRequestStatus::Draft, LetterRequestStatus::ExcludedInactive, $users['tu'], 'Dikecualikan otomatis: status siswa pada master data adalah tidak aktif (inactive).', $now->copy()->subDays(2)],
        ]);
    }

    /**
     * @param  list<array{0: LetterRequestStatus|null, 1: LetterRequestStatus, 2: User, 3: string, 4: \Illuminate\Support\Carbon}>  $entries
     */
    private function seedLogsIfEmpty(LetterRequest $request, array $entries): void
    {
        if ($request->statusLogs()->exists()) {
            return;
        }

        foreach ($entries as [$from, $to, $actor, $note, $createdAt]) {
            LetterStatusLog::query()->create([
                'letter_request_id' => $request->id,
                'from_status' => $from?->value,
                'to_status' => $to->value,
                'actor_id' => $actor->id,
                'note' => $note,
                'created_at' => $createdAt,
            ]);
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function readCsvRows(string $path): array
    {
        if (! is_file($path)) {
            return [
                [
                    'nisn' => '0081112233', 'nik' => '3513000000000001', 'full_name' => 'Ahmad Fauzan (Demo)',
                    'gender' => 'L', 'birth_place' => 'Probolinggo', 'birth_date' => '2009-05-12',
                    'rombel' => 'XI-IPA-1', 'entry_year' => '2024', 'status' => 'active',
                    'father_name' => 'Budi Santoso', 'mother_name' => 'Siti Aminah',
                ],
                [
                    'nisn' => '0081112234', 'nik' => '3513000000000002', 'full_name' => 'Nadia Putri (Demo)',
                    'gender' => 'P', 'birth_place' => 'Probolinggo', 'birth_date' => '2009-08-21',
                    'rombel' => 'XI-IPS-2', 'entry_year' => '2024', 'status' => 'active',
                    'father_name' => 'Hendra Wijaya', 'mother_name' => 'Rina Marlina',
                ],
                [
                    'nisn' => '0081112235', 'nik' => '3513000000000003', 'full_name' => 'Rizky Pratama (Demo)',
                    'gender' => 'L', 'birth_place' => 'Probolinggo', 'birth_date' => '2008-11-03',
                    'rombel' => 'XII-IPA-1', 'entry_year' => '2023', 'status' => 'inactive',
                    'father_name' => 'Agus Setiawan', 'mother_name' => 'Dewi Lestari',
                ],
            ];
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers)) {
            fclose($handle);

            return [];
        }

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) !== count($headers)) {
                continue;
            }
            $rows[] = array_combine($headers, $data);
        }

        fclose($handle);

        return $rows;
    }
}
