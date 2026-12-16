<?php

namespace App\Http\Controllers;

use App\Models\MasterKelasPengajian;
use App\Models\PondokMateri;
use App\Models\PondokRaporKurikulum;
use App\Support\PondokLokasi;
use Illuminate\Http\Request;

class PondokKurikulumController extends Controller
{
    public function index(Request $request)
    {
        $pondokCtx = PondokLokasi::resolveContext(auth()->user());
        $activeLokasi = PondokLokasi::activePondokScopeLokasi(auth()->user());

        if (MasterKelasPengajian::forLokasiPondok($activeLokasi)->count() === 0) {
            MasterKelasPengajian::seedStandar($activeLokasi);
        }

        $kelasList = MasterKelasPengajian::forLokasiPondok($activeLokasi)
            ->orderBy('nama_kelas')
            ->get();

        $selectedKelasId = $request->filled('kelas_pengajian_id')
            ? (int) $request->input('kelas_pengajian_id')
            : ($kelasList->first()?->id ?? 0);

        $selectedKelas = $kelasList->firstWhere('id', $selectedKelasId) ?: $kelasList->first();

        $kurikulumItems = $selectedKelas
            ? PondokRaporKurikulum::with('materi')
                ->where('kelas_pengajian_id', $selectedKelas->id)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
            : collect();

        $kurikulumCounts = PondokRaporKurikulum::whereIn('kelas_pengajian_id', $kelasList->pluck('id'))
            ->selectRaw('kelas_pengajian_id, COUNT(*) as total')
            ->groupBy('kelas_pengajian_id')
            ->pluck('total', 'kelas_pengajian_id');

        $materiQuranList = PondokMateri::where('kategori', PondokMateri::KATEGORI_AL_QURAN)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $materiHadistList = PondokMateri::where('kategori', PondokMateri::KATEGORI_AL_HADIST)
            ->where('is_active', true)
            ->orderBy('nama_materi')
            ->get();

        return view('pondok.kurikulum.index', [
            'pondokCtx'        => $pondokCtx,
            'activeLokasi'     => $activeLokasi,
            'kelasList'        => $kelasList,
            'selectedKelas'    => $selectedKelas,
            'kurikulumItems'   => $kurikulumItems,
            'kurikulumCounts'  => $kurikulumCounts,
            'materiQuranList'  => $materiQuranList,
            'materiHadistList' => $materiHadistList,
        ]);
    }

    public function store(Request $request)
    {
        $isMultiHadist = $request->input('sumber_capaian') === PondokRaporKurikulum::SUMBER_HADIST
            && is_array($request->input('pondok_materi_ids'))
            && count(array_filter($request->input('pondok_materi_ids'))) > 0;

        $validated = $request->validate([
            'kelas_pengajian_id'  => 'required|integer|exists:master_kelas_pengajians,id',
            'sumber_capaian'      => 'required|in:quran_juz_range,hadist,manual',
            'pondok_materi_id'    => 'nullable|integer|exists:pondok_materis,id',
            'pondok_materi_ids'   => 'nullable|array',
            'pondok_materi_ids.*' => 'integer|exists:pondok_materis,id',
            'nama_materi_tampil'  => [$isMultiHadist ? 'nullable' : 'required', 'string', 'max:180'],
            'jumlah_halaman'      => [$isMultiHadist ? 'nullable' : 'required', 'integer', 'min:1', 'max:5000'],
            'juz_awal'            => 'nullable|integer|min:1|max:30',
            'juz_akhir'           => 'nullable|integer|min:1|max:30',
            'urutan'              => 'nullable|integer|min:1|max:999',
        ]);

        $kelas = MasterKelasPengajian::findOrFail($validated['kelas_pengajian_id']);
        PondokLokasi::ensureRecordLokasiAllowed($kelas->lokasi_pondok, auth()->user(), 'kelas pengajian', false);

        $nextUrutan = $validated['urutan']
            ?? ((int) PondokRaporKurikulum::where('kelas_pengajian_id', $kelas->id)->max('urutan') + 1);

        // Mode pilih banyak kitab Al-Hadist sekaligus
        if ($isMultiHadist) {
            $pickedIds = array_values(array_unique(array_map('intval', $validated['pondok_materi_ids'])));
            $materiList = PondokMateri::whereIn('id', $pickedIds)
                ->orderBy('nama_materi')
                ->get();

            // Jika hanya memilih 1 kitab dan user mengisi nama/halaman custom, gunakan nilai custom tersebut
            if ($materiList->count() === 1 && !empty(trim((string) ($validated['nama_materi_tampil'] ?? '')))) {
                $m = $materiList->first();
                PondokRaporKurikulum::create([
                    'kelas_pengajian_id' => $kelas->id,
                    'urutan'             => $nextUrutan,
                    'pondok_materi_id'   => $m->id,
                    'nama_materi_tampil' => trim((string) $validated['nama_materi_tampil']),
                    'jumlah_halaman'     => (int) ($validated['jumlah_halaman'] ?: $m->jumlah_halaman),
                    'sumber_capaian'     => PondokRaporKurikulum::SUMBER_HADIST,
                    'is_active'          => true,
                ]);

                return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kelas->id])
                    ->with('success', 'Materi kurikulum berhasil ditambahkan ke ' . $kelas->nama_kelas . '.');
            }

