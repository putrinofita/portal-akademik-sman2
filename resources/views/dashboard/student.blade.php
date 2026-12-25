@extends('layouts.app')

@section('title', 'Area Siswa')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <h1>Area Siswa — Profil &amp; Pelacakan SKSA</h1>
            @if ($student && $student->isActive())
                <a href="{{ route('letters.activity.create') }}" class="btn btn-primary">Ajukan SKSA Kegiatan</a>
            @endif
        </div>
        @if ($student)
            @if (! $student->isActive())
                <div class="alert alert-danger">
                    <strong>Perhatian:</strong> Status siswa pada master data adalah <strong>{{ $student->status->label() }}</strong>. Pengajuan SKSA baru akan diblokir / ditandai sesuai FR-02.
                </div>
            @endif
            <div class="grid grid-2">
                <div>
                    <div class="stat-label">Nama Lengkap</div>
                    <div><strong>{{ $student->full_name }}</strong></div>
                </div>
                <div>
                    <div class="stat-label">NISN / NIK</div>
                    <div class="mono">{{ $student->nisn }} / {{ $student->nik }}</div>
                </div>
                <div>
                    <div class="stat-label">Rombel / Angkatan</div>
                    <div>{{ $student->rombel }} ({{ $student->entry_year }})</div>
                </div>
                <div>
                    <div class="stat-label">Status Siswa</div>
                    <div><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></div>
                </div>
            </div>
        @else
            <div class="alert alert-warn">Akun ini belum tertaut ke data master siswa.</div>
        @endif
    </div>

    <div class="card">
        <h2>Riwayat Pengajuan Saya</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Tracking</th>
                        <th>Layanan</th>
                        <th>Keperluan</th>
                        <th>No. SRIKANDI</th>
                        <th>Status</th>
                        <th>Lingkup</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $item)
                        <tr>
                            <td class="mono"><a href="{{ route('letters.show', $item) }}">{{ $item->tracking_code }}</a></td>
                            <td>{{ $item->service_type->shortLabel() }}</td>
                            <td>{{ $item->purpose_title }}</td>
                            <td class="mono">{{ $item->srikandi_number ?? '—' }}</td>
                            <td><span class="badge {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span></td>
                            <td>{{ $item->status->scopeLabel() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada pengajuan surat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
