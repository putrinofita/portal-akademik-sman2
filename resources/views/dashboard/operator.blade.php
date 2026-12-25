@extends('layouts.app')

@section('title', 'Area Operator')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Master Data Siswa (Simulasi Impor CSV/XLSX)</h1>
                <p class="muted" style="margin:0;">Sumber sampel: <code class="mono">storage/app/demo/students_sample.csv</code>.</p>
            </div>
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('students.import.create') }}">Impor CSV / XLSX</a>
                <a class="btn btn-secondary" href="{{ route('students.lookup') }}">Uji Auto-Fill Surat</a>
                <a class="btn btn-secondary" href="{{ route('students.index') }}">Kelola Master Siswa</a>
            </div>
        </div>
        <div class="table-wrap" style="margin-top:1rem;">
            <table>
                <thead>
                    <tr>
                        <th>NISN</th>
                        <th>NIK</th>
                        <th>Nama Lengkap</th>
                        <th>Rombel</th>
                        <th>Angkatan</th>
                        <th>Status</th>
                        <th>Akun Portal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr>
                            <td class="mono">{{ $student->nisn }}</td>
                            <td class="mono">{{ $student->nik }}</td>
                            <td>{{ $student->full_name }}</td>
                            <td>{{ $student->rombel }}</td>
                            <td>{{ $student->entry_year }}</td>
                            <td><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></td>
                            <td class="mono">{{ $student->user?->email ?? 'Belum tertaut' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
