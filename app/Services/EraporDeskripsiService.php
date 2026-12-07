<?php

namespace App\Services;

use App\Models\EraporTujuanPembelajaran;

class EraporDeskripsiService
{
    /**
     * Bangun 2 paragraf deskripsi capaian kompetensi resmi sesuai Panduan e-Rapor SMP v2025.2:
     * 1) "Mencapai Kompetensi dengan sangat baik dalam hal ..."
     * 2) "Perlu peningkatan dalam hal ..."
     *
     * @param  array<int, string>  $optimalTpTexts
     * @param  array<int, string>  $perluTpTexts
     * @return array{deskripsi_optimal: ?string, deskripsi_perlu_peningkatan: ?string}
     */
    public function generate(array $optimalTpTexts, array $perluTpTexts): array
    {
        $optClean = $this->cleanList($optimalTpTexts);
        $perluClean = $this->cleanList($perluTpTexts);

        $deskripsiOptimal = !empty($optClean)
            ? 'Mencapai Kompetensi dengan sangat baik dalam hal ' . $this->joinIndonesian($optClean) . '.'
            : null;

        $deskripsiPerlu = !empty($perluClean)
            ? 'Perlu peningkatan dalam hal ' . $this->joinIndonesian($perluClean) . '.'
            : null;

        return [
            'deskripsi_optimal'           => $deskripsiOptimal,
            'deskripsi_perlu_peningkatan' => $deskripsiPerlu,
        ];
    }

    /**
     * Bersihkan & normalisasi tiap butir deskripsi TP.
     *
     * @param  array<int, string>  $items
     * @return array<int, string>
     */
    protected function cleanList(array $items): array
    {
        $result = [];
        foreach ($items as $raw) {
            $norm = EraporTujuanPembelajaran::normalizeDeskripsi((string) $raw);
            if ($norm !== '' && !in_array($norm, $result, true)) {
                $result[] = $norm;
            }
        }

        return $result;
    }

    /**
     * Gabungkan array klausa menjadi kalimat Bahasa Indonesia yang natural.
     *
     * @param  array<int, string>  $items
     */
    protected function joinIndonesian(array $items): string
    {
        $count = count($items);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $items[0];
        }
        if ($count === 2) {
            return $items[0] . ' dan ' . $items[1];
        }

        $last = array_pop($items);

        return implode(', ', $items) . ', dan ' . $last;
    }
}
