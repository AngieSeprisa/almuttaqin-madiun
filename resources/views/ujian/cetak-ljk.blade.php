<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak LJK - {{ $ujian->nama_ujian }} ({{ $ujian->mapel?->mata_pelajaran ?? 'Mapel' }} - {{ $ujian->kelas?->nama_kelas ?? 'Kelas' }})</title>
    <style>
        /* CSS RESET & A4 PAGE SETUP */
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
            color: #000000;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        .no-print-bar {
            position: fixed;
            top: 16px;
            right: 16px;
            z-index: 10000;
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.25);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-print {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            font-size: 13.5px;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print:hover { background: #1d4ed8; }

        /* LEMBAR A4 PERSIS 210mm x 297mm */
        .ljk-sheet {
            width: 210mm;
            height: 297mm;
            margin: 20px auto;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
            page-break-after: always;
        }

        @media print {
            body { background: #ffffff; }
            .no-print-bar { display: none !important; }
            .ljk-sheet {
                margin: 0;
                box-shadow: none;
                page-break-after: always;
            }
        }

        /* 4 TITIK SUDUT HITAM PEKAT (FIDUCIAL MARKERS 10x10 mm pada margin 8mm) */
        .fiducial-marker {
            position: absolute;
            width: 10mm;
            height: 10mm;
            background: #000000 !important;
            z-index: 99;
        }
        .marker-tl { top: 8mm; left: 8mm; }
        .marker-tr { top: 8mm; right: 8mm; }
        .marker-bl { bottom: 8mm; left: 8mm; }
        .marker-br { bottom: 8mm; right: 8mm; }

        /* AREA KONTEN LEBAR PENUH (Lebar bersih 188mm: 11mm kiri s.d. 11mm kanan, sejajar tepi dalam kertas) */
        .ljk-content {
            position: absolute;
            top: 6.5mm;
            left: 11mm;
            right: 11mm;
            bottom: 18.5mm;
        }

        /* KOP RESMI MASING-MASING LEMBAGA (diberi inset agar logo tidak terlalu minggir & aman dari kotak sudut) */
        .ljk-kop {
            display: flex;
            align-items: center;
            gap: 3.5mm;
            margin: 0 9mm;
            padding: 0 9.5mm 1.5mm;
        }
        .ljk-kop-logo-wrap {
            width: 21mm;
            height: 21mm;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ljk-kop-logo {
            max-width: 21mm;
            max-height: 21mm;
            width: 21mm;
            height: 21mm;
            object-fit: contain;
            display: block;
        }
        .ljk-kop-spacer {
            width: 21mm;
            flex-shrink: 0;
        }
        .ljk-kop-text {
            flex: 1;
            min-width: 0;
            text-align: center;
        }
        .ljk-kop-yayasan {
            font-size: 7.4pt;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #1e293b;
            text-transform: uppercase;
            line-height: 1.2;
        }
        .ljk-kop-nama {
            font-size: 10.8pt;
            font-weight: 900;
            letter-spacing: 0.03em;
            color: #000000;
            text-transform: uppercase;
            line-height: 1.15;
            margin-top: 0.4mm;
        }
        .ljk-kop-alamat {
            font-size: 6.7pt;
            color: #334155;
            line-height: 1.28;
            margin-top: 0.7mm;
        }
        .ljk-kop-divider {
            border-top: 2px solid #000000;
            border-bottom: 0.75px solid #000000;
            height: 3px;
            margin: 0 9mm 1.8mm;
        }

        /* JUDUL DOKUMEN LJK */
        .ljk-doc-title {
            text-align: center;
            font-size: 8.8pt;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #0f172a;
            margin-bottom: 2mm;
        }

        /* IDENTITAS SISWA & QR / BARCODE */
        .ljk-identity-row {
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            gap: 2.5mm;
            margin-bottom: 2.2mm;
        }
        .ljk-identity-card {
            flex: 1;
            min-width: 0;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            padding: 5px 8px;
            background: #ffffff;
            display: flex;
            align-items: center;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.7pt;
        }
        .info-table td {
            padding: 1.6px 3px 1.6px 0;
            vertical-align: top;
            line-height: 1.28;
        }
        .info-table .info-lbl {
            color: #475569;
            white-space: nowrap;
        }
        .info-table .info-sep {
            width: 7px;
            text-align: center;
            color: #475569;
            white-space: nowrap;
        }
        .info-table .info-val {
            font-weight: 700;
            color: #0f172a;
        }
        .info-table .info-val-nowrap {
            white-space: nowrap;
        }

        /* QR CODE / BARCODE BOX (POJOK KANAN) */
        .qr-box-wrap {
            text-align: center;
            border: 1px solid #94a3b8;
            padding: 4px 6px;
            background: #ffffff;
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .qr-box-wrap .qr-caption {
            font-size: 6.4pt;
            font-weight: bold;
            font-family: monospace;
            margin-top: 2px;
            letter-spacing: 0.04em;
            color: #0f172a;
        }
        .code-view-qr svg,
        .code-view-barcode svg {
            max-width: 100%;
            max-height: 100%;
            width: 100%;
            height: 100%;
            display: block;
        }

        /* PETUNJUK PENGISIAN */
        .instruction-box {
            border: 1px solid #334155;
            border-radius: 3px;
            padding: 3.5px 8px;
            font-size: 6.8pt;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 2.4mm;
        }
        .instruction-samples {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
        }
        .sample-bubble {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            border: 1px solid #000;
            font-size: 6.5pt;
            margin-right: 2px;
        }
        .sample-bubble.filled {
            background: #000 !important;
            color: #fff;
        }

        /* OMR BUBBLE GRID */
        .omr-grid-container {
            display: grid;
            grid-template-columns: repeat({{ count($bubbleCoords) <= 40 ? 4 : 5 }}, 1fr);
            gap: 12px;
            margin-top: 4px;
        }
        .omr-column {
            border: 1px solid #94a3b8;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
        }
        .omr-col-header {
            background: #000000;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: center;
            padding: 3px 0;
            letter-spacing: 0.04em;
        }
        .omr-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 3.5px 6px;
            border-bottom: 1px dashed #cbd5e1;
        }
        .omr-row:last-child {
            border-bottom: none;
        }
        .omr-row:nth-child(5n+1) {
            background: #f1f5f9; /* shading pembantu per 5 nomor */
        }
        .omr-qnum {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            min-width: 20px;
        }
        .omr-bubbles {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .omr-bubble {
            width: 17px;
            height: 17px;
            border-radius: 50%;
            border: 1.2px solid #000000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 7pt;
            font-weight: bold;
            color: #000000;
            background: #ffffff;
        }

        /* AREA JAWABAN ESSAY DI HALAMAN 1 (DI BAWAH GRID PG TANPA MENGGESER OMR) */
        .essay-section-p1 {
            margin-top: 8px;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            padding: 5px 8px 6px;
            background: #ffffff;
        }
        .essay-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #64748b;
            padding-bottom: 3px;
            margin-bottom: 5px;
            font-size: 7.8pt;
            font-weight: 800;
            letter-spacing: 0.03em;
            color: #0f172a;
            text-transform: uppercase;
        }
        .essay-section-note {
            font-size: 6.8pt;
            font-weight: 600;
            color: #475569;
            text-transform: none;
            letter-spacing: 0;
        }
        .essay-item {
            margin-bottom: 4px;
        }
        .essay-item:last-child {
            margin-bottom: 0;
        }
        .essay-line-row {
            display: flex;
            align-items: flex-end;
            gap: 5px;
            height: 5.3mm;
        }
        .essay-num-label {
            font-size: 8pt;
            font-weight: 700;
            color: #0f172a;
            min-width: 18px;
            line-height: 1;
            padding-bottom: 1px;
        }
        .essay-write-line {
            flex: 1;
            height: 100%;
            border-bottom: 0.75pt dotted #64748b;
        }

        /* MODE ESSAY PENUH SAMPAI BAWAH KHUSUS MATEMATIKA & IPA (TANPA MENGGESER OMR PG) */
        .ljk-content.is-essay-full {
            display: flex;
            flex-direction: column;
            padding-bottom: 7.5mm;
        }
        .ljk-content.is-essay-full > * {
            flex-shrink: 0;
        }
        .ljk-content.is-essay-full > .essay-section-p1.is-full-height {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            padding: 6px 9px 8px;
        }
        .essay-section-p1.is-full-height .essay-items-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .essay-section-p1.is-full-height .essay-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            margin-bottom: 4px;
            padding-bottom: 4px;
            border-bottom: 0.6pt solid #e2e8f0;
        }
        .essay-section-p1.is-full-height .essay-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .essay-section-p1.is-full-height .essay-line-row {
            flex: 1;
            min-height: 4.8mm;
            height: auto;
        }

        /* HALAMAN BELAKANG LANJUTAN ESSAY (OTOMATIS BILA RUANG HALAMAN 1 KURANG) */
        .ljk-sheet-essay .essay-back-content {
            position: absolute;
            top: 11mm;
            left: 11mm;
            right: 11mm;
            bottom: 13mm;
        }
        .ljk-sheet-essay .essay-back-content.is-essay-full {
            display: flex;
            flex-direction: column;
            padding-bottom: 7.5mm;
        }
        .ljk-sheet-essay .essay-back-content.is-essay-full .essay-back-header {
            flex-shrink: 0;
        }
        .ljk-sheet-essay .essay-back-content.is-essay-full .essay-back-items-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .ljk-sheet-essay .essay-back-content.is-essay-full .essay-back-item {
            flex: 1;
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .ljk-sheet-essay .essay-back-content.is-essay-full .essay-back-line-row {
            flex: 1;
            min-height: 5.2mm;
            height: auto;
        }
        .essay-back-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .essay-back-brand {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .essay-back-logo {
            width: 14mm;
            height: 14mm;
            object-fit: contain;
            flex-shrink: 0;
        }
        .essay-back-header h2 {
            font-size: 10.5pt;
            font-weight: 800;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #0f172a;
        }
        .essay-back-meta {
            font-size: 8pt;
            color: #334155;
            margin-top: 2px;
        }
        .essay-back-item {
            margin-bottom: 8px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 9px 7px;
        }
        .essay-back-line-row {
            display: flex;
            align-items: flex-end;
            gap: 6px;
            height: 6mm;
        }

        /* FOOTER / TANDA TANGAN */
        .ljk-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 7.3pt;
            color: #334155;
            padding-top: 4px;
            border-top: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>

    @php
        $activeCodeType = ($tipeKode ?? 'qr') === 'barcode' ? 'barcode' : 'qr';
        $essayLayout = $essayLayout ?? ['has_essay' => false, 'page1_numbers' => [], 'page1_lines' => 0, 'extra_pages' => [], 'total_pages_per_siswa' => 1];
        $kop = $kop ?? \App\Models\Lembaga::kopForJenjang($ujian->kelas?->jenjang ?? 'yayasan');
        $kopNamaLines = array_values(array_filter($kop['nama_lines'] ?? [$kop['nama'] ?? 'YAYASAN PONDOK PESANTREN MUTTAQIN']));
        $kopKontakParts = [];
        if (!empty($kop['telepon'])) {
            $kopKontakParts[] = 'Telp. ' . $kop['telepon'];
        }
        if (!empty($kop['email'])) {
            $kopKontakParts[] = 'Email: ' . $kop['email'];
        }
        $kopKontakLine = implode('  •  ', $kopKontakParts);
    @endphp

    <div class="no-print-bar">
        <span style="font-size:13px; font-weight:600; color:#334155;">
            {{ count($siswas) }} Siswa Siap Cetak
            @if(($essayLayout['total_pages_per_siswa'] ?? 1) > 1)
                &bull; {{ $essayLayout['total_pages_per_siswa'] }} Hal/Siswa (Otomatis Lanjut Halaman Belakang)
            @elseif($essayLayout['has_essay'] ?? false)
                &bull; 1 Halaman A4 (PG + Essay)
            @endif
        </span>

        <div style="display:inline-flex; align-items:center; background:#f1f5f9; padding:3px; border-radius:8px; border:1px solid #cbd5e1;">
            <button type="button" id="btnSwitchQr" onclick="switchIdentCode('qr')" style="border:none; background:{{ $activeCodeType === 'qr' ? '#2563eb' : 'transparent' }}; color:{{ $activeCodeType === 'qr' ? '#ffffff' : '#475569' }}; font-size:12px; font-weight:700; padding:6px 12px; border-radius:6px; cursor:pointer;">
                QR Code
            </button>
            <button type="button" id="btnSwitchBarcode" onclick="switchIdentCode('barcode')" style="border:none; background:{{ $activeCodeType === 'barcode' ? '#2563eb' : 'transparent' }}; color:{{ $activeCodeType === 'barcode' ? '#ffffff' : '#475569' }}; font-size:12px; font-weight:700; padding:6px 12px; border-radius:6px; cursor:pointer;">
                Barcode Garis
            </button>
        </div>

        <button type="button" class="btn-print" onclick="window.print()">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            <span>Cetak Seluruh LJK (A4)</span>
        </button>
    </div>

    @php
        $hasPgGrid = count($bubbleCoords) > 0;
        $numCols = $hasPgGrid ? (count($bubbleCoords) <= 40 ? 4 : 5) : 4;
        $perCol = $hasPgGrid ? (int) ceil(count($bubbleCoords) / $numCols) : 0;
        $opsiList = $ujian->jumlah_opsi == 5 ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
        $isEssayFull = !empty($essayLayout['full_height']) && !empty($essayLayout['page1_numbers']);
    @endphp

    @foreach($siswas as $siswa)
    <div class="ljk-sheet">
        {{-- 4 SUDUT KOTAK REFERENSI HITAM PRESISI (FIDUCIAL MARKERS) --}}
        <div class="fiducial-marker marker-tl"></div>
        <div class="fiducial-marker marker-tr"></div>
        <div class="fiducial-marker marker-bl"></div>
        <div class="fiducial-marker marker-br"></div>

        <div class="ljk-content {{ $isEssayFull ? 'is-essay-full' : '' }}">
            {{-- KOP RESMI MASING-MASING LEMBAGA --}}
            <div class="ljk-kop">
                <div class="ljk-kop-logo-wrap">
                    <img src="{{ $kop['logo_url'] }}" alt="Logo {{ $kop['nama'] }}" class="ljk-kop-logo">
                </div>
                <div class="ljk-kop-text">
                    @if(!empty($kop['yayasan_nama']))
                        <div class="ljk-kop-yayasan">{{ $kop['yayasan_nama'] }}</div>
                    @endif
                    <div class="ljk-kop-nama">@foreach($kopNamaLines as $idx => $line)@if($idx > 0)<br>@endif{{ $line }}@endforeach</div>
                    @if(!empty($kop['alamat']))
                        <div class="ljk-kop-alamat">{{ $kop['alamat'] }}</div>
                    @endif
                    @if($kopKontakLine !== '')
                        <div class="ljk-kop-alamat">{{ $kopKontakLine }}</div>
                    @endif
                </div>
                <div class="ljk-kop-spacer"></div>
            </div>
            <div class="ljk-kop-divider"></div>

            <div class="ljk-doc-title">LEMBAR JAWAB UJIAN KOMPUTER (LJK)</div>

            {{-- IDENTITAS PESERTA & QR / BARCODE --}}
            <div class="ljk-identity-row">
                <div class="ljk-identity-card">
                    <table class="info-table">
                        <tr>
                            <td class="info-lbl" style="width:58px;">Nama Ujian</td>
                            <td class="info-sep">:</td>
                            <td class="info-val" style="width:45%;">{{ $ujian->nama_ujian }}</td>
                            <td style="width:10px;"></td>
                            <td class="info-lbl" style="width:56px;">Nama Siswa</td>
                            <td class="info-sep">:</td>
                            <td class="info-val" style="text-transform:uppercase; word-break:break-word;">{{ $siswa->nama_lengkap }}</td>
                        </tr>
                        <tr>
                            <td class="info-lbl">Mata Pelajaran</td>
                            <td class="info-sep">:</td>
                            <td class="info-val">{{ $ujian->mapel?->mata_pelajaran ?? '-' }}</td>
                            <td></td>
                            <td class="info-lbl">NISN</td>
                            <td class="info-sep">:</td>
                            <td class="info-val info-val-nowrap" style="font-family:monospace;">{{ $siswa->nisn ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td class="info-lbl">Kelas / Ruang</td>
                            <td class="info-sep">:</td>
                            <td class="info-val info-val-nowrap">{{ $ujian->kelas?->nama_kelas ?? '-' }}</td>
                            <td></td>
                            <td class="info-lbl">Tanggal Ujian</td>
                            <td class="info-sep">:</td>
                            <td class="info-val info-val-nowrap">{{ $ujian->tanggal_ujian?->translatedFormat('d F Y') ?? date('d/m/Y') }}</td>
                        </tr>
                    </table>
                </div>

                {{-- PILIHAN QR CODE ATAU BARCODE DI POJOK KANAN (TIDAK DICETAK KEDUANYA) --}}
                <div class="qr-box-wrap">
                    <div class="code-view-qr" style="width:28mm; height:28mm; display:{{ $activeCodeType === 'qr' ? 'flex' : 'none' }}; align-items:center; justify-content:center; margin:0 auto;">
                        {!! $qrCodes[$siswa->id] ?? '' !!}
                    </div>
                    <div class="code-view-barcode" style="width:42mm; height:20mm; display:{{ $activeCodeType === 'barcode' ? 'flex' : 'none' }}; align-items:center; justify-content:center; margin:0 auto;">
                        {!! $barcodes[$siswa->id] ?? '' !!}
                    </div>
                    <div class="qr-caption">ID: {{ $ujian->kode_ujian }}-{{ str_pad($siswa->id, 4, '0', STR_PAD_LEFT) }}</div>
                </div>
            </div>

            {{-- KOTAK PETUNJUK & TATA TERTIB UJIAN --}}
            <div class="instruction-box">
                <div style="flex:1;">
                    <strong style="color:#0f172a;">PETUNJUK & TATA TERTIB:</strong>
                    <div style="font-size:6.5pt; color:#334155; line-height:1.3; margin-top:1.5px; white-space:pre-line;">{{ $ujian->peraturan_efektif }}</div>
                </div>
                @if($hasPgGrid)
                <div class="instruction-samples" style="flex-shrink:0;">
                    <span>Benar: <span class="sample-bubble filled">A</span></span>
                    <span>Salah: <span class="sample-bubble">✓</span> <span class="sample-bubble">✗</span> <span class="sample-bubble">●</span></span>
                </div>
                @endif
            </div>

            {{-- OMR BUBBLE GRID (PILIHAN GANDA) --}}
            @if($hasPgGrid)
            <div class="omr-grid-container">
                @for($c = 0; $c < $numCols; $c++)
                    @php
                        $startNo = ($c * $perCol) + 1;
                        $endNo = min(count($bubbleCoords), ($c + 1) * $perCol);
                    @endphp
                    <div class="omr-column">
                        <div class="omr-col-header">NOMOR {{ $startNo }} - {{ $endNo }}</div>

                        @for($no = $startNo; $no <= $endNo; $no++)
                        <div class="omr-row">
                            <span class="omr-qnum">{{ str_pad($no, 2, '0', STR_PAD_LEFT) }}.</span>
                            <div class="omr-bubbles">
                                @foreach($opsiList as $opsi)
                                <span class="omr-bubble">{{ $opsi }}</span>
                                @endforeach
                            </div>
                        </div>
                        @endfor
                    </div>
                @endfor
            </div>
            @endif

            {{-- AREA JAWABAN ESSAY PADA HALAMAN 1 (OTOMATIS SESUAI RUANG TERSEDIA) --}}
            @if(!empty($essayLayout['page1_numbers']))
            <div class="essay-section-p1 {{ $isEssayFull ? 'is-full-height' : '' }}">
                <div class="essay-section-header">
                    <span>{{ $hasPgGrid ? 'BAGIAN II — JAWABAN ESSAY / URAIAN' : 'LEMBAR JAWABAN ESSAY / URAIAN' }}</span>
                    @if(!empty($essayLayout['extra_pages']))
                        <span class="essay-section-note">Nomor {{ min($essayLayout['page1_numbers']) }}–{{ max($essayLayout['page1_numbers']) }} (Berlanjut di halaman belakang)</span>
                    @endif
                </div>

                <div class="essay-items-wrap">
                    @foreach($essayLayout['page1_numbers'] as $essayNo)
                    <div class="essay-item">
                        @for($ln = 0; $ln < $essayLayout['page1_lines']; $ln++)
                        <div class="essay-line-row">
                            <span class="essay-num-label">{{ $ln === 0 ? $essayNo . '.' : '' }}</span>
                            <div class="essay-write-line"></div>
                        </div>
                        @endfor
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- FOOTER / CATATAN KALIBRASI --}}
            <div class="ljk-footer">
                <div>
                    Sistem Koreksi Otomatis OMR &bull; {{ $kop['nama'] }} &bull; Pastikan 4 kotak sudut hitam tidak tertutup.
                </div>
                <div style="text-align:right;">
                    Tanda Tangan Siswa: _____________________
                </div>
            </div>
        </div>
    </div>

    {{-- HALAMAN BELAKANG OTOMATIS BILA SOAL ESSAY MELEBIHI RUANG HALAMAN 1 --}}
    @if(!empty($essayLayout['extra_pages']))
        @foreach($essayLayout['extra_pages'] as $extraPage)
        <div class="ljk-sheet ljk-sheet-essay">
            <div class="essay-back-content {{ !empty($essayLayout['full_height']) ? 'is-essay-full' : '' }}">
                <div class="essay-back-header">
                    <div class="essay-back-brand">
                        <img src="{{ $kop['logo_url'] }}" alt="Logo {{ $kop['nama'] }}" class="essay-back-logo">
                        <div>
                            <div style="font-size:7.5pt; font-weight:700; color:#475569; text-transform:uppercase;">{{ $kop['nama'] }}</div>
                            <h2>LANJUTAN JAWABAN ESSAY / URAIAN</h2>
                            <div class="essay-back-meta">
                                <strong>Nama:</strong> {{ $siswa->nama_lengkap }} &bull;
                                <strong>NISN:</strong> {{ $siswa->nisn ?: '-' }} &bull;
                                <strong>Kelas:</strong> {{ $ujian->kelas?->nama_kelas ?? '-' }} &bull;
                                <strong>Mapel:</strong> {{ $ujian->mapel?->mata_pelajaran ?? '-' }}
                            </div>
                        </div>
                    </div>
                    <div style="text-align:right; font-size:8pt; font-weight:700; color:#334155;">
                        <div>{{ $ujian->kode_ujian }}</div>
                        <div>Halaman {{ $extraPage['page_number'] }} dari {{ $essayLayout['total_pages_per_siswa'] }}</div>
                    </div>
                </div>

                <div class="essay-back-items-wrap">
                    @foreach($extraPage['numbers'] as $essayNo)
                    <div class="essay-back-item">
                        @for($ln = 0; $ln < $extraPage['lines']; $ln++)
                        <div class="essay-back-line-row">
                            <span class="essay-num-label">{{ $ln === 0 ? $essayNo . '.' : '' }}</span>
                            <div class="essay-write-line"></div>
                        </div>
                        @endfor
                    </div>
                    @endforeach
                </div>

                <div class="ljk-footer" style="bottom:0;">
                    <div>
                        Lanjutan Jawaban Essay &bull; {{ $ujian->nama_ujian }} &bull; Halaman {{ $extraPage['page_number'] }}/{{ $essayLayout['total_pages_per_siswa'] }}
                    </div>
                    <div style="text-align:right;">
                        Paraf Pengawas: _____________________
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    @endif
    @endforeach

    <script>
        function switchIdentCode(mode) {
            const isBarcode = (mode === 'barcode');
            document.querySelectorAll('.code-view-qr').forEach(el => {
                el.style.display = isBarcode ? 'none' : 'flex';
            });
            document.querySelectorAll('.code-view-barcode').forEach(el => {
                el.style.display = isBarcode ? 'flex' : 'none';
            });

            const btnQr = document.getElementById('btnSwitchQr');
            const btnBc = document.getElementById('btnSwitchBarcode');
            if (btnQr && btnBc) {
                btnQr.style.background = isBarcode ? 'transparent' : '#2563eb';
                btnQr.style.color = isBarcode ? '#475569' : '#ffffff';
                btnBc.style.background = isBarcode ? '#2563eb' : 'transparent';
                btnBc.style.color = isBarcode ? '#ffffff' : '#475569';
            }
        }
    </script>
</body>
</html>
