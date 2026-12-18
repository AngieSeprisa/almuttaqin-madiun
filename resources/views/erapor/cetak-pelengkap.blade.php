<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelengkap Rapor — Kelas {{ $classroom->nama_kelas }} ({{ $lembaga->nama }})</title>
    @php
        $kertas = $setting['kertas'] ?? 'A4';
        $pageWNum = $kertas === 'F4' ? 215 : 210;
        $pageHNum = $kertas === 'F4' ? 330 : 297;
        $pageW = $pageWNum . 'mm';
        $pageH = $pageHNum . 'mm';
        $mTop = (int) ($setting['margin_top'] ?? 15);
        $mRight = (int) ($setting['margin_right'] ?? 15);
        $mBottom = (int) ($setting['margin_bottom'] ?? 15);
        $mLeft = (int) ($setting['margin_left'] ?? 15);
        $contentH = max(200, $pageHNum - $mTop - $mBottom);
        $showTtd = !empty($setting['tampilkan_ttd']);
        $tglRaporText = $periode->tanggal_rapor
            ? $periode->tanggal_rapor->locale('id')->translatedFormat('d F Y')
            : now()->locale('id')->translatedFormat('d F Y');
        $tempatRapor = $periode->tempat_rapor ?: 'Madiun';
        $labelNip = $periode->label_nip ?: ($lembaga->label_nip ?: 'NIP');
    @endphp
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        html, body {
            font-family: "Times New Roman", Times, Georgia, serif;
            background: #cbd5e1;
            color: #000000;
            font-size: 11pt;
            line-height: 1.4;
        }

        @page {
            size: {{ $pageW }} {{ $pageH }};
            margin: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm;
        }

        /* Toolbar mengambang (hanya tampil di layar) */
        .no-print-bar {
            position: fixed;
            top: 14px;
            right: 14px;
            z-index: 9999;
            background: #ffffff;
            padding: 9px 14px;
            border-radius: 10px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.22);
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: Arial, Helvetica, sans-serif;
            border: 1px solid #e2e8f0;
        }
        .no-print-select {
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 6px 10px;
            font-size: 12.5px;
            font-weight: 600;
            color: #0f172a;
            background: #f8fafc;
            cursor: pointer;
        }
        .btn-print {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 7px 16px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 7px;
            cursor: pointer;
        }
        .btn-print:hover { background: #1d4ed8; }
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

        /* Kertas pratinjau di layar */
        .sheet {
            width: {{ $pageW }};
            min-height: {{ $pageH }};
            margin: 18px auto;
            background: #ffffff;
            padding: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.16);
            position: relative;
            page-break-after: always;
            break-after: page;
        }
        .sheet:last-of-type {
            page-break-after: auto;
            break-after: auto;
        }

        /* ====== HALAMAN 1: SAMPUL RAPOR ====== */
        .cover-outer {
            width: 100%;
            height: {{ $contentH }}mm;
            border: 2pt solid #000000;
            padding: 2.2mm;
            display: flex;
            flex-direction: column;
        }
        .cover-inner {
            width: 100%;
            height: 100%;
            flex: 1 1 auto;
            border: 0.8pt solid #000000;
            padding: 18mm 14mm 16mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
        }
        .cover-top {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .cover-logos {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 18mm;
            margin-bottom: 10mm;
        }
        .cover-logos img {
            height: 32mm;
            max-width: 38mm;
            object-fit: contain;
        }
        .cover-title {
            font-size: 19pt;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            line-height: 1.38;
        }
        .cover-school {
            font-size: 15pt;
            font-weight: 700;
            margin-top: 4mm;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .cover-box {
            width: 100%;
            max-width: 136mm;
            margin: 0 auto;
        }
        .cover-label {
            font-size: 11.5pt;
            margin-bottom: 2.5mm;
        }
        .cover-field {
            border: 1.2pt solid #000000;
            padding: 3.5mm 6mm;
            min-height: 12mm;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 7mm;
            line-height: 1.3;
        }
        .cover-field.field-nis {
            font-size: 12pt;
            margin-bottom: 0;
            letter-spacing: 0.03em;
        }
        .cover-footer {
            font-size: 12pt;
            font-weight: 700;
            text-transform: uppercase;
            line-height: 1.5;
            letter-spacing: 0.02em;
        }

        /* ====== JUDUL HALAMAN 2, 3, 4 ====== */
        .sec-title {
            text-align: center;
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            line-height: 1.4;
            letter-spacing: 0.03em;
            margin-bottom: 5mm;
        }
        .sec-title-school {
            margin-top: 6mm;
            margin-bottom: 10mm;
            padding-bottom: 4mm;
            border-bottom: 2pt double #000000;
        }

        /* ====== HALAMAN 2: IDENTITAS SEKOLAH ====== */
        table.school-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5pt;
            line-height: 1.45;
        }
        table.school-tbl td {
            padding: 3.2mm 1.5mm;
            vertical-align: top;
        }
        table.school-tbl td.lbl { width: 52mm; }
        table.school-tbl td.sep { width: 5mm; text-align: center; }

        /* ====== HALAMAN 3: IDENTITAS PESERTA DIDIK (PAS 1 HALAMAN A4) ====== */
        table.bio-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            line-height: 1.32;
        }
        table.bio-tbl td {
            padding: 1.15mm 1mm;
            vertical-align: top;
        }
        table.bio-tbl td.no { width: 7.5mm; }
        table.bio-tbl td.lbl { width: 52mm; }
        table.bio-tbl td.lbl-sub { width: 52mm; padding-left: 4mm; }
        table.bio-tbl td.sep { width: 4.5mm; text-align: center; }

        .foto-sign-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 7mm;
            padding: 0 4mm 0 24mm;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .pas-foto-box {
            width: 30mm;
            height: 40mm;
            border: 1pt solid #000000;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 9pt;
            color: #334155;
            overflow: hidden;
            flex-shrink: 0;
        }
        .pas-foto-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .ttd-block {
            width: 72mm;
            text-align: left;
            font-size: 10pt;
            line-height: 1.35;
        }
        .ttd-space {
            height: 18mm;
            position: relative;
            display: flex;
            align-items: center;
        }
        .ttd-space img {
            max-height: 18mm;
            max-width: 48mm;
            object-fit: contain;
        }

        /* ====== HALAMAN 4: KETERANGAN PINDAH SEKOLAH ====== */
        .mutasi-student-line {
            margin-bottom: 4mm;
            font-size: 10.5pt;
        }
        .mutasi-sub {
            font-size: 10.5pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 4mm;
            margin-bottom: 2mm;
            letter-spacing: 0.02em;
        }
        table.mutasi-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            line-height: 1.38;
        }
        table.mutasi-tbl th,
        table.mutasi-tbl td {
            border: 0.8pt solid #000000;
            padding: 2mm 2.4mm;
            vertical-align: top;
        }
        table.mutasi-tbl th {
            text-align: center;
            vertical-align: middle;
            font-weight: 700;
            background: #f1f5f9;
            font-size: 9pt;
        }
        table.mutasi-tbl tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .mutasi-sign-cell {
            font-size: 8.5pt;
            line-height: 1.35;
        }
        .sign-gap {
            height: 8mm;
        }
        .sign-gap-lg {
            height: 15mm;
        }
        .dot-line {
            display: inline-block;
            border-bottom: 0.6pt solid #000000;
            min-width: 34mm;
            height: 3.2mm;
            vertical-align: baseline;
        }
        .masuk-info-tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .masuk-info-tbl td {
            border: none !important;
            padding: 1.2mm 0.5mm !important;
            vertical-align: bottom;
        }
        .masuk-info-tbl td.m-lbl { width: 43mm; white-space: nowrap; }
        .masuk-info-tbl td.m-sep { width: 3mm; text-align: center; }
        .masuk-info-tbl td.m-val { border-bottom: 0.6pt solid #000000 !important; }

        /* ====== ATURAN CETAK (PRINT) ====== */
        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print-bar {
                display: none !important;
            }
            .sheet {
                width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                page-break-after: always;
                break-after: page;
            }
            .sheet:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
            /* Gunakan 99.2vh agar bingkai sampul selalu penuh simetris pada kertas A4, F4, maupun Legal di semua printer */
            .sheet-cover {
                height: 99.2vh !important;
                overflow: hidden;
            }
            .cover-outer {
                height: 100% !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <span style="font-size:12.5px; color:#334155;">
            <strong>Pelengkap Rapor</strong> ({{ $students->count() }} siswa &bull; 4 hal/siswa)
        </span>
        <select class="no-print-select" aria-label="Pilih ukuran kertas" onchange="switchPaperSize(this.value)">
            <option value="A4" {{ $kertas === 'A4' ? 'selected' : '' }}>Kertas A4</option>
            <option value="F4" {{ $kertas === 'F4' ? 'selected' : '' }}>Kertas F4</option>
        </select>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
    </div>

    @foreach($students as $siswa)
        @php
            $p = $siswa->pendaftaran;
            $tempatLahir = trim((string) ($p?->tempat_lahir ?? ''));
            $tglLahir = $p?->tanggal_lahir ? $p->tanggal_lahir->locale('id')->translatedFormat('d F Y') : '';
            $ttl = ($tempatLahir !== '' || $tglLahir !== '')
                ? trim(($tempatLahir ?: '-') . ', ' . ($tglLahir ?: '-'))
                : '-';
            $alamatSiswa = trim((string) ($p?->alamat_stiker ?? '')) ?: '-';
            $tglDiterima = $siswa->tanggal_diterima
                ? $siswa->tanggal_diterima->locale('id')->translatedFormat('d F Y')
                : ($p?->created_at ? $p->created_at->locale('id')->translatedFormat('d F Y') : '-');
            $waliPek = trim((string) ($siswa->wali_pekerjaan ?? ''));
            $waliHp = trim((string) ($siswa->wali_hp ?? ''));
            $waliPekClean = ($waliPek !== '' && $waliPek !== '-') ? $waliPek : '';
            $waliHpClean = ($waliHp !== '' && $waliHp !== '-') ? $waliHp : '';
            $waliInfo = ($waliPekClean !== '' && $waliHpClean !== '')
                ? ($waliPekClean . ' / ' . $waliHpClean)
                : ($waliPekClean ?: ($waliHpClean ?: '-'));
        @endphp

        {{-- HALAMAN 1: SAMPUL RAPOR --}}
        <section class="sheet sheet-cover">
            <div class="cover-outer">
                <div class="cover-inner">
                    <div class="cover-top">
                        <div class="cover-logos">
                            @if($lembaga->logo_pemda_url)
                                <img src="{{ $lembaga->logo_pemda_url }}" alt="Logo Pemda">
                            @endif
                            <img src="{{ $lembaga->logo_url }}" alt="Logo {{ $lembaga->nama }}">
                        </div>
                        <div class="cover-title">
                            RAPOR<br>PESERTA DIDIK
                        </div>
                        <div class="cover-school">{{ $lembaga->nama }}</div>
                    </div>

                    <div class="cover-box">
                        <div class="cover-label">Nama Peserta Didik :</div>
                        <div class="cover-field">{{ $siswa->nama_lengkap }}</div>

                        <div class="cover-label">NIS / NISN :</div>
                        <div class="cover-field field-nis">{{ $siswa->no_induk_tampil ?: '-' }} / {{ $siswa->nisn ?: '-' }}</div>
                    </div>

                    <div class="cover-footer">
                        KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH<br>
                        REPUBLIK INDONESIA
                    </div>
                </div>
            </div>
        </section>

        {{-- HALAMAN 2: IDENTITAS SATUAN PENDIDIKAN --}}
        <section class="sheet">
            <div class="sec-title sec-title-school">
                RAPOR PESERTA DIDIK<br>{{ strtoupper($lembaga->nama) }}
            </div>
            <table class="school-tbl">
                <tr><td class="lbl">Nama Sekolah</td><td class="sep">:</td><td><strong>{{ $lembaga->nama }}</strong></td></tr>
                <tr><td class="lbl">NPSN</td><td class="sep">:</td><td>{{ $lembaga->npsn ?: '-' }}</td></tr>
                <tr><td class="lbl">NIS / NSS / NDS</td><td class="sep">:</td><td>{{ $lembaga->nss ?: '-' }}</td></tr>
                <tr><td class="lbl">Alamat Sekolah</td><td class="sep">:</td><td>{{ $lembaga->alamat ?: '-' }}</td></tr>
                <tr><td class="lbl">Kode Pos</td><td class="sep">:</td><td>{{ $lembaga->kode_pos ?: '-' }}</td></tr>
                <tr><td class="lbl">Desa / Kelurahan</td><td class="sep">:</td><td>{{ $lembaga->kelurahan ?: '-' }}</td></tr>
                <tr><td class="lbl">Kecamatan</td><td class="sep">:</td><td>{{ $lembaga->kecamatan ?: '-' }}</td></tr>
                <tr><td class="lbl">Kabupaten / Kota</td><td class="sep">:</td><td>{{ $lembaga->kab_kota ?: '-' }}</td></tr>
                <tr><td class="lbl">Provinsi</td><td class="sep">:</td><td>{{ $lembaga->provinsi ?: '-' }}</td></tr>
                <tr><td class="lbl">Telepon</td><td class="sep">:</td><td>{{ $lembaga->telepon ?: '-' }}</td></tr>
                <tr><td class="lbl">Website</td><td class="sep">:</td><td>{{ $lembaga->website ?: '-' }}</td></tr>
                <tr><td class="lbl">Email</td><td class="sep">:</td><td>{{ $lembaga->email ?: '-' }}</td></tr>
            </table>
        </section>

        {{-- HALAMAN 3: IDENTITAS PESERTA DIDIK (18 ITEM + PAS FOTO 3x4 + TTD KS — PAS 1 HALAMAN) --}}
        <section class="sheet">
            <div class="sec-title">IDENTITAS PESERTA DIDIK</div>
            <table class="bio-tbl">
                <tr><td class="no">1.</td><td class="lbl">Nama Lengkap Peserta Didik</td><td class="sep">:</td><td><strong>{{ strtoupper($siswa->nama_lengkap) }}</strong></td></tr>
                <tr><td class="no">2.</td><td class="lbl">NIS / NISN</td><td class="sep">:</td><td>{{ $siswa->no_induk_tampil ?: '-' }} / {{ $siswa->nisn ?: '-' }}</td></tr>
                <tr><td class="no">3.</td><td class="lbl">Tempat, Tanggal Lahir</td><td class="sep">:</td><td>{{ $ttl }}</td></tr>
                <tr><td class="no">4.</td><td class="lbl">Jenis Kelamin</td><td class="sep">:</td><td>{{ $siswa->jenis_kelamin ?: '-' }}</td></tr>
                <tr><td class="no">5.</td><td class="lbl">Agama</td><td class="sep">:</td><td>{{ $siswa->agama_tampil }}</td></tr>
                <tr><td class="no">6.</td><td class="lbl">Status dalam Keluarga</td><td class="sep">:</td><td>{{ $siswa->status_dalam_keluarga ?: 'Anak Kandung' }}</td></tr>
                <tr><td class="no">7.</td><td class="lbl">Anak ke-</td><td class="sep">:</td><td>{{ $p?->anak_ke ?: '-' }}</td></tr>
                <tr><td class="no">8.</td><td class="lbl">Alamat Peserta Didik</td><td class="sep">:</td><td>{{ $alamatSiswa }}</td></tr>
                <tr><td class="no">9.</td><td class="lbl">Nomor Telepon Rumah / HP</td><td class="sep">:</td><td>{{ $siswa->telepon_siswa ?: ($p?->pj_biaya_hp ?: '-') }}</td></tr>
                <tr><td class="no">10.</td><td class="lbl">Sekolah Asal</td><td class="sep">:</td><td>{{ $p?->nama_sekolah_asal ?: ($p?->pendidikan_terakhir ?: '-') }}</td></tr>
                <tr><td class="no">11.</td><td class="lbl">Diterima di Sekolah ini</td><td class="sep"></td><td></td></tr>
                <tr><td class="no"></td><td class="lbl-sub">a. Di Kelas</td><td class="sep">:</td><td>{{ $siswa->diterima_di_kelas ?: ($classroom->nama_kelas ?: '-') }}</td></tr>
                <tr><td class="no"></td><td class="lbl-sub">b. Pada Tanggal</td><td class="sep">:</td><td>{{ $tglDiterima }}</td></tr>
                <tr><td class="no">12.</td><td class="lbl">Nama Orang Tua</td><td class="sep"></td><td></td></tr>
                <tr><td class="no"></td><td class="lbl-sub">a. Ayah</td><td class="sep">:</td><td>{{ $p?->ayah_nama ?: '-' }}</td></tr>
                <tr><td class="no"></td><td class="lbl-sub">b. Ibu</td><td class="sep">:</td><td>{{ $p?->ibu_nama ?: '-' }}</td></tr>
                <tr><td class="no">13.</td><td class="lbl">Alamat Orang Tua</td><td class="sep">:</td><td>{{ $p?->ayah_alamat ?: $alamatSiswa }}</td></tr>
                <tr><td class="no">14.</td><td class="lbl">Nomor Telepon Orang Tua</td><td class="sep">:</td><td>{{ $p?->ayah_hp ?: ($p?->ibu_hp ?: ($p?->pj_biaya_hp ?: '-')) }}</td></tr>
                <tr><td class="no">15.</td><td class="lbl">Pekerjaan Orang Tua</td><td class="sep"></td><td></td></tr>
                <tr><td class="no"></td><td class="lbl-sub">a. Ayah</td><td class="sep">:</td><td>{{ $p?->ayah_pekerjaan ?: '-' }}</td></tr>
                <tr><td class="no"></td><td class="lbl-sub">b. Ibu</td><td class="sep">:</td><td>{{ $p?->ibu_pekerjaan ?: '-' }}</td></tr>
                <tr><td class="no">16.</td><td class="lbl">Nama Wali Peserta Didik</td><td class="sep">:</td><td>{{ $siswa->wali_nama ?: '-' }}</td></tr>
                <tr><td class="no">17.</td><td class="lbl">Alamat Wali Peserta Didik</td><td class="sep">:</td><td>{{ $siswa->wali_alamat ?: '-' }}</td></tr>
                <tr><td class="no">18.</td><td class="lbl">Pekerjaan / No. Telp Wali</td><td class="sep">:</td><td>{{ $waliInfo }}</td></tr>
            </table>

            <div class="foto-sign-row">
                <div class="pas-foto-box">
                    @if($siswa->foto_siswa_url)
                        <img src="{{ $siswa->foto_siswa_url }}" alt="Foto {{ $siswa->nama_lengkap }}">
                    @else
                        <span>Pas Foto<br>3 x 4</span>
                    @endif
                </div>
                <div class="ttd-block">
                    <div>{{ $tempatRapor }}, {{ $tglRaporText }}</div>
                    <div>{{ $periode->label_kepala_sekolah ?: ($lembaga->kepala_sekolah_status ?: 'Kepala Sekolah') }},</div>
                    <div class="ttd-space">
                        @if($showTtd && $lembaga->ttd_kepala_sekolah_url)
                            <img src="{{ $lembaga->ttd_kepala_sekolah_url }}" alt="TTD Kepala Sekolah">
                        @endif
                    </div>
                    <div><strong><u>{{ $lembaga->kepala_sekolah_nama ?: '........................................' }}</u></strong></div>
                    <div>{{ $labelNip }}. {{ $lembaga->kepala_sekolah_nip ?: '-' }}</div>
                </div>
            </div>
        </section>

        {{-- HALAMAN 4: KETERANGAN PINDAH SEKOLAH (MUTASI KELUAR & MASUK) --}}
        <section class="sheet">
            <div class="sec-title">KETERANGAN PINDAH SEKOLAH</div>
            <div class="mutasi-student-line"><strong>Nama Peserta Didik :</strong> {{ strtoupper($siswa->nama_lengkap) }}</div>

            <div class="mutasi-sub">Keluar</div>
            <table class="mutasi-tbl">
                <thead>
                    <tr>
                        <th style="width:16%;">Tanggal</th>
                        <th style="width:16%;">Kelas yang Ditinggalkan</th>
                        <th style="width:32%;">Sebab-sebab Keluar atau Atas Permintaan (Tertulis)</th>
                        <th style="width:36%;">Tanda Tangan Kepala Sekolah, Stempel Sekolah, dan Tanda Tangan Orang Tua/Wali</th>
                    </tr>
                </thead>
                <tbody>
                    @for($row = 0; $row < 3; $row++)
                        <tr>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="mutasi-sign-cell">
                                <div>{{ $tempatRapor }}, <span class="dot-line" style="min-width:28mm;"></span></div>
                                <div>Kepala Sekolah,</div>
                                <div class="sign-gap"></div>
                                <div><span class="dot-line" style="min-width:44mm;"></span></div>
                                <div>{{ $labelNip }}. <span class="dot-line" style="min-width:36mm;"></span></div>
                                <div style="margin-top:2mm;">Orang Tua / Wali,</div>
                                <div class="sign-gap"></div>
                                <div><span class="dot-line" style="min-width:44mm;"></span></div>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div class="mutasi-sub" style="margin-top:6mm;">Masuk</div>
            <table class="mutasi-tbl">
                <thead>
                    <tr>
                        <th style="width:7%;">No.</th>
                        <th style="width:55%;">Keterangan</th>
                        <th style="width:38%;">Tanda Tangan Kepala Sekolah &amp; Stempel</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="text-align:center; padding-top:3mm;">1.</td>
                        <td style="padding:2.5mm 3mm;">
                            <table class="masuk-info-tbl">
                                <tr><td class="m-lbl">Nama Peserta Didik</td><td class="m-sep">:</td><td class="m-val"></td></tr>
                                <tr><td class="m-lbl">Nomor Induk / NISN</td><td class="m-sep">:</td><td class="m-val"></td></tr>
                                <tr><td class="m-lbl">Nama Sekolah Asal</td><td class="m-sep">:</td><td class="m-val"></td></tr>
                                <tr><td class="m-lbl">Masuk di Sekolah ini Tanggal</td><td class="m-sep">:</td><td class="m-val"></td></tr>
                                <tr><td class="m-lbl">Di Kelas / Tahun Pelajaran</td><td class="m-sep">:</td><td class="m-val"></td></tr>
                            </table>
                        </td>
                        <td class="mutasi-sign-cell" style="padding:2.5mm 3mm;">
                            <div>{{ $tempatRapor }}, <span class="dot-line" style="min-width:28mm;"></span></div>
                            <div>Kepala Sekolah,</div>
                            <div class="sign-gap-lg"></div>
                            <div><span class="dot-line" style="min-width:46mm;"></span></div>
                            <div>{{ $labelNip }}. <span class="dot-line" style="min-width:38mm;"></span></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    @endforeach

    <script>
        function switchPaperSize(size) {
            var url = new URL(window.location.href);
            url.searchParams.set('kertas', size);
            window.location.href = url.toString();
        }
    </script>
</body>
</html>
