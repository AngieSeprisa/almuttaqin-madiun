<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelengkap Rapor — Kelas {{ $classroom->nama_kelas }} ({{ $lembaga->nama }})</title>
    @php
        $kertas = $setting['kertas'] ?? 'A4';
        $pageW = $kertas === 'F4' ? '215mm' : '210mm';
        $pageH = $kertas === 'F4' ? '330mm' : '297mm';
        $mTop = (int) ($setting['margin_top'] ?? 15);
        $mRight = (int) ($setting['margin_right'] ?? 15);
        $mBottom = (int) ($setting['margin_bottom'] ?? 15);
        $mLeft = (int) ($setting['margin_left'] ?? 15);
        $showTtd = !empty($setting['tampilkan_ttd']);
        $tglRaporText = $periode->tanggal_rapor
            ? $periode->tanggal_rapor->locale('id')->translatedFormat('d F Y')
            : now()->locale('id')->translatedFormat('d F Y');
    @endphp
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { font-family: "Times New Roman", Times, Georgia, serif; background: #cbd5e1; color: #000000; font-size: 11pt; line-height: 1.45; }
        @page { size: {{ $pageW }} {{ $pageH }}; margin: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm; }
        .no-print-bar {
            position: fixed; top: 14px; right: 14px; z-index: 9999; background: #ffffff;
            padding: 9px 14px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22);
            display: flex; align-items: center; gap: 10px; font-family: Arial, sans-serif;
        }
        .btn-print { background: #2563eb; color: #ffffff; border: none; padding: 7px 16px; font-size: 13px; font-weight: 700; border-radius: 7px; cursor: pointer; }
        .btn-close { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 7px 13px; font-size: 12.5px; font-weight: 700; border-radius: 7px; cursor: pointer; text-decoration: none; }
        .sheet {
            width: {{ $pageW }}; min-height: {{ $pageH }}; margin: 18px auto;
            background: #ffffff; padding: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.14); page-break-after: always; position: relative;
        }
        .sheet:last-of-type { page-break-after: auto; }
        @media print {
            body { background: #ffffff; }
            .no-print-bar { display: none !important; }
            .sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
        .cover-wrap {
            min-height: calc({{ $pageH }} - {{ $mTop + $mBottom }}mm);
            border: 3px double #000000; padding: 18mm 14mm;
            display: flex; flex-direction: column; align-items: center; justify-content: space-between; text-align: center;
        }
        .cover-logos { display: flex; align-items: center; justify-content: center; gap: 20mm; margin-bottom: 8mm; }
        .cover-logos img { height: 28mm; max-width: 34mm; object-fit: contain; }
        .cover-title { font-size: 18pt; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; line-height: 1.4; }
        .cover-school { font-size: 15pt; font-weight: 700; margin-top: 4mm; text-transform: uppercase; }
        .cover-box { width: 100%; max-width: 135mm; margin: 10mm auto; }
        .cover-label { font-size: 11pt; margin-bottom: 3mm; }
        .cover-field { border: 1.4px solid #000000; padding: 3.5mm 6mm; font-size: 13pt; font-weight: 700; text-transform: uppercase; margin-bottom: 6mm; }
        .cover-footer { font-size: 12pt; font-weight: 700; text-transform: uppercase; line-height: 1.5; }
        .sec-title { text-align: center; font-size: 13pt; font-weight: 700; text-transform: uppercase; margin-bottom: 6mm; }
        table.bio-tbl { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
        table.bio-tbl td { padding: 2.2mm 1.5mm; vertical-align: top; }
        table.bio-tbl td.no { width: 8mm; }
        table.bio-tbl td.lbl { width: 52mm; }
        table.bio-tbl td.sep { width: 4mm; text-align: center; }
        .foto-sign-row { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 10mm; padding: 0 8mm; }
        .pas-foto-box {
            width: 30mm; height: 40mm; border: 1px solid #000000;
            display: flex; align-items: center; justify-content: center; font-size: 9pt; color: #475569; overflow: hidden;
        }
        .pas-foto-box img { width: 100%; height: 100%; object-fit: cover; }
        .ttd-block { width: 68mm; text-align: left; font-size: 10.5pt; }
        .ttd-space { height: 20mm; position: relative; }
        .ttd-space img { max-height: 20mm; max-width: 48mm; object-fit: contain; }
        table.mutasi-tbl { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-top: 4mm; }
        table.mutasi-tbl th, table.mutasi-tbl td { border: 1px solid #000000; padding: 2.2mm; vertical-align: top; }
        table.mutasi-tbl th { text-align: center; font-weight: 700; background: #f1f5f9; }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <span style="font-size:12.5px; color:#334155;"><strong>Pelengkap Rapor</strong> ({{ $students->count() }} siswa • {{ $kertas }})</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
    </div>

    @foreach($students as $siswa)
        @php
            $p = $siswa->pendaftaran;
            $ttl = trim(($p?->tempat_lahir ?: '-') . ', ' . ($p?->tanggal_lahir ? $p->tanggal_lahir->locale('id')->translatedFormat('d F Y') : '-'));
            $alamatSiswa = $p ? $p->alamat_stiker : '-';
            $tglDiterima = $siswa->tanggal_diterima
                ? $siswa->tanggal_diterima->locale('id')->translatedFormat('d F Y')
                : ($p?->created_at ? $p->created_at->locale('id')->translatedFormat('d F Y') : '-');
        @endphp

        {{-- HALAMAN 1: SAMPUL RAPOR --}}
        <section class="sheet">
            <div class="cover-wrap">
                <div>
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
                    <div class="cover-field" style="font-size:12pt;">{{ $siswa->no_induk_tampil ?: '-' }} / {{ $siswa->nisn ?: '-' }}</div>
                </div>

                <div class="cover-footer">
                    KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH<br>
                    REPUBLIK INDONESIA
                </div>
            </div>
        </section>

        {{-- HALAMAN 2: IDENTITAS SATUAN PENDIDIKAN --}}
        <section class="sheet">
            <div class="sec-title">RAPOR PESERTA DIDIK<br>{{ strtoupper($lembaga->nama) }}</div>
            <table class="bio-tbl" style="margin-top:8mm;">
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

        {{-- HALAMAN 3: IDENTITAS PESERTA DIDIK (18 ITEM + PAS FOTO + TTD KS) --}}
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
                <tr><td class="no">8.</td><td class="lbl">Alamat Peserta Didik</td><td class="sep">:</td><td>{{ $alamatSiswa ?: '-' }}</td></tr>
                <tr><td class="no">9.</td><td class="lbl">Nomor Telepon Rumah / HP</td><td class="sep">:</td><td>{{ $siswa->telepon_siswa ?: ($p?->pj_biaya_hp ?: '-') }}</td></tr>
                <tr><td class="no">10.</td><td class="lbl">Sekolah Asal</td><td class="sep">:</td><td>{{ $p?->nama_sekolah_asal ?: ($p?->pendidikan_terakhir ?: '-') }}</td></tr>
                <tr><td class="no">11.</td><td class="lbl">Diterima di Sekolah ini</td><td class="sep"></td><td></td></tr>
                <tr><td class="no"></td><td class="lbl">a. Di Kelas</td><td class="sep">:</td><td>{{ $siswa->diterima_di_kelas ?: ($classroom->nama_kelas ?: '-') }}</td></tr>
                <tr><td class="no"></td><td class="lbl">b. Pada Tanggal</td><td class="sep">:</td><td>{{ $tglDiterima }}</td></tr>
                <tr><td class="no">12.</td><td class="lbl">Nama Orang Tua</td><td class="sep"></td><td></td></tr>
                <tr><td class="no"></td><td class="lbl">a. Ayah</td><td class="sep">:</td><td>{{ $p?->ayah_nama ?: '-' }}</td></tr>
                <tr><td class="no"></td><td class="lbl">b. Ibu</td><td class="sep">:</td><td>{{ $p?->ibu_nama ?: '-' }}</td></tr>
                <tr><td class="no">13.</td><td class="lbl">Alamat Orang Tua</td><td class="sep">:</td><td>{{ $p?->ayah_alamat ?: ($alamatSiswa ?: '-') }}</td></tr>
                <tr><td class="no">14.</td><td class="lbl">Nomor Telepon Orang Tua</td><td class="sep">:</td><td>{{ $p?->ayah_hp ?: ($p?->ibu_hp ?: ($p?->pj_biaya_hp ?: '-')) }}</td></tr>
                <tr><td class="no">15.</td><td class="lbl">Pekerjaan Orang Tua</td><td class="sep"></td><td></td></tr>
                <tr><td class="no"></td><td class="lbl">a. Ayah</td><td class="sep">:</td><td>{{ $p?->ayah_pekerjaan ?: '-' }}</td></tr>
                <tr><td class="no"></td><td class="lbl">b. Ibu</td><td class="sep">:</td><td>{{ $p?->ibu_pekerjaan ?: '-' }}</td></tr>
                <tr><td class="no">16.</td><td class="lbl">Nama Wali Peserta Didik</td><td class="sep">:</td><td>{{ $siswa->wali_nama ?: '-' }}</td></tr>
                <tr><td class="no">17.</td><td class="lbl">Alamat Wali Peserta Didik</td><td class="sep">:</td><td>{{ $siswa->wali_alamat ?: '-' }}</td></tr>
                <tr><td class="no">18.</td><td class="lbl">Pekerjaan / No. Telp Wali</td><td class="sep">:</td><td>{{ trim(($siswa->wali_pekerjaan ?: '-') . ' / ' . ($siswa->wali_hp ?: '-')) }}</td></tr>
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
                    <div>{{ $periode->tempat_rapor ?: 'Madiun' }}, {{ $tglRaporText }}</div>
                    <div>{{ $periode->label_kepala_sekolah ?: ($lembaga->kepala_sekolah_status ?: 'Kepala Sekolah') }},</div>
                    <div class="ttd-space">
                        @if($showTtd && $lembaga->ttd_kepala_sekolah_url)
                            <img src="{{ $lembaga->ttd_kepala_sekolah_url }}" alt="TTD Kepala Sekolah">
                        @endif
                    </div>
                    <div><strong><u>{{ $lembaga->kepala_sekolah_nama ?: '........................................' }}</u></strong></div>
                    <div>{{ $periode->label_nip ?: ($lembaga->label_nip ?: 'NIP') }}. {{ $lembaga->kepala_sekolah_nip ?: '-' }}</div>
                </div>
            </div>
        </section>

        {{-- HALAMAN 4: KETERANGAN PINDAH SEKOLAH (MUTASI KELUAR & MASUK) --}}
        <section class="sheet">
            <div class="sec-title">KETERANGAN PINDAH SEKOLAH</div>
            <div style="margin-bottom:3mm;"><strong>Nama Peserta Didik :</strong> {{ strtoupper($siswa->nama_lengkap) }}</div>

            <div style="font-weight:700; margin-top:4mm;">KELUAR</div>
            <table class="mutasi-tbl">
                <thead>
                    <tr>
                        <th style="width:18%;">Tanggal</th>
                        <th style="width:16%;">Kelas yang Ditinggalkan</th>
                        <th style="width:32%;">Sebab-sebab Keluar atau Atas Permintaan (Tertulis)</th>
                        <th style="width:34%;">Tanda Tangan Kepala Sekolah, Stempel Sekolah, dan Tanda Tangan Orang Tua/Wali</th>
                    </tr>
                </thead>
                <tbody>
                    @for($row = 0; $row < 3; $row++)
                        <tr style="height:28mm;">
                            <td></td><td></td><td></td>
                            <td style="font-size:8.5pt;">
                                {{ $periode->tempat_rapor ?: 'Madiun' }}, ........................<br>
                                Kepala Sekolah,<br><br><br>
                                .........................................<br>
                                Orang Tua / Wali,<br><br>
                                .........................................
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div style="font-weight:700; margin-top:8mm;">MASUK</div>
            <table class="mutasi-tbl">
                <thead>
                    <tr>
                        <th style="width:8%;">No.</th>
                        <th style="width:54%;">Keterangan</th>
                        <th style="width:38%;">Tanda Tangan Kepala Sekolah &amp; Stempel</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="height:36mm;">
                        <td style="text-align:center;">1.</td>
                        <td style="font-size:9pt; line-height:1.6;">
                            Nama Peserta Didik : ..........................................<br>
                            Nomor Induk / NISN : ..........................................<br>
                            Nama Sekolah Asal : ..........................................<br>
                            Masuk di Sekolah ini Tanggal : ............................<br>
                            Di Kelas / Tahun Pelajaran : ...............................
                        </td>
                        <td style="font-size:8.5pt;">
                            {{ $periode->tempat_rapor ?: 'Madiun' }}, ........................<br>
                            Kepala Sekolah,<br><br><br><br>
                            .........................................<br>
                            {{ $periode->label_nip ?: 'NIP' }}. ..............................
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    @endforeach
</body>
</html>
