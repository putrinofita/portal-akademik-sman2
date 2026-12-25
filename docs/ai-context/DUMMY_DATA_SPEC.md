# Dummy Data Specification (Tanpa Data Riil)

## Akun Seeder
- Admin: `admin@demo.local`
- TU: `tu@demo.local`
- Operator: `operator@demo.local`
- Kepala Sekolah: `kepsek@demo.local`
- Kurikulum: `kurikulum@demo.local`
- Siswa (aktif & non-aktif): `siswa1@demo.local`, `siswa2@demo.local`

## Sampel CSV Import Siswa (`storage/app/demo/students_sample.csv`)
Kolom: `nisn,nik,full_name,gender,birth_place,birth_date,rombel,entry_year,status,father_name,mother_name`
- Baris 1: `0081112233,3513000000000001,Ahmad Fauzan (Demo),L,Probolinggo,2009-05-12,XI-IPA-1,2024,active,Budi Santoso,Siti Aminah`
- Baris 2: `0081112234,3513000000000002,Nadia Putri (Demo),P,Probolinggo,2009-08-21,XI-IPS-2,2024,active,Hendra Wijaya,Rina Marlina`
- Baris 3: `0081112235,3513000000000003,Rizky Pratama (Demo),L,Probolinggo,2008-11-03,XII-IPA-1,2023,inactive,Agus Setiawan,Dewi Lestari`

## Format Nomor Surat Dummy
- Gunakan `DEMO/SKSA/2026/001`, `DEMO/PKH/2026/001`, `DEMO/PIP/2026/001` pada seeder/uji lokal.