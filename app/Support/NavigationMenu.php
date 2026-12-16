<?php

namespace App\Support;

use App\Models\Lembaga;
use App\Models\User;
use App\Models\UserMenuVisit;

class NavigationMenu
{
    /**
     * Request-scoped cache agar build() tidak dijalankan berulang
     * saat dipanggil di Beranda, halaman kategori, maupun Layout pada request yang sama.
     *
     * @var array<string, array<string, mixed>>
     */
    private static array $cache = [];

    /**
     * Bangun struktur lengkap navigasi 5 kategori berdasarkan hak akses pengguna aktif.
     *
     * @return array<string, mixed>
     */
    public static function forCurrentRequest(?User $authUser): array
    {
        $request = request();
        $activeLembaga = session()->isStarted() ? (string) session('active_lembaga', '') : '';
        $activeLokasi = session()->isStarted() ? (string) session('active_lokasi_pondok', '') : '';
        $cacheKey = spl_object_id($request) . ':' . ($authUser?->id ?? 'guest') . ':' . $activeLembaga . ':' . $activeLokasi;

        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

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

        // Konteks room & lokasi pondok untuk penyaringan menu kontekstual:
        // - Room 'pondok' (Pondok / Rusun Santri) fokus menu kepesantrenan (menyembunyikan menu khusus sekolah formal)
        // - Room sekolah formal (SMP, SMA, SD IT, RA, dll.) fokus menu akademik sekolah (menyembunyikan menu asrama/pengajian)
        // - Room 'yayasan' menampilkan seluruh menu
        $pondokCtx = PondokLokasi::resolveContext($authUser);
        $roomType = $pondokCtx['room_type'];
        $showSchoolMenus = $roomType !== 'pondok';
        $showPondokMenus = $roomType !== 'formal';

        // Hitung pending approval guru sekolah sekali saja (scoped per lembaga aktif; 0 di room pondok)
        $scopedFormal = $authUser ? Lembaga::activeScopedFormal($authUser) : null;
        $pendingGuruCount = 0;
        if ($showSchoolMenus) {
            $pendingGuruQuery = User::where('mapel_status', 'menunggu');
            if ($scopedFormal) {
                $pendingGuruQuery->forLembagaModel($scopedFormal);
            }
            $pendingGuruCount = $pendingGuruQuery->count();
        }

        // Deteksi bila sedang berada di halaman kategori mobile (/menu/{kategori})
        $currentMenuPage = request()->routeIs('menu.category')
            ? strtolower((string) request()->route('kategori'))
            : null;
        if ($currentMenuPage === 'lainnya') {
            $currentMenuPage = 'pengaturan';
        }

        // ============================================================
        // 1. KATEGORI: UTAMA & KESISWAAN
        // ============================================================
        $utamaDirect = [
            [
                'label' => 'Beranda',
                'short_label' => 'Beranda',
                'url' => route('beranda'),
                'icon' => 'beranda',
                'tone' => 'blue',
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
                        'short_label' => 'Link SPMB',
                        'url' => route('penerimaan.index'),
                        'icon' => 'item_link',
                        'tone' => 'cyan',
                        'is_active' => request()->routeIs('penerimaan.*'),
                    ],
                    [
                        'label' => 'Data Pendaftar',
                        'short_label' => 'Data Pendaftar',
                        'url' => route('pendaftaran.index'),
                        'icon' => 'item_pendaftar',
                        'tone' => 'blue',
                        'is_active' => request()->routeIs('pendaftaran.*'),
                    ],
                ],
            ];
        }

        $dataWargaItems = [];
        if ($can('siswa')) {
            $dataWargaItems[] = [
                'label' => 'Siswa',
                'short_label' => 'Siswa',
                'url' => route('siswa'),
                'icon' => 'item_siswa',
                'tone' => 'indigo',
                'is_active' => request()->routeIs('siswa*'),
            ];
        }
        if ($can('guru_warga')) {
            $dataWargaItems[] = [
                'label' => 'Guru',
                'short_label' => 'Guru',
                'url' => route('data-warga.guru'),
                'icon' => 'item_guru',
                'tone' => 'emerald',
                'is_active' => request()->routeIs('data-warga.guru*'),
            ];
        }
        if ($can('lulus_warga')) {
            $dataWargaItems[] = [
                'label' => 'Lulus',
                'short_label' => 'Alumni / Lulus',
                'url' => route('data-warga.lulus'),
                'icon' => 'item_lulus',
                'tone' => 'amber',
                'is_active' => request()->routeIs('data-warga.lulus*'),
            ];
        }
        if ($can('mutasi_warga')) {
            $dataWargaItems[] = [
                'label' => 'Mutasi',
                'short_label' => 'Mutasi',
                'url' => route('data-warga.mutasi'),
                'icon' => 'item_mutasi',
                'tone' => 'rose',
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
        if ($showSchoolMenus) {
            if ($can('sekolah_jurnal')) {
                $sekolahItems[] = [
                    'label' => 'Jurnal',
                    'short_label' => 'Jurnal Kelas',
                    'url' => route('sekolah.jurnal'),
                    'icon' => 'item_jurnal',
                    'tone' => 'pink',
                    'is_active' => request()->routeIs('sekolah.jurnal*'),
                ];
            }
            if ($can('sekolah_rekap_jurnal')) {
                $sekolahItems[] = [
                    'label' => 'Rekap Jurnal',
                    'short_label' => 'Rekap Jurnal',
                    'url' => route('sekolah.rekap-jurnal'),
                    'icon' => 'item_rekap_jurnal',
                    'tone' => 'teal',
                    'is_active' => request()->routeIs('sekolah.rekap-jurnal*'),
                ];
            }
            if ($can('ekskul')) {
                $sekolahItems[] = [
                    'label' => 'Ekstrakurikuler',
                    'short_label' => 'Ekskul',
                    'url' => route('sekolah.ekskul.index'),
                    'icon' => 'item_ekskul',
                    'tone' => 'amber',
                    'is_active' => request()->routeIs('sekolah.ekskul.*'),
                ];
            }
            if ($can('jadwal_pelajaran')) {
                $sekolahItems[] = [
                    'label' => 'Jadwal Pelajaran',
                    'short_label' => 'Jadwal Mapel',
                    'url' => route('jadwal-pelajaran.index'),
                    'icon' => 'item_jadwal',
                    'tone' => 'blue',
                    'is_active' => request()->routeIs('jadwal-pelajaran.index') || request()->routeIs('jadwal-pelajaran.cetak'),
                ];
            }
            if ($can('jadwal_saya')) {
                $sekolahItems[] = [
                    'label' => 'Jadwal Mengajar Saya',
                    'short_label' => 'Jadwal Saya',
                    'url' => route('jadwal-pelajaran.saya'),
                    'icon' => 'item_jadwal_saya',
                    'tone' => 'violet',
                    'is_active' => request()->routeIs('jadwal-pelajaran.saya*'),
                ];
            }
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
        if ($showSchoolMenus) {
            if ($can('ujian_soal')) {
                $ujianItems[] = [
                    'label' => 'Soal Ujian',
                    'short_label' => 'Soal Ujian',
                    'url' => route('ujian.soal'),
                    'icon' => 'item_soal',
                    'tone' => 'indigo',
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
                    'short_label' => 'LJK',
                    'url' => route('ujian.ljk'),
                    'icon' => 'item_ljk',
                    'tone' => 'cyan',
                    'is_active' => request()->routeIs('ujian.ljk*'),
                ];
            }
            if ($can('ujian_sesi')) {
                $ujianItems[] = [
                    'label' => 'Sesi Ujian',
                    'short_label' => 'Sesi Ujian',
                    'url' => route('ujian.sesi'),
                    'icon' => 'item_sesi_ujian',
                    'tone' => 'amber',
                    'is_active' => request()->routeIs('ujian.sesi*') || request()->routeIs('ujian.proyektor*'),
                ];
            }
            if ($can('ujian_berita_acara')) {
                $ujianItems[] = [
                    'label' => 'Daftar Hadir & Berita Acara',
                    'short_label' => 'Berita Acara',
                    'url' => route('ujian.berita-acara'),
                    'icon' => 'item_berita_acara',
                    'tone' => 'pink',
                    'is_active' => request()->routeIs('ujian.berita-acara*')
                        || request()->routeIs('ujian.daftar-hadir*')
                        || request()->routeIs('ujian.cetak-daftar-hadir*')
                        || request()->routeIs('ujian.cetak-berita-acara*'),
                ];
            }
            if ($can('ujian_koreksi')) {
                $ujianItems[] = [
                    'label' => 'Koreksi Ujian',
                    'short_label' => 'Koreksi LJK',
                    'url' => route('ujian.koreksi'),
                    'icon' => 'item_koreksi',
                    'tone' => 'emerald',
                    'is_active' => request()->routeIs('ujian.koreksi*') || request()->routeIs('ujian.upload-scan*'),
                ];
            }
            if ($can('ujian_nilai')) {
                $ujianItems[] = [
                    'label' => 'Nilai Ujian',
                    'short_label' => 'Nilai Ujian',
                    'url' => route('ujian.nilai'),
                    'icon' => 'item_nilai',
                    'tone' => 'violet',
                    'is_active' => request()->routeIs('ujian.nilai*') || request()->routeIs('ujian.hasil*'),
                ];
            }
        }
        if ($showSchoolMenus && (!empty($ujianItems) || $can('ujian'))) {
            $sekolahGroups[] = [
                'id' => 'navGroupUjian',
                'toggle_id' => 'toggleUjian',
                'label' => 'Ujian',
                'icon' => 'ujian',
                'is_active' => request()->routeIs('ujian.*'),
                'items' => $ujianItems,
            ];
        }

        $eraporItems = [];
        $hasAnyErapor = $showSchoolMenus && ($can('erapor')
            || $can('erapor_pengaturan')
            || $can('erapor_tp')
            || $can('erapor_nilai')
            || $can('erapor_ekskul')
            || $can('erapor_wali_kelas')
            || $can('erapor_cetak'));

        if ($hasAnyErapor) {
            $eraporItems[] = [
                'label' => 'Beranda e-Rapor',
                'short_label' => 'Beranda Rapor',
                'url' => route('erapor.index'),
                'icon' => 'item_erapor_home',
                'tone' => 'blue',
                'is_active' => request()->routeIs('erapor.index'),
            ];
        }
        if ($showSchoolMenus && $can('erapor_pengaturan')) {
            $eraporItems[] = [
                'label' => 'Pengaturan & Referensi',
                'short_label' => 'Referensi Rapor',
                'url' => route('erapor.referensi.index'),
                'icon' => 'item_erapor_setting',
                'tone' => 'amber',
                'is_active' => request()->routeIs('erapor.referensi.*'),
            ];
        }
        if ($showSchoolMenus && $can('erapor_tp')) {
            $eraporItems[] = [
                'label' => 'Tujuan Pembelajaran',
                'short_label' => 'Tujuan (TP)',
                'url' => route('erapor.tp.index'),
                'icon' => 'item_erapor_tp',
                'tone' => 'teal',
                'is_active' => request()->routeIs('erapor.tp.*'),
            ];
        }
        if ($showSchoolMenus && $can('erapor_nilai')) {
            $eraporItems[] = [
                'label' => 'Input Nilai & Deskripsi',
                'short_label' => 'Nilai Rapor',
                'url' => route('erapor.nilai.index'),
                'icon' => 'item_erapor_nilai',
                'tone' => 'indigo',
                'is_active' => request()->routeIs('erapor.nilai.*'),
            ];
        }
        if ($showSchoolMenus && $can('erapor_ekskul')) {
            $eraporItems[] = [
                'label' => 'Nilai Ekstrakurikuler',
                'short_label' => 'Nilai Ekskul',
                'url' => route('erapor.ekskul.index'),
                'icon' => 'item_ekskul',
                'tone' => 'orange',
                'is_active' => request()->routeIs('erapor.ekskul.*'),
            ];
        }
        if ($showSchoolMenus && $can('erapor_wali_kelas')) {
            $eraporItems[] = [
                'label' => 'Kelengkapan Wali Kelas',
                'short_label' => 'Wali Kelas',
                'url' => route('erapor.wali-kelas.index'),
                'icon' => 'item_erapor_wali',
                'tone' => 'emerald',
                'is_active' => request()->routeIs('erapor.wali-kelas.*'),
            ];
        }
        if ($showSchoolMenus && $can('erapor_cetak')) {
            $eraporItems[] = [
                'label' => 'Leger & Cetak Rapor',
                'short_label' => 'Cetak Rapor',
                'url' => route('erapor.cetak.index'),
                'icon' => 'item_erapor_cetak',
                'tone' => 'violet',
                'is_active' => request()->routeIs('erapor.cetak.*'),
            ];
        }
        if (!empty($eraporItems)) {
            $sekolahGroups[] = [
                'id' => 'navGroupErapor',
                'toggle_id' => 'toggleErapor',
                'label' => 'e-Rapor',
                'icon' => 'erapor',
                'is_active' => request()->routeIs('erapor.*'),
                'items' => $eraporItems,
            ];
        }

        $perpusItems = [];
        if ($can('daftar_buku')) {
            $perpusItems[] = [
                'label' => 'Daftar Buku',
                'short_label' => 'Daftar Buku',
                'url' => route('perpustakaan.buku.index'),
                'icon' => 'item_buku',
                'tone' => 'teal',
                'is_active' => request()->routeIs('perpustakaan.buku.*'),
            ];
        }
        if ($can('pinjam_buku')) {
            $perpusItems[] = [
                'label' => 'Pinjam Buku',
                'short_label' => 'Pinjam Buku',
                'url' => route('perpustakaan.pinjam.index'),
                'icon' => 'item_pinjam',
                'tone' => 'orange',
                'is_active' => request()->routeIs('perpustakaan.pinjam.*'),
            ];
        }
        $perpusGroup = null;
        if (!empty($perpusItems)) {
            $perpusGroup = [
                'id' => 'navGroupPerpustakaan',
                'toggle_id' => 'togglePerpustakaan',
                'label' => 'Perpustakaan',
                'icon' => 'perpustakaan',
                'is_active' => request()->routeIs('perpustakaan.*'),
                'items' => $perpusItems,
            ];
            if ($showSchoolMenus) {
                $sekolahGroups[] = $perpusGroup;
            }
        }

        // ============================================================
        // 3. KATEGORI: PONDOK & KESANTRIAN
        // ============================================================
        $pondokGroups = [];

        $pondokItems = [];
        if ($showPondokMenus) {
            if ($can('materi_pondok')) {
                $pondokItems[] = [
                    'label' => 'Daftar Materi',
                    'short_label' => 'Daftar Materi',
                    'url' => route('pondok.materi.index'),
                    'icon' => 'item_materi',
                    'tone' => 'teal',
                    'is_active' => request()->routeIs('pondok.materi.*'),
                ];
            }
            if ($can('target_pengajian')) {
                $pondokItems[] = [
                    'label' => 'Target Pengajian',
                    'short_label' => 'Target Ngaji',
                    'url' => route('pondok.target.index'),
                    'icon' => 'item_target',
                    'tone' => 'amber',
                    'is_active' => request()->routeIs('pondok.target.*'),
                ];
            }
            if ($can('jurnal_mengaji')) {
                $pondokItems[] = [
                    'label' => 'Jurnal Mengaji',
                    'short_label' => 'Jurnal Mengaji',
                    'url' => route('pondok.jurnal.index'),
                    'icon' => 'item_jurnal_ngaji',
                    'tone' => 'emerald',
                    'is_active' => request()->routeIs('pondok.jurnal.*'),
                ];
            }
            if ($can('capaian_materi')) {
                $pondokItems[] = [
                    'label' => 'Capaian Materi',
                    'short_label' => 'Capaian Materi',
                    'url' => route('pondok.capaian.index'),
                    'icon' => 'item_capaian',
                    'tone' => 'blue',
                    'is_active' => request()->routeIs('pondok.capaian.*'),
                ];
            }
            if ($can('rapor_pondok')) {
                $pondokItems[] = [
                    'label' => 'Rapor Pondok',
                    'short_label' => 'Rapor Pondok',
                    'url' => route('pondok.rapor.index'),
                    'icon' => 'item_rapor_pondok',
                    'tone' => 'indigo',
                    'is_active' => request()->routeIs('pondok.rapor.*'),
                ];
            }
        }
        if (!empty($pondokItems)) {
            $pondokGroups[] = [
                'id' => 'navGroupPondok',
                'toggle_id' => 'togglePondok',
                'label' => $pondokCtx['single_lokasi'] === PondokLokasi::RUSUN ? 'Pengajian Rusun' : 'Pondok',
                'icon' => 'pondok',
                'is_active' => request()->routeIs('pondok.materi.*')
                    || request()->routeIs('pondok.target.*')
                    || request()->routeIs('pondok.jurnal.*')
                    || request()->routeIs('pondok.rekap-jurnal*')
                    || request()->routeIs('pondok.capaian.*')
                    || request()->routeIs('pondok.rapor.*'),
                'items' => $pondokItems,
            ];
        }

        $perizinanItems = [];
        if ($showPondokMenus) {
            if ($can('perizinan_sambang')) {
                $perizinanItems[] = [
                    'label' => 'Sambang',
                    'short_label' => 'Izin Sambang',
                    'url' => route('perizinan.sambang'),
                    'icon' => 'item_sambang',
                    'tone' => 'indigo',
                    'is_active' => request()->routeIs('perizinan.sambang*'),
                ];
            }
            if ($can('perizinan_sakit')) {
                $perizinanItems[] = [
                    'label' => 'Sakit',
                    'short_label' => 'Izin Sakit',
                    'url' => route('perizinan.sakit'),
                    'icon' => 'item_sakit',
                    'tone' => 'cyan',
                    'is_active' => request()->routeIs('perizinan.sakit*'),
                ];
            }
            if ($can('perizinan_haid')) {
                $perizinanItems[] = [
                    'label' => 'Haid',
                    'short_label' => 'Udzur Haid',
                    'url' => route('perizinan.haid'),
                    'icon' => 'item_haid',
                    'tone' => 'pink',
                    'is_active' => request()->routeIs('perizinan.haid*'),
                    'dot_color' => '#ec4899',
                ];
            }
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
                'short_label' => 'Input Pelanggaran',
                'url' => route('pelanggaran.input'),
                'icon' => 'item_pelanggaran_input',
                'tone' => 'rose',
                'is_active' => request()->routeIs('pelanggaran.input'),
            ];
        }
        if ($can('pelanggaran_rekap')) {
            $pelanggaranItems[] = [
                'label' => 'Rekap Pelanggaran',
                'short_label' => 'Rekap Pelanggaran',
                'url' => route('pelanggaran.rekap'),
                'icon' => 'item_pelanggaran_rekap',
                'tone' => 'orange',
                'is_active' => request()->routeIs('pelanggaran.rekap'),
            ];
        }
        if (!empty($pelanggaranItems)) {
            $pelanggaranGroup = [
                'id' => 'navGroupPelanggaran',
                'toggle_id' => 'togglePelanggaran',
                'label' => 'Pelanggaran',
                'icon' => 'pelanggaran',
                'is_active' => request()->routeIs('pelanggaran.*'),
                'items' => $pelanggaranItems,
            ];
            if ($showPondokMenus) {
                $pondokGroups[] = $pelanggaranGroup;
            } else {
                // Di room sekolah formal, Pelanggaran tetap tersedia rapi di kategori Utama & Kesiswaan
                $utamaGroups[] = $pelanggaranGroup;
            }
        }

        if (!$showSchoolMenus && $perpusGroup !== null) {
            // Di room pondok, jika user diberi izin perpustakaan, tampilkan rapi di bawah Pondok & Kesantrian
            $pondokGroups[] = $perpusGroup;
        }

        // ============================================================
        // 4. KATEGORI: PRESENSI, REKAP & ANALISIS
        // ============================================================
        $presensiGroups = [];

        $rfidItems = [];
        if ($can('nfc')) {
            $rfidItems[] = [
                'label' => 'Input NFC',
                'short_label' => 'Input NFC',
                'url' => route('nfc.index'),
                'icon' => 'item_nfc',
                'tone' => 'pink',
                'is_active' => request()->routeIs('nfc.*'),
            ];
        }
        if ($can('monitor_rfid')) {
            $rfidItems[] = [
                'label' => 'Monitor Live RFID',
                'short_label' => 'Monitor RFID',
                'url' => route('dashboard-presensi'),
                'icon' => 'item_monitor_rfid',
                'tone' => 'teal',
                'is_active' => request()->routeIs('dashboard-presensi*'),
            ];
        }
        if ($can('pengaturan_sesi')) {
            $rfidItems[] = [
                'label' => 'Sesi Presensi RFID',
                'short_label' => 'Sesi RFID',
                'url' => route('pengaturan.sesi'),
                'icon' => 'item_sesi_rfid',
                'tone' => 'amber',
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
        if ($showPondokMenus && $can('rekap_sholat')) {
            $rekapItems[] = [
                'label' => 'Sholat',
                'short_label' => 'Rekap Sholat',
                'url' => route('rekap.sholat.index'),
                'icon' => 'item_rekap_sholat',
                'tone' => 'emerald',
                'is_active' => request()->routeIs('rekap.sholat.*'),
            ];
        }
        if ($showPondokMenus && $can('rekap_pengajian')) {
            $rekapItems[] = [
                'label' => 'Pengajian',
                'short_label' => 'Rekap Ngaji',
                'url' => route('rekap.pengajian.index'),
                'icon' => 'item_rekap_ngaji',
                'tone' => 'cyan',
                'is_active' => request()->routeIs('rekap.pengajian.*') || request()->routeIs('pondok.rekap-absensi*'),
            ];
        }
        if ($showSchoolMenus && $can('rekap_sekolah')) {
            $rekapItems[] = [
                'label' => 'Sekolah',
                'short_label' => 'Rekap Sekolah',
                'url' => route('rekap-absensi.sekolah'),
                'icon' => 'item_rekap_sekolah',
                'tone' => 'blue',
                'is_active' => request()->routeIs('rekap-absensi.sekolah*') || request()->routeIs('sekolah.rekap-absensi*'),
            ];
        }
        if ($can('rekap_guru')) {
            $rekapItems[] = [
                'label' => 'Guru',
                'short_label' => 'Rekap Guru',
                'url' => route('rekap-absensi.guru'),
                'icon' => 'item_rekap_guru',
                'tone' => 'indigo',
                'is_active' => request()->routeIs('rekap-absensi.guru*'),
                'title' => 'Rekap Absensi Guru',
            ];
        }
        if ($showSchoolMenus && $can('rekap_ekskul')) {
            $rekapItems[] = [
                'label' => 'Ekstrakurikuler',
                'short_label' => 'Rekap Ekskul',
                'url' => route('rekap-absensi.ekskul'),
                'icon' => 'item_ekskul',
                'tone' => 'orange',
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
                'short_label' => 'Ketertiban',
                'url' => route('analisis.ketertiban.index'),
                'icon' => 'item_ketertiban',
                'tone' => 'violet',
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
        if ($showSchoolMenus) {
            if ($can('guru_sekolah')) {
                $pengaturanSekolahItems[] = [
                    'label' => 'Guru Sekolah',
                    'short_label' => 'Guru Sekolah',
                    'url' => route('guru-sekolah.index'),
                    'icon' => 'item_guru',
                    'tone' => 'blue',
                    'is_active' => request()->routeIs('guru-sekolah*'),
                    'badge' => $pendingGuruCount > 0 ? $pendingGuruCount : null,
                ];
            }
            if ($can('plotting_mapel')) {
                $pengaturanSekolahItems[] = [
                    'label' => 'Plotting Mata Pelajaran',
                    'short_label' => 'Plotting Mapel',
                    'url' => route('plotting-mapel.index'),
                    'icon' => 'item_plotting_mapel',
                    'tone' => 'teal',
                    'is_active' => request()->routeIs('plotting-mapel*'),
                ];
            }
            if ($can('plotting_kelas')) {
                $pengaturanSekolahItems[] = [
                    'label' => 'Plotting Kelas',
                    'short_label' => 'Plotting Kelas',
                    'url' => route('plotting-kelas.index'),
                    'icon' => 'item_plotting_kelas',
                    'tone' => 'violet',
                    'is_active' => request()->routeIs('plotting-kelas*'),
                ];
            }
            if ($can('plotting_ekskul')) {
                $pengaturanSekolahItems[] = [
                    'label' => 'Ekstrakurikuler',
                    'short_label' => 'Atur Ekskul',
                    'url' => route('plotting-ekskul.index'),
                    'icon' => 'item_ekskul',
                    'tone' => 'amber',
                    'is_active' => request()->routeIs('plotting-ekskul*'),
                ];
            }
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
        if ($showPondokMenus) {
            if ($can('plotting_kamar')) {
                $pengaturanPondokItems[] = [
                    'label' => 'Plotting Kamar',
                    'short_label' => 'Plotting Kamar',
                    'url' => route('plotting-kamar.index'),
                    'icon' => 'item_kamar',
                    'tone' => 'emerald',
                    'is_active' => request()->routeIs('plotting-kamar*'),
                ];
            }
            if ($can('plotting_wali_kamar')) {
                $pengaturanPondokItems[] = [
                    'label' => 'Plotting Wali Kamar',
                    'short_label' => 'Wali Kamar',
                    'url' => route('plotting-wali-kamar.index'),
                    'icon' => 'item_wali_kamar',
                    'tone' => 'teal',
                    'is_active' => request()->routeIs('plotting-wali-kamar*'),
                ];
            }
            if ($can('plotting_pengajian')) {
                $pengaturanPondokItems[] = [
                    'label' => 'Plotting Pengajian',
                    'short_label' => 'Plotting Ngaji',
                    'url' => route('plotting-pengajian.index'),
                    'icon' => 'item_plotting_ngaji',
                    'tone' => 'cyan',
                    'is_active' => request()->routeIs('plotting-pengajian*'),
                ];
            }
            if ($can('kurikulum_pengajian')) {
                $pengaturanPondokItems[] = [
                    'label' => 'Kurikulum Pengajian',
                    'short_label' => 'Kurikulum Ngaji',
                    'url' => route('kurikulum-pengajian.index'),
                    'icon' => 'item_kurikulum_pengajian',
                    'tone' => 'indigo',
                    'is_active' => request()->routeIs('kurikulum-pengajian*'),
                ];
            }
            if ($can('guru_pondok')) {
                $pengaturanPondokItems[] = [
                    'label' => 'Plotting Guru Pondok',
                    'short_label' => 'Guru Pondok',
                    'url' => route('guru-pondok.index'),
                    'icon' => 'item_guru_pondok',
                    'tone' => 'pink',
                    'is_active' => request()->routeIs('guru-pondok*'),
                ];
            }
        }
        if (!empty($pengaturanPondokItems)) {
            $pengaturanGroups[] = [
                'id' => 'navGroupPengaturanPondok',
                'toggle_id' => 'togglePengaturanPondok',
                'label' => 'Pengaturan Pondok',
                'icon' => 'pengaturan_pondok',
                'is_active' => request()->routeIs('plotting-kamar.*')
                    || request()->routeIs('plotting-wali-kamar.*')
                    || request()->routeIs('plotting-pengajian.*')
                    || request()->routeIs('kurikulum-pengajian.*')
                    || request()->routeIs('guru-pondok.*'),
                'items' => $pengaturanPondokItems,
            ];
        }

        $masterItems = [];
        if ($showSchoolMenus && $can('master_jam')) {
            $masterItems[] = [
                'label' => 'Jam Pelajaran',
                'short_label' => 'Jam Pelajaran',
                'url' => route('master.jam-pelajaran.index'),
                'icon' => 'item_jam',
                'tone' => 'orange',
                'is_active' => request()->routeIs('master.jam-pelajaran.*'),
            ];
        }
        if ($can('master_lembaga')) {
            $masterItems[] = [
                'label' => 'Lembaga',
                'short_label' => 'Lembaga',
                'url' => route('master.lembaga.index'),
                'icon' => 'item_lembaga',
                'tone' => 'indigo',
                'is_active' => request()->routeIs('master.lembaga.*'),
            ];
        }
        if ($can('master_import_siswa')) {
            $masterItems[] = [
                'label' => 'Import Siswa',
                'short_label' => 'Import Siswa',
                'url' => route('master.import-siswa.index'),
                'icon' => 'item_import',
                'tone' => 'teal',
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
                        'short_label' => 'Pengguna',
                        'url' => route('pengguna.index'),
                        'icon' => 'item_pengguna',
                        'tone' => 'blue',
                        'is_active' => request()->routeIs('pengguna.*'),
                    ],
                    [
                        'label' => 'Template Hak Akses',
                        'short_label' => 'Hak Akses',
                        'url' => route('template-akses.index'),
                        'icon' => 'item_akses',
                        'tone' => 'rose',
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
                'url' => route('menu.category', ['kategori' => 'utama']),
                'direct_items' => $utamaDirect,
                'groups' => $utamaGroups,
            ],
            [
                'key' => 'sekolah',
                'label' => 'Akademik Sekolah',
                'short_label' => 'Sekolah',
                'subtitle' => 'Jurnal, jadwal, ujian, e-Rapor & perpus',
                'accent' => '#059669',
                'accent_soft' => 'rgba(5, 150, 105, 0.12)',
                'icon' => 'cat_sekolah',
                'url' => route('menu.category', ['kategori' => 'sekolah']),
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
                'url' => route('menu.category', ['kategori' => 'pondok']),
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
                'url' => route('menu.category', ['kategori' => 'presensi']),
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
                'url' => route('menu.category', ['kategori' => 'pengaturan']),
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

            foreach ($cat['groups'] as &$grp) {
                $itemCount += count($grp['items']);
                if (!empty($grp['is_active'])) {
                    $groupActive = true;
                }
                foreach ($grp['items'] as &$itm) {
                    if (empty($itm['menu_key']) && !empty($itm['url'])) {
                        $itm['menu_key'] = self::normalizeMenuKeyFromUrl((string) $itm['url']);
                    }
                    if (!empty($itm['badge']) && is_numeric($itm['badge'])) {
                        $badgeCount += (int) $itm['badge'];
                    }
                }
                unset($itm);
            }
            unset($grp);

            $directActive = false;
            foreach ($cat['direct_items'] as $itm) {
                if (!empty($itm['is_active'])) {
                    $directActive = true;
                }
            }

            $cat['item_count'] = $itemCount;
            $cat['badge_count'] = $badgeCount;
            $cat['group_active'] = $groupActive;
            $cat['is_active'] = $groupActive || $directActive || ($currentMenuPage === $cat['key']);

            $categories[] = $cat;
            $categoriesByKey[$cat['key']] = $cat;

            if ($hasGroups) {
                $launcherCategories[] = $cat;
            }
        }

        // Bangun Tab Mobile Bottom Navigation (Notched Dock — Beranda di Tengah):
        // Susunan baku: Rekap, Sekolah | [Beranda] | Pondok (atau Kesiswaan), Pengaturan
        $isBerandaActive = request()->routeIs('beranda*') || request()->is('/');
        $hasMultiLembaga = $authUser && $authUser->accessibleLembagas()->count() > 1;
        $canSwitchLokasi = !empty($pondokCtx['can_switch_lokasi']);
        $hasUtamaGroups = !empty($categoriesByKey['utama']['groups'] ?? []);
        $hasPengaturanGroups = !empty($categoriesByKey['pengaturan']['groups'] ?? []);
        $hasPondok = isset($categoriesByKey['pondok']);
        $showKesiswaanTab = !$hasPondok && $hasUtamaGroups && ($hasPengaturanGroups || $hasMultiLembaga || $canSwitchLokasi);

        $pengaturanTabActive = $currentMenuPage === 'pengaturan'
            || ($showKesiswaanTab
                ? !empty($categoriesByKey['pengaturan']['group_active'])
                : (!empty($categoriesByKey['utama']['group_active']) || !empty($categoriesByKey['pengaturan']['group_active'])));
        $pengaturanBadge = (int) ($categoriesByKey['pengaturan']['badge_count'] ?? 0);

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

        if (isset($categoriesByKey['presensi'])) {
            $leftTabs[] = [
                'key' => 'presensi',
                'label' => 'Rekap',
                'type' => 'link',
                'url' => route('menu.category', ['kategori' => 'presensi']),
                'icon' => 'tab_rekap',
                'is_active' => (bool) $categoriesByKey['presensi']['is_active'],
                'badge' => (int) $categoriesByKey['presensi']['badge_count'],
            ];
        }

        if (isset($categoriesByKey['sekolah'])) {
            $leftTabs[] = [
                'key' => 'sekolah',
                'label' => 'Sekolah',
                'type' => 'link',
                'url' => route('menu.category', ['kategori' => 'sekolah']),
                'icon' => 'tab_sekolah',
                'is_active' => (bool) $categoriesByKey['sekolah']['is_active'],
                'badge' => (int) $categoriesByKey['sekolah']['badge_count'],
            ];
        }

        if ($hasPondok) {
            $rightTabs[] = [
                'key' => 'pondok',
                'label' => 'Pondok',
                'type' => 'link',
                'url' => route('menu.category', ['kategori' => 'pondok']),
                'icon' => 'tab_pondok',
                'is_active' => (bool) $categoriesByKey['pondok']['is_active'],
                'badge' => (int) $categoriesByKey['pondok']['badge_count'],
            ];
        } elseif ($showKesiswaanTab) {
            $rightTabs[] = [
                'key' => 'utama',
                'label' => 'Kesiswaan',
                'type' => 'link',
                'url' => route('menu.category', ['kategori' => 'utama']),
                'icon' => 'tab_utama',
                'is_active' => $currentMenuPage === 'utama' || (bool) ($categoriesByKey['utama']['group_active'] ?? false),
                'badge' => (int) ($categoriesByKey['utama']['badge_count'] ?? 0),
            ];
        }

        if ($hasUtamaGroups || $hasPengaturanGroups || $hasMultiLembaga || $canSwitchLokasi) {
            $rightTabs[] = [
                'key' => 'pengaturan',
                'label' => 'Pengaturan',
                'type' => 'link',
                'url' => route('menu.category', ['kategori' => 'pengaturan']),
                'icon' => 'tab_pengaturan',
                'is_active' => $pengaturanTabActive,
                'badge' => $pengaturanBadge,
            ];
        }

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
     * Siapkan data lengkap untuk halaman kategori menu (/menu/{kategori}).
     * Mengembalikan null jika kategori tidak valid atau pengguna tidak memiliki akses apapun di dalamnya.
     *
     * @return array<string, mixed>|null
     */
    public static function categoryPageData(?User $authUser, string $rawKey): ?array
    {
        $key = strtolower(trim($rawKey));
        if ($key === 'lainnya') {
            $key = 'pengaturan';
        }

        $allowedKeys = ['utama', 'sekolah', 'pondok', 'presensi', 'pengaturan'];
        if (!in_array($key, $allowedKeys, true)) {
            return null;
        }

        $menu = self::forCurrentRequest($authUser);
        $byKey = $menu['categories_by_key'];
        $hasMultiLembaga = $authUser && $authUser->accessibleLembagas()->count() > 1;
        $pondokCtx = PondokLokasi::resolveContext($authUser);
        $canSwitchLokasi = !empty($pondokCtx['can_switch_lokasi']);

        $groups = [];
        $includedCategoryKeys = [];
        $showRoomSwitcher = false;

        if ($key === 'pengaturan') {
            $title = 'Pengaturan';
            $subtitle = 'Kesiswaan, pengaturan sistem & ruang lembaga';
            $showRoomSwitcher = $hasMultiLembaga;

            // Isi halaman "Pengaturan" sementara mencakup Kesiswaan + Pengaturan & Sistem
            if (!empty($byKey['utama']['groups'])) {
                $includedCategoryKeys[] = 'utama';
                foreach ($byKey['utama']['groups'] as $grp) {
                    $groups[] = $grp;
                }
            }
            if (!empty($byKey['pengaturan']['groups'])) {
                $includedCategoryKeys[] = 'pengaturan';
                foreach ($byKey['pengaturan']['groups'] as $grp) {
                    $groups[] = $grp;
                }
            }

            if (empty($groups) && !$showRoomSwitcher && !$canSwitchLokasi) {
                return null;
            }
        } else {
            if (empty($byKey[$key]['groups'])) {
                return null;
            }
            $cat = $byKey[$key];
            $title = $cat['label'];
            $subtitle = $cat['subtitle'];
            $includedCategoryKeys[] = $key;
            $groups = $cat['groups'];
        }

        // Kumpulkan semua menu dari kategori lain untuk fitur pencarian lintas kategori
        $otherItems = [];
        foreach ($menu['categories'] as $otherCat) {
            if (in_array($otherCat['key'], $includedCategoryKeys, true)) {
                continue;
            }
            foreach ($otherCat['groups'] as $grp) {
                foreach ($grp['items'] as $itm) {
                    $otherItems[] = array_merge($itm, [
                        'group_label' => $grp['label'],
                        'category_label' => $otherCat['label'],
                        'category_short' => $otherCat['short_label'],
                        'search_text' => mb_strtolower(trim(
                            ($itm['label'] ?? '') . ' ' .
                            ($itm['short_label'] ?? '') . ' ' .
                            ($grp['label'] ?? '') . ' ' .
                            ($otherCat['label'] ?? '')
                        )),
                    ]);
                }
            }
        }

        return [
            'key' => $key,
            'title' => $title,
            'subtitle' => $subtitle,
            'show_room_switcher' => $showRoomSwitcher,
            'groups' => $groups,
            'other_items' => $otherItems,
        ];
    }

    /**
     * Tentukan URL halaman kategori asal (/menu/{kategori}) untuk tombol kembali (←) di topbar mobile
     * ketika pengguna sedang berada di dalam halaman menu.
     */
    public static function resolveActiveCategoryUrl(?User $authUser): string
    {
        $menu = self::forCurrentRequest($authUser);
        $byKey = $menu['categories_by_key'];
        $hasPondok = isset($byKey['pondok']);

        foreach (['presensi', 'sekolah', 'pondok', 'pengaturan'] as $catKey) {
            if (!empty($byKey[$catKey]['group_active']) || !empty($byKey[$catKey]['is_active'])) {
                return route('menu.category', ['kategori' => $catKey]);
            }
        }

        if (!empty($byKey['utama']['group_active'])) {
            return route('menu.category', ['kategori' => $hasPondok ? 'pengaturan' : 'utama']);
        }

        return route('beranda');
    }

    /**
     * Normalisasi URL menu menjadi kunci unik path (mis. 'rekap-sholat', 'sekolah/jurnal').
     */
    public static function normalizeMenuKeyFromUrl(string $url): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return substr(strtolower($path), 0, 80);
    }

    /**
     * Deteksi menu_key halaman aktif saat ini berdasarkan struktur menu aksesibel user.
     */
    public static function resolveActiveMenuKey(?User $authUser): ?string
    {
        if (!$authUser) {
            return null;
        }

        $menu = self::forCurrentRequest($authUser);
        foreach ($menu['categories'] as $cat) {
            foreach ($cat['groups'] as $grp) {
                foreach ($grp['items'] as $itm) {
                    if (!empty($itm['is_active']) && !empty($itm['menu_key'])) {
                        return (string) $itm['menu_key'];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Ambil daftar menu "Sering Dibuka" per akun (4 item dalam 1 baris di Beranda).
     * Mengutamakan riwayat kunjungan aktual akun di database (disaring sesuai hak akses ruang aktif),
     * lalu otomatis melengkapi sisa slot dari menu rekomendasi sesuai hak akses agar selalu penuh 4 item.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function frequentItems(?User $authUser, int $limit = 4): array
    {
        if (!$authUser || $limit <= 0) {
            return [];
        }

        $menu = self::forCurrentRequest($authUser);
        $accessibleByKey = [];

        foreach ($menu['categories'] as $cat) {
            foreach ($cat['groups'] as $grp) {
                foreach ($grp['items'] as $itm) {
                    $key = (string) ($itm['menu_key'] ?? '');
                    if ($key === '' || isset($accessibleByKey[$key])) {
                        continue;
                    }
                    $accessibleByKey[$key] = array_merge($itm, [
                        'menu_key' => $key,
                        'group_label' => $grp['label'],
                        'category_short' => $cat['short_label'],
                        'is_frequent' => false,
                        'visit_count' => 0,
                    ]);
                }
            }
        }

        if (empty($accessibleByKey)) {
            return [];
        }

        $selected = [];
        $pickedKeys = [];

        // 1. Ambil riwayat paling sering dibuka milik akun ini (global per akun, disaring hak akses ruang aktif)
        try {
            $visits = UserMenuVisit::where('user_id', $authUser->id)
                ->orderByDesc('visit_count')
                ->orderByDesc('last_visited_at')
                ->limit(25)
                ->get();

            foreach ($visits as $visit) {
                $k = strtolower(trim((string) $visit->menu_key));
                if (!isset($accessibleByKey[$k]) || isset($pickedKeys[$k])) {
                    continue;
                }
                $item = $accessibleByKey[$k];
                $item['is_frequent'] = true;
                $item['visit_count'] = (int) $visit->visit_count;
                $selected[] = $item;
                $pickedKeys[$k] = true;

                if (count($selected) >= $limit) {
                    return $selected;
                }
            }
        } catch (\Throwable $e) {
            // Abaikan bila tabel belum dimigrasi — fallback ke rekomendasi otomatis
        }

        // 2. Lengkapi sisa slot dengan menu rekomendasi prioritas sesuai hak akses akun
        $recommendedRoutes = [
            'rekap.sholat.index',
            'sekolah.jurnal',
            'pondok.jurnal.index',
            'siswa',
            'rekap-absensi.sekolah',
            'perizinan.sambang',
            'jadwal-pelajaran.saya',
            'dashboard-presensi',
            'rekap.pengajian.index',
            'perizinan.sakit',
            'jadwal-pelajaran.index',
            'pendaftaran.index',
            'rekap-absensi.guru',
            'pelanggaran.input',
            'plotting-kelas.index',
            'plotting-kamar.index',
        ];

        foreach ($recommendedRoutes as $routeName) {
            if (!\Illuminate\Support\Facades\Route::has($routeName)) {
                continue;
            }
            $k = self::normalizeMenuKeyFromUrl(route($routeName));
            if (isset($accessibleByKey[$k]) && !isset($pickedKeys[$k])) {
                $selected[] = $accessibleByKey[$k];
                $pickedKeys[$k] = true;
                if (count($selected) >= $limit) {
                    return $selected;
                }
            }
        }

        // 3. Fallback terakhir bila akun hanya memiliki menu di luar daftar prioritas
        foreach ($accessibleByKey as $k => $item) {
            if (isset($pickedKeys[$k])) {
                continue;
            }
            $selected[] = $item;
            $pickedKeys[$k] = true;
            if (count($selected) >= $limit) {
                break;
            }
        }

        return $selected;
    }

    /**
     * Kembalikan markup SVG ikon berdasarkan nama kunci.
     */
    public static function iconSvg(string $name): string
    {
        return match ($name) {
            // Ikon Bottom Navigation Bar (Gaya Duotone Modern)
            'tab_beranda' => '<svg viewBox="0 0 24 24" fill="none"><path d="M3.6 10.25L10.72 4.25C11.46 3.63 12.54 3.63 13.28 4.25L20.4 10.25C20.9 10.67 21.15 11.31 21.08 11.96L20.32 18.4C20.16 19.88 18.9 21 17.4 21H6.6C5.1 21 3.84 19.88 3.68 18.4L2.92 11.96C2.85 11.31 3.1 10.67 3.6 10.25Z" fill="currentColor" fill-opacity="0.28"/><path d="M2.85 10.85L10.7 4.24C11.45 3.61 12.55 3.61 13.3 4.24L21.15 10.85C21.65 11.27 21.35 12.08 20.7 12.08H19.4V18.35C19.4 19.81 18.21 21 16.75 21H14.5V15.7C14.5 14.65 13.65 13.8 12.6 13.8H11.4C10.35 13.8 9.5 14.65 9.5 15.7V21H7.25C5.79 21 4.6 19.81 4.6 18.35V12.08H3.3C2.65 12.08 2.35 11.27 2.85 10.85Z" fill="currentColor"/></svg>',

            'tab_rekap' => '<svg viewBox="0 0 24 24" fill="none"><rect x="2.5" y="3.5" width="19" height="17" rx="4.5" fill="currentColor" fill-opacity="0.2"/><rect x="6.5" y="11.5" width="2.8" height="5.5" rx="1.4" fill="currentColor"/><rect x="10.6" y="7" width="2.8" height="10" rx="1.4" fill="currentColor"/><rect x="14.7" y="9.5" width="2.8" height="7.5" rx="1.4" fill="currentColor"/></svg>',

            'tab_sekolah' => '<svg viewBox="0 0 24 24" fill="none"><path d="M5.5 12.2V16.4C5.5 17.8 8.4 19.5 12 19.5C15.6 19.5 18.5 17.8 18.5 16.4V12.2L12 15.2L5.5 12.2Z" fill="currentColor" fill-opacity="0.26"/><path d="M11.15 4.9C11.68 4.65 12.32 4.65 12.85 4.9L21.1 8.8C21.72 9.1 21.72 9.98 21.1 10.28L12.85 14.18C12.32 14.43 11.68 14.43 11.15 14.18L2.9 10.28C2.28 9.98 2.28 9.1 2.9 8.8L11.15 4.9Z" fill="currentColor"/><path d="M20.2 10.8V15.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="20.2" cy="16.4" r="1.2" fill="currentColor"/></svg>',

            'tab_pondok' => '<svg viewBox="0 0 24 24" fill="none"><path d="M12 2.6C12.5 3.65 13.4 4.3 14.5 4.9C16.7 6.1 17.8 7.85 17.8 10.2H6.2C6.2 7.85 7.3 6.1 9.5 4.9C10.6 4.3 11.5 3.65 12 2.6Z" fill="currentColor" fill-opacity="0.28"/><path d="M12 2.4V4.3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M4.1 8.4C4.7 8.4 5.2 8.9 5.2 9.5V20.2H3V9.5C3 8.9 3.5 8.4 4.1 8.4Z" fill="currentColor" fill-opacity="0.34"/><path d="M19.9 8.4C20.5 8.4 21 8.9 21 9.5V20.2H18.8V9.5C18.8 8.9 19.3 8.4 19.9 8.4Z" fill="currentColor" fill-opacity="0.34"/><path d="M5.8 10.2H18.2C18.75 10.2 19.2 10.65 19.2 11.2V19.2C19.2 19.75 18.75 20.2 18.2 20.2H14.2V16.1C14.2 14.88 13.22 13.9 12 13.9C10.78 13.9 9.8 14.88 9.8 16.1V20.2H5.8C5.25 20.2 4.8 19.75 4.8 19.2V11.2C4.8 10.65 5.25 10.2 5.8 10.2Z" fill="currentColor"/></svg>',

            'tab_pengaturan' => '<svg viewBox="0 0 24 24" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.46 2.86C10.67 2.34 11.17 2 11.73 2H12.27C12.83 2 13.33 2.34 13.54 2.86L14.1 4.24C14.77 4.44 15.4 4.71 15.99 5.05L17.34 4.43C17.85 4.2 18.45 4.31 18.85 4.71L19.29 5.15C19.69 5.55 19.8 6.15 19.57 6.66L18.95 8.01C19.29 8.6 19.56 9.23 19.76 9.9L21.14 10.46C21.66 10.67 22 11.17 22 11.73V12.27C22 12.83 21.66 13.33 21.14 13.54L19.76 14.1C19.56 14.77 19.29 15.4 18.95 15.99L19.57 17.34C19.8 17.85 19.69 18.45 19.29 18.85L18.85 19.29C18.45 19.69 17.85 19.8 17.34 19.57L15.99 18.95C15.4 19.29 14.77 19.56 14.1 19.76L13.54 21.14C13.33 21.66 12.83 22 12.27 22H11.73C11.17 22 10.67 21.66 10.46 21.14L9.9 19.76C9.23 19.56 8.6 19.29 8.01 18.95L6.66 19.57C6.15 19.8 5.55 19.69 5.15 19.29L4.71 18.85C4.31 18.45 4.2 17.85 4.43 17.34L5.05 15.99C4.71 15.4 4.44 14.77 4.24 14.1L2.86 13.54C2.34 13.33 2 12.83 2 12.27V11.73C2 11.17 2.34 10.67 2.86 10.46L4.24 9.9C4.44 9.23 4.71 8.6 5.05 8.01L4.43 6.66C4.2 6.15 4.31 5.55 4.71 5.15L5.15 4.71C5.55 4.31 6.15 4.2 6.66 4.43L8.01 5.05C8.6 4.71 9.23 4.44 9.9 4.24L10.46 2.86ZM12 8.75C10.2 8.75 8.75 10.2 8.75 12C8.75 13.8 10.2 15.25 12 15.25C13.8 15.25 15.25 13.8 15.25 12C15.25 10.2 13.8 8.75 12 8.75Z" fill="currentColor" fill-opacity="0.24"/><circle cx="12" cy="12" r="3.4" fill="currentColor"/></svg>',

            'tab_utama' => '<svg viewBox="0 0 24 24" fill="none"><circle cx="16.5" cy="8.5" r="3" fill="currentColor" fill-opacity="0.32"/><path d="M14.8 13.8C18.1 13.8 21 15.5 21 18.2V19.2C21 19.64 20.64 20 20.2 20H15.8" fill="currentColor" fill-opacity="0.26"/><circle cx="9.2" cy="7.8" r="3.6" fill="currentColor"/><path d="M3 18.3C3 15.35 5.8 13.5 9.2 13.5C12.6 13.5 15.4 15.35 15.4 18.3V19.1C15.4 19.6 15 20 14.5 20H3.9C3.4 20 3 19.6 3 19.1V18.3Z" fill="currentColor"/></svg>',

            // Ikon Sidebar & Kategori
            'beranda' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect></svg>',

            'data_warga', 'cat_utama', 'item_siswa' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',

            'pendaftaran', 'item_pendaftar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>',

            'sekolah', 'cat_sekolah', 'item_lulus' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>',

            'ujian', 'item_soal' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',

            'erapor', 'item_erapor_home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path><path d="M9 8h6"></path><path d="M9 12h6"></path><path d="M9 16h3"></path></svg>',

            'item_erapor_setting' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>',

            'item_erapor_tp' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M9 12l2 2 4-4"></path></svg>',

            'item_erapor_nilai' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>',

            'item_erapor_wali' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1"></rect><line x1="8" y1="12" x2="16" y2="12"></line><line x1="8" y1="16" x2="13" y2="16"></line></svg>',

            'item_erapor_cetak' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>',

            'perpustakaan', 'item_buku' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',

            'pondok', 'cat_pondok', 'item_materi' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path><path d="M12 7v6"></path><path d="M9 10h6"></path></svg>',

            'perizinan', 'item_berita_acara' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M9 14l2 2 4-4"></path></svg>',

            'pelanggaran', 'item_pelanggaran_input' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',

            'rfid', 'item_nfc' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>',

            'rekap', 'item_rekap_sekolah' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>',

            'analisis', 'cat_presensi', 'item_ketertiban' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line><path d="M2 20h20"></path></svg>',

            'pengaturan_sekolah', 'cat_pengaturan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>',

            'pengaturan_pondok', 'item_kamar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',

            'data_master' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>',

            'pengguna', 'item_pengguna' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a5 5 0 1 0 5 5 5 5 0 0 0-5-5zm0 8a3 3 0 1 1 3-3 3 3 0 0 1-3 3z"></path><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="19" cy="11" r="2"></circle><path d="M22 20v-1a3 3 0 0 0-2-2.8"></path></svg>',

            // Ikon Unik Per Item Menu pada Halaman Kategori Mobile
            'item_link' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>',

            'item_guru', 'item_guru_pondok' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>',

            'item_mutasi' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>',

            'item_jurnal', 'item_jurnal_ngaji' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>',

            'item_rekap_jurnal', 'item_pelanggaran_rekap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="13" y2="17"></line></svg>',

            'item_ekskul' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>',

            'item_jadwal' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',

            'item_jadwal_saya' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><path d="M9 15l2 2 4-4"></path></svg>',

            'item_ljk' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"></rect><circle cx="9" cy="9" r="1.2" fill="currentColor"></circle><line x1="13" y1="9" x2="16" y2="9"></line><circle cx="9" cy="13" r="1.2" fill="currentColor"></circle><line x1="13" y1="13" x2="16" y2="13"></line><circle cx="9" cy="17" r="1.2" fill="currentColor"></circle><line x1="13" y1="17" x2="16" y2="17"></line></svg>',

            'item_sesi_ujian', 'item_jam', 'item_sesi_rfid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15.5 14"></polyline></svg>',

            'item_koreksi' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',

            'item_nilai', 'item_capaian' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"></circle><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"></path></svg>',

            'item_rapor_pondok' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="13" y2="17"></line></svg>',

            'item_wali_kamar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>',

            'item_kurikulum_pengajian' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',

            'item_pinjam' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path><polyline points="10 10 12 12 16 8"></polyline></svg>',

            'item_target' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="5"></circle><circle cx="12" cy="12" r="1.5" fill="currentColor"></circle></svg>',

            'item_sambang' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>',

            'item_sakit' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>',

            'item_haid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path></svg>',

            'item_monitor_rfid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"></path><path d="M1.42 9a16 16 0 0 1 21.16 0"></path><path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path><line x1="12" y1="20" x2="12.01" y2="20"></line></svg>',

            'item_rekap_sholat' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>',

            'item_rekap_ngaji' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',

            'item_rekap_guru' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>',

            'item_plotting_mapel', 'item_plotting_ngaji' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>',

            'item_plotting_kelas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>',

            'item_lembaga' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path><path d="M9 9v.01"></path><path d="M9 12v.01"></path><path d="M9 15v.01"></path><path d="M9 18v.01"></path></svg>',

            'item_import' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>',

            'item_akses' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="M9 12l2 2 4-4"></path></svg>',

            default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle></svg>',
        };
    }
}
