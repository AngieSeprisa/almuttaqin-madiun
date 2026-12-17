<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use App\Support\MushafMadinah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class PondokRaporKurikulum extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_materi_tampil'];

    public const SUMBER_QURAN_JUZ = 'quran_juz_range';
    public const SUMBER_HADIST    = 'hadist';
    public const SUMBER_MANUAL    = 'manual';

    protected $table = 'pondok_rapor_kurikulums';

    protected $fillable = [
        'kelas_pengajian_id',
        'urutan',
        'pondok_materi_id',
        'nama_materi_tampil',
        'jumlah_halaman',
        'sumber_capaian',
        'juz_awal',
        'juz_akhir',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan'         => 'integer',
            'jumlah_halaman' => 'integer',
            'juz_awal'       => 'integer',
            'juz_akhir'      => 'integer',
            'is_active'      => 'boolean',
        ];
    }

    public function kelasPengajian(): BelongsTo
    {
        return $this->belongsTo(MasterKelasPengajian::class, 'kelas_pengajian_id');
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(PondokMateri::class, 'pondok_materi_id');
    }

    public function getSumberLabelAttribute(): string
    {
        return match ($this->sumber_capaian) {
            self::SUMBER_QURAN_JUZ => $this->juz_awal && $this->juz_akhir
                ? "Capaian Al-Qur'an (Juz {$this->juz_awal}–{$this->juz_akhir})"
                : "Capaian Al-Qur'an",
            self::SUMBER_HADIST => 'Capaian Al-Hadist' . ($this->materi ? ' (' . $this->materi->nama_materi . ')' : ''),
            default             => 'Input Manual',
        };
    }

    /**
     * Hitung jumlah halaman terisi seorang santri berdasarkan data `pondok_capaian_materis`
     * yang sudah di-keyBy('scope_key').
     * Mengembalikan null jika sumber_capaian = 'manual' (tidak menimpa input manual).
     */
    public function hitungHalamanTerisiDariCapaian(Collection $capaianByScope): ?int
    {
        $maxHal = max(0, (int) $this->jumlah_halaman);

        if ($this->sumber_capaian === self::SUMBER_HADIST && $this->pondok_materi_id) {
            $scopeKey = PondokCapaianMateri::scopeKeyForHadist((int) $this->pondok_materi_id);
            $rec = $capaianByScope->get($scopeKey);
            $done = $rec ? (int) $rec->jumlah_selesai : 0;

            return $maxHal > 0 ? min($maxHal, max(0, $done)) : max(0, $done);
        }

        if ($this->sumber_capaian === self::SUMBER_QURAN_JUZ) {
            $materi = $this->materi;
            // Jika tertaut ke paket Al-Qur'an spesifik (Cepatan 1..341 / Lambatan 342..604), hitung halaman persis dalam rentang tersebut
            if ($materi && $materi->isAlQuran() && !empty($materi->paket_quran)) {
                $awal = $materi->effective_halaman_awal;
                $akhir = $materi->effective_halaman_akhir;
                $donePages = [];
                foreach ($capaianByScope as $scopeKey => $rec) {
                    if (!str_starts_with((string) $scopeKey, 'quran_juz_')) {
                        continue;
                    }
                    foreach ((array) ($rec->halaman_selesai ?? []) as $p) {
                        $num = (int) $p;
                        if ($num >= $awal && $num <= $akhir) {
                            $donePages[$num] = true;
                        }
                    }
                }
                $done = count($donePages);

                return $maxHal > 0 ? min($maxHal, $done) : $done;
            }

            $juzAwal = max(1, min(30, (int) ($this->juz_awal ?: 1)));
            $juzAkhir = max($juzAwal, min(30, (int) ($this->juz_akhir ?: 30)));
            $done = 0;
            for ($j = $juzAwal; $j <= $juzAkhir; $j++) {
                $rec = $capaianByScope->get(PondokCapaianMateri::scopeKeyForQuranJuz($j));
                if ($rec) {
                    $done += (int) $rec->jumlah_selesai;
                }
            }

            return $maxHal > 0 ? min($maxHal, max(0, $done)) : max(0, $done);
        }

        return null;
    }

    /**
     * Hitung total halaman Mushaf Madinah untuk rentang juz (misal Juz 18-30).
     */
    public static function hitungHalamanRentangJuz(int $juzAwal, int $juzAkhir): int
    {
        $awal = max(1, min(30, $juzAwal));
        $akhir = max($awal, min(30, $juzAkhir));
        $daftar = MushafMadinah::daftarJuz();
        $total = 0;
        for ($j = $awal; $j <= $akhir; $j++) {
            $total += (int) ($daftar[$j]['jumlah_halaman'] ?? 20);
        }

        return $total;
    }

    /**
     * Template contoh kurikulum standar (sesuai format Laporan Hasil Belajar Santri Kelas Lambatan).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function templateStandarLambatan(): array
    {
        return [
            ['nama' => 'Al Quran : Juz 18-30',       'halaman' => 263, 'sumber' => self::SUMBER_QURAN_JUZ, 'juz_awal' => 18, 'juz_akhir' => 30, 'match_materi' => 'QUR-LMB'],
            ['nama' => 'K. Sholah',                  'halaman' => 151, 'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Sholah'],
            ['nama' => 'K. Sholatin Nawafil',        'halaman' => 98,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Sholatin Nawafil'],
            ['nama' => "K. Da'wat",                  'halaman' => 65,  'sumber' => self::SUMBER_HADIST,    'match_materi' => "K. Da'wat"],
            ['nama' => 'K. Adab',                    'halaman' => 96,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Adab'],
            ['nama' => 'K. Sifati Jannati Wannar',   'halaman' => 84,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Shifatul Jannah'],
            ['nama' => 'K. Janaiz',                  'halaman' => 79,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Janaiz'],
            ['nama' => 'K. Adillah',                 'halaman' => 96,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Adillah'],
            ['nama' => 'K. Soum',                    'halaman' => 98,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Shiyam'],
            ['nama' => 'K. Manasik wal Jihad',       'halaman' => 51,  'sumber' => self::SUMBER_HADIST,    'match_materi' => 'K. Manasik Wal Jihad'],
            ['nama' => 'Materi Kelas Lambatan',      'halaman' => 44,  'sumber' => self::SUMBER_MANUAL],
            ['nama' => 'Materi Pegon Bacaan',        'halaman' => 79,  'sumber' => self::SUMBER_MANUAL],
            ['nama' => 'Tata Krama',                 'halaman' => 60,  'sumber' => self::SUMBER_MANUAL],
        ];
    }
}
