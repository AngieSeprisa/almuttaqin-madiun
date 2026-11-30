<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Ujian - {{ $ujian->mapel?->mata_pelajaran ?? $ujian->nama_ujian }} ({{ $ujian->kelas?->nama_kelas ?? '-' }})</title>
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
            margin: 12mm 15mm;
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
            padding: 13mm 15mm;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.14);
            page-break-after: always;
        }
        .sheet:last-child { page-break-after: auto; }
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
        .kop-logo { width: 21mm; height: 21mm; object-fit: contain; flex-shrink: 0; }
        .kop-spacer { width: 14mm; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; }
        .kop-yayasan { font-size: 8pt; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #1e293b; }
        .kop-nama { font-size: 12pt; font-weight: 900; letter-spacing: 0.03em; text-transform: uppercase; color: #000000; line-height: 1.18; margin-top: 0.5mm; }
        .kop-alamat { font-size: 7.4pt; color: #334155; margin-top: 0.8mm; line-height: 1.3; }
        .kop-divider { border-top: 2.2px solid #000000; border-bottom: 0.8px solid #000000; height: 3.2px; margin-bottom: 5mm; }

        .doc-title {
            text-align: center;
            font-size: 12pt;
            font-weight: 900;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            text-decoration: underline;
            margin-bottom: 1.5mm;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 9.5pt;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            margin-bottom: 5mm;
        }
        .intro-p {
            font-size: 9.5pt;
            line-height: 1.65;
            text-align: justify;
            margin-bottom: 4mm;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.3pt;
            margin-bottom: 4.5mm;
        }
        .detail-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .rekap-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-bottom: 4.5mm;
        }
        .rekap-table th, .rekap-table td {
            border: 1px solid #0f172a;
            padding: 5.5px 8px;
        }
        .rekap-table th {
            background: #f1f5f9;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 8.2pt;
        }
        .catatan-box {
            border: 1px solid #0f172a;
            border-radius: 4px;
            padding: 8px 10px;
            min-height: 26mm;
            font-size: 9.2pt;
            line-height: 1.55;
            white-space: pre-line;
            margin-bottom: 5mm;
        }
        .sign-grid {
            margin-top: 8mm;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12mm;
            text-align: center;
            font-size: 9.2pt;
            page-break-inside: avoid;
        }
        .sign-space { height: 19mm; }

        /* Lampiran Daftar Hadir saat mode paket */
        .dh-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-top: 3mm; }
        .dh-table th { background: #f1f5f9; border: 1px solid #0f172a; padding: 5px 6px; font-weight: 800; text-align: center; text-transform: uppercase; font-size: 7.8pt; }
        .dh-table td { border: 1px solid #0f172a; padding: 4.5px 6px; vertical-align: middle; }
        .ttd-cell { height: 23px; font-size: 7.5pt; color: #475569; }
    </style>
</head>
<body>
    @php
        $kopNamaLines = array_values(array_filter($kop['nama_lines'] ?? [$kop['nama'] ?? 'YAYASAN PONDOK PESANTREN MUTTAQIN']));
        $kontakParts = [];
        if (!empty($kop['telepon'])) $kontakParts[] = 'Telp. ' . $kop['telepon'];
        if (!empty($kop['email'])) $kontakParts[] = 'Email: ' . $kop['email'];
        $kontakLine = implode('  •  ', $kontakParts);

        $tglObj = $beritaAcara?->tanggal_pelaksanaan ?? $ujian->tanggal_ujian ?? now();
        $hariNama = $tglObj->translatedFormat('l');
        $tanggalIndo = $tglObj->translatedFormat('d F Y');
        $waktuMulai = $beritaAcara?->jam_mulai ?: '........';
        $waktuSelesai = $beritaAcara?->jam_selesai ?: '........';
        $ruangLabel = $beritaAcara?->ruang ?: ($ujian->kelas ? ('Ruang ' . $ujian->kelas->nama_kelas) : '-');
        $pengawas1 = $beritaAcara?->pengawas1_display ?: ($ujian->guru?->name ?? '');
        $pengawas2 = $beritaAcara?->pengawas2_display ?? '';
        $ljkCount = $beritaAcara ? $beritaAcara->jumlah_ljk_terkumpul : $counts['hadir'];
        $catatan = $beritaAcara?->catatan_kejadian ?: \App\Models\UjianBeritaAcara::defaultCatatan();
    @endphp

    <div class="no-print-bar">
        <div class="mode-switch">
            <a href="{{ route('ujian.cetak-berita-acara', ['ujian' => $ujian->id]) }}" class="{{ !$includeDaftarHadir ? 'active' : '' }}">Berita Acara Saja</a>
            <a href="{{ route('ujian.cetak-berita-acara', ['ujian' => $ujian->id, 'paket' => 1, 'mode' => $mode]) }}" class="{{ $includeDaftarHadir ? 'active' : '' }}">Paket + Daftar Hadir</a>
        </div>
        <button type="button" class="btn-print" onclick="window.print()">Cetak (A4)</button>
    </div>

    {{-- HALAMAN 1: BERITA ACARA PELAKSANAAN UJIAN --}}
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

        <div class="doc-title">BERITA ACARA PELAKSANAAN UJIAN</div>
        <div class="doc-subtitle">{{ $ujian->nama_ujian }}</div>

        <p class="intro-p">
            Pada hari ini <strong>{{ $hariNama }}</strong> tanggal <strong>{{ $tanggalIndo }}</strong>,
            bertempat di <strong>{{ $kop['nama'] }}</strong> telah diselenggarakan kegiatan
            <strong>{{ $ujian->nama_ujian }}</strong> mulai pukul <strong>{{ $waktuMulai }}</strong> s.d. <strong>{{ $waktuSelesai }} WIB</strong>
            dengan rincian pelaksanaan sebagai berikut:
        </p>

        <table class="detail-table">
            <tr>
                <td style="width:170px;">1. Mata Pelajaran</td>
                <td style="width:12px;">:</td>
                <td style="font-weight:700;">{{ $ujian->mapel?->mata_pelajaran ?? '-' }}</td>
            </tr>
            <tr>
                <td>2. Kelas / Ruang Ujian</td>
                <td>:</td>
                <td style="font-weight:700;">{{ $ujian->kelas?->nama_kelas ?? '-' }} / {{ $ruangLabel }}</td>
            </tr>
            <tr>
                <td>3. Kode Ujian</td>
                <td>:</td>
                <td style="font-weight:700; font-family:monospace;">{{ $ujian->kode_ujian }}</td>
            </tr>
            <tr>
                <td>4. Pengawas Ruang</td>
                <td>:</td>
                <td style="font-weight:700;">
                    {{ $pengawas1 !== '' ? $pengawas1 : '........................................' }}
                    @if($pengawas2 !== '')
                        &nbsp;/&nbsp; {{ $pengawas2 }}
                    @endif
                </td>
            </tr>
        </table>

        <table class="rekap-table">
            <thead>
                <tr>
                    <th style="width:25%;">Peserta Seharusnya</th>
                    <th style="width:25%;">Peserta Hadir</th>
                    <th style="width:25%;">Peserta Tidak Hadir</th>
                    <th style="width:25%;">Lembar LJK Terkumpul</th>
                </tr>
            </thead>
            <tbody>
                <tr style="text-align:center; font-size:11pt; font-weight:800;">
                    <td>{{ $counts['seharusnya'] }} orang</td>
                    <td>{{ $counts['hadir'] }} orang</td>
                    <td>{{ $counts['tidak_hadir'] }} orang</td>
                    <td>{{ $ljkCount }} lembar</td>
                </tr>
            </tbody>
        </table>

        <div style="font-size:9.2pt; font-weight:700; margin-bottom:2mm;">Rincian Peserta Tidak Hadir:</div>
        @if($tidakHadirList->isNotEmpty())
            <table class="rekap-table" style="font-size:8.6pt;">
                <thead>
                    <tr>
                        <th style="width:36px;">No</th>
                        <th style="width:70px;">No. Ujian</th>
                        <th>Nama Peserta</th>
                        <th style="width:85px;">Status</th>
                        <th style="width:140px;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tidakHadirList as $i => $abs)
                    <tr>
                        <td style="text-align:center;">{{ $i + 1 }}</td>
                        <td style="text-align:center; font-weight:700; font-family:monospace;">{{ $abs->nomor_ujian }}</td>
                        <td style="font-weight:600; text-transform:uppercase;">{{ $abs->nama }}</td>
                        <td style="text-align:center; font-weight:700;">{{ ucfirst($abs->status) }}</td>
                        <td>{{ $abs->keterangan ?: '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div style="font-size:9pt; color:#334155; padding:6px 10px; border:1px solid #cbd5e1; border-radius:4px; margin-bottom:4.5mm;">
                Nihil — seluruh peserta kelas {{ $ujian->kelas?->nama_kelas ?? '-' }} hadir mengikuti ujian.
            </div>
        @endif

        <div style="font-size:9.2pt; font-weight:700; margin-bottom:2mm;">Catatan Kejadian Selama Ujian:</div>
        <div class="catatan-box">{{ $catatan }}</div>

        <p class="intro-p" style="margin-bottom:2mm;">
            Demikian berita acara pelaksanaan ujian ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.
        </p>

        <div class="sign-grid">
            <div>
                <div>Mengetahui,</div>
                <div style="font-weight:700;">Ketua Panitia / Kepala Sekolah</div>
                <div class="sign-space"></div>
                <div style="font-weight:800;">( ........................................ )</div>
            </div>
            <div>
                <div>Madiun, {{ $tanggalIndo }}</div>
                <div style="font-weight:700;">Pengawas Ruang{{ $pengawas2 !== '' ? ' 1' : '' }},</div>
                <div class="sign-space"></div>
                <div style="font-weight:800; text-decoration:underline;">{{ $pengawas1 !== '' ? $pengawas1 : '( ........................................ )' }}</div>
                @if($pengawas2 !== '')
                    <div style="margin-top:6mm; font-weight:700;">Pengawas Ruang 2,</div>
                    <div class="sign-space" style="height:14mm;"></div>
                    <div style="font-weight:800; text-decoration:underline;">{{ $pengawas2 }}</div>
                @endif
            </div>
        </div>
    </div>

    {{-- HALAMAN 2 (OPSIONAL): LAMPIRAN DAFTAR HADIR DALAM 1 PAKET CETAK --}}
    @if($includeDaftarHadir)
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
            </div>
            <div class="kop-spacer"></div>
        </div>
        <div class="kop-divider"></div>

        <div class="doc-title" style="text-decoration:none; font-size:11pt;">LAMPIRAN DAFTAR HADIR PESERTA UJIAN</div>
        <div class="doc-subtitle">{{ $ujian->mapel?->mata_pelajaran ?? '-' }} &bull; Kelas {{ $ujian->kelas?->nama_kelas ?? '-' }} &bull; {{ $tanggalIndo }}</div>

        <table class="dh-table">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th style="width:65px;">No. Ujian</th>
                    <th style="width:90px;">NISN</th>
                    <th>Nama Peserta</th>
                    @if($mode === 'terisi')
                        <th style="width:76px;">Status</th>
                        <th style="width:120px;">Keterangan</th>
                    @else
                        <th colspan="2" style="width:150px;">Tanda Tangan</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($pesertaRows as $row)
                <tr>
                    <td style="text-align:center;">{{ $row->nomor_urut }}</td>
                    <td style="text-align:center; font-weight:700; font-family:monospace;">{{ $row->nomor_ujian }}</td>
                    <td style="text-align:center; font-family:monospace;">{{ $row->nisn }}</td>
                    <td style="font-weight:600; text-transform:uppercase;">{{ $row->nama }}</td>
                    @if($mode === 'terisi')
                        <td style="text-align:center; font-weight:700;">{{ ucfirst($row->status) }}</td>
                        <td style="font-size:8pt;">{{ $row->keterangan ?: '-' }}</td>
                    @else
                        @if($row->nomor_urut % 2 === 1)
                            <td class="ttd-cell" style="width:75px;">{{ $row->nomor_urut }}.</td>
                            <td class="ttd-cell" style="width:75px;"></td>
                        @else
                            <td class="ttd-cell" style="width:75px;"></td>
                            <td class="ttd-cell" style="width:75px;">{{ $row->nomor_urut }}.</td>
                        @endif
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</body>
</html>
