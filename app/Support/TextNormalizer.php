<?php

namespace App\Support;

/**
 * Utilitas penyeragaman kapitalisasi teks Bahasa Indonesia & istilah pesantren/sekolah:
 * - titleCase()    : Huruf besar di awal kata untuk nama orang, kitab, mapel, kamar, tempat, judul.
 * - sentenceCase() : Huruf besar di awal kalimat saja untuk deskripsi, catatan, keterangan, pelanggaran.
 * - tpClause()     : Klausa Tujuan Pembelajaran e-Rapor (huruf kecil di awal karena menyambung kalimat).
 */
class TextNormalizer
{
    /**
     * Singkatan/akronim dan angka Romawi yang kapitalisasinya selalu dipertahankan.
     * Key harus lowercase.
     *
     * @var array<string, string>
     */
    private const PROTECTED_TOKENS = [
        // Jenjang & pendidikan
        'smp'   => 'SMP',
        'sma'   => 'SMA',
        'smk'   => 'SMK',
        'sd'    => 'SD',
        'sdit'  => 'SDIT',
        'it'    => 'IT',
        'ra'    => 'RA',
        'tk'    => 'TK',
        'mi'    => 'MI',
        'min'   => 'MIN',
        'mts'   => 'MTs',
        'mtsn'  => 'MTsN',
        'ma'    => 'MA',
        'man'   => 'MAN',
        'sdn'   => 'SDN',
        'smpn'  => 'SMPN',
        'sman'  => 'SMAN',
        'smkn'  => 'SMKN',
        'paud'  => 'PAUD',
        'tpq'   => 'TPQ',
        'tpa'   => 'TPA',
        // Mapel, ekskul & akademik
        'ipa'   => 'IPA',
        'ips'   => 'IPS',
        'pai'   => 'PAI',
        'pjok'  => 'PJOK',
        'ppkn'  => 'PPKn',
        'pkn'   => 'PKn',
        'tik'   => 'TIK',
        'bk'    => 'BK',
        'osis'  => 'OSIS',
        'pmr'   => 'PMR',
        'pks'   => 'PKS',
        'lkbb'  => 'LKBB',
        'pbb'   => 'PBB',
        'mtq'   => 'MTQ',
        'bta'   => 'BTA',
        'btq'   => 'BTQ',
        'uks'   => 'UKS',
        'cbt'   => 'CBT',
        'ljk'   => 'LJK',
        'tp'    => 'TP',
        'p5'    => 'P5',
        'pts'   => 'PTS',
        'pas'   => 'PAS',
        'pat'   => 'PAT',
        'uas'   => 'UAS',
        'uts'   => 'UTS',
        'anbk'  => 'ANBK',
        'akm'   => 'AKM',
        'skl'   => 'SKL',
        'skhu'  => 'SKHU',
        // Administrasi, identitas & teknologi
        'spmb'  => 'SPMB',
        'psb'   => 'PSB',
        'ppdb'  => 'PPDB',
        'nis'   => 'NIS',
        'nisn'  => 'NISN',
        'nik'   => 'NIK',
        'nip'   => 'NIP',
        'nuptk' => 'NUPTK',
        'npsn'  => 'NPSN',
        'kip'   => 'KIP',
        'pkh'   => 'PKH',
        'kk'    => 'KK',
        'ktp'   => 'KTP',
        'rt'    => 'RT',
        'rw'    => 'RW',
        'wib'   => 'WIB',
        'wita'  => 'WITA',
        'wit'   => 'WIT',
        'rfid'  => 'RFID',
        'nfc'   => 'NFC',
        'usb'   => 'USB',
        'esp32' => 'ESP32',
        'qr'    => 'QR',
        'pdf'   => 'PDF',
        'wa'    => 'WA',
        'hp'    => 'HP',
        'tv'    => 'TV',
        'ac'    => 'AC',
        'wc'    => 'WC',
        'vip'   => 'VIP',
        // Profesi, negara & keagamaan
        'pns'   => 'PNS',
        'asn'   => 'ASN',
        'tni'   => 'TNI',
        'polri' => 'POLRI',
        'bumn'  => 'BUMN',
        'bumd'  => 'BUMD',
        'nkri'  => 'NKRI',
        'ri'    => 'RI',
        'uud'   => 'UUD',
        'dki'   => 'DKI',
        'diy'   => 'DIY',
        'wni'   => 'WNI',
        'wna'   => 'WNA',
        'qs'    => 'QS',
        'hr'    => 'HR',
        'swt'   => 'SWT',
        'saw'   => 'SAW',
        // Angka Romawi I - XII
        'i'     => 'I',
        'ii'    => 'II',
        'iii'   => 'III',
        'iv'    => 'IV',
        'v'     => 'V',
        'vi'    => 'VI',
        'vii'   => 'VII',
        'viii'  => 'VIII',
        'ix'    => 'IX',
        'x'     => 'X',
        'xi'    => 'XI',
        'xii'   => 'XII',
    ];

