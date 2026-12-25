<?php

namespace Tests\Feature;

use App\Enums\StudentStatus;
use App\Models\Student;
use App\Models\StudentImportLog;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class StudentMasterAndImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        Storage::fake('local');
    }

    public function test_rbac_enforces_operator_tu_admin_access_matrix(): void
    {
        $operator = User::query()->where('email', 'operator@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@demo.local')->firstOrFail();
        $studentUser = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $headmaster = User::query()->where('email', 'kepsek@demo.local')->firstOrFail();
        $curriculum = User::query()->where('email', 'kurikulum@demo.local')->firstOrFail();

        // Operator & Admin: full access including import
        foreach ([$operator, $admin] as $user) {
            $this->actingAs($user)->get(route('students.index'))->assertOk();
            $this->actingAs($user)->get(route('students.lookup'))->assertOk();
            $this->actingAs($user)->getJson(route('students.search'))->assertOk();
            $this->actingAs($user)->get(route('students.import.create'))->assertOk();
            $this->actingAs($user)->get(route('students.import.sample'))->assertOk();
        }

        // TU: read, search & auto-fill allowed, import forbidden
        $this->actingAs($tu)->get(route('students.index'))->assertOk();
        $this->actingAs($tu)->get(route('students.lookup'))->assertOk();
        $this->actingAs($tu)->getJson(route('students.search'))->assertOk();
        $this->actingAs($tu)->get(route('students.import.create'))->assertForbidden();
        $this->actingAs($tu)->post(route('students.import.store'), ['use_demo_sample' => 1])->assertForbidden();

        // Other roles: blocked from master/search/import
        foreach ([$studentUser, $headmaster, $curriculum] as $user) {
            $this->actingAs($user)->get(route('students.index'))->assertForbidden();
            $this->actingAs($user)->getJson(route('students.search'))->assertForbidden();
            $this->actingAs($user)->get(route('students.import.create'))->assertForbidden();
        }
    }

    public function test_demo_sample_csv_import_is_idempotent_and_preserves_user_link(): void
    {
        $operator = User::query()->where('email', 'operator@demo.local')->firstOrFail();
        $linkedBefore = Student::query()->where('nisn', '0081112233')->firstOrFail()->user_id;

        $response = $this->actingAs($operator)->post(route('students.import.store'), [
            'use_demo_sample' => '1',
        ]);

        $log = StudentImportLog::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('students.imports.show', $log));

        $this->assertSame('completed', $log->status);
        $this->assertSame(3, $log->total_rows);
        $this->assertSame(0, $log->inserted_count);
        $this->assertSame(3, $log->updated_count);
        $this->assertSame(0, $log->failed_count);
        $this->assertDatabaseCount('students', 3);

        // user_id link must remain intact
        $this->assertSame($linkedBefore, Student::query()->where('nisn', '0081112233')->firstOrFail()->user_id);
    }

    public function test_csv_upload_trims_validates_nisn_nik_upserts_and_logs_errors(): void
    {
        $operator = User::query()->where('email', 'operator@demo.local')->firstOrFail();

        // UTF-8 BOM + semicolon delimiter + whitespace + leading apostrophe + valid new, valid update, invalid NISN, NIK conflict
        $csv = "\xEF\xBB\xBF"
            ."nisn;nik;full_name;gender;birth_place;birth_date;rombel;entry_year;status;father_name;mother_name\n"
            ."'0089990001 ; '3513000000009901 ;  Siti Rahmawati  ; p ; Probolinggo ; 15/03/2009 ; X-IPA-1 ; 2025 ; active ; Slamet ; Wati \n"
            ."0081112234;3513000000000002;Nadia Putri Updated;P;Probolinggo;2009-08-21;XII-IPS-2;2024;graduated;Hendra Wijaya;Rina Marlina\n"
            ."12345;3513000000009902;Invalid NISN;L;Probolinggo;2009-01-01;X-IPS-1;2025;active;;\n"
            ."0089990099;3513000000000001;Konflik NIK;L;Probolinggo;2009-01-01;X-IPS-1;2025;active;;\n"
            ."0089990001;3513000000009905;Duplikat File;P;Probolinggo;2009-01-01;X-IPS-1;2025;active;;\n";

        $file = UploadedFile::fake()->createWithContent('siswa_uji.csv', $csv);

        $this->actingAs($operator)->post(route('students.import.store'), [
            'file' => $file,
        ])->assertRedirect();

        $log = StudentImportLog::query()->latest('id')->firstOrFail();
        $this->assertSame('completed_with_errors', $log->status);
        $this->assertSame('csv', $log->source_type);
        $this->assertSame(5, $log->total_rows);
        $this->assertSame(1, $log->inserted_count);
        $this->assertSame(1, $log->updated_count);
        $this->assertSame(3, $log->failed_count);
        $this->assertNotNull($log->stored_path);
        Storage::disk('local')->assertExists($log->stored_path);

        $siti = Student::query()->where('nisn', '0089990001')->firstOrFail();
        $this->assertSame('3513000000009901', $siti->nik);
        $this->assertSame('Siti Rahmawati', $siti->full_name);
        $this->assertSame('P', $siti->gender);
        $this->assertSame('2009-03-15', $siti->birth_date?->toDateString());
        $this->assertSame(StudentStatus::Active, $siti->status);

        $this->assertDatabaseHas('students', [
            'nisn' => '0081112234',
            'full_name' => 'Nadia Putri Updated',
            'status' => StudentStatus::Graduated->value,
        ]);

        $this->actingAs($operator)
            ->get(route('students.imports.show', $log))
            ->assertOk()
            ->assertSee('NISN harus tepat 10 digit angka')
            ->assertSee('Konflik NIK')
            ->assertSee('Duplikasi NISN dalam file');
    }

    public function test_xlsx_upload_parses_shared_strings_and_excel_serial_date(): void
    {
        $operator = User::query()->where('email', 'operator@demo.local')->firstOrFail();

        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_').'.xlsx';
        $this->buildSampleXlsx($tmpPath);

        try {
            $upload = new UploadedFile(
                $tmpPath,
                'siswa_demo.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );

            $this->actingAs($operator)->post(route('students.import.store'), [
                'file' => $upload,
            ])->assertRedirect();

            $log = StudentImportLog::query()->latest('id')->firstOrFail();
            $this->assertSame('xlsx', $log->source_type);
            $this->assertSame('completed', $log->status);
            $this->assertSame(1, $log->inserted_count);
            $this->assertSame(0, $log->failed_count);

            $dinda = Student::query()->where('nisn', '0087778889')->firstOrFail();
            $this->assertSame('3513000000007778', $dinda->nik);
            $this->assertSame('Dinda Aulia (XLSX)', $dinda->full_name);
            $this->assertSame('P', $dinda->gender);
            $this->assertSame('2009-05-12', $dinda->birth_date?->toDateString()); // Excel serial 39945
            $this->assertSame(StudentStatus::Graduated, $dinda->status);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_missing_required_headers_logs_failed_import(): void
    {
        $operator = User::query()->where('email', 'operator@demo.local')->firstOrFail();
        $file = UploadedFile::fake()->createWithContent('bad_headers.csv', "nisn,full_name\n0081112299,Tanpa Kolom\n");

        $this->actingAs($operator)->post(route('students.import.store'), [
            'file' => $file,
        ])->assertRedirect();

        $log = StudentImportLog::query()->latest('id')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Kolom wajib tidak ditemukan', $log->error_summary_json[0]['errors'][0]);
    }

    public function test_search_and_autofill_endpoints_flag_inactive_and_graduated_students(): void
    {
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();

        $graduated = Student::query()->create([
            'nisn' => '0075554433',
            'nik' => '3513000000005544',
            'full_name' => 'Bima Lulusan (Demo)',
            'gender' => 'L',
            'birth_place' => 'Probolinggo',
            'birth_date' => '2007-04-10',
            'rombel' => 'XII-IPA-2',
            'entry_year' => 2022,
            'status' => StudentStatus::Graduated,
            'parent_meta_json' => ['father_name' => 'Sutrisno', 'mother_name' => 'Sri Rahayu'],
        ]);

        // Active student -> eligible for activity/pkh/pip
        $activeResp = $this->actingAs($tu)->getJson(route('students.search', [
            'q' => '0081112233',
            'service_type' => 'activity',
        ]));
        $activeResp->assertOk()
            ->assertJsonPath('data.0.nisn', '0081112233')
            ->assertJsonPath('data.0.is_eligible_for_sksa', true)
            ->assertJsonPath('data.0.is_eligible_for_requested_service', true)
            ->assertJsonPath('data.0.blocked_services', [])
            ->assertJsonPath('data.0.parent_meta.father_name', 'Budi Santoso');

        // Inactive student -> blocked for SKSA/PKH/PIP
        $inactiveResp = $this->actingAs($tu)->getJson(route('students.search', [
            'q' => '0081112235',
            'service_type' => 'pkh',
        ]));
        $inactiveResp->assertOk()
            ->assertJsonPath('data.0.status', 'inactive')
            ->assertJsonPath('data.0.is_eligible_for_sksa', false)
            ->assertJsonPath('data.0.is_eligible_for_requested_service', false)
            ->assertJsonPath('data.0.blocked_services', ['activity', 'pkh', 'pip']);
        $this->assertStringContainsString('Tidak Aktif', (string) $inactiveResp->json('data.0.block_reason'));

        // Graduated student -> blocked for PIP, eligible for SKL
        $gradPipResp = $this->actingAs($tu)->getJson(route('students.autofill', [
            'student' => $graduated->id,
            'service_type' => 'pip',
        ]));
        $gradPipResp->assertOk()
            ->assertJsonPath('data.status', 'graduated')
            ->assertJsonPath('data.is_eligible_for_sksa', false)
            ->assertJsonPath('data.is_eligible_for_requested_service', false)
            ->assertJsonPath('data.blocked_services', ['activity', 'pkh', 'pip']);

        $gradSklResp = $this->actingAs($tu)->getJson(route('students.autofill', [
            'student' => $graduated->id,
            'service_type' => 'skl',
        ]));
        $gradSklResp->assertOk()
            ->assertJsonPath('data.is_eligible_for_requested_service', true)
            ->assertJsonPath('data.block_reason', null);
    }

    private function buildSampleXlsx(string $path): void
    {
        $strings = [
            'nisn', 'nik', 'full_name', 'gender', 'birth_place', 'birth_date',
            'rombel', 'entry_year', 'status', 'father_name', 'mother_name',
            '0087778889', '3513000000007778', '  Dinda Aulia (XLSX)  ', 'P',
            'Kraksaan', 'XII-IPS-1', 'graduated', 'Mulyadi', 'Endang',
        ];

        $sharedXml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($strings).'" uniqueCount="'.count($strings).'">';
        foreach ($strings as $s) {
            $sharedXml .= '<si><t>'.htmlspecialchars($s, ENT_XML1).'</t></si>';
        }
        $sharedXml .= '</sst>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1">'
            .'<c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c>'
            .'<c r="D1" t="s"><v>3</v></c><c r="E1" t="s"><v>4</v></c><c r="F1" t="s"><v>5</v></c>'
            .'<c r="G1" t="s"><v>6</v></c><c r="H1" t="s"><v>7</v></c><c r="I1" t="s"><v>8</v></c>'
            .'<c r="J1" t="s"><v>9</v></c><c r="K1" t="s"><v>10</v></c>'
            .'</row>'
            .'<row r="2">'
            .'<c r="A2" t="s"><v>11</v></c><c r="B2" t="s"><v>12</v></c><c r="C2" t="s"><v>13</v></c>'
            .'<c r="D2" t="s"><v>14</v></c><c r="E2" t="s"><v>15</v></c><c r="F2"><v>39945</v></c>'
            .'<c r="G2" t="s"><v>16</v></c><c r="H2"><v>2023</v></c><c r="I2" t="s"><v>17</v></c>'
            .'<c r="J2" t="s"><v>18</v></c><c r="K2" t="s"><v>19</v></c>'
            .'</row>'
            .'</sheetData></worksheet>';

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Students" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', $sharedXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }
}
