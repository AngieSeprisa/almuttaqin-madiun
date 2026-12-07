<?php

namespace App\Services;

use App\Http\Controllers\SekolahController;
use App\Models\Classroom;
use App\Models\EraporPeriode;
use Illuminate\Support\Facades\DB;

class EraporAbsensiSyncService
{
    /**
     * Hitung rekap ketidakhadiran (Sakit, Izin, Tanpa Keterangan) per siswa dalam satuan HARI
     * dari tabel `jurnals` & `jurnal_absensis` selama periode semester aktif.
     *
     * Jika dalam 1 hari seorang siswa tercatat tidak hadir di beberapa jam pelajaran,
     * sistem menghitungnya sebagai 1 hari (berdasarkan tanggal unik) agar akurat di rapor.
     *
     * @param  array<int, int>  $siswaIds
     * @return array<int, array{sakit: int, izin: int, tanpa_keterangan: int}>
     */
    public function countAttendanceForClassroom(EraporPeriode $periode, Classroom $classroom, array $siswaIds): array
    {
        $result = [];
        foreach ($siswaIds as $sid) {
            $result[(int) $sid] = [
                'sakit'            => 0,
                'izin'             => 0,
                'tanpa_keterangan' => 0,
            ];
        }

        if (empty($siswaIds)) {
            return $result;
        }

        $classVariants = SekolahController::getEquivalentClassNames($classroom->nama_kelas);

        $query = DB::table('jurnal_absensis as ja')
            ->join('jurnals as j', 'j.id', '=', 'ja.jurnal_id')
            ->whereIn('ja.siswa_id', $siswaIds)
            ->whereIn('ja.status', ['sakit', 'izin', 'alpa'])
            ->select(['ja.siswa_id', 'ja.status', 'j.tanggal']);

        if ($periode->lembaga_id) {
            $query->where(function ($q) use ($periode) {
                $q->where('j.lembaga_id', $periode->lembaga_id)
                  ->orWhereNull('j.lembaga_id');
            });
        }

        if (!empty($classVariants)) {
            $query->whereIn('j.kelas', $classVariants);
        }

        if ($periode->tanggal_mulai && $periode->tanggal_selesai) {
            $query->whereBetween('j.tanggal', [
                $periode->tanggal_mulai->toDateString(),
                $periode->tanggal_selesai->toDateString(),
            ]);
        } else {
            $semAliases = $periode->isGenap()
                ? ['Genap', 'genap', '2']
                : ['Ganjil', 'ganjil', 'Gasal', 'gasal', '1'];
            $query->where('j.tahun_pelajaran', $periode->tahun_ajaran)
                ->whereIn('j.semester', $semAliases);
        }

        $rows = $query->get();

        // Tentukan 1 status dominan per (siswa_id, tanggal): prioritas sakit > izin > alpa
        $priority = ['sakit' => 3, 'izin' => 2, 'alpa' => 1];
        $dailyStatus = [];

        foreach ($rows as $row) {
            $sid = (int) $row->siswa_id;
            $dateKey = substr((string) $row->tanggal, 0, 10);
            $st = strtolower((string) $row->status);
            if (!isset($priority[$st])) {
                continue;
            }

            if (!isset($dailyStatus[$sid][$dateKey]) || $priority[$st] > $priority[$dailyStatus[$sid][$dateKey]]) {
                $dailyStatus[$sid][$dateKey] = $st;
            }
        }

        foreach ($dailyStatus as $sid => $dates) {
            foreach ($dates as $st) {
                if ($st === 'sakit') {
                    $result[$sid]['sakit']++;
                } elseif ($st === 'izin') {
                    $result[$sid]['izin']++;
                } elseif ($st === 'alpa') {
                    $result[$sid]['tanpa_keterangan']++;
                }
            }
        }

        return $result;
    }
}
