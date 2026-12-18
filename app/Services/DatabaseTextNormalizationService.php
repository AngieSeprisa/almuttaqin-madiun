<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerSiswa;
use App\Models\EraporCatatanWali;
use App\Models\EraporMapelMapping;
use App\Models\EraporNilai;
use App\Models\EraporNilaiEkskul;
use App\Models\EraporPeriode;
use App\Models\EraporTujuanPembelajaran;
use App\Models\Jurnal;
use App\Models\JurnalAbsensi;
use App\Models\JurnalEkskul;
use App\Models\JurnalEkskulAbsensi;
use App\Models\Kamar;
use App\Models\MasterDevice;
use App\Models\MasterKelasPengajian;
use App\Models\MasterSesi;
use App\Models\MataPelajaran;
use App\Models\Pelanggaran;
use App\Models\Pendaftaran;
use App\Models\PenerimaanGelombang;
use App\Models\PenerimaanSantri;
use App\Models\PerizinanHaid;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PerizinanSambangEvent;
use App\Models\PermissionTemplate;
use App\Models\PerpustakaanBuku;
use App\Models\PerpustakaanPeminjaman;
use App\Models\PondokJurnalAbsensi;
use App\Models\PondokJurnalMengaji;
use App\Models\PondokMateri;
use App\Models\PondokRapor;
use App\Models\PondokRaporKurikulum;
use App\Models\PondokRaporMateri;
use App\Models\PondokRaporPeriode;
use App\Models\PondokTargetPengajian;
use App\Models\PresensiGuru;
use App\Models\PresensiSantri;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\UjianBeritaAcara;
use App\Models\UjianDaftarHadir;
use App\Models\UjianSesiJam;
use App\Models\User;
use App\Support\TextNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseTextNormalizationService
{
    /**
     * Daftar seluruh model yang memiliki konfigurasi normalisasi teks.
     *
     * @return array<int, class-string>
     */
    public static function targetModels(): array
    {
        return [
            Siswa::class,
            Pendaftaran::class,
            User::class,
            PenerimaanSantri::class,
            PenerimaanGelombang::class,
            Classroom::class,
            MataPelajaran::class,
            EraporMapelMapping::class,
            Ekstrakurikuler::class,
            EkstrakurikulerSiswa::class,
            Jurnal::class,
            JurnalAbsensi::class,
            JurnalEkskul::class,
            JurnalEkskulAbsensi::class,
            Ujian::class,
            UjianBeritaAcara::class,
            UjianDaftarHadir::class,
            UjianSesiJam::class,
            EraporNilai::class,
            EraporCatatanWali::class,
            EraporNilaiEkskul::class,
            EraporPeriode::class,
            Kamar::class,
            MasterKelasPengajian::class,
            PondokMateri::class,
            PondokTargetPengajian::class,
            PondokJurnalMengaji::class,
            PondokJurnalAbsensi::class,
            PondokRapor::class,
            PondokRaporKurikulum::class,
            PondokRaporMateri::class,
            PondokRaporPeriode::class,
            PerizinanSambang::class,
            PerizinanSambangEvent::class,
            PerizinanSakit::class,
            PerizinanHaid::class,
            Pelanggaran::class,
            PerpustakaanBuku::class,
            PerpustakaanPeminjaman::class,
            MasterDevice::class,
            MasterSesi::class,
            PresensiGuru::class,
            PresensiSantri::class,
            PermissionTemplate::class,
        ];
    }

    /**
     * Jalankan normalisasi batch pada seluruh tabel terdaftar.
     *
     * @return array<string, int> Peta nama tabel => jumlah baris yang dirapikan.
     */
    public function run(bool $dryRun = false): array
    {
        $summary = [];

        foreach (self::targetModels() as $modelClass) {
            /** @var \Illuminate\Database\Eloquent\Model $instance */
            $instance = new $modelClass();
            $table = $instance->getTable();
            $pk = $instance->getKeyName();

            if (!Schema::hasTable($table)) {
                continue;
            }

            $titleCols = array_values(array_filter(
                method_exists($instance, 'getTitleCaseAttributes') ? $instance->getTitleCaseAttributes() : [],
                fn (string $c) => Schema::hasColumn($table, $c)
            ));
            $sentenceCols = array_values(array_filter(
                method_exists($instance, 'getSentenceCaseAttributes') ? $instance->getSentenceCaseAttributes() : [],
                fn (string $c) => Schema::hasColumn($table, $c)
            ));

            if (empty($titleCols) && empty($sentenceCols)) {
                continue;
            }

            $selectCols = array_values(array_unique(array_merge([$pk], $titleCols, $sentenceCols)));
            $updatedCount = 0;

            DB::table($table)
                ->select($selectCols)
                ->orderBy($pk)
                ->chunkById(200, function ($rows) use ($table, $pk, $titleCols, $sentenceCols, $dryRun, &$updatedCount): void {
                    foreach ($rows as $row) {
                        $updates = [];

                        foreach ($titleCols as $col) {
                            $raw = $row->{$col};
                            if (!is_string($raw) || trim($raw) === '') {
                                continue;
                            }
                            $norm = TextNormalizer::titleCase($raw);
                            if ($norm !== $raw) {
                                $updates[$col] = $norm;
                            }
                        }

                        foreach ($sentenceCols as $col) {
                            $raw = $row->{$col};
                            if (!is_string($raw) || trim($raw) === '') {
                                continue;
                            }
                            $norm = TextNormalizer::sentenceCase($raw);
                            if ($norm !== $raw) {
                                $updates[$col] = $norm;
                            }
                        }

                        if (!empty($updates)) {
                            $updatedCount++;
                            if (!$dryRun) {
                                try {
                                    DB::table($table)->where($pk, $row->{$pk})->update($updates);
                                } catch (\Throwable $e) {
                                    // Abaikan secara aman jika ada tabrakan unique constraint langka
                                }
                            }
                        }
                    }
                }, $pk);

            $summary[$table] = $updatedCount;
        }

        // Tangani juga Tujuan Pembelajaran e-Rapor (mode klausa TP)
        $tpTable = (new EraporTujuanPembelajaran())->getTable();
        if (Schema::hasTable($tpTable) && Schema::hasColumn($tpTable, 'deskripsi')) {
            $tpUpdated = 0;
            DB::table($tpTable)
                ->select(['id', 'deskripsi'])
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($tpTable, $dryRun, &$tpUpdated): void {
                    foreach ($rows as $row) {
                        $raw = $row->deskripsi;
                        if (!is_string($raw) || trim($raw) === '') {
                            continue;
                        }
                        $norm = EraporTujuanPembelajaran::normalizeDeskripsi($raw);
                        if ($norm !== $raw) {
                            $tpUpdated++;
                            if (!$dryRun) {
                                try {
                                    DB::table($tpTable)->where('id', $row->id)->update(['deskripsi' => $norm]);
                                } catch (\Throwable $e) {
                                    // Abaikan aman
                                }
                            }
                        }
                    }
                });
            $summary[$tpTable] = $tpUpdated;
        }

        return $summary;
    }
}
