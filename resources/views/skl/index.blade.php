@extends('layouts.app')

@section('title', 'Fondasi Modul SKL (Draft)')

@section('content')
    <div class="card" style="border-color:#fcd34d;background:#fffbeb;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <span class="demo-pill" style="background:#b45309;margin-bottom:.35rem;">Fase Lanjutan / Draft</span>
                <h1>Fondasi Ekspansi Modul SKL</h1>
                <p class="muted" style="margin:0;">Kerangka awal untuk <strong>sensus berkas</strong>, <strong>penanda ketidaksesuaian identitas (KK/KTP/Ijazah/Dapodik)</strong>, <strong>rekap DKN</strong>, dan <strong>log anti-nomor-ganda</strong> sebelum cetak.</p>
            </div>
            <a href="{{ route('curriculum.dashboard') }}" class="btn btn-secondary">Kembali ke Kurikulum</a>
        </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:1.25rem;">
        <div class="card" style="margin:0;">
            <div class="stat-label">Total Siswa</div>
            <div class="stat-value">{{ $summary['total_students'] }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Sensus Berkas Lengkap</div>
            <div class="stat-value">{{ $summary['census_complete'] }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Ketidaksesuaian Identitas</div>
            <div class="stat-value" style="color:{{ $summary['identity_mismatch'] > 0 ? '#991b1b' : '#166534' }};">{{ $summary['identity_mismatch'] }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Rekap DKN / Siap Cetak</div>
            <div class="stat-value">{{ $summary['dkn_recorded'] }} <span class="muted">/ {{ $summary['print_ready'] }}</span></div>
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
        <h2>Pencatatan Sensus Berkas, Identitas, DKN &amp; Cek Nomor Anti-Ganda</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Sensus Berkas &amp; Identitas (KK / KTP / Ijazah / Dapodik)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        @php
                            $skl = $student->sklRecord;
                            $sources = $skl?->mismatch_sources_json ?? [];
                        @endphp
                        <tr>
                            <td style="min-width:210px;">
                                <strong>{{ $student->full_name }}</strong>
                                <div class="muted mono">{{ $student->nisn }} · {{ $student->rombel }}</div>
                                <div style="margin-top:.25rem;">
                                    <span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span>
                                    @if ($skl?->is_print_ready)
                                        <span class="badge badge-green">Siap Cetak</span>
                                    @else
                                        <span class="badge badge-slate">Draft</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('skl.upsert', $student) }}">
                                    @csrf
                                    <div class="grid grid-2" style="gap:.6rem;margin-bottom:.5rem;">
                                        <div>
                                            <label style="font-size:.78rem;font-weight:600;display:block;">Sensus Berkas</label>
                                            <div class="actions" style="font-size:.82rem;">
                                                <label><input type="checkbox" name="has_kk" value="1" @checked($skl?->has_kk)> KK</label>
                                                <label><input type="checkbox" name="has_ktp_parent" value="1" @checked($skl?->has_ktp_parent)> KTP</label>
                                                <label><input type="checkbox" name="has_diploma_smp" value="1" @checked($skl?->has_diploma_smp)> Ijazah SMP</label>
                                                <label><input type="checkbox" name="has_rapor" value="1" @checked($skl?->has_rapor)> Rapor</label>
                                            </div>
                                        </div>
                                        <div>
                                            <label style="font-size:.78rem;font-weight:600;display:block;">Ketidaksesuaian Identitas</label>
                                            <div class="actions" style="font-size:.82rem;">
                                                @foreach ($identitySources as $key => $label)
                                                    <label><input type="checkbox" name="mismatch_sources[]" value="{{ $key }}" @checked(in_array($key, $sources, true))> {{ strtoupper($key) }}</label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.5rem;align-items:end;">
                                        <div>
                                            <label style="font-size:.76rem;">Tahun Ajaran</label>
                                            <input type="text" name="school_year" class="form-control" value="{{ $skl?->school_year ?? '2025/2026' }}" required>
                                        </div>
                                        <div>
                                            <label style="font-size:.76rem;">Rata-rata DKN</label>
                                            <input type="number" step="0.01" min="0" max="100" name="dkn_average" class="form-control" value="{{ $skl?->dkn_average }}" placeholder="88.50">
                                        </div>
                                        <div>
                                            <label style="font-size:.76rem;">Usulan Nomor SKL</label>
                                            <input type="text" name="proposed_skl_number" class="form-control mono" value="{{ $skl?->proposed_skl_number }}" placeholder="DEMO/SKL/2026/001">
                                        </div>
                                        <div>
                                            <label style="font-size:.76rem;">Catatan Selisih</label>
                                            <input type="text" name="mismatch_note" class="form-control" value="{{ $skl?->mismatch_note }}" placeholder="Contoh: Ejaan nama di KK vs Ijazah">
                                        </div>
                                        <div>
                                            <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Cek Nomor</button>
                                        </div>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2>Log Anti-Nomor-Ganda (Draf SKL)</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nomor Usulan</th><th>Siswa</th><th>Diperiksa</th></tr></thead>
                    <tbody>
                        @forelse ($checkedSklNumbers as $rec)
                            <tr>
                                <td class="mono">{{ $rec->proposed_skl_number }}</td>
                                <td>{{ $rec->student?->full_name }}</td>
                                <td>{{ $rec->number_checked_at?->format('d/m/Y H:i') }} ({{ $rec->numberChecker?->name ?? '—' }})</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">Belum ada pemeriksaan nomor SKL.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Referensi Nomor Arsip Aktif (<code class="mono">letter_archives</code>)</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nomor Surat</th><th>Jenis</th><th>NISN</th></tr></thead>
                    <tbody>
                        @forelse ($recentArchives as $arc)
                            <tr>
                                <td class="mono">{{ $arc->letter_number }}</td>
                                <td>{{ $arc->service_type->shortLabel() }}</td>
                                <td class="mono">{{ $arc->nisn }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">Belum ada arsip surat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