            $existingMateriIds = PondokRaporKurikulum::where('kelas_pengajian_id', $kelas->id)
                ->whereNotNull('pondok_materi_id')
                ->pluck('pondok_materi_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $added = 0;
            $skipped = 0;
            foreach ($materiList as $m) {
                if (in_array((int) $m->id, $existingMateriIds, true)) {
                    $skipped++;
                    continue;
                }

                PondokRaporKurikulum::create([
                    'kelas_pengajian_id' => $kelas->id,
                    'urutan'             => $nextUrutan++,
                    'pondok_materi_id'   => $m->id,
                    'nama_materi_tampil' => trim((string) $m->nama_materi),
                    'jumlah_halaman'     => max(1, (int) $m->jumlah_halaman),
                    'sumber_capaian'     => PondokRaporKurikulum::SUMBER_HADIST,
                    'is_active'          => true,
                ]);
                $added++;
            }

            $msg = $added > 0
                ? "{$added} kitab Al-Hadist berhasil ditambahkan ke {$kelas->nama_kelas}."
                : "Semua kitab yang dipilih sudah ada di {$kelas->nama_kelas}.";
            if ($added > 0 && $skipped > 0) {
                $msg .= " ({$skipped} kitab dilewati karena sudah terdaftar.)";
            }

            return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kelas->id])
                ->with($added > 0 ? 'success' : 'error', $msg);
        }

        $juzAwal = $validated['sumber_capaian'] === PondokRaporKurikulum::SUMBER_QURAN_JUZ
            ? ($validated['juz_awal'] ?? 1)
            : null;
        $juzAkhir = $validated['sumber_capaian'] === PondokRaporKurikulum::SUMBER_QURAN_JUZ
            ? max((int) $juzAwal, (int) ($validated['juz_akhir'] ?? $juzAwal))
            : null;

        $materiId = $validated['sumber_capaian'] === PondokRaporKurikulum::SUMBER_MANUAL
            ? null
            : ($validated['pondok_materi_id'] ?? null);

        PondokRaporKurikulum::create([
            'kelas_pengajian_id' => $kelas->id,
            'urutan'             => $nextUrutan,
            'pondok_materi_id'   => $materiId,
            'nama_materi_tampil' => trim((string) $validated['nama_materi_tampil']),
            'jumlah_halaman'     => (int) $validated['jumlah_halaman'],
            'sumber_capaian'     => $validated['sumber_capaian'],
            'juz_awal'           => $juzAwal,
            'juz_akhir'          => $juzAkhir,
            'is_active'          => true,
        ]);

        return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kelas->id])
            ->with('success', 'Materi kurikulum berhasil ditambahkan ke ' . $kelas->nama_kelas . '.');
    }

    public function update(Request $request, PondokRaporKurikulum $kurikulum)
    {
        $kelas = $kurikulum->kelasPengajian;
        if ($kelas) {
            PondokLokasi::ensureRecordLokasiAllowed($kelas->lokasi_pondok, auth()->user(), 'kelas pengajian', false);
        }

        $validated = $request->validate([
            'sumber_capaian'     => 'required|in:quran_juz_range,hadist,manual',
            'pondok_materi_id'   => 'nullable|integer|exists:pondok_materis,id',
            'nama_materi_tampil' => 'required|string|max:180',
            'jumlah_halaman'     => 'required|integer|min:1|max:5000',
            'juz_awal'           => 'nullable|integer|min:1|max:30',
            'juz_akhir'          => 'nullable|integer|min:1|max:30',
            'urutan'             => 'required|integer|min:1|max:999',
        ]);

        $juzAwal = $validated['sumber_capaian'] === PondokRaporKurikulum::SUMBER_QURAN_JUZ
            ? ($validated['juz_awal'] ?? 1)
            : null;
        $juzAkhir = $validated['sumber_capaian'] === PondokRaporKurikulum::SUMBER_QURAN_JUZ
            ? max((int) $juzAwal, (int) ($validated['juz_akhir'] ?? $juzAwal))
            : null;

        $materiId = $validated['sumber_capaian'] === PondokRaporKurikulum::SUMBER_MANUAL
            ? null
            : ($validated['pondok_materi_id'] ?? null);

        $kurikulum->update([
            'urutan'             => (int) $validated['urutan'],
            'pondok_materi_id'   => $materiId,
            'nama_materi_tampil' => trim($validated['nama_materi_tampil']),
            'jumlah_halaman'     => (int) $validated['jumlah_halaman'],
            'sumber_capaian'     => $validated['sumber_capaian'],
            'juz_awal'           => $juzAwal,
            'juz_akhir'          => $juzAkhir,
        ]);

        return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kurikulum->kelas_pengajian_id])
            ->with('success', 'Materi kurikulum berhasil diperbarui.');
    }

    public function destroy(PondokRaporKurikulum $kurikulum)
    {
        $kelas = $kurikulum->kelasPengajian;
        if ($kelas) {
            PondokLokasi::ensureRecordLokasiAllowed($kelas->lokasi_pondok, auth()->user(), 'kelas pengajian', false);
        }

        $kelasId = $kurikulum->kelas_pengajian_id;
        $kurikulum->delete();

        return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kelasId])
            ->with('success', 'Materi kurikulum berhasil dihapus.');
    }

    public function copyFromKelas(Request $request)
    {
        $validated = $request->validate([
            'source_kelas_id' => 'required|integer|exists:master_kelas_pengajians,id',
            'target_kelas_id' => 'required|integer|exists:master_kelas_pengajians,id|different:source_kelas_id',
            'replace_existing' => 'nullable|boolean',
        ]);

        $sourceKelas = MasterKelasPengajian::findOrFail($validated['source_kelas_id']);
        $targetKelas = MasterKelasPengajian::findOrFail($validated['target_kelas_id']);

        PondokLokasi::ensureRecordLokasiAllowed($sourceKelas->lokasi_pondok, auth()->user(), 'kelas pengajian', false);
        PondokLokasi::ensureRecordLokasiAllowed($targetKelas->lokasi_pondok, auth()->user(), 'kelas pengajian', false);

        $sourceItems = PondokRaporKurikulum::where('kelas_pengajian_id', $sourceKelas->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if ($sourceItems->isEmpty()) {
            return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $targetKelas->id])
                ->with('error', "Kurikulum pada {$sourceKelas->nama_kelas} masih kosong.");
        }

        if ($request->boolean('replace_existing')) {
            PondokRaporKurikulum::where('kelas_pengajian_id', $targetKelas->id)->delete();
            $nextUrutan = 1;
        } else {
            $nextUrutan = (int) PondokRaporKurikulum::where('kelas_pengajian_id', $targetKelas->id)->max('urutan') + 1;
        }

        $copied = 0;
        foreach ($sourceItems as $item) {
            PondokRaporKurikulum::create([
                'kelas_pengajian_id' => $targetKelas->id,
                'urutan'             => $nextUrutan++,
                'pondok_materi_id'   => $item->pondok_materi_id,
                'nama_materi_tampil' => $item->nama_materi_tampil,
                'jumlah_halaman'     => $item->jumlah_halaman,
                'sumber_capaian'     => $item->sumber_capaian,
                'juz_awal'           => $item->juz_awal,
                'juz_akhir'          => $item->juz_akhir,
                'is_active'          => true,
            ]);
            $copied++;
        }

        return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $targetKelas->id])
            ->with('success', "{$copied} materi berhasil disalin dari {$sourceKelas->nama_kelas} ke {$targetKelas->nama_kelas}.");
    }

    public function seedLambatan(Request $request)
    {
        $validated = $request->validate([
            'kelas_pengajian_id' => 'required|integer|exists:master_kelas_pengajians,id',
        ]);

        $kelas = MasterKelasPengajian::findOrFail($validated['kelas_pengajian_id']);
        PondokLokasi::ensureRecordLokasiAllowed($kelas->lokasi_pondok, auth()->user(), 'kelas pengajian', false);

        $allMateris = PondokMateri::where('is_active', true)->get();
        $nextUrutan = (int) PondokRaporKurikulum::where('kelas_pengajian_id', $kelas->id)->max('urutan') + 1;
        $existingNames = PondokRaporKurikulum::where('kelas_pengajian_id', $kelas->id)
            ->pluck('nama_materi_tampil')
            ->map(fn ($v) => mb_strtolower(trim((string) $v)))
            ->all();

        $added = 0;
        foreach (PondokRaporKurikulum::templateStandarLambatan() as $tpl) {
            if (in_array(mb_strtolower($tpl['nama']), $existingNames, true)) {
                continue;
            }

            $matchedMateri = null;
            if (!empty($tpl['match_materi'])) {
                $needle = mb_strtolower($tpl['match_materi']);
                $matchedMateri = $allMateris->first(function (PondokMateri $m) use ($needle) {
                    return mb_strtolower((string) $m->kode_materi) === $needle
                        || mb_strtolower(trim((string) $m->nama_materi)) === $needle;
                });
            }

            PondokRaporKurikulum::create([
                'kelas_pengajian_id' => $kelas->id,
                'urutan'             => $nextUrutan++,
                'pondok_materi_id'   => $matchedMateri?->id,
                'nama_materi_tampil' => $tpl['nama'],
                'jumlah_halaman'     => $tpl['halaman'],
                'sumber_capaian'     => $tpl['sumber'],
                'juz_awal'           => $tpl['juz_awal'] ?? null,
                'juz_akhir'          => $tpl['juz_akhir'] ?? null,
                'is_active'          => true,
            ]);
            $added++;
        }

        return redirect()->route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $kelas->id])
            ->with('success', $added > 0
                ? "{$added} materi kurikulum standar berhasil ditambahkan ke {$kelas->nama_kelas}."
                : "Semua materi template standar sudah ada di {$kelas->nama_kelas}.");
    }
}
