@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div style="background:#fff;border-radius:20px;box-shadow:0 12px 32px rgba(15,23,42,.08);border:1px solid #e6edf7;overflow:hidden;display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));margin-bottom:1.25rem;">
        <div style="background:linear-gradient(160deg,#1b72eb 0%,#1255bf 100%);color:#fff;padding:2.4rem 2rem;display:flex;flex-direction:column;justify-content:center;">
            <div style="width:60px;height:60px;border-radius:16px;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;margin-bottom:1.1rem;">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10L12 5 2 10l10 5 10-5z"></path>
                    <path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"></path>
                    <path d="M22 10v6"></path>
                </svg>
            </div>
            <div style="font-size:1.75rem;font-weight:800;letter-spacing:.03em;line-height:1.15;">PLATA</div>
            <div style="font-size:.98rem;color:#dbeafe;margin:.3rem 0 1.25rem;">Portal Layanan Akademik Terpadu<br>{{ config('portal.school_name') }}</div>
            <p style="font-size:.86rem;color:#e0ecff;margin:0;line-height:1.6;">
                Front-office layanan pengajuan Surat Keterangan Siswa Aktif (SKSA Kegiatan &amp; Batch PKH/PIP) serta fondasi modul SKL dengan alur semi-otomatis menuju SRIKANDI.
            </p>
        </div>

        <div style="padding:2.4rem 2rem;">
            <h1 style="margin:0 0 .25rem;font-size:1.45rem;">Masuk ke Portal</h1>
            <p class="muted" style="margin:0 0 1.35rem;">Gunakan akun sekolah atau akun simulasi di bawah.</p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="contoh: tu@demo.local">
                </div>
                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input class="form-control" id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:.45rem;">
                    <input id="remember" type="checkbox" name="remember" value="1">
                    <label for="remember" style="margin:0;font-weight:500;">Ingat sesi saya</label>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:.68rem;">Masuk</button>
            </form>
        </div>
    </div>

    @if (config('portal.demo_mode'))
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Akun Uji (Mode Demo)</h2>
                <span class="badge badge-amber">Password default: password</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Peran</th><th>Email</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Administrator</td><td class="mono">admin@demo.local</td><td><span class="badge badge-blue">Akses Penuh</span></td></tr>
                        <tr><td>Petugas TU</td><td class="mono">tu@demo.local</td><td><span class="badge badge-green">Aktif</span></td></tr>
                        <tr><td>Operator Sekolah</td><td class="mono">operator@demo.local</td><td><span class="badge badge-green">Aktif</span></td></tr>
                        <tr><td>Kepala Sekolah</td><td class="mono">kepsek@demo.local</td><td><span class="badge badge-purple">ACC &amp; SLA</span></td></tr>
                        <tr><td>Wakasek Kurikulum</td><td class="mono">kurikulum@demo.local</td><td><span class="badge badge-teal">SKL Draft</span></td></tr>
                        <tr><td>Siswa (Aktif)</td><td class="mono">siswa1@demo.local</td><td><span class="badge badge-green">Layak SKSA</span></td></tr>
                        <tr><td>Siswa (Tidak Aktif)</td><td class="mono">siswa2@demo.local</td><td><span class="badge badge-red">Diblokir SKSA</span></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
