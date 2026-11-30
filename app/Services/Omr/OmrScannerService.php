<?php

namespace App\Services\Omr;

use App\Models\Ujian;
use App\Models\UjianKunci;
use App\Models\UjianHasil;
use App\Models\Siswa;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Service Pemindaian dan Koreksi OMR (Optical Mark Recognition) + QR Code
 */
class OmrScannerService
{
    // Ambang batas kehitaman bulatan (0.0 s.d. 1.0)
    public const DARKNESS_THRESHOLD = 0.32; 

    /**
     * Proses pemindaian satu file (PDF multi-halaman atau gambar tunggal).
     * Memproses satu halaman per siklus secara berurutan dan hemat memori.
     *
     * @param Ujian $ujian Ujian terkait
     * @param string $filePath Path file fisik di server
     * @param callable|null $progressCallback Callback setiap selesai 1 halaman: fn(int $page, array $result)
     * @param int $startPage Nomor halaman awal (berguna saat browser mengirim 1 halaman per request)
     * @param string|null $clientQrPayload Hasil decode QR Code dari browser (jika tersedia)
     * @return array Rekapitulasi hasil koreksi semua halaman
     */
    public function processFile(
        Ujian $ujian,
        string $filePath,
        ?callable $progressCallback = null,
        int $startPage = 1,
        ?string $clientQrPayload = null
    ): array {
        $kunciMap = $ujian->kuncis->pluck('kunci_jawaban', 'nomor_soal')->all();
        $bobotMap = $ujian->kuncis->pluck('bobot', 'nomor_soal')->all();

        $totalPages = 0;
        $processedResults = [];

        // Ekstraksi sequential: 1 halaman per iterasi generator
        foreach (PdfImageExtractorService::extractPages($filePath) as $index => $imagePath) {
            $totalPages++;
            $actualPageNumber = ($startPage - 1) + $index;
            $qrForThisPage = ($index === 1) ? $clientQrPayload : null;

            $pageResult = $this->processSinglePageImage($ujian, $imagePath, $actualPageNumber, $kunciMap, $bobotMap, $qrForThisPage);
            $processedResults[] = $pageResult;

            if ($progressCallback) {
                $progressCallback($actualPageNumber, $pageResult);
            }

            // Bersihkan memori PHP setelah setiap halaman
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }

        return [
            'total_halaman' => $totalPages,
            'berhasil'      => count(array_filter($processedResults, fn($r) => !empty($r['siswa_id']) && empty($r['exam_mismatch']))),
            'perlu_cek'     => count(array_filter($processedResults, fn($r) => ($r['status_scan'] ?? '') === 'perlu_cek_manual')),
            'salah_ujian'   => count(array_filter($processedResults, fn($r) => !empty($r['exam_mismatch']))),
            'detail'        => $processedResults,
            'rincian'       => $processedResults,
        ];
    }

