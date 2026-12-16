<?php

namespace App\Support;

class Terbilang
{
    private const SATUAN = [
        0 => 'Nol',
        1 => 'Satu',
        2 => 'Dua',
        3 => 'Tiga',
        4 => 'Empat',
        5 => 'Lima',
        6 => 'Enam',
        7 => 'Tujuh',
        8 => 'Delapan',
        9 => 'Sembilan',
        10 => 'Sepuluh',
        11 => 'Sebelas',
    ];

    /**
     * Ubah bilangan bulat (0 s/d 999.999) menjadi teks terbilang Bahasa Indonesia (Title Case).
     * Contoh: 80 -> "Delapan Puluh", 85 -> "Delapan Puluh Lima", 100 -> "Seratus".
     */
    public static function convert(int|float|string|null $angka): string
    {
        if ($angka === null || $angka === '') {
            return '-';
        }

        if (!is_numeric($angka)) {
            return '-';
        }

        $n = (int) round((float) $angka);
        if ($n < 0) {
            return 'Minus ' . self::convert(abs($n));
        }

        if ($n === 0) {
            return 'Nol';
        }

        return trim(preg_replace('/\s+/', ' ', self::spell($n)));
    }

    private static function spell(int $n): string
    {
        if ($n < 12) {
            return self::SATUAN[$n];
        }

        if ($n < 20) {
            return self::SATUAN[$n - 10] . ' Belas';
        }

        if ($n < 100) {
            $puluh = intdiv($n, 10);
            $sisa = $n % 10;

            return self::SATUAN[$puluh] . ' Puluh' . ($sisa > 0 ? ' ' . self::spell($sisa) : '');
        }

        if ($n < 200) {
            $sisa = $n - 100;

            return 'Seratus' . ($sisa > 0 ? ' ' . self::spell($sisa) : '');
        }

        if ($n < 1000) {
            $ratus = intdiv($n, 100);
            $sisa = $n % 100;

            return self::SATUAN[$ratus] . ' Ratus' . ($sisa > 0 ? ' ' . self::spell($sisa) : '');
        }

        if ($n < 2000) {
            $sisa = $n - 1000;

            return 'Seribu' . ($sisa > 0 ? ' ' . self::spell($sisa) : '');
        }

        if ($n < 1000000) {
            $ribu = intdiv($n, 1000);
            $sisa = $n % 1000;

            return self::spell($ribu) . ' Ribu' . ($sisa > 0 ? ' ' . self::spell($sisa) : '');
        }

        return (string) $n;
    }
}
