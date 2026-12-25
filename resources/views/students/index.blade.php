@extends('layouts.app')

@section('title', 'Master Data Siswa')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Master Data Siswa (FR-02)</h1>
                <p class="muted" style="margin:0;">Status <strong>Tidak Aktif</strong> dan <strong>Lulus</strong> otomatis ditandai dan diblokir untuk pengajuan SKSA Aktif, PKH, maupun PIP.</p>
            </div>
            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('students.lookup') }}">Pencarian Auto-Fill Surat</a>
                @can('import', App\Models\Student::class)
                    <a class="btn btn-primary" href="{{ route('students.import.create') }}">Impor CSV / XLSX</a>
                @endcan
            </div>
        </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:1.25rem;">
        <div class="card" style="margin:0;">
            <div class="stat-label">Total Siswa</div>
            <div class="stat-value">{{ $counts['all'] }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Aktif (Layak SKSA/PKH/PIP)</div>
            <div class="stat-value">{{ $counts['active'] }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Tidak Aktif (Diblokir)</div>
            <div class="stat-value">{{ $counts['inactive'] }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Lulus (Khusus SKL)</div>
            <div class="stat-value">{{ $counts['graduated'] }}</div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('students.index') }}" class="actions" style="margin-bottom:1rem;">
            <input class="form-control" style="max-width:340px;" type="search" name="q" value="{{ $search }}" placeholder="Cari NISN, NIK, nama, rombel, NIS...">
            <select class="form-control" style="max-width:220px;" name="status">
                <option value="">Semua Status</option>
                @foreach (App\Enums\StudentStatus::cases() as $opt)
                    <option value="{{ $opt->value }}" @selected($status === $opt->value)>{{ $opt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($search !== '' || $status !== '')
                <a href="{{ route('students.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>NISN / NIK</th>
                        <th>Nama Lengkap</th>
                        <th>JK</th>
                        <th>TTL</th>
                        <th>Rombel</th>
                        <th>Status</th>
                        <th>Kelayakan SKSA/PKH/PIP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td class="mono">
                                {{ $student->nisn }}
                                <div class="muted">{{ $student->nik }}</div>
                            </td>
                            <td>
                                <strong>{{ $student->full_name }}</strong>
                                @if ($student->user)
                                    <div class="muted mono">{{ $student->user->email }}</div>
                                @endif
                            </td>
                            <td>{{ $student->gender }}</td>
                            <td>{{ $student->birth_place }}, {{ $student->birth_date?->format('d/m/Y') }}</td>
                            <td>{{ $student->rombel }}<div class="muted">Masuk {{ $student->entry_year }}</div></td>
                            <td><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></td>
                            <td>
                                @if ($student->isActive())
                                    <span class="badge badge-green">Boleh Diajukan</span>
                                @elseif ($student->status === App\Enums\StudentStatus::Graduated)
                                    <span class="badge badge-red">Diblokir SKSA/PKH/PIP</span>
                                    <div class="muted" style="font-size:.78rem;">Hanya relevan untuk modul SKL.</div>
                                @else
                                    <span class="badge badge-red">Diblokir SKSA/PKH/PIP</span>
                                    <div class="muted" style="font-size:.78rem;">Status siswa tidak aktif.</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">Tidak ada data siswa yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:1rem;">
            {{ $students->links() }}
        </div>
    </div>
@endsection
