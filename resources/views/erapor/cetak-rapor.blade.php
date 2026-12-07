<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor PPA 2025 — Kelas {{ $classroom->nama_kelas }} ({{ $periode->label }})</title>
    @php
        $kertas = $setting['kertas'] ?? 'A4';
        $pageW = $kertas === 'F4' ? '215mm' : '210mm';
        $pageH = $kertas === 'F4' ? '330mm' : '297mm';
        $mTop = (int) ($setting['margin_top'] ?? 15);
        $mRight = (int) ($setting['margin_right'] ?? 15);
        $mBottom = (int) ($setting['margin_bottom'] ?? 15);
        $mLeft = (int) ($setting['margin_left'] ?? 15);
        $showTtd = !empty($setting['tampilkan_ttd']);
        $posisiKs = $setting['posisi_ttd_ks'] ?? 'tengah';
        $tglRaporText = $periode->tanggal_rapor
            ? $periode->tanggal_rapor->locale('id')->translatedFormat('d F Y')
            : now()->locale('id')->translatedFormat('d F Y');
        $waliKelas = $classroom->waliKelas;
    @endphp
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { font-family: Arial, Helvetica, sans-serif; background: #cbd5e1; color: #000000; font-size: 9.5pt; line-height: 1.38; }
        @page { size: {{ $pageW }} {{ $pageH }}; margin: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm; }
        .no-print-bar {
            position: fixed; top: 14px; right: 14px; z-index: 9999; background: #ffffff;
            padding: 9px 14px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22);
            display: flex; align-items: center; gap: 10px;
        }
        .btn-print { background: #2563eb; color: #ffffff; border: none; padding: 7px 16px; font-size: 13px; font-weight: 700; border-radius: 7px; cursor: pointer; }
        .btn-close { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 7px 13px; font-size: 12.5px; font-weight: 700; border-radius: 7px; cursor: pointer; text-decoration: none; }
        .student-doc {
            width: {{ $pageW }}; min-height: {{ $pageH }}; margin: 18px auto;
            background: #ffffff; padding: {{ $mTop }}mm {{ $mRight }}mm {{ $mBottom }}mm {{ $mLeft }}mm;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.14); page-break-after: always;
        }
        .student-doc:last-of-type { page-break-after: auto; }
        @media print {
            body { background: #ffffff; }
            .no-print-bar { display: none !important; }
            .student-doc { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
        .doc-heading { text-align: center; font-size: 11.5pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4mm; }
        table.id-tbl { width: 100%; border-collapse: collapse; margin-bottom: 4mm; font-size: 9pt; }
        table.id-tbl td { padding: 1mm 1.5mm; vertical-align: top; }
        table.id-tbl td.k1 { width: 18%; }
        table.id-tbl td.s1 { width: 2%; }
        table.id-tbl td.v1 { width: 38%; }
        table.id-tbl td.k2 { width: 18%; }
        table.id-tbl td.s2 { width: 2%; }
        table.id-tbl td.v2 { width: 22%; }
        .sec-lbl { font-size: 9.5pt; font-weight: 700; margin: 3.5mm 0 1.5mm; }
        table.grid-tbl { width: 100%; border-collapse: collapse; font-size: 8.8pt; margin-bottom: 3mm; }
        table.grid-tbl th, table.grid-tbl td { border: 1px solid #000000; padding: 1.8mm 2mm; vertical-align: top; }
        table.grid-tbl th { background: #eef2f7; font-weight: 700; text-align: center; vertical-align: middle; }
        table.grid-tbl tr { page-break-inside: avoid; }
        .group-row td { background: #f8fafc; font-weight: 700; }
        .desc-p { margin-bottom: 1.2mm; text-align: justify; }
        .desc-p:last-child { margin-bottom: 0; }
        .box-area { border: 1px solid #000000; padding: 2.5mm 3mm; min-height: 14mm; font-size: 9pt; margin-bottom: 3mm; }
        .keputusan-box { border: 1.2px solid #000000; padding: 2.5mm 3.5mm; margin: 3mm 0 4mm; font-size: 9pt; background: #f8fafc; page-break-inside: avoid; }
        .ttd-row { display: flex; justify-content: space-between; gap: 8mm; margin-top: 5mm; page-break-inside: avoid; }
        .ttd-col { width: 44%; font-size: 9pt; }
        .ttd-ks-wrap { margin-top: 4mm; page-break-inside: avoid; display: flex; }
        .ttd-ks-wrap.pos-tengah { justify-content: center; }
        .ttd-ks-wrap.pos-kanan { justify-content: flex-end; }
        .ttd-ks-wrap.pos-kiri { justify-content: flex-start; }
        .ttd-ks-inner { width: 46%; font-size: 9pt; }
        .ttd-img-box { height: 18mm; display: flex; align-items: center; }
        .ttd-img-box img { max-height: 18mm; max-width: 44mm; object-fit: contain; }
        .validasi-foot { margin-top: 4mm; padding-top: 1.5mm; border-top: 0.6px dashed #94a3b8; font-size: 7.5pt; color: #475569; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <span style="font-size:12.5px; color:#334155;"><strong>Rapor PPA 2025</strong> — Kelas {{ $classroom->nama_kelas }} ({{ $students->count() }} siswa • {{ $kertas }})</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
    </div>

    @foreach($students as $siswa)
        @php
            $swNilais = ($nilaisBySiswa->get($siswa->id) ?? collect())->keyBy('pembelajaran_id');
            $swEkskuls = $ekskulsBySiswa->get($siswa->id) ?? collect();
            $cat = $catatanBySiswa->get($siswa->id);
        @endphp

        <article class="student-doc">
            <div class="doc-heading">LAPORAN HASIL BELAJAR (RAPOR)</div>

            {{-- Identitas 2 Kolom (Standar PPA 2025) --}}
            <table class="id-tbl">
                <tr>
                    <td class="k1">Nama Murid</td><td class="s1">:</td><td class="v1"><strong>{{ strtoupper($siswa->nama_lengkap) }}</strong></td>
                    <td class="k2">Kelas</td><td class="s2">:</td><td class="v2">{{ $classroom->nama_kelas }}</td>
                </tr>
                <tr>
                    <td class="k1">NIS / NISN</td><td class="s1">:</td><td class="v1">{{ $siswa->no_induk_tampil ?: '-' }} / {{ $siswa->nisn ?: '-' }}</td>
                    <td class="k2">Fase</td><td class="s2">:</td><td class="v2">{{ $classroom->resolved_fase }}</td>
                </tr>
                <tr>
                    <td class="k1">Sekolah</td><td class="s1">:</td><td class="v1">{{ $lembaga->nama }}</td>
                    <td class="k2">Semester</td><td class="s2">:</td><td class="v2">{{ $periode->semester_ke }} ({{ $periode->semester }})</td>
                </tr>
                <tr>
                    <td class="k1">Alamat</td><td class="s1">:</td><td class="v1">{{ $lembaga->alamat ?: '-' }}</td>
                    <td class="k2">Tahun Ajaran</td><td class="s2">:</td><td class="v2">{{ $periode->tahun_ajaran }}</td>
                </tr>
            </table>

            {{-- A. NILAI INTRAKURIKULER --}}
            <div class="sec-lbl">A. Nilai Intrakurikuler</div>
            <table class="grid-tbl">
                <thead>
                    <tr>
                        <th style="width:6%;">No</th>
                        <th style="width:27%;">Mata Pelajaran</th>
                        <th style="width:11%;">Nilai Akhir</th>
                        <th style="width:56%;">Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    @php $noMapel = 1; $showGroupHeader = $groupedPembelajarans->count() > 1; @endphp
                    @forelse($groupedPembelajarans as $groupName => $pbList)
                        @if($showGroupHeader)
                            <tr class="group-row"><td colspan="4">{{ $groupName }}</td></tr>
                        @endif
                        @foreach($pbList as $pb)
                            @php $n = $swNilais->get($pb->id); @endphp
                            <tr>
                                <td style="text-align:center;">{{ $noMapel++ }}</td>
                                <td>{{ $pb->nama_rapor }}</td>
                                <td style="text-align:center; font-weight:700; font-size:9.5pt;">{{ $n && $n->nilai_akhir !== null ? $n->nilai_akhir : '-' }}</td>
                                <td>
                                    @if($n && ($n->deskripsi_optimal || $n->deskripsi_perlu_peningkatan))
                                        @if($n->deskripsi_optimal)
                                            <div class="desc-p">{{ $n->deskripsi_optimal }}</div>
                                        @endif
                                        @if($n->deskripsi_perlu_peningkatan)
                                            <div class="desc-p">{{ $n->deskripsi_perlu_peningkatan }}</div>
                                        @endif
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="4" style="text-align:center;">Belum ada data mata pelajaran untuk kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{-- B. KOKURIKULER (PPA 2025) --}}
            <div class="sec-lbl">B. Kokurikuler</div>
            <div class="box-area">
                {{ $cat?->kokurikuler_deskripsi ?: '-' }}
            </div>

            {{-- C. EKSTRAKURIKULER --}}
            <div class="sec-lbl">C. Ekstrakurikuler</div>
            <table class="grid-tbl">
                <thead>
                    <tr>
                        <th style="width:6%;">No</th>
                        <th style="width:28%;">Kegiatan Ekstrakurikuler</th>
                        <th style="width:16%;">Predikat</th>
                        <th style="width:50%;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($swEkskuls as $eIdx => $ek)
                        <tr>
                            <td style="text-align:center;">{{ $eIdx + 1 }}</td>
                            <td>{{ $ek->ekstrakurikuler?->nama_ekskul ?? '-' }}</td>
                            <td style="text-align:center;">{{ $ek->predikat ?: '-' }}</td>
                            <td>{{ $ek->deskripsi ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td style="text-align:center;">1</td>
                            <td>-</td>
                            <td style="text-align:center;">-</td>
                            <td>-</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- D. KETIDAKHADIRAN & E. CATATAN WALI KELAS --}}
            <div style="display:flex; gap:5mm; align-items:stretch; page-break-inside:avoid;">
                <div style="width:42%;">
                    <div class="sec-lbl">D. Ketidakhadiran</div>
                    <table class="grid-tbl" style="margin-bottom:0;">
                        <tr><td style="width:65%;">Sakit</td><td style="width:35%; text-align:center;">{{ $cat?->sakit ?? 0 }} hari</td></tr>
                        <tr><td>Izin</td><td style="text-align:center;">{{ $cat?->izin ?? 0 }} hari</td></tr>
                        <tr><td>Tanpa Keterangan</td><td style="text-align:center;">{{ $cat?->tanpa_keterangan ?? 0 }} hari</td></tr>
                    </table>
                </div>
                <div style="width:58%;">
                    <div class="sec-lbl">E. Catatan Wali Kelas</div>
                    <div class="box-area" style="min-height:21mm; margin-bottom:0;">
                        {{ $cat?->catatan_wali ?: '-' }}
                    </div>
                </div>
            </div>

            {{-- F. TANGGAPAN ORANG TUA / WALI --}}
            <div class="sec-lbl">F. Tanggapan Orang Tua / Wali</div>
            <div class="box-area" style="min-height:13mm;"></div>

            {{-- KEPUTUSAN KENAIKAN KELAS / KELULUSAN (KHUSUS SEMESTER GENAP) --}}
            @if($periode->isGenap() && $cat?->keterangan_kenaikan)
                <div class="keputusan-box">
                    <strong>Keputusan:</strong><br>
                    Berdasarkan pencapaian kompetensi pada semester ke-1 dan ke-2, peserta didik ditetapkan:
                    <strong>{{ $cat->keterangan_kenaikan }}</strong>.
                </div>
            @endif

            {{-- BLOK TANDA TANGAN --}}
            <div class="ttd-row">
                <div class="ttd-col">
                    <div>Mengetahui,</div>
                    <div>Orang Tua / Wali,</div>
                    <div class="ttd-img-box"></div>
                    <div><strong><u>...................................................</u></strong></div>
                </div>
                <div class="ttd-col">
                    <div>{{ $periode->tempat_rapor ?: 'Madiun' }}, {{ $tglRaporText }}</div>
                    <div>Wali Kelas,</div>
                    <div class="ttd-img-box">
                        @if($showTtd && $waliKelas?->ttd_url)
                            <img src="{{ $waliKelas->ttd_url }}" alt="TTD Wali Kelas">
                        @endif
                    </div>
                    <div><strong><u>{{ $waliKelas?->nama_bergelar ?: '........................................' }}</u></strong></div>
                    <div>{{ $periode->label_nip ?: ($lembaga->label_nip ?: 'NIP') }}. {{ $waliKelas?->nip ?: '-' }}</div>
                </div>
            </div>

            <div class="ttd-ks-wrap pos-{{ $posisiKs }}">
                <div class="ttd-ks-inner">
                    <div>Mengetahui,</div>
                    <div>{{ $periode->label_kepala_sekolah ?: ($lembaga->kepala_sekolah_status ?: 'Kepala Sekolah') }},</div>
                    <div class="ttd-img-box">
                        @if($showTtd && $lembaga->ttd_kepala_sekolah_url)
                            <img src="{{ $lembaga->ttd_kepala_sekolah_url }}" alt="TTD Kepala Sekolah">
                        @endif
                    </div>
                    <div><strong><u>{{ $lembaga->kepala_sekolah_nama ?: '........................................' }}</u></strong></div>
                    <div>{{ $periode->label_nip ?: ($lembaga->label_nip ?: 'NIP') }}. {{ $lembaga->kepala_sekolah_nip ?: '-' }}</div>
                </div>
            </div>

            @if($periode->ttd_validasi)
                <div class="validasi-foot">
                    <span>{{ $siswa->nama_lengkap }} — Kelas {{ $classroom->nama_kelas }} ({{ $periode->label }})</span>
                    <span>Validasi Wali Kelas: {{ $waliKelas?->nama_bergelar ?: '-' }}</span>
                </div>
            @endif
        </article>
    @endforeach
</body>
</html>
