# Project Context: Portal Layanan Akademik Terpadu SMAN 2 Kraksaan (Laravel)

## Tujuan
Membangun prototipe aplikasi web berbasis Laravel untuk mendampingi layanan persuratan SMAN 2 Kraksaan (fokus awal SKSA, dengan struktur yang siap diperluas ke modul SKL).

## Batas Kendali (KRITIS)
- SRIKANDI adalah aplikasi pemerintah di luar kendali sekolah -> DILARANG membuat integrasi API/otomatisasi penuh ke SRIKANDI.
- Pola kerja SRIKANDI di aplikasi ini wajib **semi-otomatis / staging**:
  1. Sistem Laravel memvalidasi berkas, mengelola master data/status aktif, menyusun batch, dan mengekspor daftar/format siap input.
  2. Petugas TU melakukan proses penomoran/TTE di SRIKANDI secara eksternal.
  3. Petugas TU menginput balik nomor surat & mencatat status/bukti hasil proses SRIKANDI ke Laravel.
- Dokumen resmi tetap mengakomodasi kebutuhan cetak *hard file* dan pencatatan serah terima.

## Peran (RBAC)
- `student`: mengajukan SKSA kegiatan, unggah berkas, pantau status, lihat info pengambilan.
- `tu`: verifikasi berkas, kelola batch PKH/PIP, ekspor daftar, input nomor surat SRIKANDI, cetak & catat serah terima.
- `operator`: impor data induk siswa, kelola metadata/validasi awal.
- `headmaster`: tinjau & *batch approve* di dashboard, pantau antrean melewati batas pengingat.
- `curriculum`: placeholder/modul lanjutan (rekap DKN & kesiapan SKL).
- `admin`: manajemen user, role, master referensi jenis surat.

## Kebutuhan Fungsional Acuan
- FR-01: Form pengajuan SKSA kegiatan + validasi dokumen wajib sebelum masuk antrean TU.
- FR-02: Auto-fill dari master data siswa; blokir/tandai siswa yang tidak aktif.
- FR-03: Penyusunan daftar kolektif PKH/PIP + ekspor CSV/XLSX siap input SRIKANDI.
- FR-04: Dashboard ACC Kepala Sekolah (batch approval + pengingat/reminder > 48 jam).
- FR-05: Pelacakan status & notifikasi (memisahkan status internal vs menunggu SRIKANDI).
- FR-06: Arsip otomatis dengan metadata (nomor surat, jenis/kegiatan, NISN, waktu serah terima).

## Mode Data
- Aplikasi berjalan dalam **Mode Simulasi / Dummy Data** (tidak ada akses Dapodik asli atau akun SRIKANDI produksi). Beri label visual/badge "Mode Demo / Data Simulasi" di UI non-produksi.