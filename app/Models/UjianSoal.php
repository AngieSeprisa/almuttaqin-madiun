<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianSoal extends Model
{
    use HasFactory;

    protected $table = 'ujian_soal';

    protected $fillable = [
        'ujian_id',
        'tipe_soal',
        'nomor_soal',
        'pertanyaan',
        'opsi_a',
        'gambar_opsi_a',
        'opsi_b',
        'gambar_opsi_b',
        'opsi_c',
        'gambar_opsi_c',
        'opsi_d',
        'gambar_opsi_d',
        'opsi_e',
        'gambar_opsi_e',
        'kunci_jawaban',
        'skor_maks',
        'pedoman_jawaban',
        'timer_detik',
        'gambar',
        'gambar_tambahan',
    ];

    protected $casts = [
        'nomor_soal'      => 'integer',
        'timer_detik'     => 'integer',
        'skor_maks'       => 'decimal:2',
        'gambar_tambahan' => 'array',
    ];

    protected $appends = [
        'gambar_urls',
        'opsi_gambar_urls',
        'pertanyaan_html',
    ];

    public function isEssay(): bool
    {
        return ($this->tipe_soal ?? 'pg') === 'essay';
    }

    public function ujian()
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    /**
     * Daftar URL gambar pertanyaan (gambar utama + gambar tambahan bila 1 soal memiliki >1 gambar)
     */
    public function getGambarUrlsAttribute(): array
    {
        $paths = [];
        if (!empty($this->gambar)) {
            $paths[] = $this->gambar;
        }
        if (is_array($this->gambar_tambahan)) {
            foreach ($this->gambar_tambahan as $extra) {
                if (is_string($extra) && trim($extra) !== '') {
                    $paths[] = $extra;
                }
            }
        }

        return array_values(array_map(
            fn (string $p) => str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, 'data:')
                ? $p
                : asset('storage/' . ltrim($p, '/')),
            array_unique($paths)
        ));
    }

    /**
     * Peta URL gambar per opsi A-E (null jika opsi tidak bergambar)
     */
    public function getOpsiGambarUrlsAttribute(): array
    {
        $result = [];
        foreach (['A' => 'gambar_opsi_a', 'B' => 'gambar_opsi_b', 'C' => 'gambar_opsi_c', 'D' => 'gambar_opsi_d', 'E' => 'gambar_opsi_e'] as $letter => $col) {
            $p = $this->{$col};
            if (!empty($p)) {
                $result[$letter] = str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, 'data:')
                    ? $p
                    : asset('storage/' . ltrim($p, '/'));
            } else {
                $result[$letter] = null;
            }
        }

        return $result;
    }

    /**
     * HTML aman untuk pertanyaan (mendukung teks multi-baris, tabel Markdown | ... |,
     * serta gambar inline [[IMG:path]] di dalam sel tabel maupun teks, tetap kompatibel dengan KaTeX).
     */
    public function getPertanyaanHtmlAttribute(): string
    {
        return self::renderRichText($this->pertanyaan);
    }

    /**
     * Render teks soal menjadi HTML aman (XSS-safe):
     * - Seluruh teks di-escape melalui e() terlebih dahulu
     * - Blok baris tabel Markdown (| col1 | col2 |) dirender sebagai <table class="soal-table">
     * - Token [[IMG:path]] yang valid pada storage publik dirender sebagai <img> inline
     */
    public static function renderRichText(?string $text): string
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $blocks = [];
        $count = count($lines);
        $i = 0;

        $isTableLine = static function (string $l): bool {
            $t = trim($l);
            return strlen($t) >= 3 && str_starts_with($t, '|') && str_ends_with($t, '|');
        };

        $parseTableRow = static function (string $l): array {
            $t = trim($l);
            $inner = substr($t, 1, -1);
            // Pisahkan berdasarkan '|' yang tidak didahului backslash
            $cells = preg_split('/(?<!\\\\)\|/', $inner) ?: [];
            return array_map(static fn ($c) => trim(str_replace('\\|', '|', $c)), $cells);
        };

        $isSeparatorRow = static function (array $cells): bool {
            if (empty($cells)) {
                return false;
            }
            foreach ($cells as $c) {
                if (!preg_match('/^:?-{2,}:?$/', $c)) {
                    return false;
                }
            }
            return true;
        };

        $formatInlineCell = static function (string $cellText): string {
            $escaped = e($cellText);
            $imgCount = 0;
            $rendered = preg_replace_callback(
                '/\[\[IMG:([A-Za-z0-9_\-\/]+\.(?:png|jpg|jpeg|gif|webp|svg))\]\]/i',
                static function ($m) use (&$imgCount) {
                    $path = ltrim($m[1], '/');
                    if (str_contains($path, '..')) {
                        return '';
                    }
                    $imgCount++;
                    $url = e(asset('storage/' . $path));
                    return '<img src="' . $url . '" class="soal-inline-img" onclick="if(window.openImageZoom){window.openImageZoom(this.src)}else if(window.openImgZoom){window.openImgZoom(this.src)}" alt="Ilustrasi">';
                },
                $escaped
            );

            $rendered = trim((string) $rendered);
            if ($imgCount > 0) {
                $onlyImgs = trim((string) preg_replace('/<img\b[^>]*>/', '', $rendered)) === '';
                if ($onlyImgs) {
                    return '<div class="soal-inline-img-group">' . $rendered . '</div>';
                }
            }

            return $rendered;
        };

        while ($i < $count) {
            if ($isTableLine($lines[$i])) {
                $tableRows = [];
                while ($i < $count && $isTableLine($lines[$i])) {
                    $tableRows[] = $parseTableRow($lines[$i]);
                    $i++;
                }

                $hasSep = count($tableRows) >= 2 && $isSeparatorRow($tableRows[1]);
                $firstRowHasImg = false;
                foreach ($tableRows[0] as $c) {
                    if (str_contains($c, '[[IMG:')) {
                        $firstRowHasImg = true;
                        break;
                    }
                }

                $html = '<div class="soal-table-wrap"><table class="soal-table">';
                if ($hasSep && !$firstRowHasImg) {
                    $html .= '<thead><tr>';
                    foreach ($tableRows[0] as $hCell) {
                        $html .= '<th>' . $formatInlineCell($hCell) . '</th>';
                    }
                    $html .= '</tr></thead><tbody>';
                    for ($r = 2; $r < count($tableRows); $r++) {
                        $html .= '<tr>';
                        foreach ($tableRows[$r] as $bCell) {
                            $hasImg = str_contains($bCell, '[[IMG:');
                            $cls = $hasImg ? ' class="soal-table-media-cell"' : '';
                            $html .= '<td' . $cls . '>' . $formatInlineCell($bCell) . '</td>';
                        }
                        $html .= '</tr>';
                    }
                    $html .= '</tbody>';
                } else {
                    $html .= '<tbody>';
                    foreach ($tableRows as $rIdx => $rowCells) {
                        if ($rIdx === 1 && $hasSep) {
                            continue;
                        }
                        $html .= '<tr>';
                        foreach ($rowCells as $bCell) {
                            $hasImg = str_contains($bCell, '[[IMG:');
                            $cls = $hasImg ? ' class="soal-table-media-cell"' : '';
                            $html .= '<td' . $cls . '>' . $formatInlineCell($bCell) . '</td>';
                        }
                        $html .= '</tr>';
                    }
                    $html .= '</tbody>';
                }
                $html .= '</table></div>';
                $blocks[] = $html;
            } else {
                $textLines = [];
                while ($i < $count && !$isTableLine($lines[$i])) {
                    $textLines[] = $formatInlineCell($lines[$i]);
                    $i++;
                }
                $blocks[] = '<div class="soal-text-block">' . implode('<br>', $textLines) . '</div>';
            }
        }

        return implode('', $blocks);
    }

    /**
     * Dapatkan daftar opsi pilihan non-empty
     */
    public function getDaftarOpsiAttribute(): array
    {
        $opsi = [
            'A' => $this->opsi_a,
            'B' => $this->opsi_b,
            'C' => $this->opsi_c,
            'D' => $this->opsi_d,
        ];

        if (!empty($this->opsi_e)) {
            $opsi['E'] = $this->opsi_e;
        }

        return $opsi;
    }
}

