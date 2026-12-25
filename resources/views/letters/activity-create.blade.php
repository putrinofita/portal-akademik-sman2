@extends('layouts.app')

@section('title', 'Ajukan SKSA Kegiatan')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Form Pengajuan SKSA Kegiatan Sekolah (Pola A)</h1>
                <p class="muted" style="margin:0;">Semua dokumen wajib diverifikasi sebelum masuk antrean TU. Jika ada berkas kurang, sistem menolak pengiriman sementara (<code class="mono">rejected_incomplete</code>), menampilkan daftar kekurangan, dan mencatat log perbaikan.</p>
            </div>
            <a href="{{ route('letters.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (auth()->user()->hasRole('student') && (! $student || ! $student->isActive()))
        <div class="alert alert-danger">
            <strong>Pengajuan Diblokir (FR-02):</strong>
            {{ $student?->eligibilityMessage(App\Enums\ServiceType::Activity) ?? 'Akun Anda belum tertaut ke data master siswa.' }}
        </div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('letters.activity.store') }}" enctype="multipart/form-data">
            @csrf

            @if (auth()->user()->hasRole('student') && $student)
                <div class="alert alert-info">
                    <strong>Data Auto-Fill Master Siswa:</strong>
                    {{ $student->full_name }} · NISN <span class="mono">{{ $student->nisn }}</span> · {{ $student->rombel }} · Status: <strong>{{ $student->status->label() }}</strong>
                </div>
            @elseif (auth()->user()->hasRole('tu', 'admin'))
                <div class="form-group">
                    <label for="student_id">Pilih Siswa Aktif</label>
                    <select id="student_id" name="student_id" class="form-control" required>
                        <option value="">-- Pilih Siswa Aktif --</option>
                        @foreach ($activeStudents as $opt)
                            <option value="{{ $opt->id }}" @selected((string) old('student_id') === (string) $opt->id)>
                                {{ $opt->full_name }} — {{ $opt->nisn }} ({{ $opt->rombel }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="form-group">
                <label for="purpose_title">Nama Kegiatan / Keperluan *</label>
                <input id="purpose_title" type="text" name="purpose_title" class="form-control" value="{{ old('purpose_title') }}" required placeholder="Contoh: Delegasi Olimpiade Sains Kabupaten 2026">
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="event_date">Tanggal Kegiatan</label>
                    <input id="event_date" type="date" name="event_date" class="form-control" value="{{ old('event_date') }}">
                </div>
                <div class="form-group">
                    <label for="destination_party">Pihak / Instansi Tujuan</label>
                    <input id="destination_party" type="text" name="destination_party" class="form-control" value="{{ old('destination_party') }}" placeholder="Contoh: Panitia OSN Kabupaten Probolinggo">
                </div>
            </div>

            <h2 style="margin-top:1.25rem;">Dokumen Wajib (disimpan di disk privat <code class="mono">local</code>)</h2>
            <p class="muted" style="margin-top:0;">Format: PDF, JPG, JPEG, atau PNG (maks. 2 MB per file). Anda dapat menguji loop <code class="mono">rejected_incomplete</code> dengan mengosongkan salah satu berkas.</p>

            @foreach ($requiredDocuments as $docType => $label)
                <div class="form-group">
                    <label for="doc_{{ $docType }}">{{ $label }} <span class="badge badge-amber">Wajib</span></label>
                    <input id="doc_{{ $docType }}" type="file" name="documents[{{ $docType }}]" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            @endforeach

            <div class="actions">
                <button type="submit" class="btn btn-primary" @disabled(auth()->user()->hasRole('student') && (! $student || ! $student->isActive()))>Kirim Pengajuan SKSA</button>
                <a href="{{ route('letters.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
