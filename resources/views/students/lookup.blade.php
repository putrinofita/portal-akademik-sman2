@extends('layouts.app')

@section('title', 'Pencarian & Auto-Fill Siswa')

@section('content')
    <div class="card">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
            <div>
                <h1>Pencarian Siswa &amp; Auto-Fill Draf Surat (FR-02)</h1>
                <p class="muted" style="margin:0;">Memakai endpoint JSON <code class="mono">GET /students/search</code> dan <code class="mono">GET /students/{id}/autofill</code>. Siswa berstatus <strong>inactive</strong> atau <strong>graduated</strong> otomatis ditandai dan diblokir untuk SKSA Aktif / PKH / PIP.</p>
            </div>
            <a class="btn btn-secondary" href="{{ route('students.index') }}">Master Siswa</a>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2>Cari Siswa</h2>
            <div class="form-group">
                <label for="service-type">Jenis Layanan Target</label>
                <select id="service-type" class="form-control">
                    @foreach ($serviceTypes as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="search-input">Kata Kunci (NISN / NIK / Nama / Rombel)</label>
                <input id="search-input" class="form-control" type="search" placeholder="Ketik minimal 1 karakter atau tekan Cari...">
            </div>
            <button id="search-btn" type="button" class="btn btn-primary">Cari Siswa</button>

            <div class="table-wrap" style="margin-top:1rem;">
                <table>
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="search-results">
                        @foreach ($initialStudents as $student)
                            <tr>
                                <td>
                                    <strong>{{ $student->full_name }}</strong>
                                    <div class="muted mono">{{ $student->nisn }} · {{ $student->rombel }}</div>
                                </td>
                                <td><span class="badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span></td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm pick-student" data-id="{{ $student->id }}">Pilih</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Pratinjau Auto-Fill Draf Surat</h2>
            <div id="eligibility-banner" class="alert alert-info">Pilih siswa di sebelah kiri untuk memuat data otomatis.</div>

            <div class="form-group">
                <label>NISN</label>
                <input id="af-nisn" class="form-control mono" readonly>
            </div>
            <div class="form-group">
                <label>NIK</label>
                <input id="af-nik" class="form-control mono" readonly>
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input id="af-name" class="form-control" readonly>
            </div>
            <div class="grid grid-2" style="gap:.75rem;">
                <div class="form-group">
                    <label>Tempat / Tanggal Lahir</label>
                    <input id="af-birth" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Rombel / Status</label>
                    <input id="af-rombel" class="form-control" readonly>
                </div>
            </div>
            <div class="grid grid-2" style="gap:.75rem;">
                <div class="form-group">
                    <label>Nama Ayah</label>
                    <input id="af-father" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Nama Ibu</label>
                    <input id="af-mother" class="form-control" readonly>
                </div>
            </div>

            <button id="use-draft-btn" type="button" class="btn btn-primary" disabled>Gunakan untuk Draf Surat</button>
            <p class="muted" style="font-size:.8rem;margin-top:.5rem;">Catatan: form submit pengajuan SKSA Kegiatan (FR-01) dihubungkan pada tahap MVP Pola A berikutnya.</p>
        </div>
    </div>

    <script>
        (function () {
            const searchUrl = @json(route('students.search'));
            const autofillUrlTemplate = @json(route('students.autofill', ['student' => '__ID__']));
            const resultsBody = document.getElementById('search-results');
            const searchInput = document.getElementById('search-input');
            const serviceSelect = document.getElementById('service-type');
            const banner = document.getElementById('eligibility-banner');
            const useDraftBtn = document.getElementById('use-draft-btn');
            let selectedStudentId = null;

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text == null ? '' : String(text);
                return div.innerHTML;
            }

            function badgeClass(status) {
                if (status === 'active') return 'badge-green';
                if (status === 'inactive') return 'badge-red';
                return 'badge-slate';
            }

            async function runSearch() {
                const params = new URLSearchParams({
                    q: searchInput.value.trim(),
                    service_type: serviceSelect.value,
                    limit: '20',
                });
                const res = await fetch(searchUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) {
                    resultsBody.innerHTML = '<tr><td colspan="3" class="muted">Gagal memuat data siswa.</td></tr>';
                    return;
                }
                const payload = await res.json();
                const items = payload.data || [];
                if (items.length === 0) {
                    resultsBody.innerHTML = '<tr><td colspan="3" class="muted">Siswa tidak ditemukan.</td></tr>';
                    return;
                }
                resultsBody.innerHTML = items.map(function (s) {
                    const warn = s.is_eligible_for_requested_service ? '' : ' <span class="badge badge-red">Diblokir</span>';
                    return '<tr>'
                        + '<td><strong>' + escapeHtml(s.full_name) + '</strong>'
                        + '<div class="muted mono">' + escapeHtml(s.nisn) + ' · ' + escapeHtml(s.rombel) + '</div></td>'
                        + '<td><span class="badge ' + badgeClass(s.status) + '">' + escapeHtml(s.status_label) + '</span>' + warn + '</td>'
                        + '<td><button type="button" class="btn btn-secondary btn-sm pick-student" data-id="' + s.id + '">Pilih</button></td>'
                        + '</tr>';
                }).join('');
            }

            async function pickStudent(id) {
                selectedStudentId = id;
                const url = autofillUrlTemplate.replace('__ID__', encodeURIComponent(id))
                    + '?service_type=' + encodeURIComponent(serviceSelect.value);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const payload = await res.json();
                const s = payload.data;

                document.getElementById('af-nisn').value = s.nisn || '';
                document.getElementById('af-nik').value = s.nik || '';
                document.getElementById('af-name').value = s.full_name || '';
                document.getElementById('af-birth').value = (s.birth_place || '') + ', ' + (s.birth_date || '');
                document.getElementById('af-rombel').value = (s.rombel || '') + ' (' + (s.status_label || '') + ')';
                document.getElementById('af-father').value = (s.parent_meta && s.parent_meta.father_name) || '';
                document.getElementById('af-mother').value = (s.parent_meta && s.parent_meta.mother_name) || '';

                if (s.is_eligible_for_requested_service) {
                    banner.className = 'alert alert-success';
                    banner.textContent = 'Siswa layak untuk layanan yang dipilih. Data siap dipakai sebagai auto-fill draf surat.';
                    useDraftBtn.disabled = false;
                } else {
                    banner.className = 'alert alert-danger';
                    banner.textContent = 'DIBLOKIR: ' + (s.block_reason || 'Status siswa tidak memenuhi syarat layanan ini.');
                    useDraftBtn.disabled = true;
                }
            }

            document.getElementById('search-btn').addEventListener('click', runSearch);
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    runSearch();
                }
            });
            serviceSelect.addEventListener('change', function () {
                runSearch();
                if (selectedStudentId !== null) pickStudent(selectedStudentId);
            });
            resultsBody.addEventListener('click', function (e) {
                const btn = e.target.closest('.pick-student');
                if (btn) pickStudent(btn.dataset.id);
            });
        })();
    </script>
@endsection
