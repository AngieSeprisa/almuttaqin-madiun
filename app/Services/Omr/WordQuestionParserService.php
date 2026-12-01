<?php

namespace App\Services\Omr;

use ZipArchive;
use Illuminate\Support\Facades\Storage;

class WordQuestionParserService
{
    private const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const NS_M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const NS_V = 'urn:schemas-microsoft-com:vml';
    private const NS_MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    private const IMAGE_TOKEN_REGEX = '/\[\[DOCX_IMG:([A-Za-z0-9_\-\.]+)\]\]/';
    // Pola huruf opsi Arab / Hijaiyah (Abjadiyah: أ ب ج د هـ/ه/و & Hijaiyah: أ ب ت ث ج)
    private const ARABIC_OPT_CLASS = '(?:ه\x{0640}+|[أإآاٱبجدهھتثو][\x{064B}-\x{0652}]?)';

    /**
     * Parse file Word (.docx) dan ekstrak butir soal PG & Essay, rumus matematika (OMML -> LaTeX),
     * format superscript/subscript, gambar (untuk pertanyaan maupun opsi A-E), serta kunci jawaban.
     *
     * @param string      $filePath        Path fisik ke file .docx
     * @param string|null $mediaStorageDir Folder relatif pada disk 'public' untuk menyimpan gambar yang diekstrak
     * @return array
     */
    public function parse(string $filePath, ?string $mediaStorageDir = null): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception("File naskah soal tidak ditemukan: {$filePath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \Exception("Gagal membuka file Word (.docx). Pastikan file berformat .docx valid.");
        }

        // Ambil isi dokumen utama
        $xmlContent = $zip->getFromName('word/document.xml');
        if (!$xmlContent) {
            $zip->close();
            throw new \Exception("Format dokumen Word tidak valid (word/document.xml tidak ditemukan).");
        }

        // Ambil definisi penomoran otomatis Microsoft Word bila tersedia (word/numbering.xml) dan style (word/styles.xml)
        $numberingXml = $zip->getFromName('word/numbering.xml') ?: null;
        $stylesXml = $zip->getFromName('word/styles.xml') ?: null;

        // Ambil relasi gambar (word/_rels/document.xml.rels) untuk ekstraksi gambar otomatis
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels') ?: null;
        $imageRelMap = $this->parseImageRelationships($relsXml);

        // Bersihkan dan ekstrak teks per paragraf & tabel secara berurutan (OMML, vertAlign, auto-numbering, tabel, & gambar)
        $paragraphs = $this->extractParagraphs($xmlContent, $numberingXml, $imageRelMap, $stylesXml);

        $parsed = $this->parseParagraphsToQuestions($paragraphs);

        // Ekstrak file gambar yang benar-benar terpakai di soal/opsi ke storage publik
        $extractedMediaCount = 0;
        if (!empty($imageRelMap)) {
            $extractedMediaCount = $this->materializeExtractedImages($zip, $parsed, $imageRelMap, $mediaStorageDir);
        }

        $zip->close();

        $parsed['total_gambar'] = $extractedMediaCount;

