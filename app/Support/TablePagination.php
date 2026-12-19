<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;

/**
 * Helper terpusat untuk menyeragamkan pilihan jumlah baris per halaman
 * (10, 25, 50, Semua) di seluruh tabel aplikasi.
 */
class TablePagination
{
    public const DEFAULT_PER_PAGE = 10;
    public const ALL_LIMIT = 10000;

    /**
     * Daftar opsi standar dropdown Per Halaman.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            '10'  => '10',
            '25'  => '25',
            '50'  => '50',
            'all' => 'Semua',
        ];
    }

    /**
     * Resolusi nilai per_page dari query string request.
     * Menerima 10, 25, 50, atau 'all'/'semua'/'9999' (menampilkan semua baris).
     */
    public static function resolvePerPage(?Request $request = null, int $default = self::DEFAULT_PER_PAGE, int $maxAll = self::ALL_LIMIT): int
    {
        $req = $request ?? request();
        $raw = strtolower(trim((string) $req->query('per_page', '')));

        if ($raw === '') {
            return $default;
        }

        if (in_array($raw, ['all', 'semua', '9999', '99999'], true)) {
            return $maxAll;
        }

        if (ctype_digit($raw)) {
            $num = (int) $raw;
            if ($num >= 1000) {
                return $maxAll;
            }
            if (in_array($num, [10, 25, 50, 100], true)) {
                return $num;
            }
        }

        return $default;
    }

    /**
     * Apakah request sedang memilih mode "Semua".
     */
    public static function isAll(?Request $request = null): bool
    {
        $req = $request ?? request();
        $raw = strtolower(trim((string) $req->query('per_page', '')));

        if (in_array($raw, ['all', 'semua', '9999', '99999'], true)) {
            return true;
        }

        return ctype_digit($raw) && (int) $raw >= 1000;
    }

    /**
     * Jalankan paginate() dengan per_page terstandar dan pertahankan query string filter.
     */
    public static function paginate(
        EloquentBuilder|QueryBuilder $query,
        ?Request $request = null,
        int $default = self::DEFAULT_PER_PAGE,
        string $pageName = 'page'
    ): LengthAwarePaginator {
        $perPage = self::resolvePerPage($request, $default);

        return $query->paginate($perPage, ['*'], $pageName)->withQueryString();
    }
}
