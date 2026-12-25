@extends('layouts.app')

@section('title', 'Kurikulum / Fondasi SKL')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Placeholder Fondasi Modul SKL (Kurikulum)</h1>
                <p class="muted" style="margin:0;">Disiapkan sesuai arah sistem terpadu: sensus berkas, deteksi ketidaksesuaian identitas, rekap DKN, dan log anti-nomor-ganda.</p>
            </div>
            <a href="{{ route('skl.index') }}" class="btn btn-primary">Buka Fondasi SKL (Fase Lanjutan / Draft)</a>
        </div>
        <div class="grid grid-4">
            <div class="card" style="margin:0;">
                <div class="stat-label">Siswa Aktif</div>
                <div class="stat-value">{{ $summary['active'] }}</div>
            </div>
            <div class="card" style="margin:0;">
                <div class="stat-label">Siswa Non-Aktif</div>
                <div class="stat-value">{{ $summary['inactive'] }}</div>
            </div>
            <div class="card" style="margin:0;">
                <div class="stat-label">Siswa Lulus</div>
                <div class="stat-value">{{ $summary['graduated'] }}</div>
            </div>
            <div class="card" style="margin:0;">
                <div class="stat-label">Nomor Surat Terarsip (Unik)</div>
                <div class="stat-value">{{ $summary['archive_numbers'] }}</div>
            </div>
        </div>
    </div>
@endsection