    /**
     * Proses analisis OMR untuk satu halaman gambar LJK
     */
    public function processSinglePageImage(
        Ujian $ujian,
        string $imagePath,
        int $pageNumber,
        array $kunciMap,
        array $bobotMap,
        ?string $clientQrPayload = null
    ): array {
        $im = $this->loadImage($imagePath);
        if (!$im) {
            return [
                'halaman'     => $pageNumber,
                'siswa_id'    => null,
                'nama_siswa'  => 'Halaman ' . $pageNumber,
                'status_scan' => 'perlu_cek_manual',
                'catatan'     => 'Gagal membaca format gambar halaman.',
                'catatan_scan'=> 'Gagal membaca format gambar halaman.',
            ];
        }

        $imgWidth = imagesx($im);
        $imgHeight = imagesy($im);
        $paperWhite = $this->estimatePaperLuminance($im, $imgWidth, $imgHeight);

        // 1. Deteksi 4 Titik Sudut Fiducial Marker
        $markers = $this->detectFiducialMarkers($im, $imgWidth, $imgHeight, $paperWhite);

        // 2. Baca Identitas Siswa & ID Ujian dari QR Code / Barcode / OCR
        $siswaData = $this->parseQrPayload($clientQrPayload, $ujian);
        if (empty($siswaData['siswa_id'])) {
            $siswaData = $this->decodeQrCodeOrIdentity($im, $markers, $ujian, $imgWidth, $imgHeight);
        }

        $siswa = null;
        if (!empty($siswaData['siswa_id'])) {
            $siswa = Siswa::find($siswaData['siswa_id']);
        }

        // 2b. Proteksi Salah Mata Pelajaran / Salah Ujian (verifikasi ujian_id atau kode_ujian dari QR/Barcode)
        $detectedUjian = $this->resolveMismatchedUjian($siswaData, $ujian);
        if ($detectedUjian) {
            $ujian->loadMissing(['mapel', 'kelas']);
            $detectedMapel = $detectedUjian->mapel?->mata_pelajaran ?? '-';
            $detectedKelas = $detectedUjian->kelas?->nama_kelas ?? '-';
            $detectedSoal  = $detectedUjian->ringkasan_soal . ($detectedUjian->hasPg() ? " ({$detectedUjian->jumlah_opsi} Opsi)" : '');
            $expectedMapel = $ujian->mapel?->mata_pelajaran ?? '-';
            $expectedKelas = $ujian->kelas?->nama_kelas ?? '-';
            $expectedSoal  = $ujian->ringkasan_soal . ($ujian->hasPg() ? " ({$ujian->jumlah_opsi} Opsi)" : '');

            $msg = "Salah Mata Pelajaran/Ujian! LJK ini milik {$detectedMapel} (Kelas {$detectedKelas} — {$detectedUjian->nama_ujian}, {$detectedSoal}), sedangkan ujian yang sedang aktif adalah {$expectedMapel} (Kelas {$expectedKelas}, {$expectedSoal}). Nilai tidak disimpan agar tidak menimpa ujian yang salah.";

            imagedestroy($im);

            return [
                'halaman'              => $pageNumber,
                'hasil_id'             => null,
                'siswa_id'             => $siswa?->id,
                'nama_siswa'           => $siswa?->nama_lengkap ?? "Halaman {$pageNumber}",
                'nisn'                 => $siswa?->pendaftaran?->nisn ?? $siswa?->nisn ?? '-',
                'jumlah_benar'         => 0,
                'jumlah_salah'         => 0,
                'jumlah_kosong'        => 0,
                'nilai_pg'             => 0,
                'nilai_essay'          => null,
                'nilai_akhir'          => 0,
                'status_scan'          => 'salah_ujian',
                'exam_mismatch'        => true,
                'detected_ujian_id'    => $detectedUjian->id,
                'detected_ujian_nama'  => $detectedUjian->nama_ujian,
                'detected_ujian_mapel' => $detectedMapel,
                'detected_ujian_kelas' => $detectedKelas,
                'detected_ujian_soal'  => $detectedSoal,
                'detected_ujian_url'   => route('ujian.koreksi', ['ujian_id' => $detectedUjian->id]),
                'expected_ujian_nama'  => $ujian->nama_ujian,
                'expected_ujian_mapel' => $expectedMapel,
                'expected_ujian_kelas' => $expectedKelas,
                'expected_ujian_soal'  => $expectedSoal,
                'catatan'              => $msg,
                'catatan_scan'         => $msg,
                'jawaban'              => [],
                'ganda_detail'         => [],
            ];
        }

        // 2c. Proteksi Siswa Tidak Hadir (Sakit / Izin / Alpa pada Daftar Hadir Ujian)
        // Jangan pernah menyimpan nilai ke daftar nilai atas nama siswa yang tercatat tidak mengikuti ujian.
        $detectedAbsentNama = null;
        $detectedAbsentStatus = null;
        if ($siswa) {
            $absentRecord = $ujian->isSiswaTidakHadir((int) $siswa->id);
            if ($absentRecord) {
                $detectedAbsentNama = $siswa->nama_lengkap;
                $detectedAbsentStatus = $absentRecord->status_label;
                $siswa = null;
            }
        }

        // 3. Kalibrasi vertikal dinamis berdasarkan bar header hitam (.omr-col-header)
        $deltaV = 0.0;
        if ($ujian->jumlah_soal > 0) {
            $detectedHeaderBottomV = $this->detectHeaderBarBottomV($im, $markers, $ujian->jumlah_soal, $imgWidth, $imgHeight, $paperWhite);
            if ($detectedHeaderBottomV !== null) {
                $deltaV = $detectedHeaderBottomV - LjkTemplateService::getNominalHeaderBottomV();
            }
        }

        // 4. Evaluasi Bulatan Jawaban (OMR Sampling dengan Micro-Alignment & Kalibrasi Adaptif per Lembar)
        $bubbleCoords = $ujian->jumlah_soal > 0
            ? LjkTemplateService::getBubbleCoordinates($ujian->jumlah_soal, $ujian->jumlah_opsi)
            : [];
        $jawabanSiswa = [];
        $gandaDetail = [];
        $catatanScan = [];
        $statusScan = $siswa ? 'valid' : 'perlu_cek_manual';

        if ($detectedAbsentNama !== null) {
            $catatanScan[] = "Terbaca sebagai {$detectedAbsentNama}, namun pada Daftar Hadir Ujian berstatus {$detectedAbsentStatus} (tidak ikut ujian). Nilai tidak disimpan atas nama siswa tersebut — silakan pilih nama peserta yang hadir atau abaikan bila lembar tidak terpakai.";
        } elseif (!$siswa) {
            $catatanScan[] = 'QR Code identitas siswa tidak terbaca. Harap pilih nama siswa secara manual.';
        }

        // Hitung radius bulatan berdasarkan resolusi gambar (jarak marker TL ke TR = 184mm, radius bulatan ~2.25mm => 0.0122)
        $markerDistX = sqrt(pow($markers['TR']['x'] - $markers['TL']['x'], 2) + pow($markers['TR']['y'] - $markers['TL']['y'], 2));
        $sampleRadius = max(4, (int) round($markerDistX * 0.0115)); // ~2.1mm radius bulatan

        // 4a. Micro-alignment global (mengompensasi geseran halus 0.5-1.6mm pada PDF terkompresi/rescaled)
        $microOffset = ['du' => 0.0, 'dv' => 0.0];
        if (!empty($bubbleCoords)) {
            $microOffset = $this->calibrateGridMicroOffset(
                $im,
                $markers,
                $bubbleCoords,
                $deltaV,
                $sampleRadius,
                $imgWidth,
                $imgHeight,
                $paperWhite
            );
        }

        // 4b. Pass 1: Ukur tingkat kehitaman seluruh bulatan pada lembar ini
        $allOptionDarkness = [];
        $nonTopValues = [];
        $strongTopValues = [];

        foreach ($bubbleCoords as $nomor => $opsiList) {
            $optionDarkness = [];
            foreach ($opsiList as $opsi => $coord) {
                $pt = $this->mapPoint(
                    $coord['u'] + $microOffset['du'],
                    $coord['v'] + $deltaV + $microOffset['dv'],
                    $markers
                );
                $optionDarkness[$opsi] = $this->measureBubbleDarkness(
                    $im,
                    $pt['x'],
                    $pt['y'],
                    $sampleRadius,
                    $imgWidth,
                    $imgHeight,
                    $paperWhite
                );
            }
            $allOptionDarkness[$nomor] = $optionDarkness;

            if (count($optionDarkness) >= 2) {
                $vals = array_values($optionDarkness);
                rsort($vals, SORT_NUMERIC);
                $top1 = $vals[0];
                $rest = array_slice($vals, 1);
                foreach ($rest as $rv) {
                    $nonTopValues[] = $rv;
                }
                $restMedian = $this->arrayPercentile($rest, 0.50);
                if (($top1 - $restMedian) >= 0.14 && $top1 >= 0.20) {
                    $strongTopValues[] = $top1;
                }
            }
        }

        // 4c. Kalibrasi ambang batas adaptif per lembar (tahan scan terkompresi pudar maupun scan gelap)
        $emptyBaseline = !empty($nonTopValues) ? $this->arrayPercentile($nonTopValues, 0.50) : 0.05;
        $emptyP85 = !empty($nonTopValues) ? $this->arrayPercentile($nonTopValues, 0.85) : ($emptyBaseline + 0.04);
        $emptySpread = max(0.03, min(0.14, $emptyP85 - $emptyBaseline));

        $effThreshold = self::DARKNESS_THRESHOLD;
        if (count($strongTopValues) >= 3 && $emptyBaseline <= 0.14) {
            $filledMedian = $this->arrayPercentile($strongTopValues, 0.50);
            if ($filledMedian < 0.58) {
                // Lembar pudar / kontras rendah (mis. PDF hasil kompresi kuat): adaptasikan threshold ke tengah rentang kosong..terisi
                $adaptiveLow = $emptyBaseline + max(0.14, ($filledMedian - $emptyBaseline) * 0.42);
                $effThreshold = max(0.22, min(self::DARKNESS_THRESHOLD, $adaptiveLow));
            }
        } elseif ($emptyBaseline > 0.16) {
            // Lembar gelap / noise tinggi: naikkan threshold di atas baseline bulatan kosong agar tidak false GANDA
            $effThreshold = max(self::DARKNESS_THRESHOLD, min(0.45, $emptyBaseline + max(0.12, $emptySpread * 1.5)));
        }
        $minGap = max(0.11, min(0.15, $emptySpread * 1.4));
        $absoluteStrongFloor = max(0.48, $emptyBaseline + 0.30);

        // 4d. Pass 2: Klasifikasi jawaban per nomor soal
        foreach ($allOptionDarkness as $nomor => $optionDarkness) {
            if (empty($optionDarkness)) {
                $jawabanSiswa[$nomor] = null;
                continue;
            }

            $minDarkness = min($optionDarkness);
            $sorted = $optionDarkness;
            arsort($sorted, SORT_NUMERIC);
            $keys = array_keys($sorted);
            $top1 = $sorted[$keys[0]];
            $top2 = count($keys) > 1 ? $sorted[$keys[1]] : 0.0;

            $markedOptions = array_keys(array_filter(
                $optionDarkness,
                fn($d) => $d >= $effThreshold && (($d - $minDarkness) >= $minGap || $d >= $absoluteStrongFloor)
            ));

            // Rescue khusus arsiran pensil tunggal agak tipis pada PDF terkompresi (kontras jelas terhadap opsi lain)
            if (count($markedOptions) === 0) {
                $rescueFloor = max(0.21, $emptyBaseline + 0.14);
                if ($top1 >= $rescueFloor && ($top1 - $top2) >= 0.13 && ($top1 - $minDarkness) >= 0.15) {
                    $markedOptions = [$keys[0]];
                }
            }

            if (count($markedOptions) === 1) {
                $jawabanSiswa[$nomor] = $markedOptions[0];
            } elseif (count($markedOptions) > 1) {
                // Cek apakah ada 1 yang sangat dominan (misal bekas hapusan vs hitam pekat)
                $domFloor = max(0.46, $effThreshold + 0.16);
                $eraserCap = max(0.36, $effThreshold + 0.05);

                if ($top1 >= $domFloor && ($top1 - $top2) >= 0.18 && $top2 < $eraserCap) {
                    $jawabanSiswa[$nomor] = $keys[0];
                } else {
                    $jawabanSiswa[$nomor] = 'GANDA';
                    $gandaDetail[$nomor] = array_values($markedOptions);
                    $catatanScan[] = "Nomor $nomor terdeteksi jawaban ganda (" . implode(', ', $markedOptions) . ").";
                    $statusScan = 'perlu_cek_manual';
                }
            } else {
                $jawabanSiswa[$nomor] = null; // Kosong
            }
        }

        // 5. Hitung Skor Jawaban
        $jumlahBenar = 0;
        $jumlahSalah = 0;
        $jumlahKosong = 0;
        $totalSkorDidapat = 0.0;
        $totalSkorMaksimal = 0.0;

        for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
            $bobotSoal = (float) ($bobotMap[$no] ?? $ujian->bobot_benar ?? 1.0);
            $totalSkorMaksimal += $bobotSoal;

            $kunci = $kunciMap[$no] ?? null;
            $jawab = $jawabanSiswa[$no] ?? null;

            if ($jawab === null) {
                $jumlahKosong++;
            } elseif ($kunci && strtoupper($jawab) === strtoupper($kunci)) {
                $jumlahBenar++;
                $totalSkorDidapat += $bobotSoal;
            } else {
                $jumlahSalah++;
            }
        }