    /**
     * Akronim yang aman dipulihkan otomatis di dalam kalimat deskripsi (Sentence Case)
     * — mengecualikan kata pendek yang bisa rancu dengan kata biasa seperti "di", "ma", "mi", "i", "v", "x".
     *
     * @var array<string, string>
     */
    private const SENTENCE_PROTECTED_TOKENS = [
        'smp'        => 'SMP',
        'sma'        => 'SMA',
        'smk'        => 'SMK',
        'sdit'       => 'SDIT',
        'mts'        => 'MTs',
        'paud'       => 'PAUD',
        'tpq'        => 'TPQ',
        'tpa'        => 'TPA',
        'ipa'        => 'IPA',
        'ips'        => 'IPS',
        'pai'        => 'PAI',
        'pjok'       => 'PJOK',
        'ppkn'       => 'PPKn',
        'pkn'        => 'PKn',
        'tik'        => 'TIK',
        'osis'       => 'OSIS',
        'pmr'        => 'PMR',
        'pks'        => 'PKS',
        'lkbb'       => 'LKBB',
        'pbb'        => 'PBB',
        'mtq'        => 'MTQ',
        'bta'        => 'BTA',
        'btq'        => 'BTQ',
        'uks'        => 'UKS',
        'spmb'       => 'SPMB',
        'psb'        => 'PSB',
        'ppdb'       => 'PPDB',
        'nis'        => 'NIS',
        'nisn'       => 'NISN',
        'nik'        => 'NIK',
        'nip'        => 'NIP',
        'nuptk'      => 'NUPTK',
        'npsn'       => 'NPSN',
        'kip'        => 'KIP',
        'ktp'        => 'KTP',
        'wib'        => 'WIB',
        'wita'       => 'WITA',
        'wit'        => 'WIT',
        'rfid'       => 'RFID',
        'nfc'        => 'NFC',
        'esp32'      => 'ESP32',
        'pdf'        => 'PDF',
        'nkri'       => 'NKRI',
        'uud'        => 'UUD',
        'pns'        => 'PNS',
        'asn'        => 'ASN',
        'tni'        => 'TNI',
        'polri'      => 'POLRI',
        'bumn'       => 'BUMN',
        'swt'        => 'SWT',
        'saw'        => 'SAW',
        'anbk'       => 'ANBK',
        'akm'        => 'AKM',
        'cbt'        => 'CBT',
        'ljk'        => 'LJK',
        'allah'      => 'Allah',
        'al-qur\'an' => 'Al-Qur\'an',
        'al-quran'   => 'Al-Quran',
        'qur\'an'    => 'Qur\'an',
        'al-hadist'  => 'Al-Hadist',
        'al-hadits'  => 'Al-Hadits',
        'al-muttaqin'=> 'Al-Muttaqin',
        'indonesia'  => 'Indonesia',
        'madiun'     => 'Madiun',
        'word'       => 'Word',
        'excel'      => 'Excel',
        'powerpoint' => 'PowerPoint',
        'microsoft'  => 'Microsoft',
    ];

