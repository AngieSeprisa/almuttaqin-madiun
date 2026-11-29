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

        // Ambil definisi penomoran otomatis Microsoft Word bila tersedia (word/numbering.xml)
        $numberingXml = $zip->getFromName('word/numbering.xml') ?: null;

        // Ambil relasi gambar (word/_rels/document.xml.rels) untuk ekstraksi gambar otomatis
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels') ?: null;
        $imageRelMap = $this->parseImageRelationships($relsXml);

        // Bersihkan dan ekstrak teks per paragraf (termasuk OMML equation, vertAlign, auto-numbering, Shift+Enter, & token gambar)
        $paragraphs = $this->extractParagraphs($xmlContent, $numberingXml, $imageRelMap);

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
        $allowedExt = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp', 'svg'];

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
            if ($ext === 'jpeg') {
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
     */
    private function extractImageTokensFromText(string $text, array &$collectedPaths, callable $resolver): string
    {
        if (!str_contains($text, '[[DOCX_IMG:')) {
            return trim($text);
        }

        $cleaned = preg_replace_callback(self::IMAGE_TOKEN_REGEX, function ($m) use (&$collectedPaths, $resolver) {
            $path = $resolver($m[1]);
            if ($path !== null && !in_array($path, $collectedPaths, true)) {
                $collectedPaths[] = $path;
            }
            return '';
        }, $text);

        // Rapikan spasi/baris kosong sisa penghapusan token
        $lines = array_map(fn ($l) => trim((string) preg_replace('/[ \t]+/', ' ', $l)), explode("\n", (string) $cleaned));
        $lines = array_values(array_filter($lines, fn ($l) => $l !== ''));

        return implode("\n", $lines);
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
     * Format angka/huruf untuk item daftar otomatis Word (<w:numPr>)
     */
    private function formatListMarker(string $fmt, int $val): string
    {
        return match ($fmt) {
            'decimal'     => $val . '. ',
            'upperLetter',
            'lowerLetter' => ($val >= 1 && $val <= 26) ? (chr(64 + $val) . '. ') : '',
            'upperRoman',
            'lowerRoman'  => $this->toRoman($val) . '. ',
            default       => '',
        };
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
     * Ekstrak teks paragraf dari XML Word menggunakan DOMDocument
     * (mendukung OMML <m:oMath>, superscript/subscript <w:vertAlign>, gambar <w:drawing>/<w:pict>, <w:br/>, & auto-numbering)
     */
    private function extractParagraphs(string $xmlContent, ?string $numberingXml = null, array $imageRelMap = []): array
    {
        $paragraphs = [];
        $numDefs = $this->parseNumberingDefinitions($numberingXml);
        $listCounters = []; // [numId][ilvl] => int

        $dom = new \DOMDocument();
        if (@$dom->loadXML($xmlContent, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET)) {
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('w', self::NS_W);
            $xpath->registerNamespace('mc', self::NS_MC);

            // Ambil semua <w:p> di dalam body (kecuali yang berada di dalam mc:Fallback agar tidak duplikat)
            $pNodes = $xpath->query('//w:body//w:p[not(ancestor::mc:Fallback)]');

            foreach ($pNodes as $pNode) {
                // Ekstrak teks dengan memisahkan <w:br/> dan <w:cr/> menjadi baris tersendiri
                $lines = [''];
                $this->collectParagraphLines($pNode, $lines, $imageRelMap);

                // Bersihkan whitespace (termasuk NBSP \u00A0 & zero-width space) dan gabungkan superscript/subscript berurutan
                $cleanLines = [];
                foreach ($lines as $rawLine) {
                    $clean = preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', ' ', $rawLine);
                    $clean = $this->mergeAdjacentScripts(trim((string) $clean));
                    if ($clean !== '') {
                        $cleanLines[] = $clean;
                    }
                }

                if (empty($cleanLines)) {
                    continue;
                }

                // Cek penomoran otomatis Word (<w:pPr><w:numPr>)
                $prefix = '';
                $numPrNode = $xpath->query('./w:pPr/w:numPr', $pNode)->item(0);
                if ($numPrNode) {
                    $numIdNode = $xpath->query('./w:numId', $numPrNode)->item(0);
                    $ilvlNode = $xpath->query('./w:ilvl', $numPrNode)->item(0);
                    $numId = $numIdNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                        ?? $numIdNode?->attributes?->getNamedItem('val')?->nodeValue;
                    $ilvl = (int) ($ilvlNode?->attributes?->getNamedItemNS(self::NS_W, 'val')?->nodeValue
                        ?? $ilvlNode?->attributes?->getNamedItem('val')?->nodeValue ?? 0);

                    if ($numId !== null && $numId !== '0') {
                        $def = $numDefs[$numId][$ilvl] ?? [
                            'fmt'   => $ilvl === 0 ? 'decimal' : 'upperLetter',
                            'start' => 1,
                        ];

                        if (!isset($listCounters[$numId][$ilvl])) {
                            $listCounters[$numId][$ilvl] = $def['start'];
                        } else {
                            $listCounters[$numId][$ilvl]++;
                        }

                        // Reset level anak pada numId yang sama (misal ilvl=0 maju ke soal berikutnya => opsi ilvl=1 reset ke A)
                        foreach (array_keys($listCounters[$numId]) as $lvlKey) {
                            if ($lvlKey > $ilvl) {
                                unset($listCounters[$numId][$lvlKey]);
                            }
                        }

                        // Jika sebuah item bernomor decimal baru muncul, reset semua daftar huruf (opsi A-E) yang terpisah
                        if ($def['fmt'] === 'decimal') {
                            foreach ($listCounters as $otherNumId => $lvls) {
                                foreach ($lvls as $otherLvl => $v) {
                                    $otherFmt = $numDefs[$otherNumId][$otherLvl]['fmt'] ?? ($otherLvl > 0 ? 'upperLetter' : 'decimal');
                                    if (in_array($otherFmt, ['upperLetter', 'lowerLetter'], true)) {
                                        unset($listCounters[$otherNumId][$otherLvl]);
                                    }
                                }
                            }
                        }

                        $firstLine = $cleanLines[0];
                        $alreadyHasPrefix =
                            ($def['fmt'] === 'decimal' && preg_match('/^(?:(?:no|soal)\.?\s*)?\d+[\.\)\:\-]/i', $firstLine)) ||
                            (in_array($def['fmt'], ['upperLetter', 'lowerLetter'], true) && preg_match('/^\(?[A-Ea-e][\.\)\:\-]/', $firstLine)) ||
                            (in_array($def['fmt'], ['upperRoman', 'lowerRoman'], true) && preg_match('/^[IVX]+[\.\)]/i', $firstLine));

                        if (!$alreadyHasPrefix) {
                            $prefix = $this->formatListMarker($def['fmt'], $listCounters[$numId][$ilvl]);
                        }
                    }
                }

                if ($prefix !== '') {
                    $cleanLines[0] = $prefix . $cleanLines[0];
                }

                foreach ($cleanLines as $cl) {
                    $paragraphs[] = $cl;
                }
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
                        $text = trim((string) preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', ' ', $text));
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
            if ($local === 'blip') {
                $rid = $curr->attributes?->getNamedItemNS(self::NS_R, 'embed')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('r:embed')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('embed')?->nodeValue;
                if ($rid && !in_array($rid, $rIds, true)) {
                    $rIds[] = $rid;
                }
            } elseif ($local === 'imagedata') {
                $rid = $curr->attributes?->getNamedItemNS(self::NS_R, 'id')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('r:id')?->nodeValue
                    ?? $curr->attributes?->getNamedItem('id')?->nodeValue;
                if ($rid && !in_array($rid, $rIds, true)) {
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
     * Kelompokkan baris paragraf menjadi struktur soal Pilihan Ganda (PG) dan Essay/Uraian
     */
    private function parseParagraphsToQuestions(array $paragraphs): array
    {
        $soalsPg = [];
        $soalsEssay = [];
        $currentSoal = null;
        $currentMode = 'pg'; // 'pg' atau 'essay'
        $inPedoman = false;
        $maxOpsiCount = 4;

        $flushCurrent = function () use (&$currentSoal, &$soalsPg, &$soalsEssay) {
            if ($currentSoal === null) {
                return;
            }
            $finalized = $this->finalizeSoal($currentSoal);
            if ($finalized['tipe_soal'] === 'essay') {
                $soalsEssay[$finalized['nomor']] = $finalized;
            } else {
                $soalsPg[$finalized['nomor']] = $finalized;
            }
            $currentSoal = null;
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

            // 2. Cek baris KUNCI JAWABAN / PEDOMAN
            if ($currentMode === 'pg') {
                if (preg_match('/^(?:kunci\s*jawaban|jawaban\s*benar|kunci|jawaban|ans|key)\s*[:=\-]?\s*\(?([A-Ea-e])\)?(?:\b|\.)/i', $line, $km)) {
                    if ($currentSoal !== null) {
                        $currentSoal['kunci'] = strtoupper($km[1]);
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

            // 3. Cek baris nomor soal baru (misal: "1.", "1)", "No. 1.", "Soal 1.") — hindari angka desimal/ribuan atau ekspresi math
            if (!str_starts_with($line, '$') && preg_match('/^(?:(?:no|soal)\.?\s*)?(\d{1,3})([\.\)\:\-])(?:\s+(.*)|$|(?=\D)(.*))$/iu', $line, $qm)) {
                $nomor = (int) $qm[1];
                $teks = trim(($qm[3] ?? '') !== '' ? $qm[3] : ($qm[4] ?? ''));

                if ($nomor >= 1 && $nomor <= 200) {
                    $flushCurrent();
                    $inPedoman = false;

                    $currentSoal = [
                        'tipe_soal'       => $currentMode,
                        'nomor'           => $nomor,
                        'pertanyaan'      => $teks,
                        'opsi'            => [],
                        'kunci'           => $currentMode === 'pg' ? 'A' : null,
                        'skor_maks'       => null,
                        'pedoman_jawaban' => null,
                        'timer_detik'     => null,
                    ];
                    continue;
                }
            }

            // Jika belum ada nomor soal, lewati (kop soal / petunjuk awal)
            if ($currentSoal === null) {
                continue;
            }

            // Mode Essay: lanjutan teks pertanyaan atau lanjutan pedoman jawaban
            if ($currentMode === 'essay') {
                if ($inPedoman) {
                    $currentSoal['pedoman_jawaban'] = trim(($currentSoal['pedoman_jawaban'] ?? '') . "\n" . $line);
                } else {
                    $currentSoal['pertanyaan'] .= ($currentSoal['pertanyaan'] !== '' ? "\n" : '') . $line;
                }
                continue;
            }

            // Mode PG: cek opsi ganda dalam satu baris (misal: "A. Merah B. Kuning C. Hijau D. Biru")
            $multiOptions = $this->extractInlineOptions($line);
            if (!empty($multiOptions)) {
                foreach ($multiOptions as $opt => $optText) {
                    $currentSoal['opsi'][$opt] = $optText;
                }
                continue;
            }

            // Mode PG: cek baris opsi tunggal (misal: "A. Jakarta" atau "A) $x^2$" atau "A. [[DOCX_IMG:rId5]]")
            if (!str_starts_with($line, '$') && preg_match('/^\(?([A-Ea-e])[\.\)\:\-]\s*(.*)$/i', $line, $om)) {
                $huruf = strtoupper($om[1]);
                $currentSoal['opsi'][$huruf] = trim($om[2]);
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

        ksort($soalsPg);
        ksort($soalsEssay);

        // Normalisasi nomor PG menjadi 1..N agar selalu selaras dengan LJK dan kunci jawaban
        $pgList = [];
        $pgSeq = 1;
        foreach ($soalsPg as $pg) {
            $pg['nomor'] = $pgSeq++;
            $pgList[] = $pg;
        }

        // Normalisasi nomor essay menjadi 1..N agar selalu selaras dengan nomor Essay pada LJK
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
     * Ekstrak beberapa opsi pilihan jika berada dalam 1 baris (aman terhadap rumus LaTeX $...$)
     */
    private function extractInlineOptions(string $line): array
    {
        // Mask sementara blok $...$ agar isi rumus tidak pernah salah dipecah sebagai opsi inline
        $masked = $line;
        $placeholders = [];
        if (str_contains($line, '$')) {
            $masked = preg_replace_callback('/\$[^$]+\$/', function ($m) use (&$placeholders) {
                $key = '@@MATH_' . count($placeholders) . '@@';
                $placeholders[$key] = $m[0];
                return $key;
            }, $line) ?? $line;
        }

        $options = [];
        $pattern = '/(?<=\s|^)([A-Ea-e])[\.\)]\s*(.*?)(?=(?:\s+[A-Ea-e][\.\)]|$))/i';
        if (preg_match_all($pattern, $masked, $matches, PREG_SET_ORDER)) {
            if (count($matches) >= 2) {
                foreach ($matches as $m) {
                    $huruf = strtoupper(trim($m[1]));
                    $text = trim($m[2]);
                    if (!empty($placeholders)) {
                        $text = strtr($text, $placeholders);
                    }
                    $options[$huruf] = $text;
                }
            }
        }
        return $options;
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
