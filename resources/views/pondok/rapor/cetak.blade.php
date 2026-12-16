<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle ?? 'Laporan Hasil Belajar Santri' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 16mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #eef2f7;
            font-family: 'Arial', 'Helvetica Neue', sans-serif;
            color: #000000;
            font-size: 11pt;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #102a56;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.18);
        }

        .print-toolbar-title {
            font-weight: 700;
            font-size: 14px;
        }

        .print-toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .tb-btn {
            border: none;
            border-radius: 8px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .tb-btn-primary {
            background: #2563eb;
            color: #ffffff;
        }

        .tb-btn-light {
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
        }

        .rapor-sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            padding: 15mm 17mm;
            background: #ffffff;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }

        .rapor-sheet + .rapor-sheet {
            page-break-before: always;
            break-before: page;
        }

        .rapor-watermark {
            position: absolute;
            top: 44%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 118mm;
            opacity: 0.13;
            pointer-events: none;
            z-index: 0;
        }

        .rapor-content {
            position: relative;
            z-index: 1;
        }

        .rapor-title {
            text-align: center;
            font-size: 15.5pt;
            font-weight: 800;
            letter-spacing: 0.4px;
            margin: 0 0 18px;
            text-transform: uppercase;
        }

        .identitas-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10.8pt;
        }

        .identitas-table td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .identitas-label {
            width: 118px;
        }

        .identitas-colon {
            width: 14px;
            text-align: center;
        }

        .section-heading {
            font-size: 11pt;
            font-weight: 700;
            margin: 14px 0 5px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.3pt;
            background: transparent;
        }

        .data-table th,
        .data-table td {
            border: 1.2px solid #000000;
            padding: 4px 8px;
            vertical-align: middle;
        }

        .data-table thead th {
            text-align: center;
            font-weight: 700;
        }

        .col-no {
            width: 36px;
            text-align: center;
        }

        .col-hal {
            width: 82px;
            text-align: center;
        }

        .col-ket {
            width: 210px;
            text-align: center;
        }

        .col-angka {
            width: 78px;
            text-align: center;
        }

        .col-huruf {
            width: 185px;
            text-align: center;
        }

        .catatan-box {
            border: 1.2px solid #000000;
            min-height: 76px;
            padding: 8px 10px;
            font-size: 10.5pt;
            white-space: pre-line;
            background: transparent;
        }

        .rapor-date-line {
            text-align: center;
            margin: 22px 0 14px;
            font-size: 10.8pt;
        }

        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.8pt;
        }

        .ttd-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }

        .ttd-space {
            height: 64px;
        }

        .ttd-name {
            font-weight: 800;
            text-transform: uppercase;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .print-toolbar {
                display: none !important;
            }
            .rapor-sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div class="print-toolbar-title">
            {{ $pageTitle ?? 'Laporan Hasil Belajar Santri' }} &bull; {{ $periode->label }}
        </div>
        <div class="print-toolbar-actions">
            <a href="{{ route('pondok.rapor.index', ['periode_id' => $periode->id]) }}" class="tb-btn tb-btn-light">&larr; Kembali</a>
            <button type="button" class="tb-btn tb-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    @foreach($items as $item)
        <div class="rapor-sheet">
            @if($periode->tampilkan_watermark && file_exists(public_path('images/logo-pondok.png')))
                <img src="{{ asset('images/logo-pondok.png') }}" alt="Watermark Logo Pondok" class="rapor-watermark">
            @endif

            <div class="rapor-content">
                <h1 class="rapor-title">LAPORAN HASIL BELAJAR SANTRI</h1>

                <table class="identitas-table">
                    <tr>
                        <td class="identitas-label">Nama</td>
                        <td class="identitas-colon">:</td>
                        <td><strong>{{ $item['nama'] }}</strong></td>
                    </tr>
                    <tr>
                        <td class="identitas-label">Tanggal Masuk</td>
                        <td class="identitas-colon">:</td>
                        <td>{{ $item['tanggal_masuk'] }}</td>
                    </tr>
                    <tr>
                        <td class="identitas-label">Kelas</td>
                        <td class="identitas-colon">:</td>
                        <td>{{ $item['kelas'] }}</td>
                    </tr>
                </table>

                <div class="section-heading">1. Materi Makna</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th>Materi</th>
                            <th class="col-hal">Jumlah<br>Halaman</th>
                            <th class="col-ket">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($item['materis'] as $idx => $mat)
                            <tr>
                                <td class="col-no">{{ $idx + 1 }}</td>
                                <td>{{ $mat['nama_materi'] }}</td>
                                <td class="col-hal">{{ $mat['jumlah_halaman'] }}</td>
                                <td class="col-ket">{{ $mat['keterangan_tampil'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center; font-style:italic; padding:10px;">
                                    Belum ada daftar materi kurikulum untuk kelas pengajian ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="section-heading">2. Kemampuan</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="col-no">No</th>
                            <th rowspan="2">Materi</th>
                            <th colspan="2">Nilai</th>
                        </tr>
                        <tr>
                            <th class="col-angka">Angka</th>
                            <th class="col-huruf">Huruf</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($item['kemampuan'] as $km)
                            <tr>
                                <td class="col-no">{{ $km['no'] }}</td>
                                <td>{{ $km['label'] }}</td>
                                <td class="col-angka">{{ $km['angka'] !== null ? $km['angka'] : '-' }}</td>
                                <td class="col-huruf">{{ $km['huruf'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="section-heading">3. Catatan Pamong</div>
                <div class="catatan-box">{{ $item['catatan_pamong'] }}</div>

                <div class="rapor-date-line">{{ $periode->tanggal_rapor_formatted }}</div>

                <table class="ttd-table">
                    <tr>
                        <td>Wali Murid</td>
                        <td>{{ $item['pamong_jabatan'] }}</td>
                    </tr>
                    <tr>
                        <td class="ttd-space"></td>
                        <td class="ttd-space"></td>
                    </tr>
                    <tr>
                        <td>....................................</td>
                        <td class="ttd-name">{{ $item['pamong_nama'] ?: '....................................' }}</td>
                    </tr>
                </table>
            </div>
        </div>
    @endforeach
</body>
</html>