        return $parsed;
    }

    /**
     * Parse word/_rels/document.xml.rels untuk memetakan rId -> path file gambar di dalam ZIP (.docx)
     *
     * @return array<string, string> [ 'rId5' => 'word/media/image1.png', ... ]
     */
    private function parseImageRelationships(?string $relsXml): array
    {
        if (empty($relsXml)) {
            return [];
        }

        $dom = new \DOMDocument();
        if (!@$dom->loadXML($relsXml, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET)) {
            return [];
        }

        $map = [];
        $allowedExt = ['png', 'jpg', 'jpeg', 'jfif', 'gif', 'webp', 'bmp', 'svg'];

        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            $id = (string) $rel->getAttribute('Id');
            $type = strtolower((string) $rel->getAttribute('Type'));
            $target = (string) $rel->getAttribute('Target');
            $targetMode = strtolower((string) $rel->getAttribute('TargetMode'));

            if ($id === '' || $target === '' || $targetMode === 'external') {
                continue;
            }
            if (!str_contains($type, '/image')) {
                continue;
            }

            // Normalisasi target relatif terhadap folder word/
            $normalized = str_replace('\\', '/', $target);
            if (str_starts_with($normalized, '/')) {
                $zipPath = ltrim($normalized, '/');
            } elseif (str_starts_with($normalized, '../')) {
                $zipPath = ltrim(substr($normalized, 3), '/');
            } elseif (str_starts_with($normalized, 'word/')) {
                $zipPath = $normalized;
            } else {
                $zipPath = 'word/' . ltrim($normalized, '/');
            }

            $ext = strtolower(pathinfo($zipPath, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }

            $map[$id] = $zipPath;
        }

        return $map;
    }

    /**
     * Ekstrak gambar dari ZipArchive untuk setiap token [[DOCX_IMG:rId]] yang tertaut ke soal/opsi,
     * simpan ke disk 'public', lalu bersihkan token dari teks pertanyaan/opsi.
     */
    private function materializeExtractedImages(ZipArchive $zip, array &$parsed, array $imageRelMap, ?string $mediaStorageDir): int
    {
        $savedByRid = []; // rId => stored relative path
        $targetDir = trim((string) ($mediaStorageDir ?: ('ujian_soal_media/tmp_' . uniqid())), '/');
        $seq = 0;

        $resolveRidToPath = function (string $rId) use ($zip, $imageRelMap, $targetDir, &$savedByRid, &$seq): ?string {
            if (array_key_exists($rId, $savedByRid)) {
                return $savedByRid[$rId];
            }

            $zipPath = $imageRelMap[$rId] ?? null;
            if (!$zipPath) {
                $savedByRid[$rId] = null;
                return null;
            }

            $binary = $zip->getFromName($zipPath);
            if ($binary === false || $binary === '') {
                $savedByRid[$rId] = null;
                return null;
            }

            $ext = strtolower(pathinfo($zipPath, PATHINFO_EXTENSION));
            if ($ext === 'jpeg' || $ext === 'jfif') {
                $ext = 'jpg';
            }

            // Konversi BMP ke PNG agar kompatibel di semua browser & ringan di proyektor
            if ($ext === 'bmp' && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
                $img = @imagecreatefromstring($binary);
                if ($img !== false) {
                    ob_start();
                    imagepng($img);
                    $pngBin = ob_get_clean();
                    imagedestroy($img);
                    if (is_string($pngBin) && $pngBin !== '') {
                        $binary = $pngBin;
                        $ext = 'png';
                    }
                }
            }

            // Validasi ekstensi gambar web aman
            if (!in_array($ext, ['png', 'jpg', 'gif', 'webp', 'svg'], true)) {
                $savedByRid[$rId] = null;
                return null;
            }

            $seq++;
            $fileName = sprintf('img_%03d_%s.%s', $seq, substr(md5($rId . $zipPath . microtime(true)), 0, 8), $ext);
            $storagePath = $targetDir . '/' . $fileName;

            Storage::disk('public')->put($storagePath, $binary);
            $savedByRid[$rId] = $storagePath;

            return $storagePath;
        };

        $processList = function (array &$list) use ($resolveRidToPath) {
            foreach ($list as &$soal) {
                // 1. Gambar pada pertanyaan
                $qImages = [];
                $soal['pertanyaan'] = $this->extractImageTokensFromText((string) ($soal['pertanyaan'] ?? ''), $qImages, $resolveRidToPath);
                $soal['gambar'] = $qImages[0] ?? null;
                $soal['gambar_tambahan'] = count($qImages) > 1 ? array_slice($qImages, 1) : null;

                // 2. Gambar pada opsi A-E (khusus PG)
                foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                    $opsiKey = 'opsi_' . $letter;
                    $imgKey = 'gambar_opsi_' . $letter;
                    $optImages = [];
                    if ($soal[$opsiKey] !== null && $soal[$opsiKey] !== '') {
                        $soal[$opsiKey] = $this->extractImageTokensFromText((string) $soal[$opsiKey], $optImages, $resolveRidToPath);
                    }
                    $soal[$imgKey] = $optImages[0] ?? null;
                }
            }
            unset($soal);
        };

        $processList($parsed['soals_pg']);
        $processList($parsed['soals_essay']);
        $parsed['soals'] = $parsed['soals_pg'];

        // Perbarui jumlah_opsi bila opsi E hanya berupa gambar
        foreach ($parsed['soals_pg'] as $pg) {
            if (!empty($pg['opsi_e']) || !empty($pg['gambar_opsi_e'])) {
                $parsed['jumlah_opsi'] = 5;
                break;
            }
        }

        return count(array_filter($savedByRid));
    }

    /**
     * Ekstrak semua token [[DOCX_IMG:rId]] dari sebuah teks, kumpulkan path gambar hasil penyimpanan,
     * dan kembalikan teks bersih tanpa token.
     *
     * Khusus baris tabel Markdown (diawali "|"), gambar dipertahankan secara INLINE sebagai [[IMG:path]]
     * tanpa deduplikasi agar tabel bergambar berulang (mis. piktogram/perbandingan jumlah benda) tetap utuh!
     */
    private function extractImageTokensFromText(string $text, array &$collectedPaths, callable $resolver): string
    {
        if (!str_contains($text, '[[DOCX_IMG:')) {
            return trim($text);
        }

        $outLines = [];
        foreach (explode("\n", $text) as $rawLine) {
            $trimmedLine = trim($rawLine);
            if ($trimmedLine === '') {
                continue;
            }

            if (str_starts_with($trimmedLine, '|') && str_ends_with($trimmedLine, '|')) {
                // Pertahankan setiap gambar inline di dalam sel tabel (termasuk gambar berulang)
                $tableLine = preg_replace_callback(self::IMAGE_TOKEN_REGEX, function ($m) use ($resolver) {
                    $path = $resolver($m[1]);
                    return $path !== null ? "[[IMG:{$path}]]" : '';
                }, $trimmedLine);
                $tableLine = trim((string) preg_replace('/[ \t]+/', ' ', (string) $tableLine));
                if ($tableLine !== '') {
                    $outLines[] = $tableLine;
                }
                continue;
            }

            $cleaned = preg_replace_callback(self::IMAGE_TOKEN_REGEX, function ($m) use (&$collectedPaths, $resolver) {
                $path = $resolver($m[1]);
                if ($path !== null && !in_array($path, $collectedPaths, true)) {
                    $collectedPaths[] = $path;
                }
                return '';
            }, $trimmedLine);

            $cleaned = trim((string) preg_replace('/[ \t]+/', ' ', (string) $cleaned));
            if ($cleaned !== '') {
                $outLines[] = $cleaned;
            }
        }

        return implode("\n", $outLines);
    }

    /**
     * Parsing word/numbering.xml agar daftar bernomor otomatis Word (<w:numPr>) dapat direkonstruksi
     * menjadi awalan "1. ", "2. ", "A. ", "B. ", dst.
     */
    private function parseNumberingDefinitions(?string $numberingXml): array
    {
        if (empty($numberingXml)) {
            return [];
        }

        $dom = new \DOMDocument();
        if (!@$dom->loadXML($numberingXml, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET)) {
            return [];
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', self::NS_W);

        $abstractDefs = [];
        foreach ($xpath->query('//w:abstractNum') as $absNode) {
            $absId = $absNode->attributes?->getNamedItemNS(self::NS_W, 'abstractNumId')?->nodeValue
                ?? $absNode->attributes?->getNamedItem('abstractNumId')?->nodeValue;
            if ($absId === null) {
                continue;
            }
            $levels = [];
            foreach ($xpath->query('./w:lvl', $absNode) as $lvlNode) {
                $ilvl = (int) ($lvlNode->attributes?->getNamedItemNS(self::NS_W, 'ilvl')?->nodeValue
                    ?? $lvlNode->attributes?->getNamedItem('ilvl')?->nodeValue ?? 0);
                $numFmtNode = $xpath->query('./w:numFmt', $lvlNode)->item(0);
                $startNode = $xpath->query('./w:start', $lvlNode)->item(0);
                $fmt = $numFmtNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                    ?? $numFmtNode?->attributes?->getNamedItem('val')?->nodeValue ?? 'decimal';
                $start = (int) ($startNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                    ?? $startNode?->attributes?->getNamedItem('val')?->nodeValue ?? 1);
                $levels[$ilvl] = ['fmt' => $fmt, 'start' => max(1, $start)];
            }
            $abstractDefs[$absId] = $levels;
        }

        $numDefs = [];
        foreach ($xpath->query('//w:num') as $numNode) {
            $numId = $numNode->attributes?->getNamedItemNS(self::NS_W, 'numId')?->nodeValue
                ?? $numNode->attributes?->getNamedItem('numId')?->nodeValue;
            $absRefNode = $xpath->query('./w:abstractNumId', $numNode)->item(0);
            $absId = $absRefNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                ?? $absRefNode?->attributes?->getNamedItem('val')?->nodeValue;

            if ($numId === null || $absId === null || !isset($abstractDefs[$absId])) {
                continue;
            }

            $levels = $abstractDefs[$absId];
            foreach ($xpath->query('./w:lvlOverride', $numNode) as $ovNode) {
                $ilvl = (int) ($ovNode->attributes?->getNamedItemNS(self::NS_W, 'ilvl')?->nodeValue
                    ?? $ovNode->attributes?->getNamedItem('ilvl')?->nodeValue ?? 0);

                // Override definisi level penuh (<w:lvlOverride><w:lvl>)
                $ovLvlNode = $xpath->query('./w:lvl', $ovNode)->item(0);
                if ($ovLvlNode) {
                    $ovFmtNode = $xpath->query('./w:numFmt', $ovLvlNode)->item(0);
                    $ovStartNode = $xpath->query('./w:start', $ovLvlNode)->item(0);
                    $ovFmt = $ovFmtNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                        ?? $ovFmtNode?->attributes?->getNamedItem('val')?->nodeValue
                        ?? ($levels[$ilvl]['fmt'] ?? 'decimal');
                    $ovStart = (int) ($ovStartNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                        ?? $ovStartNode?->attributes?->getNamedItem('val')?->nodeValue
                        ?? ($levels[$ilvl]['start'] ?? 1));
                    $levels[$ilvl] = ['fmt' => $ovFmt, 'start' => max(1, $ovStart)];
                }

                $soNode = $xpath->query('./w:startOverride', $ovNode)->item(0);
                if ($soNode) {
                    $soVal = (int) ($soNode->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                        ?? $soNode->attributes?->getNamedItem('val')?->nodeValue ?? 1);
                    if (!isset($levels[$ilvl])) {
                        $levels[$ilvl] = ['fmt' => 'decimal', 'start' => max(1, $soVal)];
                    } else {
                        $levels[$ilvl]['start'] = max(1, $soVal);
                    }
                }
            }
            $numDefs[$numId] = $levels;
        }

        return $numDefs;
    }

    /**
     * Parsing word/styles.xml untuk mendeteksi style paragraf yang membawa <w:numPr> bawaan
     *
     * @return array<string, array{numId: string, ilvl: int}>
     */
    private function parseStyleNumbering(?string $stylesXml): array
    {
        if (empty($stylesXml)) {
            return [];
        }

        $dom = new \DOMDocument();
        if (!@$dom->loadXML($stylesXml, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET)) {
            return [];
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', self::NS_W);

        $styleMap = [];
        foreach ($xpath->query('//w:style') as $styleNode) {
            $styleId = $styleNode->attributes?->getNamedItemNS(self::NS_W, 'styleId')?->nodeValue
                ?? $styleNode->attributes?->getNamedItem('styleId')?->nodeValue;
            if (!$styleId) {
                continue;
            }
            $numPr = $xpath->query('./w:pPr/w:numPr', $styleNode)->item(0);
            if (!$numPr) {
                continue;
            }
            $numIdNode = $xpath->query('./w:numId', $numPr)->item(0);
            $ilvlNode = $xpath->query('./w:ilvl', $numPr)->item(0);
            $numId = $numIdNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                ?? $numIdNode?->attributes?->getNamedItem('val')?->nodeValue;
            $ilvl = (int) ($ilvlNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                ?? $ilvlNode?->attributes?->getNamedItem('val')?->nodeValue ?? 0);

            if ($numId !== null && $numId !== '0') {
                $styleMap[$styleId] = ['numId' => (string) $numId, 'ilvl' => $ilvl];
            }
        }

        return $styleMap;
    }

    /**
     * Cek apakah format list Word adalah format opsi pilihan ganda (Latin maupun Arab Abjad/Hijaiyah)
     */
    private function isOptionListFmt(string $fmt): bool
    {
        return in_array($fmt, ['upperLetter', 'lowerLetter', 'arabicAbjad', 'arabicAlpha', 'arabic1', 'arabic2'], true);
    }

    /**
     * Cek apakah format list Word adalah format penomoran angka soal (decimal / Arab-Indic)
     */
    private function isNumericListFmt(string $fmt): bool
    {
        return in_array($fmt, ['decimal', 'decimalZero', 'hindiNumbers', 'arabicIndic'], true);
    }

    /**
     * Format angka/huruf untuk item daftar otomatis Word (<w:numPr>)
     */
    private function formatListMarker(string $fmt, int $val): string
    {
        if ($this->isNumericListFmt($fmt)) {
            return $val . '. ';
        }

        return match ($fmt) {
            'upperLetter',
            'arabicAbjad',
            'arabicAlpha',
            'arabic1',
            'arabic2'     => ($val >= 1 && $val <= 26) ? (chr(64 + $val) . '. ') : '',
            'lowerLetter' => ($val >= 1 && $val <= 26) ? (chr(96 + $val) . '. ') : '',
            'upperRoman',
            'lowerRoman'  => $this->toRoman($val) . '. ',
            default       => '',
        };
    }

    /**
     * Bersihkan satu baris teks dari whitespace berlebih dan karakter kontrol BiDi tak terlihat
     * (LRM/RLM/ALM/isolates yang kerap disisipkan Microsoft Word di sekitar huruf Arab) tanpa menghapus harakat.
     */
    private function cleanParagraphLine(string $rawLine): string
    {
        $clean = preg_replace('/[\x{200B}\x{200E}\x{200F}\x{061C}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]+/u', '', $rawLine);
        $clean = preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $clean);
        return $this->mergeAdjacentScripts(trim((string) $clean));
    }

    /**
     * Konversi digit Arab-Indic (٠-٩ / ۰-۹) ke digit ASCII (0-9) untuk keperluan pencocokan nomor soal.
     */
    private function convertArabicIndicDigits(string $text): string
    {
        return strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    /**
     * Petakan huruf opsi Latin (A-E) atau Arab/Hijaiyah (أ ب ج د هـ/ه atau أ ب ت ث ج) ke huruf standar A-E.
     *
     * @return array{letter: string, is_hijaiyah_order: bool}|null
     */
    private function normalizeOptionLetter(string $raw, array $existingOpsi = [], bool $usesHijaiyahOrder = false): ?array
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^[A-Ea-e]$/', $clean)) {
            return ['letter' => strtoupper($clean), 'is_hijaiyah_order' => false];
        }

        // Hapus harakat & tatweel untuk normalisasi huruf dasar (mis. هـ -> ه)
        $base = preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]+/u', '', $clean) ?? $clean;

        return match ($base) {
            'أ', 'إ', 'آ', 'ا', 'ٱ' => ['letter' => 'A', 'is_hijaiyah_order' => false],
            'ب'                     => ['letter' => 'B', 'is_hijaiyah_order' => false],
            'ت'                     => ['letter' => 'C', 'is_hijaiyah_order' => true],
            'ث'                     => ['letter' => 'D', 'is_hijaiyah_order' => true],
            'ج'                     => ['letter' => $usesHijaiyahOrder ? 'E' : 'C', 'is_hijaiyah_order' => $usesHijaiyahOrder],
            'د'                     => ['letter' => 'D', 'is_hijaiyah_order' => false],
            'ه', 'ھ', 'ة'           => ['letter' => 'E', 'is_hijaiyah_order' => false],
            'و'                     => (isset($existingOpsi['D']) || count($existingOpsi) >= 4)
                ? ['letter' => 'E', 'is_hijaiyah_order' => false]
                : null,
            default                 => null,
        };
    }

    /**
     * Deteksi baris opsi pilihan ganda tunggal baik huruf Latin (A-E) maupun Arab/Hijaiyah (أ. ب. ج. د. هـ. / (أ) / dll.)
     *
     * @return array{letter: string, teks: string, is_hijaiyah_order: bool}|null
     */
    private function matchSingleOptionLine(string $line, array $existingOpsi = [], bool $usesHijaiyahOrder = false): ?array
    {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '$') || str_starts_with($line, '|') || str_starts_with($line, '[[DOCX_IMG:')) {
            return null;
        }

        // 1. Format Latin: "A. teks", "a) teks", "(A) teks", "[B] teks", "C: teks", "D - teks"
        if (preg_match('/^(?:[\(\[]\s*([A-Ea-e])\s*[\)\]]\s*[\.\:\-\x{2013}\x{2014}]?|([A-Ea-e])[\.\)\:\-\x{2013}\x{2014}])\s*(.*)$/iu', $line, $om)) {
            $rawLetter = $om[1] !== '' ? $om[1] : $om[2];
            $mapped = $this->normalizeOptionLetter($rawLetter, $existingOpsi, $usesHijaiyahOrder);
            if ($mapped !== null) {
                return [
                    'letter'            => $mapped['letter'],
                    'teks'              => trim($om[3]),
                    'is_hijaiyah_order' => false,
                ];
            }
        }

        // 2. Format Arab / Hijaiyah:
        //    - "(أ) teks", "[ب] teks"
        //    - "أ. teks", "ب. teks", "ج) teks", "د - teks", "هـ. teks", "أ : teks"
        //    - "أ( teks" (kurung RTL terbalik dengan spasi setelahnya)
        //    - ".أ teks" (titik sebelum huruf akibat pengetikan RTL)
        $ar = self::ARABIC_OPT_CLASS;
        $rawArabic = null;
        $rest = '';

        if (preg_match('/^[\(\[]\s*(' . $ar . ')\s*[\)\]]\s*[\.\:\-\x{2013}\x{2014}،]?\s*(.*)$/u', $line, $am)) {
            $rawArabic = $am[1];
            $rest = $am[2];
        } elseif (preg_match('/^(' . $ar . ')\s*([\.\)\:\-\x{2013}\x{2014}\/])\s*(.*)$/u', $line, $am)) {
            $rawArabic = $am[1];
            $rest = $am[3];
        } elseif (preg_match('/^(' . $ar . ')\(\s+(.*)$/u', $line, $am)) {
            $rawArabic = $am[1];
            $rest = $am[2];
        } elseif (preg_match('/^\.\s*(' . $ar . ')\s+(\S.*)$/u', $line, $am)) {
            $rawArabic = $am[1];
            $rest = $am[2];
        }

        if ($rawArabic !== null) {
            $mapped = $this->normalizeOptionLetter($rawArabic, $existingOpsi, $usesHijaiyahOrder);
            if ($mapped !== null) {
                return [
                    'letter'            => $mapped['letter'],
                    'teks'              => trim($rest),
                    'is_hijaiyah_order' => $mapped['is_hijaiyah_order'],
                ];
            }
        }

        return null;
    }

    /**
     * Deteksi baris Kunci Jawaban PG (mendukung label Indonesia/Inggris/Arab dan huruf Latin A-E maupun Arab أ ب ج د هـ)
     */
    private function matchPgKunciLine(string $line, bool $usesHijaiyahOrder = false, array $existingOpsi = []): ?string
    {
        $line = trim($line);
        if ($line === '') {
            return null;
        }

        $ar = self::ARABIC_OPT_CLASS;
        $labelPattern = '(?:kunci\s*jawaban|jawaban\s*benar|kunci|jawaban|ans|key|مفتاح\s*(?:الإجابة|الاجابة)|(?:الإجابة|الاجابة)\s*الصحيحة|(?:الإجابة|الاجابة)|الجواب\s*الصحيح|الجواب)';

        // 1. Kunci huruf Latin (A-E)
        if (preg_match('/^' . $labelPattern . '\s*[:=\-]?\s*[\(\[]?\s*([A-Ea-e])\s*[\)\]]?(?:\b|\.|$)/iu', $line, $km)) {
            return strtoupper($km[1]);
        }

        // 2. Kunci huruf Arab / Hijaiyah (أ ب ج د هـ / ت ث)
        if (preg_match('/^' . $labelPattern . '\s*[:=\-]?\s*[\(\[]?\s*(' . $ar . ')\s*[\)\]]?(?:\s*[\.\)\-]?|\s|$)/iu', $line, $km)) {
            $mapped = $this->normalizeOptionLetter($km[1], $existingOpsi, $usesHijaiyahOrder);
            if ($mapped !== null) {
                return $mapped['letter'];
            }
        }

        return null;
    }

    private function toRoman(int $number): string
    {
        $map = [
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $res = '';
        $n = max(1, min(20, $number));
        foreach ($map as $val => $sym) {
            while ($n >= $val) {
                $res .= $sym;
                $n -= $val;
            }
        }
        return $res;
    }

    /**
     * Ekstrak teks paragraf dan tabel dari XML Word menggunakan DOMDocument secara berurutan
     * (mendukung OMML <m:oMath>, superscript/subscript <w:vertAlign>, gambar <w:drawing>/<w:pict>,
     * tabel <w:tbl>, <w:br/>, & auto-numbering termasuk paragraf bernomor sebelum tabel/gambar).
     */
    private function extractParagraphs(string $xmlContent, ?string $numberingXml = null, array $imageRelMap = [], ?string $stylesXml = null): array
    {
        $paragraphs = [];
        $numDefs = $this->parseNumberingDefinitions($numberingXml);
        $styleNumMap = $this->parseStyleNumbering($stylesXml);
        $listCounters = []; // [numId][ilvl] => int

        $dom = new \DOMDocument();
        if (@$dom->loadXML($xmlContent, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET)) {
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('w', self::NS_W);
            $xpath->registerNamespace('mc', self::NS_MC);

            $bodyNode = $xpath->query('//w:body')->item(0);
            if ($bodyNode) {
                $this->collectBodyNodes($bodyNode, $xpath, $numDefs, $styleNumMap, $listCounters, $imageRelMap, $paragraphs);
            }

            if (!empty($paragraphs)) {
                return $paragraphs;
            }
        }

        // Fallback regex bila DOMDocument gagal memuat XML non-standar
        $cleanXml = preg_replace('/(<\/?)w:/', '$1', $xmlContent);
        if (preg_match_all('/<p(?:\s[^>]*)?>((?:(?!<p[\s>]).)*?)<\/p>/is', $cleanXml, $matches)) {
            foreach ($matches[1] as $pXml) {
                $pXml = preg_replace('/<tab\/>/i', '  ', $pXml);
                $segments = preg_split('/<(?:br|cr)\b[^>]*\/?>/i', $pXml);
                foreach ($segments as $seg) {
                    if (preg_match_all('/<t\b[^>]*>(.*?)<\/t>/is', $seg, $tMatches)) {
                        $text = implode('', $tMatches[1]);
                        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                        $text = $this->cleanParagraphLine($text);
                        if ($text !== '') {
                            $paragraphs[] = $text;
                        }
                    }
                }
            }
        }

        return $paragraphs;
    }

    /**
     * Telusuri blok anak langsung pada <w:body> (atau <w:sdtContent>) secara berurutan
     * agar posisi relatif antara paragraf (<w:p>) dan tabel (<w:tbl>) selalu terjaga 100%.
     */
    private function collectBodyNodes(
        \DOMNode $container,
        \DOMXPath $xpath,
        array $numDefs,
        array $styleNumMap,
        array &$listCounters,
        array $imageRelMap,
        array &$paragraphs
    ): void {
        foreach ($container->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $local = $child->localName;
            if ($local === 'Fallback') {
                continue;
            }

            if ($local === 'p') {
                $this->processParagraphNode($child, $xpath, $numDefs, $styleNumMap, $listCounters, $imageRelMap, $paragraphs);
            } elseif ($local === 'tbl') {
                $tableLines = $this->extractTableLines($child, $xpath, $numDefs, $styleNumMap, $listCounters, $imageRelMap);
                foreach ($tableLines as $tl) {
                    $paragraphs[] = $tl;
                }
            } elseif ($local === 'sdt') {
                foreach ($child->childNodes as $sdtChild) {
                    if ($sdtChild->nodeType === XML_ELEMENT_NODE && $sdtChild->localName === 'sdtContent') {
                        $this->collectBodyNodes($sdtChild, $xpath, $numDefs, $styleNumMap, $listCounters, $imageRelMap, $paragraphs);
                    }
                }
            } elseif ($local === 'AlternateContent') {
                $choice = null;
                foreach ($child->childNodes as $acChild) {
                    if ($acChild->nodeType === XML_ELEMENT_NODE && $acChild->localName === 'Choice') {
                        $choice = $acChild;
                        break;
                    }
                }
                if ($choice) {
                    $this->collectBodyNodes($choice, $xpath, $numDefs, $styleNumMap, $listCounters, $imageRelMap, $paragraphs);
                }
            }
        }
    }

    /**
     * Proses satu node <w:p> menjadi baris bersih dengan dukungan auto-numbering Word (<w:numPr> & style)
     * termasuk paragraf kosong bernomor yang mendahului tabel atau gambar.
     */
    private function processParagraphNode(
        \DOMNode $pNode,
        \DOMXPath $xpath,
        array $numDefs,
        array $styleNumMap,
        array &$listCounters,
        array $imageRelMap,
        array &$paragraphs
    ): void {
        $lines = [''];
        $this->collectParagraphLines($pNode, $lines, $imageRelMap);

        // Bersihkan whitespace (termasuk NBSP \u00A0, zero-width & BiDi control chars) dan gabungkan superscript/subscript berurutan
        $cleanLines = [];
        foreach ($lines as $rawLine) {
            $clean = $this->cleanParagraphLine($rawLine);
            if ($clean !== '') {
                $cleanLines[] = $clean;
            }
        }

        // Resolusi penomoran otomatis Word (<w:pPr><w:numPr> atau warisan <w:pStyle>)
        $numInfo = $this->resolveParagraphNumInfo($pNode, $xpath, $styleNumMap);

        if (empty($cleanLines)) {
            // PENTING: Jangan buang paragraf kosong yang punya nomor soal decimal (sering terjadi tepat sebelum Tabel/Gambar di Word!)
            if ($numInfo !== null) {
                $numId = $numInfo['numId'];
                $ilvl = $numInfo['ilvl'];
                $def = $numDefs[$numId][$ilvl] ?? [
                    'fmt'   => $ilvl === 0 ? 'decimal' : 'lowerLetter',
                    'start' => 1,
                ];

                if ($this->isNumericListFmt($def['fmt'])) {
                    $val = $this->advanceListCounter($listCounters, $numDefs, $numId, $ilvl, $def);
                    $paragraphs[] = $val . '.';
                }
            }
            return;
        }

        $prefix = '';
        if ($numInfo !== null) {
            $numId = $numInfo['numId'];
            $ilvl = $numInfo['ilvl'];
            $def = $numDefs[$numId][$ilvl] ?? [
                'fmt'   => $ilvl === 0 ? 'decimal' : 'lowerLetter',
                'start' => 1,
            ];

            $val = $this->advanceListCounter($listCounters, $numDefs, $numId, $ilvl, $def);

            $firstLine = $cleanLines[0];
            $alreadyHasPrefix =
                ($this->isNumericListFmt($def['fmt']) && $this->matchQuestionNumberLine($firstLine) !== null) ||
                ($this->isOptionListFmt($def['fmt']) && $this->matchSingleOptionLine($firstLine) !== null) ||
                (in_array($def['fmt'], ['upperRoman', 'lowerRoman'], true) && preg_match('/^[IVX]+[\.\)]\s+/i', $firstLine));

            if (!$alreadyHasPrefix) {
                $prefix = $this->formatListMarker($def['fmt'], $val);
            }
        }

        if ($prefix !== '') {
            $cleanLines[0] = $prefix . $cleanLines[0];
        }

        foreach ($cleanLines as $cl) {
            $paragraphs[] = $cl;
            // Jika baris Kunci Jawaban atau pemisah bagian [ESSAY]/[PILIHAN GANDA] muncul (termasuk via Shift+Enter),
            // reset counter daftar huruf (opsi A-E / Arab / sub-soal a-b) agar soal berikutnya selalu mulai dari A/a.
            if (
                $this->matchPgKunciLine($cl) !== null ||
                $this->isEssaySectionHeader($cl) ||
                $this->isPgSectionHeader($cl)
            ) {
                foreach ($listCounters as $otherNumId => $lvls) {
                    foreach ($lvls as $otherLvl => $v) {
                        $otherFmt = $numDefs[$otherNumId][$otherLvl]['fmt'] ?? ($otherLvl > 0 ? 'lowerLetter' : 'decimal');
                        if ($this->isOptionListFmt($otherFmt)) {
                            unset($listCounters[$otherNumId][$otherLvl]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Ambil pasangan numId & ilvl dari <w:pPr><w:numPr>, atau fallback dari style paragraf di styles.xml
     */
    private function resolveParagraphNumInfo(\DOMNode $pNode, \DOMXPath $xpath, array $styleNumMap): ?array
    {
        $numPrNode = $xpath->query('./w:pPr/w:numPr', $pNode)->item(0);
        if ($numPrNode) {
            $numIdNode = $xpath->query('./w:numId', $numPrNode)->item(0);
            $ilvlNode = $xpath->query('./w:ilvl', $numPrNode)->item(0);
            $numId = $numIdNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                ?? $numIdNode?->attributes?->getNamedItem('val')?->nodeValue;
            $ilvl = (int) ($ilvlNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                ?? $ilvlNode?->attributes?->getNamedItem('val')?->nodeValue ?? 0);

            if ($numId === '0') {
                return null; // Explicitly disabled numbering on this paragraph
            }
            if ($numId !== null && $numId !== '') {
                return ['numId' => (string) $numId, 'ilvl' => $ilvl];
            }
        }

        if (!empty($styleNumMap)) {
            $pStyleNode = $xpath->query('./w:pPr/w:pStyle', $pNode)->item(0);
            $styleId = $pStyleNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                ?? $pStyleNode?->attributes?->getNamedItem('val')?->nodeValue;
            if ($styleId && isset($styleNumMap[$styleId])) {
                return $styleNumMap[$styleId];
            }
        }

        return null;
    }

    /**
     * Naikkan counter list Word & reset level anak / counter huruf opsi yang terpisah
     */
    private function advanceListCounter(array &$listCounters, array $numDefs, string $numId, int $ilvl, array $def): int
    {
        if (!isset($listCounters[$numId][$ilvl])) {
            $listCounters[$numId][$ilvl] = $def['start'];
        } else {
            $listCounters[$numId][$ilvl]++;
        }

        // Reset level anak pada numId yang sama (misal ilvl=0 maju ke soal berikutnya => opsi ilvl=1 reset ke a)
        foreach (array_keys($listCounters[$numId]) as $lvlKey) {
            if ($lvlKey > $ilvl) {
                unset($listCounters[$numId][$lvlKey]);
            }
        }

        // Jika sebuah item bernomor decimal/Arab-Indic baru muncul, reset semua daftar huruf (opsi A-E / Arab / sub-soal a-b)
        if ($this->isNumericListFmt($def['fmt'])) {
            foreach ($listCounters as $otherNumId => $lvls) {
                foreach ($lvls as $otherLvl => $v) {
                    $otherFmt = $numDefs[$otherNumId][$otherLvl]['fmt'] ?? ($otherLvl > 0 ? 'lowerLetter' : 'decimal');
                    if ($this->isOptionListFmt($otherFmt)) {
                        unset($listCounters[$otherNumId][$otherLvl]);
                    }
                }
            }
        }

        return $listCounters[$numId][$ilvl];
    }

    /**
     * Ekstrak node tabel Word (<w:tbl>) menjadi tabel Markdown (| col1 | col2 |) yang utuh beserta rumus & gambar inline,
     * atau bongkar menjadi baris paragraf bila tabel dipakai guru murni sebagai layout soal/opsi.
     */
    private function extractTableLines(
        \DOMNode $tblNode,
        \DOMXPath $xpath,
        array $numDefs,
        array $styleNumMap,
        array &$listCounters,
        array $imageRelMap
    ): array {
        $rows = [];
        $maxCols = 0;

        foreach ($xpath->query('./w:tr', $tblNode) as $trNode) {
            $rowCells = [];
            foreach ($xpath->query('./w:tc', $trNode) as $tcNode) {
                $cellParts = [];
                foreach ($xpath->query('./w:p[not(ancestor::mc:Fallback)]', $tcNode) as $cellP) {
                    $pLines = [''];
                    $this->collectParagraphLines($cellP, $pLines, $imageRelMap);
                    foreach ($pLines as $rl) {
                        $clean = $this->cleanParagraphLine($rl);
                        if ($clean !== '') {
                            $cellParts[] = $clean;
                        }
                    }
                }
                $rowCells[] = trim(implode(' ', $cellParts));
            }

            // Lewati baris tabel yang seluruh selnya kosong
            $hasContent = false;
            foreach ($rowCells as $c) {
                if ($c !== '') {
                    $hasContent = true;
                    break;
                }
            }
            if ($hasContent) {
                $rows[] = $rowCells;
                $maxCols = max($maxCols, count($rowCells));
            }
        }

        if (empty($rows)) {
            return [];
        }

        // Cek apakah tabel dipakai sebagai layout pembungkus soal/opsi (Latin maupun Arab/Hijaiyah) atau berisi Kunci
        $containsKunci = false;
        $layoutMarkerRows = 0;
        $optionCellsCount = 0;
        $nonEmptyCellsCount = 0;
        $ar = self::ARABIC_OPT_CLASS;

        foreach ($rows as $r) {
            $firstCol = trim($r[0] ?? '');
            $firstColAscii = $this->convertArabicIndicDigits($firstCol);
            $isFirstColMarker = (bool) preg_match('/^(?:(?:no|soal)\.?\s*)?\d{1,3}[\.\)]$|^\(?[A-Ea-e][\.\)]$/i', $firstColAscii)
                || (bool) preg_match('/^(?:[\(\[]\s*' . $ar . '\s*[\)\]]|' . $ar . '\s*[\.\)\:\-\x{2013}\x{2014}])$/u', $firstCol);

            if ($maxCols === 2 && $isFirstColMarker) {
                $layoutMarkerRows++;
            }

            foreach ($r as $cell) {
                $cellTrim = trim((string) $cell);
                if ($cellTrim !== '') {
                    $nonEmptyCellsCount++;
                    if ($this->matchSingleOptionLine($cellTrim) !== null) {
                        $optionCellsCount++;
                    }
                }
                if (
                    preg_match('/\b(?:kunci\s*jawaban|jawaban\s*benar)\s*[:=\-]/i', $cellTrim) ||
                    $this->matchPgKunciLine($cellTrim) !== null
                ) {
                    $containsKunci = true;
                }
            }
        }

        // Tabel multi-kolom yang setiap selnya adalah 1 pilihan jawaban (misal | أ. ... | ب. ... | / | ج. ... | د. ... |)
        if ($optionCellsCount >= 2 && $nonEmptyCellsCount >= 2 && $optionCellsCount >= ceil($nonEmptyCellsCount * 0.6)) {
            $cellLines = [];
            foreach ($rows as $r) {
                foreach ($r as $cell) {
                    $c = trim((string) $cell);
                    if ($c !== '') {
                        $cellLines[] = $c;
                    }
                }
            }
            return $cellLines;
        }

        if ($containsKunci || ($maxCols === 2 && count($rows) >= 2 && $layoutMarkerRows >= ceil(count($rows) * 0.6))) {
            $flatLines = [];
            foreach ($rows as $r) {
                $joined = trim(implode(' ', array_filter($r, fn ($c) => $c !== '')));
                if ($joined !== '') {
                    $flatLines[] = $joined;
                }
            }
            return $flatLines;
        }

        // Tabel data / tabel ilustrasi bergambar -> konversi menjadi tabel Markdown pipa (| ... |)
        $mdLines = [];
        foreach ($rows as $idx => $r) {
            $padded = array_pad($r, $maxCols, '');
            $escapedCells = array_map(fn ($c) => str_replace('|', '\\|', trim((string) $c)), $padded);
            $mdLines[] = '| ' . implode(' | ', $escapedCells) . ' |';

            if ($idx === 0 && count($rows) >= 2) {
                $mdLines[] = '| ' . implode(' | ', array_fill(0, $maxCols, '---')) . ' |';
            }
        }

        return $mdLines;
    }

    /**
     * Kumpulkan teks, rumus matematika (<m:oMath>/<m:oMathPara>), pangkat/indeks (<w:vertAlign>),
     * dan referensi gambar (<a:blip>/<v:imagedata>) dari node <w:p> secara rekursif.
     */
    private function collectParagraphLines(\DOMNode $node, array &$lines, array $imageRelMap = []): void
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $local = $child->localName;
            $ns = (string) $child->namespaceURI;

            // Skip properti paragraf, teks terhapus (track changes), fallback duplikat, dan nested paragraf (diproses tersendiri)
            if (in_array($local, ['pPr', 'rPr', 'del', 'Fallback', 'p'], true)) {
                continue;
            }

            // 1. Rumus Matematika Microsoft Word (OMML: <m:oMathPara> atau <m:oMath>)
            if ($local === 'oMathPara' || $local === 'oMath') {
                $latex = trim($this->convertOmmlNode($child));
                if ($latex !== '') {
                    $needsDisplayStyle = (bool) preg_match('/\\\\(?:frac|dfrac|sum|int|prod|lim|begin\{matrix\}|begin\{aligned\})/', $latex);
                    $wrapped = $needsDisplayStyle ? ('$\displaystyle ' . $latex . '$') : ('$' . $latex . '$');
                    $current =& $lines[count($lines) - 1];
                    if ($current !== '' && !preg_match('/[\s(\[\{]$/', $current)) {
                        $current .= ' ';
                    }
                    $current .= $wrapped;
                }
                continue;
            }

            // 2. Gambar modern (<w:drawing> -> <a:blip r:embed="rIdX"/>) atau legacy VML (<w:pict> -> <v:imagedata r:id="rIdX"/>)
            if ($local === 'drawing' || $local === 'pict') {
                $rIds = $this->extractImageRidsFromNode($child);
                foreach ($rIds as $rId) {
                    if (empty($imageRelMap) || isset($imageRelMap[$rId])) {
                        $current =& $lines[count($lines) - 1];
                        if ($current !== '' && !str_ends_with($current, ' ')) {
                            $current .= ' ';
                        }
                        $current .= "[[DOCX_IMG:{$rId}]]";
                    }
                }
                continue;
            }

            // 3. Run teks Word biasa (<w:r>) — periksa apakah memakai Superscript / Subscript (<w:vertAlign>)
            if ($local === 'r' && ($ns === self::NS_W || $ns === '')) {
                $vertAlign = $this->detectRunVertAlign($child);
                if ($vertAlign !== null) {
                    $runLines = [''];
                    $this->collectParagraphLines($child, $runLines, $imageRelMap);
                    $runText = trim(implode(' ', $runLines));
                    if ($runText !== '' && !str_contains($runText, '[[DOCX_IMG:') && !str_contains($runText, '$')) {
                        $escaped = $this->escapeMathText($runText);
                        $script = $vertAlign === 'superscript' ? ('$^{' . $escaped . '}$') : ('$_{' . $escaped . '}$');
                        $lines[count($lines) - 1] .= $script;
                        continue;
                    }
                }
                $this->collectParagraphLines($child, $lines, $imageRelMap);
                continue;
            }

            if ($local === 't') {
                $lines[count($lines) - 1] .= $child->textContent;
            } elseif ($local === 'tab') {
                $lines[count($lines) - 1] .= '  ';
            } elseif ($local === 'br' || $local === 'cr') {
                $lines[] = '';
            } else {
                $this->collectParagraphLines($child, $lines, $imageRelMap);
            }
        }
    }

    /**
     * Deteksi <w:rPr><w:vertAlign w:val="superscript|subscript"/> pada sebuah <w:r>
     */
    private function detectRunVertAlign(\DOMNode $rNode): ?string
    {
        foreach ($rNode->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE || $child->localName !== 'rPr') {
                continue;
            }
            foreach ($child->childNodes as $prop) {
                if ($prop->nodeType !== XML_ELEMENT_NODE || $prop->localName !== 'vertAlign') {
                    continue;
                }
                $val = $prop->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                    ?? $prop->attributes?->getNamedItem('val')?->nodeValue;
                if ($val === 'superscript' || $val === 'subscript') {
                    return $val;
                }
            }
        }
        return null;
    }

    /**
     * Gabungkan token superscript/subscript berturutan yang terpecah menjadi beberapa <w:r> oleh Word
     * (contoh: "$^{2}$" + "$^{x}$" -> "$^{2x}$")
     */
    private function mergeAdjacentScripts(string $text): string
    {
        $text = preg_replace('/\$\^\{([^}]+)\}\$\s*\$\^\{([^}]+)\}\$/', '$^{$1$2}$', $text) ?? $text;
        $text = preg_replace('/\$_\{([^}]+)\}\$\s*\$_\{([^}]+)\}\$/', '$_{$1$2}$', $text) ?? $text;

        return $text;
    }

    /**
     * Ekstrak seluruh rId gambar dari subtree <w:drawing> atau <w:pict>
     * (mempertahankan kemunculan berulang di dalam grup gambar dan mengabaikan mc:Fallback)
     */
    private function extractImageRidsFromNode(\DOMNode $node): array
    {
        $rIds = [];
        $stack = [$node];

        while (!empty($stack)) {
            $curr = array_pop($stack);
            if ($curr->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $local = $curr->localName;
            if ($local === 'Fallback') {
                continue;
            }

            if ($local === 'blip') {
                $rid = $curr->attributes?->getNamedItemNS(self::NS_R, 'embed')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('r:embed')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('embed')?->nodeValue
                    ?? $curr->attributes?->getNamedItemNS(self::NS_R, 'link')?->nodeValue;
                if ($rid) {
                    $rIds[] = $rid;
                }
            } elseif ($local === 'imagedata') {
                $rid = $curr->attributes?->getNamedItemNS(self::NS_R, 'id')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('r:id')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('id')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('o:relid')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('relid')?->nodeValue;
                if ($rid) {
                    $rIds[] = $rid;
                }
            }

            if ($curr->hasChildNodes()) {
                for ($i = $curr->childNodes->length - 1; $i >= 0; $i--) {
                    $stack[] = $curr->childNodes->item($i);
                }
            }
        }

        return $rIds;
    }

    // =========================================================================
    // KONVERTER RUMUS WORD EQUATION (OMML -> LaTeX)
    // =========================================================================

    /**
     * Konversi rekursif node Office Math Markup Language (<m:oMath>, <m:f>, <m:rad>, <m:sSup>, dll.) ke LaTeX
     */
    private function convertOmmlNode(\DOMNode $node): string
    {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $local = $node->localName;

        // Skip node properti OMML
        if (str_ends_with($local, 'Pr') || $local === 'rPr' || $local === 'pPr') {
            return '';
        }

        switch ($local) {
            case 'oMathPara':
                $parts = [];
                foreach ($node->childNodes as $ch) {
                    if ($ch->nodeType === XML_ELEMENT_NODE && $ch->localName === 'oMath') {
                        $val = trim($this->convertOmmlNode($ch));
                        if ($val !== '') {
                            $parts[] = $val;
                        }
                    }
                }
                return implode(' \\\\ ', $parts);

            case 'oMath':
            case 'e':
            case 'num':
            case 'den':
            case 'deg':
            case 'sup':
            case 'sub':
            case 'lim':
            case 'fName':
            case 'box':
            case 'borderBox':
            case 'phant':
                return $this->convertOmmlChildren($node);

            case 't':
                return $this->escapeMathText($node->textContent);

            case 'r':
                return $this->convertOmmlChildren($node);

            // Pecahan <m:f>
            case 'f':
                $fType = $this->getOmmlPrVal($node, 'fPr', 'type');
                $num = $this->convertOmmlChild($node, 'num');
                $den = $this->convertOmmlChild($node, 'den');
                if ($fType === 'noBar') {
                    return '\binom{' . $num . '}{' . $den . '}';
                }
                return '\frac{' . $num . '}{' . $den . '}';

            // Akar <m:rad>
            case 'rad':
                $deg = trim($this->convertOmmlChild($node, 'deg'));
                $degHide = $this->getOmmlPrVal($node, 'radPr', 'degHide');
                $base = $this->convertOmmlChild($node, 'e');
                if ($deg !== '' && $degHide !== '1' && $degHide !== 'on') {
                    return '\sqrt[' . $deg . ']{' . $base . '}';
                }
                return '\sqrt{' . $base . '}';

            // Pangkat <m:sSup>
            case 'sSup':
                $base = $this->convertOmmlChild($node, 'e');
                $sup = $this->convertOmmlChild($node, 'sup');
                return $this->wrapMathAtom($base) . '^{' . $sup . '}';

            // Indeks <m:sSub>
            case 'sSub':
                $base = $this->convertOmmlChild($node, 'e');
                $sub = $this->convertOmmlChild($node, 'sub');
                return $this->wrapMathAtom($base) . '_{' . $sub . '}';

            // Indeks + Pangkat sekaligus <m:sSubSup>
            case 'sSubSup':
                $base = $this->convertOmmlChild($node, 'e');
                $sub = $this->convertOmmlChild($node, 'sub');
                $sup = $this->convertOmmlChild($node, 'sup');
                return $this->wrapMathAtom($base) . '_{' . $sub . '}^{' . $sup . '}';

            // Pre-script <m:sPre> (mis. kombinasi/isotop)
            case 'sPre':
                $base = $this->convertOmmlChild($node, 'e');
                $sub = $this->convertOmmlChild($node, 'sub');
                $sup = $this->convertOmmlChild($node, 'sup');
                $pre = '{}';
                if ($sub !== '') {
                    $pre .= '_{' . $sub . '}';
                }
                if ($sup !== '') {
                    $pre .= '^{' . $sup . '}';
                }
                return $pre . $this->wrapMathAtom($base);

            // Delimiter / Kurung / Nilai Mutlak / Himpunan <m:d>
            case 'd':
                $begChr = $this->getOmmlPrVal($node, 'dPr', 'begChr');
                $endChr = $this->getOmmlPrVal($node, 'dPr', 'endChr');
                $sepChr = $this->getOmmlPrVal($node, 'dPr', 'sepChr');

                $beg = $begChr === null ? '(' : $begChr;
                $end = $endChr === null ? ')' : $endChr;
                $sep = $sepChr === null ? ',' : $sepChr;

                $elems = [];
                foreach ($node->childNodes as $ch) {
                    if ($ch->nodeType === XML_ELEMENT_NODE && $ch->localName === 'e') {
                        $elems[] = $this->convertOmmlNode($ch);
                    }
                }
                $inner = implode(' ' . $this->escapeMathText($sep) . ' ', $elems);

                $leftDelim = $this->formatLatexDelimiter($beg, true);
                $rightDelim = $this->formatLatexDelimiter($end, false);

                return '\left' . $leftDelim . ' ' . $inner . ' \right' . $rightDelim;

            // Operator N-ary: Integral, Sigma, Produk <m:nary>
            case 'nary':
                $chr = $this->getOmmlPrVal($node, 'naryPr', 'chr') ?: '∫';
                $op = match ($chr) {
                    '∑' => '\sum',
                    '∏' => '\prod',
                    '⋃' => '\bigcup',
                    '⋂' => '\bigcap',
                    '∬' => '\iint',
                    '∭' => '\iiint',
                    '∮' => '\oint',
                    default => '\int',
                };
                $sub = trim($this->convertOmmlChild($node, 'sub'));
                $sup = trim($this->convertOmmlChild($node, 'sup'));
                $body = trim($this->convertOmmlChild($node, 'e'));
                $res = $op;
                if ($sub !== '') {
                    $res .= '_{' . $sub . '}';
                }
                if ($sup !== '') {
                    $res .= '^{' . $sup . '}';
                }
                return $res . ($body !== '' ? ' ' . $body : '');

            // Fungsi <m:func> (sin, cos, tan, log, ln, lim)
            case 'func':
                $fName = trim($this->convertOmmlChild($node, 'fName'));
                $arg = trim($this->convertOmmlChild($node, 'e'));
                $known = ['sin', 'cos', 'tan', 'cot', 'sec', 'csc', 'arcsin', 'arccos', 'arctan', 'sinh', 'cosh', 'tanh', 'log', 'ln', 'lim', 'max', 'min', 'det', 'gcd'];
                $cleanName = strtolower(trim($fName));
                if (in_array($cleanName, $known, true)) {
                    $fLatex = '\\' . $cleanName;
                } elseif (str_starts_with($fName, '\\')) {
                    $fLatex = $fName;
                } else {
                    $fLatex = '\operatorname{' . $fName . '}';
                }
                return $fLatex . ($arg !== '' ? ' ' . $arg : '');

            // Limit bawah <m:limLow> (mis. lim_{x -> 0})
            case 'limLow':
                $base = trim($this->convertOmmlChild($node, 'e'));
                $lim = trim($this->convertOmmlChild($node, 'lim'));
                if (strtolower($base) === 'lim') {
                    return '\lim_{' . $lim . '}';
                }
                return '\underset{' . $lim . '}{' . $base . '}';

            // Limit atas <m:limUpp>
            case 'limUpp':
                $base = trim($this->convertOmmlChild($node, 'e'));
                $lim = trim($this->convertOmmlChild($node, 'lim'));
                return '\overset{' . $lim . '}{' . $base . '}';

            // Matriks <m:m>
            case 'm':
                $rows = [];
                foreach ($node->childNodes as $ch) {
                    if ($ch->nodeType === XML_ELEMENT_NODE && $ch->localName === 'mr') {
                        $cells = [];
                        foreach ($ch->childNodes as $cell) {
                            if ($cell->nodeType === XML_ELEMENT_NODE && $cell->localName === 'e') {
                                $cells[] = trim($this->convertOmmlNode($cell));
                            }
                        }
                        if (!empty($cells)) {
                            $rows[] = implode(' & ', $cells);
                        }
                    }
                }
                return '\begin{matrix} ' . implode(' \\\\ ', $rows) . ' \end{matrix}';

            // Sistem persamaan multi-baris <m:eqArr>
            case 'eqArr':
                $eqRows = [];
                foreach ($node->childNodes as $ch) {
                    if ($ch->nodeType === XML_ELEMENT_NODE && $ch->localName === 'e') {
                        $val = trim($this->convertOmmlNode($ch));
                        if ($val !== '') {
                            $eqRows[] = $val;
                        }
                    }
                }
                return '\begin{aligned} ' . implode(' \\\\ ', $eqRows) . ' \end{aligned}';

            // Aksen <m:acc> (vektor, bar, hat, tilde)
            case 'acc':
                $chr = $this->getOmmlPrVal($node, 'accPr', 'chr') ?: "\u{0302}";
                $base = trim($this->convertOmmlChild($node, 'e'));
                $cmd = match ($chr) {
                    "\u{20D7}", '→', '⃗' => '\vec',
                    "\u{0304}", '¯', '‾' => '\bar',
                    "\u{0303}", '~' => '\tilde',
                    "\u{0307}", '˙' => '\dot',
                    "\u{0308}" => '\ddot',
                    default => '\hat',
                };
                return $cmd . '{' . $base . '}';

            // Garis atas / bawah <m:bar> (ruas garis AB, komplemen)
            case 'bar':
                $pos = $this->getOmmlPrVal($node, 'barPr', 'pos') ?: 'top';
                $base = trim($this->convertOmmlChild($node, 'e'));
                return ($pos === 'bot' ? '\underline' : '\overline') . '{' . $base . '}';

            // Group character <m:groupChr> (kurung kurawal atas/bawah)
            case 'groupChr':
                $pos = $this->getOmmlPrVal($node, 'groupChrPr', 'pos') ?: 'bot';
                $base = trim($this->convertOmmlChild($node, 'e'));
                return ($pos === 'top' ? '\overbrace' : '\underbrace') . '{' . $base . '}';

            default:
                return $this->convertOmmlChildren($node);
        }
    }

    private function convertOmmlChildren(\DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                $out .= $this->convertOmmlNode($child);
            }
        }
        return $out;
    }

    private function convertOmmlChild(\DOMNode $node, string $localName): string
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->localName === $localName) {
                return $this->convertOmmlNode($child);
            }
        }
        return '';
    }

    private function getOmmlPrVal(\DOMNode $node, string $prLocalName, string $propLocalName): ?string
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE || $child->localName !== $prLocalName) {
                continue;
            }
            foreach ($child->childNodes as $prop) {
                if ($prop->nodeType !== XML_ELEMENT_NODE || $prop->localName !== $propLocalName) {
                    continue;
                }
                $val = $prop->attributes?->getNamedItemNS(self::NS_M, 'val')?->nodeValue
                    ?? $prop->attributes?->getNamedItem('val')?->nodeValue;
                if ($val !== null) {
                    return $val;
                }
            }
        }
        return null;
    }

    private function wrapMathAtom(string $expr): string
    {
        $trimmed = trim($expr);
        if ($trimmed === '') {
            return '{}';
        }
        if (mb_strlen($trimmed, 'UTF-8') === 1 && !str_starts_with($trimmed, '\\')) {
            return $trimmed;
        }
        return '{' . $trimmed . '}';
    }

    private function formatLatexDelimiter(string $chr, bool $isLeft): string
    {
        return match (trim($chr)) {
            '' => '.',
            '{' => '\{',
            '}' => '\}',
            '(' => '(',
            ')' => ')',
            '[' => '[',
            ']' => ']',
            '|' => '|',
            '‖' => '\|',
            '⟨', '<' => '\langle',
            '⟩', '>' => '\rangle',
            '⌊' => '\lfloor',
            '⌋' => '\rfloor',
            '⌈' => '\lceil',
            '⌉' => '\rceil',
            default => $isLeft ? '(' : ')',
        };
    }

    /**
     * Petakan simbol Unicode matematika dalam OMML/superscript menjadi perintah LaTeX yang bersih untuk KaTeX
     */
    private function escapeMathText(string $text): string
    {
        $symbolMap = [
            '×' => ' \times ',
            '÷' => ' \div ',
            '±' => ' \pm ',
            '∓' => ' \mp ',
            '≤' => ' \le ',
            '≥' => ' \ge ',
            '≠' => ' \ne ',
            '≈' => ' \approx ',
            '≡' => ' \equiv ',
            '∞' => ' \infty ',
            '°' => '^{\circ}',
            '∠' => ' \angle ',
            '⊥' => ' \perp ',
            '∥' => ' \parallel ',
            '△' => ' \triangle ',
            'Δ' => ' \Delta ',
            'π' => ' \pi ',
            'α' => ' \alpha ',
            'β' => ' \beta ',
            'γ' => ' \gamma ',
            'θ' => ' \theta ',
            'λ' => ' \lambda ',
            'μ' => ' \mu ',
            'σ' => ' \sigma ',
            'ω' => ' \omega ',
            'Ω' => ' \Omega ',
            '→' => ' \to ',
            '←' => ' \leftarrow ',
            '⇒' => ' \Rightarrow ',
            '⇔' => ' \Leftrightarrow ',
            '∈' => ' \in ',
            '∉' => ' \notin ',
            '⊂' => ' \subset ',
            '⊆' => ' \subseteq ',
            '∪' => ' \cup ',
            '∩' => ' \cap ',
            '∅' => ' \emptyset ',
            '∀' => ' \forall ',
            '∃' => ' \exists ',
            '·' => ' \cdot ',
            '∙' => ' \cdot ',
            '⋅' => ' \cdot ',
            '−' => '-',
            '–' => '-',
            '%' => '\%',
            '#' => '\#',
            '&' => '\&',
            '²' => '^{2}',
            '³' => '^{3}',
        ];

        return strtr($text, $symbolMap);
    }

    // =========================================================================
    // PENGELOMPOKAN PARAGRAF -> BUTIR SOAL PG & ESSAY
    // =========================================================================

    /**
     * Kelompokkan baris paragraf & tabel menjadi struktur soal Pilihan Ganda (PG) dan Essay/Uraian
     * dengan urutan asli dokumen terjaga (anti-timpa saat numbering Word restart, aman untuk tabel & gambar pra-soal).
     */
    private function parseParagraphsToQuestions(array $paragraphs): array
    {
        $soalsPg = [];
        $soalsEssay = [];
        $currentSoal = null;
        $currentMode = 'pg'; // 'pg' atau 'essay'
        $inPedoman = false;
        $maxOpsiCount = 4;

        $isSoalEmpty = function (array $s): bool {
            if (trim((string) ($s['pertanyaan'] ?? '')) !== '') {
                return false;
            }
            foreach (($s['opsi'] ?? []) as $optVal) {
                if (trim((string) $optVal) !== '') {
                    return false;
                }
            }
            return true;
        };

        $flushCurrent = function () use (&$currentSoal, &$soalsPg, &$soalsEssay, $isSoalEmpty) {
            if ($currentSoal === null) {
                return;
            }
            if (!$isSoalEmpty($currentSoal)) {
                $finalized = $this->finalizeSoal($currentSoal);
                if ($finalized['tipe_soal'] === 'essay') {
                    $soalsEssay[] = $finalized;
                } else {
                    $soalsPg[] = $finalized;
                }
            }
            $currentSoal = null;
        };

        $makeNewSoal = function (string $mode, int $nomor, string $teks = '', bool $autoOpened = false): array {
            return [
                'tipe_soal'           => $mode,
                'nomor'               => $nomor,
                'pertanyaan'          => $teks,
                'opsi'                => [],
                'kunci'               => $mode === 'pg' ? 'A' : null,
                'has_kunci'           => false,
                'skor_maks'           => null,
                'pedoman_jawaban'     => null,
                'timer_detik'         => null,
                '_auto_opened'        => $autoOpened,
                '_uses_hijaiyah_order'=> false,
            ];
        };

        foreach ($paragraphs as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // 0. Deteksi penanda bagian [ESSAY] / BAGIAN B. ESSAY / SOAL URAIAN
            if ($this->isEssaySectionHeader($line)) {
                $flushCurrent();
                $currentMode = 'essay';
                $inPedoman = false;
                continue;
            }

            // 0b. Deteksi penanda bagian [PILIHAN GANDA] / BAGIAN A. PILIHAN GANDA
            if ($this->isPgSectionHeader($line)) {
                $flushCurrent();
                $currentMode = 'pg';
                $inPedoman = false;
                continue;
            }

            // 1. Cek baris TIMER per soal (misal: "Timer: 180", "Timer: 3 menit", "Waktu: 120 detik")
            if ($currentSoal !== null && preg_match('/^(?:timer|waktu)\s*[:=\-]\s*(\d+)\s*(menit|mnt|m|detik|dtk|s)?\b/i', $line, $tm)) {
                $val = (int) $tm[1];
                $unit = strtolower($tm[2] ?? 'detik');
                if (in_array($unit, ['menit', 'mnt', 'm'], true)) {
                    $val *= 60;
                }
                if ($val >= 5 && $val <= 3600) {
                    $currentSoal['timer_detik'] = $val;
                }
                continue;
            }

            // 1b. Cek baris SKOR MAKS khusus essay (misal: "Skor: 20", "Skor Maks: 25", "Poin: 10")
            if ($currentSoal !== null && $currentMode === 'essay' && preg_match('/^(?:skor(?:\s*maks(?:imal)?)?|poin|bobot)\s*[:=\-]\s*(\d+(?:[\.,]\d+)?)/i', $line, $sm)) {
                $currentSoal['skor_maks'] = (float) str_replace(',', '.', $sm[1]);
                continue;
            }

            // 2. Cek baris KUNCI JAWABAN / PEDOMAN (mendukung kunci Latin A-E maupun huruf Arab/Hijaiyah أ ب ج د هـ)
            if ($currentMode === 'pg') {
                $kunciLetter = $this->matchPgKunciLine(
                    $line,
                    (bool) ($currentSoal['_uses_hijaiyah_order'] ?? false),
                    $currentSoal['opsi'] ?? []
                );
                if ($kunciLetter !== null) {
                    if ($currentSoal !== null) {
                        $currentSoal['kunci'] = $kunciLetter;
                        $currentSoal['has_kunci'] = true;
                        $currentSoal['_auto_opened'] = false;
                    }
                    continue;
                }
            } else {
                // Mode essay: Kunci / Pedoman / Jawaban / Rubrik bisa berupa kalimat panjang
                if (preg_match('/^(pedoman(?:\s*jawaban)?|kunci(?:\s*jawaban)?|jawaban|rubrik)\s*[:=\-]\s*(.*)$/i', $line, $pm)) {
                    if ($currentSoal !== null) {
                        $currentSoal['pedoman_jawaban'] = trim($pm[2]);
                        $inPedoman = true;
                    }
                    continue;
                }
            }

            // 3. Cek baris nomor soal baru (misal: "1.", "1)", "No. 1.", "Soal 1.", "13.") — aman dari rasio/aritmatika matematika
            $qMatch = $this->matchQuestionNumberLine($line);
            if ($qMatch !== null) {
                $nomor = $qMatch['nomor'];
                $teks = $qMatch['teks'];

                // Kasus khusus PG: tabel/gambar pengantar berada tepat di atas nomor soal (mis. tabel tanpa nomor lalu "13. Banyak pensil...")
                if (
                    $currentMode === 'pg' &&
                    $currentSoal !== null &&
                    !empty($currentSoal['_auto_opened']) &&
                    empty($currentSoal['opsi']) &&
                    empty($currentSoal['has_kunci']) &&
                    $this->isMediaOrTableOnlyContent($currentSoal['pertanyaan'])
                ) {
                    $currentSoal['nomor'] = $nomor;
                    if ($teks !== '') {
                        $currentSoal['pertanyaan'] .= ($currentSoal['pertanyaan'] !== '' ? "\n" : '') . $teks;
                    }
                    $currentSoal['_auto_opened'] = false;
                    continue;
                }

                // Kasus khusus Essay: jika gambar pengantar soal baru ditaruh tanpa nomor tepat setelah sub-poin a./b. soal sebelumnya
                $carriedLeadingImages = [];
                if ($currentMode === 'essay' && $currentSoal !== null) {
                    $carriedLeadingImages = $this->detachTrailingLeadingImagesForNextEssay($currentSoal, $inPedoman);
                }

                $flushCurrent();
                $inPedoman = false;

                $initialPertanyaan = implode("\n", array_filter(array_merge($carriedLeadingImages, [$teks]), fn ($v) => $v !== ''));
                $currentSoal = $makeNewSoal($currentMode, $nomor, $initialPertanyaan, false);
                continue;
            }

            // 3b. Pengaman PG: setelah baris "Kunci Jawaban : X" muncul, konten baru (tabel/gambar/teks soal) PASTI memulai soal baru
            // meskipun nomor soal di Word hilang atau berada di bawah tabel!
            if ($currentMode === 'pg' && $currentSoal !== null && !empty($currentSoal['has_kunci'])) {
                $flushCurrent();
                $nextAutoNo = count($soalsPg) + 1;
                $currentSoal = $makeNewSoal('pg', $nextAutoNo, '', true);
            }

            // 3c. Pengaman tambahan PG: jika soal sudah punya >= 2 opsi (mis. tanpa baris Kunci) lalu tiba-tiba muncul baris tabel baru
            if ($currentMode === 'pg' && $currentSoal !== null && count($currentSoal['opsi']) >= 2 && $this->isMarkdownTableLine($line)) {
                $flushCurrent();
                $nextAutoNo = count($soalsPg) + 1;
                $currentSoal = $makeNewSoal('pg', $nextAutoNo, '', true);
            }

            // Jika belum ada nomor soal, lewati (kop soal / petunjuk awal)
            if ($currentSoal === null) {
                continue;
            }

            // Mode Essay: lanjutan teks pertanyaan atau lanjutan pedoman jawaban
            if ($currentMode === 'essay') {
                if ($inPedoman && !$this->isImageOnlyLine($line) && !$this->isMarkdownTableLine($line)) {
                    $currentSoal['pedoman_jawaban'] = trim(($currentSoal['pedoman_jawaban'] ?? '') . "\n" . $line);
                } else {
                    if ($inPedoman) {
                        // Gambar atau tabel setelah Pedoman menandai pra-konten soal berikutnya
                        $inPedoman = false;
                    }
                    $currentSoal['pertanyaan'] .= ($currentSoal['pertanyaan'] !== '' ? "\n" : '') . $line;
                }
                continue;
            }

            // Mode PG: baris tabel selalu masuk ke pertanyaan (jangan pernah dipecah sebagai opsi inline / opsi tunggal)
            if ($this->isMarkdownTableLine($line)) {
                $currentSoal['pertanyaan'] .= ($currentSoal['pertanyaan'] !== '' ? "\n" : '') . $line;
                continue;
            }

            // Mode PG: cek opsi ganda dalam satu baris (Latin maupun Arab/Hijaiyah, mis. "أ. ... ب. ... ج. ... د. ..." atau 2 opsi/baris)
            $multiOptions = $this->extractInlineOptions(
                $line,
                $currentSoal['opsi'],
                (bool) ($currentSoal['_uses_hijaiyah_order'] ?? false)
            );
            if (!empty($multiOptions['options'])) {
                if (!empty($multiOptions['uses_hijaiyah_order'])) {
                    $currentSoal['_uses_hijaiyah_order'] = true;
                }
                foreach ($multiOptions['options'] as $opt => $optText) {
                    $currentSoal['opsi'][$opt] = $optText;
                }
                continue;
            }

            // Mode PG: cek baris opsi tunggal (Latin A-E maupun Arab/Hijaiyah أ. ب. ج. د. هـ. / (أ) / ت. ث.)
            $singleOpt = $this->matchSingleOptionLine(
                $line,
                $currentSoal['opsi'],
                (bool) ($currentSoal['_uses_hijaiyah_order'] ?? false)
            );
            if ($singleOpt !== null) {
                if ($singleOpt['is_hijaiyah_order']) {
                    $currentSoal['_uses_hijaiyah_order'] = true;
                }
                $currentSoal['opsi'][$singleOpt['letter']] = $singleOpt['teks'];
                continue;
            }

            // Mode PG: lanjutan teks pertanyaan atau opsi terakhir (termasuk baris yang hanya berisi gambar [[DOCX_IMG:...]])
            if (empty($currentSoal['opsi'])) {
                $currentSoal['pertanyaan'] .= ($currentSoal['pertanyaan'] !== '' ? "\n" : '') . $line;
            } else {
                end($currentSoal['opsi']);
                $lastOpt = key($currentSoal['opsi']);
                if ($lastOpt) {
                    $sep = $currentSoal['opsi'][$lastOpt] === '' ? '' : ' ';
                    $currentSoal['opsi'][$lastOpt] .= $sep . $line;
                }
            }
        }

        // Simpan soal terakhir
        $flushCurrent();

        // Hitung estimasi jumlah opsi (4 atau 5) dari soal PG
        foreach ($soalsPg as $s) {
            if (!empty($s['opsi_e']) || !empty($s['gambar_opsi_e'])) {
                $maxOpsiCount = 5;
                break;
            }
        }

        // Normalisasi nomor PG menjadi 1..N sesuai urutan dokumen asli (tanpa ksort yang bisa mengacak/menimpa)
        $pgList = [];
        $pgSeq = 1;
        foreach ($soalsPg as $pg) {
            $pg['nomor'] = $pgSeq++;
            $pgList[] = $pg;
        }

        // Normalisasi nomor essay menjadi 1..N sesuai urutan dokumen asli
        $normalizedEssay = [];
        $essaySeq = 1;
        foreach ($soalsEssay as $es) {
            $es['nomor'] = $essaySeq++;
            $normalizedEssay[] = $es;
        }

        return [
            'soals'            => $pgList,
            'soals_pg'         => $pgList,
            'soals_essay'      => $normalizedEssay,
            'total_soal'       => count($pgList),
            'total_soal_pg'    => count($pgList),
            'total_soal_essay' => count($normalizedEssay),
            'jumlah_opsi'      => $maxOpsiCount,
        ];
    }

    /**
     * Deteksi apakah baris diawali nomor soal (1., 2), ١., No. 3, Soal 4:, 13.)
     * sambil menghindari false positive dari ekspresi matematika (2:3, 1:50, 18-(-11), 3.676).
     *
     * @return array{nomor: int, teks: string}|null
     */
    private function matchQuestionNumberLine(string $line): ?array
    {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '$') || str_starts_with($line, '|')) {
            return null;
        }

        // Normalisasi hanya digit Arab-Indic di awal baris agar teks soal Arab di dalamnya tetap asli
        $lineNormalizedLead = preg_replace_callback(
            '/^((?:(?:no|soal)\.?\s*)?)([٠-٩۰-۹]{1,3})/iu',
            fn ($m) => $m[1] . $this->convertArabicIndicDigits($m[2]),
            $line
        ) ?? $line;

        // Format eksplisit: "No. 1.", "No 1:", "Soal 1 - ..."
        if (preg_match('/^(?:no|soal)\.?\s*(\d{1,3})\s*([\.\)\:\-])?\s*(.*)$/iu', $lineNormalizedLead, $m)) {
            $nomor = (int) $m[1];
            if ($nomor >= 1 && $nomor <= 200) {
                return ['nomor' => $nomor, 'teks' => trim($m[3] ?? '')];
            }
            return null;
        }

        // Format standar angka + titik atau tutup kurung: "1.", "1. Teks", "1) Teks", "١. مَنْ...", "4. (-100) + 50 =", "13."
        if (preg_match('/^(\d{1,3})([\.\)])(?:\s+(.*)|$|(?=\D)(.*))$/iu', $lineNormalizedLead, $m)) {
            $nomor = (int) $m[1];
            $teks = trim(($m[3] ?? '') !== '' ? $m[3] : ($m[4] ?? ''));
            if ($nomor >= 1 && $nomor <= 200) {
                return ['nomor' => $nomor, 'teks' => $teks];
            }
            return null;
        }

        // Format angka + ":" atau "-" hanya diterima bila diikuti spasi + teks kalimat huruf (Latin/Arab, bukan rasio 1:50 / operasi 18 - (-11))
        if (preg_match('/^(\d{1,3})([\:\-\x{2013}\x{2014}])\s+([\p{L}][\p{L}\x{064B}-\x{065F}].*)$/u', $lineNormalizedLead, $m)) {
            $nomor = (int) $m[1];
            if ($nomor >= 1 && $nomor <= 200) {
                return ['nomor' => $nomor, 'teks' => trim($m[3])];
            }
        }

        return null;
    }

    private function isMarkdownTableLine(string $line): bool
    {
        $t = trim($line);
        return strlen($t) >= 3 && str_starts_with($t, '|') && str_ends_with($t, '|');
    }

    private function isImageOnlyLine(string $line): bool
    {
        $t = trim($line);
        if (!str_contains($t, '[[DOCX_IMG:')) {
            return false;
        }
        $withoutTokens = trim((string) preg_replace(self::IMAGE_TOKEN_REGEX, '', $t));
        return $withoutTokens === '';
    }

    private function isMediaOrTableOnlyContent(string $text): bool
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn ($l) => $l !== ''));
        if (empty($lines)) {
            return true;
        }
        foreach ($lines as $l) {
            if (!$this->isMarkdownTableLine($l) && !$this->isImageOnlyLine($l)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Pada mode Essay, apabila guru menempel gambar pengantar soal baru pada paragraf tanpa nomor tepat setelah
     * sub-poin berhuruf (a., b., ...) milik soal sebelumnya, pindahkan gambar tersebut ke soal Essay baru.
     */
    private function detachTrailingLeadingImagesForNextEssay(array &$prevEssay, bool $wasInPedoman): array
    {
        $lines = explode("\n", trim((string) ($prevEssay['pertanyaan'] ?? '')));
        if (count($lines) < 2) {
            return [];
        }

        $trailingImages = [];
        while (!empty($lines) && $this->isImageOnlyLine(end($lines))) {
            array_unshift($trailingImages, array_pop($lines));
        }

        if (empty($trailingImages) || empty($lines)) {
            return [];
        }

        $lastNonImgLine = trim((string) end($lines));
        $endsWithSubPoint = (bool) preg_match('/^\(?[a-e][\.\)]\s+/i', $lastNonImgLine);
        $prevTextLower = strtolower(implode(' ', $lines));
        $mentionsVisual = (bool) preg_match('/\b(gambar|ilustrasi|foto|peta|denah|grafik|diagram|tabel|bangun)\b/i', $prevTextLower);

        if ($wasInPedoman || ($endsWithSubPoint && !$mentionsVisual)) {
            $prevEssay['pertanyaan'] = implode("\n", $lines);
            return $trailingImages;
        }

        return [];
    }

    /**
     * Deteksi baris penanda dimulainya bagian Soal Essay / Uraian
     */
    private function isEssaySectionHeader(string $line): bool
    {
        if (mb_strlen($line) > 80 || str_contains($line, '$') || str_contains($line, '[[DOCX_IMG:')) {
            return false;
        }

        if (preg_match('/^\[?\s*(?:bagian\s*(?:b|ii|2)\s*[:.\-]?\s*)?(?:soal\s+)?(?:essay|esai|uraian)(?:\s*\/\s*(?:essay|esai|uraian))?\s*\]?(?:\s*[:.\-].*)?$/i', $line)) {
            return true;
        }

        if (preg_match('/^(?:B|II)[\.\)]\s*(?:soal\s+)?(?:essay|esai|uraian)\b/i', $line)) {
            return true;
        }

        return false;
    }

    /**
     * Deteksi baris penanda dimulainya bagian Soal Pilihan Ganda
     */
    private function isPgSectionHeader(string $line): bool
    {
        if (mb_strlen($line) > 80 || str_contains($line, '$') || str_contains($line, '[[DOCX_IMG:')) {
            return false;
        }

        if (preg_match('/^\[?\s*(?:bagian\s*(?:a|i|1)\s*[:.\-]?\s*)?(?:soal\s+)?(?:pilihan\s+ganda|pg)\s*\]?(?:\s*[:.\-].*)?$/i', $line)) {
            return true;
        }

        if (preg_match('/^(?:A|I)[\.\)]\s*(?:soal\s+)?(?:pilihan\s+ganda|pg)\b/i', $line)) {
            return true;
        }

        return false;
    }

    /**
     * Ekstrak beberapa opsi pilihan jika berada dalam 1 baris (Latin maupun Arab/Hijaiyah, 2 opsi/baris maupun 4-5 opsi/baris)
     * aman terhadap rumus LaTeX $...$ dan baris tabel.
     *
     * @return array{options: array<string, string>, uses_hijaiyah_order: bool}
     */
    private function extractInlineOptions(string $line, array $existingOpsi = [], bool $usesHijaiyahOrder = false): array
    {
        if (str_starts_with($line, '|') || str_starts_with($line, '[[DOCX_IMG:')) {
            return ['options' => [], 'uses_hijaiyah_order' => $usesHijaiyahOrder];
        }

        // Mask sementara blok $...$ agar isi rumus tidak pernah salah dipecah sebagai opsi inline
        $masked = trim($line);
        $placeholders = [];
        if (str_contains($masked, '$')) {
            $masked = preg_replace_callback('/\$[^$]+\$/', function ($m) use (&$placeholders) {
                $key = '@@MATH_' . count($placeholders) . '@@';
                $placeholders[$key] = $m[0];
                return $key;
            }, $masked) ?? $masked;
        }

        $restore = fn (string $txt): string => !empty($placeholders) ? strtr($txt, $placeholders) : $txt;

        // 1. Pola inline Latin: "A. Merah B. Kuning C. Hijau D. Biru" atau 2 kolom "A. ... B. ..." lalu "C. ... D. ..."
        $latinPattern = '/(?:(?<=\s)|^)(?:[\(\[]\s*([A-Ea-e])\s*[\)\]]|([A-Ea-e])[\.\)])\s*(.*?)(?=(?:\s+(?:[\(\[]\s*[A-Ea-e]\s*[\)\]]|[A-Ea-e][\.\)])|$))/iu';
        if (preg_match_all($latinPattern, $masked, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            if (count($matches) >= 2 && $matches[0][0][1] === 0) {
                $firstRaw = $matches[0][1][0] !== '' ? $matches[0][1][0] : $matches[0][2][0];
                $firstLetter = strtoupper(trim($firstRaw));
                if ($firstLetter === 'A' || isset($existingOpsi['A'])) {
                    $options = [];
                    foreach ($matches as $m) {
                        $rawL = $m[1][0] !== '' ? $m[1][0] : $m[2][0];
                        $huruf = strtoupper(trim($rawL));
                        $options[$huruf] = trim($restore($m[3][0]));
                    }
                    if (count($options) >= 2) {
                        return ['options' => $options, 'uses_hijaiyah_order' => $usesHijaiyahOrder];
                    }
                }
            }
        }

        // 2. Pola inline Arab / Hijaiyah: "أ. ... ب. ... ج. ... د. ..." atau "(أ) ... (ب) ..." atau 2 opsi/baris
        $ar = self::ARABIC_OPT_CLASS;
        $arMarker = '(?:[\(\[]\s*' . $ar . '\s*[\)\]]|' . $ar . '\s*[\.\)\-\x{2013}\x{2014}])';
        $arPattern = '/(?:(?<=\s)|^)(?:[\(\[]\s*(' . $ar . ')\s*[\)\]]|(' . $ar . ')\s*[\.\)\-\x{2013}\x{2014}])\s*(.*?)(?=(?:\s+' . $arMarker . '|$))/u';

        if (preg_match_all($arPattern, $masked, $aMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            if (count($aMatches) >= 2 && $aMatches[0][0][1] === 0) {
                $hijaiyahDetected = $usesHijaiyahOrder;
                $simOpsi = $existingOpsi;
                $options = [];
                $firstLetter = null;

                foreach ($aMatches as $m) {
                    $rawAr = $m[1][0] !== '' ? $m[1][0] : $m[2][0];
                    $mapped = $this->normalizeOptionLetter($rawAr, $simOpsi, $hijaiyahDetected);
                    if ($mapped === null) {
                        $options = [];
                        break;
                    }
                    if ($mapped['is_hijaiyah_order']) {
                        $hijaiyahDetected = true;
                    }
                    if ($firstLetter === null) {
                        $firstLetter = $mapped['letter'];
                    }
                    $options[$mapped['letter']] = trim($restore($m[3][0]));
                    $simOpsi[$mapped['letter']] = $options[$mapped['letter']];
                }

                if (count($options) >= 2 && ($firstLetter === 'A' || isset($existingOpsi['A']))) {
                    return ['options' => $options, 'uses_hijaiyah_order' => $hijaiyahDetected];
                }
            }
        }

        return ['options' => [], 'uses_hijaiyah_order' => $usesHijaiyahOrder];
    }

    /**
     * Finalisasi satu butir soal
     */
    private function finalizeSoal(array $s): array
    {
        $isEssay = ($s['tipe_soal'] ?? 'pg') === 'essay';

        return [
            'tipe_soal'       => $isEssay ? 'essay' : 'pg',
            'nomor'           => $s['nomor'],
            'pertanyaan'      => trim((string) ($s['pertanyaan'] ?? '')),
            'gambar'          => null,
            'gambar_tambahan' => null,
            'opsi_a'          => $isEssay ? null : trim((string) ($s['opsi']['A'] ?? '')),
            'gambar_opsi_a'   => null,
            'opsi_b'          => $isEssay ? null : trim((string) ($s['opsi']['B'] ?? '')),
            'gambar_opsi_b'   => null,
            'opsi_c'          => $isEssay ? null : trim((string) ($s['opsi']['C'] ?? '')),
            'gambar_opsi_c'   => null,
            'opsi_d'          => $isEssay ? null : trim((string) ($s['opsi']['D'] ?? '')),
            'gambar_opsi_d'   => null,
            'opsi_e'          => $isEssay ? null : (isset($s['opsi']['E']) ? trim((string) $s['opsi']['E']) : null),
            'gambar_opsi_e'   => null,
            'kunci'           => $isEssay ? null : ($s['kunci'] ?? 'A'),
            'skor_maks'       => $s['skor_maks'] ?? null,
            'pedoman_jawaban' => $s['pedoman_jawaban'] ?? null,
            'timer_detik'     => $s['timer_detik'] ?? null,
        ];
    }

    /**
     * Generate Template Naskah Soal Word (.docx) Resmi untuk Diunduh Guru
     */
    public function generateTemplateDocx(): string
    {
        $zip = new ZipArchive();
        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'template_soal_ujian_' . uniqid() . '.docx';

        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \Exception("Gagal membuat berkas template Word sementara.");
        }

        // [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // word/document.xml (termasuk contoh rumus matematika Equation OMML!)
        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math">
    <w:body>
        <w:p>
            <w:pPr><w:jc w:val="center"/><w:b/></w:pPr>
            <w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr><w:t>TEMPLATE NASKAH SOAL UJIAN</w:t></w:r>
        </w:p>
        <w:p>
            <w:pPr><w:jc w:val="center"/></w:pPr>
            <w:r><w:rPr><w:i/><w:sz w:val="20"/></w:rPr><w:t>Petunjuk: Tulis soal PG (1, 2, 3...), opsi (A-E), dan Kunci:. Rumus Word Equation, pangkat/indeks, serta gambar di soal maupun opsi otomatis terbaca. Untuk soal uraian, tulis pemisah [ESSAY].</w:t></w:r>
        </w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>

        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>[PILIHAN GANDA]</w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>1. Manakah di bawah ini yang merupakan rukun Islam pertama?</w:t></w:r></w:p>
        <w:p><w:r><w:t>A. Mengucapkan dua kalimat syahadat</w:t></w:r></w:p>
        <w:p><w:r><w:t>B. Menunaikan ibadah sholat lima waktu</w:t></w:r></w:p>
        <w:p><w:r><w:t>C. Membayar zakat fitrah</w:t></w:r></w:p>
        <w:p><w:r><w:t>D. Berpuasa di bulan Ramadhan</w:t></w:r></w:p>
        <w:p><w:r><w:t>E. Menunaikan ibadah haji bagi yang mampu</w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Kunci: A</w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>

        <w:p>
            <w:r><w:rPr><w:b/></w:rPr><w:t xml:space="preserve">2. Berapakah hasil dari </w:t></w:r>
            <m:oMath>
                <m:f><m:num><m:r><m:t>3</m:t></m:r></m:num><m:den><m:r><m:t>4</m:t></m:r></m:den></m:f>
                <m:r><m:t>+</m:t></m:r>
                <m:rad><m:e><m:r><m:t>16</m:t></m:r></m:e></m:rad>
                <m:r><m:t>?</m:t></m:r>
            </m:oMath>
        </w:p>
        <w:p><w:r><w:t>A. 3,75</w:t></w:r></w:p>
        <w:p><w:r><w:t>B. 4,25</w:t></w:r></w:p>
        <w:p><w:r><w:t>C. 4,75</w:t></w:r></w:p>
        <w:p><w:r><w:t>D. 5,25</w:t></w:r></w:p>
        <w:p><w:r><w:t>E. 5,75</w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Kunci: C</w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>

        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>3. Ibukota Negara Indonesia saat ini adalah...</w:t></w:r></w:p>
        <w:p><w:r><w:t>A. Surabaya</w:t></w:r></w:p>
        <w:p><w:r><w:t>B. Jakarta</w:t></w:r></w:p>
        <w:p><w:r><w:t>C. Bandung</w:t></w:r></w:p>
        <w:p><w:r><w:t>D. Medan</w:t></w:r></w:p>
        <w:p><w:r><w:t>E. Makassar</w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Kunci: B</w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>

        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>[ESSAY]</w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>1. Jelaskan secara singkat pengertian dan hikmah menuntut ilmu dalam Islam!</w:t></w:r></w:p>
        <w:p><w:r><w:t>Pedoman: Menjelaskan kewajiban menuntut ilmu bagi muslim serta minimal 2 hikmah seperti meningkatkan derajat dan kemudahan jalan menuju surga.</w:t></w:r></w:p>
        <w:p><w:r><w:t>Timer: 180 detik</w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>

        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>2. Sebutkan 3 contoh adab santri terhadap guru di lingkungan pondok pesantren!</w:t></w:r></w:p>
        <w:p><w:r><w:t>Pedoman: Menghormati dan menyapa dengan sopan, menyimak pelajaran dengan tenang, serta melaksanakan nasihat dan tugas dengan ikhlas.</w:t></w:r></w:p>
        <w:p><w:r><w:t>Timer: 180 detik</w:t></w:r></w:p>
    </w:body>
</w:document>';
        $zip->addFromString('word/document.xml', $documentXml);

        $zip->close();

        return $tempPath;
    }
}
