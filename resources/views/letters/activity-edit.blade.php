@extends('layouts.app')

@section('title', 'Perbaiki Berkas SKSA')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Perbaikan Berkas — <span class="mono">{{ $letterRequest->tracking_code }}</span></h1>
                <p class="muted" style="margin:0;">Status saat ini: <span class="badge {{ $letterRequest->status->badgeClasses() }}">{{ $letterRequest->status->label() }}</span></p>
            </div>
            <a href="{{ route('letters.show', $letterRequest) }}" class="btn btn-secondary">Kembali ke Detail</a>
        </div>
    </div>

    @if ($missingDocuments !== [])
        <div class="alert alert-danger">
            <strong>Dokumen wajib yang masih kurang:</strong>
            <ul style="margin:.4rem 0 0 1.25rem;padding:0;">
                @foreach ($missingDocuments as $label)
                    <li>{{ $label }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('letters.activity.update', $letterRequest) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="purpose_title">Nama Kegiatan / Keperluan *</label>
                <input id="purpose_title" type="text" name="purpose_title" class="form-control" value="{{ old('purpose_title', $letterRequest->purpose_title) }}" required>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="event_date">Tanggal Kegiatan</label>
                    <input id="event_date" type="date" name="event_date" class="form-control" value="{{ old('event_date', $letterRequest->event_date?->format('Y-m-d')) }}">
                </div>
                <div class="form-group">
                    <label for="destination_party">Pihak / Instansi Tujuan</label>
                    <input id="destination_party" type="text" name="destination_party" class="form-control" value="{{ old('destination_party', $letterRequest->destination_party) }}">
                </div>
            </div>

            <h2 style="margin-top:1.25rem;">Lengkapi / Ganti Dokumen Wajib</h2>
            @foreach ($requiredDocuments as $docType => $label)
                @php $existing = $attachmentsByType->get($docType); @endphp
                <div class="form-group">
                    <label for="doc_{{ $docType }}">
                        {{ $label }}
                        @if ($existing)
                            <span class="badge badge-green">Sudah diunggah</span>
                        @else
                            <span class="badge badge-red">Kurang — Wajib dilengkapi</span>
                        @endif
                    </label>
                    @if ($existing)
                        <div class="muted" style="margin-bottom:.3rem;font-size:.82rem;">
                            File saat ini: <span class="mono">{{ $existing->original_name }}</span> —
                            <a href="{{ route('attachments.download', $existing) }}">Unduh</a>
                            (unggah ulang jika ingin mengganti).
                        </div>
                    @endif
                    <input id="doc_{{ $docType }}" type="file" name="documents[{{ $docType }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            @endforeach

            <div class="actions">
                <button type="submit" class="btn btn-primary">Kirim Ulang Pengajuan</button>
                <a href="{{ route('letters.show', $letterRequest) }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
