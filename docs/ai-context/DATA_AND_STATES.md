# Data & State Machine Reference

## Tabel Inti
1. `users`: id, name, email, password, role, is_active
2. `students`: id, nisn (unique), nik (unique), full_name, gender, birth_place, birth_date, rombel, entry_year, student_number, status (active|inactive|graduated), parent_meta_json, imported_at
3. `letter_batches`: id, batch_code, service_type (pkh|pip), period_label, deadline_at, export_path, status, created_by
4. `letter_requests`: id, tracking_code, service_type (activity|pkh|pip|skl), student_id, batch_id (nullable), purpose_title, event_date, destination_party, status, srikandi_number (nullable), submitted_at, tu_validated_at, srikandi_requested_at, headmaster_approved_at, archived_at, completed_at
5. `letter_attachments`: id, letter_request_id, doc_type, disk, path, original_name, mime_type, size_bytes, verified_by, verified_at
6. `letter_status_logs`: id, letter_request_id, from_status, to_status, actor_id, note, created_at
7. `letter_archives`: id, letter_request_id, letter_number, service_type, nisn, activity_name, archive_pdf_path, received_by_name, handed_over_at

## Status Workflow (Pisahkan Internal vs Eksternal)
- `draft`
- `rejected_incomplete` (loop perbaikan berkas oleh siswa)
- `submitted`
- `tu_validated`
- `waiting_srikandi_number` (eksternal)
- `waiting_headmaster_acc` (internal - masuk antrean SLA reminder > 48 jam)
- `waiting_tte` (eksternal)
- `archived_ready_print`
- `completed`
- `excluded_inactive` (terminal exception flow untuk siswa tidak aktif)

## Aturan Integritas
- Nomor surat wajib unik bila sudah terisi (hindari duplikasi saat input balik).
- Setiap perubahan status wajib menulis baris ke `letter_status_logs` di dalam `DB::transaction()`.