    /**
     * Gelar akademik & keagamaan yang sering muncul di kolom nama / jabatan.
     *
     * @var array<string, string>
     */
    private const DEGREES = [
        's.pd'      => 'S.Pd',
        's.pd.i'    => 'S.Pd.I',
        's.pdi'     => 'S.Pd.I',
        'm.pd'      => 'M.Pd',
        'm.pd.i'    => 'M.Pd.I',
        's.ag'      => 'S.Ag',
        'm.ag'      => 'M.Ag',
        's.kom'     => 'S.Kom',
        'm.kom'     => 'M.Kom',
        's.e'       => 'S.E',
        's.h'       => 'S.H',
        'm.h'       => 'M.H',
        's.si'      => 'S.Si',
        'm.si'      => 'M.Si',
        's.t'       => 'S.T',
        'm.t'       => 'M.T',
        's.sos'     => 'S.Sos',
        's.psi'     => 'S.Psi',
        's.km'      => 'S.KM',
        's.farm'    => 'S.Farm',
        's.kep'     => 'S.Kep',
        's.ip'      => 'S.IP',
        's.ak'      => 'S.Ak',
        's.m'       => 'S.M',
        'm.m'       => 'M.M',
        'm.a'       => 'M.A',
        'b.a'       => 'B.A',
        'a.md'      => 'A.Md',
        'a.md.keb'  => 'A.Md.Keb',
        'a.md.kep'  => 'A.Md.Kep',
        'ph.d'      => 'Ph.D',
        'dr'        => 'Dr',
        'drs'       => 'Drs',
        'dra'       => 'Dra',
        'prof'      => 'Prof',
        'kh'        => 'KH',
        'k.h'       => 'K.H',
        'hj'        => 'Hj',
        'lc'        => 'Lc',
        'gr'        => 'Gr',
        'apt'       => 'Apt',
        'ns'        => 'Ns',
    ];

    /**
     * Singkatan bertitik yang tidak dianggap akhir kalimat saat sentenceCase().
     *
     * @var array<int, string>
     */
    private const NON_SENTENCE_END_ABBR = [
        'dll', 'dsb', 'dst', 'dkk', 'no', 'hal', 'tgl', 'dr', 'drs', 'dra',
        'prof', 'h', 'hj', 'kh', 'k', 'jl', 'jln', 'kab', 'kec', 'kel', 'ds',
        's.d', 'ybs', 'yth', 'a.n', 'u.p', 'qs', 'hr',
    ];

    /**
     * Kata hubung/depan singkat sesuai PUEBI/EYD yang tetap huruf kecil di tengah judul/nama
     * (selain kata pertama).
     *
     * @var array<int, string>
     */
    private const TITLE_MINOR_WORDS = [
        'dan', 'di', 'ke', 'dari', 'yang', 'atau', 'untuk', 'pada', 'dengan', 'serta', 'bin', 'binti', 'wal',
    ];

    /**
     * Format Title Case cerdas (Huruf Besar di Awal Kata) untuk nama, kitab, mapel, kamar, tempat, judul.
     */
    public static function titleCase(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r"], "\n", $value)));
        if ($trimmed === '' || $trimmed === '-') {
            return $trimmed;
        }

        // Proses per baris jika ada baris baru
        $lines = explode("\n", $trimmed);
        $formattedLines = array_map(function (string $line): string {
            $line = trim((string) preg_replace('/\s+/u', ' ', $line));
            if ($line === '') {
                return '';
            }

            $tokens = explode(' ', $line);
            $out = [];
            foreach ($tokens as $idx => $tok) {
                $out[] = self::formatTitleToken($tok, $idx === 0);
            }

            return implode(' ', $out);
        }, $lines);

        return implode("\n", $formattedLines);
    }

