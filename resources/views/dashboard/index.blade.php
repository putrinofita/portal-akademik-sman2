@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    {{-- Welcome Hero Banner --}}
    <div class="hero-banner">
        <div>
            <div class="hero-eyebrow">Selamat Datang, 👋</div>
            <div class="hero-name">{{ $user->name }}!</div>
            <p class="hero-sub">
                Peran: <strong>{{ $user->role->label() }}</strong> · Pantau layanan SKSA Kegiatan, Batch PKH/PIP, dan staging SRIKANDI {{ config('portal.school_name') }}.
            </p>
        </div>
        <svg class="hero-art" viewBox="0 0 240 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <ellipse cx="130" cy="108" rx="95" ry="9" fill="#c9ddfc" opacity="0.7"/>
            <path d="M55 82c-8-14-4-30 2-36 8 8 10 24 2 36z" fill="#34c759"/>
            <path d="M57 82c10-12 22-18 28-14-2 12-14 20-28 14z" fill="#22c55e"/>
            <path d="M56 82c-12-8-22-10-26-4 4 10 16 14 26 4z" fill="#16a34a"/>
            <rect x="40" y="78" width="32" height="28" rx="5" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.5"/>
            <rect x="37" y="75" width="38" height="6" rx="3" fill="#e2e8f0"/>
            <rect x="92" y="74" width="108" height="16" rx="4" fill="#1668e3"/>
            <rect x="98" y="77" width="96" height="10" rx="2" fill="#e8f1ff"/>
            <rect x="102" y="57" width="96" height="16" rx="4" fill="#f59e0b"/>
            <rect x="108" y="60" width="84" height="10" rx="2" fill="#fff7e6"/>
            <rect x="96" y="40" width="104" height="16" rx="4" fill="#2563eb"/>
            <rect x="102" y="43" width="92" height="10" rx="2" fill="#dbeafe"/>
            <path d="M196 22c4-3 8-1 10 2 2-3 6-5 10-2" stroke="#64748b" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M214 34c3-2 6-1 8 2 1-2 4-4 7-2" stroke="#94a3b8" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
    </div>

    {{-- 5 Pastel-Icon KPI Cards --}}
    <div class="grid grid-5" style="margin-bottom:1.2rem;">
        <div class="kpi-card">
            <div class="kpi-icon kpi-blue">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <div class="kpi-meta">
                <div class="kpi-label">Siswa Aktif</div>
                <div class="kpi-num">{{ $summary['students_active'] }}</div>
                <div class="kpi-sub sub-blue">{{ $summary['students_inactive'] }} non-aktif</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon kpi-green">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path></svg>
            </div>
            <div class="kpi-meta">
                <div class="kpi-label">Total Pengajuan</div>
                <div class="kpi-num">{{ $summary['requests_total'] }}</div>
                <div class="kpi-sub sub-green">{{ $summary['requests_completed'] }} selesai</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon kpi-purple">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
            </div>
            <div class="kpi-meta">
                <div class="kpi-label">Batch PKH/PIP</div>
                <div class="kpi-num">{{ $summary['batches_total'] }}</div>
                <div class="kpi-sub sub-purple">{{ $summary['archives_total'] }} terarsip</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon kpi-amber">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15.5 14"></polyline></svg>
            </div>
            <div class="kpi-meta">
                <div class="kpi-label">Eksternal SRIKANDI</div>
                <div class="kpi-num">{{ $summary['requests_external'] }}</div>
                <div class="kpi-sub sub-amber">Nomor / TTE</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon kpi-rose">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
            </div>
            <div class="kpi-meta">
                <div class="kpi-label">Antrean ACC</div>
                <div class="kpi-num">{{ $summary['requests_waiting_acc'] }}</div>
                <div class="kpi-sub sub-rose">{{ $summary['requests_sla_breached'] }} lewat SLA &gt;48j</div>
            </div>
        </div>
    </div>

    {{-- Middle 2-Column Row: Recent Requests + Notice Board --}}
    <div class="grid grid-main" style="margin-bottom:1.2rem;">
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h2 class="card-title">Pengajuan Surat Terbaru</h2>
                <a class="card-link" href="{{ route('letters.index') }}">Lihat Semua →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tracking</th>
                            <th>Layanan</th>
                            <th>Siswa</th>
                            <th>No. SRIKANDI</th>
                            <th>Status</th>
                            <th>Lingkup</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentRequests as $item)
                            <tr>
                                <td class="mono"><a href="{{ route('letters.show', $item) }}" style="font-weight:600;text-decoration:none;">{{ $item->tracking_code }}</a></td>
                                <td>{{ $item->service_type->shortLabel() }}</td>
                                <td>
                                    <strong>{{ $item->student->full_name }}</strong>
                                    <div class="muted mono" style="font-size:.75rem;">{{ $item->student->nisn }}</div>
                                </td>
                                <td class="mono">{{ $item->srikandi_number ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span>
                                    @if ($item->isHeadmasterSlaBreached())
                                        <div style="margin-top:.2rem;"><span class="badge badge-red">SLA &gt; {{ config('portal.headmaster_sla_hours') }}j</span></div>
                                    @endif
                                </td>
                                <td class="muted" style="font-size:.78rem;">{{ $item->status->scopeLabel() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">Belum ada data pengajuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h2 class="card-title">Papan Pemberitahuan</h2>
                <a class="card-link" href="{{ route('letters.index', ['scope' => 'external']) }}">Cek SRIKANDI →</a>
            </div>
            <div class="notice-list">
                @foreach ($notices as $notice)
                    @php
                        $toneClass = $notice['tone'] === 'red' ? 'kpi-rose' : ($notice['tone'] === 'amber' ? 'kpi-amber' : 'kpi-blue');
                    @endphp
                    <a class="notice-item" href="{{ $notice['url'] }}">
                        <div class="notice-icon {{ $toneClass }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>
                        </div>
                        <div style="min-width:0;">
                            <div class="notice-title">{{ $notice['title'] }}</div>
                            <div class="notice-body">{{ $notice['body'] }}</div>
                            <div class="notice-date">{{ $notice['date'] }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Bottom 3-Column Row: Calendar + Quick Access + Status Donut Chart --}}
    <div class="grid grid-3">
        {{-- Calendar --}}
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h2 class="card-title">Kalender Layanan</h2>
                <span class="muted" style="font-size:.76rem;">Bulan Ini</span>
            </div>
            <div class="cal-month">{{ $calendar['label'] }}</div>
            <div class="cal-grid">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)
                    <div class="cal-dow">{{ $dow }}</div>
                @endforeach
                @php
                    $leading = $calendar['start_weekday'] - 1;
                    $prevStart = $calendar['prev_month_days'] - $leading + 1;
                @endphp
                @for ($i = 0; $i < $leading; $i++)
                    <div class="cal-day muted-day">{{ $prevStart + $i }}</div>
                @endfor
                @for ($day = 1; $day <= $calendar['days_in_month']; $day++)
                    @php
                        $colPos = ($leading + $day) % 7;
                        $classes = ['cal-day'];
                        if ($day === $calendar['today']) $classes[] = 'today';
                        elseif ($colPos === 0) $classes[] = 'sun';
                        if (in_array($day, $calendar['deadline_days'], true)) $classes[] = 'has-deadline';
                        elseif (in_array($day, $calendar['event_days'], true)) $classes[] = 'has-event';
                    @endphp
                    <div class="{{ implode(' ', $classes) }}">{{ $day }}</div>
                @endfor
                @php
                    $totalCells = $leading + $calendar['days_in_month'];
                    $trailing = (7 - ($totalCells % 7)) % 7;
                @endphp
                @for ($t = 1; $t <= $trailing; $t++)
                    <div class="cal-day muted-day">{{ $t }}</div>
                @endfor
            </div>
        </div>

        {{-- Quick Access Tiles --}}
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h2 class="card-title">Akses Cepat</h2>
            </div>
            <div class="qa-grid">
                @if ($user->hasRole('student'))
                    <a class="qa-tile qa-blue" href="{{ route('letters.activity.create') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
                        Ajukan SKSA
                    </a>
                    <a class="qa-tile qa-green" href="{{ route('student.dashboard') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"></circle><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"></path></svg>
                        Profil Siswa
                    </a>
                    <a class="qa-tile qa-purple" href="{{ route('letters.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6"></path></svg>
                        Status Surat
                    </a>
                @else
                    <a class="qa-tile qa-blue" href="{{ route('letters.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8"></path></svg>
                        Pengajuan
                    </a>
                    @if ($user->hasRole('tu', 'operator', 'headmaster', 'admin'))
                        <a class="qa-tile qa-green" href="{{ route('batches.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                            Batch PKH/PIP
                        </a>
                    @endif
                    @if ($user->hasRole('operator', 'tu', 'admin'))
                        <a class="qa-tile qa-purple" href="{{ route('students.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                            Master Siswa
                        </a>
                        <a class="qa-tile qa-amber" href="{{ route('students.lookup') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.35-4.35"></path></svg>
                            Auto-Fill
                        </a>
                    @endif
                    @if ($user->hasRole('headmaster', 'admin'))
                        <a class="qa-tile qa-rose" href="{{ route('headmaster.dashboard') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                            ACC Kepsek
                        </a>
                    @endif
                    @if ($user->hasRole('tu', 'operator', 'headmaster', 'curriculum', 'admin'))
                        <a class="qa-tile qa-teal" href="{{ route('archives.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect></svg>
                            Arsip &amp; Cetak
                        </a>
                    @endif
                    @if ($user->hasRole('curriculum', 'tu', 'operator', 'admin'))
                        <a class="qa-tile qa-amber" href="{{ route('skl.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            SKL (Draft)
                        </a>
                    @endif
                @endif
            </div>
        </div>

        {{-- Status Overview SVG Donut Chart --}}
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <h2 class="card-title">Ringkasan Status</h2>
                <a class="card-link" href="{{ route('letters.index') }}">Detail →</a>
            </div>
            @php
                $radius = 52;
                $circumference = 2 * pi() * $radius;
                $offset = 0;
                $total = max(1, $statusBreakdown['total']);
            @endphp
            <div class="donut-wrap">
                <svg width="142" height="142" viewBox="0 0 140 140" aria-label="Grafik Status Pengajuan">
                    <circle cx="70" cy="70" r="{{ $radius }}" fill="none" stroke="#eef2f7" stroke-width="18"></circle>
                    @if ($statusBreakdown['total'] > 0)
                        @foreach ($statusBreakdown['items'] as $slice)
                            @if ($slice['count'] > 0)
                                @php
                                    $dash = ($slice['count'] / $total) * $circumference;
                                @endphp
                                <circle cx="70" cy="70" r="{{ $radius }}" fill="none"
                                        stroke="{{ $slice['color'] }}"
                                        stroke-width="18"
                                        stroke-dasharray="{{ number_format($dash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                        stroke-dashoffset="{{ number_format(-$offset, 2, '.', '') }}"
                                        transform="rotate(-90 70 70)"></circle>
                                @php $offset += $dash; @endphp
                            @endif
                        @endforeach
                    @endif
                    <text x="70" y="67" text-anchor="middle" font-size="22" font-weight="800" fill="#0f172a">{{ $statusBreakdown['completion_rate'] }}%</text>
                    <text x="70" y="84" text-anchor="middle" font-size="10" font-weight="600" fill="#64748b">Selesai / Arsip</text>
                </svg>

                <div class="donut-legend">
                    @foreach ($statusBreakdown['items'] as $slice)
                        <div class="legend-row">
                            <span class="legend-label">
                                <span class="legend-dot" style="background:{{ $slice['color'] }};"></span>
                                {{ $slice['label'] }}
                            </span>
                            <span class="legend-val">{{ $slice['count'] }} ({{ $slice['pct'] }}%)</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
