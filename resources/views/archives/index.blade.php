@extends('layouts.app')

@section('title', 'Arsip Otomatis & Serah Terima')

@section('content')
    <div class="card">
        <h1>Arsip Otomatis, Cetak Hard File &amp; Serah Terima (FR-06)</h1>
        <p class="muted" style="margin:0;">Indeks arsip terpusat menyimpan <code class="mono">letter_number</code>, <code class="mono">service_type</code>, <code class="mono">nisn</code>, <code class="mono">activity_name</code>, serta bukti serah terima (<code class="mono">received_by_name</code>, <code class="mono">handed_over_at</code>).</p>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('archives.index') }}" class="actions" style="margin-bottom:1rem;">
            <input type="search" name="q" class="form-control" style="max-width:320px;" value="{{ $search }}" placeholder="Cari nomor surat, NISN, kegiatan, penerima...">
            <select name="service_type" class="form-control" style="max-width:210px;">
                <option value="">Semua Jenis Layanan</option>
                @foreach ($serviceTypes as $type)
                    <option value="{{ $type->value }}" @selected($serviceType === $type->value)>{{ $type->shortLabel() }}</option>
                @endforeach
            </select>
            <select name="handover" class="form-control" style="max-width:210px;">
                <option value="">Semua Status Serah Terima</option>
                <option value="pending" @selected($handover === 'pending')>Belum Diserahkan</option>
                <option value="completed" @selected($handover === 'completed')>Sudah Diserahkan</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($search !== '' || $serviceType !== '' || $handover !== '')
                <a href="{{ route('archives.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nomor Surat</th>
                        <th>Layanan</th>
                        <th>NISN / Siswa</th>
                        <th>Kegiatan / Keperluan</th>
                        <th>Serah Terima</th>
                        <th>Scan PDF</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($archives as $archive)
                        <tr>
                            <td class="mono">{{ $archive->letter_number }}</td>
                            <td>{{ $archive->service_type->shortLabel() }}</td>
                            <td>
                                {{ $archive->letterRequest?->student?->full_name ?? '—' }}
                                <div class="muted mono">{{ $archive->nisn }}</div>
                            </td>
                            <td>{{ $archive->activity_name ?? '—' }}</td>
                            <td>
                                @if ($archive->handed_over_at)
                                    <span class="badge badge-green">Selesai</span>
                                    <div class="muted" style="font-size:.8rem;">{{ $archive->received_by_name }} · {{ $archive->handed_over_at->format('d/m/Y H:i') }}</div>
                                @else
                                    <span class="badge badge-amber">Siap Cetak</span>
                                @endif
                            </td>
                            <td>
                                @if ($archive->archive_pdf_path)
                                    <a href="{{ route('archives.pdf', $archive) }}" class="btn btn-secondary btn-sm">Unduh PDF</a>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('archives.show', $archive) }}" class="btn btn-secondary btn-sm">Detail</a>
                                    <a href="{{ route('archives.print', $archive) }}" class="btn btn-primary btn-sm" target="_blank">Cetak</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">Belum ada data arsip surat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">{{ $archives->links() }}</div>
    </div>
@endsection
