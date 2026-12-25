@extends('layouts.app')

@section('title', 'Impor Master Siswa')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Impor Master Siswa (CSV / XLSX)</h1>
                <p class="muted" style="margin:0;">Semua sel otomatis di-<em>trim</em>, NISN (10 digit) &amp; NIK (16 digit) divalidasi, dan proses <em>upsert</em> aman tanpa duplikasi atau menimpa tautan akun portal (<code class="mono">user_id</code>).</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('students.index') }}">Kembali ke Master Siswa</a>
                @if ($demoSampleAvailable)
                    <a class="btn btn-secondary" href="{{ route('students.import.sample') }}">Unduh Sampel CSV</a>
                @endif
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-2">
        <div class="card">
            <h2>Unggah File CSV / XLSX</h2>
            <form method="POST" action="{{ route('students.import.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label for="file">Pilih File (.csv atau .xlsx, maks. 5 MB)</label>
                    <input class="form-control" id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required>
                </div>
                <p class="muted" style="font-size:.82rem;">
                    Kolom wajib: <span class="mono">{{ implode(', ', $requiredHeaders) }}</span>.<br>
                    Kolom opsional: <span class="mono">student_number, father_name, mother_name</span>.
                    CSV mendukung pemisah koma (<code class="mono">,</code>) maupun titik koma (<code class="mono">;</code>).
                </p>
                <button type="submit" class="btn btn-primary">Proses Impor</button>
            </form>
        </div>

        <div class="card">
            <h2>Impor Cepat Data Sampel (Mode Demo)</h2>
            <p class="muted">Menjalankan impor langsung dari <code class="mono">storage/app/demo/students_sample.csv</code> (2 siswa aktif + 1 siswa tidak aktif) untuk menguji validasi dan sifat <em>idempotent upsert</em>.</p>
            @if ($demoSampleAvailable)
                <form method="POST" action="{{ route('students.import.store') }}">
                    @csrf
                    <input type="hidden" name="use_demo_sample" value="1">
                    <button type="submit" class="btn btn-primary">Impor students_sample.csv</button>
                </form>
            @else
                <div class="alert alert-warn" style="margin:0;">Mode demo non-aktif atau file sampel belum tersedia.</div>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Riwayat Impor Terakhir</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Sumber File</th>
                        <th>Tipe</th>
                        <th>Pengimpor</th>
                        <th>Total</th>
                        <th>Baru / Update / Gagal</th>
                        <th>Status</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="mono">{{ $log->source_name }}</td>
                            <td>{{ strtoupper($log->source_type) }}</td>
                            <td>{{ $log->importer?->name ?? '—' }}</td>
                            <td>{{ $log->total_rows }}</td>
                            <td>
                                <span class="badge badge-green">+{{ $log->inserted_count }}</span>
                                <span class="badge badge-blue">~{{ $log->updated_count }}</span>
                                <span class="badge badge-red">!{{ $log->failed_count }}</span>
                            </td>
                            <td><span class="badge {{ $log->statusBadgeClasses() }}">{{ $log->statusLabel() }}</span></td>
                            <td><a class="btn btn-secondary btn-sm" href="{{ route('students.imports.show', $log) }}">Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">Belum ada riwayat impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
