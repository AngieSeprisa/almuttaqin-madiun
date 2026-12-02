<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klasemen Ketertiban Siswa — {{ $activeTab['label'] }} ({{ $period['label'] }})</title>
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
            margin: 12mm 13mm;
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
        .btn-close {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 7px 13px;
            font-size: 12.5px;
            font-weight: 700;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: #ffffff;
            padding: 12mm 13mm;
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

        /* KOP Surat Resmi 3 Baris (konsisten dengan dokumen resmi Al Muttaqin) */
        .kop-wrap {
            display: flex;
            align-items: center;
            gap: 3.5mm;
            padding: 0 8mm 2mm;
        }
        .kop-logo {
            width: 21mm;
            height: 21mm;
            object-fit: contain;
            flex-shrink: 0;
        }
        .kop-spacer {
            width: 21mm;
            flex-shrink: 0;
        }
        .kop-text {
            flex: 1;
            text-align: center;
        }
        .kop-yayasan {
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #1e293b;
        }
        .kop-nama {
            font-size: 12pt;
            font-weight: 900;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #000000;
            line-height: 1.18;
            margin-top: 0.5mm;
        }
        .kop-alamat {
            font-size: 7.4pt;
            color: #334155;
            margin-top: 0.8mm;
            line-height: 1.3;
        }
        .kop-divider {
            border-top: 2.2px solid #000000;
            border-bottom: 0.8px solid #000000;
            height: 3.2px;
            margin-bottom: 4.5mm;
        }

        .doc-title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 1mm;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 9pt;
            font-weight: 700;
            color: #334155;
            margin-bottom: 4mm;
        }

        .meta-box {
            display: flex;
            justify-content: space-between;
            gap: 10mm;
            font-size: 8.4pt;
            margin-bottom: 3.5mm;
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 4px;
        }
        .meta-col p {
            margin: 1.5px 0;
        }
        .meta-col strong {
            color: #0f172a;
        }

        .summary-strip {
            display: flex;
            gap: 6px;
            margin-bottom: 4mm;
        }
        .sum-card {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 8px;
            text-align: center;
        }
        .sum-lbl {
            font-size: 7.2pt;
            color: #475569;
            text-transform: uppercase;
            font-weight: 700;
        }
        .sum-val {
            font-size: 11pt;
            font-weight: 900;
            color: #0f172a;
            margin-top: 1px;
        }

        .kt-print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.2pt;
        }
        .kt-print-table thead {
            display: table-header-group;
        }
        .kt-print-table th {
            background: #0f172a;
            color: #ffffff;
            border: 1px solid #0f172a;
            padding: 5px 5px;
            font-weight: 800;
            text-align: center;
            font-size: 7.8pt;
        }
        .kt-print-table td {
            border: 1px solid #94a3b8;
            padding: 4px 5px;
            vertical-align: middle;
        }
        .kt-print-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .kt-print-table tbody tr.top3-row {
            background: #f0fdf4;
        }
        .kt-print-table tbody tr.neg-row {
            background: #fef2f2;
        }
        .tc { text-align: center; }
        .fw-b { font-weight: 700; }
        .c-pos { color: #047857; font-weight: 800; }
        .c-neg { color: #b91c1c; font-weight: 800; }
        .c-zero { color: #475569; font-weight: 700; }

        .legend-note {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 3mm;
            line-height: 1.4;
        }

        .sign-grid {
            display: flex;
            justify-content: space-between;
            margin-top: 8mm;
            page-break-inside: avoid;
            font-size: 8.5pt;
        }
        .sign-box {
            width: 65mm;
            text-align: center;
        }
        .sign-space {
            height: 18mm;
        }
        .sign-line {
            border-bottom: 1px solid #0f172a;
            width: 52mm;
            margin: 0 auto 2px;
        }
    </style>
</head>
<body>
    @php
        $fmtP = static fn (int $v): string => $v > 0 ? '+' . $v : (string) $v;
        $clsP = static fn (int $v): string => $v > 0 ? 'c-pos' : ($v < 0 ? 'c-neg' : 'c-zero');
    @endphp

    <div class="no-print-bar">
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <a href="javascript:window.close()" class="btn-close">Tutup</a>
    </div>

    <div class="sheet">
        {{-- KOP Surat Resmi 3 Baris --}}
        <div class="kop-wrap">
            <img src="{{ $kop['logo_url'] }}" alt="Logo" class="kop-logo">
            <div class="kop-text">
                @if(!empty($kop['yayasan_nama']))
                    <div class="kop-yayasan">{{ $kop['yayasan_nama'] }}</div>
                @endif
                @foreach(($kop['nama_lines'] ?? [$kop['nama']]) as $line)
                    <div class="kop-nama">{{ $line }}</div>
                @endforeach
                <div class="kop-alamat">
                    {{ $kop['alamat'] }}<br>
                    Telp. {{ $kop['telepon'] }} • Email: {{ $kop['email'] }}
                </div>
            </div>
            <div class="kop-spacer"></div>
        </div>
        <div class="kop-divider"></div>

        <div class="doc-title">KLASEMEN ANALISIS KETERTIBAN SISWA</div>
        <div class="doc-subtitle">Jenjang {{ strtoupper((string) $activeTab['label']) }} • {{ $period['label'] }}</div>

        <div class="meta-box">
            <div class="meta-col">
                <p>Jenjang / Lembaga: <strong>{{ $activeTab['lembaga_nama'] }}</strong></p>
                <p>Rentang Tanggal: <strong>{{ \Carbon\Carbon::parse($period['start_date'])->locale('id')->translatedFormat('d M Y') }} s.d. {{ \Carbon\Carbon::parse($period['end_date'])->locale('id')->translatedFormat('d M Y') }}</strong></p>
            </div>
            <div class="meta-col">
                <p>Komponen Penilaian: <strong>{{ $componentLabel }}</strong></p>
                <p>Skema Poin: <strong>Hadir (+1), Terlambat (0), Izin/Sakit/Haid (0), Alpha (-1)</strong></p>
            </div>
        </div>

        <div class="summary-strip">
            <div class="sum-card">
                <div class="sum-lbl">Total Siswa</div>
                <div class="sum-val">{{ $stats['total_siswa'] }}</div>
            </div>
            <div class="sum-card">
                <div class="sum-lbl">Rata-Rata Poin</div>
                <div class="sum-val">{{ $stats['rata_rata_poin'] > 0 ? '+' . $stats['rata_rata_poin'] : $stats['rata_rata_poin'] }}</div>
            </div>
            <div class="sum-card">
                <div class="sum-lbl">Poin Tertinggi</div>
                <div class="sum-val c-pos">{{ $fmtP((int) $stats['poin_tertinggi']) }}</div>
            </div>
            <div class="sum-card">
                <div class="sum-lbl">Total Hadir / Alpha</div>
                <div class="sum-val">{{ $stats['total_hadir'] }} / {{ $stats['total_alpa'] }}</div>
            </div>
        </div>

        <table class="kt-print-table">
            <thead>
                <tr>
                    <th style="width:32px;">Rank</th>
                    <th>Nama Siswa</th>
                    @if($activeTab['key'] !== 'reguler')
                        <th style="width:52px;">Kelas</th>
                    @endif
                    @if(!empty($components['sholat']))
                        <th style="width:58px;">Kamar</th>
                        <th style="width:46px;">Sholat</th>
                    @endif
                    @if(!empty($components['sekolah']))
                        <th style="width:48px;">Sekolah</th>
                    @endif
                    @if(!empty($components['pengajian']))
                        <th style="width:54px;">Pengajian</th>
                    @endif
                    <th style="width:28px;">H</th>
                    <th style="width:28px;">T</th>
                    <th style="width:28px;">I</th>
                    <th style="width:28px;">A</th>
                    <th style="width:50px;">Total</th>
                    <th style="width:82px;">Predikat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php
                        $rowClass = ($row['peringkat'] <= 3 && $row['total_sesi'] > 0)
                            ? 'top3-row'
                            : ($row['total_poin'] < 0 ? 'neg-row' : '');
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td class="tc fw-b">{{ $row['peringkat'] }}</td>
                        <td class="fw-b">{{ $row['nama_bersih'] }}</td>
                        @if($activeTab['key'] !== 'reguler')
                            <td class="tc">{{ $row['kelas'] !== '-' ? \App\Http\Controllers\PlottingKelasController::toRomanDisplay($row['kelas']) : '-' }}</td>
                        @endif
                        @if(!empty($components['sholat']))
                            <td class="tc">{{ $row['kamar'] }}</td>
                            <td class="tc {{ $clsP($row['poin_sholat']) }}">
                                {{ $fmtP($row['poin_sholat']) }}
                                @if(!empty($row['avg_sholat_offset_label']))
                                    <div style="font-size:6.8pt; color:#475569; font-weight:600;">{{ $row['avg_sholat_offset_label'] }}</div>
                                @endif
                            </td>
                        @endif
                        @if(!empty($components['sekolah']))
                            <td class="tc {{ $clsP($row['poin_sekolah']) }}">{{ $fmtP($row['poin_sekolah']) }}</td>
                        @endif
                        @if(!empty($components['pengajian']))
                            <td class="tc {{ $clsP($row['poin_pengajian']) }}">{{ $fmtP($row['poin_pengajian']) }}</td>
                        @endif
                        <td class="tc">{{ $row['total_hadir'] }}</td>
                        <td class="tc">{{ $row['total_terlambat'] }}</td>
                        <td class="tc">{{ $row['total_izin'] }}</td>
                        <td class="tc">{{ $row['total_alpa'] }}</td>
                        <td class="tc {{ $clsP($row['total_poin']) }}">{{ $fmtP($row['total_poin']) }}</td>
                        <td class="tc">{{ $row['predikat'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="tc" style="padding:14px;">Belum ada data siswa pada filter terpilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="legend-note">
            Keterangan: H = Hadir tepat waktu (+1), T = Terlambat (0), I = Izin / Sakit / Haid / Sambang (0), A = Alpha / Tidak absen tanpa keterangan (-1).
            Urutan tie-breaker klasemen: Total Poin tertinggi → Alpha paling sedikit → Hadir paling banyak → Rata-rata kedatangan sholat paling awal → Terlambat paling sedikit → Abjad nama.
        </div>

        <div class="sign-grid">
            <div class="sign-box">
                <div>Mengetahui,</div>
                <div>Pimpinan / Kepala {{ $activeTab['label'] }}</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div>NIP / NUPTK. ..............................</div>
            </div>
            <div class="sign-box">
                <div>Madiun, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                <div>Bagian Kesiswaan / Pengurus Ketertiban</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div>{{ auth()->user()?->name ?: '..............................' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
