<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\Student;
use App\Models\StudentImportLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class StudentImportService
{
    /** @var list<string> */
    public const REQUIRED_HEADERS = [
        'nisn',
        'nik',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'rombel',
        'entry_year',
        'status',
    ];

    private const MAX_ERROR_DETAILS = 200;

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
    ) {}

    public function importFromUploadedFile(UploadedFile $file, User $actor): StudentImportLog
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'csv');
        $filename = sprintf('%s_%s.%s', now()->format('Ymd_His'), Str::random(8), $extension);
        $storedPath = $file->storeAs('imports/students/'.now()->format('Y/m'), $filename, 'local');
        $fullPath = Storage::disk('local')->path($storedPath);

        return $this->importFromPath(
            path: $fullPath,
            sourceName: $file->getClientOriginalName(),
            actor: $actor,
            originalExtension: $extension,
            storedPath: $storedPath,
        );
    }

    public function importFromDemoSample(User $actor): StudentImportLog
    {
        $demoPath = storage_path('app/demo/students_sample.csv');

        return $this->importFromPath(
            path: $demoPath,
            sourceName: 'students_sample.csv (Demo)',
            actor: $actor,
            originalExtension: 'csv',
            storedPath: null,
        );
    }

    public function importFromPath(
        string $path,
        string $sourceName,
        User $actor,
        ?string $originalExtension = null,
        ?string $storedPath = null,
    ): StudentImportLog {
        $extension = strtolower($originalExtension ?: pathinfo($path, PATHINFO_EXTENSION));
        $sourceType = $extension === 'xlsx' ? 'xlsx' : 'csv';

        try {
            $parsed = $this->reader->read($path, $extension);
        } catch (Throwable $e) {
            return StudentImportLog::query()->create([
                'imported_by' => $actor->id,
                'source_name' => $sourceName,
                'source_type' => $sourceType,
                'disk' => 'local',
                'stored_path' => $storedPath,
                'total_rows' => 0,
                'inserted_count' => 0,
                'updated_count' => 0,
                'failed_count' => 1,
                'status' => 'failed',
                'error_summary_json' => [
                    ['row' => null, 'nisn' => null, 'nik' => null, 'errors' => [$e->getMessage()]],
                ],
                'completed_at' => now(),
            ]);
        }

        $missingHeaders = array_values(array_diff(self::REQUIRED_HEADERS, $parsed['headers']));
        if ($missingHeaders !== []) {
            return StudentImportLog::query()->create([
                'imported_by' => $actor->id,
                'source_name' => $sourceName,
                'source_type' => $parsed['source_type'],
                'disk' => 'local',
                'stored_path' => $storedPath,
                'total_rows' => count($parsed['rows']),
                'inserted_count' => 0,
                'updated_count' => 0,
                'failed_count' => 1,
                'status' => 'failed',
                'error_summary_json' => [
                    [
                        'row' => 1,
                        'nisn' => null,
                        'nik' => null,
                        'errors' => ['Kolom wajib tidak ditemukan: '.implode(', ', $missingHeaders).'.'],
                    ],
                ],
                'completed_at' => now(),
            ]);
        }

        return DB::transaction(function () use ($parsed, $sourceName, $actor, $storedPath): StudentImportLog {
            $inserted = 0;
            $updated = 0;
            $failed = 0;
            $errors = [];
            $seenNisn = [];
            $seenNik = [];
            $now = now();

            foreach ($parsed['rows'] as $entry) {
                $rowNumber = $entry['row_number'];
                $normalized = $this->normalizeRow($entry['data']);

                $validator = Validator::make($normalized, [
                    'nisn' => ['required', 'regex:/^\d{10}$/'],
                    'nik' => ['required', 'regex:/^\d{16}$/'],
                    'full_name' => ['required', 'string', 'max:255'],
                    'gender' => ['required', Rule::in(['L', 'P'])],
                    'birth_place' => ['required', 'string', 'max:100'],
                    'birth_date' => ['required', 'date_format:Y-m-d'],
                    'rombel' => ['required', 'string', 'max:50'],
                    'entry_year' => ['required', 'integer', 'between:2000,2100'],
                    'student_number' => ['nullable', 'string', 'max:30'],
                    'status' => ['required', Rule::in(StudentStatus::values())],
                    'father_name' => ['nullable', 'string', 'max:255'],
                    'mother_name' => ['nullable', 'string', 'max:255'],
                ], [
                    'nisn.required' => 'NISN wajib diisi.',
                    'nisn.regex' => 'NISN harus tepat 10 digit angka.',
                    'nik.required' => 'NIK wajib diisi.',
                    'nik.regex' => 'NIK harus tepat 16 digit angka.',
                    'full_name.required' => 'Nama lengkap wajib diisi.',
                    'gender.in' => 'Jenis kelamin harus L atau P.',
                    'birth_date.date_format' => 'Tanggal lahir harus berformat YYYY-MM-DD (atau tanggal valid DD/MM/YYYY).',
                    'status.in' => 'Status harus salah satu dari: active, inactive, graduated.',
                ]);

                if ($validator->fails()) {
                    $failed++;
                    $this->pushError($errors, $rowNumber, $normalized['nisn'], $normalized['nik'], $validator->errors()->all());

                    continue;
                }

                $data = $validator->validated();
                $nisn = $data['nisn'];
                $nik = $data['nik'];

                // Detect duplicates within the same file
                if (isset($seenNisn[$nisn])) {
                    $failed++;
                    $this->pushError($errors, $rowNumber, $nisn, $nik, ["Duplikasi NISN dalam file (sudah ada di baris {$seenNisn[$nisn]})."]);

                    continue;
                }

                if (isset($seenNik[$nik])) {
                    $failed++;
                    $this->pushError($errors, $rowNumber, $nisn, $nik, ["Duplikasi NIK dalam file (sudah ada di baris {$seenNik[$nik]})."]);

                    continue;
                }

                $existingByNisn = Student::query()->where('nisn', $nisn)->first();
                $existingByNik = Student::query()->where('nik', $nik)->first();

                if ($existingByNisn !== null && $existingByNik !== null && $existingByNisn->id !== $existingByNik->id) {
                    $failed++;
                    $this->pushError($errors, $rowNumber, $nisn, $nik, ['Konflik data: NISN dan NIK merujuk ke dua siswa berbeda di database.']);

                    continue;
                }

                if ($existingByNisn === null && $existingByNik !== null) {
                    $failed++;
                    $this->pushError($errors, $rowNumber, $nisn, $nik, ["Konflik NIK: NIK sudah terdaftar pada siswa dengan NISN {$existingByNik->nisn}."]);

                    continue;
                }

                $parentMeta = $existingByNisn?->parent_meta_json ?? [];
                if (array_key_exists('father_name', $entry['data']) && $data['father_name'] !== null) {
                    $parentMeta['father_name'] = $data['father_name'];
                }
                if (array_key_exists('mother_name', $entry['data']) && $data['mother_name'] !== null) {
                    $parentMeta['mother_name'] = $data['mother_name'];
                }

                $attributes = [
                    'nisn' => $nisn,
                    'nik' => $nik,
                    'full_name' => $data['full_name'],
                    'gender' => $data['gender'],
                    'birth_place' => $data['birth_place'],
                    'birth_date' => $data['birth_date'],
                    'rombel' => $data['rombel'],
                    'entry_year' => (int) $data['entry_year'],
                    'status' => StudentStatus::from($data['status']),
                    'parent_meta_json' => $parentMeta === [] ? null : $parentMeta,
                    'imported_at' => $now,
                ];

                if (array_key_exists('student_number', $entry['data']) && $data['student_number'] !== null) {
                    $attributes['student_number'] = $data['student_number'];
                }

                if ($existingByNisn !== null) {
                    $existingByNisn->fill($attributes);
                    $existingByNisn->save();
                    $updated++;
                } else {
                    Student::query()->create($attributes);
                    $inserted++;
                }

                $seenNisn[$nisn] = $rowNumber;
                $seenNik[$nik] = $rowNumber;
            }

            $totalRows = count($parsed['rows']);
            $status = match (true) {
                $totalRows === 0 => 'failed',
                $failed === 0 => 'completed',
                $inserted === 0 && $updated === 0 => 'failed',
                default => 'completed_with_errors',
            };

            if ($totalRows === 0) {
                $this->pushError($errors, null, null, null, ['File tidak berisi baris data siswa.']);
            }

            return StudentImportLog::query()->create([
                'imported_by' => $actor->id,
                'source_name' => $sourceName,
                'source_type' => $parsed['source_type'],
                'disk' => 'local',
                'stored_path' => $storedPath,
                'total_rows' => $totalRows,
                'inserted_count' => $inserted,
                'updated_count' => $updated,
                'failed_count' => $failed,
                'status' => $status,
                'error_summary_json' => $errors === [] ? null : $errors,
                'completed_at' => $now,
            ]);
        });
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $birthDateRaw = trim((string) ($row['birth_date'] ?? ''));
        $birthDate = $this->normalizeDateString($birthDateRaw);

        $gender = strtoupper(trim((string) ($row['gender'] ?? '')));
        $status = strtolower(trim((string) ($row['status'] ?? '')));
        $nisn = trim((string) ($row['nisn'] ?? ''));
        $nik = trim((string) ($row['nik'] ?? ''));
        $studentNumber = trim((string) ($row['student_number'] ?? ''));
        $fatherName = trim((string) ($row['father_name'] ?? ''));
        $motherName = trim((string) ($row['mother_name'] ?? ''));

        return [
            'nisn' => $nisn,
            'nik' => $nik,
            'full_name' => trim((string) ($row['full_name'] ?? '')),
            'gender' => $gender,
            'birth_place' => trim((string) ($row['birth_place'] ?? '')),
            'birth_date' => $birthDate,
            'rombel' => trim((string) ($row['rombel'] ?? '')),
            'entry_year' => trim((string) ($row['entry_year'] ?? '')),
            'student_number' => $studentNumber === '' ? null : $studentNumber,
            'status' => $status,
            'father_name' => $fatherName === '' ? null : $fatherName,
            'mother_name' => $motherName === '' ? null : $motherName,
        ];
    }

    private function normalizeDateString(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
            return $raw;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $raw, $m) === 1) {
            try {
                return Carbon::createFromFormat('d/m/Y', $raw)->toDateString();
            } catch (Throwable) {
                return $raw;
            }
        }

        return $raw;
    }

    /**
     * @param  list<array{row: int|null, nisn: string|null, nik: string|null, errors: list<string>}>  $errors
     * @param  list<string>  $messages
     */
    private function pushError(array &$errors, ?int $row, ?string $nisn, ?string $nik, array $messages): void
    {
        if (count($errors) >= self::MAX_ERROR_DETAILS) {
            return;
        }

        $errors[] = [
            'row' => $row,
            'nisn' => $nisn !== '' ? $nisn : null,
            'nik' => $nik !== '' ? $nik : null,
            'errors' => $messages,
        ];
    }
}
