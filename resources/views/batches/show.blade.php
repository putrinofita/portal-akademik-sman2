@extends('layouts.app')

@section('title', 'Batch '.$batch->batch_code)

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Batch <span class="mono">{{ $batch->batch_code }}</span></h1>
                <p class="muted" style="margin:0;">
                    {{ $batch->service_type->label() }} · Periode: <strong>{{ $batch->period_label }}</strong> ·
                    Tenggat: {{ $batch->deadline_at?->format('d/m/Y') ?? '—' }} ·
                    <span class="badge badge-blue">{{ $batch->status->label() }}</span>
                </p>
            </div>
            <div class="actions">
                @can('manage', $batch)
                    @if ($eligibleRequests->isNotEmpty())
                        <a href="{{ route('batches.export', [$batch, 'csv']) }}" class="btn btn-primary">Ekspor CSV (SRIKANDI)</a>
                        <a href="{{ route('batches.export', [$batch, 'xlsx']) }}" class="btn btn-primary">Ekspor XLSX (SRIKANDI)</a>
                    @endif
                @endcan
                <a href="{{ route('batches.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
    </div>

    <div class="alert alert-info">
        <strong>Alur Semi-Otomatis SRIKANDI:</strong> Unduh file CSV/XLSX di atas → lakukan penomoran resmi secara manual di aplikasi pemerintah SRIKANDI → input balik <code class="mono">srikandi_number</code> pada tabel di bawah (validasi <code class="mono">UNIQUE</code> transaksional).
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Daftar Siswa Aktif dalam Batch ({{ $eligibleRequests->count() }})</h2>
        @if ($eligibleRequests->isEmpty())
            <p class="muted">Tidak ada siswa aktif pada batch ini.</p>
        @else
            <form method="POST" action="{{ route('batches.srikandi-numbers.store', $batch) }}">
                @csrf
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Tracking</th>
                                <th>Siswa</th>
                                <th>Rombel</th>
                                <th>Status</th>
                                <th>Nomor Surat SRIKANDI (Input Balik)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($eligibleRequests as $req)
                                <tr>
                                    <td class="mono"><a href="{{ route('letters.show', $req) }}">{{ $req->tracking_code }}</a></td>
                                    <td>
                                        <strong>{{ $req->student->full_name }}</strong>
                                        <div class="muted mono">{{ $req->student->nisn }} / {{ $req->student->nik }}</div>
                                    </td>
                                    <td>{{ $req->student->rombel }}</td>
                                    <td>
                                        <span class="badge {{ $req->status->badgeClasses() }}">{{ $req->status->label() }}</span>
                                        <div class="muted" style="font-size:.76rem;">{{ $req->status->scopeLabel() }}</div>
                                    </td>
                                    <td style="min-width:240px;">
                                        @if (Gate::allows('manage', $batch) && in_array($req->status, [App\Enums\LetterRequestStatus::TuValidated, App\Enums\LetterRequestStatus::WaitingSrikandiNumber, App\Enums\LetterRequestStatus::WaitingHeadmasterAcc], true))
                                            <input type="text"
                                                   name="numbers[{{ $req->id }}]"
                                                   class="form-control mono"
                                                   value="{{ old('numbers.'.$req->id, $req->srikandi_number) }}"
                                                   placeholder="Contoh: DEMO/PKH/2026/002">
                                        @else
                                            <span class="mono">{{ $req->srikandi_number ?? '—' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @can('manage', $batch)
                    <div class="actions" style="margin-top:1rem;">
                        <button type="submit" class="btn btn-primary">Simpan Nomor Surat SRIKANDI</button>
                    </div>
                @endcan
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Siswa Dikecualikan Otomatis — <code class="mono">excluded_inactive</code> ({{ $excludedRequests->count() }})</h2>
        @if ($excludedRequests->isEmpty())
            <p class="muted" style="margin:0;">Tidak ada siswa yang dikecualikan pada batch ini.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tracking</th>
                            <th>Siswa</th>
                            <th>Status Master</th>
                            <th>Status Pengajuan</th>
                            <th>Alasan Pengecualian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($excludedRequests as $req)
                            @php
                                $reasonLog = $req->statusLogs->where('to_status', App\Enums\LetterRequestStatus::ExcludedInactive)->last();
                            @endphp
                            <tr>
                                <td class="mono"><a href="{{ route('letters.show', $req) }}">{{ $req->tracking_code }}</a></td>
                                <td>
                                    <strong>{{ $req->student->full_name }}</strong>
                                    <div class="muted mono">{{ $req->student->nisn }}</div>
                                </td>
                                <td><span class="badge {{ $req->student->status->badgeClasses() }}">{{ $req->student->status->label() }}</span></td>
                                <td><span class="badge badge-red">{{ $req->status->label() }}</span></td>
                                <td>{{ $reasonLog?->note ?? $req->student->eligibilityMessage($req->service_type) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
