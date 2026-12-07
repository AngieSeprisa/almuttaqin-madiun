<?php

use App\Models\PondokJurnalMengaji;
use App\Models\PondokMateri;
use App\Models\PondokTargetPengajian;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pondok_jurnal_mengajis') || !Schema::hasTable('pondok_target_pengajians')) {
            return;
        }

        $jurnals = PondokJurnalMengaji::with(['materi', 'targetPengajian'])->get();

        foreach ($jurnals as $jurnal) {
            $materi = $jurnal->materi ?: PondokMateri::find($jurnal->pondok_materi_id);
            if (!$materi) {
                continue;
            }

            $tglStr = Carbon::parse($jurnal->tanggal)->toDateString();
            $kelasId = (int) $jurnal->kelas_pengajian_id;
            $materiId = (int) $jurnal->pondok_materi_id;

            // Cari target pengajian yang benar-benar cocok dengan kelas & materi jurnal ini
            $target = PondokTargetPengajian::whereDate('tanggal', $tglStr)
                ->where('kelas_pengajian_id', $kelasId)
                ->where('pondok_materi_id', $materiId)
                ->latest('id')
                ->first();

            if (!$target) {
                $target = PondokTargetPengajian::whereDate('tanggal', '<=', $tglStr)
                    ->where('kelas_pengajian_id', $kelasId)
                    ->where('pondok_materi_id', $materiId)
                    ->orderByDesc('tanggal')
                    ->latest('id')
                    ->first();
            }

            if (!$target) {
                $target = PondokTargetPengajian::where('kelas_pengajian_id', $kelasId)
                    ->where('pondok_materi_id', $materiId)
                    ->orderByDesc('tanggal')
                    ->latest('id')
                    ->first();
            }

            if ($target) {
                $isHadist = $materi->isAlHadist();
                $tHAwal   = $isHadist ? (int) ($target->halaman_awal ?: $target->target_halaman ?: 1) : null;
                $tBAwal   = $isHadist ? (int) ($target->baris_awal ?: $target->target_baris ?: 1) : null;
                $tHAkhir  = $isHadist ? (int) ($target->halaman_akhir ?: $target->target_halaman ?: $tHAwal) : null;
                $tBAkhir  = $isHadist ? (int) ($target->baris_akhir ?: $target->target_baris ?: $tBAwal) : null;

                $cSuratEnd = (int) ($jurnal->capaian_surat_akhir_nomor ?: $jurnal->capaian_surat_nomor);
                $cAyatEnd  = (int) ($jurnal->capaian_ayat_akhir ?: $jurnal->capaian_ayat);

                $newStatus = PondokJurnalMengaji::hitungStatusKetercapaian(
                    $materi->kategori,
                    (int) $target->target_halaman,
                    (int) ($target->target_baris ?? 0),
                    (int) $jurnal->capaian_halaman,
                    (int) ($jurnal->capaian_baris ?? 0),
                    $target->surat_akhir_nomor ?: $target->surat_nomor,
                    $target->ayat_akhir ?: $target->ayat,
                    $cSuratEnd ?: null,
                    $cAyatEnd ?: null,
                    (bool) $jurnal->is_khatam
                );

                $jurnal->update([
                    'target_pengajian_id'      => $target->id,
                    'target_surat_nomor'       => $isHadist ? null : $target->surat_nomor,
                    'target_nama_surat'        => $isHadist ? null : $target->nama_surat,
                    'target_ayat'              => $isHadist ? null : $target->ayat,
                    'target_surat_akhir_nomor' => $isHadist ? null : $target->surat_akhir_nomor,
                    'target_nama_surat_akhir'  => $isHadist ? null : $target->nama_surat_akhir,
                    'target_ayat_akhir'        => $isHadist ? null : $target->ayat_akhir,
                    'target_halaman'           => (int) $target->target_halaman,
                    'target_baris'             => $isHadist ? (int) ($target->target_baris ?? 0) : null,
                    'target_halaman_awal'      => $tHAwal,
                    'target_baris_awal'        => $tBAwal,
                    'target_halaman_akhir'     => $tHAkhir,
                    'target_baris_akhir'       => $tBAkhir,
                    'status_ketercapaian'      => $newStatus,
                ]);
            } elseif ($jurnal->targetPengajian
                && ((int) $jurnal->targetPengajian->pondok_materi_id !== $materiId
                    || (int) $jurnal->targetPengajian->kelas_pengajian_id !== $kelasId)) {
                // Lepaskan tautan yang salah materi/kelas
                $jurnal->update(['target_pengajian_id' => null]);
            }
        }
    }

    public function down(): void
    {
        // Tidak perlu rollback karena hanya menyelaraskan ulang target jurnal dengan Target Pengajian yang sesuai.
    }
};
