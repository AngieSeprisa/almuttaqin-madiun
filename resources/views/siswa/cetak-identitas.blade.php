<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stiker Identitas Santri - {{ $siswa->nama_lengkap }}</title>
    <link rel="icon" type="image/png" href="{{ $header['logo_url'] }}">
    <style>
        :root {
            --accent: #1f8a3b;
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

        /* ===== Toolbar (hanya tampil di layar) ===== */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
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
        .toolbar-title { font-size: 14px; font-weight: 700; color: #111827; }
        .toolbar-title small { display: block; margin-top: 2px; font-size: 12px; font-weight: 500; color: #6b7280; }
        .toolbar-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .toolbar form { display: flex; align-items: center; gap: 6px; margin: 0; }
        .toolbar label { font-size: 12.5px; font-weight: 600; color: #374151; }
        .toolbar input[type="number"] {
            width: 64px;
            height: 34px;
            padding: 0 8px;
            font-size: 13px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 34px;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
            cursor: pointer;
        }
        .btn:hover { background: #f3f4f6; }
        .btn-primary { background: #16a34a; border-color: #16a34a; color: #ffffff; }
        .btn-primary:hover { background: #15803d; }

        /* ===== Lembar A4 ===== */
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto;
            padding: 8mm;
            background: #ffffff;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.12);
            display: grid;
            grid-template-columns: repeat(2, 92mm);
            grid-auto-rows: 50mm;
            gap: 3mm 4mm;
            justify-content: center;
            align-content: start;
        }

        /* ===== Stiker ===== */
        .sticker {
            position: relative;
            width: 92mm;
            height: 50mm;
            padding: 1.6mm 2.5mm 0 2.5mm;
            border: 0.35mm solid #000;
            background: #ffffff;
            color: #000;
            overflow: hidden;
            font-family: "Times New Roman", Times, serif;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        /* Banner perisai hijau menempel di atas kiri di belakang logo (persis contoh) */
        .st-logo-banner {
            position: absolute;
            top: 0;
            left: 2.4mm;
            width: 15.5mm;
            height: 17.5mm;
            background: var(--accent);
            clip-path: polygon(0 0, 100% 0, 100% 76%, 50% 100%, 0 76%);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding-top: 1.4mm;
        }
        .st-logo {
            width: 12.2mm;
            height: 12.2mm;
            object-fit: contain;
            display: block;
            filter: drop-shadow(0 0 0.6mm rgba(255, 255, 255, 0.9));
        }
        .st-head {
            display: flex;
            align-items: center;
            min-height: 16.2mm;
            padding-left: 17.2mm;
        }
        .st-title { flex: 1; min-width: 0; text-align: center; }
        .st-atas {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.2pt;
            font-weight: 800;
            letter-spacing: 0.2pt;
            line-height: 1.1;
            text-transform: uppercase;
        }
        .st-bawah {
            font-weight: 700;
            color: var(--accent);
            line-height: 1.05;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .st-alamat {
            margin-top: 0.7mm;
            padding-bottom: 0.9mm;
            border-bottom: 0.35mm solid var(--accent);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 4.3pt;
            font-weight: 700;
            line-height: 1.25;
            text-transform: uppercase;
        }

        .st-fields { margin-top: 1.5mm; font-size: 9pt; font-weight: 700; line-height: 1.18; }
        .st-row { display: flex; align-items: flex-start; }
        .st-lbl { width: 21mm; flex: none; text-transform: uppercase; }
        .st-sep { width: 3mm; flex: none; }
        .st-val {
            flex: 1;
            min-width: 0;
            overflow-wrap: anywhere;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .st-val.clamp-2 { -webkit-line-clamp: 2; }
        .st-val.clamp-3 { -webkit-line-clamp: 3; }
        .st-val.clamp-1 { -webkit-line-clamp: 1; }
        .st-row.is-last .st-val { max-width: 42mm; }

        .st-badge {
            position: absolute;
            right: 0;
            bottom: 0;
            display: flex;
            align-items: flex-end;
            font-family: Arial, Helvetica, sans-serif;
            font-weight: 800;
            text-transform: uppercase;
        }
        .st-badge .a { padding: 0 1.4mm 0.8mm 0; font-size: 6pt; color: var(--accent); letter-spacing: 0.1pt; }
        .st-badge .b {
            padding: 0.9mm 2mm 0.9mm 4.6mm;
            font-size: 6.6pt;
            color: #ffffff;
            background: var(--accent);
            letter-spacing: 0.1pt;
            clip-path: polygon(3mm 0, 100% 0, 100% 100%, 0 100%);
        }

        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            html, body { background: #ffffff; }
            .no-print { display: none !important; }
            .sheet {
                width: 100%;
                margin: 0;
                padding: 0;
                min-height: 0;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            .sheet:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
        }

        @media (max-width: 800px) {
            .sheet { transform-origin: top center; zoom: 0.45; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-title">
            Stiker Identitas Santri
            <small>{{ $siswa->nama_lengkap }} &bull; {{ $jumlah }} stiker &bull; Kertas A4 ({{ count($halaman) }} halaman)</small>
        </div>
        <div class="toolbar-actions">
            <form method="GET" action="{{ route('siswa.cetak-identitas', $siswa->id) }}">
                <label for="jumlah">Jumlah stiker</label>
                <input type="number" id="jumlah" name="jumlah" min="1" max="40" value="{{ $jumlah }}">
                <button type="submit" class="btn">Terapkan</button>
            </form>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak</button>
            <button type="button" class="btn" onclick="window.close()">Tutup</button>
        </div>
    </div>

    @php
        $lenBawah = mb_strlen($header['bawah']);
        $ukuranBawah = $lenBawah <= 14 ? 17 : ($lenBawah <= 20 ? 14.5 : ($lenBawah <= 28 ? 12 : 10));
        $alamatHeader = $header['alamat'];
        if ($header['telepon'] !== '') {
            $alamatHeader .= ($alamatHeader !== '' ? ' — ' : '') . 'TELP : ' . $header['telepon'];
        }
    @endphp

    @foreach($halaman as $items)
        <section class="sheet">
            @foreach($items as $nomor)
                <div class="sticker">
                    <div class="st-logo-banner">
                        <img class="st-logo" src="{{ $header['logo_url'] }}" alt="Logo">
                    </div>
                    <div class="st-head">
                        <div class="st-title">
                            <div class="st-atas">{{ $header['atas'] }}</div>
                            <div class="st-bawah" style="font-size: {{ $ukuranBawah }}pt;">{{ $header['bawah'] }}</div>
                            @if($alamatHeader !== '')
                                <div class="st-alamat">{{ $alamatHeader }}</div>
                            @endif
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
            @endforeach
        </section>
    @endforeach
</body>
</html>
