<?php

namespace App\Http\Controllers;

use App\Models\MasterKelasPengajian;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PondokJurnalAbsensi;
use App\Models\PondokJurnalMengaji;
use App\Models\PondokMateri;
use App\Models\PondokTargetPengajian;
use App\Models\Siswa;
use App\Models\User;
use App\Support\MushafMadinah;
use App\Support\PondokLokasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PondokPengajianController extends Controller
{
    /* ======================================================================
     * 1. SUBMENU DAFTAR MATERI PONDOK (AL-QUR'AN & AL-HADIST)
     * ====================================================================== */

    public function materiIndex(Request $request)
    {
        $query = PondokMateri::query();

        if ($request->filled('kategori') && in_array($request->kategori, [PondokMateri::KATEGORI_AL_QURAN, PondokMateri::KATEGORI_AL_HADIST], true)) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('nama_materi', 'like', "%{$s}%")
                  ->orWhere('kode_materi', 'like', "%{$s}%")
                  ->orWhere('keterangan', 'like', "%{$s}%");
            });
        }

        $materis = $query->orderBy('kategori')->orderBy('id')->get();

        $totalMateri    = PondokMateri::count();
        $totalQuran     = PondokMateri::where('kategori', PondokMateri::KATEGORI_AL_QURAN)->count();
        $totalHadist    = PondokMateri::where('kategori', PondokMateri::KATEGORI_AL_HADIST)->count();
        $paketQuranList = MushafMadinah::daftarPaketQuran();

        return view('pondok.materi', compact(
            'materis',
            'totalMateri',
            'totalQuran',
            'totalHadist',
            'paketQuranList'
        ));
    }

    public function muatStandarMateri()
    {
        $added = PondokMateri::seedStandar();

        if ($added > 0) {
            return redirect()->route('pondok.materi.index')
                ->with('success', "{$added} materi standar pondok berhasil dimuat.");
        }

        return redirect()->route('pondok.materi.index')
            ->with('success', 'Seluruh materi standar pondok sudah tersedia.');
    }

    public function storeMateri(Request $request)
    {
        $validated = $request->validate([
            'kode_materi'    => ['nullable', 'string', 'max:50'],
            'nama_materi'    => ['required', 'string', 'max:150'],
            'kategori'       => ['required', Rule::in([PondokMateri::KATEGORI_AL_QURAN, PondokMateri::KATEGORI_AL_HADIST])],
            'paket_quran'    => ['nullable', 'string', 'max:30'],
            'halaman_awal'   => ['nullable', 'integer', 'min:1', 'max:604'],
            'halaman_akhir'  => ['nullable', 'integer', 'min:1', 'max:9999'],
            'jumlah_halaman' => ['nullable', 'integer', 'min:1'],
            'jumlah_baris'   => ['nullable', 'integer', 'min:0'],
            'keterangan'     => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_materi.required' => 'Nama materi wajib diisi.',
            'kategori.required'    => 'Kategori materi wajib dipilih.',
        ]);

        if ($validated['kategori'] === PondokMateri::KATEGORI_AL_HADIST && ($validated['jumlah_baris'] === null || $validated['jumlah_baris'] === '')) {
            return back()->withInput()->with('error', 'Untuk kategori Al-Hadist, jumlah baris wajib diisi.');
        }

        $paketQuran   = null;
        $halamanAwal  = 1;
        $halamanAkhir = 604;
        $jmlHalaman   = 604;

        if ($validated['kategori'] === PondokMateri::KATEGORI_AL_QURAN) {
            $paketList = MushafMadinah::daftarPaketQuran();
            $reqPaket  = $validated['paket_quran'] ?? null;

            if ($reqPaket && isset($paketList[$reqPaket])) {
                $paketQuran   = $reqPaket;
                $halamanAwal  = $paketList[$reqPaket]['halaman_awal'];
                $halamanAkhir = $paketList[$reqPaket]['halaman_akhir'];
                $jmlHalaman   = !empty($validated['jumlah_halaman'])
                    ? (int) $validated['jumlah_halaman']
                    : $paketList[$reqPaket]['jumlah_halaman'];
            } elseif (!empty($validated['halaman_awal']) && !empty($validated['halaman_akhir'])) {
                $paketQuran   = $reqPaket ?: MushafMadinah::PAKET_KUSTOM;
                $halamanAwal  = max(1, min(604, (int) $validated['halaman_awal']));
                $halamanAkhir = max($halamanAwal, min(604, (int) $validated['halaman_akhir']));
                $jmlHalaman   = !empty($validated['jumlah_halaman'])
                    ? (int) $validated['jumlah_halaman']
                    : ($halamanAkhir - $halamanAwal + 1);
            } else {
                $namaLower = mb_strtolower(trim($validated['nama_materi']));
                if (str_contains($namaLower, 'cepatan')) {
                    $paketQuran   = MushafMadinah::PAKET_CEPATAN;
                    $halamanAwal  = 1;
                    $halamanAkhir = 341;
                    $jmlHalaman   = !empty($validated['jumlah_halaman']) ? (int) $validated['jumlah_halaman'] : 341;
                } elseif (str_contains($namaLower, 'lambatan')) {
                    $paketQuran   = MushafMadinah::PAKET_LAMBATAN;
                    $halamanAwal  = 342;
                    $halamanAkhir = 604;
                    $jmlHalaman   = !empty($validated['jumlah_halaman']) ? (int) $validated['jumlah_halaman'] : 263;
                } else {
                    $paketQuran   = MushafMadinah::PAKET_REGULER;
                    $halamanAwal  = 1;
                    $halamanAkhir = 604;
                    $jmlHalaman   = !empty($validated['jumlah_halaman']) ? (int) $validated['jumlah_halaman'] : MushafMadinah::TOTAL_HALAMAN;
                }
            }
        } else {
            $jmlHalaman   = !empty($validated['jumlah_halaman']) ? (int) $validated['jumlah_halaman'] : 1;
            $halamanAwal  = 1;
            $halamanAkhir = $jmlHalaman;
        }

        $prefix = $validated['kategori'] === PondokMateri::KATEGORI_AL_HADIST ? 'HAD' : 'QUR';
        $kode = !empty($validated['kode_materi'])
            ? strtoupper(trim($validated['kode_materi']))
            : sprintf('%s-%02d', $prefix, PondokMateri::where('kategori', $validated['kategori'])->count() + 1);

        PondokMateri::create([
            'kode_materi'    => $kode,
            'nama_materi'    => trim($validated['nama_materi']),
            'kategori'       => $validated['kategori'],
            'paket_quran'    => $paketQuran,
            'halaman_awal'   => $halamanAwal,
            'halaman_akhir'  => $halamanAkhir,
            'jumlah_halaman' => $jmlHalaman,
            'jumlah_baris'   => $validated['kategori'] === PondokMateri::KATEGORI_AL_HADIST ? (int) ($validated['jumlah_baris'] ?? 0) : null,
            'keterangan'     => $validated['keterangan'] ?? null,
            'is_active'      => true,
        ]);

        return redirect()->route('pondok.materi.index')
            ->with('success', 'Materi pondok "' . trim($validated['nama_materi']) . '" berhasil ditambahkan.');
    }

    public function updateMateri(Request $request, PondokMateri $materi)
    {
        $validated = $request->validate([
            'kode_materi'    => ['nullable', 'string', 'max:50'],
            'nama_materi'    => ['required', 'string', 'max:150'],
            'kategori'       => ['required', Rule::in([PondokMateri::KATEGORI_AL_QURAN, PondokMateri::KATEGORI_AL_HADIST])],
            'paket_quran'    => ['nullable', 'string', 'max:30'],
            'halaman_awal'   => ['nullable', 'integer', 'min:1', 'max:604'],
            'halaman_akhir'  => ['nullable', 'integer', 'min:1', 'max:9999'],
            'jumlah_halaman' => ['nullable', 'integer', 'min:1'],
            'jumlah_baris'   => ['nullable', 'integer', 'min:0'],
            'keterangan'     => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['kategori'] === PondokMateri::KATEGORI_AL_HADIST && ($validated['jumlah_baris'] === null || $validated['jumlah_baris'] === '')) {
            return back()->withInput()->with('error', 'Untuk kategori Al-Hadist, jumlah baris wajib diisi.');
        }

        $paketQuran   = null;
        $halamanAwal  = 1;
        $halamanAkhir = 604;
        $jmlHalaman   = (int) ($validated['jumlah_halaman'] ?? $materi->jumlah_halaman);

        if ($validated['kategori'] === PondokMateri::KATEGORI_AL_QURAN) {
            $paketList = MushafMadinah::daftarPaketQuran();
            $reqPaket  = $validated['paket_quran'] ?? null;

            if ($reqPaket && isset($paketList[$reqPaket])) {
                $paketQuran   = $reqPaket;
                $halamanAwal  = $paketList[$reqPaket]['halaman_awal'];
                $halamanAkhir = $paketList[$reqPaket]['halaman_akhir'];
                $jmlHalaman   = !empty($validated['jumlah_halaman'])
                    ? (int) $validated['jumlah_halaman']
                    : $paketList[$reqPaket]['jumlah_halaman'];
            } elseif (!empty($validated['halaman_awal']) && !empty($validated['halaman_akhir'])) {
                $paketQuran   = $reqPaket ?: MushafMadinah::PAKET_KUSTOM;
                $halamanAwal  = max(1, min(604, (int) $validated['halaman_awal']));
                $halamanAkhir = max($halamanAwal, min(604, (int) $validated['halaman_akhir']));
                $jmlHalaman   = !empty($validated['jumlah_halaman'])
                    ? (int) $validated['jumlah_halaman']
                    : ($halamanAkhir - $halamanAwal + 1);
            } else {
                $paketQuran   = $materi->paket_quran ?: MushafMadinah::PAKET_REGULER;
                $halamanAwal  = $materi->effective_halaman_awal;
                $halamanAkhir = $materi->effective_halaman_akhir;
            }
        } else {
            $halamanAwal  = 1;
            $halamanAkhir = $jmlHalaman;
        }

        $materi->update([
            'kode_materi'    => !empty($validated['kode_materi']) ? strtoupper(trim($validated['kode_materi'])) : $materi->kode_materi,
            'nama_materi'    => trim($validated['nama_materi']),
            'kategori'       => $validated['kategori'],
            'paket_quran'    => $paketQuran,
            'halaman_awal'   => $halamanAwal,
            'halaman_akhir'  => $halamanAkhir,
            'jumlah_halaman' => $jmlHalaman,
            'jumlah_baris'   => $validated['kategori'] === PondokMateri::KATEGORI_AL_HADIST ? (int) ($validated['jumlah_baris'] ?? 0) : null,
            'keterangan'     => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('pondok.materi.index')
            ->with('success', 'Data materi "' . $materi->nama_materi . '" berhasil diperbarui.');
    }

    public function destroyMateri(PondokMateri $materi)
    {
        $nama = $materi->nama_materi;
        $materi->delete();

        return redirect()->route('pondok.materi.index')
            ->with('success', 'Materi "' . $nama . '" berhasil dihapus.');
    }

    /* ======================================================================
     * 2. SUBMENU TARGET PENGAJIAN (PER TANGGAL UNTUK MASING-MASING KELAS)
     * ====================================================================== */

    protected function ensureKelasPengajianInScope(int $kelasId): MasterKelasPengajian
    {
        $kelas = MasterKelasPengajian::findOrFail($kelasId);
        PondokLokasi::ensureRecordLokasiAllowed($kelas->lokasi_pondok, Auth::user(), 'kelas pengajian', false);

        return $kelas;
    }

    public function targetIndex(Request $request)
    {
        $activeLokasi = PondokLokasi::activePondokScopeLokasi(Auth::user());

        if (MasterKelasPengajian::count() === 0) {
            MasterKelasPengajian::seedStandar();
        }

        $kelasList   = MasterKelasPengajian::forLokasiPondok($activeLokasi)->orderBy('id')->get();
        $materiList  = PondokMateri::where('is_active', true)->orderBy('kategori')->orderBy('id')->get();
        $daftarSurat = MushafMadinah::daftarSurat();
        $sesiList    = MushafMadinah::daftarSesiPengajian();

        $query = PondokTargetPengajian::with(['kelasPengajian', 'materi', 'jurnals']);
        if ($activeLokasi !== null) {
            $query->whereHas('kelasPengajian', fn ($qk) => $qk->forLokasiPondok($activeLokasi));
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        if ($request->filled('kelas_pengajian_id')) {
            $query->where('kelas_pengajian_id', $request->kelas_pengajian_id);
        }

        if ($request->filled('kategori') && in_array($request->kategori, [PondokMateri::KATEGORI_AL_QURAN, PondokMateri::KATEGORI_AL_HADIST], true)) {
            $kat = $request->kategori;
            $query->whereHas('materi', fn ($q) => $q->where('kategori', $kat));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('keterangan', 'like', "%{$s}%")
                  ->orWhere('nama_surat', 'like', "%{$s}%")
                  ->orWhereHas('materi', fn ($qm) => $qm->where('nama_materi', 'like', "%{$s}%"))
                  ->orWhereHas('kelasPengajian', fn ($qk) => $qk->where('nama_kelas', 'like', "%{$s}%"));
            });
        }

        $targets = $query->orderByDesc('tanggal')->orderBy('kelas_pengajian_id')->orderByDesc('id')->get();

        return view('pondok.target_pengajian', compact(
            'targets',
            'kelasList',
            'materiList',
            'daftarSurat',
            'sesiList'
        ));
    }

    public function storeTarget(Request $request)
    {
        $validated = $request->validate([
            'tanggal'            => ['required', 'date'],
            'sesi_pengajian'     => ['nullable', 'string', 'max:40'],
            'kelas_pengajian_id' => ['required', 'exists:master_kelas_pengajians,id'],
            'pondok_materi_id'   => ['required', 'exists:pondok_materis,id'],
            'surat_nomor'        => ['nullable', 'integer', 'min:1', 'max:114'],
            'ayat'               => ['nullable', 'integer', 'min:1', 'max:286'],
            'surat_akhir_nomor'  => ['nullable', 'integer', 'min:1', 'max:114'],
            'ayat_akhir'         => ['nullable', 'integer', 'min:1', 'max:286'],
            'target_halaman'     => ['nullable', 'integer', 'min:0'],
            'target_baris'       => ['nullable', 'integer', 'min:0'],
            'halaman'            => ['nullable', 'integer', 'min:1'],
            'baris'              => ['nullable', 'integer', 'min:0'],
            'halaman_awal'       => ['nullable', 'integer', 'min:1'],
            'baris_awal'         => ['nullable', 'integer', 'min:1'],
            'halaman_akhir'      => ['nullable', 'integer', 'min:1'],
            'baris_akhir'        => ['nullable', 'integer', 'min:1'],
            'keterangan'         => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal.required'            => 'Tanggal target pengajian wajib diisi.',
            'kelas_pengajian_id.required' => 'Kelas pengajian wajib dipilih.',
            'pondok_materi_id.required'   => 'Materi pondok wajib dipilih.',
        ]);

        $this->ensureKelasPengajianInScope((int) $validated['kelas_pengajian_id']);
        $materi = PondokMateri::findOrFail($validated['pondok_materi_id']);

        $suratNomor      = null;
        $namaSurat       = null;
        $ayat            = null;
        $suratAkhirNomor = null;
        $namaSuratAkhir  = null;
        $ayatAkhir       = null;

        if ($materi->isAlQuran()) {
            if (!empty($validated['surat_nomor'])) {
                $suratNomor = (int) $validated['surat_nomor'];
                $suratData  = MushafMadinah::getSurat($suratNomor);
                $namaSurat  = $suratData['nama'] ?? null;
                $maxAyat    = (int) ($suratData['jumlah_ayat'] ?? 286);
                $ayat       = max(1, min($maxAyat, (int) ($validated['ayat'] ?? 1)));

                $suratAkhirNomor = !empty($validated['surat_akhir_nomor'])
                    ? (int) $validated['surat_akhir_nomor']
                    : $suratNomor;
                $suratAkhirData = MushafMadinah::getSurat($suratAkhirNomor);
                $namaSuratAkhir = $suratAkhirData['nama'] ?? $namaSurat;
                $maxAyatAkhir   = (int) ($suratAkhirData['jumlah_ayat'] ?? 286);
                $rawAyatAkhir   = !empty($validated['ayat_akhir']) ? (int) $validated['ayat_akhir'] : $ayat;
                $ayatAkhir      = max(1, min($maxAyatAkhir, $rawAyatAkhir));

                $targetHalaman = MushafMadinah::estimasiHalaman($suratAkhirNomor, $ayatAkhir);
            } else {
                $targetHalaman = (int) ($validated['target_halaman'] ?? $validated['halaman'] ?? $materi->effective_halaman_awal);
            }
            $targetBaris = null;
        } else {
            $rawHalAwal  = $validated['halaman_awal'] ?? $validated['halaman'] ?? $validated['target_halaman'] ?? 1;
            $rawBarAwal  = $validated['baris_awal'] ?? $validated['baris'] ?? $validated['target_baris'] ?? 1;
            $rawHalAkhir = $validated['halaman_akhir'] ?? $rawHalAwal;
            $rawBarAkhir = $validated['baris_akhir'] ?? $rawBarAwal;

            $maxHal = max(1, (int) $materi->jumlah_halaman);
            $maxBar = max(1, (int) ($materi->jumlah_baris ?: 9999));

            $hAwal  = max(1, min($maxHal, (int) $rawHalAwal));
            $bAwal  = max(1, min($maxBar, (int) $rawBarAwal));
            $hAkhir = max($hAwal, min($maxHal, (int) $rawHalAkhir));
            $bAkhir = ($hAkhir === $hAwal) ? max($bAwal, min($maxBar, (int) $rawBarAkhir)) : max(1, min($maxBar, (int) $rawBarAkhir));

            $targetHalaman = $hAkhir;
            $targetBaris   = $bAkhir;
        }

        $target = PondokTargetPengajian::create([
            'tanggal'            => $validated['tanggal'],
            'sesi_pengajian'     => $validated['sesi_pengajian'] ?? 'bada_maghrib',
            'kelas_pengajian_id' => $validated['kelas_pengajian_id'],
            'pondok_materi_id'   => $validated['pondok_materi_id'],
            'surat_nomor'        => $suratNomor,
            'nama_surat'         => $namaSurat,
            'ayat'               => $ayat,
            'surat_akhir_nomor'  => $suratAkhirNomor,
            'nama_surat_akhir'   => $namaSuratAkhir,
            'ayat_akhir'         => $ayatAkhir,
            'halaman_awal'       => $materi->isAlHadist() ? $hAwal : null,
            'baris_awal'         => $materi->isAlHadist() ? $bAwal : null,
            'halaman_akhir'      => $materi->isAlHadist() ? $hAkhir : null,
            'baris_akhir'        => $materi->isAlHadist() ? $bAkhir : null,
            'target_halaman'     => $targetHalaman,
            'target_baris'       => $targetBaris,
            'keterangan'         => $validated['keterangan'] ?? null,
            'created_by'         => Auth::id(),
        ]);

        // Sinkronkan otomatis ke jurnal mengaji yang sudah tercatat pada tanggal, kelas & materi yang sama
        $this->syncTargetToMatchingJurnals($target, $materi);

        return redirect()->route('pondok.target.index')
            ->with('success', 'Target pengajian berhasil disimpan.');
    }

    public function updateTarget(Request $request, PondokTargetPengajian $target)
    {
        $this->ensureKelasPengajianInScope((int) $target->kelas_pengajian_id);

        $validated = $request->validate([
            'tanggal'            => ['required', 'date'],
            'sesi_pengajian'     => ['nullable', 'string', 'max:40'],
            'kelas_pengajian_id' => ['required', 'exists:master_kelas_pengajians,id'],
            'pondok_materi_id'   => ['required', 'exists:pondok_materis,id'],
            'surat_nomor'        => ['nullable', 'integer', 'min:1', 'max:114'],
            'ayat'               => ['nullable', 'integer', 'min:1', 'max:286'],
            'surat_akhir_nomor'  => ['nullable', 'integer', 'min:1', 'max:114'],
            'ayat_akhir'         => ['nullable', 'integer', 'min:1', 'max:286'],
            'target_halaman'     => ['nullable', 'integer', 'min:0'],
            'target_baris'       => ['nullable', 'integer', 'min:0'],
            'halaman'            => ['nullable', 'integer', 'min:1'],
            'baris'              => ['nullable', 'integer', 'min:0'],
            'halaman_awal'       => ['nullable', 'integer', 'min:1'],
            'baris_awal'         => ['nullable', 'integer', 'min:1'],
            'halaman_akhir'      => ['nullable', 'integer', 'min:1'],
            'baris_akhir'        => ['nullable', 'integer', 'min:1'],
            'keterangan'         => ['nullable', 'string', 'max:1000'],
        ]);

        $this->ensureKelasPengajianInScope((int) $validated['kelas_pengajian_id']);

        $materi = PondokMateri::findOrFail($validated['pondok_materi_id']);

        $suratNomor      = null;
        $namaSurat       = null;
        $ayat            = null;
        $suratAkhirNomor = null;
        $namaSuratAkhir  = null;
        $ayatAkhir       = null;

        if ($materi->isAlQuran()) {
            if (!empty($validated['surat_nomor'])) {
                $suratNomor = (int) $validated['surat_nomor'];
                $suratData  = MushafMadinah::getSurat($suratNomor);
                $namaSurat  = $suratData['nama'] ?? null;
                $maxAyat    = (int) ($suratData['jumlah_ayat'] ?? 286);
                $ayat       = max(1, min($maxAyat, (int) ($validated['ayat'] ?? 1)));

                $suratAkhirNomor = !empty($validated['surat_akhir_nomor'])
                    ? (int) $validated['surat_akhir_nomor']
                    : $suratNomor;
                $suratAkhirData = MushafMadinah::getSurat($suratAkhirNomor);
                $namaSuratAkhir = $suratAkhirData['nama'] ?? $namaSurat;
                $maxAyatAkhir   = (int) ($suratAkhirData['jumlah_ayat'] ?? 286);
                $rawAyatAkhir   = !empty($validated['ayat_akhir']) ? (int) $validated['ayat_akhir'] : $ayat;
                $ayatAkhir      = max(1, min($maxAyatAkhir, $rawAyatAkhir));

                $targetHalaman = MushafMadinah::estimasiHalaman($suratAkhirNomor, $ayatAkhir);
            } else {
                $targetHalaman = (int) ($validated['target_halaman'] ?? $validated['halaman'] ?? $target->target_halaman);
            }
            $targetBaris = null;
        } else {
            $rawHalAwal  = $validated['halaman_awal'] ?? $validated['halaman'] ?? $validated['target_halaman'] ?? $target->halaman_awal ?? $target->target_halaman ?? 1;
            $rawBarAwal  = $validated['baris_awal'] ?? $validated['baris'] ?? $validated['target_baris'] ?? $target->baris_awal ?? $target->target_baris ?? 1;
            $rawHalAkhir = $validated['halaman_akhir'] ?? $target->halaman_akhir ?? $rawHalAwal;
            $rawBarAkhir = $validated['baris_akhir'] ?? $target->baris_akhir ?? $rawBarAwal;

            $maxHal = max(1, (int) $materi->jumlah_halaman);
            $maxBar = max(1, (int) ($materi->jumlah_baris ?: 9999));

            $hAwal  = max(1, min($maxHal, (int) $rawHalAwal));
            $bAwal  = max(1, min($maxBar, (int) $rawBarAwal));
            $hAkhir = max($hAwal, min($maxHal, (int) $rawHalAkhir));
            $bAkhir = ($hAkhir === $hAwal) ? max($bAwal, min($maxBar, (int) $rawBarAkhir)) : max(1, min($maxBar, (int) $rawBarAkhir));

            $targetHalaman = $hAkhir;
            $targetBaris   = $bAkhir;
        }

        $target->update([
            'tanggal'            => $validated['tanggal'],
            'sesi_pengajian'     => $validated['sesi_pengajian'] ?? $target->sesi_pengajian ?? 'bada_maghrib',
            'kelas_pengajian_id' => $validated['kelas_pengajian_id'],
            'pondok_materi_id'   => $validated['pondok_materi_id'],
            'surat_nomor'        => $suratNomor,
            'nama_surat'         => $namaSurat,
            'ayat'               => $ayat,
            'surat_akhir_nomor'  => $suratAkhirNomor,
            'nama_surat_akhir'   => $namaSuratAkhir,
            'ayat_akhir'         => $ayatAkhir,
            'halaman_awal'       => $materi->isAlHadist() ? $hAwal : null,
            'baris_awal'         => $materi->isAlHadist() ? $bAwal : null,
            'halaman_akhir'      => $materi->isAlHadist() ? $hAkhir : null,
            'baris_akhir'        => $materi->isAlHadist() ? $bAkhir : null,
            'target_halaman'     => $targetHalaman,
            'target_baris'       => $targetBaris,
            'keterangan'         => $validated['keterangan'] ?? null,
        ]);

        // Sinkronkan ulang seluruh kolom target (termasuk rentang awal-akhir) & indikator ketercapaian pada jurnal terkait
        $this->syncTargetToMatchingJurnals($target->fresh(), $materi);

        return redirect()->route('pondok.target.index')
            ->with('success', 'Target pengajian berhasil diperbarui.');
    }

    /**
     * Temukan Target Pengajian yang benar-benar cocok dengan kelas & materi jurnal.
     * Menolak target_pengajian_id yang berasal dari kelas atau materi berbeda agar tidak terjadi kebocoran target.
     */
    protected function findMatchingTarget(?int $requestedTargetId, string $tanggal, int $kelasId, int $materiId): ?PondokTargetPengajian
    {
        if ($requestedTargetId) {
            $cand = PondokTargetPengajian::find($requestedTargetId);
            if ($cand && (int) $cand->kelas_pengajian_id === $kelasId && (int) $cand->pondok_materi_id === $materiId) {
                return $cand;
            }
        }

        // 1. Cari target pada tanggal, kelas & materi yang persis sama
        $exact = PondokTargetPengajian::whereDate('tanggal', $tanggal)
            ->where('kelas_pengajian_id', $kelasId)
            ->where('pondok_materi_id', $materiId)
            ->latest('id')
            ->first();
        if ($exact) {
            return $exact;
        }

        // 2. Fallback: target terbaru pada kelas & materi yang sama pada atau sebelum tanggal jurnal
        $before = PondokTargetPengajian::whereDate('tanggal', '<=', $tanggal)
            ->where('kelas_pengajian_id', $kelasId)
            ->where('pondok_materi_id', $materiId)
            ->orderByDesc('tanggal')
            ->latest('id')
            ->first();
        if ($before) {
            return $before;
        }

        // 3. Fallback terakhir: target terbaru pada kelas & materi yang sama
        return PondokTargetPengajian::where('kelas_pengajian_id', $kelasId)
            ->where('pondok_materi_id', $materiId)
            ->orderByDesc('tanggal')
            ->latest('id')
            ->first();
    }

    /**
     * Sinkronkan target pengajian (baru atau diperbarui) ke seluruh jurnal mengaji yang terhubung
     * maupun jurnal pada tanggal, kelas & materi yang sama.
     */
    protected function syncTargetToMatchingJurnals(PondokTargetPengajian $target, PondokMateri $materi): void
    {
        $tglStr = Carbon::parse($target->tanggal)->toDateString();

        $jurnals = PondokJurnalMengaji::where(function ($q) use ($target, $tglStr) {
                $q->where('target_pengajian_id', $target->id)
                  ->orWhere(function ($sub) use ($target, $tglStr) {
                      $sub->whereDate('tanggal', $tglStr)
                          ->where('kelas_pengajian_id', $target->kelas_pengajian_id)
                          ->where('pondok_materi_id', $target->pondok_materi_id);
                  });
            })
            ->get();

        $isHadist = $materi->isAlHadist();
        $tHAwal   = $isHadist ? (int) ($target->halaman_awal ?: $target->target_halaman ?: 1) : null;
        $tBAwal   = $isHadist ? (int) ($target->baris_awal ?: $target->target_baris ?: 1) : null;
        $tHAkhir  = $isHadist ? (int) ($target->halaman_akhir ?: $target->target_halaman ?: $tHAwal) : null;
        $tBAkhir  = $isHadist ? (int) ($target->baris_akhir ?: $target->target_baris ?: $tBAwal) : null;

        foreach ($jurnals as $jurnal) {
            // Jika jurnal tersebut awalnya terhubung ke target ini tetapi materinya berbeda (akibat bug lama),
            // lepaskan tautan tanpa menimpa materi jurnal
            if ((int) $jurnal->pondok_materi_id !== (int) $target->pondok_materi_id
                || (int) $jurnal->kelas_pengajian_id !== (int) $target->kelas_pengajian_id) {
                if ((int) $jurnal->target_pengajian_id === (int) $target->id) {
                    $jurnal->update(['target_pengajian_id' => null]);
                }
                continue;
            }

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
        }
    }

    public function destroyTarget(PondokTargetPengajian $target)
    {
        $this->ensureKelasPengajianInScope((int) $target->kelas_pengajian_id);
        $target->delete();

        return redirect()->route('pondok.target.index')
            ->with('success', 'Target pengajian berhasil dihapus.');
    }

    /* ======================================================================
     * 3. SUBMENU JURNAL MENGAJI & REKAP JURNAL (TERINTEGRASI ABSENSI SANTRI)
     * ====================================================================== */

    public function jurnalIndex(Request $request)
    {
        return $this->renderJurnalPage($request, false);
    }

    public function rekapJurnal(Request $request)
    {
        return redirect()->route('pondok.jurnal.index', $request->query());
    }

    protected function renderJurnalPage(Request $request, bool $isRekapPage = false)
    {
        $activeLokasi = PondokLokasi::activePondokScopeLokasi(Auth::user());

        if (MasterKelasPengajian::count() === 0) {
            MasterKelasPengajian::seedStandar();
        }

        $kelasList    = MasterKelasPengajian::forLokasiPondok($activeLokasi)->orderBy('id')->get();
        $materiList   = PondokMateri::where('is_active', true)->orderBy('kategori')->orderBy('id')->get();
        $targetListQuery = PondokTargetPengajian::with(['kelasPengajian', 'materi']);
        if ($activeLokasi !== null) {
            $targetListQuery->whereHas('kelasPengajian', fn ($qk) => $qk->forLokasiPondok($activeLokasi));
        }
        $targetList   = $targetListQuery
            ->orderByDesc('tanggal')
            ->orderBy('kelas_pengajian_id')
            ->get();
        $guruPondokList = User::where('is_active', true)
            ->where('is_guru_pondok', true)
            ->forLokasiPondok($activeLokasi, true)
            ->orderBy('name')
            ->get();

        if ($guruPondokList->isNotEmpty()) {
            $pengajarList = $guruPondokList;
            if (Auth::check() && !$pengajarList->contains('id', Auth::id())) {
                $pengajarList = $pengajarList->push(Auth::user())->sortBy('name')->values();
            }
        } else {
            $pengajarList = User::where('is_active', true)
                ->forLokasiPondok($activeLokasi, true)
                ->orderBy('name')
                ->get();
        }
        $daftarSurat  = MushafMadinah::daftarSurat();
        $sesiList     = MushafMadinah::daftarSesiPengajian();

        // Ambil daftar santri boarding aktif sesuai lokasi pondok untuk form absensi pengajian
        $activeSiswas = Siswa::with('pendaftaran')
            ->forLokasiPondok($activeLokasi ?: PondokLokasi::SEMUA)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '')
                  ->orWhereNotIn('status', ['keluar', 'lulus', 'alumni', 'nonaktif', 'ditolak', 'Ditolak', 'Lulus']);
            })
            ->orderBy('nama_lengkap')
            ->get(['id', 'pendaftaran_id', 'nama_lengkap', 'kamar', 'kelas', 'jenjang', 'kelas_pengajian_id']);

        $todayStr   = Carbon::today()->toDateString();
        $sakitIds   = [];
        $sambangIds = [];

        try {
            $sakitIds = PerizinanSakit::whereDate('tanggal_sakit', '<=', $todayStr)
                ->where('status', 'sakit')
                ->whereNotNull('siswa_id')
                ->pluck('siswa_id')
                ->all();
        } catch (\Throwable $e) {
            $sakitIds = [];
        }

        try {
            $sambangIds = PerizinanSambang::whereDate('tanggal_mulai', '<=', $todayStr)
                ->whereDate('tanggal_kembali', '>=', $todayStr)
                ->whereNotNull('siswa_id')
                ->pluck('siswa_id')
                ->all();
        } catch (\Throwable $e) {
            $sambangIds = [];
        }

        $formatSantriItem = function ($sw) use ($sakitIds, $sambangIds) {
            $defaultStatus = 'hadir';
            $infoIzin = '';
            if (in_array($sw->id, $sakitIds, true)) {
                $defaultStatus = 'sakit';
                $infoIzin = 'Perizinan Sakit';
            } elseif (in_array($sw->id, $sambangIds, true)) {
                $defaultStatus = 'izin';
                $infoIzin = 'Perizinan Sambang';
            }

            return [
                'id'             => $sw->id,
                'nama_lengkap'   => RekapPondokController::cleanStudentName($sw->nama_lengkap),
                'kamar'          => $sw->kamar ?: '-',
                'kelas'          => $sw->kelas ?: '-',
                'default_status' => $defaultStatus,
                'info_izin'      => $infoIzin,
            ];
        };

        $santriByKelas = [];
        foreach ($kelasList as $kls) {
            $santriByKelas[$kls->id] = [];
        }
        foreach ($activeSiswas as $sw) {
            $kId = (int) ($sw->kelas_pengajian_id ?: 0);
            if ($kId <= 0 || !isset($santriByKelas[$kId])) {
                continue;
            }
            $santriByKelas[$kId][] = $formatSantriItem($sw);
        }

        // Fallback untuk Kelas Reguler (atau kelas yang belum di-plot manual) agar santri tetap muncul di form absensi
        foreach ($kelasList as $kls) {
            if (!empty($santriByKelas[$kls->id])) {
                continue;
            }
            $jenjangKls = strtolower(trim((string) ($kls->jenjang ?: '')));
            $namaKls    = strtolower(trim((string) $kls->nama_kelas));
            $isReguler  = ($jenjangKls === 'reguler' || str_contains($namaKls, 'reguler'));

            foreach ($activeSiswas as $sw) {
                $jenjangSw = strtolower(trim((string) ($sw->jenjang ?: ($sw->pendaftaran?->jenjang ?: ''))));
                $kamarSw   = strtolower(trim((string) $sw->kamar));
                $swLokasi  = PondokLokasi::lokasiForSiswa($sw);
                $klsLokasi = $kls->lokasi_pondok ?: PondokLokasi::PONDOK;

                if ($swLokasi !== $klsLokasi) {
                    continue;
                }

                if ($isReguler) {
                    $matchReg = str_contains($jenjangSw, 'reguler')
                        || str_contains($kamarSw, 'reguler')
                        || ($jenjangSw === '' && empty($sw->kelas_pengajian_id));
                    if ($matchReg) {
                        $santriByKelas[$kls->id][] = $formatSantriItem($sw);
                    }
                } elseif ($jenjangKls === 'smp' && empty($sw->kelas_pengajian_id)) {
                    if (str_contains($jenjangSw, 'smp')) {
                        $santriByKelas[$kls->id][] = $formatSantriItem($sw);
                    }
                } elseif ($jenjangKls === 'sma' && empty($sw->kelas_pengajian_id)) {
                    if (str_contains($jenjangSw, 'sma')) {
                        $santriByKelas[$kls->id][] = $formatSantriItem($sw);
                    }
                }
            }
        }

        $query = PondokJurnalMengaji::with(['kelasPengajian', 'materi', 'targetPengajian', 'pengajar', 'absensis.siswa']);
        if ($activeLokasi !== null) {
            $query->whereHas('kelasPengajian', fn ($qk) => $qk->forLokasiPondok($activeLokasi));
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        if ($request->filled('kelas_pengajian_id')) {
            $query->where('kelas_pengajian_id', $request->kelas_pengajian_id);
        }

        if ($request->filled('status_ketercapaian') && in_array($request->status_ketercapaian, [
            PondokJurnalMengaji::STATUS_TERCAPAI,
            PondokJurnalMengaji::STATUS_KURANG,
            PondokJurnalMengaji::STATUS_TERLAMPAUI,
        ], true)) {
            $query->where('status_ketercapaian', $request->status_ketercapaian);
        }

        if ($request->filled('kategori') && in_array($request->kategori, [PondokMateri::KATEGORI_AL_QURAN, PondokMateri::KATEGORI_AL_HADIST], true)) {
            $kat = $request->kategori;
            $query->whereHas('materi', fn ($q) => $q->where('kategori', $kat));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('nama_pengajar', 'like', "%{$s}%")
                  ->orWhere('catatan', 'like', "%{$s}%")
                  ->orWhere('capaian_nama_surat', 'like', "%{$s}%")
                  ->orWhereHas('materi', fn ($qm) => $qm->where('nama_materi', 'like', "%{$s}%"))
                  ->orWhereHas('kelasPengajian', fn ($qk) => $qk->where('nama_kelas', 'like', "%{$s}%"));
            });
        }

        $jurnals = $query->orderByDesc('tanggal')->orderByDesc('id')->get();

        $latestCapaianByKelasMateri = $this->buildLatestCapaianByKelasMateri($activeLokasi);

        $stats = [
            'total'      => $jurnals->count(),
            'tercapai'   => $jurnals->where('status_ketercapaian', PondokJurnalMengaji::STATUS_TERCAPAI)->count(),
            'kurang'     => $jurnals->where('status_ketercapaian', PondokJurnalMengaji::STATUS_KURANG)->count(),
            'terlampaui' => $jurnals->where('status_ketercapaian', PondokJurnalMengaji::STATUS_TERLAMPAUI)->count(),
        ];

        return view('pondok.jurnal_mengaji', compact(
            'jurnals',
            'stats',
            'kelasList',
            'materiList',
            'targetList',
            'pengajarList',
            'daftarSurat',
            'sesiList',
            'santriByKelas',
            'latestCapaianByKelasMateri',
            'isRekapPage'
        ));
    }

    /**
     * Peta posisi akhir Pencapaian Kelas terbaru per kombinasi (kelas_pengajian_id, pondok_materi_id)
     * tanpa terpengaruh filter tabel, agar form Input Jurnal otomatis melanjutkan halaman/ayat terakhir.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function buildLatestCapaianByKelasMateri(?string $activeLokasi = null): array
    {
        $rowsQuery = PondokJurnalMengaji::with('materi:id,kategori');
        if ($activeLokasi !== null) {
            $rowsQuery->whereHas('kelasPengajian', fn ($qk) => $qk->forLokasiPondok($activeLokasi));
        }
        $rows = $rowsQuery
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get([
                'id',
                'tanggal',
                'kelas_pengajian_id',
                'pondok_materi_id',
                'halaman_akhir',
                'baris_akhir',
                'capaian_halaman',
                'capaian_baris',
                'capaian_surat_nomor',
                'capaian_nama_surat',
                'capaian_ayat',
                'capaian_surat_akhir_nomor',
                'capaian_nama_surat_akhir',
                'capaian_ayat_akhir',
                'is_khatam',
                'lanjutan_materi_id',
                'lanjutan_halaman_awal',
                'lanjutan_baris_awal',
                'lanjutan_halaman_akhir',
                'lanjutan_baris_akhir',
            ]);

        $map = [];

        foreach ($rows as $row) {
            $kelasId  = (int) $row->kelas_pengajian_id;
            $materiId = (int) $row->pondok_materi_id;
            if ($kelasId <= 0 || $materiId <= 0) {
                continue;
            }

            $tglStr   = Carbon::parse($row->tanggal)->format('Y-m-d');
            $tglLabel = Carbon::parse($row->tanggal)->format('d/m/Y');
            $isHadist = $row->materi?->isAlHadist() ?? false;

            if ($isHadist && $row->is_khatam && !empty($row->lanjutan_materi_id)) {
                $lanjutKey = $kelasId . '_' . (int) $row->lanjutan_materi_id;
                if (!isset($map[$lanjutKey])) {
                    $lHal = max(1, (int) ($row->lanjutan_halaman_akhir ?: $row->lanjutan_halaman_awal ?: 1));
                    $lBar = max(1, (int) ($row->lanjutan_baris_akhir ?: $row->lanjutan_baris_awal ?: 1));
                    $map[$lanjutKey] = [
                        'kategori'      => PondokMateri::KATEGORI_AL_HADIST,
                        'halaman'       => $lHal,
                        'baris'         => $lBar,
                        'label'         => "Hal. {$lHal} Baris {$lBar}",
                        'tanggal'       => $tglStr,
                        'tanggal_label' => $tglLabel,
                    ];
                }
            }

            $key = $kelasId . '_' . $materiId;
            if (isset($map[$key])) {
                continue;
            }

            if ($isHadist) {
                $hal = max(1, (int) ($row->halaman_akhir ?: $row->capaian_halaman ?: 1));
                $bar = max(1, (int) ($row->baris_akhir ?: $row->capaian_baris ?: 1));
                $map[$key] = [
                    'kategori'      => PondokMateri::KATEGORI_AL_HADIST,
                    'halaman'       => $hal,
                    'baris'         => $bar,
                    'label'         => "Hal. {$hal} Baris {$bar}",
                    'tanggal'       => $tglStr,
                    'tanggal_label' => $tglLabel,
                ];
            } else {
                $sAkhir = (int) ($row->capaian_surat_akhir_nomor ?: $row->capaian_surat_nomor ?: 0);
                $aAkhir = (int) ($row->capaian_ayat_akhir ?: $row->capaian_ayat ?: 0);
                if ($sAkhir > 0 && $aAkhir > 0) {
                    $namaSurat = $row->capaian_nama_surat_akhir
                        ?: ($row->capaian_nama_surat ?: (MushafMadinah::getSurat($sAkhir)['nama'] ?? "Surat {$sAkhir}"));
                    $map[$key] = [
                        'kategori'      => PondokMateri::KATEGORI_AL_QURAN,
                        'surat_nomor'   => $sAkhir,
                        'nama_surat'    => $namaSurat,
                        'ayat'          => $aAkhir,
                        'label'         => "QS. {$namaSurat} Ayat {$aAkhir}",
                        'tanggal'       => $tglStr,
                        'tanggal_label' => $tglLabel,
                    ];
                }
            }
        }

        return $map;
    }

    public function storeJurnal(Request $request)
    {
        $validated = $request->validate([
            'tanggal'                   => ['required', 'date'],
            'sesi_pengajian'            => ['nullable', 'string', 'max:40'],
            'kelas_pengajian_id'        => ['required', 'exists:master_kelas_pengajians,id'],
            'pondok_materi_id'          => ['required', 'exists:pondok_materis,id'],
            'target_pengajian_id'       => ['nullable', 'exists:pondok_target_pengajians,id'],
            'pengajar_id'               => ['nullable', 'exists:users,id'],
            'nama_pengajar'             => ['nullable', 'string', 'max:150'],
            'target_surat_nomor'        => ['nullable', 'integer', 'min:1', 'max:114'],
            'target_ayat'               => ['nullable', 'integer', 'min:1', 'max:286'],
            'target_surat_akhir_nomor'  => ['nullable', 'integer', 'min:1', 'max:114'],
            'target_ayat_akhir'         => ['nullable', 'integer', 'min:1', 'max:286'],
            'target_halaman'            => ['nullable', 'integer', 'min:0'],
            'target_baris'              => ['nullable', 'integer', 'min:0'],
            'target_halaman_awal'       => ['nullable', 'integer', 'min:1'],
            'target_baris_awal'         => ['nullable', 'integer', 'min:1'],
            'target_halaman_akhir'      => ['nullable', 'integer', 'min:1'],
            'target_baris_akhir'        => ['nullable', 'integer', 'min:1'],
            'halaman_awal'              => ['nullable', 'integer', 'min:1'],
            'baris_awal'                => ['nullable', 'integer', 'min:1'],
            'halaman_akhir'             => ['nullable', 'integer', 'min:1'],
            'baris_akhir'               => ['nullable', 'integer', 'min:1'],
            'is_khatam'                 => ['nullable', 'boolean'],
            'lanjutan_materi_id'        => ['nullable', 'exists:pondok_materis,id'],
            'lanjutan_halaman_awal'     => ['nullable', 'integer', 'min:1'],
            'lanjutan_baris_awal'       => ['nullable', 'integer', 'min:1'],
            'lanjutan_halaman_akhir'    => ['nullable', 'integer', 'min:1'],
            'lanjutan_baris_akhir'      => ['nullable', 'integer', 'min:1'],
            'capaian_surat_nomor'       => ['nullable', 'integer', 'min:1', 'max:114'],
            'capaian_ayat'              => ['nullable', 'integer', 'min:1', 'max:286'],
            'capaian_surat_akhir_nomor' => ['nullable', 'integer', 'min:1', 'max:114'],
            'capaian_ayat_akhir'        => ['nullable', 'integer', 'min:1', 'max:286'],
            'capaian_halaman'           => ['nullable', 'integer', 'min:0'],
            'capaian_baris'             => ['nullable', 'integer', 'min:0'],
            'catatan'                   => ['nullable', 'string', 'max:1000'],
            'absensi'                   => ['nullable', 'array'],
            'absensi.*'                 => ['nullable', 'string', Rule::in(['hadir', 'terlambat', 'izin', 'sakit', 'alpa'])],
        ], [
            'tanggal.required'            => 'Tanggal jurnal wajib diisi.',
            'kelas_pengajian_id.required' => 'Kelas pengajian wajib dipilih.',
            'pondok_materi_id.required'   => 'Materi pengajian wajib dipilih.',
        ]);

        $this->ensureKelasPengajianInScope((int) $validated['kelas_pengajian_id']);

        $materi = PondokMateri::findOrFail($validated['pondok_materi_id']);

        $requestedTargetId = !empty($validated['target_pengajian_id']) ? (int) $validated['target_pengajian_id'] : null;
        $targetModel = $this->findMatchingTarget(
            $requestedTargetId,
            (string) $validated['tanggal'],
            (int) $validated['kelas_pengajian_id'],
            (int) $validated['pondok_materi_id']
        );
        $targetRefRejected = $requestedTargetId && !$targetModel;

        $targetSuratNomor       = null;
        $targetNamaSurat        = null;
        $targetAyat             = null;
        $targetSuratAkhirNomor  = null;
        $targetNamaSuratAkhir   = null;
        $targetAyatAkhir        = null;
        $capaianSuratNomor      = null;
        $capaianNamaSurat       = null;
        $capaianAyat            = null;
        $capaianSuratAkhirNomor = null;
        $capaianNamaSuratAkhir  = null;
        $capaianAyatAkhir       = null;

        if ($materi->isAlQuran()) {
            // Prioritaskan sumber kebenaran dari $targetModel jika ditemukan agar tidak tertimpa hidden input yang basi
            $targetSuratNomor = $targetModel?->surat_nomor
                ?: (!$targetRefRejected && !empty($validated['target_surat_nomor']) ? (int) $validated['target_surat_nomor'] : null);
            if ($targetSuratNomor) {
                $tSurat = MushafMadinah::getSurat($targetSuratNomor);
                $targetNamaSurat = $tSurat['nama'] ?? null;
                $targetAyat = $targetModel?->ayat
                    ?: (!$targetRefRejected && !empty($validated['target_ayat']) ? (int) $validated['target_ayat'] : 1);

                $targetSuratAkhirNomor = ($targetModel?->surat_akhir_nomor ?: $targetModel?->surat_nomor)
                    ?: (!$targetRefRejected && !empty($validated['target_surat_akhir_nomor']) ? (int) $validated['target_surat_akhir_nomor'] : $targetSuratNomor);
                $tSuratAkhir = MushafMadinah::getSurat($targetSuratAkhirNomor);
                $targetNamaSuratAkhir = $tSuratAkhir['nama'] ?? $targetNamaSurat;
                $targetAyatAkhir = ($targetModel?->ayat_akhir ?: $targetModel?->ayat)
                    ?: (!$targetRefRejected && !empty($validated['target_ayat_akhir']) ? (int) $validated['target_ayat_akhir'] : $targetAyat);

                $targetHalaman = MushafMadinah::estimasiHalaman($targetSuratAkhirNomor, $targetAyatAkhir);
            } else {
                $targetHalaman = $targetModel
                    ? (int) $targetModel->target_halaman
                    : (!$targetRefRejected ? (int) ($validated['target_halaman'] ?? 0) : 0);
            }

            if (!empty($validated['capaian_surat_nomor'])) {
                $capaianSuratNomor = (int) $validated['capaian_surat_nomor'];
                $cSurat = MushafMadinah::getSurat($capaianSuratNomor);
                $capaianNamaSurat = $cSurat['nama'] ?? null;
                $capaianAyat = max(1, (int) ($validated['capaian_ayat'] ?? 1));

                $capaianSuratAkhirNomor = !empty($validated['capaian_surat_akhir_nomor'])
                    ? (int) $validated['capaian_surat_akhir_nomor']
                    : $capaianSuratNomor;
                $cSuratAkhir = MushafMadinah::getSurat($capaianSuratAkhirNomor);
                $capaianNamaSuratAkhir = $cSuratAkhir['nama'] ?? $capaianNamaSurat;
                $capaianAyatAkhir = !empty($validated['capaian_ayat_akhir'])
                    ? max(1, (int) $validated['capaian_ayat_akhir'])
                    : $capaianAyat;

                $capaianHalaman = MushafMadinah::estimasiHalaman($capaianSuratAkhirNomor, $capaianAyatAkhir);
            } else {
                $capaianHalaman = (int) ($validated['capaian_halaman'] ?? 0);
            }

            $targetBaris  = 0;
            $capaianBaris = 0;
        } else {
            if ($targetModel) {
                $targetHAwal  = (int) ($targetModel->halaman_awal ?: $targetModel->target_halaman ?: 1);
                $targetBAwal  = (int) ($targetModel->baris_awal ?: $targetModel->target_baris ?: 1);
                $targetHAkhir = (int) ($targetModel->halaman_akhir ?: $targetModel->target_halaman ?: $targetHAwal);
                $targetBAkhir = (int) ($targetModel->baris_akhir ?: $targetModel->target_baris ?: $targetBAwal);
            } elseif (!$targetRefRejected) {
                $targetHAwal  = (int) ($validated['target_halaman_awal'] ?? $validated['target_halaman'] ?? 1);
                $targetBAwal  = (int) ($validated['target_baris_awal'] ?? $validated['target_baris'] ?? 1);
                $targetHAkhir = (int) ($validated['target_halaman_akhir'] ?? $validated['target_halaman'] ?? $targetHAwal);
                $targetBAkhir = (int) ($validated['target_baris_akhir'] ?? $validated['target_baris'] ?? $targetBAwal);
            } else {
                $targetHAwal  = 1;
                $targetBAwal  = 1;
                $targetHAkhir = 1;
                $targetBAkhir = 1;
            }

            $targetHalaman = $targetHAkhir;
            $targetBaris   = $targetBAkhir;

            $rawCapaianHAwal  = $validated['halaman_awal'] ?? $validated['capaian_halaman'] ?? 1;
            $rawCapaianBAwal  = $validated['baris_awal'] ?? $validated['capaian_baris'] ?? 1;
            $rawCapaianHAkhir = $validated['halaman_akhir'] ?? $validated['capaian_halaman'] ?? $rawCapaianHAwal;
            $rawCapaianBAkhir = $validated['baris_akhir'] ?? $validated['capaian_baris'] ?? $rawCapaianBAwal;

            $capaianHAwal  = max(1, (int) $rawCapaianHAwal);
            $capaianBAwal  = max(1, (int) $rawCapaianBAwal);
            $capaianHAkhir = max(1, (int) $rawCapaianHAkhir);
            $capaianBAkhir = max(1, (int) $rawCapaianBAkhir);

            $capaianHalaman = $capaianHAkhir;
            $capaianBaris   = $capaianBAkhir;

            $isKhatam          = !empty($validated['is_khatam']);
            $lanjutanMateriId  = $isKhatam ? ($validated['lanjutan_materi_id'] ?? null) : null;
            $lanjutanHAwal     = $isKhatam ? (int) ($validated['lanjutan_halaman_awal'] ?? 1) : null;
            $lanjutanBAwal     = $isKhatam ? (int) ($validated['lanjutan_baris_awal'] ?? 1) : null;
            $lanjutanHAkhir    = $isKhatam ? (int) ($validated['lanjutan_halaman_akhir'] ?? $lanjutanHAwal) : null;
            $lanjutanBAkhir    = $isKhatam ? (int) ($validated['lanjutan_baris_akhir'] ?? $lanjutanBAwal) : null;
        }

        $statusKetercapaian = PondokJurnalMengaji::hitungStatusKetercapaian(
            $materi->kategori,
            $targetHalaman,
            $targetBaris,
            $capaianHalaman,
            $capaianBaris,
            $targetSuratAkhirNomor ?: $targetSuratNomor,
            $targetAyatAkhir ?: $targetAyat,
            $capaianSuratAkhirNomor ?: $capaianSuratNomor,
            $capaianAyatAkhir ?: $capaianAyat,
            $isKhatam ?? false
        );

        $pengajarUser = !empty($validated['pengajar_id']) ? User::find($validated['pengajar_id']) : Auth::user();
        $namaPengajar = !empty($validated['nama_pengajar'])
            ? trim($validated['nama_pengajar'])
            : ($pengajarUser?->name ?? 'Pengajar Pondok');

        $sesiPengajian = !empty($validated['sesi_pengajian'])
            ? $validated['sesi_pengajian']
            : ($targetModel?->sesi_pengajian ?: 'bada_maghrib');

        $jurnal = PondokJurnalMengaji::create([
            'tanggal'                   => $validated['tanggal'],
            'sesi_pengajian'            => $sesiPengajian,
            'kelas_pengajian_id'        => $validated['kelas_pengajian_id'],
            'pondok_materi_id'          => $validated['pondok_materi_id'],
            'target_pengajian_id'       => $targetModel?->id,
            'pengajar_id'               => $pengajarUser?->id,
            'nama_pengajar'             => $namaPengajar,
            'target_surat_nomor'        => $targetSuratNomor,
            'target_nama_surat'         => $targetNamaSurat,
            'target_ayat'               => $targetAyat,
            'target_surat_akhir_nomor'  => $targetSuratAkhirNomor,
            'target_nama_surat_akhir'   => $targetNamaSuratAkhir,
            'target_ayat_akhir'         => $targetAyatAkhir,
            'target_halaman'            => $targetHalaman,
            'target_baris'              => $materi->isAlHadist() ? $targetBaris : null,
            'target_halaman_awal'       => $materi->isAlHadist() ? $targetHAwal : null,
            'target_halaman_akhir'      => $materi->isAlHadist() ? $targetHAkhir : null,
            'target_baris_awal'         => $materi->isAlHadist() ? $targetBAwal : null,
            'target_baris_akhir'        => $materi->isAlHadist() ? $targetBAkhir : null,
            'capaian_surat_nomor'       => $capaianSuratNomor,
            'capaian_nama_surat'        => $capaianNamaSurat,
            'capaian_ayat'              => $capaianAyat,
            'capaian_surat_akhir_nomor' => $capaianSuratAkhirNomor,
            'capaian_nama_surat_akhir'  => $capaianNamaSuratAkhir,
            'capaian_ayat_akhir'        => $capaianAyatAkhir,
            'capaian_halaman'           => $capaianHalaman,
            'capaian_baris'             => $materi->isAlHadist() ? $capaianBaris : null,
            'halaman_awal'              => $materi->isAlHadist() ? $capaianHAwal : null,
            'halaman_akhir'             => $materi->isAlHadist() ? $capaianHAkhir : null,
            'baris_awal'                => $materi->isAlHadist() ? $capaianBAwal : null,
            'baris_akhir'               => $materi->isAlHadist() ? $capaianBAkhir : null,
            'is_khatam'                 => $isKhatam ?? false,
            'lanjutan_materi_id'        => $lanjutanMateriId ?? null,
            'lanjutan_halaman_awal'     => $lanjutanHAwal ?? null,
            'lanjutan_baris_awal'       => $lanjutanBAwal ?? null,
            'lanjutan_halaman_akhir'    => $lanjutanHAkhir ?? null,
            'lanjutan_baris_akhir'      => $lanjutanBAkhir ?? null,
            'status_ketercapaian'       => $statusKetercapaian,
            'catatan'                   => $validated['catatan'] ?? null,
        ]);

        // Simpan absensi santri pengajian & sinkronkan rekap kehadiran
        $this->syncJurnalAbsensi($jurnal, $validated['absensi'] ?? null);

        return redirect()->route('pondok.jurnal.index')
            ->with('success', 'Jurnal & absensi pengajian berhasil disimpan dengan status ketercapaian: ' . ucfirst($statusKetercapaian) . '.');
    }

    public function updateJurnal(Request $request, PondokJurnalMengaji $jurnal)
    {
        $this->ensureKelasPengajianInScope((int) $jurnal->kelas_pengajian_id);

        $validated = $request->validate([
            'tanggal'                   => ['required', 'date'],
            'sesi_pengajian'            => ['nullable', 'string', 'max:40'],
            'kelas_pengajian_id'        => ['required', 'exists:master_kelas_pengajians,id'],
            'pondok_materi_id'          => ['required', 'exists:pondok_materis,id'],
            'target_pengajian_id'       => ['nullable', 'exists:pondok_target_pengajians,id'],
            'pengajar_id'               => ['nullable', 'exists:users,id'],
            'nama_pengajar'             => ['nullable', 'string', 'max:150'],
            'target_surat_nomor'        => ['nullable', 'integer', 'min:1', 'max:114'],
            'target_ayat'               => ['nullable', 'integer', 'min:1', 'max:286'],
            'target_surat_akhir_nomor'  => ['nullable', 'integer', 'min:1', 'max:114'],
            'target_ayat_akhir'         => ['nullable', 'integer', 'min:1', 'max:286'],
            'target_halaman'            => ['nullable', 'integer', 'min:0'],
            'target_baris'              => ['nullable', 'integer', 'min:0'],
            'target_halaman_awal'       => ['nullable', 'integer', 'min:1'],
            'target_baris_awal'         => ['nullable', 'integer', 'min:1'],
            'target_halaman_akhir'      => ['nullable', 'integer', 'min:1'],
            'target_baris_akhir'        => ['nullable', 'integer', 'min:1'],
            'halaman_awal'              => ['nullable', 'integer', 'min:1'],
            'baris_awal'                => ['nullable', 'integer', 'min:1'],
            'halaman_akhir'             => ['nullable', 'integer', 'min:1'],
            'baris_akhir'               => ['nullable', 'integer', 'min:1'],
            'is_khatam'                 => ['nullable', 'boolean'],
            'lanjutan_materi_id'        => ['nullable', 'exists:pondok_materis,id'],
            'lanjutan_halaman_awal'     => ['nullable', 'integer', 'min:1'],
            'lanjutan_baris_awal'       => ['nullable', 'integer', 'min:1'],
            'lanjutan_halaman_akhir'    => ['nullable', 'integer', 'min:1'],
            'lanjutan_baris_akhir'      => ['nullable', 'integer', 'min:1'],
            'capaian_surat_nomor'       => ['nullable', 'integer', 'min:1', 'max:114'],
            'capaian_ayat'              => ['nullable', 'integer', 'min:1', 'max:286'],
            'capaian_surat_akhir_nomor' => ['nullable', 'integer', 'min:1', 'max:114'],
            'capaian_ayat_akhir'        => ['nullable', 'integer', 'min:1', 'max:286'],
            'capaian_halaman'           => ['nullable', 'integer', 'min:0'],
            'capaian_baris'             => ['nullable', 'integer', 'min:0'],
            'catatan'                   => ['nullable', 'string', 'max:1000'],
            'absensi'                   => ['nullable', 'array'],
            'absensi.*'                 => ['nullable', 'string', Rule::in(['hadir', 'terlambat', 'izin', 'sakit', 'alpa'])],
        ]);

        $this->ensureKelasPengajianInScope((int) $validated['kelas_pengajian_id']);

        $materi = PondokMateri::findOrFail($validated['pondok_materi_id']);
        $materiChanged = (int) $jurnal->pondok_materi_id !== (int) $validated['pondok_materi_id'];

        $requestedTargetId = !empty($validated['target_pengajian_id']) ? (int) $validated['target_pengajian_id'] : null;
        $targetModel = $this->findMatchingTarget(
            $requestedTargetId,
            (string) $validated['tanggal'],
            (int) $validated['kelas_pengajian_id'],
            (int) $validated['pondok_materi_id']
        );
        $targetRefRejected = $requestedTargetId && !$targetModel;

        $targetSuratNomor       = null;
        $targetNamaSurat        = null;
        $targetAyat             = null;
        $targetSuratAkhirNomor  = null;
        $targetNamaSuratAkhir   = null;
        $targetAyatAkhir        = null;
        $capaianSuratNomor      = null;
        $capaianNamaSurat       = null;
        $capaianAyat            = null;
        $capaianSuratAkhirNomor = null;
        $capaianNamaSuratAkhir  = null;
        $capaianAyatAkhir       = null;

        if ($materi->isAlQuran()) {
            $targetSuratNomor = $targetModel?->surat_nomor
                ?: (!$targetRefRejected && !empty($validated['target_surat_nomor']) ? (int) $validated['target_surat_nomor'] : ($materiChanged ? null : $jurnal->target_surat_nomor));
            if ($targetSuratNomor) {
                $tSurat = MushafMadinah::getSurat($targetSuratNomor);
                $targetNamaSurat = $tSurat['nama'] ?? null;
                $targetAyat = $targetModel?->ayat
                    ?: (!$targetRefRejected && !empty($validated['target_ayat']) ? (int) $validated['target_ayat'] : ($materiChanged ? 1 : ($jurnal->target_ayat ?? 1)));

                $targetSuratAkhirNomor = ($targetModel?->surat_akhir_nomor ?: $targetModel?->surat_nomor)
                    ?: (!$targetRefRejected && !empty($validated['target_surat_akhir_nomor']) ? (int) $validated['target_surat_akhir_nomor'] : ($materiChanged ? $targetSuratNomor : ($jurnal->target_surat_akhir_nomor ?: $targetSuratNomor)));
                $tSuratAkhir = MushafMadinah::getSurat($targetSuratAkhirNomor);
                $targetNamaSuratAkhir = $tSuratAkhir['nama'] ?? $targetNamaSurat;
                $targetAyatAkhir = ($targetModel?->ayat_akhir ?: $targetModel?->ayat)
                    ?: (!$targetRefRejected && !empty($validated['target_ayat_akhir']) ? (int) $validated['target_ayat_akhir'] : ($materiChanged ? $targetAyat : ($jurnal->target_ayat_akhir ?: $targetAyat)));

                $targetHalaman = MushafMadinah::estimasiHalaman($targetSuratAkhirNomor, $targetAyatAkhir);
            } else {
                $targetHalaman = $targetModel
                    ? (int) $targetModel->target_halaman
                    : (!$targetRefRejected && isset($validated['target_halaman']) ? (int) $validated['target_halaman'] : ($materiChanged ? 0 : (int) $jurnal->target_halaman));
            }

            if (!empty($validated['capaian_surat_nomor'])) {
                $capaianSuratNomor = (int) $validated['capaian_surat_nomor'];
                $cSurat = MushafMadinah::getSurat($capaianSuratNomor);
                $capaianNamaSurat = $cSurat['nama'] ?? null;
                $capaianAyat = max(1, (int) ($validated['capaian_ayat'] ?? 1));

                $capaianSuratAkhirNomor = !empty($validated['capaian_surat_akhir_nomor'])
                    ? (int) $validated['capaian_surat_akhir_nomor']
                    : $capaianSuratNomor;
                $cSuratAkhir = MushafMadinah::getSurat($capaianSuratAkhirNomor);
                $capaianNamaSuratAkhir = $cSuratAkhir['nama'] ?? $capaianNamaSurat;
                $capaianAyatAkhir = !empty($validated['capaian_ayat_akhir'])
                    ? max(1, (int) $validated['capaian_ayat_akhir'])
                    : $capaianAyat;

                $capaianHalaman = MushafMadinah::estimasiHalaman($capaianSuratAkhirNomor, $capaianAyatAkhir);
            } else {
                $capaianHalaman = (int) ($validated['capaian_halaman'] ?? $jurnal->capaian_halaman);
            }

            $targetBaris  = 0;
            $capaianBaris = 0;
        } else {
            if ($targetModel) {
                $targetHAwal  = (int) ($targetModel->halaman_awal ?: $targetModel->target_halaman ?: 1);
                $targetBAwal  = (int) ($targetModel->baris_awal ?: $targetModel->target_baris ?: 1);
                $targetHAkhir = (int) ($targetModel->halaman_akhir ?: $targetModel->target_halaman ?: $targetHAwal);
                $targetBAkhir = (int) ($targetModel->baris_akhir ?: $targetModel->target_baris ?: $targetBAwal);
            } elseif ($targetRefRejected || $materiChanged) {
                $targetHAwal  = (!$targetRefRejected && !empty($validated['target_halaman_awal'])) ? (int) $validated['target_halaman_awal'] : 1;
                $targetBAwal  = (!$targetRefRejected && !empty($validated['target_baris_awal'])) ? (int) $validated['target_baris_awal'] : 1;
                $targetHAkhir = (!$targetRefRejected && !empty($validated['target_halaman_akhir'])) ? (int) $validated['target_halaman_akhir'] : $targetHAwal;
                $targetBAkhir = (!$targetRefRejected && !empty($validated['target_baris_akhir'])) ? (int) $validated['target_baris_akhir'] : $targetBAwal;
            } else {
                $targetHAwal  = (int) ($validated['target_halaman_awal'] ?? ($jurnal->target_halaman_awal ?: $jurnal->target_halaman ?: 1));
                $targetBAwal  = (int) ($validated['target_baris_awal'] ?? ($jurnal->target_baris_awal ?: $jurnal->target_baris ?: 1));
                $targetHAkhir = (int) ($validated['target_halaman_akhir'] ?? ($jurnal->target_halaman_akhir ?: $jurnal->target_halaman ?: $targetHAwal));
                $targetBAkhir = (int) ($validated['target_baris_akhir'] ?? ($jurnal->target_baris_akhir ?: $jurnal->target_baris ?: $targetBAwal));
            }

            $targetHalaman = $targetHAkhir;
            $targetBaris   = $targetBAkhir;

            $rawCapaianHAwal  = $validated['halaman_awal'] ?? $validated['capaian_halaman'] ?? ($jurnal->halaman_awal ?: $jurnal->capaian_halaman ?: 1);
            $rawCapaianBAwal  = $validated['baris_awal'] ?? $validated['capaian_baris'] ?? ($jurnal->baris_awal ?: $jurnal->capaian_baris ?: 1);
            $rawCapaianHAkhir = $validated['halaman_akhir'] ?? $validated['capaian_halaman'] ?? ($jurnal->halaman_akhir ?: $jurnal->capaian_halaman ?: $rawCapaianHAwal);
            $rawCapaianBAkhir = $validated['baris_akhir'] ?? $validated['capaian_baris'] ?? ($jurnal->baris_akhir ?: $jurnal->capaian_baris ?: $rawCapaianBAwal);

            $capaianHAwal  = max(1, (int) $rawCapaianHAwal);
            $capaianBAwal  = max(1, (int) $rawCapaianBAwal);
            $capaianHAkhir = max(1, (int) $rawCapaianHAkhir);
            $capaianBAkhir = max(1, (int) $rawCapaianBAkhir);

            $capaianHalaman = $capaianHAkhir;
            $capaianBaris   = $capaianBAkhir;

            $isKhatam          = !empty($validated['is_khatam']);
            $lanjutanMateriId  = $isKhatam ? ($validated['lanjutan_materi_id'] ?? null) : null;
            $lanjutanHAwal     = $isKhatam ? (int) ($validated['lanjutan_halaman_awal'] ?? 1) : null;
            $lanjutanBAwal     = $isKhatam ? (int) ($validated['lanjutan_baris_awal'] ?? 1) : null;
            $lanjutanHAkhir    = $isKhatam ? (int) ($validated['lanjutan_halaman_akhir'] ?? $lanjutanHAwal) : null;
            $lanjutanBAkhir    = $isKhatam ? (int) ($validated['lanjutan_baris_akhir'] ?? $lanjutanBAwal) : null;
        }

        $statusKetercapaian = PondokJurnalMengaji::hitungStatusKetercapaian(
            $materi->kategori,
            $targetHalaman,
            $targetBaris,
            $capaianHalaman,
            $capaianBaris,
            $targetSuratAkhirNomor ?: $targetSuratNomor,
            $targetAyatAkhir ?: $targetAyat,
            $capaianSuratAkhirNomor ?: $capaianSuratNomor,
            $capaianAyatAkhir ?: $capaianAyat,
            $isKhatam ?? false
        );

        $pengajarUser = !empty($validated['pengajar_id']) ? User::find($validated['pengajar_id']) : $jurnal->pengajar;
        $namaPengajar = !empty($validated['nama_pengajar'])
            ? trim($validated['nama_pengajar'])
            : ($pengajarUser?->name ?? $jurnal->nama_pengajar);

        $jurnal->update([
            'tanggal'                   => $validated['tanggal'],
            'sesi_pengajian'            => $validated['sesi_pengajian'] ?? $jurnal->sesi_pengajian ?? 'bada_maghrib',
            'kelas_pengajian_id'        => $validated['kelas_pengajian_id'],
            'pondok_materi_id'          => $validated['pondok_materi_id'],
            'target_pengajian_id'       => $targetModel?->id,
            'pengajar_id'               => $pengajarUser?->id,
            'nama_pengajar'             => $namaPengajar,
            'target_surat_nomor'        => $targetSuratNomor,
            'target_nama_surat'         => $targetNamaSurat,
            'target_ayat'               => $targetAyat,
            'target_surat_akhir_nomor'  => $targetSuratAkhirNomor,
            'target_nama_surat_akhir'   => $targetNamaSuratAkhir,
            'target_ayat_akhir'         => $targetAyatAkhir,
            'target_halaman'            => $targetHalaman,
            'target_baris'              => $materi->isAlHadist() ? $targetBaris : null,
            'target_halaman_awal'       => $materi->isAlHadist() ? $targetHAwal : null,
            'target_halaman_akhir'      => $materi->isAlHadist() ? $targetHAkhir : null,
            'target_baris_awal'         => $materi->isAlHadist() ? $targetBAwal : null,
            'target_baris_akhir'        => $materi->isAlHadist() ? $targetBAkhir : null,
            'capaian_surat_nomor'       => $capaianSuratNomor,
            'capaian_nama_surat'        => $capaianNamaSurat,
            'capaian_ayat'              => $capaianAyat,
            'capaian_surat_akhir_nomor' => $capaianSuratAkhirNomor,
            'capaian_nama_surat_akhir'  => $capaianNamaSuratAkhir,
            'capaian_ayat_akhir'        => $capaianAyatAkhir,
            'capaian_halaman'           => $capaianHalaman,
            'capaian_baris'             => $materi->isAlHadist() ? $capaianBaris : null,
            'halaman_awal'              => $materi->isAlHadist() ? $capaianHAwal : null,
            'halaman_akhir'             => $materi->isAlHadist() ? $capaianHAkhir : null,
            'baris_awal'                => $materi->isAlHadist() ? $capaianBAwal : null,
            'baris_akhir'               => $materi->isAlHadist() ? $capaianBAkhir : null,
            'is_khatam'                 => $isKhatam ?? false,
            'lanjutan_materi_id'        => $lanjutanMateriId ?? null,
            'lanjutan_halaman_awal'     => $lanjutanHAwal ?? null,
            'lanjutan_baris_awal'       => $lanjutanBAwal ?? null,
            'lanjutan_halaman_akhir'    => $lanjutanHAkhir ?? null,
            'lanjutan_baris_akhir'      => $lanjutanBAkhir ?? null,
            'status_ketercapaian'       => $statusKetercapaian,
            'catatan'                   => $validated['catatan'] ?? null,
        ]);

        $this->syncJurnalAbsensi($jurnal, $validated['absensi'] ?? null);

        return redirect()->route('pondok.jurnal.index')
            ->with('success', 'Jurnal & absensi pengajian berhasil diperbarui.');
    }

    /**
     * Simpan detail absensi santri untuk jurnal pengajian dan hitung ringkasan total kehadiran.
     */
    protected function syncJurnalAbsensi(PondokJurnalMengaji $jurnal, ?array $absensiInput): void
    {
        $santris = Siswa::where('kelas_pengajian_id', $jurnal->kelas_pengajian_id)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '')
                  ->orWhereNotIn('status', ['keluar', 'lulus', 'alumni', 'nonaktif', 'ditolak', 'Ditolak', 'Lulus']);
            })
            ->get(['id']);

        $tglStr     = Carbon::parse($jurnal->tanggal)->toDateString();
        $sakitIds   = [];
        $sambangIds = [];

        try {
            $sakitIds = PerizinanSakit::whereDate('tanggal_sakit', '<=', $tglStr)
                ->where('status', 'sakit')
                ->whereNotNull('siswa_id')
                ->pluck('siswa_id')
                ->all();
        } catch (\Throwable $e) {
            $sakitIds = [];
        }

        try {
            $sambangIds = PerizinanSambang::whereDate('tanggal_mulai', '<=', $tglStr)
                ->whereDate('tanggal_kembali', '>=', $tglStr)
                ->whereNotNull('siswa_id')
                ->pluck('siswa_id')
                ->all();
        } catch (\Throwable $e) {
            $sambangIds = [];
        }

        $targetMap = [];

        foreach ($santris as $sw) {
            $sId = (int) $sw->id;
            if (is_array($absensiInput) && isset($absensiInput[$sId])) {
                $status = strtolower(trim((string) $absensiInput[$sId]));
            } elseif (in_array($sId, $sakitIds, true)) {
                $status = PondokJurnalAbsensi::STATUS_SAKIT;
            } elseif (in_array($sId, $sambangIds, true)) {
                $status = PondokJurnalAbsensi::STATUS_IZIN;
            } else {
                $status = PondokJurnalAbsensi::STATUS_HADIR;
            }

            if (!in_array($status, ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'], true)) {
                $status = PondokJurnalAbsensi::STATUS_HADIR;
            }
            $targetMap[$sId] = $status;
        }

        // Juga dukung jika ada siswa_id yang dikirim langsung pada $absensiInput meskipun belum di-plot (wajib dalam lokasi aktif)
        if (is_array($absensiInput)) {
            $extraIds = [];
            foreach ($absensiInput as $sIdKey => $rawSt) {
                $sId = (int) $sIdKey;
                if ($sId > 0 && !isset($targetMap[$sId])) {
                    $extraIds[] = $sId;
                }
            }
            if (!empty($extraIds)) {
                $validExtraIds = Siswa::forActiveContext(Auth::user())
                    ->whereIn('id', array_values(array_unique($extraIds)))
                    ->pluck('id')
                    ->all();
                foreach ($validExtraIds as $sId) {
                    $st = strtolower(trim((string) ($absensiInput[$sId] ?? $absensiInput[(string) $sId] ?? '')));
                    if (in_array($st, ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'], true)) {
                        $targetMap[(int) $sId] = $st;
                    }
                }
            }
        }

        $totalHadir     = 0;
        $totalTerlambat = 0;
        $totalIzin      = 0;
        $totalSakit     = 0;
        $totalAlpa      = 0;
        $nowTs          = now();
        $insertRows     = [];

        foreach ($targetMap as $sId => $status) {
            $insertRows[] = [
                'jurnal_mengaji_id' => $jurnal->id,
                'siswa_id'          => $sId,
                'status'            => $status,
                'created_at'        => $nowTs,
                'updated_at'        => $nowTs,
            ];

            match ($status) {
                'terlambat' => $totalTerlambat++,
                'izin'      => $totalIzin++,
                'sakit'     => $totalSakit++,
                'alpa'      => $totalAlpa++,
                default     => $totalHadir++,
            };
        }

        DB::transaction(function () use ($jurnal, $insertRows, $targetMap, $totalHadir, $totalTerlambat, $totalIzin, $totalSakit, $totalAlpa) {
            $jurnal->absensis()->delete();
            if (!empty($insertRows)) {
                PondokJurnalAbsensi::insert($insertRows);
            }

            $jurnal->update([
                'total_santri'    => count($targetMap),
                'total_hadir'     => $totalHadir,
                'total_terlambat' => $totalTerlambat,
                'total_izin'      => $totalIzin,
                'total_sakit'     => $totalSakit,
                'total_alpa'      => $totalAlpa,
            ]);
        });
    }

    public function destroyJurnal(PondokJurnalMengaji $jurnal)
    {
        $this->ensureKelasPengajianInScope((int) $jurnal->kelas_pengajian_id);
        $jurnal->delete();

        return redirect()->route('pondok.jurnal.index')
            ->with('success', 'Data jurnal mengaji berhasil dihapus.');
    }
}
