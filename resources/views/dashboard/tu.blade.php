@extends('layouts.app')

@section('title', 'Area Tata Usaha')

@section('content')
    <div class="alert alert-info">
        <strong>Batas Kendali SRIKANDI:</strong> Tidak ada API/otomatisasi ke SRIKANDI. Pada tahap berikutnya, TU mengekspor batch CSV/XLSX dari sini, memproses penomoran &amp; TTE secara manual di SRIKANDI, lalu menginput balik nomor surat.
    </div>

    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <h1>Batch Kolektif PKH / PIP (Pola B)</h1>
            <div class="actions">
                <a href="{{ route('batches.create') }}" class="btn btn-primary btn-sm">Susun Batch Baru</a>
                <a href="{{ route('batches.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Batch</a>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Batch</th>
                        <th>Layanan</th>
                        <th>Periode</th>
                        <th>Jumlah Item</th>
                        <th>Status Batch</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td class="mono"><a href="{{ route('batches.show', $batch) }}">{{ $batch->batch_code }}</a></td>
                            <td>{{ $batch->service_type->shortLabel() }}</td>
                            <td>{{ $batch->period_label }}</td>
                            <td>{{ $batch->requests_count }}</td>
                            <td><span class="badge badge-blue">{{ $batch->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada batch kolektif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <h2>Antrean &amp; Arsip Layanan Persuratan</h2>
            <a href="{{ route('letters.activity.create') }}" class="btn btn-primary btn-sm">Buat Pengajuan Kegiatan</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tracking</th>
                        <th>Jenis</th>
                        <th>Siswa</th>
                        <th>Batch</th>
                        <th>No. Surat</th>
                        <th>Status</th>
                        <th>Serah Terima</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $item)
                        <tr>
                            <td class="mono"><a href="{{ route('letters.show', $item) }}">{{ $item->tracking_code }}</a></td>
                            <td>{{ $item->service_type->shortLabel() }}</td>
                            <td>{{ $item->student->full_name }} <div class="muted mono">{{ $item->student->nisn }}</div></td>
                            <td class="mono">{{ $item->batch?->batch_code ?? '—' }}</td>
                            <td class="mono">{{ $item->srikandi_number ?? '—' }}</td>
                            <td><span class="badge {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span></td>
                            <td>
                                @if ($item->archive?->handed_over_at)
                                    <a href="{{ route('archives.show', $item->archive) }}">{{ $item->archive->received_by_name }}</a><div class="muted">{{ $item->archive->handed_over_at->format('d/m/Y H:i') }}</div>
                                @elseif ($item->archive)
                                    <a class="btn btn-secondary btn-sm" href="{{ route('archives.show', $item->archive) }}">Cetak / Serah Terima</a>
                                @else
                                    <span class="muted">Belum</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
