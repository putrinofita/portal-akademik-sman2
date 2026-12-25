@extends('layouts.app')

@section('title', 'Detail Log Impor Siswa')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Log Impor #{{ $importLog->id }}</h1>
                <p class="muted" style="margin:0;">
                    File: <code class="mono">{{ $importLog->source_name }}</code> ({{ strtoupper($importLog->source_type) }}) ·
                    Oleh: <strong>{{ $importLog->importer?->name ?? '—' }}</strong> ·
                    {{ $importLog->completed_at?->format('d/m/Y H:i:s') }}
                </p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('students.import.create') }}">Kembali ke Impor</a>
                <a class="btn btn-primary" href="{{ route('students.index') }}">Lihat Master Siswa</a>
            </div>
        </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:1.25rem;">
        <div class="card" style="margin:0;">
            <div class="stat-label">Status</div>
            <div style="margin-top:.4rem;"><span class="badge {{ $importLog->statusBadgeClasses() }}">{{ $importLog->statusLabel() }}</span></div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Data Baru</div>
            <div class="stat-value">{{ $importLog->inserted_count }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Diperbarui (Upsert)</div>
            <div class="stat-value">{{ $importLog->updated_count }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Baris Gagal</div>
            <div class="stat-value">{{ $importLog->failed_count }}</div>
        </div>
    </div>

    <div class="card">
        <h2>Rincian Kesalahan Validasi</h2>
        @if (! empty($importLog->error_summary_json))
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Baris</th>
                            <th>NISN</th>
                            <th>NIK</th>
                            <th>Pesan Kesalahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($importLog->error_summary_json as $err)
                            <tr>
                                <td class="mono">{{ $err['row'] ?? '—' }}</td>
                                <td class="mono">{{ $err['nisn'] ?? '—' }}</td>
                                <td class="mono">{{ $err['nik'] ?? '—' }}</td>
                                <td>
                                    @foreach ($err['errors'] ?? [] as $message)
                                        <div>{{ $message }}</div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="alert alert-success" style="margin:0;">Seluruh baris berhasil diproses tanpa kesalahan.</div>
        @endif
    </div>
@endsection
