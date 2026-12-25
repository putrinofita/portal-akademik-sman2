@extends('layouts.app')

@section('title', 'Detail Pengajuan '.$letterRequest->tracking_code)

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>{{ $letterRequest->purpose_title }}</h1>
                <p class="muted" style="margin:0;">
                    Tracking: <strong class="mono">{{ $letterRequest->tracking_code }}</strong> ·
                    {{ $letterRequest->service_type->label() }} ·
                    <span class="badge {{ $letterRequest->status->badgeClasses() }}">{{ $letterRequest->status->label() }}</span>
                    @if ($letterRequest->status->isExternalSrikandi())
                        <span class="badge badge-amber">Eksternal (SRIKANDI)</span>
                    @elseif ($letterRequest->status->scope() === 'exception')
                        <span class="badge badge-red">Pengecualian</span>
                    @else
                        <span class="badge badge-blue">Internal Sekolah</span>
                    @endif
                </p>
            </div>
            <div class="actions">
                @can('resubmit', $letterRequest)
                    <a href="{{ route('letters.activity.edit', $letterRequest) }}" class="btn btn-primary">Perbaiki &amp; Kirim Ulang Berkas</a>
                @endcan
                <a href="{{ route('letters.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
            </div>
        </div>
    </div>

    @if ($letterRequest->status === App\Enums\LetterRequestStatus::RejectedIncomplete && $missingDocuments !== [])
        <div class="alert alert-danger">
            <strong>Kekurangan Dokumen Wajib (Loop Perbaikan):</strong>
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

    <div class="grid grid-2">
        <div class="card">
            <h2>Informasi Pengajuan &amp; Siswa</h2>
            <table>
                <tbody>
                    <tr><th>Siswa</th><td>{{ $letterRequest->student->full_name }} <div class="muted mono">{{ $letterRequest->student->nisn }} / {{ $letterRequest->student->rombel }}</div></td></tr>
                    <tr><th>Status Siswa</th><td><span class="badge {{ $letterRequest->student->status->badgeClasses() }}">{{ $letterRequest->student->status->label() }}</span></td></tr>
                    <tr><th>Tanggal Kegiatan</th><td>{{ $letterRequest->event_date?->format('d/m/Y') ?? '—' }}</td></tr>
                    <tr><th>Tujuan</th><td>{{ $letterRequest->destination_party ?? '—' }}</td></tr>
                    <tr><th>Nomor SRIKANDI</th><td class="mono">{{ $letterRequest->srikandi_number ?? 'Belum diinput' }}</td></tr>
                    @if ($letterRequest->archive)
                        <tr>
                            <th>Arsip / Serah Terima</th>
                            <td>
                                <span class="mono">{{ $letterRequest->archive->letter_number }}</span>
                                @if ($letterRequest->archive->handed_over_at)
                                    <div class="muted">Diterima oleh {{ $letterRequest->archive->received_by_name }} ({{ $letterRequest->archive->handed_over_at->format('d/m/Y H:i') }})</div>
                                @else
                                    <div class="muted">Siap cetak / belum diserahkan.</div>
                                @endif
                                @if (auth()->user()->hasRole('tu', 'operator', 'headmaster', 'curriculum', 'admin'))
                                    <div class="actions" style="margin-top:.35rem;">
                                        <a href="{{ route('archives.show', $letterRequest->archive) }}" class="btn btn-secondary btn-sm">Detail Arsip</a>
                                        <a href="{{ route('archives.print', $letterRequest->archive) }}" class="btn btn-secondary btn-sm" target="_blank">Cetak Hard File</a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Lampiran Dokumen (Disk Privat)</h2>
            <table>
                <thead>
                    <tr><th>Dokumen</th><th>Status</th><th>Unduh</th></tr>
                </thead>
                <tbody>
                    @foreach ($requiredDocuments as $docType => $label)
                        @php $att = $attachmentsByType->get($docType); @endphp
                        <tr>
                            <td>
                                {{ $label }}
                                @if ($att)
                                    <div class="muted mono" style="font-size:.78rem;">{{ $att->original_name }} ({{ number_format($att->size_bytes / 1024, 1) }} KB)</div>
                                @endif
                            </td>
                            <td>
                                @if ($att && $att->verified_at)
                                    <span class="badge badge-green">Terverifikasi TU</span>
                                @elseif ($att)
                                    <span class="badge badge-blue">Terunggah</span>
                                @else
                                    <span class="badge badge-red">Kurang</span>
                                @endif
                            </td>
                            <td>
                                @if ($att)
                                    @can('download', $att)
                                        <a href="{{ route('attachments.download', $att) }}" class="btn btn-secondary btn-sm">Unduh</a>
                                    @endcan
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Alur Status (Internal Sekolah vs Eksternal SRIKANDI)</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:.6rem;">
            @foreach ($timelineSteps as $idx => $step)
                @php
                    $isCurrent = $letterRequest->status === $step['status'];
                    $visited = $letterRequest->statusLogs->contains(fn ($log) => $log->to_status === $step['status']);
                    $isExternal = $step['status']->isExternalSrikandi();
                    $borderColor = $isCurrent ? '#1e3a8a' : ($visited ? '#16a34a' : '#e2e8f0');
                    $bgColor = $isCurrent ? '#eff6ff' : ($visited ? '#f0fdf4' : '#f8fafc');
                @endphp
                <div style="border:2px solid {{ $borderColor }};background:{{ $bgColor }};border-radius:.6rem;padding:.65rem;">
                    <div style="font-size:.72rem;font-weight:700;color:#475569;">Langkah {{ $idx + 1 }}</div>
                    <div style="font-size:.86rem;font-weight:600;margin:.15rem 0;">{{ $step['label'] }}</div>
                    @if ($isExternal)
                        <span class="badge badge-amber">Eksternal</span>
                    @else
                        <span class="badge badge-blue">Internal</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if (! $letterRequest->status->isTerminal())
        @php
            $canTu = Gate::allows('validateByTu', $letterRequest);
            $canHeadmaster = Gate::allows('approveByHeadmaster', $letterRequest);
            $status = $letterRequest->status;
        @endphp
        @if ($canTu || $canHeadmaster)
            <div class="card">
                <h2>Tindakan Workflow</h2>
                @if ($canTu && $status === App\Enums\LetterRequestStatus::Submitted)
                    <div class="grid grid-2">
                        <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                            @csrf
                            <input type="hidden" name="target_status" value="tu_validated">
                            <div class="form-group">
                                <label>Catatan Validasi TU (opsional)</label>
                                <input type="text" name="note" class="form-control" placeholder="Semua berkas sesuai & lengkap">
                            </div>
                            <button type="submit" class="btn btn-primary">Validasi Berkas (Internal)</button>
                        </form>
                        <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                            @csrf
                            <input type="hidden" name="target_status" value="rejected_incomplete">
                            <div class="form-group">
                                <label>Alasan Penolakan / Kekurangan</label>
                                <input type="text" name="note" class="form-control" required placeholder="Contoh: Scan izin orang tua tidak terbaca">
                            </div>
                            <button type="submit" class="btn btn-secondary">Kembalikan (rejected_incomplete)</button>
                        </form>
                    </div>
                @elseif ($canTu && $status === App\Enums\LetterRequestStatus::TuValidated)
                    <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                        @csrf
                        <input type="hidden" name="target_status" value="waiting_srikandi_number">
                        <p class="muted" style="margin-top:0;">Kirim data ini ke antrean manual penomoran SRIKANDI (status eksternal).</p>
                        <button type="submit" class="btn btn-primary">Tandai Menunggu Nomor SRIKANDI (Eksternal)</button>
                    </form>
                @elseif ($canTu && $status === App\Enums\LetterRequestStatus::WaitingSrikandiNumber)
                    <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                        @csrf
                        <input type="hidden" name="target_status" value="waiting_headmaster_acc">
                        <div class="form-group">
                            <label>Input Balik Nomor Surat SRIKANDI (wajib &amp; unik) *</label>
                            <input type="text" name="srikandi_number" class="form-control mono" required placeholder="Contoh: DEMO/SKSA/2026/010">
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Nomor &amp; Kirim ke ACC Kepala Sekolah</button>
                    </form>
                @elseif ($canHeadmaster && $status === App\Enums\LetterRequestStatus::WaitingHeadmasterAcc)
                    <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                        @csrf
                        <input type="hidden" name="target_status" value="waiting_tte">
                        <div class="form-group">
                            <label>Catatan ACC Kepala Sekolah (opsional)</label>
                            <input type="text" name="note" class="form-control" placeholder="Disetujui untuk proses TTE di SRIKANDI">
                        </div>
                        <button type="submit" class="btn btn-primary">ACC Kepala Sekolah → Menunggu TTE (Eksternal)</button>
                    </form>
                @elseif ($canTu && $status === App\Enums\LetterRequestStatus::WaitingTte)
                    <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                        @csrf
                        <input type="hidden" name="target_status" value="archived_ready_print">
                        <p class="muted" style="margin-top:0;">Konfirmasi TTE manual di SRIKANDI telah selesai. Sistem akan membuat record arsip otomatis.</p>
                        <button type="submit" class="btn btn-primary">Arsipkan Otomatis &amp; Tandai Siap Cetak</button>
                    </form>
                @elseif ($canTu && $status === App\Enums\LetterRequestStatus::ArchivedReadyPrint)
                    <form method="POST" action="{{ route('letters.transition', $letterRequest) }}">
                        @csrf
                        <input type="hidden" name="target_status" value="completed">
                        <div class="form-group">
                            <label>Nama Penerima Serah Terima *</label>
                            <input type="text" name="received_by_name" class="form-control" required placeholder="Nama siswa / wali penerima">
                        </div>
                        <button type="submit" class="btn btn-primary">Catat Serah Terima &amp; Selesaikan</button>
                    </form>
                @else
                    <p class="muted" style="margin:0;">Tidak ada tindakan untuk peran Anda pada status ini.</p>
                @endif
            </div>
        @endif
    @endif

    <div class="card">
        <h2>Riwayat Log Status (<code class="mono">letter_status_logs</code>)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Dari</th>
                        <th>Menjadi</th>
                        <th>Lingkup</th>
                        <th>Aktor</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($letterRequest->statusLogs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="mono">{{ $log->from_status?->value ?? '—' }}</td>
                            <td><span class="badge {{ $log->to_status->badgeClasses() }}">{{ $log->to_status->label() }}</span></td>
                            <td>{{ $log->to_status->scopeLabel() }}</td>
                            <td>{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td>{{ $log->note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada catatan log status.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
