<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir Ujian - {{ $ujian->mapel?->mata_pelajaran ?? $ujian->nama_ujian }} ({{ $ujian->kelas?->nama_kelas ?? '-' }})</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #cbd5e1;
            color: #0f172a;
        }
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        .no-print-bar {
            position: fixed;
            top: 14px;
            right: 14px;
            z-index: 9999;
            background: #ffffff;
            padding: 9px 14px;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .mode-switch {
            display: inline-flex;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
        }
        .mode-switch a {
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 11px;
            border-radius: 6px;
            color: #475569;
        }
        .mode-switch a.active {
            background: #2563eb;
            color: #ffffff;
        }
        .btn-print {
            background: #0052FF;
            color: #ffffff;
            border: none;
            padding: 7px 16px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 7px;
            cursor: pointer;
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: #ffffff;
            padding: 12mm 14mm;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.14);
        }
        @media print {
            body { background: #ffffff; }
            .no-print-bar { display: none !important; }
            .sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
        .kop-wrap {
            display: flex;
            align-items: center;
            gap: 3.5mm;
            padding-bottom: 2mm;
        }
        .kop-logo {
            width: 21mm;
            height: 21mm;
            object-fit: contain;
            flex-shrink: 0;
        }
        .kop-spacer { width: 14mm; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; }
        .kop-yayasan { font-size: 8pt; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #1e293b; }
        .kop-nama { font-size: 12pt; font-weight: 900; letter-spacing: 0.03em; text-transform: uppercase; color: #000000; line-height: 1.18; margin-top: 0.5mm; }
        .kop-alamat { font-size: 7.4pt; color: #334155; margin-top: 0.8mm; line-height: 1.3; }
        .kop-divider { border-top: 2.2px solid #000000; border-bottom: 0.8px solid #000000; height: 3.2px; margin-bottom: 4mm; }

        .doc-title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: 900;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 1mm;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 9.5pt;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            margin-bottom: 4mm;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
            margin-bottom: 3.5mm;
        }
        .meta-table td { padding: 1.8px 4px 1.8px 0; vertical-align: top; }
        .meta-lbl { color: #334155; white-space: nowrap; }
        .meta-val { font-weight: 700; color: #000000; }

        .dh-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.6pt;
        }
        .dh-table th {
            background: #f1f5f9;
            border: 1px solid #0f172a;
            padding: 5px 6px;
            font-weight: 800;
            text-align: center;
            text-transform: uppercase;
            font-size: 8pt;
        }
        .dh-table td {
            border: 1px solid #0f172a;
            padding: 4.5px 6px;
            vertical-align: middle;
        }
        .ttd-cell {
            height: 24px;
            font-size: 7.6pt;
            color: #475569;
        }
        .status-tag {
            display: inline-block;
            font-size: 7.6pt;
            font-weight: 800;
            padding: 1.5px 7px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .st-hadir { background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; }
        .st-sakit { background: #fffbeb; color: #92400e; border: 1px solid #fcd34d; }
        .st-izin  { background: #eff6ff; color: #1e40af; border: 1px solid #93c5fd; }
        .st-alpa  { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }

        .footer-grid {
            margin-top: 6mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10mm;
            page-break-inside: avoid;
        }
        .rekap-box {
            border: 1px solid #0f172a;
            border-radius: 4px;
            padding: 6px 10px;
            font-size: 8.4pt;
            min-width: 68mm;
        }
        .rekap-box td { padding: 2px 4px; }
        .sign-box {
            text-align: center;
            font-size: 8.8pt;
            min-width: 62mm;
        }
        .sign-space { height: 17mm; }
    </style>
</head>
<body>
    @php
        $kopNamaLines = array_values(array_filter($kop['nama_lines'] ?? [$kop['nama'] ?? 'YAYASAN PONDOK PESANTREN MUTTAQIN']));
        $kontakParts = [];
        if (!empty($kop['telepon'])) $kontakParts[] = 'Telp. ' . $kop['telepon'];
        if (!empty($kop['email'])) $kontakParts[] = 'Email: ' . $kop['email'];
        $kontakLine = implode('  •  ', $kontakParts);

        $tanggalLabel = ($beritaAcara?->tanggal_pelaksanaan ?? $ujian->tanggal_ujian)?->translatedFormat('l, d F Y') ?? now()->translatedFormat('l, d F Y');
        $waktuLabel = ($beritaAcara?->jam_mulai && $beritaAcara?->jam_selesai)
            ? ($beritaAcara->jam_mulai . ' - ' . $beritaAcara->jam_selesai . ' WIB')
            : ($beritaAcara?->sesiJam?->label_lengkap ?? '........................');
        $ruangLabel = $beritaAcara?->ruang ?: ($ujian->kelas ? ('Ruang ' . $ujian->kelas->nama_kelas) : '-');
        $pengawas1 = $beritaAcara?->pengawas1_display ?: ($ujian->guru?->name ?? '');
    @endphp

    <div class="no-print-bar">
        <div class="mode-switch">
            <a href="{{ route('ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'mode' => 'blanko']) }}" class="{{ $mode === 'blanko' ? 'active' : '' }}">Blanko TTD</a>
            <a href="{{ route('ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'mode' => 'terisi']) }}" class="{{ $mode === 'terisi' ? 'active' : '' }}">Rekap Terisi</a>
        </div>
        <button type="button" class="btn-print" onclick="window.print()">Cetak Daftar Hadir (A4)</button>
    </div>

    <div class="sheet">
        <div class="kop-wrap">
            <img src="{{ $kop['logo_url'] }}" alt="Logo {{ $kop['nama'] }}" class="kop-logo">
            <div class="kop-text">
                @if(!empty($kop['yayasan_nama']))
                    <div class="kop-yayasan">{{ $kop['yayasan_nama'] }}</div>
                @endif
                <div class="kop-nama">@foreach($kopNamaLines as $idx => $line)@if($idx > 0)<br>@endif{{ $line }}@endforeach</div>
                @if(!empty($kop['alamat']))
                    <div class="kop-alamat">{{ $kop['alamat'] }}</div>
                @endif
                @if($kontakLine !== '')
                    <div class="kop-alamat">{{ $kontakLine }}</div>
                @endif
            </div>
            <div class="kop-spacer"></div>
        </div>
        <div class="kop-divider"></div>

        <div class="doc-title">DAFTAR HADIR PESERTA UJIAN</div>
        <div class="doc-subtitle">{{ $ujian->nama_ujian }}</div>

        <table class="meta-table">
            <tr>
                <td class="meta-lbl" style="width:95px;">Mata Pelajaran</td>
                <td style="width:10px;">:</td>
                <td class="meta-val" style="width:42%;">{{ $ujian->mapel?->mata_pelajaran ?? '-' }}</td>
                <td class="meta-lbl" style="width:88px;">Hari / Tanggal</td>
                <td style="width:10px;">:</td>
                <td class="meta-val">{{ $tanggalLabel }}</td>
            </tr>
            <tr>
                <td class="meta-lbl">Kelas / Ruang</td>
                <td>:</td>
                <td class="meta-val">{{ $ujian->kelas?->nama_kelas ?? '-' }} / {{ $ruangLabel }}</td>
                <td class="meta-lbl">Waktu / Sesi</td>
                <td>:</td>
                <td class="meta-val">{{ $waktuLabel }}</td>
            </tr>
        </table>

        <table class="dh-table">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th style="width:66px;">No. Ujian</th>
                    <th style="width:92px;">NISN</th>
                    <th>Nama Peserta</th>
                    @if($mode === 'terisi')
                        <th style="width:78px;">Status</th>
                        <th style="width:125px;">Keterangan</th>
                    @else
                        <th colspan="2" style="width:155px;">Tanda Tangan</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($pesertaRows as $row)
                <tr>
                    <td style="text-align:center;">{{ $row->nomor_urut }}</td>
                    <td style="text-align:center; font-weight:700; font-family:monospace;">{{ $row->nomor_ujian }}</td>
                    <td style="text-align:center; font-family:monospace;">{{ $row->nisn }}</td>
                    <td style="font-weight:600; text-transform:uppercase;">{{ $row->nama }}</td>
                    @if($mode === 'terisi')
                        <td style="text-align:center;">
                            <span class="status-tag st-{{ $row->status }}">{{ ucfirst($row->status) }}</span>
                        </td>
                        <td style="font-size:8pt; color:#334155;">{{ $row->keterangan ?: '-' }}</td>
                    @else
                        @if($row->nomor_urut % 2 === 1)
                            <td class="ttd-cell" style="width:77px;">{{ $row->nomor_urut }}.</td>
                            <td class="ttd-cell" style="width:77px;"></td>
                        @else
                            <td class="ttd-cell" style="width:77px;"></td>
                            <td class="ttd-cell" style="width:77px;">{{ $row->nomor_urut }}.</td>
                        @endif
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding:20px; color:#64748b;">Belum ada data peserta pada kelas ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-grid">
            <div class="rekap-box">
                <div style="font-weight:800; margin-bottom:4px; text-transform:uppercase; font-size:8pt;">Rekap Kehadiran Peserta</div>
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td>Jumlah Seharusnya</td>
                        <td>:</td>
                        <td style="font-weight:800; text-align:right;">{{ $counts['seharusnya'] }} orang</td>
                    </tr>
                    <tr>
                        <td>Jumlah Hadir</td>
                        <td>:</td>
                        <td style="font-weight:800; text-align:right;">{{ ($mode === 'terisi' || $hasSavedDaftarHadir) ? ($counts['hadir'] . ' orang') : '...... orang' }}</td>
                    </tr>
                    <tr>
                        <td>Jumlah Tidak Hadir</td>
                        <td>:</td>
                        <td style="font-weight:800; text-align:right;">{{ ($mode === 'terisi' || $hasSavedDaftarHadir) ? ($counts['tidak_hadir'] . ' orang') : '...... orang' }}</td>
                    </tr>
                </table>
            </div>

            <div class="sign-box">
                <div>Madiun, {{ ($beritaAcara?->tanggal_pelaksanaan ?? $ujian->tanggal_ujian)?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</div>
                <div style="font-weight:700; margin-top:2px;">Pengawas Ruang,</div>
                <div class="sign-space"></div>
                <div style="font-weight:800; text-decoration:underline;">{{ $pengawas1 !== '' ? $pengawas1 : '( ........................................ )' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
