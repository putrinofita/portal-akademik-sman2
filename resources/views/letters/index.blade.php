@extends('layouts.app')

@section('title', 'Daftar Pengajuan SKSA')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Daftar Pengajuan &amp; Pelacakan Status (FR-05)</h1>
                <p class="muted" style="margin:0;">Status <strong>Internal Sekolah</strong> dipisahkan secara eksplisit dari status <strong>Eksternal (SRIKANDI)</strong>.</p>
            </div>
            @can('create', App\Models\LetterRequest::class)
                <a href="{{ route('letters.activity.create') }}" class="btn btn-primary">Ajukan SKSA Kegiatan</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('letters.index') }}" class="actions" style="margin-bottom:1rem;">
            <select class="form-control" style="max-width:220px;" name="scope">
                <option value="">Semua Lingkup</option>
                <option value="internal" @selected($scopeFilter === 'internal')>Internal Sekolah</option>
                <option value="external" @selected($scopeFilter === 'external')>Eksternal (SRIKANDI)</option>
            </select>
            <select class="form-control" style="max-width:280px;" name="status">
                <option value="">Semua Status</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($statusFilter !== '' || $scopeFilter !== '')
                <a href="{{ route('letters.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tracking</th>
                        <th>Layanan</th>
                        <th>Siswa</th>
                        <th>Keperluan</th>
                        <th>No. SRIKANDI</th>
                        <th>Status</th>
                        <th>Lingkup</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $item)
                        <tr>
                            <td class="mono">{{ $item->tracking_code }}</td>
                            <td>{{ $item->service_type->shortLabel() }}</td>
                            <td>
                                {{ $item->student->full_name }}
                                <div class="muted mono">{{ $item->student->nisn }}</div>
                            </td>
                            <td>{{ $item->purpose_title }}</td>
                            <td class="mono">{{ $item->srikandi_number ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span>
                                @if ($item->isHeadmasterSlaBreached())
                                    <div style="margin-top:.2rem;"><span class="badge badge-red">SLA &gt; {{ config('portal.headmaster_sla_hours') }} jam</span></div>
                                @endif
                            </td>
                            <td>
                                @if ($item->status->isExternalSrikandi())
                                    <span class="badge badge-amber">Eksternal (SRIKANDI)</span>
                                @elseif ($item->status->scope() === 'exception')
                                    <span class="badge badge-red">Pengecualian</span>
                                @else
                                    <span class="badge badge-blue">Internal Sekolah</span>
                                @endif
                            </td>
                            <td><a class="btn btn-secondary btn-sm" href="{{ route('letters.show', $item) }}">Detail / Timeline</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">Belum ada pengajuan surat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">{{ $requests->links() }}</div>
    </div>
@endsection
