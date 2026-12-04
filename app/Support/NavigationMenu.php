<?php

namespace App\Support;

use App\Models\Lembaga;
use App\Models\User;

class NavigationMenu
{
    /**
     * Request-scoped cache agar build() tidak dijalankan berulang
     * saat dipanggil di Beranda maupun Layout pada request yang sama.
     *
     * @var array<string, array<string, mixed>>
     */
    private static array $cache = [];

    /**
     * Bangun struktur lengkap navigasi 5 kategori berdasarkan hak akses pengguna aktif.
     *
     * @return array{
     *     categories: array<int, array<string, mixed>>,
     *     categories_by_key: array<string, array<string, mixed>>,
     *     launcher_categories: array<int, array<string, mixed>>,
     *     mobile_tabs: array<int, array<string, mixed>>,
     *     pending_guru_count: int
     * }
     */
    public static function forCurrentRequest(?User $authUser): array
    {
        $request = request();
        $activeLembaga = session()->isStarted() ? (string) session('active_lembaga', '') : '';
        $cacheKey = spl_object_id($request) . ':' . ($authUser?->id ?? 'guest') . ':' . $activeLembaga;

        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        // Batasi ukuran cache agar ramah memori pada suite test panjang
        if (count(self::$cache) > 8) {
            self::$cache = [];
        }

        return self::$cache[$cacheKey] = self::build($authUser);
    }