        $nilaiPg = $totalSkorMaksimal > 0
            ? round(($totalSkorDidapat / $totalSkorMaksimal) * 100, 2)
            : 0.00;

        // 6. Simpan / Perbarui ke Database jika data siswa teridentifikasi (pertahankan nilai_essay existing bila ada)
        $hasilModel = null;
        $existingEssay = null;
        if ($siswa) {
            $existing = UjianHasil::where('ujian_id', $ujian->id)
                ->where('siswa_id', $siswa->id)
                ->first();
            $existingEssay = ($existing && $existing->nilai_essay !== null)
                ? (float) $existing->nilai_essay
                : null;
            $nilaiAkhir = $ujian->hitungNilaiAkhir($nilaiPg, $existingEssay);

            $hasilModel = UjianHasil::updateOrCreate(
                [
                    'ujian_id' => $ujian->id,
                    'siswa_id' => $siswa->id,
                ],
                [
                    'jawaban_siswa' => $jawabanSiswa,
                    'jumlah_benar'  => $jumlahBenar,
                    'jumlah_salah'  => $jumlahSalah,
                    'jumlah_kosong' => $jumlahKosong,
                    'nilai_pg'      => $nilaiPg,
                    'nilai_akhir'   => $nilaiAkhir,
                    'status_scan'   => $statusScan,
                    'catatan_scan'  => !empty($catatanScan) ? implode('; ', $catatanScan) : null,
                    'waktu_scan'    => now(),
                ]
            );
        } else {
            $nilaiAkhir = $ujian->hitungNilaiAkhir($nilaiPg, null);
        }

