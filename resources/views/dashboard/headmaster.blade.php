@extends('layouts.app')

@section('title', 'Dashboard ACC Kepala Sekolah')

@section('content')
    <div class="card">
        <h1>Dashboard ACC Kepala Sekolah (FR-04)</h1>
        <p class="muted" style="margin:0;">Tinjau dan lakukan <em>batch approval</em> pengajuan yang sudah memiliki nomor surat SRIKANDI. Pengingat eskalasi dipicu otomatis apabila antrean melewati <strong>&gt; {{ $slaHours }} jam</strong>.</p>
    </div>

    <div class="grid grid-4" style="margin-bottom:1.25rem;">
        <div class="card" style="margin:0;">
            <div class="stat-label">Total Menunggu ACC</div>
            <div class="stat-value">{{ $waitingApproval->count() }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Melewati SLA (&gt; {{ $slaHours }} jam)</div>
            <div class="stat-value" style="color:{{ $slaBreachedCount > 0 ? '#991b1b' : '#166534' }};">{{ $slaBreachedCount }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Dalam Batas SLA</div>
            <div class="stat-value">{{ max(0, $waitingApproval->count() - $slaBreachedCount) }}</div>
        </div>
        <div class="card" style="margin:0;">
            <div class="stat-label">Pengingat Belum Dibaca</div>
            <div class="stat-value">{{ $unreadReminders->count() }}</div>
        </div>
    </div>

    @if ($unreadReminders->isNotEmpty())
        <div class="card" style="border-color:#fca5a5;background:#fef2f2;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.75rem;">
                <h2 style="margin:0;color:#991b1b;">Pengingat / Eskalasi SLA (&gt; {{ $slaHours }} jam)</h2>
                <form method="POST" action="{{ route('headmaster.reminders.read') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Tandai Sudah Dibaca</button>
                </form>
            </div>
            <ul style="margin:.6rem 0 0 1.25rem;padding:0;color:#7f1d1d;">
                @foreach ($unreadReminders as $notification)
                    <li style="margin-bottom:.3rem;">
                        {{ $notification->data['message'] ?? 'Pengajuan menunggu ACC melewati batas SLA.' }}
                        <span class="muted">({{ $notification->created_at?->format('d/m/Y H:i') }})</span>
                    </li>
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
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.75rem;margin-bottom:.75rem;">
            <h2 style="margin:0;">Antrean Siap ACC (Batch Approval)</h2>
            @if ($waitingApproval->isNotEmpty())
                <div class="actions">
                    <button type="button" class="btn btn-secondary btn-sm" id="select-sla-btn">Pilih Melewati SLA</button>
                    <button type="button" class="btn btn-secondary btn-sm" id="select-all-btn">Pilih Semua</button>
                    <button type="button" class="btn btn-secondary btn-sm" id="clear-all-btn">Kosongkan</button>
                </div>
            @endif
        </div>

        @if ($waitingApproval->isEmpty())
            <p class="muted" style="margin:0;">Tidak ada pengajuan yang menunggu ACC Kepala Sekolah saat ini.</p>
        @else
            <form method="POST" action="{{ route('headmaster.batch-approve') }}">
                @csrf
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:48px;">Pilih</th>
                                <th>Tracking</th>
                                <th>Jenis</th>
                                <th>Siswa</th>
                                <th>Keperluan / Batch</th>
                                <th>No. SRIKANDI</th>
                                <th>Masuk Antrean</th>
                                <th>Indikator SLA</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($waitingApproval as $item)
                                @php $breached = $item->isHeadmasterSlaBreached($slaHours); @endphp
                                <tr>
                                    <td>
                                        <input type="checkbox"
                                               name="request_ids[]"
                                               value="{{ $item->id }}"
                                               data-breached="{{ $breached ? '1' : '0' }}"
                                               @checked(in_array($item->id, array_map('intval', old('request_ids', [])), true))>
                                    </td>
                                    <td class="mono"><a href="{{ route('letters.show', $item) }}">{{ $item->tracking_code }}</a></td>
                                    <td>{{ $item->service_type->shortLabel() }}</td>
                                    <td>
                                        {{ $item->student->full_name }}
                                        <div class="muted mono">{{ $item->student->nisn }}</div>
                                    </td>
                                    <td>
                                        {{ $item->purpose_title }}
                                        @if ($item->batch)
                                            <div class="muted mono">{{ $item->batch->batch_code }}</div>
                                        @endif
                                    </td>
                                    <td class="mono">{{ $item->srikandi_number ?? '—' }}</td>
                                    <td>{{ $item->srikandi_requested_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>
                                        @if ($breached)
                                            <span class="badge badge-red">Eskalasi &gt; {{ $slaHours }} jam</span>
                                        @else
                                            <span class="badge badge-green">Dalam SLA</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="form-group" style="margin-top:1rem;">
                    <label for="audit-note">Catatan Audit Persetujuan (opsional)</label>
                    <input id="audit-note" type="text" name="note" class="form-control" value="{{ old('note') }}" placeholder="Contoh: Disetujui kolektif pada rapat evaluasi pagi; lanjut TTE di SRIKANDI.">
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">ACC Terpilih → Menunggu TTE (Eksternal SRIKANDI)</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Riwayat Persetujuan Terbaru</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tracking</th>
                        <th>Jenis</th>
                        <th>Siswa</th>
                        <th>No. SRIKANDI</th>
                        <th>Waktu ACC</th>
                        <th>Status Terkini</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentlyApproved as $item)
                        <tr>
                            <td class="mono"><a href="{{ route('letters.show', $item) }}">{{ $item->tracking_code }}</a></td>
                            <td>{{ $item->service_type->shortLabel() }}</td>
                            <td>{{ $item->student->full_name }}</td>
                            <td class="mono">{{ $item->srikandi_number ?? '—' }}</td>
                            <td>{{ $item->headmaster_approved_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td><span class="badge {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada riwayat persetujuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const checkboxes = () => document.querySelectorAll('input[name="request_ids[]"]');
        const slaBtn = document.getElementById('select-sla-btn');
        const allBtn = document.getElementById('select-all-btn');
        const clearBtn = document.getElementById('clear-all-btn');
        if (slaBtn) slaBtn.addEventListener('click', () => checkboxes().forEach(cb => cb.checked = cb.dataset.breached === '1'));
        if (allBtn) allBtn.addEventListener('click', () => checkboxes().forEach(cb => cb.checked = true));
        if (clearBtn) clearBtn.addEventListener('click', () => checkboxes().forEach(cb => cb.checked = false));
    </script>
@endsection