    /**
     * Bangun ulang seluruh kategori navigasi secara dinamis.
     *
     * @return array<string, mixed>
     */
    public static function build(?User $authUser): array
    {
        $can = static function (string $menu, string $action = 'view') use ($authUser): bool {
            return !$authUser || $authUser->canDo($menu, $action);
        };

        // Hitung pending approval guru sekolah sekali saja (scoped per lembaga aktif)
        $scopedFormal = $authUser ? Lembaga::activeScopedFormal($authUser) : null;
        $pendingGuruQuery = User::where('mapel_status', 'menunggu');
        if ($scopedFormal) {
            $pendingGuruQuery->forLembagaModel($scopedFormal);
        }
        $pendingGuruCount = $pendingGuruQuery->count();

        // ============================================================
        // 1. KATEGORI: UTAMA & KESISWAAN
        // ============================================================
        $utamaDirect = [
            [
                'label' => 'Beranda',
                'url' => route('beranda'),
                'icon' => 'beranda',
                'is_active' => request()->routeIs('beranda'),
            ],
        ];

        $utamaGroups = [];

        if ($can('pendaftaran')) {
            $utamaGroups[] = [
                'id' => 'navGroupPendaftaran',
                'toggle_id' => 'togglePendaftaran',
                'label' => 'Pendaftaran',
                'icon' => 'pendaftaran',
                'is_active' => request()->routeIs('pendaftaran.*') || request()->routeIs('penerimaan.*'),
                'items' => [
                    [
                        'label' => 'Link Penerimaan',
                        'url' => route('penerimaan.index'),
                        'is_active' => request()->routeIs('penerimaan.*'),
                    ],
                    [
                        'label' => 'Data Pendaftar',
                        'url' => route('pendaftaran.index'),
                        'is_active' => request()->routeIs('pendaftaran.*'),
                    ],
                ],
            ];
        }

        $dataWargaItems = [];
        if ($can('siswa')) {
            $dataWargaItems[] = [
                'label' => 'Siswa',
                'url' => route('siswa'),
                'is_active' => request()->routeIs('siswa*'),
            ];
        }
        if ($can('guru_warga')) {
            $dataWargaItems[] = [
                'label' => 'Guru',
                'url' => route('data-warga.guru'),
                'is_active' => request()->routeIs('data-warga.guru*'),
            ];
        }
        if ($can('lulus_warga')) {
            $dataWargaItems[] = [
                'label' => 'Lulus',
                'url' => route('data-warga.lulus'),
                'is_active' => request()->routeIs('data-warga.lulus*'),
            ];
        }
        if ($can('mutasi_warga')) {
            $dataWargaItems[] = [
                'label' => 'Mutasi',
                'url' => route('data-warga.mutasi'),
                'is_active' => request()->routeIs('data-warga.mutasi*'),
            ];
        }
        if (!empty($dataWargaItems)) {
            $utamaGroups[] = [
                'id' => 'navGroupDataWarga',
                'toggle_id' => 'toggleDataWarga',
                'label' => 'Data Warga',
                'icon' => 'data_warga',
                'is_active' => request()->routeIs('siswa*') || request()->routeIs('data-warga.*'),
                'items' => $dataWargaItems,
            ];
        }

        // ============================================================
        // 2. KATEGORI: AKADEMIK SEKOLAH
        // ============================================================
        $sekolahGroups = [];

        $sekolahItems = [];
        if ($can('sekolah_jurnal')) {
            $sekolahItems[] = [
                'label' => 'Jurnal',
                'url' => route('sekolah.jurnal'),
                'is_active' => request()->routeIs('sekolah.jurnal*'),
            ];
        }
        if ($can('sekolah_rekap_jurnal')) {
            $sekolahItems[] = [
                'label' => 'Rekap Jurnal',
                'url' => route('sekolah.rekap-jurnal'),
                'is_active' => request()->routeIs('sekolah.rekap-jurnal*'),
            ];
        }
        if ($can('ekskul')) {
            $sekolahItems[] = [
                'label' => 'Ekstrakurikuler',
                'url' => route('sekolah.ekskul.index'),
                'is_active' => request()->routeIs('sekolah.ekskul.*'),
            ];
        }
        if ($can('jadwal_pelajaran')) {
            $sekolahItems[] = [
                'label' => 'Jadwal Pelajaran',
                'url' => route('jadwal-pelajaran.index'),
                'is_active' => request()->routeIs('jadwal-pelajaran.index') || request()->routeIs('jadwal-pelajaran.cetak'),
            ];
        }
        if ($can('jadwal_saya')) {
            $sekolahItems[] = [
                'label' => 'Jadwal Mengajar Saya',
                'url' => route('jadwal-pelajaran.saya'),
                'is_active' => request()->routeIs('jadwal-pelajaran.saya*'),
            ];
        }
        if (!empty($sekolahItems)) {
            $sekolahGroups[] = [
                'id' => 'navGroupSekolah',
                'toggle_id' => 'toggleSekolah',
                'label' => 'Sekolah',
                'icon' => 'sekolah',
                'is_active' => request()->routeIs('sekolah.jurnal*')
                    || request()->routeIs('sekolah.rekap-jurnal*')
                    || request()->routeIs('jadwal-pelajaran.*')
                    || request()->routeIs('sekolah.ekskul.*'),
                'items' => $sekolahItems,
            ];
        }

        $ujianItems = [];
        if ($can('ujian_soal')) {
            $ujianItems[] = [
                'label' => 'Soal Ujian',
                'url' => route('ujian.soal'),
                'is_active' => request()->routeIs('ujian.soal*')
                    || request()->routeIs('ujian.index*')
                    || request()->routeIs('ujian.create*')
                    || request()->routeIs('ujian.edit*')
                    || request()->routeIs('ujian.kunci*')
                    || request()->routeIs('ujian.butir-soal*')
                    || request()->routeIs('ujian.pengaturan*'),
            ];
        }
        if ($can('ujian_ljk')) {
            $ujianItems[] = [
                'label' => 'LJK',
                'url' => route('ujian.ljk'),
                'is_active' => request()->routeIs('ujian.ljk*'),
            ];
        }
        if ($can('ujian_sesi')) {
            $ujianItems[] = [
                'label' => 'Sesi Ujian',
                'url' => route('ujian.sesi'),
                'is_active' => request()->routeIs('ujian.sesi*') || request()->routeIs('ujian.proyektor*'),
            ];
        }
        if ($can('ujian_berita_acara')) {
            $ujianItems[] = [
                'label' => 'Daftar Hadir & Berita Acara',
                'url' => route('ujian.berita-acara'),
                'is_active' => request()->routeIs('ujian.berita-acara*')
                    || request()->routeIs('ujian.daftar-hadir*')
                    || request()->routeIs('ujian.cetak-daftar-hadir*')
                    || request()->routeIs('ujian.cetak-berita-acara*'),
            ];
        }
        if ($can('ujian_koreksi')) {
            $ujianItems[] = [
                'label' => 'Koreksi Ujian',
                'url' => route('ujian.koreksi'),
                'is_active' => request()->routeIs('ujian.koreksi*') || request()->routeIs('ujian.upload-scan*'),
            ];
        }
        if ($can('ujian_nilai')) {
            $ujianItems[] = [
                'label' => 'Nilai Ujian',
                'url' => route('ujian.nilai'),
                'is_active' => request()->routeIs('ujian.nilai*') || request()->routeIs('ujian.hasil*'),
            ];
        }
        if (!empty($ujianItems) || $can('ujian')) {
            $sekolahGroups[] = [
                'id' => 'navGroupUjian',
                'toggle_id' => 'toggleUjian',
                'label' => 'Ujian',
                'icon' => 'ujian',
                'is_active' => request()->routeIs('ujian.*'),
                'items' => $ujianItems,
            ];
        }

        $perpusItems = [];
        if ($can('daftar_buku')) {
            $perpusItems[] = [
                'label' => 'Daftar Buku',
                'url' => route('perpustakaan.buku.index'),
                'is_active' => request()->routeIs('perpustakaan.buku.*'),
            ];
        }
        if ($can('pinjam_buku')) {
            $perpusItems[] = [
                'label' => 'Pinjam Buku',
                'url' => route('perpustakaan.pinjam.index'),
                'is_active' => request()->routeIs('perpustakaan.pinjam.*'),
            ];
        }
        if (!empty($perpusItems)) {
            $sekolahGroups[] = [
                'id' => 'navGroupPerpustakaan',
                'toggle_id' => 'togglePerpustakaan',
                'label' => 'Perpustakaan',
                'icon' => 'perpustakaan',
                'is_active' => request()->routeIs('perpustakaan.*'),
                'items' => $perpusItems,
            ];
        }

        // ============================================================
        // 3. KATEGORI: PONDOK & KESANTRIAN
        // ============================================================
        $pondokGroups = [];

        $pondokItems = [];
        if ($can('materi_pondok')) {
            $pondokItems[] = [
                'label' => 'Daftar Materi',
                'url' => route('pondok.materi.index'),
                'is_active' => request()->routeIs('pondok.materi.*'),
            ];
        }
        if ($can('target_pengajian')) {
            $pondokItems[] = [
                'label' => 'Target Pengajian',
                'url' => route('pondok.target.index'),
                'is_active' => request()->routeIs('pondok.target.*'),
            ];
        }
        if ($can('jurnal_mengaji')) {
            $pondokItems[] = [
                'label' => 'Jurnal Mengaji',
                'url' => route('pondok.jurnal.index'),
                'is_active' => request()->routeIs('pondok.jurnal.*'),
            ];
        }
        if ($can('capaian_materi')) {
            $pondokItems[] = [
                'label' => 'Capaian Materi',
                'url' => route('pondok.capaian.index'),
                'is_active' => request()->routeIs('pondok.capaian.*'),
            ];
        }
        if (!empty($pondokItems)) {
            $pondokGroups[] = [
                'id' => 'navGroupPondok',
                'toggle_id' => 'togglePondok',
                'label' => 'Pondok',
                'icon' => 'pondok',
                'is_active' => request()->routeIs('pondok.materi.*')
                    || request()->routeIs('pondok.target.*')
                    || request()->routeIs('pondok.jurnal.*')
                    || request()->routeIs('pondok.rekap-jurnal*')
                    || request()->routeIs('pondok.capaian.*'),
                'items' => $pondokItems,
            ];
        }

        $perizinanItems = [];
        if ($can('perizinan_sambang')) {
            $perizinanItems[] = [
                'label' => 'Sambang',
                'url' => route('perizinan.sambang'),
                'is_active' => request()->routeIs('perizinan.sambang*'),
            ];
        }
        if ($can('perizinan_sakit')) {
            $perizinanItems[] = [
                'label' => 'Sakit',
                'url' => route('perizinan.sakit'),
                'is_active' => request()->routeIs('perizinan.sakit*'),
            ];
        }
        if ($can('perizinan_haid')) {
            $perizinanItems[] = [
                'label' => 'Haid',
                'url' => route('perizinan.haid'),
                'is_active' => request()->routeIs('perizinan.haid*'),
                'dot_color' => '#ec4899',
            ];
        }
        if (!empty($perizinanItems)) {
            $pondokGroups[] = [
                'id' => 'navGroupPerizinan',
                'toggle_id' => 'togglePerizinan',
                'label' => 'Perizinan',
                'icon' => 'perizinan',
                'is_active' => request()->routeIs('perizinan.*'),
                'items' => $perizinanItems,
            ];
        }

        $pelanggaranItems = [];
        if ($can('pelanggaran_input', 'view') || $can('pelanggaran_input', 'create')) {
            $pelanggaranItems[] = [
                'label' => 'Input Pelanggaran',
                'url' => route('pelanggaran.input'),
                'is_active' => request()->routeIs('pelanggaran.input'),
            ];
        }
        if ($can('pelanggaran_rekap')) {
            $pelanggaranItems[] = [
                'label' => 'Rekap Pelanggaran',
                'url' => route('pelanggaran.rekap'),
                'is_active' => request()->routeIs('pelanggaran.rekap'),
            ];
        }
        if (!empty($pelanggaranItems)) {
            $pondokGroups[] = [
                'id' => 'navGroupPelanggaran',
                'toggle_id' => 'togglePelanggaran',
                'label' => 'Pelanggaran',
                'icon' => 'pelanggaran',
                'is_active' => request()->routeIs('pelanggaran.*'),
                'items' => $pelanggaranItems,
            ];
        }

        // ============================================================
        // 4. KATEGORI: PRESENSI, REKAP & ANALISIS
        // ============================================================
        $presensiGroups = [];

        $rfidItems = [];
        if ($can('nfc')) {
            $rfidItems[] = [
                'label' => 'Input NFC',
                'url' => route('nfc.index'),
                'is_active' => request()->routeIs('nfc.*'),
            ];
        }
        if ($can('monitor_rfid')) {
            $rfidItems[] = [
                'label' => 'Monitor Live RFID',
                'url' => route('dashboard-presensi'),
                'is_active' => request()->routeIs('dashboard-presensi*'),
            ];
        }
        if ($can('pengaturan_sesi')) {
            $rfidItems[] = [
                'label' => 'Sesi Presensi RFID',
                'url' => route('pengaturan.sesi'),
                'is_active' => request()->routeIs('pengaturan.sesi*'),
            ];
        }
        if (!empty($rfidItems)) {
            $presensiGroups[] = [
                'id' => 'navGroupRfid',
                'toggle_id' => 'toggleRfid',
                'label' => 'Perangkat & RFID',
                'icon' => 'rfid',
                'is_active' => request()->routeIs('nfc.*')
                    || request()->routeIs('dashboard-presensi*')
                    || request()->routeIs('pengaturan.sesi*'),
                'items' => $rfidItems,
            ];
        }

        $rekapItems = [];
        if ($can('rekap_sholat')) {
            $rekapItems[] = [
                'label' => 'Sholat',
                'url' => route('rekap.sholat.index'),
                'is_active' => request()->routeIs('rekap.sholat.*'),
            ];
        }
        if ($can('rekap_pengajian')) {
            $rekapItems[] = [
                'label' => 'Pengajian',
                'url' => route('rekap.pengajian.index'),
                'is_active' => request()->routeIs('rekap.pengajian.*') || request()->routeIs('pondok.rekap-absensi*'),
            ];
        }
        if ($can('rekap_sekolah')) {
            $rekapItems[] = [
                'label' => 'Sekolah',
                'url' => route('rekap-absensi.sekolah'),
                'is_active' => request()->routeIs('rekap-absensi.sekolah*') || request()->routeIs('sekolah.rekap-absensi*'),
            ];
        }
        if ($can('rekap_guru')) {
            $rekapItems[] = [
                'label' => 'Guru',
                'url' => route('rekap-absensi.guru'),
                'is_active' => request()->routeIs('rekap-absensi.guru*'),
                'title' => 'Rekap Absensi Guru',
            ];
        }
        if ($can('rekap_ekskul')) {
            $rekapItems[] = [
                'label' => 'Ekstrakurikuler',
                'url' => route('rekap-absensi.ekskul'),
                'is_active' => request()->routeIs('rekap-absensi.ekskul*'),
            ];
        }
        if (!empty($rekapItems)) {
            $presensiGroups[] = [
                'id' => 'navGroupRekapAbsensi',
                'toggle_id' => 'toggleRekapAbsensi',
                'label' => 'Rekap',
                'icon' => 'rekap',
                'is_active' => request()->routeIs('rekap-absensi.*')
                    || request()->routeIs('rekap.sholat.*')
                    || request()->routeIs('rekap.pengajian.*')
                    || request()->routeIs('pondok.rekap-absensi*')
                    || request()->routeIs('rekap.pondok.*')
                    || request()->routeIs('sekolah.rekap-absensi*'),
                'items' => $rekapItems,
            ];
        }

        $analisisItems = [];
        if ($can('analisis_ketertiban')) {
            $analisisItems[] = [
                'label' => 'Ketertiban Siswa',
                'url' => route('analisis.ketertiban.index'),
                'is_active' => request()->routeIs('analisis.ketertiban.*'),
            ];
        }
        if (!empty($analisisItems)) {
            $presensiGroups[] = [
                'id' => 'navGroupAnalisis',
                'toggle_id' => 'toggleAnalisis',
                'label' => 'Analisis',
                'icon' => 'analisis',
                'is_active' => request()->routeIs('analisis.*'),
                'items' => $analisisItems,
            ];
        }

        // ============================================================
        // 5. KATEGORI: PENGATURAN & SISTEM
        // ============================================================
        $pengaturanGroups = [];

        $pengaturanSekolahItems = [];
        if ($can('guru_sekolah')) {
            $pengaturanSekolahItems[] = [
                'label' => 'Guru Sekolah',
                'url' => route('guru-sekolah.index'),
                'is_active' => request()->routeIs('guru-sekolah*'),
                'badge' => $pendingGuruCount > 0 ? $pendingGuruCount : null,
            ];
        }
        if ($can('plotting_mapel')) {
            $pengaturanSekolahItems[] = [
                'label' => 'Plotting Mata Pelajaran',
                'url' => route('plotting-mapel.index'),
                'is_active' => request()->routeIs('plotting-mapel*'),
            ];
        }
        if ($can('plotting_kelas')) {
            $pengaturanSekolahItems[] = [
                'label' => 'Plotting Kelas',
                'url' => route('plotting-kelas.index'),
                'is_active' => request()->routeIs('plotting-kelas*'),
            ];
        }
        if ($can('plotting_ekskul')) {
            $pengaturanSekolahItems[] = [
                'label' => 'Ekstrakurikuler',
                'url' => route('plotting-ekskul.index'),
                'is_active' => request()->routeIs('plotting-ekskul*'),
            ];
        }
        if (!empty($pengaturanSekolahItems)) {
            $pengaturanGroups[] = [
                'id' => 'navGroupPengaturan',
                'toggle_id' => 'togglePengaturan',
                'label' => 'Pengaturan Sekolah',
                'icon' => 'pengaturan_sekolah',
                'is_active' => request()->routeIs('pengaturan-absensi.*')
                    || request()->routeIs('guru-sekolah.*')
                    || request()->routeIs('plotting-mapel.*')
                    || request()->routeIs('plotting-kelas.*')
                    || request()->routeIs('plotting-ekskul.*'),
                'items' => $pengaturanSekolahItems,
            ];
        }

        $pengaturanPondokItems = [];
        if ($can('plotting_kamar')) {
            $pengaturanPondokItems[] = [
                'label' => 'Plotting Kamar',
                'url' => route('plotting-kamar.index'),
                'is_active' => request()->routeIs('plotting-kamar*'),
            ];
        }
        if ($can('plotting_pengajian')) {
            $pengaturanPondokItems[] = [
                'label' => 'Plotting Pengajian',
                'url' => route('plotting-pengajian.index'),
                'is_active' => request()->routeIs('plotting-pengajian*'),
            ];
        }
        if ($can('guru_pondok')) {
            $pengaturanPondokItems[] = [
                'label' => 'Plotting Guru Pondok',
                'url' => route('guru-pondok.index'),
                'is_active' => request()->routeIs('guru-pondok*'),
            ];
        }
        if (!empty($pengaturanPondokItems)) {
            $pengaturanGroups[] = [
                'id' => 'navGroupPengaturanPondok',
                'toggle_id' => 'togglePengaturanPondok',
                'label' => 'Pengaturan Pondok',
                'icon' => 'pengaturan_pondok',
                'is_active' => request()->routeIs('plotting-kamar.*')
                    || request()->routeIs('plotting-pengajian.*')
                    || request()->routeIs('guru-pondok.*'),
                'items' => $pengaturanPondokItems,
            ];
        }

        $masterItems = [];
        if ($can('master_jam')) {
            $masterItems[] = [
                'label' => 'Jam Pelajaran',
                'url' => route('master.jam-pelajaran.index'),
                'is_active' => request()->routeIs('master.jam-pelajaran.*'),
            ];
        }
        if ($can('master_lembaga')) {
            $masterItems[] = [
                'label' => 'Lembaga',
                'url' => route('master.lembaga.index'),
                'is_active' => request()->routeIs('master.lembaga.*'),
            ];
        }
        if ($can('master_import_siswa')) {
            $masterItems[] = [
                'label' => 'Import Siswa',
                'url' => route('master.import-siswa.index'),
                'is_active' => request()->routeIs('master.import-siswa.*'),
            ];
        }
        if (!empty($masterItems)) {
            $pengaturanGroups[] = [
                'id' => 'navGroupDataMaster',
                'toggle_id' => 'toggleDataMaster',
                'label' => 'Data Master',
                'icon' => 'data_master',
                'is_active' => request()->routeIs('master.*'),
                'items' => $masterItems,
            ];
        }

        if ($can('pengguna')) {
            $pengaturanGroups[] = [
                'id' => 'navGroupPengguna',
                'toggle_id' => 'togglePengguna',
                'label' => 'Pengguna & Akses',
                'icon' => 'pengguna',
                'is_active' => request()->routeIs('pengguna.*') || request()->routeIs('template-akses.*'),
                'items' => [
                    [
                        'label' => 'Daftar Pengguna',
                        'url' => route('pengguna.index'),
                        'is_active' => request()->routeIs('pengguna.*'),
                    ],
                    [
                        'label' => 'Template Hak Akses',
                        'url' => route('template-akses.index'),
                        'is_active' => request()->routeIs('template-akses.*'),
                    ],
                ],
            ];
        }

        // Susun 5 kategori lengkap
        $rawCategories = [
            [
                'key' => 'utama',
                'label' => 'Utama & Kesiswaan',
                'short_label' => 'Kesiswaan',
                'subtitle' => 'Pendaftaran & data warga',
                'accent' => '#2563EB',
                'accent_soft' => 'rgba(37, 99, 235, 0.12)',
                'icon' => 'cat_utama',
                'direct_items' => $utamaDirect,
                'groups' => $utamaGroups,
            ],
            [
                'key' => 'sekolah',
                'label' => 'Akademik Sekolah',
                'short_label' => 'Sekolah',
                'subtitle' => 'Jurnal, jadwal, ujian & perpus',
                'accent' => '#059669',
                'accent_soft' => 'rgba(5, 150, 105, 0.12)',
                'icon' => 'cat_sekolah',
                'direct_items' => [],
                'groups' => $sekolahGroups,
            ],
            [
                'key' => 'pondok',
                'label' => 'Pondok & Kesantrian',
                'short_label' => 'Pondok',
                'subtitle' => 'Pengajian, izin & pelanggaran',
                'accent' => '#0D9488',
                'accent_soft' => 'rgba(13, 148, 136, 0.12)',
                'icon' => 'cat_pondok',
                'direct_items' => [],
                'groups' => $pondokGroups,
            ],
            [
                'key' => 'presensi',
                'label' => 'Presensi, Rekap & Analisis',
                'short_label' => 'Rekap',
                'subtitle' => 'RFID, rekap & ketertiban',
                'accent' => '#7C3AED',
                'accent_soft' => 'rgba(124, 58, 237, 0.12)',
                'icon' => 'cat_presensi',
                'direct_items' => [],
                'groups' => $presensiGroups,
            ],
            [
                'key' => 'pengaturan',
                'label' => 'Pengaturan & Sistem',
                'short_label' => 'Pengaturan',
                'subtitle' => 'Plotting, master & hak akses',
                'accent' => '#D97706',
                'accent_soft' => 'rgba(217, 119, 6, 0.12)',
                'icon' => 'cat_pengaturan',
                'direct_items' => [],
                'groups' => $pengaturanGroups,
            ],
        ];

        $categories = [];
        $categoriesByKey = [];
        $launcherCategories = [];

        foreach ($rawCategories as $cat) {
            $hasDirect = !empty($cat['direct_items']);
            $hasGroups = !empty($cat['groups']);

            if (!$hasDirect && !$hasGroups) {
                continue;
            }

            $itemCount = 0;
            $badgeCount = 0;
            $groupActive = false;

            foreach ($cat['groups'] as $grp) {
                $itemCount += count($grp['items']);
                if (!empty($grp['is_active'])) {
                    $groupActive = true;
                }
                foreach ($grp['items'] as $itm) {
                    if (!empty($itm['badge']) && is_numeric($itm['badge'])) {
                        $badgeCount += (int) $itm['badge'];
                    }
                }
            }

            $directActive = false;
            foreach ($cat['direct_items'] as $itm) {
                if (!empty($itm['is_active'])) {
                    $directActive = true;
                }
            }

            $cat['item_count'] = $itemCount;
            $cat['badge_count'] = $badgeCount;
            $cat['group_active'] = $groupActive;
            $cat['is_active'] = $groupActive || $directActive;

            $categories[] = $cat;
            $categoriesByKey[$cat['key']] = $cat;

            // Di Beranda launcher, kategori ditampilkan bila memiliki submenu grup
            if ($hasGroups) {
                $launcherCategories[] = $cat;
            }
        }

        // Bangun Tab Mobile Bottom Navigation (Opsi A — Notched Dock, Beranda di Tengah):
        // 2 Kiri (Sekolah, Pondok / Kesiswaan) | [Beranda di Tengah] | 2 Kanan (Rekap, Lainnya)
        $isBerandaActive = request()->routeIs('beranda*') || request()->is('/');
        $hasMultiLembaga = $authUser && $authUser->accessibleLembagas()->count() > 1;
        $hasUtamaGroups = !empty($categoriesByKey['utama']['groups'] ?? []);
        $hasPengaturanGroups = !empty($categoriesByKey['pengaturan']['groups'] ?? []);
        $hasPondok = isset($categoriesByKey['pondok']);
        $showKesiswaanTab = !$hasPondok && $hasUtamaGroups && ($hasPengaturanGroups || $hasMultiLembaga);

        $lainnyaActive = $showKesiswaanTab
            ? !empty($categoriesByKey['pengaturan']['group_active'])
            : (!empty($categoriesByKey['utama']['group_active']) || !empty($categoriesByKey['pengaturan']['group_active']));
        $lainnyaBadge = (int) ($categoriesByKey['pengaturan']['badge_count'] ?? 0);

        $centerTab = [
            'key' => 'beranda',
            'label' => 'Beranda',
            'type' => 'link',
            'url' => route('beranda'),
            'icon' => 'tab_beranda',
            'is_active' => $isBerandaActive,
            'is_center' => true,
            'badge' => 0,
        ];

        $leftTabs = [];
        $rightTabs = [];

        if ($showKesiswaanTab) {
            $leftTabs[] = [
                'key' => 'utama',
                'label' => 'Kesiswaan',
                'type' => 'sheet',
                'sheet' => 'utama',
                'icon' => 'cat_utama',
                'is_active' => (bool) ($categoriesByKey['utama']['group_active'] ?? false),
                'badge' => (int) ($categoriesByKey['utama']['badge_count'] ?? 0),
            ];
        }

        if (isset($categoriesByKey['sekolah'])) {
            $leftTabs[] = [
                'key' => 'sekolah',
                'label' => 'Sekolah',
                'type' => 'sheet',
                'sheet' => 'sekolah',
                'icon' => 'tab_sekolah',
                'is_active' => (bool) $categoriesByKey['sekolah']['is_active'],
                'badge' => (int) $categoriesByKey['sekolah']['badge_count'],
            ];
        }

        if ($hasPondok) {
            $leftTabs[] = [
                'key' => 'pondok',
                'label' => 'Pondok',
                'type' => 'sheet',
                'sheet' => 'pondok',
                'icon' => 'tab_pondok',
                'is_active' => (bool) $categoriesByKey['pondok']['is_active'],
                'badge' => (int) $categoriesByKey['pondok']['badge_count'],
            ];
        }

        if (isset($categoriesByKey['presensi'])) {
            $rightTabs[] = [
                'key' => 'presensi',
                'label' => 'Rekap',
                'type' => 'sheet',
                'sheet' => 'presensi',
                'icon' => 'tab_rekap',
                'is_active' => (bool) $categoriesByKey['presensi']['is_active'],
                'badge' => (int) $categoriesByKey['presensi']['badge_count'],
            ];
        }

        if ($hasUtamaGroups || $hasPengaturanGroups || $hasMultiLembaga) {
            $rightTabs[] = [
                'key' => 'lainnya',
                'label' => 'Lainnya',
                'type' => 'sheet',
                'sheet' => 'lainnya',
                'icon' => 'tab_lainnya',
                'is_active' => $lainnyaActive,
                'badge' => $lainnyaBadge,
            ];
        }

        // Seimbangkan jika salah satu sisi kosong agar tombol Beranda tetap proporsional di tengah
        if (empty($leftTabs) && count($rightTabs) >= 2) {
            $leftTabs[] = array_shift($rightTabs);
        } elseif (empty($rightTabs) && count($leftTabs) >= 2) {
            $rightTabs[] = array_pop($leftTabs);
        }

        $mobileTabs = array_merge($leftTabs, [$centerTab], $rightTabs);

        return [
            'categories' => $categories,
            'categories_by_key' => $categoriesByKey,
            'launcher_categories' => $launcherCategories,
            'mobile_tabs' => $mobileTabs,
            'mobile_nav' => [
                'left' => $leftTabs,
                'center' => $centerTab,
                'right' => $rightTabs,
            ],
            'pending_guru_count' => $pendingGuruCount,
        ];
    }

