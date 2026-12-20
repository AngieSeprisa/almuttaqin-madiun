<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\MasterKelasPengajian;
use App\Models\PondokCapaianMateri;
use App\Models\PondokRapor;
use App\Models\PondokRaporKurikulum;
use App\Models\PondokRaporMateri;
use App\Models\PondokRaporPeriode;
use App\Models\Siswa;
use App\Models\User;
use App\Support\PondokLokasi;
use App\Support\Terbilang;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PondokRaporController extends Controller
{
    /**
     * Apakah user memiliki akses penuh admin rapor pondok (Yayasan / Admin Lembaga)?
     * Selain itu (guru / musyrif / wali kamar) dibatasi ketat hanya untuk kamar binaannya sendiri.
     */
    protected function isAdminRapor(User $user): bool
    {
        return $user->isYayasan() || $user->role === 'admin_lembaga';
    }

    /**
     * Daftar kamar aktif yang dibina oleh user sebagai Wali Kamar pada lokasi aktif.
     */
    protected function waliKamarsForUser(User $user, ?string $activeLokasi): Collection
    {
        return Kamar::with('waliKamarUser')
            ->active()
            ->forLokasiPondok($activeLokasi)
            ->where('wali_kamar_user_id', $user->id)
            ->orderBy('urutan')
            ->orderBy('nama_kamar')
            ->get();
    }

    /**
     * Pastikan user boleh mengakses santri terkait (cek lokasi pondok + kunci Wali Kamar).
     */
    protected function ensureSantriAllowedForRapor(Siswa $siswa, User $user, ?string $activeLokasi): void
    {
        PondokLokasi::ensureSiswaAllowed($siswa, $user, 'Anda tidak memiliki akses ke rapor santri di luar lokasi Anda.');

        if ($this->isAdminRapor($user)) {
            return;
        }

        $waliKamars = $this->waliKamarsForUser($user, $activeLokasi);
        $inMyKamar = $waliKamars->contains(
            fn (Kamar $k) => PlottingKamarController::isSameKamar($siswa->kamar, $k->nama_kamar)
        );

        if (!$inMyKamar) {
            abort(403, 'Wali kamar hanya dapat mengakses dan mengelola Rapor Pondok santri di kamarnya sendiri.');
        }
    }

    /**
     * Temukan objek Kamar milik seorang santri dari koleksi kamar aktif.
     */
    protected function resolveKamarForSiswa(Siswa $siswa, Collection $kamars): ?Kamar
    {
        return $kamars->first(
            fn (Kamar $k) => PlottingKamarController::isSameKamar($siswa->kamar, $k->nama_kamar)
        );
    }

    /**
     * Tanggal masuk efektif santri: rapor.tanggal_masuk -> siswas.tanggal_masuk_pengajian -> siswas.tanggal_diterima -> pendaftaran.created_at.
     */
    protected function resolveTanggalMasuk(Siswa $siswa, ?PondokRapor $rapor = null): ?string
    {
        if ($rapor && $rapor->tanggal_masuk) {
            return $rapor->tanggal_masuk->toDateString();
        }
        if ($siswa->tanggal_masuk_pengajian) {
            return $siswa->tanggal_masuk_pengajian->toDateString();
        }
        if ($siswa->tanggal_diterima) {
            return $siswa->tanggal_diterima->toDateString();
        }
        if ($siswa->pendaftaran && $siswa->pendaftaran->created_at) {
            return $siswa->pendaftaran->created_at->toDateString();
        }

        return null;
    }

    /**
     * Susun daftar baris Materi Makna untuk seorang santri (mengambil yang tersimpan atau default kurikulum + capaian materi).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildMateriRowsForSiswa(
        Siswa $siswa,
        ?PondokRapor $rapor,
        bool $forceFromCapaian = false,
        ?Collection $preloadedKurikulums = null,
        ?Collection $preloadedCapaians = null
    ): array {
        // Jika sudah ada baris tersimpan dan bukan force tarik ulang, langsung pakai tanpa query tambahan
        if ($rapor && $rapor->materis->isNotEmpty() && !$forceFromCapaian) {
            return $rapor->materis->values()->map(function (PondokRaporMateri $m, int $idx) {
                return [
                    'kurikulum_id'      => $m->kurikulum_id,
                    'urutan'            => $idx + 1,
                    'nama_materi'       => $m->nama_materi,
                    'jumlah_halaman'    => (int) $m->jumlah_halaman,
                    'halaman_terisi'    => (int) $m->halaman_terisi,
                    'keterangan_custom' => $m->keterangan_custom ?? '',
                    'keterangan_tampil' => $m->keterangan_tampil,
                ];
            })->all();
        }

        $kurikulums = $preloadedKurikulums !== null
            ? $preloadedKurikulums
            : ($siswa->kelas_pengajian_id
                ? PondokRaporKurikulum::with('materi')
                    ->where('kelas_pengajian_id', $siswa->kelas_pengajian_id)
                    ->where('is_active', true)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get()
                : collect());

        $capaianByScope = ($preloadedCapaians !== null
            ? $preloadedCapaians
            : PondokCapaianMateri::where('siswa_id', $siswa->id)->get()
        )->keyBy('scope_key');

        // Jika forceFromCapaian dan sudah ada baris tersimpan, perbarui baris yang tertaut ke kurikulum
        if ($rapor && $rapor->materis->isNotEmpty() && $forceFromCapaian) {
            $kurMap = $kurikulums->keyBy('id');

            return $rapor->materis->values()->map(function (PondokRaporMateri $m, int $idx) use ($kurMap, $capaianByScope) {
                $terisi = (int) $m->halaman_terisi;
                $total = (int) $m->jumlah_halaman;
                if ($m->kurikulum_id && ($kur = $kurMap->get($m->kurikulum_id))) {
                    $pulled = $kur->hitungHalamanTerisiDariCapaian($capaianByScope);
                    if ($pulled !== null) {
                        $terisi = $pulled;
                    }
                    $total = (int) $kur->jumlah_halaman;
                }

                return [
                    'kurikulum_id'      => $m->kurikulum_id,
                    'urutan'            => $idx + 1,
                    'nama_materi'       => $m->nama_materi,
                    'jumlah_halaman'    => $total,
                    'halaman_terisi'    => $terisi,
                    'keterangan_custom' => $m->keterangan_custom ?? '',
                    'keterangan_tampil' => PondokRaporMateri::formatKeterangan($terisi, $total, $m->keterangan_custom),
                ];
            })->all();
        }

        // Default dari kurikulum kelas pengajian santri (+ tarik awal dari Capaian Materi)
        return $kurikulums->values()->map(function (PondokRaporKurikulum $kur, int $idx) use ($capaianByScope) {
            $pulled = $kur->hitungHalamanTerisiDariCapaian($capaianByScope);
            $terisi = $pulled ?? 0;
            $total = (int) $kur->jumlah_halaman;

            return [
                'kurikulum_id'      => $kur->id,
                'urutan'            => $idx + 1,
                'nama_materi'       => $kur->nama_materi_tampil,
                'jumlah_halaman'    => $total,
                'halaman_terisi'    => $terisi,
                'keterangan_custom' => '',
                'keterangan_tampil' => PondokRaporMateri::formatKeterangan($terisi, $total),
            ];
        })->all();
    }

    /**
     * Resolve periode aktif berdasarkan request / session / default.
     */
    protected function resolvePeriode(Request $request, ?string $activeLokasi): array
    {
        $norm = PondokLokasi::normalize($activeLokasi, true) ?: PondokLokasi::SEMUA;
        $defaultPeriode = PondokRaporPeriode::resolveActive($norm);

        $periodes = PondokRaporPeriode::where(function ($q) use ($norm) {
            $q->where('lokasi_pondok', $norm)
              ->orWhere('lokasi_pondok', PondokLokasi::SEMUA);
        })->orderByDesc('is_active')->orderByDesc('id')->get();

        $selectedId = $request->filled('periode_id')
            ? (int) $request->input('periode_id')
            : (int) session('pondok_rapor_periode_id', $defaultPeriode->id);

        $periode = $periodes->firstWhere('id', $selectedId) ?: $defaultPeriode;
        session(['pondok_rapor_periode_id' => $periode->id]);

        return [$periode, $periodes];
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = auth()->user();
        $pondokCtx = PondokLokasi::resolveContext($user);
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($user);
        $isAdmin = $this->isAdminRapor($user);

        [$periode, $periodes] = $this->resolvePeriode($request, $activeLokasi);

        $activeTab = $request->get('tab') === 'periode' && $isAdmin ? 'periode' : 'rapor';

        $allKamars = Kamar::with('waliKamarUser')
            ->active()
            ->forLokasiPondok($activeLokasi)
            ->orderBy('urutan')
            ->orderBy('nama_kamar')
            ->get();

        $allowedKamars = $isAdmin ? $allKamars : $this->waliKamarsForUser($user, $activeLokasi);

        $kelasList = MasterKelasPengajian::forLokasiPondok($activeLokasi)
            ->orderBy('nama_kelas')
            ->get();

        $filterKelasId = $request->filled('kelas_pengajian_id') ? (int) $request->input('kelas_pengajian_id') : null;
        $filterKamar = trim((string) $request->get('kamar', ''));
        $search = trim((string) $request->get('search', ''));

        $santrisQuery = Siswa::with(['pendaftaran', 'kelasPengajian'])
            ->masihTerdaftar()
            ->forLokasiPondok($activeLokasi ?: PondokLokasi::SEMUA)
            ->orderBy('nama_lengkap');

        if ($filterKelasId) {
            $santrisQuery->where('kelas_pengajian_id', $filterKelasId);
        }

        if ($search !== '') {
            $santrisQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('kamar', 'like', "%{$search}%")
                  ->orWhereHas('pendaftaran', function ($p) use ($search) {
                      $p->where('nisn', 'like', "%{$search}%")
                        ->orWhere('no_induk', 'like', "%{$search}%");
                  });
            });
        }

        $santriCollection = $santrisQuery->get();

        // Filter ketat: Wali Kamar HANYA melihat santri di kamarnya sendiri
        if (!$isAdmin) {
            $santriCollection = $santriCollection->filter(function (Siswa $s) use ($allowedKamars) {
                return $allowedKamars->contains(
                    fn (Kamar $k) => PlottingKamarController::isSameKamar($s->kamar, $k->nama_kamar)
                );
            })->values();
        }

        if ($filterKamar !== '') {
            $santriCollection = $santriCollection->filter(
                fn (Siswa $s) => PlottingKamarController::isSameKamar($s->kamar, $filterKamar)
            )->values();
        }

        $raporMap = PondokRapor::with('materis')
            ->where('periode_id', $periode->id)
            ->whereIn('siswa_id', $santriCollection->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        $rows = $santriCollection->map(function (Siswa $s) use ($raporMap, $allKamars) {
            $rapor = $raporMap->get($s->id);
            $kamarObj = $this->resolveKamarForSiswa($s, $allKamars);
            $pamongNama = trim((string) ($rapor?->pamong_nama ?: ($kamarObj?->resolved_wali_nama ?? '')));
            $pamongJabatan = trim((string) ($rapor?->pamong_jabatan ?: ($kamarObj?->resolved_wali_jabatan ?? 'Pamong')));

            $isNilaiLengkap = $rapor
                && $rapor->nilai_bacaan !== null
                && $rapor->nilai_hafalan !== null
                && $rapor->nilai_makna_keterangan !== null;

            return [
                'siswa'            => $s,
                'rapor'            => $rapor,
                'kamar_obj'        => $kamarObj,
                'pamong_nama'      => $pamongNama,
                'pamong_jabatan'   => $pamongJabatan,
                'tanggal_masuk'    => $this->resolveTanggalMasuk($s, $rapor),
                'materi_count'     => $rapor ? $rapor->materis->count() : 0,
                'is_nilai_lengkap' => $isNilaiLengkap,
            ];
        });

        return view('pondok.rapor.index', [
            'pondokCtx'      => $pondokCtx,
            'activeLokasi'   => $activeLokasi,
            'isAdmin'        => $isAdmin,
            'activeTab'      => $activeTab,
            'periode'        => $periode,
            'periodes'       => $periodes,
            'kelasList'      => $kelasList,
            'allowedKamars'  => $allowedKamars,
            'filterKelasId'  => $filterKelasId,
            'filterKamar'    => $filterKamar,
            'search'         => $search,
            'rows'           => $rows,
        ]);
    }

    /**
     * Endpoint JSON untuk membuka modal input Rapor Pondok 1 santri.
     */
    public function showSantri(Request $request, Siswa $siswa)
    {
        /** @var User $user */
        $user = auth()->user();
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($user);
        $this->ensureSantriAllowedForRapor($siswa, $user, $activeLokasi);

        $siswa->load(['pendaftaran', 'kelasPengajian']);
        [$periode] = $this->resolvePeriode($request, $activeLokasi);

        $rapor = PondokRapor::with('materis')
            ->where('periode_id', $periode->id)
            ->where('siswa_id', $siswa->id)
            ->first();

        $kamars = Kamar::with('waliKamarUser')->active()->forLokasiPondok($activeLokasi)->get();
        $kamarObj = $this->resolveKamarForSiswa($siswa, $kamars);

        $materis = $this->buildMateriRowsForSiswa($siswa, $rapor, false);

        return response()->json([
            'success' => true,
            'periode' => [
                'id'    => $periode->id,
                'label' => $periode->label,
            ],
            'siswa' => [
                'id'                 => $siswa->id,
                'nama_lengkap'       => $siswa->nama_lengkap,
                'kamar'              => $siswa->kamar ?: '-',
                'kelas_pengajian_id' => $siswa->kelas_pengajian_id,
                'kelas_pengajian'    => $siswa->kelasPengajian?->nama_kelas ?? '',
            ],
            'rapor' => [
                'nama_kelas_tampil'      => $rapor?->nama_kelas_tampil ?: ($siswa->kelasPengajian?->nama_kelas ?? ''),
                'tanggal_masuk'          => $this->resolveTanggalMasuk($siswa, $rapor) ?? '',
                'nilai_bacaan'           => $rapor?->nilai_bacaan,
                'nilai_hafalan'          => $rapor?->nilai_hafalan,
                'nilai_makna_keterangan' => $rapor?->nilai_makna_keterangan,
                'catatan_pamong'         => $rapor?->catatan_pamong ?? '',
                'pamong_nama'            => $rapor?->pamong_nama ?: ($kamarObj?->resolved_wali_nama ?? ''),
                'pamong_jabatan'         => $rapor?->pamong_jabatan ?: ($kamarObj?->resolved_wali_jabatan ?? 'Pamong'),
            ],
            'materis' => $materis,
        ]);
    }

    /**
     * Endpoint JSON untuk menarik ulang halaman terisi dari Capaian Materi siswa.
     */
    public function tarikCapaian(Request $request, Siswa $siswa)
    {
        /** @var User $user */
        $user = auth()->user();
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($user);
        $this->ensureSantriAllowedForRapor($siswa, $user, $activeLokasi);

        $siswa->load(['kelasPengajian']);
        [$periode] = $this->resolvePeriode($request, $activeLokasi);

        $rapor = PondokRapor::with('materis')
            ->where('periode_id', $periode->id)
            ->where('siswa_id', $siswa->id)
            ->first();

        $materis = $this->buildMateriRowsForSiswa($siswa, $rapor, true);

        return response()->json([
            'success' => true,
            'message' => 'Halaman terisi berhasil ditarik dari Capaian Materi santri.',
            'materis' => $materis,
        ]);
    }

    /**
     * Simpan Rapor Pondok santri (live-save AJAX tanpa reload).
     */
    public function saveSantri(Request $request, Siswa $siswa)
    {
        /** @var User $user */
        $user = auth()->user();
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($user);
        $this->ensureSantriAllowedForRapor($siswa, $user, $activeLokasi);

        $validated = $request->validate([
            'periode_id'                  => 'nullable|integer|exists:pondok_rapor_periodes,id',
            'nama_kelas_tampil'           => 'nullable|string|max:100',
            'tanggal_masuk'               => 'nullable|date',
            'nilai_bacaan'                => 'nullable|integer|min:0|max:100',
            'nilai_hafalan'               => 'nullable|integer|min:0|max:100',
            'nilai_makna_keterangan'      => 'nullable|integer|min:0|max:100',
            'catatan_pamong'              => 'nullable|string|max:3000',
            'pamong_nama'                 => 'nullable|string|max:150',
            'pamong_jabatan'              => 'nullable|string|max:100',
            'materis'                     => 'nullable|array',
            'materis.*.kurikulum_id'      => 'nullable|integer|exists:pondok_rapor_kurikulums,id',
            'materis.*.nama_materi'       => 'required|string|max:180',
            'materis.*.jumlah_halaman'    => 'required|integer|min:0|max:5000',
            'materis.*.halaman_terisi'    => 'required|integer|min:0|max:5000',
            'materis.*.keterangan_custom' => 'nullable|string|max:150',
        ]);

        [$periode] = $this->resolvePeriode($request, $activeLokasi);

        $tanggalMasuk = !empty($validated['tanggal_masuk'])
            ? Carbon::parse($validated['tanggal_masuk'])->toDateString()
            : null;

        $rapor = DB::transaction(function () use ($validated, $periode, $siswa, $user, $tanggalMasuk) {
            $rapor = PondokRapor::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'siswa_id'   => $siswa->id,
                ],
                [
                    'kelas_pengajian_id'     => $siswa->kelas_pengajian_id,
                    'nama_kelas_tampil'      => trim((string) ($validated['nama_kelas_tampil'] ?? '')) ?: ($siswa->kelasPengajian?->nama_kelas ?? null),
                    'tanggal_masuk'          => $tanggalMasuk,
                    'nilai_bacaan'           => $validated['nilai_bacaan'] ?? null,
                    'nilai_hafalan'          => $validated['nilai_hafalan'] ?? null,
                    'nilai_makna_keterangan' => $validated['nilai_makna_keterangan'] ?? null,
                    'catatan_pamong'         => trim((string) ($validated['catatan_pamong'] ?? '')) ?: null,
                    'pamong_nama'            => trim((string) ($validated['pamong_nama'] ?? '')) ?: null,
                    'pamong_jabatan'         => trim((string) ($validated['pamong_jabatan'] ?? '')) ?: null,
                    'updated_by'             => $user->id,
                ]
            );

            // Sinkronkan tanggal masuk kelas pengajian ke profil siswa bila diubah di rapor
            if ($tanggalMasuk !== null) {
                $siswa->update(['tanggal_masuk_pengajian' => $tanggalMasuk]);
            }

            if (array_key_exists('materis', $validated)) {
                $rapor->materis()->delete();
                foreach (array_values($validated['materis'] ?? []) as $idx => $mRow) {
                    $total = max(0, (int) ($mRow['jumlah_halaman'] ?? 0));
                    $terisi = max(0, (int) ($mRow['halaman_terisi'] ?? 0));
                    if ($total > 0 && $terisi > $total) {
                        $terisi = $total;
                    }

                    PondokRaporMateri::create([
                        'pondok_rapor_id'   => $rapor->id,
                        'kurikulum_id'      => !empty($mRow['kurikulum_id']) ? (int) $mRow['kurikulum_id'] : null,
                        'urutan'            => $idx + 1,
                        'nama_materi'       => trim((string) $mRow['nama_materi']),
                        'jumlah_halaman'    => $total,
                        'halaman_terisi'    => $terisi,
                        'keterangan_custom' => trim((string) ($mRow['keterangan_custom'] ?? '')) ?: null,
                    ]);
                }
            }

            return $rapor->load('materis');
        });

        $message = "Rapor Pondok {$siswa->nama_lengkap} berhasil disimpan.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'          => true,
                'message'          => $message,
                'siswa_id'         => $siswa->id,
                'materi_count'     => $rapor->materis->count(),
                'is_nilai_lengkap' => $rapor->nilai_bacaan !== null && $rapor->nilai_hafalan !== null && $rapor->nilai_makna_keterangan !== null,
                'pamong_nama'      => $rapor->pamong_nama ?? '',
                'tanggal_masuk'    => $rapor->tanggal_masuk?->toDateString() ?? '',
            ]);
        }

        return redirect()->route('pondok.rapor.index', ['periode_id' => $periode->id])->with('success', $message);
    }

    /**
     * Cetak Rapor Pondok 1 santri (A4 berwatermark).
     */
    public function cetak(Request $request, Siswa $siswa)
    {
        /** @var User $user */
        $user = auth()->user();
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($user);
        $this->ensureSantriAllowedForRapor($siswa, $user, $activeLokasi);

        $siswa->load(['pendaftaran', 'kelasPengajian']);
        [$periode] = $this->resolvePeriode($request, $activeLokasi);

        $kamars = Kamar::with('waliKamarUser')->active()->forLokasiPondok($activeLokasi)->get();
        $items = [$this->preparePrintPayload($siswa, $periode, $kamars)];

        return view('pondok.rapor.cetak', [
            'periode'   => $periode,
            'items'     => $items,
            'pageTitle' => 'Rapor Pondok — ' . $siswa->nama_lengkap,
        ]);
    }

    /**
     * Cetak Rapor Pondok massal berdasarkan filter kelas pengajian / kamar (tetap patuh isolasi Wali Kamar & Lokasi).
     */
    public function cetakMassal(Request $request)
    {
        /** @var User $user */
        $user = auth()->user();
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($user);
        $isAdmin = $this->isAdminRapor($user);

        [$periode] = $this->resolvePeriode($request, $activeLokasi);

        $allKamars = Kamar::with('waliKamarUser')->active()->forLokasiPondok($activeLokasi)->get();
        $allowedKamars = $isAdmin ? $allKamars : $this->waliKamarsForUser($user, $activeLokasi);

        $q = Siswa::with(['pendaftaran', 'kelasPengajian'])
            ->masihTerdaftar()
            ->forLokasiPondok($activeLokasi ?: PondokLokasi::SEMUA)
            ->orderBy('nama_lengkap');

        if ($request->filled('kelas_pengajian_id')) {
            $q->where('kelas_pengajian_id', (int) $request->input('kelas_pengajian_id'));
        }

        $santris = $q->get();

        if (!$isAdmin) {
            $santris = $santris->filter(function (Siswa $s) use ($allowedKamars) {
                return $allowedKamars->contains(
                    fn (Kamar $k) => PlottingKamarController::isSameKamar($s->kamar, $k->nama_kamar)
                );
            })->values();
        }

        $filterKamar = trim((string) $request->get('kamar', ''));
        if ($filterKamar !== '') {
            $santris = $santris->filter(
                fn (Siswa $s) => PlottingKamarController::isSameKamar($s->kamar, $filterKamar)
            )->values();
        }

        if ($santris->isEmpty()) {
            return redirect()->route('pondok.rapor.index', $request->query())
                ->with('error', 'Tidak ada santri yang sesuai filter untuk dicetak.');
        }

        // Batch-preload seluruh rapor, kurikulum, dan capaian dalam 3 query (hilangkan N+1 pada 400+ santri)
        $siswaIds = $santris->pluck('id')->all();
        $kelasIds = $santris->pluck('kelas_pengajian_id')->filter()->unique()->values()->all();

        $raporBySiswa = PondokRapor::with('materis')
            ->where('periode_id', $periode->id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->keyBy('siswa_id');

        $kurikulumByKelas = !empty($kelasIds)
            ? PondokRaporKurikulum::with('materi')
                ->whereIn('kelas_pengajian_id', $kelasIds)
                ->where('is_active', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->groupBy('kelas_pengajian_id')
            : collect();

        $capaianBySiswa = PondokCapaianMateri::whereIn('siswa_id', $siswaIds)
            ->get()
            ->groupBy('siswa_id');

        $items = $santris->map(function (Siswa $s) use ($periode, $allKamars, $raporBySiswa, $kurikulumByKelas, $capaianBySiswa) {
            return $this->preparePrintPayload(
                $s,
                $periode,
                $allKamars,
                $raporBySiswa->get($s->id),
                $s->kelas_pengajian_id ? ($kurikulumByKelas->get($s->kelas_pengajian_id) ?? collect()) : collect(),
                $capaianBySiswa->get($s->id) ?? collect(),
                true
            );
        })->all();

        return view('pondok.rapor.cetak', [
            'periode'   => $periode,
            'items'     => $items,
            'pageTitle' => 'Cetak Massal Rapor Pondok (' . count($items) . ' Santri)',
        ]);
    }

    /**
     * Siapkan struktur data cetak A4 per santri.
     *
     * @return array<string, mixed>
     */
    protected function preparePrintPayload(
        Siswa $siswa,
        PondokRaporPeriode $periode,
        Collection $kamars,
        ?PondokRapor $preloadedRapor = null,
        ?Collection $preloadedKurikulums = null,
        ?Collection $preloadedCapaians = null,
        bool $raporPreloaded = false
    ): array {
        $rapor = $raporPreloaded
            ? $preloadedRapor
            : PondokRapor::with('materis')
                ->where('periode_id', $periode->id)
                ->where('siswa_id', $siswa->id)
                ->first();

        $kamarObj = $this->resolveKamarForSiswa($siswa, $kamars);
        $materis = $this->buildMateriRowsForSiswa($siswa, $rapor, false, $preloadedKurikulums, $preloadedCapaians);

        $tglMasukRaw = $this->resolveTanggalMasuk($siswa, $rapor);
        $tglMasukLabel = $tglMasukRaw ? Carbon::parse($tglMasukRaw)->translatedFormat('d F Y') : '-';

        $kelasLabel = trim((string) ($rapor?->nama_kelas_tampil ?: ($siswa->kelasPengajian?->nama_kelas ?? '-')));
        $pamongNama = trim((string) ($rapor?->pamong_nama ?: ($kamarObj?->resolved_wali_nama ?? '')));
        $pamongJabatan = trim((string) ($rapor?->pamong_jabatan ?: ($kamarObj?->resolved_wali_jabatan ?? 'Pamong')));

        return [
            'siswa'          => $siswa,
            'nama'           => $siswa->nama_lengkap,
            'tanggal_masuk'  => $tglMasukLabel,
            'kelas'          => $kelasLabel,
            'materis'        => $materis,
            'kemampuan'      => [
                [
                    'no'    => 1,
                    'label' => 'Bacaan',
                    'angka' => $rapor?->nilai_bacaan,
                    'huruf' => Terbilang::convert($rapor?->nilai_bacaan),
                ],
                [
                    'no'    => 2,
                    'label' => 'Hafalan',
                    'angka' => $rapor?->nilai_hafalan,
                    'huruf' => Terbilang::convert($rapor?->nilai_hafalan),
                ],
                [
                    'no'    => 3,
                    'label' => 'Makna dan Keterangan',
                    'angka' => $rapor?->nilai_makna_keterangan,
                    'huruf' => Terbilang::convert($rapor?->nilai_makna_keterangan),
                ],
            ],
            'catatan_pamong' => trim((string) ($rapor?->catatan_pamong ?? '')),
            'pamong_jabatan' => $pamongJabatan,
            'pamong_nama'    => $pamongNama,
        ];
    }

    // =========================================================================
    // PENGATURAN PERIODE & CETAK RAPOR PONDOK (KHUSUS ADMIN)
    // =========================================================================

    public function storePeriode(Request $request)
    {
        if (!$this->isAdminRapor(auth()->user())) {
            abort(403, 'Hanya Admin Pondok atau Yayasan yang dapat mengelola periode rapor.');
        }

        $validated = $request->validate([
            'tahun_ajaran'        => 'required|string|max:20',
            'semester'            => 'required|in:Ganjil,Genap',
            'tempat_rapor'        => 'nullable|string|max:100',
            'tanggal_rapor'       => 'nullable|date',
            'tampilkan_watermark' => 'nullable|boolean',
            'set_active'          => 'nullable|boolean',
        ]);

        $activeLokasi = PondokLokasi::activePondokScopeLokasi(auth()->user()) ?: PondokLokasi::SEMUA;

        if ($request->boolean('set_active')) {
            PondokRaporPeriode::where('lokasi_pondok', $activeLokasi)->update(['is_active' => false]);
        }

        $created = PondokRaporPeriode::create([
            'lokasi_pondok'       => $activeLokasi,
            'tahun_ajaran'        => trim($validated['tahun_ajaran']),
            'semester'            => $validated['semester'],
            'tempat_rapor'        => trim((string) ($validated['tempat_rapor'] ?? '')) ?: 'Madiun',
            'tanggal_rapor'       => $validated['tanggal_rapor'] ?? now()->toDateString(),
            'tampilkan_watermark' => $request->has('tampilkan_watermark') ? $request->boolean('tampilkan_watermark') : true,
            'is_active'           => $request->boolean('set_active'),
        ]);

        if ($created->is_active) {
            session(['pondok_rapor_periode_id' => $created->id]);
        }

        return redirect()->route('pondok.rapor.index', ['tab' => 'periode'])
            ->with('success', "Periode Rapor Pondok {$created->label} berhasil ditambahkan.");
    }

    public function updatePeriode(Request $request, PondokRaporPeriode $periode)
    {
        if (!$this->isAdminRapor(auth()->user())) {
            abort(403, 'Hanya Admin Pondok atau Yayasan yang dapat mengubah pengaturan rapor.');
        }

        PondokLokasi::ensureRecordLokasiAllowed($periode->lokasi_pondok, auth()->user(), 'periode rapor', false);

        $validated = $request->validate([
            'tempat_rapor'        => 'required|string|max:100',
            'tanggal_rapor'       => 'nullable|date',
            'tampilkan_watermark' => 'nullable|boolean',
        ]);

        $periode->update([
            'tempat_rapor'        => trim($validated['tempat_rapor']),
            'tanggal_rapor'       => $validated['tanggal_rapor'] ?? null,
            'tampilkan_watermark' => $request->boolean('tampilkan_watermark'),
        ]);

        return redirect()->route('pondok.rapor.index', ['tab' => 'periode', 'periode_id' => $periode->id])
            ->with('success', "Pengaturan cetak periode {$periode->label} berhasil disimpan.");
    }

    public function activatePeriode(Request $request, PondokRaporPeriode $periode)
    {
        if (!$this->isAdminRapor(auth()->user())) {
            abort(403, 'Hanya Admin Pondok atau Yayasan yang dapat mengaktifkan periode rapor.');
        }

        PondokLokasi::ensureRecordLokasiAllowed($periode->lokasi_pondok, auth()->user(), 'periode rapor', false);

        PondokRaporPeriode::where('lokasi_pondok', $periode->lokasi_pondok)->update(['is_active' => false]);
        $periode->update(['is_active' => true]);
        session(['pondok_rapor_periode_id' => $periode->id]);

        return redirect()->route('pondok.rapor.index', ['tab' => 'periode', 'periode_id' => $periode->id])
            ->with('success', "Periode {$periode->label} sekarang menjadi periode aktif.");
    }
}