    /**
     * Format satu kata/token pada mode Title Case (mendukung tanda baca, gelar, akronim, Romawi, tanda hubung, slash, apostrof).
     */
    private static function formatTitleToken(string $token, bool $isFirstWord = true): string
    {
        if ($token === '') {
            return '';
        }

        // Pisahkan tanda baca pembuka & penutup (simpan titik jika merupakan bagian gelar seperti S.Pd. atau K.H.)
        if (!preg_match('/^([(\["\'“‘]*)(.+?)([)\],"\'”’!?;:]*)$/u', $token, $m)) {
            return $token;
        }

        $prefix = $m[1];
        $core = $m[2];
        $suffix = $m[3];

        // Cek apakah core berakhiran titik (misal "S.Pd.", "Dr.", "K.")
        $trailingDot = '';
        $coreNoDot = $core;
        if (str_ends_with($core, '.')) {
            $trailingDot = '.';
            $coreNoDot = substr($core, 0, -1);
        }

        $lowerCore = mb_strtolower($core, 'UTF-8');
        $lowerNoDot = mb_strtolower($coreNoDot, 'UTF-8');

        // 1. Cek gelar (S.Pd, S.Pd.I, M.Pd, K.H., Dr., Prof., dll.)
        if (isset(self::DEGREES[$lowerCore])) {
            return $prefix . self::DEGREES[$lowerCore] . $suffix;
        }
        if ($lowerNoDot !== '' && isset(self::DEGREES[$lowerNoDot])) {
            return $prefix . self::DEGREES[$lowerNoDot] . $trailingDot . $suffix;
        }

        // 2. Cek akronim / angka Romawi terlindungi (SMP, SMA, MAN, USB, VII, IPA, dll.)
        if (isset(self::PROTECTED_TOKENS[$lowerNoDot])) {
            return $prefix . self::PROTECTED_TOKENS[$lowerNoDot] . $trailingDot . $suffix;
        }

        // 3. Cek kode alfanumerik (kombinasi huruf + angka seperti "7a" -> "7A", "6116F1A7", "B1", "11ipa1")
        if (preg_match('/^(?=.*\d)(?=.*[a-z])[a-z0-9]+$/i', $coreNoDot)) {
            return $prefix . mb_strtoupper($coreNoDot, 'UTF-8') . $trailingDot . $suffix;
        }

        // 4. Tangani kata hubung/depan singkat di tengah judul sesuai PUEBI/EYD ("dan", "di", "bin", "wal", dll.)
        if (!$isFirstWord && $prefix === '' && $trailingDot === '' && in_array($lowerNoDot, self::TITLE_MINOR_WORDS, true)) {
            return $lowerNoDot . $suffix;
        }

        // 5. Tangani token berslash (misal "smp/mts", "putra/putri")
        if (str_contains($coreNoDot, '/')) {
            $parts = explode('/', $coreNoDot);
            $formatted = array_map(fn (string $p) => self::formatTitleToken($p, true), $parts);

            return $prefix . implode('/', $formatted) . $trailingDot . $suffix;
        }

        // 6. Tangani token bertanda hubung (misal "al-qur'an", "al-muttaqin", "al-hadist")
        if (str_contains($coreNoDot, '-')) {
            $parts = explode('-', $coreNoDot);
            $formatted = array_map(fn (string $p) => self::formatTitleToken($p, true), $parts);

            return $prefix . implode('-', $formatted) . $trailingDot . $suffix;
        }

        // 6. Tangani kata dengan apostrof (misal "qur'an" -> "Qur'an", "da'wat" -> "Da'wat", "'ilmi" -> "'Ilmi")
        if (preg_match("/['’]/u", $coreNoDot)) {
            $quoteChar = str_contains($coreNoDot, '’') ? '’' : "'";
            $parts = preg_split("/['’]/u", $coreNoDot);
            $rebuilt = [];
            $capitalizedFirstWord = false;
            foreach ($parts as $p) {
                if ($p === '') {
                    $rebuilt[] = '';
                    continue;
                }
                if (!$capitalizedFirstWord) {
                    $rebuilt[] = self::ucfirstLower($p);
                    $capitalizedFirstWord = true;
                } else {
                    $rebuilt[] = mb_strtolower($p, 'UTF-8');
                }
            }

            return $prefix . implode($quoteChar, $rebuilt) . $trailingDot . $suffix;
        }

        // 7. Token biasa: huruf pertama kapital, sisanya huruf kecil
        return $prefix . self::ucfirstLower($coreNoDot) . $trailingDot . $suffix;
    }

