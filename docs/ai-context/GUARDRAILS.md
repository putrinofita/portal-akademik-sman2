# Guardrails untuk Antigravity

1. **Jangan menambah fitur di luar scope** (tidak perlu SSO nasional, tidak perlu integrasi API SRIKANDI, tidak perlu payment gateway).
2. **Keamanan file & akses:**
   - Semua lampiran disimpan di disk `local` privat (bukan `public/`).
   - Akses unduh/lihat wajib lewat route terautentikasi + Policy/Authorization (cegah IDOR).
   - Gunakan `FormRequest` untuk validasi dan `DB::transaction()` untuk mutasi status/batch.
3. **UI pragmatis:** Blade + Tailwind + Alpine.js (atau Livewire jika sudah dipakai di proyek). Fokus pada tabel status, filter, batch action, dan tampilan cetak bersih.
4. **Format output setiap prompt:**
   - Ringkasan keputusan arsitektur
   - Daftar file baru/diubah
   - Perintah verifikasi (`migrate`, `seed`, `test`, `route:list`)
   - Catatan risiko/edge case yang tersisa