    /**
     * Kembalikan markup SVG ikon berdasarkan nama kunci.
     */
    public static function iconSvg(string $name): string
    {
        return match ($name) {
            'beranda' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect></svg>',

            'tab_beranda' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"></path><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path><path d="M9.5 21v-5.5a1.5 1.5 0 0 1 1.5-1.5h2a1.5 1.5 0 0 1 1.5 1.5V21"></path></svg>',

            'data_warga', 'cat_utama' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',

            'pendaftaran' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>',

            'sekolah', 'cat_sekolah', 'tab_sekolah' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>',

            'ujian' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',

            'perpustakaan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',

            'pondok', 'cat_pondok', 'tab_pondok' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path><path d="M12 7v6"></path><path d="M9 10h6"></path></svg>',

            'perizinan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M9 14l2 2 4-4"></path></svg>',

            'pelanggaran' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',

            'rfid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>',

            'rekap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>',

            'analisis', 'cat_presensi', 'tab_rekap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line><path d="M2 20h20"></path></svg>',

            'pengaturan_sekolah', 'cat_pengaturan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>',

            'pengaturan_pondok' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',

            'data_master' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>',

            'pengguna' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a5 5 0 1 0 5 5 5 5 0 0 0-5-5zm0 8a3 3 0 1 1 3-3 3 3 0 0 1-3 3z"></path><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="19" cy="11" r="2"></circle><path d="M22 20v-1a3 3 0 0 0-2-2.8"></path></svg>',

            'tab_lainnya' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="4"></rect><circle cx="8" cy="12" r="1" fill="currentColor" stroke="none"></circle><circle cx="12" cy="12" r="1" fill="currentColor" stroke="none"></circle><circle cx="16" cy="12" r="1" fill="currentColor" stroke="none"></circle></svg>',

            default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle></svg>',
        };
    }
}
