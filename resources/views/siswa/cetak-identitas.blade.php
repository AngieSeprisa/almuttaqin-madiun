<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stiker Identitas Santri - {{ $siswa->nama_lengkap }}</title>
    <link rel="icon" type="image/png" href="{{ $header['logo_url'] }}">
    <style>
        :root {
            --accent: #00BFFF;
            --accent-dark: #0099cc;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #e5e7eb;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ===== Toolbar Kustomisasi (hanya tampil di layar) ===== */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px 16px;
            padding: 10px 18px;
            background: #ffffff;
            border-bottom: 1px solid #d1d5db;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }
        .toolbar-title { font-size: 14px; font-weight: 700; color: #0f172a; }
        .toolbar-title small { display: block; margin-top: 2px; font-size: 12px; font-weight: 500; color: #64748b; }
        .toolbar-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .toolbar form { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0; }
        .field-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        .field-chip label {
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            white-space: nowrap;
        }
        .field-chip input[type="number"] {
            width: 54px;
            height: 28px;
            padding: 0 6px;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 34px;
            padding: 0 13px;
            font-size: 12.5px;
            font-weight: 700;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .btn:hover { background: #f1f5f9; }
        .btn-primary {
            background: var(--accent);
            border-color: var(--accent-dark);
            color: #ffffff;
        }
        .btn-primary:hover { background: var(--accent-dark); }
        .btn-preset {
            height: 30px;
            padding: 0 10px;
            font-size: 11.5px;
            font-weight: 600;
            color: #0369a1;
            background: #f0f9ff;
            border-color: #bae6fd;
        }
        .btn-preset:hover { background: #e0f2fe; }

        /* ===== Lembar A4 Portrait (lebar konten 182mm: 2 besar 90mm atau 4 kecil 44mm) ===== */
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto;
            padding: 8mm 14mm;
            background: #ffffff;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.12);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2mm;
        }

        .row-besar {
            width: 182mm;
            display: grid;
            grid-template-columns: repeat(2, 90mm);
            gap: 2mm;
        }
        .row-kecil {
            width: 182mm;
            display: grid;
            grid-template-columns: repeat(4, 44mm);
            gap: 2mm;
        }

        /* =================================================================
           STIKER UKURAN BESAR (90 × 49 mm)
           ================================================================= */
        .sticker-besar {
            position: relative;
            width: 90mm;
            height: 49mm;
            padding: 1.4mm 2.4mm 0 2.4mm;
            border: 0.35mm solid #000000;
            background: #ffffff;
            color: #000000;
            overflow: hidden;
            font-family: "Times New Roman", Times, serif;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sticker-besar .st-logo-banner {
            position: absolute;
            top: 0;
            left: 2.2mm;
            width: 15.2mm;
            height: 16.8mm;
            background: var(--accent);
            clip-path: polygon(0 0, 100% 0, 100% 76%, 50% 100%, 0 76%);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding-top: 1.3mm;
        }
        .sticker-besar .st-logo {
            width: 11.8mm;
            height: 11.8mm;
            object-fit: contain;
            display: block;
            filter: drop-shadow(0 0 0.5mm rgba(255, 255, 255, 0.95));
        }
        .sticker-besar .st-head {
            display: flex;
            align-items: center;
            min-height: 15.6mm;
            padding-left: 16.8mm;
        }
        .sticker-besar .st-title {
            flex: 1;
            min-width: 0;
            text-align: center;
        }
        .sticker-besar .st-atas {
            font-family: "Arial Narrow", Arial, Helvetica, sans-serif;
            font-size: 8.4pt;
            font-weight: 800;
            letter-spacing: 0.2pt;
            line-height: 1.05;
            color: #000000;
            text-transform: uppercase;
        }
        .sticker-besar .st-bawah {
            margin-top: 0.4mm;
            font-family: "Times New Roman", Georgia, serif;
            font-weight: 700;
            color: var(--accent);
            line-height: 1.02;
            letter-spacing: 0.25pt;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .sticker-besar .st-alamat {
            margin-top: 0.8mm;
            padding: 0 0.8mm;
            font-family: "Arial Narrow", Arial, Helvetica, sans-serif;
            font-size: 3.9pt;
            font-weight: 700;
            line-height: 1.22;
            color: #111827;
            text-transform: uppercase;
        }
        .sticker-besar .st-kop-line {
            height: 0;
            border-top: 0.5pt solid var(--accent);
            margin: 0.85mm 1.5mm 0;
        }

        .sticker-besar .st-fields {
            margin-top: 1.6mm;
            font-size: 8.8pt;
            font-weight: 700;
            line-height: 1.2;
        }
        .sticker-besar .st-row {
            display: flex;
            align-items: flex-start;
        }
        .sticker-besar .st-lbl {
            width: 20.5mm;
            flex: none;
            text-transform: uppercase;
        }
        .sticker-besar .st-sep {
            width: 2.8mm;
            flex: none;
        }
        .sticker-besar .st-val {
            flex: 1;
            min-width: 0;
            overflow-wrap: anywhere;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .sticker-besar .st-val.clamp-2 { -webkit-line-clamp: 2; }
        .sticker-besar .st-val.clamp-3 { -webkit-line-clamp: 3; }
        .sticker-besar .st-val.clamp-1 { -webkit-line-clamp: 1; }
        .sticker-besar .st-row.is-last .st-val { max-width: 41mm; }

        .sticker-besar .st-badge {
            position: absolute;
            right: 0;
            bottom: 0;
            display: flex;
            align-items: flex-end;
            font-family: "Arial Narrow", Arial, Helvetica, sans-serif;
            font-weight: 800;
            text-transform: uppercase;
        }
        .sticker-besar .st-badge .a {
            padding: 0 1.2mm 0.8mm 0;
            font-size: 6.2pt;
            color: var(--accent);
            letter-spacing: 0.1pt;
        }
        .sticker-besar .st-badge .b {
            padding: 0.9mm 2mm 0.9mm 4.6mm;
            font-size: 6.6pt;
            color: #ffffff;
            background: var(--accent);
            letter-spacing: 0.15pt;
            clip-path: polygon(3mm 0, 100% 0, 100% 100%, 0 100%);
        }

        /* =================================================================
           STIKER UKURAN KECIL (44 × 23.5 mm)
           ================================================================= */
        .sticker-kecil {
            position: relative;
            width: 44mm;
            height: 23.5mm;
            padding: 0.8mm 1.3mm 0 1.3mm;
            border: 0.3mm solid #000000;
            background: #ffffff;
            color: #000000;
            overflow: hidden;
            font-family: "Times New Roman", Times, serif;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sticker-kecil .st-logo-banner {
            position: absolute;
            top: 0;
            left: 1.2mm;
            width: 7.4mm;
            height: 8.3mm;
            background: var(--accent);
            clip-path: polygon(0 0, 100% 0, 100% 76%, 50% 100%, 0 76%);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding-top: 0.65mm;
        }
        .sticker-kecil .st-logo {
            width: 5.7mm;
            height: 5.7mm;
            object-fit: contain;
            display: block;
            filter: drop-shadow(0 0 0.3mm rgba(255, 255, 255, 0.95));
        }
        .sticker-kecil .st-head {
            display: flex;
            align-items: center;
            min-height: 7.6mm;
            padding-left: 8.2mm;
        }
        .sticker-kecil .st-title {
            flex: 1;
            min-width: 0;
            text-align: center;
        }
        .sticker-kecil .st-atas {
            font-family: "Arial Narrow", Arial, Helvetica, sans-serif;
            font-size: 4.1pt;
            font-weight: 800;
            letter-spacing: 0.1pt;
            line-height: 1.05;
            color: #000000;
            text-transform: uppercase;
        }
        .sticker-kecil .st-bawah {
            margin-top: 0.2mm;
            font-family: "Times New Roman", Georgia, serif;
            font-weight: 700;
            color: var(--accent);
            line-height: 1.02;
            letter-spacing: 0.15pt;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .sticker-kecil .st-alamat {
            margin-top: 0.35mm;
            padding: 0 0.4mm;
            font-family: "Arial Narrow", Arial, Helvetica, sans-serif;
            font-size: 2.05pt;
            font-weight: 700;
            line-height: 1.15;
            color: #111827;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sticker-kecil .st-kop-line {
            height: 0;
            border-top: 0.35pt solid var(--accent);
            margin: 0.45mm 0.8mm 0;
        }

        .sticker-kecil .st-center-body {
            height: 11.4mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 0.4mm 1mm 1.8mm;
        }
        .sticker-kecil .st-sm-nama {
            font-size: 7.2pt;
            font-weight: 700;
            line-height: 1.12;
            color: #000000;
            max-width: 100%;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            overflow-wrap: anywhere;
        }
        .sticker-kecil .st-sm-daerah {
            margin-top: 0.4mm;
            font-size: 6.4pt;
            font-weight: 700;
            line-height: 1.1;
            color: #000000;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sticker-kecil .st-badge {
            position: absolute;
            right: 0;
            bottom: 0;
            display: flex;
            align-items: flex-end;
            font-family: "Arial Narrow", Arial, Helvetica, sans-serif;
            font-weight: 800;
            text-transform: uppercase;
        }
        .sticker-kecil .st-badge .a {
            padding: 0 0.7mm 0.4mm 0;
            font-size: 3.1pt;
            color: var(--accent);
            letter-spacing: 0.05pt;
        }
        .sticker-kecil .st-badge .b {
            padding: 0.45mm 1.1mm 0.45mm 2.4mm;
            font-size: 3.3pt;
            color: #ffffff;
            background: var(--accent);
            letter-spacing: 0.05pt;
            clip-path: polygon(1.6mm 0, 100% 0, 100% 100%, 0 100%);
        }

        @media screen and (max-width: 800px) {
            .sheet { transform-origin: top center; zoom: 0.45; }
        }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            html, body {
                width: 210mm;
                margin: 0;
                padding: 0;
                background: #ffffff;
            }
            .no-print { display: none !important; }
            .sheet {
                width: 210mm;
                height: 297mm;
                min-height: 0;
                margin: 0;
                padding: 8mm 14mm;
                zoom: 1 !important;
                transform: none !important;
                box-shadow: none;
                overflow: hidden;
                page-break-after: always;
                break-after: page;
            }
            .sheet:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-title">
            Stiker Identitas Santri
            <small>{{ $siswa->nama_lengkap }} &bull; {{ $jumlahBesar }} Besar + {{ $jumlahKecil }} Kecil &bull; Kertas A4 ({{ count($halaman) }} halaman)</small>
        </div>
        <div class="toolbar-actions">
            <form method="GET" action="{{ route('siswa.cetak-identitas', $siswa->id) }}">
                <div class="field-chip">
                    <label for="besar">Besar (90×49 mm)</label>
                    <input type="number" id="besar" name="besar" min="0" max="40" value="{{ $jumlahBesar }}">
                </div>
                <div class="field-chip">
                    <label for="kecil">Kecil (44×23,5 mm)</label>
                    <input type="number" id="kecil" name="kecil" min="0" max="80" value="{{ $jumlahKecil }}">
                </div>
                <button type="submit" class="btn">Terapkan</button>
            </form>
            <a href="{{ route('siswa.cetak-identitas', [$siswa->id, 'besar' => 10, 'kecil' => 4]) }}" class="btn btn-preset" title="1 Lembar A4 Penuh: 10 Besar + 4 Kecil">10B + 4K</a>
            <a href="{{ route('siswa.cetak-identitas', [$siswa->id, 'besar' => 10, 'kecil' => 0]) }}" class="btn btn-preset" title="10 Stiker Besar">10 Besar</a>
            <a href="{{ route('siswa.cetak-identitas', [$siswa->id, 'besar' => 0, 'kecil' => 24]) }}" class="btn btn-preset" title="24 Stiker Kecil">24 Kecil</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak</button>
            <button type="button" class="btn" onclick="window.close()">Tutup</button>
        </div>
    </div>

    @php
        $lenBawah = mb_strlen($header['bawah']);
        $ukuranBawahBesar = $lenBawah <= 14 ? 16.5 : ($lenBawah <= 20 ? 14 : ($lenBawah <= 28 ? 11.5 : 9.5));
        $ukuranBawahKecil = $lenBawah <= 14 ? 8.2 : ($lenBawah <= 20 ? 7.0 : ($lenBawah <= 28 ? 5.8 : 4.8));

        $alamatHeader = trim((string) ($header['alamat'] ?? ''));
        $telpHeader = trim((string) ($header['telepon'] ?? ''));
        if ($telpHeader !== '') {
            $alamatHeader .= ($alamatHeader !== '' ? ' - ' : '') . 'TELP ' . $telpHeader;
        }
    @endphp

    @foreach($halaman as $pageRows)
        <section class="sheet">
            @foreach($pageRows as $row)
                @if($row['type'] === 'besar')
                    <div class="row-besar">
                        @for($i = 0; $i < $row['count']; $i++)
                            <div class="sticker sticker-besar">
                                <div class="st-logo-banner">
                                    <img class="st-logo" src="{{ $header['logo_url'] }}" alt="Logo">
                                </div>
                                <div class="st-head">
                                    <div class="st-title">
                                        <div class="st-atas">{{ $header['atas'] }}</div>
                                        <div class="st-bawah" style="font-size: {{ $ukuranBawahBesar }}pt;">{{ $header['bawah'] }}</div>
                                        @if($alamatHeader !== '')
                                            <div class="st-alamat">{{ $alamatHeader }}</div>
                                        @endif
                                        <div class="st-kop-line"></div>
                                    </div>
                                </div>

                                <div class="st-fields">
                                    <div class="st-row">
                                        <span class="st-lbl">Nama</span><span class="st-sep">:</span>
                                        <span class="st-val clamp-2">{{ $stiker['nama'] }}</span>
                                    </div>
                                    <div class="st-row">
                                        <span class="st-lbl">Alamat</span><span class="st-sep">:</span>
                                        <span class="st-val clamp-3">{{ $stiker['alamat'] }}</span>
                                    </div>
                                    <div class="st-row">
                                        <span class="st-lbl">Kelompok</span><span class="st-sep">:</span>
                                        <span class="st-val clamp-1">{{ $stiker['kelompok'] }}</span>
                                    </div>
                                    <div class="st-row is-last">
                                        <span class="st-lbl">Daerah</span><span class="st-sep">:</span>
                                        <span class="st-val clamp-1">{{ $stiker['daerah'] }}</span>
                                    </div>
                                </div>

                                <div class="st-badge">
                                    <span class="a">Identitas</span>
                                    <span class="b">Kepemilikan</span>
                                </div>
                            </div>
                        @endfor
                    </div>
                @else
                    <div class="row-kecil">
                        @for($i = 0; $i < $row['count']; $i++)
                            <div class="sticker sticker-kecil">
                                <div class="st-logo-banner">
                                    <img class="st-logo" src="{{ $header['logo_url'] }}" alt="Logo">
                                </div>
                                <div class="st-head">
                                    <div class="st-title">
                                        <div class="st-atas">{{ $header['atas'] }}</div>
                                        <div class="st-bawah" style="font-size: {{ $ukuranBawahKecil }}pt;">{{ $header['bawah'] }}</div>
                                        @if($alamatHeader !== '')
                                            <div class="st-alamat">{{ $alamatHeader }}</div>
                                        @endif
                                        <div class="st-kop-line"></div>
                                    </div>
                                </div>

                                <div class="st-center-body">
                                    <div class="st-sm-nama">{{ $stiker['nama'] }}</div>
                                    <div class="st-sm-daerah">{{ $stiker['daerah'] }}</div>
                                </div>

                                <div class="st-badge">
                                    <span class="a">Identitas</span>
                                    <span class="b">Kepemilikan</span>
                                </div>
                            </div>
                        @endfor
                    </div>
                @endif
            @endforeach
        </section>
    @endforeach
</body>
</html>
