@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
    <div class="card">
        <h1>Daftar Pengguna &amp; Peran (Admin)</h1>
        <p class="muted" style="margin-top:0;">Tahap 1 menampilkan daftar akun hasil seeder dan status aktif RBAC.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Tautan Siswa</th>
                        <th>Status Akun</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $account)
                        <tr>
                            <td>{{ $account->name }}</td>
                            <td class="mono">{{ $account->email }}</td>
                            <td><span class="badge badge-blue">{{ $account->role->label() }}</span></td>
                            <td>
                                @if ($account->student)
                                    {{ $account->student->full_name }}
                                    <div class="muted mono">{{ $account->student->nisn }} ({{ $account->student->status->label() }})</div>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($account->is_active)
                                    <span class="badge badge-green">Aktif</span>
                                @else
                                    <span class="badge badge-red">Non-Aktif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