    /**
     * Format Sentence Case cerdas (Huruf Besar di Awal Kalimat) untuk deskripsi, catatan, keterangan, pelanggaran.
     */
    public static function sentenceCase(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalizedNewlines = str_replace(["\r\n", "\r"], "\n", $value);
        $lines = explode("\n", $normalizedNewlines);
        $cleanedLines = array_map(
            fn (string $line) => trim((string) preg_replace('/[ \t]+/u', ' ', $line)),
            $lines
        );
        $text = trim(implode("\n", $cleanedLines));

        if ($text === '' || $text === '-') {
            return $text;
        }

        // Hitung proporsi huruf besar & kecil
        preg_match_all('/\p{L}/u', $text, $allLetters);
        $totalLetters = count($allLetters[0]);
        if ($totalLetters === 0) {
            return $text;
        }

        preg_match_all('/\p{Lu}/u', $text, $upperMatches);
        $upperCount = count($upperMatches[0]);

        $isAllCaps = $totalLetters >= 4 && ($upperCount / $totalLetters) >= 0.80;
        $isForcedTitleCase = !$isAllCaps && self::looksLikeForcedTitleCase($text);

        if ($isAllCaps || $isForcedTitleCase) {
            $text = mb_strtolower($text, 'UTF-8');
        }

        // Kapitalisasi huruf pertama setiap baris & setiap kalimat baru setelah '.', '!', '?'
        $text = self::capitalizeSentenceStarts($text);

        // Pulihkan akronim & kata khusus (SMP, SMA, Al-Qur'an, Allah, Indonesia, Microsoft Word, dll.)
        $text = self::restoreSentenceProtectedTokens($text);

        return $text;
    }

    /**
     * Normalisasi klausa Tujuan Pembelajaran e-Rapor (huruf kecil di awal karena digabung "dalam hal ..."),
     * sekaligus memperbaiki input ALL CAPS tanpa merusak akronim seperti NKRI / IPA / UUD.
     */
    public static function tpClause(?string $value): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        $text = (string) preg_replace('/^(peserta\s+didik|siswa|murid)\s+(dapat|mampu|bisa)\s+/iu', '', $text);
        $text = rtrim(trim($text), '. ;,');

        if ($text === '') {
            return '';
        }

        preg_match_all('/\p{L}/u', $text, $allLetters);
        $totalLetters = count($allLetters[0]);
        preg_match_all('/\p{Lu}/u', $text, $upperMatches);
        $upperCount = count($upperMatches[0]);

        // Jika seluruh TP diketik HURUF BESAR SEMUA -> turunkan lalu pulihkan akronim terlindungi
        if ($totalLetters >= 4 && ($upperCount / $totalLetters) >= 0.80) {
            $text = mb_strtolower($text, 'UTF-8');
            $text = self::restoreSentenceProtectedTokens($text);
        } else {
            // Hanya turunkan huruf pertama bila bukan akronim murni di awal kalimat (mis. NKRI, IPA, UUD)
            $firstWord = preg_split('/\s+/u', $text)[0] ?? '';
            $firstClean = rtrim($firstWord, '.,;:');
            $isPureAcronym = $firstClean !== ''
                && preg_match('/^[A-Z0-9]{2,}$/', $firstClean)
                && isset(self::SENTENCE_PROTECTED_TOKENS[strtolower($firstClean)]);

            if (!$isPureAcronym) {
                $first = mb_substr($text, 0, 1, 'UTF-8');
                $rest = mb_substr($text, 1, null, 'UTF-8');
                $text = mb_strtolower($first, 'UTF-8') . $rest;
            }
        }

