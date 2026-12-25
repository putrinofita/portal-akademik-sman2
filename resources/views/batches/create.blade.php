@extends('layouts.app')

@section('title', 'Susun Batch PKH / PIP')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Susun Batch Kolektif PKH / PIP Baru</h1>
                <p class="muted" style="margin:0;">Hanya siswa berstatus <strong>Aktif</strong> yang masuk daftar ekspor SRIKANDI. Siswa <strong>Tidak Aktif</strong> atau <strong>Lulus</strong> yang ikut terpilih otomatis dicatat ke <code class="mono">excluded_inactive</code> beserta alasannya.</p>
            </div>
            <a href="{{ route('batches.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('batches.store') }}">
            @csrf

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="service_type">Jenis Layanan *</label>
                    <select id="service_type" name="service_type" class="form-control" required>
                        <option value="pkh" @selected(old('service_type') === 'pkh')>SKSA PKH Kolektif (Pola B)</option>
                        <option value="pip" @selected(old('service_type') === 'pip')>SKSA PIP Kolektif (Pola B)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="period_label">Periode / Jadwal *</label>
                    <input id="period_label" type="text" name="period_label" class="form-control" value="{{ old('period_label') }}" required placeholder="Contoh: Tahap 2 Tahun 2026">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="deadline_at">Batas Waktu / Tenggat</label>
                    <input id="deadline_at" type="date" name="deadline_at" class="form-control" value="{{ old('deadline_at') }}">
                </div>
                <div class="form-group">
                    <label for="destination_party">Instansi / Bank Penyalur Tujuan</label>
                    <input id="destination_party" type="text" name="destination_party" class="form-control" value="{{ old('destination_party') }}" placeholder="Contoh: Pendamping PKH Kecamatan Kraksaan">
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin:1rem 0 .5rem;">
                <h2 style="margin:0;">Pilih Siswa Usulan</h2>
                <div class="actions">
                    <button type="button" class="btn btn-secondary btn-sm" id="select-active-btn">Pilih Semua Aktif</button>
                    <button type="button" class="btn btn-secondary btn-sm" id="clear-all-btn">Kosongkan</button>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:48px;">Pilih</th>
                            <th>NISN / NIK</th>
                            <th>Nama Lengkap</th>
                            <th>Rombel</th>
                            <th>Status</th>
                            <th>Perlakuan Batch</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td>
                                    <input type="checkbox"
                                           name="student_ids[]"
                                           value="{{ $student->id }}"
                                           data-active="{{ $student->isActive() ? '1' : '0' }}"
                                           @checked(in_array($student->id, array_map('intval', old('student_ids', [])), true))>
                                </td>
                                <td class="mono">{{ $student->nisn }}<div class="muted">{{ $student->nik }}</div></td>
                                <td><strong>{{ $student->full_name }}</strong></td>
                                <td>{{ $student->rombel }}</td>
                                <td><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></td>
                                <td>
                                    @if ($student->isActive())
                                        <span class="badge badge-green">Masuk Antrean Ekspor</span>
                                    @else
                                        <span class="badge badge-red">Otomatis excluded_inactive</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">Belum ada data siswa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="actions" style="margin-top:1.25rem;">
                <button type="submit" class="btn btn-primary">Susun Batch Kolektif</button>
                <a href="{{ route('batches.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('select-active-btn').addEventListener('click', function () {
            document.querySelectorAll('input[name="student_ids[]"]').forEach(function (cb) {
                cb.checked = cb.dataset.active === '1';
            });
        });
        document.getElementById('clear-all-btn').addEventListener('click', function () {
            document.querySelectorAll('input[name="student_ids[]"]').forEach(function (cb) {
                cb.checked = false;
            });
        });
    </script>
@endsection
