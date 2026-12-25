@extends('layouts.app')

@section('title', 'Arsip '.$archive->letter_number)

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Arsip Surat <span class="mono">{{ $archive->letter_number }}</span></h1>
                <p class="muted" style="margin:0;">
                    {{ $archive->service_type->label() }} · NISN <span class="mono">{{ $archive->nisn }}</span> ·
                    Tracking: <a class="mono" href="{{ route('letters.show', $archive->letterRequest) }}">{{ $archive->letterRequest->tracking_code }}</a>
                </p>
            </div>
            <div class="actions">
                <a href="{{ route('archives.print', $archive) }}" class="btn btn-primary" target="_blank">Cetak Hard File / PDF</a>
                @if ($archive->archive_pdf_path)
                    <a href="{{ route('archives.pdf', $archive) }}" class="btn btn-secondary">Unduh Scan PDF</a>
                @endif
                <a href="{{ route('archives.index') }}" class="btn btn-secondary">Kembali</a>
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
            <h2>Metadata Arsip (<code class="mono">letter_archives</code>)</h2>
            <table>
                <tbody>
                    <tr><th>Nomor Surat</th><td class="mono">{{ $archive->letter_number }}</td></tr>
                    <tr><th>Jenis Layanan</th><td>{{ $archive->service_type->label() }}</td></tr>
                    <tr><th>NISN</th><td class="mono">{{ $archive->nisn }}</td></tr>
                    <tr><th>Nama Siswa</th><td>{{ $archive->letterRequest->student->full_name }} ({{ $archive->letterRequest->student->rombel }})</td></tr>
                    <tr><th>Kegiatan / Keperluan</th><td>{{ $archive->activity_name ?? '—' }}</td></tr>
                    <tr><th>Penerima Serah Terima</th><td>{{ $archive->received_by_name ?? 'Belum dicatat' }}</td></tr>
                    <tr><th>Waktu Serah Terima</th><td>{{ $archive->handed_over_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                    <tr><th>Scan Arsip Privat</th><td>{{ $archive->archive_pdf_path ? 'Tersedia (disk local privat)' : 'Belum diunggah' }}</td></tr>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Pencatatan Serah Terima Hard File</h2>
            @can('validateByTu', App\Models\LetterRequest::class)
                <form method="POST" action="{{ route('archives.handover', $archive) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label for="received_by_name">Nama Penerima Serah Terima *</label>
                        <input id="received_by_name" type="text" name="received_by_name" class="form-control" required value="{{ old('received_by_name', $archive->received_by_name) }}" placeholder="Nama siswa / orang tua / perwakilan">
                    </div>
                    <div class="form-group">
                        <label for="handed_over_at">Waktu Serah Terima (opsional, default sekarang)</label>
                        <input id="handed_over_at" type="datetime-local" name="handed_over_at" class="form-control" value="{{ old('handed_over_at', $archive->handed_over_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="form-group">
                        <label for="archive_pdf">Unggah Scan PDF Bertanda Tangan / TTE (opsional, maks. 5 MB)</label>
                        <input id="archive_pdf" type="file" name="archive_pdf" class="form-control" accept=".pdf">
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Serah Terima &amp; Selesaikan</button>
                </form>
            @else
                <p class="muted" style="margin:0;">Hanya Petugas TU atau Administrator yang dapat mencatat serah terima dokumen.</p>
            @endcan
        </div>
    </div>
@endsection