        return $text;
    }

    /**
     * Deteksi apakah kalimat deskripsi diketik memakai Title Case paksa di setiap kata
     * (contoh: "Siswa Sangat Rajin Belajar Dan Disiplin Di Kelas.").
     */
    private static function looksLikeForcedTitleCase(string $text): bool
    {
        preg_match_all("/(?<![\\p{L}'])[\\p{L}'][\\p{L}'\\-]{1,}(?![\\p{L}'])/u", $text, $words);
        $list = $words[0];
        $totalWords = count($list);
        if ($totalWords < 5) {
            return false;
        }

        $titleWords = 0;
        foreach ($list as $w) {
            $first = mb_substr($w, 0, 1, 'UTF-8');
            $rest = mb_substr($w, 1, null, 'UTF-8');
            if ($first === mb_strtoupper($first, 'UTF-8') && $rest === mb_strtolower($rest, 'UTF-8')) {
                $titleWords++;
            }
        }

        return ($titleWords / $totalWords) >= 0.80;
    }

    /**
     * Kapitalisasi huruf pertama pada awal teks, awal baris baru, dan setelah tanda akhir kalimat (. ! ?).
     */
    private static function capitalizeSentenceStarts(string $text): string
    {
        // 1. Awal teks dan awal baris baru (mengabaikan bullet/angka pembuka seperti "- ", "1. ", "• ")
        $lines = explode("\n", $text);
        foreach ($lines as &$line) {
            if ($line === '') {
                continue;
            }
            $line = (string) preg_replace_callback('/^([\s\-\*•\d\.\)\(]*)(\p{Ll})/u', function (array $m): string {
                return $m[1] . mb_strtoupper($m[2], 'UTF-8');
            }, $line);

            // 2. Setelah tanda akhir kalimat (. ! ?) diikuti spasi, kecuali singkatan umum seperti dll., dsb., no., hal.
            $line = (string) preg_replace_callback(
                '/(\b[\p{L}\.]+)?([.!?])(\s+)([(\["\'“‘]*)(\p{Ll})/u',
                function (array $m): string {
                    $prevWord = mb_strtolower(rtrim((string) ($m[1] ?? ''), '.'), 'UTF-8');
                    $punct = $m[2];
                    $spaces = $m[3];
                    $openQuote = $m[4];
                    $nextChar = $m[5];

                    if ($punct === '.' && $prevWord !== '' && in_array($prevWord, self::NON_SENTENCE_END_ABBR, true)) {
                        return $m[0];
                    }

                    return ($m[1] ?? '') . $punct . $spaces . $openQuote . mb_strtoupper($nextChar, 'UTF-8');
                },
                $line
            );
        }
        unset($line);

        return implode("\n", $lines);
    }

    /**
     * Pulihkan akronim & kata khusus yang dikenal pada teks kalimat deskripsi.
     */
    private static function restoreSentenceProtectedTokens(string $text): string
    {
        // Frasa khusus 2 kata terlebih dahulu
        $text = (string) preg_replace('/\bsd\s+it\b/iu', 'SD IT', $text);
        $text = (string) preg_replace('/\bal\s+muttaqin\b/iu', 'Al Muttaqin', $text);
        $text = (string) preg_replace('/\bal\s+qur\'an\b/iu', "Al Qur'an", $text);
        $text = (string) preg_replace('/\bal\s+quran\b/iu', 'Al Quran', $text);
        $text = (string) preg_replace('/\bbahasa\s+indonesia\b/iu', 'Bahasa Indonesia', $text);
        $text = (string) preg_replace('/\bbahasa\s+inggris\b/iu', 'Bahasa Inggris', $text);
        $text = (string) preg_replace('/\bbahasa\s+arab\b/iu', 'Bahasa Arab', $text);
        $text = (string) preg_replace('/\bbahasa\s+jawa\b/iu', 'Bahasa Jawa', $text);
        $text = (string) preg_replace('/\bkota\s+madiun\b/iu', 'Kota Madiun', $text);
        $text = (string) preg_replace('/\bjawa\s+timur\b/iu', 'Jawa Timur', $text);

        return (string) preg_replace_callback('/(?<![\p{L}\p{N}])([\p{L}\p{N}\-\']+)(?![\p{L}\p{N}])/u', function (array $m): string {
            $token = $m[1];
            $lower = mb_strtolower($token, 'UTF-8');

            return self::SENTENCE_PROTECTED_TOKENS[$lower] ?? $token;
        }, $text);
    }

    private static function ucfirstLower(string $word): string
    {
        $lower = mb_strtolower($word, 'UTF-8');
        if ($lower === '') {
            return '';
        }

        return mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($lower, 1, null, 'UTF-8');
    }
}
