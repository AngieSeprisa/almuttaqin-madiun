<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memulihkan jenjang siswa & pendaftaran yang terlanjur menjadi 'Reguler'
     * berdasarkan kelas formal di tabel classrooms, pola kelas/kamar SMP/SMA,
     * serta menyinkronkan jenjang formal antara siswas dan pendaftarans.
     */
    public function up(): void
    {
        if (! Schema::hasTable('siswas') || ! Schema::hasColumn('siswas', 'jenjang')) {
            return;
        }

        $normalizeKelas = static function (?string $kelas): string {
            $clean = strtolower(trim((string) $kelas));
            $clean = preg_replace('/^kelas\s+/i', '', $clean) ?? $clean;

            return preg_replace('/[\s\-_]+/', '', $clean) ?? $clean;
        };

        $isRegulerOrEmpty = static function (?string $jenjang): bool {
            $v = strtolower(trim((string) $jenjang));

            return $v === '' || in_array($v, ['reguler', 'pondok', 'yayasan'], true);
        };

        // 1. Peta nama_kelas unik -> jenjang formal dari tabel classrooms
        $classroomJenjangMap = [];
        $ambiguousKeys = [];
        if (Schema::hasTable('classrooms') && Schema::hasColumn('classrooms', 'nama_kelas')) {
            $lembagas = Schema::hasTable('lembagas')
                ? DB::table('lembagas')->get()->keyBy('id')
                : collect();

            foreach (DB::table('classrooms')->get() as $cls) {
                $key = $normalizeKelas($cls->nama_kelas ?? null);
                if ($key === '') {
                    continue;
                }

                $jenjangKey = null;
                if (! empty($cls->lembaga_id) && $lembagas->has($cls->lembaga_id)) {
                    $lem = $lembagas->get($cls->lembaga_id);
                    $kode = strtolower(trim((string) ($lem->kode ?? '')));
                    if (! in_array($kode, ['', 'yayasan', 'pondok'], true)) {
                        $jenjangKey = trim((string) (($lem->singkatan ?? '') ?: strtoupper($kode)));
                    }
                }
                if (! $jenjangKey && ! $isRegulerOrEmpty($cls->jenjang ?? null)) {
                    $jenjangKey = trim((string) $cls->jenjang);
                }
                if (! $jenjangKey) {
                    continue;
                }

                if (isset($classroomJenjangMap[$key]) && strcasecmp($classroomJenjangMap[$key], $jenjangKey) !== 0) {
                    $ambiguousKeys[$key] = true;
                } else {
                    $classroomJenjangMap[$key] = $jenjangKey;
                }
            }
            foreach (array_keys($ambiguousKeys) as $dupKey) {
                unset($classroomJenjangMap[$dupKey]);
            }
        }

        $inferFromKelasKamar = static function (?string $kelas, ?string $kamar) use ($normalizeKelas, $classroomJenjangMap): ?string {
            $kelasKey = $normalizeKelas($kelas);
            if ($kelasKey !== '' && isset($classroomJenjangMap[$kelasKey])) {
                return $classroomJenjangMap[$kelasKey];
            }

            $text = trim(($kelas ?? '').' '.($kamar ?? ''));
            if ($text === '') {
                return null;
            }

            if (preg_match('/(?<![0-9])(10|11|12)(?=[a-z\-\s]|$)/i', $text) ||
                preg_match('/\b(kelas\s*)?(x|xi|xii)(?=[\-\s][a-z0-9]|\s*$)/i', $text) ||
                preg_match('/(kelas|kamar\s*kelas)\s*(10|11|12)\b/i', $text)) {
                return 'SMA';
            }

            if (preg_match('/(?<![0-9])(7|8|9)(?=[a-z\-\s]|$)/i', $text) ||
                preg_match('/\b(kelas\s*)?(vii|viii|ix)(?=[a-z\-\s]|$)/i', $text) ||
                preg_match('/(kelas|kamar\s*kelas)\s*[789]/i', $text)) {
                return 'SMP';
            }

            return null;
        };

        $hasPendaftarans = Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'jenjang');
        $hasPendaftaranKelas = $hasPendaftarans && Schema::hasColumn('pendaftarans', 'kelas');
        $pendaftaranCols = $hasPendaftaranKelas ? ['id', 'jenjang', 'kelas'] : ['id', 'jenjang'];

        $pendaftaranById = $hasPendaftarans
            ? DB::table('pendaftarans')->select($pendaftaranCols)->get()->keyBy('id')
            : collect();

        $siswaCols = ['id', 'jenjang'];
        foreach (['kelas', 'kamar', 'pendaftaran_id'] as $col) {
            if (Schema::hasColumn('siswas', $col)) {
                $siswaCols[] = $col;
            }
        }

        foreach (DB::table('siswas')->select($siswaCols)->get() as $s) {
            $pendaftaranId = $s->pendaftaran_id ?? null;
            $p = (! empty($pendaftaranId) && $pendaftaranById->has($pendaftaranId))
                ? $pendaftaranById->get($pendaftaranId)
                : null;

            $siswaJenjang = trim((string) ($s->jenjang ?? ''));
            $pendaftaranJenjang = trim((string) ($p->jenjang ?? ''));

            if ($isRegulerOrEmpty($siswaJenjang)) {
                $targetJenjang = null;
                if ($p && ! $isRegulerOrEmpty($pendaftaranJenjang)) {
                    $targetJenjang = $pendaftaranJenjang;
                } else {
                    $kelasSiswa = trim((string) ($s->kelas ?? ''));
                    $kelasPendaftaran = $hasPendaftaranKelas ? trim((string) ($p->kelas ?? '')) : '';
                    $kelasRef = $kelasSiswa !== '' ? $kelasSiswa : ($kelasPendaftaran !== '' ? $kelasPendaftaran : null);
                    $targetJenjang = $inferFromKelasKamar($kelasRef, $s->kamar ?? null);
                }

                if ($targetJenjang !== null) {
                    DB::table('siswas')->where('id', $s->id)->update(['jenjang' => $targetJenjang]);
                    if ($p && $isRegulerOrEmpty($pendaftaranJenjang)) {
                        DB::table('pendaftarans')->where('id', $p->id)->update(['jenjang' => $targetJenjang]);
                    }
                }
            } elseif ($p && $isRegulerOrEmpty($pendaftaranJenjang)) {
                // Sinkronkan pendaftaran yang masih Reguler/kosong ke jenjang formal pada siswas
                DB::table('pendaftarans')->where('id', $p->id)->update(['jenjang' => $siswaJenjang]);
            }
        }
    }

    public function down(): void
    {
        // Data repair non-destructive; tidak perlu rollback.
    }
};