        imagedestroy($im);

        return [
            'halaman'                => $pageNumber,
            'hasil_id'               => $hasilModel?->id,
            'siswa_id'               => $siswa?->id,
            'nama_siswa'             => $siswa?->nama_lengkap ?? ($detectedAbsentNama !== null
                ? "{$detectedAbsentNama} (Tidak Hadir: {$detectedAbsentStatus} — Hal. {$pageNumber})"
                : "Siswa Belum Teridentifikasi (Hal. $pageNumber)"),
            'nisn'                   => $siswa?->pendaftaran?->nisn ?? $siswa?->nisn ?? '-',
            'jumlah_benar'           => $jumlahBenar,
            'jumlah_salah'           => $jumlahSalah,
            'jumlah_kosong'          => $jumlahKosong,
            'nilai_pg'               => $nilaiPg,
            'nilai_essay'            => $existingEssay,
            'nilai_akhir'            => $nilaiAkhir,
            'status_scan'            => $statusScan,
            'exam_mismatch'          => false,
            'siswa_tidak_hadir'      => $detectedAbsentNama !== null,
            'detected_absent_nama'   => $detectedAbsentNama,
            'detected_absent_status' => $detectedAbsentStatus,
            'catatan'                => !empty($catatanScan) ? implode('; ', $catatanScan) : null,
            'catatan_scan'           => !empty($catatanScan) ? implode('; ', $catatanScan) : null,
            'jawaban'                => $jawabanSiswa,
            'ganda_detail'           => $gandaDetail,
        ];
    }

    /**
     * Cek apakah identitas LJK (ujian_id / kode_ujian pada QR atau Barcode) milik ujian lain
     */
    private function resolveMismatchedUjian(array $siswaData, Ujian $expectedUjian): ?Ujian
    {
        $detectedUjianId = !empty($siswaData['ujian_id']) ? (int) $siswaData['ujian_id'] : null;
        if ($detectedUjianId !== null && $detectedUjianId !== (int) $expectedUjian->id) {
            $found = Ujian::with(['mapel', 'kelas'])->find($detectedUjianId);
            if ($found) {
                return $found;
            }
        }

        $detectedKode = !empty($siswaData['kode_ujian']) ? trim((string) $siswaData['kode_ujian']) : null;
        if ($detectedKode !== null && strcasecmp($detectedKode, (string) $expectedUjian->kode_ujian) !== 0) {
            $foundByKode = Ujian::with(['mapel', 'kelas'])->where('kode_ujian', $detectedKode)->first();
            if ($foundByKode && (int) $foundByKode->id !== (int) $expectedUjian->id) {
                return $foundByKode;
            }
        }

        return null;
    }

    /**
     * Hitung persentil dari array angka (0.0 s.d. 1.0)
     */
    private function arrayPercentile(array $values, float $p): float
    {
        if (empty($values)) {
            return 0.0;
        }
        sort($values, SORT_NUMERIC);
        $idx = (int) floor((count($values) - 1) * max(0.0, min(1.0, $p)));
        return (float) $values[$idx];
    }

    /**
     * Estimasi kecerahan putih kertas (persentil ke-90 di area tengah kertas)
     */
    private function estimatePaperLuminance($im, int $w, int $h): float
    {
        $samples = [];
        $stepX = max(10, (int) ($w / 18));
        $stepY = max(10, (int) ($h / 24));

        for ($y = (int)($h * 0.12); $y < (int)($h * 0.88); $y += $stepY) {
            for ($x = (int)($w * 0.12); $x < (int)($w * 0.88); $x += $stepX) {
                $rgb = imagecolorat($im, $x, $y);
                $samples[] = 0.299 * (($rgb >> 16) & 0xFF)
                           + 0.587 * (($rgb >> 8) & 0xFF)
                           + 0.114 * ($rgb & 0xFF);
            }
        }

        if (empty($samples)) {
            return 250.0;
        }

        sort($samples, SORT_NUMERIC);
        $p90Idx = (int) floor(count($samples) * 0.90);
        return max(150.0, (float) ($samples[$p90Idx] ?? 250.0));
    }

    /**
     * Parse teks QR Code (JSON LjkTemplateService::makeQrPayload atau ID teks)
     */
    private function parseQrPayload(?string $raw, Ujian $ujian): array
    {
        if (empty($raw)) {
            return [];
        }

        $trimmed = trim($raw);
        $json = @json_decode($trimmed, true);
        if (is_array($json) && !empty($json['s'])) {
            return [
                'siswa_id'   => (int) $json['s'],
                'ujian_id'   => !empty($json['u']) ? (int) $json['u'] : $ujian->id,
                'kode_ujian' => !empty($json['k']) ? trim((string) $json['k']) : null,
            ];
        }

        // Pola Barcode 1D: LJK-{ujian_id}-{siswa_id}
        if (preg_match('/^LJK-(\d+)-(\d{1,6})$/i', $trimmed, $m)) {
            return [
                'ujian_id' => (int) $m[1],
                'siswa_id' => (int) $m[2],
            ];
        }

        // Fallback pola teks ID: ID: UJN-202611-001-0192 atau UJN-202611-001-0192
        $cleanId = preg_replace('/^ID\s*:\s*/i', '', $trimmed);
        if (preg_match('/^(.+)-(\d{1,6})$/', $cleanId, $m)) {
            return [
                'siswa_id'   => (int) $m[2],
                'ujian_id'   => $ujian->id,
                'kode_ujian' => trim($m[1]),
            ];
        }

        return [];
    }

    /**
     * Deteksi 4 Titik Sudut Fiducial Markers pada LJK (2-pass adaptif + validasi geometri 4 sudut)
     */
    private function detectFiducialMarkers($im, int $w, int $h, float $paperWhite = 250.0): array
    {
        // 4 Zona Pencarian Sudut (lebar sedikit longgar agar toleran terhadap margin scanner)
        $zones = [
            'TL' => ['min_x' => 0,               'max_x' => (int)($w * 0.24), 'min_y' => 0,               'max_y' => (int)($h * 0.20)],
            'TR' => ['min_x' => (int)($w * 0.76), 'max_x' => $w - 1,          'min_y' => 0,               'max_y' => (int)($h * 0.20)],
            'BL' => ['min_x' => 0,               'max_x' => (int)($w * 0.24), 'min_y' => (int)($h * 0.80), 'max_y' => $h - 1],
            'BR' => ['min_x' => (int)($w * 0.76), 'max_x' => $w - 1,          'min_y' => (int)($h * 0.80), 'max_y' => $h - 1],
        ];

        $strictCutoff = min(160.0, max(95.0, $paperWhite * 0.62));
        $relaxedCutoff = min(185.0, max(115.0, $paperWhite * 0.72));
        $markers = [];
        $foundKeys = [];

        foreach ($zones as $key => $z) {
            $center = $this->findMarkerInZone($im, $z['min_x'], $z['max_x'], $z['min_y'], $z['max_y'], $w, $h, $strictCutoff, 0.60);
            if (!$center) {
                // Pass 2: Fallback adaptif untuk PDF hasil kompresi kuat yang kotak sudutnya agak pudar/blur
                $center = $this->findMarkerInZone($im, $z['min_x'], $z['max_x'], $z['min_y'], $z['max_y'], $w, $h, $relaxedCutoff, 0.45);
            }

            if ($center) {
                $markers[$key] = $center;
                $foundKeys[] = $key;
            }
        }

        // Jika tepat 3 sudut ditemukan dengan baik, rekonstruksi sudut ke-4 secara presisi (jajar genjang)
        if (count($foundKeys) === 3) {
            $missing = array_values(array_diff(['TL', 'TR', 'BL', 'BR'], $foundKeys))[0];
            $markers[$missing] = match ($missing) {
                'BR' => ['x' => (int) round($markers['TR']['x'] + $markers['BL']['x'] - $markers['TL']['x']), 'y' => (int) round($markers['TR']['y'] + $markers['BL']['y'] - $markers['TL']['y']), 'score' => 0.5],
                'BL' => ['x' => (int) round($markers['TL']['x'] + $markers['BR']['x'] - $markers['TR']['x']), 'y' => (int) round($markers['TL']['y'] + $markers['BR']['y'] - $markers['TR']['y']), 'score' => 0.5],
                'TR' => ['x' => (int) round($markers['TL']['x'] + $markers['BR']['x'] - $markers['BL']['x']), 'y' => (int) round($markers['TL']['y'] + $markers['BR']['y'] - $markers['BL']['y']), 'score' => 0.5],
                'TL' => ['x' => (int) round($markers['TR']['x'] + $markers['BL']['x'] - $markers['BR']['x']), 'y' => (int) round($markers['TR']['y'] + $markers['BL']['y'] - $markers['BR']['y']), 'score' => 0.5],
            };
        } elseif (count($foundKeys) === 4) {
            // Validasi konsistensi jajar genjang: bila tepat 1 sudut melenceng jauh akibat bayangan tepi scanner, koreksi
            $expected = [
                'BR' => ['x' => $markers['TR']['x'] + $markers['BL']['x'] - $markers['TL']['x'], 'y' => $markers['TR']['y'] + $markers['BL']['y'] - $markers['TL']['y']],
                'BL' => ['x' => $markers['TL']['x'] + $markers['BR']['x'] - $markers['TR']['x'], 'y' => $markers['TL']['y'] + $markers['BR']['y'] - $markers['TR']['y']],
                'TR' => ['x' => $markers['TL']['x'] + $markers['BR']['x'] - $markers['BL']['x'], 'y' => $markers['TL']['y'] + $markers['BR']['y'] - $markers['BL']['y']],
                'TL' => ['x' => $markers['TR']['x'] + $markers['BL']['x'] - $markers['BR']['x'], 'y' => $markers['TR']['y'] + $markers['BL']['y'] - $markers['BR']['y']],
            ];
            $errX = abs($markers['BR']['x'] - $expected['BR']['x']);
            $errY = abs($markers['BR']['y'] - $expected['BR']['y']);
            if ($errX > ($w * 0.045) || $errY > ($h * 0.045)) {
                // Ganti sudut dengan skor kepercayaan terendah menggunakan prediksi jajar genjang
                $weakestKey = 'TL';
                $lowestScore = INF;
                foreach (['TL', 'TR', 'BL', 'BR'] as $k) {
                    $sc = (float) ($markers[$k]['score'] ?? 1.0);
                    if ($sc < $lowestScore) {
                        $lowestScore = $sc;
                        $weakestKey = $k;
                    }
                }
                $markers[$weakestKey] = [
                    'x' => (int) round($expected[$weakestKey]['x']),
                    'y' => (int) round($expected[$weakestKey]['y']),
                    'score' => 0.5,
                ];
            }
        }

        // Isi fallback proporsional untuk sudut yang masih kosong (jika < 3 sudut terbaca)
        foreach (['TL', 'TR', 'BL', 'BR'] as $key) {
            if (!isset($markers[$key])) {
                $markers[$key] = match ($key) {
                    'TL' => ['x' => (int)($w * 0.062), 'y' => (int)($h * 0.044)],
                    'TR' => ['x' => (int)($w * 0.938), 'y' => (int)($h * 0.044)],
                    'BL' => ['x' => (int)($w * 0.062), 'y' => (int)($h * 0.956)],
                    'BR' => ['x' => (int)($w * 0.938), 'y' => (int)($h * 0.956)],
                };
            }
        }

        return $markers;
    }

    /**
     * Cari pusat titik hitam terpadat (marker kotak 10x10mm) di dalam zona pencarian lalu haluskan pusat massanya
     */
    private function findMarkerInZone(
        $im,
        int $x1,
        int $x2,
        int $y1,
        int $y2,
        int $imgW,
        int $imgH,
        float $darkCutoff = 120.0,
        float $minDensity = 0.60
    ): ?array {
        $zoneW = max(1, $x2 - $x1);
        $step = max(2, (int) round($zoneW / 44));
        $bestScore = 0.0;
        $bestX = null;
        $bestY = null;
        // Setengah sisi kotak 10mm pada kertas 210mm ~= 0.0238 * imgW
        $radius = max(5, (int) round($imgW * 0.017));
        $ringDist = (int) round($radius * 1.85);
        $ringCutoff = min(225.0, $darkCutoff + 35.0);

        $ringOffsets = [
            [-$ringDist, 0], [$ringDist, 0], [0, -$ringDist], [0, $ringDist],
            [-$ringDist, -$ringDist], [$ringDist, -$ringDist], [-$ringDist, $ringDist], [$ringDist, $ringDist],
        ];

        for ($y = $y1 + $radius; $y < $y2 - $radius; $y += $step) {
            for ($x = $x1 + $radius; $x < $x2 - $radius; $x += $step) {
                $darkCount = 0;
                $sampleCount = 0;

                for ($dy = -$radius; $dy <= $radius; $dy += $step) {
                    for ($dx = -$radius; $dx <= $radius; $dx += $step) {
                        $rgb = imagecolorat($im, $x + $dx, $y + $dy);
                        $lum = 0.299 * (($rgb >> 16) & 0xFF)
                             + 0.587 * (($rgb >> 8) & 0xFF)
                             + 0.114 * ($rgb & 0xFF);

                        if ($lum < $darkCutoff) {
                            $darkCount++;
                        }
                        $sampleCount++;
                    }
                }

                $density = $sampleCount > 0 ? ($darkCount / $sampleCount) : 0.0;
                if ($density < $minDensity) {
                    continue;
                }

                // Cek cincin terang di luar kotak agar tidak keliru menangkap bayangan tepi hitam scanner
                $lightRing = 0;
                $totalRing = 0;
                foreach ($ringOffsets as $ro) {
                    $rx = $x + $ro[0];
                    $ry = $y + $ro[1];
                    if ($rx >= 0 && $rx < $imgW && $ry >= 0 && $ry < $imgH) {
                        $rgb = imagecolorat($im, $rx, $ry);
                        $lum = 0.299 * (($rgb >> 16) & 0xFF)
                             + 0.587 * (($rgb >> 8) & 0xFF)
                             + 0.114 * ($rgb & 0xFF);
                        if ($lum >= $ringCutoff) {
                            $lightRing++;
                        }
                        $totalRing++;
                    }
                }
                $ringRatio = $totalRing > 0 ? ($lightRing / $totalRing) : 0.5;
                $score = ($density * 0.72) + ($ringRatio * 0.28);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestX = $x;
                    $bestY = $y;
                }
            }
        }

        if ($bestX === null || $bestY === null) {
            return null;
        }

        // Haluskan pusat kotak dengan menghitung centroid piksel gelap di sekitar kandidat terbaik
        $refineR = max($radius + 4, (int) round($imgW * 0.030));
        $sumX = 0;
        $sumY = 0;
        $count = 0;

        $rx1 = max($x1, $bestX - $refineR);
        $rx2 = min($x2, $bestX + $refineR);
        $ry1 = max($y1, $bestY - $refineR);
        $ry2 = min($y2, $bestY + $refineR);

        for ($y = $ry1; $y <= $ry2; $y += 2) {
            for ($x = $rx1; $x <= $rx2; $x += 2) {
                $rgb = imagecolorat($im, $x, $y);
                $lum = 0.299 * (($rgb >> 16) & 0xFF)
                     + 0.587 * (($rgb >> 8) & 0xFF)
                     + 0.114 * ($rgb & 0xFF);

                if ($lum < $darkCutoff) {
                    $sumX += $x;
                    $sumY += $y;
                    $count++;
                }
            }
        }

        if ($count > 10) {
            return [
                'x'     => (int) round($sumX / $count),
                'y'     => (int) round($sumY / $count),
                'score' => round($bestScore, 4),
            ];
        }

        return ['x' => $bestX, 'y' => $bestY, 'score' => round($bestScore, 4)];
    }

    /**
     * Deteksi otomatis tepi bawah bar header kolom hitam (.omr-col-header "NOMOR 1 - 10", dst)
     * agar posisi vertikal grid tetap presisi meski jumlah baris peraturan ujian berubah atau PDF terkompresi.
     */
    private function detectHeaderBarBottomV($im, array $markers, int $jumlahSoal, int $w, int $h, float $paperWhite): ?float
    {
        $bands = LjkTemplateService::getColumnHeaderBands($jumlahSoal);
        if (empty($bands)) {
            return null;
        }

        $darkThreshold = min(175.0, max(100.0, $paperWhite * 0.65));
        $nominalBottomV = LjkTemplateService::getNominalHeaderBottomV();
        $vMin = 0.18;
        $vMax = 0.46;
        $vStep = 0.0015;

        $runStartV = null;
        $candidates = [];

        for ($v = $vMin; $v <= $vMax; $v += $vStep) {
            $colsDark = 0;
            foreach ($bands as $band) {
                $darkPts = 0;
                $totalPts = 0;
                // Sample 15 titik horizontal di sepanjang bar kolom (tahan blur huruf putih "NOMOR 1 - 10" pada PDF terkompresi)
                for ($i = 0; $i < 15; $i++) {
                    $u = $band['u1'] + (($band['u2'] - $band['u1']) * ($i / 14.0));
                    $pt = $this->mapPoint($u, $v, $markers);
                    if ($pt['x'] >= 0 && $pt['x'] < $w && $pt['y'] >= 0 && $pt['y'] < $h) {
                        $rgb = imagecolorat($im, $pt['x'], $pt['y']);
                        $lum = 0.299 * (($rgb >> 16) & 0xFF)
                             + 0.587 * (($rgb >> 8) & 0xFF)
                             + 0.114 * ($rgb & 0xFF);
                        if ($lum < $darkThreshold) {
                            $darkPts++;
                        }
                        $totalPts++;
                    }
                }
                if ($totalPts > 0 && ($darkPts / $totalPts) >= 0.45) {
                    $colsDark++;
                }
            }

            $isHeaderRow = ($colsDark >= max(2, count($bands) - 1));
            if ($isHeaderRow) {
                if ($runStartV === null) {
                    $runStartV = $v;
                }
            } else {
                if ($runStartV !== null) {
                    $runHeight = $v - $runStartV;
                    // Tinggi bar .omr-col-header ~5mm = 0.0185 (rentang wajar 0.008 - 0.042)
                    if ($runHeight >= 0.008 && $runHeight <= 0.042) {
                        $candidates[] = ['bottomV' => $v, 'height' => $runHeight];
                    }
                    $runStartV = null;
                }
            }
        }
        if ($runStartV !== null) {
            $runHeight = $vMax - $runStartV;
            if ($runHeight >= 0.008 && $runHeight <= 0.042) {
                $candidates[] = ['bottomV' => $vMax, 'height' => $runHeight];
            }
        }

        if (empty($candidates)) {
            return null;
        }

        // Pilih kandidat bar header yang tingginya paling sesuai ~5mm dan posisinya paling wajar dekat nominal
        $bestBottomV = null;
        $bestScore = -INF;
        foreach ($candidates as $cand) {
            $heightErr = abs($cand['height'] - 0.0185);
            $posErr = abs($cand['bottomV'] - $nominalBottomV);
            if ($posErr > 0.14) {
                continue;
            }
            $score = 1.0 - ($heightErr * 18.0) - ($posErr * 2.5);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestBottomV = $cand['bottomV'];
            }
        }

        return $bestBottomV;
    }

    /**
     * Mikro-kalibrasi pergeseran grid global (du, dv) untuk mengompensasi geseran 0.5-1.6mm
     * yang sering muncul pada hasil kompresi / resampling PDF (mis. 6 MB vs 80 MB).
     */
    private function calibrateGridMicroOffset(
        $im,
        array $markers,
        array $bubbleCoords,
        float $deltaV,
        int $sampleRadius,
        int $imgWidth,
        int $imgHeight,
        float $paperWhite
    ): array {
        // Ambil hingga 16 nomor soal merata untuk kalibrasi cepat
        $allNumbers = array_keys($bubbleCoords);
        $total = count($allNumbers);
        if ($total === 0) {
            return ['du' => 0.0, 'dv' => 0.0];
        }

        $sampleNumbers = [];
        $stride = max(1, (int) floor($total / 16));
        for ($i = 0; $i < $total && count($sampleNumbers) < 16; $i += $stride) {
            $sampleNumbers[] = $allNumbers[$i];
        }

        $evalOffset = function (float $du, float $dv) use (
            $im, $markers, $bubbleCoords, $sampleNumbers, $deltaV, $sampleRadius, $imgWidth, $imgHeight, $paperWhite
        ): array {
            $score = 0.0;
            $activeRows = 0;
            foreach ($sampleNumbers as $no) {
                $vals = [];
                foreach ($bubbleCoords[$no] as $coord) {
                    $pt = $this->mapPoint($coord['u'] + $du, $coord['v'] + $deltaV + $dv, $markers);
                    $vals[] = $this->measureBubbleDarkness($im, $pt['x'], $pt['y'], $sampleRadius, $imgWidth, $imgHeight, $paperWhite, 2);
                }
                if (count($vals) >= 2) {
                    rsort($vals, SORT_NUMERIC);
                    $top1 = $vals[0];
                    $restAvg = array_sum(array_slice($vals, 1)) / (count($vals) - 1);
                    $contrast = $top1 - $restAvg;
                    if ($contrast >= 0.10) {
                        $score += $contrast;
                        $activeRows++;
                    }
                }
            }
            return ['score' => $score, 'active' => $activeRows];
        };

        $zero = $evalOffset(0.0, 0.0);
        $bestDu = 0.0;
        $bestDv = 0.0;
        $bestScore = $zero['score'];
        $bestActive = $zero['active'];

        // Level 1: Grid kasar ±1.5mm (U: ±0.008 * 184mm, V: ±0.006 * 271mm)
        $duGrid = [-0.008, -0.004, 0.0, 0.004, 0.008];
        $dvGrid = [-0.006, -0.003, 0.0, 0.003, 0.006];

        foreach ($dvGrid as $dv) {
            foreach ($duGrid as $du) {
                if ($du === 0.0 && $dv === 0.0) {
                    continue;
                }
                $res = $evalOffset($du, $dv);
                if ($res['score'] > $bestScore) {
                    $bestScore = $res['score'];
                    $bestActive = $res['active'];
                    $bestDu = $du;
                    $bestDv = $dv;
                }
            }
        }

        // Hanya pakai offset non-nol jika jelas meningkatkan ketajaman pemisahan (>= 8% lebih baik) dan cukup soal terisi
        if (($bestDu !== 0.0 || $bestDv !== 0.0) && $bestActive >= 3 && $bestScore >= ($zero['score'] * 1.08)) {
            // Level 2: Penghalusan ±0.35mm di sekitar posisi terbaik
            $fineDuBase = $bestDu;
            $fineDvBase = $bestDv;
            foreach ([-0.0015, 0.0, 0.0015] as $fdv) {
                foreach ([-0.002, 0.0, 0.002] as $fdu) {
                    if ($fdu === 0.0 && $fdv === 0.0) {
                        continue;
                    }
                    $candDu = $fineDuBase + $fdu;
                    $candDv = $fineDvBase + $fdv;
                    $res = $evalOffset($candDu, $candDv);
                    if ($res['score'] > $bestScore) {
                        $bestScore = $res['score'];
                        $bestDu = $candDu;
                        $bestDv = $candDv;
                    }
                }
            }

            return ['du' => $bestDu, 'dv' => $bestDv];
        }

        return ['du' => 0.0, 'dv' => 0.0];
    }

    /**
     * Pemetaan Bilinear dari koordinat normalisasi (u, v) ke piksel nyata
     */
    private function mapPoint(float $u, float $v, array $markers): array
    {
        $tl = $markers['TL'];
        $tr = $markers['TR'];
        $bl = $markers['BL'];
        $br = $markers['BR'];

        $x = (1 - $u) * (1 - $v) * $tl['x'] +
             $u * (1 - $v) * $tr['x'] +
             (1 - $u) * $v * $bl['x'] +
             $u * $v * $br['x'];

        $y = (1 - $u) * (1 - $v) * $tl['y'] +
             $u * (1 - $v) * $tr['y'] +
             (1 - $u) * $v * $bl['y'] +
             $u * $v * $br['y'];

        return ['x' => (int) round($x), 'y' => (int) round($y)];
    }

    /**
     * Hitung tingkat kehitaman bulatan (0.0 s.d. 1.0)
     */
    private function measureBubbleDarkness(
        $im,
        int $cx,
        int $cy,
        int $radius,
        int $maxW,
        int $maxH,
        float $sheetPaperLum = 250.0,
        int $pixelStep = 1
    ): float {
        if ($cx < $radius || $cx >= $maxW - $radius || $cy < $radius || $cy >= $maxH - $radius) {
            return 0.0;
        }

        // 1. Ukur latar belakang kertas di sekitar bulatan menggunakan 8 titik (persentil 75 agar tahan ringing JPEG)
        $bgOffset = (int) round($radius * 1.45);
        $bgSamples = [
            [$cx - $bgOffset, $cy - $bgOffset],
            [$cx + $bgOffset, $cy - $bgOffset],
            [$cx - $bgOffset, $cy + $bgOffset],
            [$cx + $bgOffset, $cy + $bgOffset],
            [$cx - $bgOffset, $cy],
            [$cx + $bgOffset, $cy],
            [$cx, $cy - $bgOffset],
            [$cx, $cy + $bgOffset],
        ];
        $bgLums = [];

        foreach ($bgSamples as $bg) {
            $bx = max(0, min($maxW - 1, $bg[0]));
            $by = max(0, min($maxH - 1, $bg[1]));
            $rgb = imagecolorat($im, $bx, $by);
            $bgLums[] = 0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF);
        }
        sort($bgLums, SORT_NUMERIC);
        $localP75Lum = (float) ($bgLums[5] ?? 240.0);
        $paperLum = max($localP75Lum, $sheetPaperLum * 0.90, 120.0);

        // 2. Ukur isi bulatan (bagian inti, r <= 0.64 * radius agar aman dari ring luar & blur kompresi JPEG)
        $innerRadius = max(2, (int) round($radius * 0.64));
        $innerRadiusSq = $innerRadius * $innerRadius;
        $innerLumTotal = 0.0;
        $innerCount = 0;
        $step = max(1, $pixelStep);

        for ($dy = -$innerRadius; $dy <= $innerRadius; $dy += $step) {
            for ($dx = -$innerRadius; $dx <= $innerRadius; $dx += $step) {
                if (($dx * $dx + $dy * $dy) <= $innerRadiusSq) {
                    $px = $cx + $dx;
                    $py = $cy + $dy;
                    if ($px >= 0 && $px < $maxW && $py >= 0 && $py < $maxH) {
                        $rgb = imagecolorat($im, $px, $py);
                        $innerLumTotal += (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
                        $innerCount++;
                    }
                }
            }
        }

        $innerLum = $innerCount > 0 ? ($innerLumTotal / $innerCount) : $paperLum;

        // Darkness rasio = seberapa gelap isi bulatan dibanding kertas
        $darkness = ($paperLum - $innerLum) / max(1.0, $paperLum);
        return max(0.0, min(1.0, $darkness));
    }

    /**
     * Dekode QR Code untuk membaca data siswa dan ujian (fallback server-side jika Zxing tersedia)
     */
    private function decodeQrCodeOrIdentity($im, array $markers, Ujian $ujian, int $w, int $h): array
    {
        if (class_exists(\Zxing\QrReader::class)) {
            try {
                $qrArea = LjkTemplateService::getQrCodeArea();
                $p1 = $this->mapPoint($qrArea['u1'], $qrArea['v1'], $markers);
                $p2 = $this->mapPoint($qrArea['u2'], $qrArea['v2'], $markers);

                $cropW = max(50, abs($p2['x'] - $p1['x']));
                $cropH = max(50, abs($p2['y'] - $p1['y']));
                $cropX = min($p1['x'], $p2['x']);
                $cropY = min($p1['y'], $p2['y']);

                $cropIm = imagecrop($im, ['x' => $cropX, 'y' => $cropY, 'width' => $cropW, 'height' => $cropH]);
                if ($cropIm) {
                    $tmpCrop = tempnam(sys_get_temp_dir(), 'omr_qr_') . '.png';
                    imagepng($cropIm, $tmpCrop);
                    imagedestroy($cropIm);

                    $qrcode = new \Zxing\QrReader($tmpCrop);
                    $text = $qrcode->text();
                    @unlink($tmpCrop);

                    $parsed = $this->parseQrPayload($text, $ujian);
                    if (!empty($parsed['siswa_id'])) {
                        return $parsed;
                    }
                }
            } catch (Exception $e) {
                Log::warning("Gagal membaca QR code LJK: " . $e->getMessage());
            }
        }

        // Fallback Otomatis: Decode Barcode 1D (Code 128) + OCR Teks "ID: UJN-..." + OCR "Nama Siswa"
        try {
            $ocrIdentity = LjkOcrService::identifyStudent($im, $markers, $ujian);
            if (!empty($ocrIdentity['siswa_id'])) {
                return $ocrIdentity;
            }
        } catch (Exception $e) {
            Log::warning("Gagal membaca OCR identitas LJK: " . $e->getMessage());
        }

        return [];
    }

    private function loadImage(string $path)
    {
        $info = @getimagesize($path);
        if (!$info) return null;

        return match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default        => null,
        };
    }
}

