@extends('layouts.app')

@section('title', 'Batch Kolektif PKH / PIP')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Batch Kolektif PKH / PIP &amp; Staging SRIKANDI (FR-03)</h1>
                <p class="muted" style="margin:0;">Sistem menyusun daftar kolektif, mengekspor CSV/XLSX siap input manual ke SRIKANDI (tanpa API), lalu menerima input balik nomor surat unik.</p>
            </div>
            @can('manage', App\Models\LetterBatch::class)
                <a href="{{ route('batches.create') }}" class="btn btn-primary">Buat Batch Baru</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Batch</th>
                        <th>Layanan</th>
                        <th>Periode / Jadwal</th>
                        <th>Tenggat</th>
                        <th>Aktif / Dikecualikan</th>
                        <th>Bernomor</th>
                        <th>Status Batch</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td class="mono">{{ $batch->batch_code }}</td>
                            <td>{{ $batch->service_type->shortLabel() }}</td>
                            <td>{{ $batch->period_label }}</td>
                            <td>{{ $batch->deadline_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <span class="badge badge-green">{{ $batch->eligible_count }} aktif</span>
                                @if ($batch->excluded_count > 0)
                                    <span class="badge badge-red">{{ $batch->excluded_count }} dikecualikan</span>
                                @endif
                            </td>
                            <td>{{ $batch->numbered_count }} / {{ $batch->eligible_count }}</td>
                            <td><span class="badge badge-blue">{{ $batch->status->label() }}</span></td>
                            <td><a href="{{ route('batches.show', $batch) }}" class="btn btn-secondary btn-sm">Kelola</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">Belum ada batch kolektif PKH/PIP.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">{{ $batches->links() }}</div>
    </div>
@endsection
