<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak {{ $archive->letter_number }} — {{ config('portal.school_name') }}</title>
    <style>
        @page { size: A4; margin: 18mm; }
        body {
            font-family: 'Times New Roman', Georgia, serif;
            color: #111827;
            margin: 0;
            padding: 20px;
            background: #e5e7eb;
            line-height: 1.55;
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: ui-sans-serif, system-ui, sans-serif;
            gap: 12px;
        }
        .btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #1e3a8a;
            background: #1e3a8a;
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-outline { background: #fff; color: #1e3a8a; }
        .sheet {
            max-width: 210mm;
            min-height: 270mm;
            margin: 0 auto;
            background: #fff;
            padding: 20mm 18mm;
            box-shadow: 0 2px 12px rgba(0,0,0,.12);
            box-sizing: border-box;
            position: relative;
        }
        .demo-tag {
            display: inline-block;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 11px;
            font-weight: 700;
            color: #92400e;
            background: #fef3c7;
            border: 1px solid #fcd34d;
            padding: 2px 8px;
            border-radius: 999px;
            margin-bottom: 8px;
        }
        .kop {
            text-align: center;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 22px;
        }
        .kop h2 { margin: 0; font-size: 16pt; letter-spacing: .02em; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 10.5pt; }
        .title { text-align: center; margin: 18px 0 22px; }
        .title h3 { margin: 0; font-size: 13.5pt; text-decoration: underline; text-transform: uppercase; }
        .title .nomor { margin-top: 4px; font-size: 11pt; }
        .meta { width: 100%; border-collapse: collapse; margin: 14px 0 18px; }
        .meta td { padding: 4px 6px; vertical-align: top; font-size: 11.5pt; }
        .meta td.label { width: 195px; }
        .signature { margin-top: 34px; display: flex; justify-content: flex-end; }
        .signature-box { width: 260px; font-size: 11.5pt; }
        .handover {
            margin-top: 42px;
            padding-top: 14px;
            border-top: 1px dashed #6b7280;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 9.5pt;
        }
        .handover h4 { margin: 0 0 8px; font-size: 10pt; text-transform: uppercase; }
        .handover table { width: 100%; border-collapse: collapse; }
        .handover td { padding: 4px 6px; border: 1px solid #d1d5db; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; max-width: none; min-height: auto; }
        }
    </style>
</head>
<body>
    @php $student = $archive->letterRequest->student; @endphp

    <div class="toolbar">
        <div>
            <a href="{{ route('archives.show', $archive) }}" class="btn btn-outline">← Kembali ke Arsip</a>
        </div>
        <div>
            <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        @if (config('portal.demo_mode'))
            <div style="text-align:center;">
                <span class="demo-tag">MODE DEMO / DATA SIMULASI — BUKAN DOKUMEN RESMI PEMERINTAH</span>
            </div>
        @endif

        <div class="kop">
            <h2>PEMERINTAH PROVINSI JAWA TIMUR</h2>
            <h2>DINAS PENDIDIKAN — {{ strtoupper(config('portal.school_name')) }}</h2>
            <p>Dokumen Simulasi Front-Office Layanan Akademik Terpadu (Penomoran &amp; TTE Eksternal SRIKANDI)</p>
        </div>

        <div class="title">
            <h3>Surat Keterangan Siswa Aktif</h3>
            <div class="nomor">Nomor: <strong>{{ $archive->letter_number }}</strong></div>
        </div>

        <p>Yang bertanda tangan di bawah ini Kepala {{ config('portal.school_name') }} menerangkan bahwa:</p>

        <table class="meta">
            <tr><td class="label">Nama Lengkap</td><td>: <strong>{{ $student->full_name }}</strong></td></tr>
            <tr><td class="label">NISN / NIK</td><td>: {{ $student->nisn }} / {{ $student->nik }}</td></tr>
            <tr><td class="label">Jenis Kelamin</td><td>: {{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
            <tr><td class="label">Tempat, Tanggal Lahir</td><td>: {{ $student->birth_place }}, {{ $student->birth_date?->format('d-m-Y') }}</td></tr>
            <tr><td class="label">Kelas / Rombel</td><td>: {{ $student->rombel }} (Angkatan {{ $student->entry_year }})</td></tr>
            <tr><td class="label">Nama Orang Tua / Wali</td><td>: {{ $student->parent_meta_json['father_name'] ?? '—' }} / {{ $student->parent_meta_json['mother_name'] ?? '—' }}</td></tr>
            <tr><td class="label">Jenis Layanan</td><td>: {{ $archive->service_type->label() }}</td></tr>
            <tr><td class="label">Keperluan / Kegiatan</td><td>: {{ $archive->activity_name ?? '—' }}</td></tr>
            <tr><td class="label">Pihak / Tujuan</td><td>: {{ $archive->letterRequest->destination_party ?? '—' }}</td></tr>
        </table>

        <p>Berdasarkan data induk siswa sekolah, nama tersebut di atas tercatat sebagai peserta didik <strong>{{ strtoupper($student->status->label()) }}</strong> di {{ config('portal.school_name') }}.</p>
        <p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

        <div class="signature">
            <div class="signature-box">
                <div>Kraksaan, {{ now()->format('d-m-Y') }}</div>
                <div>Kepala {{ config('portal.school_name') }},</div>
                <div style="height:64px;display:flex;align-items:center;color:#6b7280;font-style:italic;font-size:10pt;">
                    [Area TTE / Tanda Tangan Resmi SRIKANDI]
                </div>
                <div><strong>__________________________</strong></div>
            </div>
        </div>

        <div class="handover">
            <h4>Tanda Terima Serah Terima Hard File (Arsip Internal)</h4>
            <table>
                <tr>
                    <td><strong>Kode Tracking:</strong> {{ $archive->letterRequest->tracking_code }}</td>
                    <td><strong>Nomor Surat:</strong> {{ $archive->letter_number }}</td>
                </tr>
                <tr>
                    <td><strong>Penerima:</strong> {{ $archive->received_by_name ?? '___________________________' }}</td>
                    <td><strong>Waktu Terima:</strong> {{ $archive->handed_over_at?->format('d/m/Y H:i') ?? '______________________' }}</td>
                </tr>
                <tr>
                    <td style="height:44px;vertical-align:bottom;">Tanda Tangan Penerima: __________________</td>
                    <td style="height:44px;vertical-align:bottom;">Petugas TU: __________________</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
