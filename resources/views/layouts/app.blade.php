<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Portal Akademik {{ config('portal.school_name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        :root {
            --bg: #f4f7fc;
            --surface: #ffffff;
            --text: #111827;
            --muted: #64748b;
            --border: #e6edf7;
            --primary: #1668e3;
            --primary-dark: #1050b8;
            --primary-soft: #e8f1ff;
            --sidebar-w: 244px;
            --shadow-card: 0 4px 18px rgba(15, 23, 42, .045);
            --radius-card: 16px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', ui-sans-serif, system-ui, -apple-system, Roboto, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--primary); }

        /* Shell Layout */
        .app-shell {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: var(--sidebar-w);
            flex-shrink: 0;
            background: linear-gradient(180deg, #1b72eb 0%, #145cc8 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 40;
            transition: transform .22s ease;
        }
        .sidebar-brand {
            padding: 1.4rem 1.25rem 1.25rem;
            text-align: center;
            text-decoration: none;
            color: #fff;
            display: block;
        }
        .sidebar-emblem {
            width: 52px;
            height: 52px;
            margin: 0 auto .65rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, .16);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sidebar-brand-title {
            font-size: 1.2rem;
            font-weight: 800;
            letter-spacing: .04em;
            line-height: 1.1;
        }
        .sidebar-brand-sub {
            font-size: .74rem;
            color: #dbeafe;
            margin-top: .25rem;
            line-height: 1.3;
        }
        .sidebar-panel {
            flex: 1;
            background: #ffffff;
            color: #334155;
            border-radius: 22px 22px 0 0;
            padding: 1rem .8rem 1rem;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            margin: 0 .35rem;
            box-shadow: 0 -4px 20px rgba(15, 23, 42, .06);
        }
        .side-nav {
            display: flex;
            flex-direction: column;
            gap: .22rem;
            flex: 1;
        }
        .side-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .66rem .9rem;
            border-radius: 11px;
            color: #475569;
            text-decoration: none;
            font-size: .9rem;
            font-weight: 500;
            transition: background .15s ease, color .15s ease;
        }
        .side-link svg { width: 19px; height: 19px; flex-shrink: 0; stroke: currentColor; }
        .side-link:hover {
            background: #f1f5fd;
            color: var(--primary);
        }
        .side-link.active {
            background: var(--primary);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 6px 14px rgba(22, 104, 227, .26);
        }
        .side-divider {
            height: 1px;
            background: #edf2f7;
            margin: .65rem .4rem;
        }
        .side-logout {
            width: 100%;
            border: none;
            background: transparent;
            cursor: pointer;
            text-align: left;
            font-family: inherit;
            color: #475569;
        }
        .side-logout svg { stroke: #ef4444; }
        .side-logout:hover { background: #fef2f2; color: #b91c1c; }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .35);
            z-index: 30;
        }

        /* Main Column */
        .main-col {
            flex: 1;
            min-width: 0;
            margin-left: var(--sidebar-w);
            display: flex;
            flex-direction: column;
        }
        .demo-banner {
            background: #fffbeb;
            color: #92400e;
            border-bottom: 1px solid #fde68a;
            padding: .4rem 1.25rem;
            font-size: .79rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            text-align: center;
        }
        .demo-pill {
            display: inline-block;
            background: #d97706;
            color: #fff;
            font-weight: 700;
            font-size: .68rem;
            padding: .12rem .5rem;
            border-radius: 999px;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            padding: .75rem 1.5rem;
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: .85rem;
            min-width: 0;
        }
        .menu-btn {
            display: none;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #fff;
            color: #334155;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .page-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: .85rem;
        }
        .topbar-search {
            display: flex;
            align-items: center;
            gap: .5rem;
            background: #f1f5f9;
            border-radius: 999px;
            padding: .42rem .95rem;
            width: 240px;
            border: 1px solid transparent;
            transition: border .15s, background .15s;
        }
        .topbar-search:focus-within {
            background: #fff;
            border-color: #93c5fd;
        }
        .topbar-search svg { width: 16px; height: 16px; stroke: #64748b; flex-shrink: 0; }
        .topbar-search input {
            border: none;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: .85rem;
            color: var(--text);
        }
        .bell-link {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #334155;
            text-decoration: none;
            background: #f8fafc;
            border: 1px solid var(--border);
        }
        .bell-link:hover { background: var(--primary-soft); color: var(--primary); }
        .bell-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            min-width: 18px;
            height: 18px;
            border-radius: 999px;
            background: var(--primary);
            color: #fff;
            font-size: .68rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            border: 2px solid #fff;
        }
        .profile-chip {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .25rem .45rem .25rem .25rem;
            border-radius: 999px;
            text-decoration: none;
            color: inherit;
        }
        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 999px;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
            font-weight: 700;
            font-size: .85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e0e7ff;
            flex-shrink: 0;
        }
        .profile-meta { line-height: 1.2; }
        .profile-name { font-size: .84rem; font-weight: 700; color: #0f172a; }
        .profile-role { font-size: .72rem; color: var(--muted); }

        .container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 1.35rem 1.5rem 2.2rem;
            flex: 1;
        }
        .guest-container {
            width: 100%;
            max-width: 980px;
            margin: 0 auto;
            padding: 2rem 1.25rem 3rem;
        }

        /* Components */
        .card {
            background: var(--surface);
            border: 1px solid #edf2f9;
            border-radius: var(--radius-card);
            padding: 1.25rem 1.35rem;
            box-shadow: var(--shadow-card);
            margin-bottom: 1.2rem;
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: .9rem;
        }
        .card-title { font-size: 1rem; font-weight: 700; margin: 0; color: #0f172a; }
        .card-link { font-size: .8rem; font-weight: 600; color: var(--primary); text-decoration: none; white-space: nowrap; }
        .card-link:hover { text-decoration: underline; }

        .grid { display: grid; gap: 1.1rem; }
        .grid-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        .grid-4 { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid-2 { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .grid-main { grid-template-columns: minmax(0, 1.62fr) minmax(0, 1fr); }

        .stat-label { color: var(--muted); font-size: .78rem; font-weight: 600; }
        .stat-value { font-size: 1.65rem; font-weight: 800; margin-top: .15rem; color: #0f172a; letter-spacing: -.02em; }
        h1 { margin: 0 0 .35rem; font-size: 1.32rem; font-weight: 800; color: #0f172a; }
        h2 { margin: 0 0 .75rem; font-size: 1.04rem; font-weight: 700; color: #0f172a; }
        .muted { color: var(--muted); font-size: .86rem; }

        /* Hero Banner */
        .hero-banner {
            background: linear-gradient(120deg, #ebf3ff 0%, #dceaff 55%, #e8f1ff 100%);
            border: 1px solid #d8e7ff;
            border-radius: 18px;
            padding: 1.45rem 1.8rem;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            overflow: hidden;
            position: relative;
        }
        .hero-eyebrow { font-size: 1rem; font-weight: 600; color: #334155; }
        .hero-name { font-size: 1.7rem; font-weight: 800; color: #1668e3; margin: .1rem 0 .25rem; line-height: 1.2; }
        .hero-sub { font-size: .88rem; color: #475569; margin: 0; }
        .hero-art { flex-shrink: 0; width: 220px; height: 112px; }

        /* Pastel KPI Cards */
        .kpi-card {
            background: #fff;
            border: 1px solid #edf2f9;
            border-radius: 16px;
            padding: 1.05rem 1.1rem;
            box-shadow: var(--shadow-card);
            display: flex;
            align-items: center;
            gap: .9rem;
        }
        .kpi-icon {
            width: 50px;
            height: 50px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .kpi-icon svg { width: 24px; height: 24px; stroke-width: 1.9; }
        .kpi-blue { background: #e8f1ff; color: #1668e3; }
        .kpi-green { background: #e6f9ee; color: #16a34a; }
        .kpi-purple { background: #f3ebff; color: #7c3aed; }
        .kpi-amber { background: #fff4df; color: #d97706; }
        .kpi-rose { background: #ffe8ee; color: #e11d48; }
        .kpi-meta { min-width: 0; }
        .kpi-label { font-size: .75rem; font-weight: 600; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .kpi-num { font-size: 1.5rem; font-weight: 800; color: #0f172a; line-height: 1.2; }
        .kpi-sub { font-size: .72rem; font-weight: 600; margin-top: .12rem; }
        .sub-blue { color: #1668e3; }
        .sub-green { color: #16a34a; }
        .sub-purple { color: #7c3aed; }
        .sub-amber { color: #d97706; }
        .sub-rose { color: #e11d48; }

        /* Notice List */
        .notice-list { display: flex; flex-direction: column; gap: .75rem; }
        .notice-item {
            display: flex;
            gap: .8rem;
            padding: .75rem;
            border-radius: 12px;
            background: #f8fafd;
            border: 1px solid #eef3fa;
            text-decoration: none;
            color: inherit;
            transition: border-color .15s, background .15s;
        }
        .notice-item:hover { border-color: #bfdbfe; background: #f0f6ff; }
        .notice-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .notice-title { font-size: .86rem; font-weight: 700; color: #0f172a; }
        .notice-body { font-size: .78rem; color: #64748b; margin-top: .12rem; }
        .notice-date { font-size: .72rem; font-weight: 600; color: var(--primary); margin-top: .25rem; }

        /* Mini Calendar */
        .cal-month { text-align: center; font-weight: 700; font-size: .9rem; color: #0f172a; margin-bottom: .65rem; }
        .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: .25rem; text-align: center; font-size: .78rem; }
        .cal-dow { font-weight: 700; color: #64748b; font-size: .7rem; padding-bottom: .25rem; }
        .cal-day {
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-weight: 500;
            color: #334155;
            position: relative;
        }
        .cal-day.muted-day { color: #cbd5e1; }
        .cal-day.sun { color: #e11d48; }
        .cal-day.today { background: var(--primary); color: #fff; font-weight: 700; box-shadow: 0 3px 8px rgba(22,104,227,.3); }
        .cal-day.has-event::after {
            content: '';
            position: absolute;
            bottom: 3px;
            width: 4px;
            height: 4px;
            border-radius: 999px;
            background: #16a34a;
        }
        .cal-day.has-deadline::after {
            content: '';
            position: absolute;
            bottom: 3px;
            width: 4px;
            height: 4px;
            border-radius: 999px;
            background: #e11d48;
        }
        .cal-day.today::after { background: #fff; }

        /* Quick Access Grid */
        .qa-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .65rem; }
        .qa-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            padding: .85rem .4rem;
            border-radius: 13px;
            text-decoration: none;
            color: #1e293b;
            font-size: .76rem;
            font-weight: 600;
            text-align: center;
            transition: transform .14s, box-shadow .14s;
        }
        .qa-tile:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(15,23,42,.06); }
        .qa-tile svg { width: 22px; height: 22px; }
        .qa-blue { background: #eef5ff; color: #1d4ed8; }
        .qa-green { background: #ebfaf2; color: #15803d; }
        .qa-purple { background: #f5efff; color: #6d28d9; }
        .qa-amber { background: #fff7e6; color: #b45309; }
        .qa-teal { background: #e6fbf8; color: #0f766e; }
        .qa-rose { background: #fff0f3; color: #be123c; }

        /* Donut Chart */
        .donut-wrap { display: flex; align-items: center; gap: 1.1rem; flex-wrap: wrap; justify-content: center; }
        .donut-legend { flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: .55rem; }
        .legend-row { display: flex; align-items: center; justify-content: space-between; font-size: .8rem; gap: .5rem; }
        .legend-label { display: flex; align-items: center; gap: .45rem; color: #334155; font-weight: 500; }
        .legend-dot { width: 9px; height: 9px; border-radius: 999px; flex-shrink: 0; }
        .legend-val { font-weight: 700; color: #0f172a; }

        /* Tables */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .86rem; }
        th, td { padding: .68rem .75rem; border-bottom: 1px solid #eef3fa; text-align: left; vertical-align: middle; }
        th { background: #f8fafd; font-weight: 600; color: #64748b; font-size: .74rem; text-transform: uppercase; letter-spacing: .03em; }
        tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fafcff; }

        /* Badges */
        .badge {
            display: inline-block;
            padding: .2rem .6rem;
            border-radius: 999px;
            font-size: .73rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-green { background: #e6f9ee; color: #15803d; }
        .badge-red { background: #ffe8ee; color: #be123c; }
        .badge-amber { background: #fff4df; color: #b45309; }
        .badge-blue { background: #e8f1ff; color: #1d4ed8; }
        .badge-purple { background: #f3ebff; color: #6d28d9; }
        .badge-teal { background: #e0f7f4; color: #0f766e; }
        .badge-slate { background: #eef2f6; color: #475569; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            border: none;
            border-radius: 10px;
            padding: .52rem 1rem;
            font-size: .86rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background .15s, transform .1s;
        }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 10px rgba(22,104,227,.2); }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: #eef2f7; color: #1e293b; }
        .btn-secondary:hover { background: #e2e8f0; }
        .btn-ghost { background: #f1f5f9; color: #334155; }
        .btn-ghost:hover { background: #e2e8f0; }
        .btn-sm { padding: .34rem .7rem; font-size: .79rem; border-radius: 8px; }
        .btn:disabled { opacity: .55; cursor: not-allowed; box-shadow: none; }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }

        /* Alerts */
        .alert { padding: .8rem 1rem; border-radius: 12px; margin-bottom: 1rem; font-size: .87rem; }
        .alert-warn { background: #fff8e6; border: 1px solid #fde68a; color: #92400e; }
        .alert-danger { background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; }
        .alert-info { background: #eef5ff; border: 1px solid #bfdbfe; color: #1e40af; }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }

        /* Forms */
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: .84rem; font-weight: 600; color: #334155; margin-bottom: .32rem; }
        .form-control {
            width: 100%;
            padding: .56rem .82rem;
            border: 1px solid #d5dfec;
            border-radius: 10px;
            font-size: .89rem;
            background: #fff;
            color: var(--text);
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(22, 104, 227, .12);
        }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .82rem; }

        .pagination { display: flex; gap: .35rem; flex-wrap: wrap; margin-top: 1rem; list-style: none; padding: 0; }
        .pagination a, .pagination span { display: inline-block; padding: .34rem .7rem; border: 1px solid #e2e8f0; border-radius: 8px; text-decoration: none; color: #334155; font-size: .82rem; background: #fff; }
        .pagination .active span { background: var(--primary); color: #fff; border-color: var(--primary); }

        .footer {
            border-top: 1px solid var(--border);
            background: #fff;
            padding: .85rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: .5rem;
            color: #64748b;
            font-size: .78rem;
        }

        /* Responsive */
        @media (max-width: 1180px) {
            .grid-5 { grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); }
            .grid-3 { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        }
        @media (max-width: 960px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-backdrop.open { display: block; }
            .main-col { margin-left: 0; }
            .menu-btn { display: inline-flex; }
            .grid-main { grid-template-columns: minmax(0, 1fr); }
            .topbar-search { display: none; }
            .hero-art { display: none; }
        }
        @media (max-width: 600px) {
            .container { padding: 1rem; }
            .profile-meta { display: none; }
        }
    </style>
</head>
<body>
    @auth
        @php
            $authUser = auth()->user();
            $initials = collect(explode(' ', trim($authUser->name)))
                ->filter()
                ->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->implode('');
            $unreadCount = $authUser->unreadNotifications()->count();
            $searchTarget = $authUser->hasRole('operator', 'tu', 'admin') ? route('students.index') : route('letters.index');
            $bellTarget = $authUser->hasRole('headmaster', 'admin') ? route('headmaster.dashboard') : route('letters.index');
        @endphp
        <div class="app-shell">
            <div class="sidebar-backdrop" id="sidebar-backdrop"></div>
            <aside class="sidebar" id="sidebar">
                <a class="sidebar-brand" href="{{ route('dashboard') }}">
                    <div class="sidebar-emblem">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10L12 5 2 10l10 5 10-5z"></path>
                            <path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"></path>
                            <path d="M22 10v6"></path>
                        </svg>
                    </div>
                    <div class="sidebar-brand-title">PLATA</div>
                    <div class="sidebar-brand-sub">Portal Layanan Akademik<br>{{ config('portal.school_name') }}</div>
                </a>

                <div class="sidebar-panel">
                    <nav class="side-nav">
                        <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"></path><path d="M5 9.5V20h14V9.5"></path></svg>
                            <span>Dashboard</span>
                        </a>

                        @if ($authUser->hasRole('student'))
                            <a class="side-link {{ request()->routeIs('student.*') ? 'active' : '' }}" href="{{ route('student.dashboard') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"></path></svg>
                                <span>Profil Siswa</span>
                            </a>
                            <a class="side-link {{ request()->routeIs('letters.activity.create') ? 'active' : '' }}" href="{{ route('letters.activity.create') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"></path></svg>
                                <span>Ajukan SKSA</span>
                            </a>
                        @endif

                        <a class="side-link {{ request()->routeIs('letters.index', 'letters.show', 'letters.activity.edit') ? 'active' : '' }}" href="{{ route('letters.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path></svg>
                            <span>Pengajuan SKSA</span>
                        </a>

                        @if ($authUser->hasRole('tu', 'admin'))
                            <a class="side-link {{ request()->routeIs('tu.*') ? 'active' : '' }}" href="{{ route('tu.dashboard') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 10h18M9 4v16"></path></svg>
                                <span>Area TU</span>
                            </a>
                        @endif

                        @if ($authUser->hasRole('tu', 'operator', 'headmaster', 'admin'))
                            <a class="side-link {{ request()->routeIs('batches.*') ? 'active' : '' }}" href="{{ route('batches.index') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><path d="M3.3 7L12 12l8.7-5M12 22V12"></path></svg>
                                <span>Batch PKH/PIP</span>
                            </a>
                        @endif

                        @if ($authUser->hasRole('operator', 'tu', 'admin'))
                            <a class="side-link {{ request()->routeIs('students.index', 'students.import.*') ? 'active' : '' }}" href="{{ route('students.index') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <span>Master Siswa</span>
                            </a>
                            <a class="side-link {{ request()->routeIs('students.lookup') ? 'active' : '' }}" href="{{ route('students.lookup') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.35-4.35"></path></svg>
                                <span>Auto-Fill Surat</span>
                            </a>
                        @endif

                        @if ($authUser->hasRole('headmaster', 'admin'))
                            <a class="side-link {{ request()->routeIs('headmaster.*') ? 'active' : '' }}" href="{{ route('headmaster.dashboard') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                                <span>ACC Kepsek</span>
                            </a>
                        @endif

                        @if ($authUser->hasRole('tu', 'operator', 'headmaster', 'curriculum', 'admin'))
                            <a class="side-link {{ request()->routeIs('archives.*') ? 'active' : '' }}" href="{{ route('archives.index') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                <span>Arsip &amp; Cetak</span>
                            </a>
                        @endif

                        @if ($authUser->hasRole('curriculum', 'tu', 'operator', 'admin'))
                            <a class="side-link {{ request()->routeIs('skl.*') ? 'active' : '' }}" href="{{ route('skl.index') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                                <span>SKL (Draft)</span>
                            </a>
                        @endif

                        @if ($authUser->hasRole('admin'))
                            <a class="side-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                                <span>Kelola User</span>
                            </a>
                        @endif
                    </nav>

                    <div class="side-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="side-link side-logout">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="main-col">
                @if (config('portal.demo_mode'))
                    <div class="demo-banner">
                        <span class="demo-pill">Mode Demo / Data Simulasi</span>
                        <span>Tanpa koneksi Dapodik asli &amp; tanpa API SRIKANDI. Penomoran &amp; TTE resmi dilakukan eksternal/manual.</span>
                    </div>
                @endif

                <header class="topbar">
                    <div class="topbar-left">
                        <button type="button" class="menu-btn" id="menu-toggle" aria-label="Toggle Menu">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                        </button>
                        <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                    </div>

                    <div class="topbar-right">
                        <form method="GET" action="{{ $searchTarget }}" class="topbar-search">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.35-4.35"></path></svg>
                            <input type="search" name="q" placeholder="{{ $authUser->hasRole('operator', 'tu', 'admin') ? 'Cari NISN / nama siswa...' : 'Cari pengajuan...' }}">
                        </form>

                        <a href="{{ $bellTarget }}" class="bell-link" title="Pengingat & Notifikasi">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                            @if ($unreadCount > 0)
                                <span class="bell-badge">{{ $unreadCount }}</span>
                            @endif
                        </a>

                        <div class="profile-chip">
                            <div class="avatar">{{ $initials }}</div>
                            <div class="profile-meta">
                                <div class="profile-name">{{ $authUser->name }}</div>
                                <div class="profile-role">{{ $authUser->role->label() }}</div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="container">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('warning'))
                        <div class="alert alert-warn">{{ session('warning') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @yield('content')
                </main>

                <footer class="footer">
                    <span>&copy; {{ date('Y') }} Portal Layanan Akademik Terpadu — {{ config('portal.school_name') }} (Kelompok 1, Universitas Nurul Jadid)</span>
                    <span>Semi-Otomatis SRIKANDI Staging</span>
                </footer>
            </div>
        </div>

        <script>
            (function () {
                const sidebar = document.getElementById('sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                const toggle = document.getElementById('menu-toggle');
                if (!sidebar || !backdrop || !toggle) return;
                const close = () => { sidebar.classList.remove('open'); backdrop.classList.remove('open'); };
                toggle.addEventListener('click', () => {
                    sidebar.classList.toggle('open');
                    backdrop.classList.toggle('open');
                });
                backdrop.addEventListener('click', close);
            })();
        </script>
    @else
        @if (config('portal.demo_mode'))
            <div class="demo-banner">
                <span class="demo-pill">Mode Demo / Data Simulasi</span>
                <span>Tidak terhubung ke Dapodik asli maupun API SRIKANDI.</span>
            </div>
        @endif
        <main class="guest-container">
            @yield('content')
        </main>
    @endauth
</body>
</html>
