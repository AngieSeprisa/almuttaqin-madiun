<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Support\PondokLokasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuickSearchController extends Controller
{
    /**
     * Pencarian global cerdas untuk navbar (Menu, Siswa, Guru, Pendaftaran).
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json([
                'query' => $q,
                'groups' => [],
                'results' => [],
                'total_count' => 0,
            ]);
        }

        /** @var User $authUser */
        $authUser = Auth::user();
        $qLower = mb_strtolower($q);

        $groups = [];

        // 1. Menu & Navigasi
        $menus = [
            [
                'title' => 'Beranda / Dashboard',
                'description' => 'Ringkasan statistik & sebaran santri',
                'url' => route('beranda'),
                'icon' => 'home',
                'keywords' => 'beranda dashboard ringkasan home statistik',
                'permission' => null,
            ],
            [
                'title' => 'Data Siswa',
                'description' => 'Daftar data santri & siswa',
                'url' => route('siswa'),
                'icon' => 'users',
                'keywords' => 'data warga siswa santri murid daftar siswa',
                'permission' => 'siswa',
            ],
            [
                'title' => 'Data Warga: Guru',
                'description' => 'Daftar guru terdaftar pada masing-masing lembaga',
                'url' => route('data-warga.guru'),
                'icon' => 'users',
                'keywords' => 'data warga guru pengajar ustadz ustadzah lembaga',
                'permission' => 'guru_warga',
            ],
            [
                'title' => 'Data Warga: Lulus',
                'description' => 'Daftar siswa lulus pondok maupun sekolah',
                'url' => route('data-warga.lulus'),
                'icon' => 'users',
                'keywords' => 'data warga lulus alumni wisuda pondok sekolah',
                'permission' => 'lulus_warga',
            ],
            [
                'title' => 'Data Warga: Mutasi',
                'description' => 'Daftar siswa mutasi',
                'url' => route('data-warga.mutasi'),
                'icon' => 'users',
                'keywords' => 'data warga mutasi pindah keluar siswa',
                'permission' => 'mutasi_warga',
            ],
            [
                'title' => 'Input Kartu NFC',
                'description' => 'Pairing dan registrasi kartu santri via USB reader',
                'url' => route('nfc.index'),
                'icon' => 'credit-card',
                'keywords' => 'nfc rfid kartu serial tap pairing input santri',
                'permission' => 'nfc',
            ],
            [
                'title' => 'Jurnal Pembelajaran',
                'description' => 'Input jurnal mengajar harian guru',
                'url' => route('sekolah.jurnal'),
                'icon' => 'book',
                'keywords' => 'jurnal sekolah pembelajaran materi guru kelas',
                'permission' => 'sekolah_jurnal',
            ],
            [
                'title' => 'Rekap Jurnal',
                'description' => 'Laporan rekapitulasi jurnal pembelajaran',
                'url' => route('sekolah.rekap-jurnal'),
                'icon' => 'file-text',
                'keywords' => 'rekap jurnal laporan mengajar',
                'permission' => 'sekolah_rekap_jurnal',
            ],
            [
                'title' => 'Jurnal Ekstrakurikuler',
                'description' => 'Input jurnal kegiatan & absensi ekstrakurikuler siswa',
                'url' => route('sekolah.ekskul.index'),
                'icon' => 'activity',
                'keywords' => 'ekskul ekstrakurikuler jurnal presensi latihan pembina kegiatan',
                'permission' => 'ekskul',
            ],
            [
                'title' => 'Rekap Ekstrakurikuler',
                'description' => 'Rekapitulasi presensi ekstrakurikuler & laporan WA',
                'url' => route('rekap-absensi.ekskul'),
                'icon' => 'calendar',
                'keywords' => 'rekap ekskul ekstrakurikuler absensi laporan wa',
                'permission' => 'rekap_ekskul',
            ],
            [
                'title' => 'Rekap Absensi Sekolah',
                'description' => 'Rekap absensi siswa per jenjang & kelas',
                'url' => route('rekap-absensi.sekolah'),
                'icon' => 'calendar',
                'keywords' => 'rekap absensi sekolah siswa absensi kehadiran',
                'permission' => 'rekap_sekolah',
            ],
            [
                'title' => 'Beranda e-Rapor',
                'description' => 'Dashboard status persiapan, semester aktif & progres e-Rapor',
                'url' => route('erapor.index'),
                'icon' => 'book',
                'keywords' => 'erapor rapor raport nilai semester kurikulum merdeka ppa 2025',
                'permission' => 'erapor',
            ],
            [
                'title' => 'Pengaturan & Referensi e-Rapor',
                'description' => 'Periode semester, sekolah, TTD kepala sekolah, wali kelas, mapping mapel & pembelajaran',
                'url' => route('erapor.referensi.index'),
                'icon' => 'menu',
                'keywords' => 'erapor referensi periode tanggal rapor wali kelas mapping mapel pembelajaran foto siswa',
                'permission' => 'erapor_pengaturan',
            ],
            [
                'title' => 'Tujuan Pembelajaran (TP) e-Rapor',
                'description' => 'Kelola & import Excel Tujuan Pembelajaran per mapel dan tingkat',
                'url' => route('erapor.tp.index'),
                'icon' => 'clipboard',
                'keywords' => 'erapor tp tujuan pembelajaran capaian kompetensi import excel',
                'permission' => 'erapor_tp',
            ],
            [
                'title' => 'Input Nilai & Deskripsi e-Rapor',
                'description' => 'Input nilai akhir, checklist TP, deskripsi otomatis, import & export e-Rapor',
                'url' => route('erapor.nilai.index'),
                'icon' => 'file-text',
                'keywords' => 'erapor input nilai deskripsi capaian kompetensi kemendikdasmen dapodik',
                'permission' => 'erapor_nilai',
            ],
            [
                'title' => 'Nilai Ekstrakurikuler e-Rapor',
                'description' => 'Input predikat & deskripsi ekstrakurikuler untuk rapor',
                'url' => route('erapor.ekskul.index'),
                'icon' => 'award',
                'keywords' => 'erapor nilai ekskul ekstrakurikuler predikat deskripsi',
                'permission' => 'erapor_ekskul',
            ],
            [
                'title' => 'Kelengkapan Wali Kelas e-Rapor',
                'description' => 'Ketidakhadiran otomatis, catatan wali kelas & kenaikan kelas',
                'url' => route('erapor.wali-kelas.index'),
                'icon' => 'users',
                'keywords' => 'erapor wali kelas absensi sakit izin alpa catatan kenaikan kelulusan',
                'permission' => 'erapor_wali_kelas',
            ],
            [
                'title' => 'Leger & Cetak Rapor PPA 2025',
                'description' => 'Download Leger Excel, Cetak Pelengkap & Cetak Nilai Rapor resmi',
                'url' => route('erapor.cetak.index'),
                'icon' => 'file-text',
                'keywords' => 'erapor leger excel cetak rapor pelengkap sampul ppa 2025 pdf',
                'permission' => 'erapor_cetak',
            ],
            [
                'title' => 'Analisis Ketertiban Siswa',
                'description' => 'Klasemen poin ketertiban siswa dari absensi sholat, sekolah & pengajian',
                'url' => route('analisis.ketertiban.index'),
                'icon' => 'menu',
                'keywords' => 'analisis ketertiban klasemen poin ranking disiplin siswa santri sholat pengajian sekolah',
                'permission' => 'analisis_ketertiban',
            ],
            [
                'title' => 'Rekap Absensi Guru',
                'description' => 'Laporan presensi kedatangan guru',
                'url' => route('rekap-absensi.guru'),
                'icon' => 'calendar',
                'keywords' => 'rekap guru absensi guru presensi pengajar',
                'permission' => 'rekap_guru',
            ],
            [
                'title' => 'Perizinan Sambang',
                'description' => 'Data izin kunjungan/sambang wali santri',
                'url' => route('perizinan.sambang'),
                'icon' => 'clipboard',
                'keywords' => 'perizinan sambang kunjungan ortu izin pulang',
                'permission' => 'perizinan_sambang',
            ],
            [
                'title' => 'Daftar Buku Perpustakaan',
                'description' => 'Kelola koleksi buku, scan barcode & kode buku otomatis',
                'url' => route('perpustakaan.buku.index'),
                'icon' => 'book',
                'keywords' => 'perpustakaan daftar buku tambah buku barcode kode buku koleksi',
                'permission' => 'daftar_buku',
            ],
            [
                'title' => 'Pinjam Buku Perpustakaan',
                'description' => 'Peminjaman & pengembalian buku perpustakaan',
                'url' => route('perpustakaan.pinjam.index'),
                'icon' => 'book',
                'keywords' => 'perpustakaan pinjam buku peminjaman pengembalian santri siswa',
                'permission' => 'pinjam_buku',
            ],
            [
                'title' => 'Perizinan Sakit',
                'description' => 'Data izin santri sakit & istirahat',
                'url' => route('perizinan.sakit'),
                'icon' => 'activity',
                'keywords' => 'perizinan sakit santri sakit uks berobat',
                'permission' => 'perizinan_sakit',
            ],
            [
                'title' => 'Capaian Materi',
                'description' => 'Capaian materi makna Al-Qur\'an dan Al-Hadist',
                'url' => route('pondok.capaian.index'),
                'icon' => 'book',
                'keywords' => 'capaian materi pondok makna alquran quran hadist juz halaman matriks',
                'permission' => 'capaian_materi',
            ],
            [
                'title' => 'Input Pelanggaran',
                'description' => 'Input pelanggaran siswa',
                'url' => route('pelanggaran.input'),
                'icon' => 'clipboard',
                'keywords' => 'input pelanggaran tata tertib siswa kelas',
                'permission' => 'pelanggaran_input',
            ],
            [
                'title' => 'Rekap Pelanggaran',
                'description' => 'Rekap data pelanggaran siswa',
                'url' => route('pelanggaran.rekap'),
                'icon' => 'file-text',
                'keywords' => 'rekap pelanggaran laporan tata tertib siswa',
                'permission' => 'pelanggaran_rekap',
            ],
            [
                'title' => 'Pendaftaran Santri Baru',
                'description' => 'Data formulir & verifikasi pendaftaran PSB',
                'url' => route('pendaftaran.index'),
                'icon' => 'user-plus',
                'keywords' => 'pendaftaran psb santri baru ppdb formulir registrasi',
                'permission' => 'pendaftaran',
            ],
            [
                'title' => 'Rekap Presensi Guru',
                'description' => 'Rekapitulasi kehadiran guru & pegawai (Tap RFID)',
                'url' => route('rekap-absensi.guru'),
                'icon' => 'check-square',
                'keywords' => 'presensi guru rekap absensi tap rfid kehadiran',
                'permission' => 'rekap_guru',
            ],
            [
                'title' => 'Guru Sekolah',
                'description' => 'Daftar guru & verifikasi persetujuan mapel',
                'url' => route('guru-sekolah.index'),
                'icon' => 'award',
                'keywords' => 'guru sekolah verifikasi mapel pengampu mata pelajaran',
                'permission' => 'guru_sekolah',
            ],
            [
                'title' => 'Plotting Mata Pelajaran',
                'description' => 'Pengaturan mata pelajaran & kurikulum',
                'url' => route('plotting-mapel.index'),
                'icon' => 'book-open',
                'keywords' => 'plotting mapel mata pelajaran kurikulum',
                'permission' => 'plotting_mapel',
            ],
            [
                'title' => 'Plotting Kelas',
                'description' => 'Plotting & mutasi siswa ke kelas',
                'url' => route('plotting-kelas.index'),
                'icon' => 'layers',
                'keywords' => 'plotting kelas pembagian kelas mutasi',
                'permission' => 'plotting_kelas',
            ],
            [
                'title' => 'Plotting Ekstrakurikuler',
                'description' => 'Kelola ekstrakurikuler & plotting anggota siswa',
                'url' => route('plotting-ekskul.index'),
                'icon' => 'users',
                'keywords' => 'plotting ekskul ekstrakurikuler kelola anggota pembina pembagian',
                'permission' => 'plotting_ekskul',
            ],
            [
                'title' => 'Plotting Kamar',
                'description' => 'Penempatan & mutasi santri ke kamar asrama pondok',
                'url' => route('plotting-kamar.index'),
                'icon' => 'home',
                'keywords' => 'plotting kamar asrama pondok penempatan santri mutasi kamar',
                'permission' => 'plotting_kamar',
            ],
            [
                'title' => 'Plotting Guru Pondok',
                'description' => 'Daftar & plotting guru pengajar kelas pengajian pondok',
                'url' => route('guru-pondok.index'),
                'icon' => 'award',
                'keywords' => 'plotting guru pondok ustadz pengajar kelas pengajian materi kitab',
                'permission' => 'guru_pondok',
            ],
            [
                'title' => 'Pengaturan Sesi & Perangkat RFID',
                'description' => 'Kelola jadwal sesi otomatis, mesin ESP32 & target partisipan',
                'url' => route('pengaturan.sesi'),
                'icon' => 'clock',
                'keywords' => 'pengaturan sesi presensi rfid esp32 jadwal alat kamar',
                'permission' => 'pengaturan_sesi',
            ],
            [
                'title' => 'Dashboard Monitoring Presensi RFID',
                'description' => 'Pantau live tap kartu RFID santri, siswa & pegawai real-time',
                'url' => route('dashboard-presensi'),
                'icon' => 'activity',
                'keywords' => 'dashboard presensi live rfid monitor kartu santri asrama',
                'permission' => 'monitor_rfid',
            ],
            [
                'title' => 'Master Ruang Kelas',
                'description' => 'Kelola daftar ruang kelas SMP & SMA',
                'url' => route('master.kelas.index'),
                'icon' => 'layers',
                'keywords' => 'master ruang kelas rombel tingkat jenjang',
                'permission' => 'master_kelas',
            ],
            [
                'title' => 'Master Jam Pelajaran',
                'description' => 'Kelola jam KBM, upacara & istirahat',
                'url' => route('master.jam-pelajaran.index'),
                'icon' => 'clock',
                'keywords' => 'master jam pelajaran kbm time slot waktu istirahat',
                'permission' => 'master_jam',
            ],
            [
                'title' => 'Master Lembaga Pendidikan',
                'description' => 'Kelola unit lembaga SMP, SMA, Pondok & Yayasan',
                'url' => route('master.lembaga.index'),
                'icon' => 'award',
                'keywords' => 'master lembaga pendidikan unit sekolah pondok yayasan',
                'permission' => 'master_lembaga',
            ],
            [
                'title' => 'Pengguna & Hak Akses',
                'description' => 'Manajemen akun admin, yayasan, dan guru',
                'url' => route('pengguna.index'),
                'icon' => 'shield',
                'keywords' => 'pengguna user hak akses permissions akun role',
                'permission' => 'pengguna',
            ],
            [
                'title' => 'Profil Pengguna',
                'description' => 'Biodata diri, kontak & foto profil',
                'url' => route('profile'),
                'icon' => 'user',
                'keywords' => 'profil saya akun biodata foto data diri',
                'permission' => null,
            ],
            [
                'title' => 'Keamanan & Kata Sandi',
                'description' => 'Ubah kata sandi akun',
                'url' => route('user'),
                'icon' => 'lock',
                'keywords' => 'keamanan kata sandi password akun ubah sandi',
                'permission' => null,
            ],
        ];

        // Konteks room & lokasi pondok aktif (juga untuk menyaring shortcut menu kontekstual)
        $pondokCtx = PondokLokasi::resolveContext($authUser);
        $roomType = $pondokCtx['room_type'];
        $schoolOnlyPerms = [
            'sekolah', 'sekolah_jurnal', 'sekolah_rekap_jurnal', 'ekskul', 'jadwal_pelajaran', 'jadwal_saya',
            'ujian', 'ujian_soal', 'ujian_ljk', 'ujian_sesi', 'ujian_berita_acara', 'ujian_koreksi', 'ujian_nilai',
            'erapor', 'erapor_pengaturan', 'erapor_tp', 'erapor_nilai', 'erapor_ekskul', 'erapor_wali_kelas', 'erapor_cetak',
            'rekap_sekolah', 'rekap_ekskul', 'guru_sekolah', 'plotting_mapel', 'plotting_kelas', 'plotting_ekskul', 'master_jam',
        ];
        $pondokOnlyPerms = [
            'pondok', 'materi_pondok', 'target_pengajian', 'jurnal_mengaji', 'capaian_materi',
            'perizinan', 'perizinan_sambang', 'perizinan_sakit', 'perizinan_haid',
            'rekap_sholat', 'rekap_pengajian', 'rekap_pondok',
            'pengaturan_pondok', 'plotting_kamar', 'plotting_pengajian', 'guru_pondok',
        ];

        $matchedMenus = [];
        foreach ($menus as $m) {
            if ($m['permission'] && (!$authUser || !$authUser->canDo($m['permission'], 'view'))) {
                continue;
            }
            if ($roomType === 'pondok' && $m['permission'] && in_array($m['permission'], $schoolOnlyPerms, true)) {
                continue;
            }
            if ($roomType === 'formal' && $m['permission'] && in_array($m['permission'], $pondokOnlyPerms, true)) {
                continue;
            }
            if (str_contains(mb_strtolower($m['title']), $qLower) || str_contains($m['keywords'], $qLower)) {
                $matchedMenus[] = [
                    'title' => $m['title'],
                    'subtitle' => $m['description'],
                    'url' => $m['url'],
                    'badge' => 'Menu',
                    'icon' => $m['icon'],
                ];
            }
        }

        if (!empty($matchedMenus)) {
            $groups[] = [
                'name' => 'Menu & Navigasi',
                'items' => array_slice($matchedMenus, 0, 4),
            ];
        }

        // Scope room & lokasi aktif untuk mengisolasi hasil pencarian lintas lembaga / lokasi pondok
        $scopedFormal = $pondokCtx['formal_lembaga'];
        $activeLokasi = $pondokCtx['single_lokasi'];

        // 2. Data Siswa (Dapat dicari oleh Yayasan, Admin Lembaga, Guru, atau pemegang izin siswa)
        $canSearchSiswa = !$authUser 
            || $authUser->isYayasan() 
            || in_array($authUser->role, ['admin_lembaga', 'guru']) 
            || $authUser->canDo('siswa', 'view');

        if ($canSearchSiswa) {
            try {
                $siswas = Siswa::query()
                    ->forActiveContext($authUser)
                    ->where(function($query) use ($q, $qLower) {
                        $query->whereRaw('LOWER(nama_lengkap) LIKE ?', ["%{$qLower}%"])
                            ->orWhere('nama_lengkap', 'like', "%{$q}%")
                            ->orWhere('kelas', 'like', "%{$q}%")
                            ->orWhere('kamar', 'like', "%{$q}%")
                            ->orWhere('rfid_uid', 'like', "%{$q}%")
                            ->orWhere('nis', 'like', "%{$q}%")
                            ->orWhereHas('pendaftaran', function($p) use ($q, $qLower) {
                                $p->where('nik', 'like', "%{$q}%")
                                  ->orWhere('nis', 'like', "%{$q}%")
                                  ->orWhere('nisn', 'like', "%{$q}%")
                                  ->orWhere('no_induk', 'like', "%{$q}%")
                                  ->orWhereRaw('LOWER(nama_panggilan) LIKE ?', ["%{$qLower}%"]);
                            });
                    })
                    ->limit(6)
                    ->get();

                if ($siswas->isNotEmpty()) {
                    $siswaItems = [];
                    foreach ($siswas as $s) {
                        $siswaItems[] = [
                            'title' => $s->nama_lengkap,
                            'subtitle' => 'Jenjang: ' . strtoupper($s->jenjang ?? '-') . ' • Kelas: ' . ($s->kelas ?? '-') . ' • Kamar: ' . ($s->kamar ?? '-'),
                            'url' => route('siswa', ['search' => $s->nama_lengkap]),
                            'badge' => ucfirst($s->status ?? 'Santri'),
                            'icon' => 'user',
                        ];
                    }
                    $groups[] = [
                        'name' => 'Data Siswa',
                        'items' => $siswaItems,
                    ];
                }
            } catch (\Throwable $e) {
                // Fallback query tanpa relasi jika schema relasi belum termigrasi
                try {
                    $siswas = Siswa::query()
                        ->forActiveContext($authUser)
                        ->where(function($query) use ($q, $qLower) {
                            $query->whereRaw('LOWER(nama_lengkap) LIKE ?', ["%{$qLower}%"])
                                ->orWhere('nama_lengkap', 'like', "%{$q}%")
                                ->orWhere('kelas', 'like', "%{$q}%")
                                ->orWhere('kamar', 'like', "%{$q}%")
                                ->orWhere('rfid_uid', 'like', "%{$q}%");
                        })
                        ->limit(6)
                        ->get();

                    if ($siswas->isNotEmpty()) {
                        $siswaItems = [];
                        foreach ($siswas as $s) {
                            $siswaItems[] = [
                                'title' => $s->nama_lengkap,
                                'subtitle' => 'Jenjang: ' . strtoupper($s->jenjang ?? '-') . ' • Kelas: ' . ($s->kelas ?? '-') . ' • Kamar: ' . ($s->kamar ?? '-'),
                                'url' => route('siswa', ['search' => $s->nama_lengkap]),
                                'badge' => ucfirst($s->status ?? 'Santri'),
                                'icon' => 'user',
                            ];
                        }
                        $groups[] = [
                            'name' => 'Data Siswa',
                            'items' => $siswaItems,
                        ];
                    }
                } catch (\Throwable $e2) {
                    \Illuminate\Support\Facades\Log::warning('QuickSearch siswa error: ' . $e2->getMessage());
                }
            }
        }

        // 3. Guru & Pegawai
        $canSearchGuru = !$authUser || $authUser->canDo('guru_sekolah', 'view') || $authUser->canDo('guru_pondok', 'view') || $authUser->canDo('pengguna', 'view') || $authUser->isYayasan() || in_array($authUser->role, ['admin_lembaga', 'guru']);
        if ($canSearchGuru) {
            try {
                $usersQuery = User::query();
                if ($scopedFormal) {
                    $usersQuery->forLembagaModel($scopedFormal);
                } elseif ($activeLokasi !== null) {
                    $usersQuery->where(function ($sub) use ($activeLokasi) {
                        $sub->where('is_guru_pondok', true)
                            ->orWhere('lokasi_pondok', $activeLokasi);
                    })->forLokasiPondok($activeLokasi, true);
                } elseif ($authUser && !$authUser->isYayasan()) {
                    $allowedIds = $authUser->accessibleLembagas()->pluck('id')->all();
                    if (!empty($allowedIds)) {
                        $usersQuery->where(function ($sub) use ($allowedIds) {
                            $sub->whereIn('primary_lembaga_id', $allowedIds)
                                ->orWhereHas('lembagas', fn ($l) => $l->whereIn('lembagas.id', $allowedIds));
                        });
                    }
                }

                $users = $usersQuery
                    ->where(function($query) use ($q, $qLower) {
                        $query->whereRaw('LOWER(name) LIKE ?', ["%{$qLower}%"])
                            ->orWhere('name', 'like', "%{$q}%")
                            ->orWhere('nip', 'like', "%{$q}%")
                            ->orWhere('mata_pelajaran', 'like', "%{$q}%")
                            ->orWhere('pondok_materi', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    })
                    ->limit(4)
                    ->get();

                if ($users->isNotEmpty()) {
                    $userItems = [];
                    foreach ($users as $u) {
                        $sub = [];
                        if ($u->mata_pelajaran) $sub[] = 'Mapel: ' . $u->mata_pelajaran;
                        if ($u->pondok_materi) $sub[] = 'Pondok: ' . $u->pondok_materi;
                        if ($u->nip) $sub[] = 'NIP: ' . $u->nip;
                        if (empty($sub)) $sub[] = $u->email;

                        $userItems[] = [
                            'title' => $u->name,
                            'subtitle' => implode(' • ', $sub),
                            'url' => ($u->is_guru_pondok && !$u->is_guru_sekolah) ? route('guru-pondok.index') : route('guru-sekolah.index'),
                            'badge' => str_replace('_', ' ', $u->role),
                            'icon' => 'award',
                        ];
                    }
                    $groups[] = [
                        'name' => 'Guru & Pegawai',
                        'items' => $userItems,
                    ];
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('QuickSearch guru error: ' . $e->getMessage());
            }
        }

        // 4. Data Pendaftaran Santri Baru
        if (!$authUser || $authUser->canDo('pendaftaran', 'view') || $authUser->isYayasan()) {
            try {
                $pendaftar = Pendaftaran::query()
                    ->forActiveContext($authUser)
                    ->where(function($query) use ($q, $qLower) {
                        $query->whereRaw('LOWER(nama_lengkap) LIKE ?', ["%{$qLower}%"])
                            ->orWhere('nama_lengkap', 'like', "%{$q}%")
                            ->orWhere('no_induk', 'like', "%{$q}%")
                            ->orWhere('nis', 'like', "%{$q}%")
                            ->orWhere('nik', 'like', "%{$q}%")
                            ->orWhere('nisn', 'like', "%{$q}%");
                    })
                    ->limit(3)
                    ->get();

                if ($pendaftar->isNotEmpty()) {
                    $pendaftarItems = [];
                    foreach ($pendaftar as $p) {
                        $pendaftarItems[] = [
                            'title' => $p->nama_lengkap,
                            'subtitle' => 'No: ' . ($p->no_induk ?? '-') . ' • Jenjang: ' . strtoupper($p->jenjang ?? '-'),
                            'url' => route('pendaftaran.show', $p->id),
                            'badge' => ucfirst($p->status_pendaftaran ?? 'Pendaftar'),
                            'icon' => 'user-plus',
                        ];
                    }
                    $groups[] = [
                        'name' => 'Pendaftaran Santri Baru',
                        'items' => $pendaftarItems,
                    ];
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('QuickSearch pendaftaran error: ' . $e->getMessage());
            }
        }

        $results = array_map(function($g) {
            return [
                'category' => $g['name'],
                'items' => $g['items'],
            ];
        }, $groups);

        return response()->json([
            'query' => $q,
            'groups' => $groups,
            'results' => $results,
            'total_count' => array_sum(array_map(fn($g) => count($g['items']), $groups)),
        ]);
    }
}
