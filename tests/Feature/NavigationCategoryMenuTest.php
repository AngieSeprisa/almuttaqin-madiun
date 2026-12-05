<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\User;
use App\Models\UserMenuVisit;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationCategoryMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);
    }

    public function test_yayasan_melihat_sidebar_5_kategori_beranda_sering_dibuka_tanpa_menu_layanan_dan_urutan_bottom_bar_baru(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        $response = $this->actingAs($yayasan)->get(route('beranda'));
        $response->assertStatus(200);

        // 1. Sidebar desktop menampilkan 5 section kategori & grup Perangkat & RFID
        $response->assertSee('data-category-key="utama"', false);
        $response->assertSee('data-category-key="sekolah"', false);
        $response->assertSee('data-category-key="pondok"', false);
        $response->assertSee('data-category-key="presensi"', false);
        $response->assertSee('data-category-key="pengaturan"', false);
        $response->assertSee('Utama &amp; Kesiswaan', false);
        $response->assertSee('Akademik Sekolah');
        $response->assertSee('Pondok &amp; Kesantrian', false);
        $response->assertSee('Presensi, Rekap &amp; Analisis', false);
        $response->assertSee('Pengaturan &amp; Sistem', false);
        $response->assertSee('navGroupRfid');
        $response->assertSee('Perangkat &amp; RFID', false);
        $response->assertSee(route('nfc.index'));
        $response->assertSee(route('dashboard-presensi'));
        $response->assertSee(route('pengaturan.sesi'));

        // 2. Blok "Menu Layanan" sudah dihapus; diganti kartu "Sering Dibuka" tepat di bawah pengumuman dan di atas statistik
        $response->assertDontSee('id="berandaCategoryMenu"', false);
        $response->assertDontSee('Menu Layanan');
        $response->assertDontSee('page-header');
        $response->assertSee('id="berandaFrequentCard"', false);
        $response->assertSee('Sering Dibuka');
        $response->assertSee('data-freq-count="4"', false);
        $response->assertSeeInOrder([
            'class="beranda-hero-card"',
            'id="berandaFrequentCard"',
            'class="stats-grid"',
        ], false);

        // 3. Mobile Bottom Navigation Bar: urutan Rekap, Sekolah, [Beranda], Pondok, Pengaturan + ikon duotone modern
        $response->assertSee('id="mobileBottomNav"', false);
        $response->assertSee('class="mbn-dock"', false);
        $response->assertSee('class="mbn-dock-notch"', false);
        $response->assertSee('class="mbn-center-slot"', false);
        $response->assertSee('class="mbn-center-fab"', false);
        $response->assertSee('fill-opacity="0.2"', false); // Ikon duotone modern
        $response->assertSeeInOrder([
            'data-mbn-key="presensi"',
            'data-mbn-key="sekolah"',
            'data-mbn-key="beranda"',
            'data-mbn-key="pondok"',
            'data-mbn-key="pengaturan"',
        ], false);

        // 4. Topbar mobile memakai tombol ikon cari & label rapi "Yayasan Muttaqin"
        $response->assertSee('mobile-topbar-brand');
        $response->assertSee('id="mobileSearchTrigger"', false);
        $response->assertSee('id="mobileSearchClose"', false);
        $response->assertSee('<span class="mobile-topbar-title">Yayasan Muttaqin</span>', false);

        // 5. Bottom sheet/modal kategori lama sudah tidak ada
        $response->assertDontSee('id="navCategoryOverlay"', false);
        $response->assertDontSee('id="navCategorySheet"', false);
        $response->assertDontSee('room-switcher-wrap');
    }

    public function test_kartu_sering_dibuka_mencatat_kunjungan_per_akun_di_database_dan_mengurutkan_otomatis(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        // Kunjungi beberapa halaman menu secara nyata melalui middleware TrackMenuVisit
        $this->actingAs($yayasan)->get(route('nfc.index'))->assertStatus(200);
        $this->actingAs($yayasan)->get(route('nfc.index'))->assertStatus(200);
        $this->actingAs($yayasan)->get(route('nfc.index'))->assertStatus(200);
        $this->actingAs($yayasan)->get(route('guru-sekolah.index'))->assertStatus(200);
        $this->actingAs($yayasan)->get(route('guru-sekolah.index'))->assertStatus(200);

        // Pastikan kunjungan tercatat akurat di tabel user_menu_visits (bukan beranda / menu.category)
        $this->assertDatabaseHas('user_menu_visits', [
            'user_id' => $yayasan->id,
            'menu_key' => 'nfc-input',
            'visit_count' => 3,
        ]);
        $this->assertDatabaseHas('user_menu_visits', [
            'user_id' => $yayasan->id,
            'menu_key' => 'guru-sekolah',
            'visit_count' => 2,
        ]);

        // Kunjungan halaman kategori /menu/sekolah dan beranda tidak dicatat ke user_menu_visits
        $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'sekolah']))->assertStatus(200);
        $resBeranda = $this->actingAs($yayasan)->get(route('beranda'));
        $resBeranda->assertStatus(200);

        $this->assertSame(2, UserMenuVisit::where('user_id', $yayasan->id)->count());

        // Kartu "Sering Dibuka" selalu berisi 4 menu: urutan teratas nfc-input lalu guru-sekolah, dilengkapi 2 rekomendasi
        $frequent = $resBeranda->viewData('frequentMenus');
        $this->assertCount(4, $frequent);
        $this->assertSame('nfc-input', $frequent[0]['menu_key']);
        $this->assertSame('guru-sekolah', $frequent[1]['menu_key']);
        $resBeranda->assertSeeInOrder([
            'data-freq-menu="nfc-input"',
            'data-freq-menu="guru-sekolah"',
        ], false);
    }

    public function test_nama_lembaga_topbar_atas_rapi_termasuk_semua_cabang_ra_dan_sdit(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        $sdit = Lembaga::create([
            'kode' => 'sdit',
            'nama' => 'SD IT Al Muttaqin',
            'singkatan' => 'SD IT',
            'kategori' => 'formal',
            'is_active' => true,
            'urutan' => 5,
        ]);
        $raKota = Lembaga::create([
            'kode' => 'ra_kota',
            'nama' => 'RA Al Muttaqin Kota',
            'singkatan' => 'RA Kota',
            'kategori' => 'formal',
            'is_active' => true,
            'urutan' => 6,
        ]);
        $raGemarang = Lembaga::create([
            'kode' => 'ra_gemarang',
            'nama' => 'RA Al Muttaqin Gemarang',
            'singkatan' => 'RA Gemarang',
            'kategori' => 'formal',
            'is_active' => true,
            'urutan' => 7,
        ]);
        $yayasan->lembagas()->syncWithoutDetaching([$sdit->id, $raKota->id, $raGemarang->id]);

        $cases = [
            'yayasan' => 'Yayasan Muttaqin',
            'pondok' => 'Pondok Al Muttaqin',
            'sma' => 'SMA Al Muttaqin',
            'smp' => 'SMP Al Muttaqin',
            'sdit' => 'SD IT Al Muttaqin',
            'ra_kota' => 'RA Al Muttaqin',
            'ra_gemarang' => 'RA Al Muttaqin',
        ];

        foreach ($cases as $kode => $expectedTopbarTitle) {
            $res = $this->actingAs($yayasan)
                ->withSession(['active_lembaga' => $kode])
                ->get(route('beranda'));
            $res->assertStatus(200);
            $res->assertSee('<span class="mobile-topbar-title">' . $expectedTopbarTitle . '</span>', false);
        }

        // Di halaman Pengaturan (dropdown lembaga), nama cabang RA tetap tampil lengkap agar mudah dipilih
        $resPengaturan = $this->actingAs($yayasan)
            ->withSession(['active_lembaga' => 'ra_gemarang'])
            ->get(route('menu.category', ['kategori' => 'pengaturan']));
        $resPengaturan->assertStatus(200);
        $resPengaturan->assertSee('RA AL MUTTAQIN KOTA');
        $resPengaturan->assertSee('RA AL MUTTAQIN GEMARANG');
    }

    public function test_halaman_kategori_mobile_menampilkan_header_minimalis_pencarian_grid_4_kolom_pastel_dan_dropdown_lembaga(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        // 1. Halaman kategori Sekolah
        $resSekolah = $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'sekolah']));
        $resSekolah->assertStatus(200);
        $resSekolah->assertSee('<body class="is-mobile-menu-page">', false);
        $resSekolah->assertSee('id="mobileCategoryPage"', false);
        $resSekolah->assertSee('data-category-page="sekolah"', false);
        $resSekolah->assertSee('id="mcatBackBtn"', false);
        $resSekolah->assertSee('Akademik Sekolah');
        $resSekolah->assertSee('id="mcatSearchInput"', false);
        $resSekolah->assertSee('Kamu lagi cari menu apa?');
        $resSekolah->assertSee('class="mcat-icon-grid"', false);
        $resSekolah->assertSee('mcat-icon-circle mcat-tone-', false);
        $resSekolah->assertSee('Jurnal Kelas');
        $resSekolah->assertSee('Soal Ujian');
        $resSekolah->assertSee('id="mcatOtherSection"', false);
        $resSekolah->assertSee('Menu di Kategori Lain');
        $resSekolah->assertSee('id="mobileBottomNav"', false);
        $resSekolah->assertSeeInOrder([
            'href="' . route('menu.category', ['kategori' => 'sekolah']) . '"',
            'class="mbn-item is-active"',
            'data-mbn-key="sekolah"',
        ], false);
        $resSekolah->assertDontSee('id="mobileRoomSwitcher"', false);

        // 2. Halaman kategori Pengaturan memuat dropdown ruang lembaga (bukan daftar panjang .mcat-room-chips)
        $resPengaturan = $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'pengaturan']));
        $resPengaturan->assertStatus(200);
        $resPengaturan->assertSee('data-category-page="pengaturan"', false);
        $resPengaturan->assertSee('Pengaturan &amp; Sistem', false);
        $resPengaturan->assertSee('id="mobileRoomSwitcher"', false);
        $resPengaturan->assertSee('id="mobileRoomDropdownWrap"', false);
        $resPengaturan->assertSee('id="mobileRoomDropdownBtn"', false);
        $resPengaturan->assertSee('id="mobileRoomDropdownMenu"', false);
        $resPengaturan->assertDontSee('class="mcat-room-chips"', false);
        $resPengaturan->assertSee('Ruang Lembaga Aktif');
        $resPengaturan->assertSee('Data Warga');
        $resPengaturan->assertSee('Pengaturan Sekolah');
        $resPengaturan->assertSee('Pengguna &amp; Akses', false);
        $resPengaturan->assertSeeInOrder([
            'href="' . route('menu.category', ['kategori' => 'pengaturan']) . '"',
            'class="mbn-item is-active"',
            'data-mbn-key="pengaturan"',
        ], false);

        // 3. Alias /menu/lainnya tetap diarahkan rapi ke konten Pengaturan
        $resAlias = $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'lainnya']));
        $resAlias->assertStatus(200);
        $resAlias->assertSee('data-category-page="pengaturan"', false);
        $resAlias->assertSee('id="mobileRoomDropdownWrap"', false);

        // 4. Halaman kategori Pondok & Presensi
        $resPondok = $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'pondok']));
        $resPondok->assertStatus(200);
        $resPondok->assertSee('Pondok &amp; Kesantrian', false);
        $resPondok->assertSee('Perizinan');

        $resPresensi = $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'presensi']));
        $resPresensi->assertStatus(200);
        $resPresensi->assertSee('Presensi, Rekap &amp; Analisis', false);
        $resPresensi->assertSee('Perangkat &amp; RFID', false);
    }

    public function test_admin_smp_single_lembaga_tidak_menampilkan_switcher_multi_lembaga_dan_pengaturan_pondok(): void
    {
        $adminSmp = User::where('email', 'admin.smp@almuttaqin.id')->firstOrFail();

        $response = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('beranda'));

        $response->assertStatus(200);

        // Single-lembaga SMP tidak melihat pengaturan pondok maupun pemilih multi-lembaga
        $response->assertDontSee('navGroupPengaturanPondok');
        $response->assertDontSee('id="mobileRoomSwitcher"', false);
        $response->assertDontSee('id="berandaCategoryMenu"', false);

        // Kategori utama tetap ada di sidebar, tab Pengaturan di bottom bar, dan topbar menampilkan "SMP Al Muttaqin"
        $response->assertSee('data-category-key="utama"', false);
        $response->assertSee('data-mbn-key="beranda"', false);
        $response->assertSee('data-mbn-key="pengaturan"', false);
        $response->assertSee('<span class="mobile-topbar-title">SMP Al Muttaqin</span>', false);

        // Di halaman kategori /menu/pengaturan pun Admin SMP single-lembaga tidak melihat room switcher
        $resPengaturan = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('menu.category', ['kategori' => 'pengaturan']));
        $resPengaturan->assertStatus(200);
        $resPengaturan->assertDontSee('id="mobileRoomSwitcher"', false);
        $resPengaturan->assertDontSee('Pengaturan Pondok');
    }

    public function test_akun_tanpa_hak_akses_pondok_otomatis_menyembunyikan_kategori_pondok_dan_menjaga_urutan_bottom_bar(): void
    {
        $adminSmp = User::where('email', 'admin.smp@almuttaqin.id')->firstOrFail();

        // Set izin granular khusus sekolah (tanpa Pondok, Perizinan, dan Pelanggaran)
        \App\Models\UserPermission::where('user_id', $adminSmp->id)->delete();
        foreach (['siswa', 'sekolah_jurnal', 'rekap_sekolah', 'plotting_kelas'] as $menuCode) {
            \App\Models\UserPermission::create([
                'user_id' => $adminSmp->id,
                'menu_code' => $menuCode,
                'can_view' => true,
                'can_create' => true,
                'can_edit' => true,
                'can_delete' => false,
            ]);
        }
        $adminSmp->unsetRelation('permissions');

        $response = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('beranda'));

        $response->assertStatus(200);

        // Kategori Pondok otomatis tersembunyi di Sidebar dan Bottom Nav Mobile
        $response->assertDontSee('data-category-key="pondok"', false);
        $response->assertDontSee('data-mbn-key="pondok"', false);
        $response->assertDontSee('navGroupPondok');
        $response->assertDontSee('navGroupPerizinan');
        $response->assertDontSee('navGroupPelanggaran');

        // Urutan bottom bar tanpa akses Pondok: Rekap, Sekolah | Beranda | Kesiswaan, Pengaturan
        $response->assertSeeInOrder([
            'data-mbn-key="presensi"',
            'data-mbn-key="sekolah"',
            'data-mbn-key="beranda"',
            'data-mbn-key="utama"',
            'data-mbn-key="pengaturan"',
        ], false);

        // Kartu "Sering Dibuka" tetap penuh 4 menu sesuai 4 izin yang dimiliki user
        $response->assertSee('id="berandaFrequentCard"', false);
        $response->assertSee('data-freq-count="4"', false);

        // Mengakses langsung /menu/pondok tanpa hak akses dialihkan ke Beranda
        $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('menu.category', ['kategori' => 'pondok']))
            ->assertRedirect(route('beranda'));
    }

    public function test_admin_pondok_melihat_kategori_pondok_dan_topbar_pondok_al_muttaqin(): void
    {
        $adminPondok = User::where('email', 'admin.pondok@almuttaqin.id')->firstOrFail();

        $response = $this->actingAs($adminPondok)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('beranda'));

        $response->assertStatus(200);

        $response->assertSee('data-category-key="pondok"', false);
        $response->assertSee('data-mbn-key="pondok"', false);
        $response->assertSee('navGroupPerizinan');
        $response->assertSee('navGroupPengaturanPondok');
        $response->assertSee('<span class="mobile-topbar-title">Pondok Al Muttaqin</span>', false);
        $response->assertDontSee('id="mobileRoomSwitcher"', false);
    }

    public function test_guru_rangkap_multi_lembaga_dapat_melihat_dropdown_pindah_lembaga_di_halaman_pengaturan(): void
    {
        $guru = User::where('email', 'guru.pondok.smp@almuttaqin.id')->firstOrFail();

        $response = $this->actingAs($guru)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('menu.category', ['kategori' => 'pengaturan']));

        $response->assertStatus(200);
        $response->assertSee('id="mobileRoomDropdownWrap"', false);
        $response->assertSee(route('switch-lembaga', ['kode' => 'smp']));
        $response->assertSee(route('switch-lembaga', ['kode' => 'pondok']));
    }

    public function test_status_aktif_tab_mobile_dan_sidebar_mengikuti_halaman_yang_dibuka(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        // Di halaman dalam menu: sidebar desktop tetap menyorot grup aktif,
        // bottom bar mobile disembunyikan agar tidak mengganggu tampilan,
        // dan tombol kembali topbar (#mobileTopbarBackBtn) mengarah ke kategori asalnya.

        // 1. Halaman Input NFC -> navGroupRfid terbuka, bottom bar hidden, tombol kembali -> /menu/presensi
        $nfcRes = $this->actingAs($yayasan)->get(route('nfc.index'));
        $nfcRes->assertStatus(200);
        $nfcRes->assertSee('class="nav-group open" id="navGroupRfid"', false);
        $nfcRes->assertSee('class="is-mobile-inner-page"', false);
        $nfcRes->assertDontSee('id="mobileBottomNav"', false);
        $nfcRes->assertSee('id="mobileTopbarBackBtn"', false);
        $nfcRes->assertSee('href="' . route('menu.category', ['kategori' => 'presensi']) . '" class="mobile-topbar-back-btn"', false);

        // 2. Halaman Sekolah Jurnal -> navGroupSekolah terbuka, bottom bar hidden, tombol kembali -> /menu/sekolah
        $sekolahRes = $this->actingAs($yayasan)->get(route('sekolah.jurnal'));
        $sekolahRes->assertStatus(200);
        $sekolahRes->assertSee('class="nav-group open" id="navGroupSekolah"', false);
        $sekolahRes->assertDontSee('id="mobileBottomNav"', false);
        $sekolahRes->assertSee('href="' . route('menu.category', ['kategori' => 'sekolah']) . '" class="mobile-topbar-back-btn"', false);

        // 3. Halaman Siswa -> navGroupDataWarga terbuka, bottom bar hidden, tombol kembali -> /menu/pengaturan
        $siswaRes = $this->actingAs($yayasan)->get(route('siswa'));
        $siswaRes->assertStatus(200);
        $siswaRes->assertSee('class="nav-group open" id="navGroupDataWarga"', false);
        $siswaRes->assertDontSee('id="mobileBottomNav"', false);
        $siswaRes->assertSee('href="' . route('menu.category', ['kategori' => 'pengaturan']) . '" class="mobile-topbar-back-btn"', false);

        // 4. Halaman Guru Sekolah -> navGroupPengaturan terbuka & submenu Guru Sekolah aktif, bottom bar hidden
        $guruSekolahRes = $this->actingAs($yayasan)->get(route('guru-sekolah.index'));
        $guruSekolahRes->assertStatus(200);
        $guruSekolahRes->assertSee('class="nav-group open" id="navGroupPengaturan"', false);
        $guruSekolahRes->assertSee('subnav-item active', false);
        $guruSekolahRes->assertDontSee('id="mobileBottomNav"', false);

        // 5. Halaman Pengaturan Sesi & Monitor Live RFID -> memakai layout utama sidebar 5 kategori, bottom bar hidden di dalam menu
        foreach ([route('pengaturan.sesi'), route('dashboard-presensi')] as $rfidUrl) {
            $rfidRes = $this->actingAs($yayasan)->get($rfidUrl);
            $rfidRes->assertStatus(200);
            $rfidRes->assertSee('class="nav-group open" id="navGroupRfid"', false);
            $rfidRes->assertSee('data-category-key="presensi"', false);
            $rfidRes->assertDontSee('id="mobileBottomNav"', false);
            $rfidRes->assertSee('href="' . route('menu.category', ['kategori' => 'presensi']) . '" class="mobile-topbar-back-btn"', false);
        }
    }

    public function test_rekap_pengajian_sekolah_dan_ekskul_default_harian_filter_tertutup_ringkas_mobile_dan_tanpa_donat(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        // 1. Rekap Pengajian
        $resPengajian = $this->actingAs($yayasan)->get(route('rekap.pengajian.index'));
        $resPengajian->assertStatus(200);
        $this->assertSame('harian', $resPengajian->viewData('rentang'));
        $resPengajian->assertSee('id="panelFilterRekap" style="display:none;"', false);
        $resPengajian->assertSee('id="btnBukaPanelFilter"', false);
        $resPengajian->assertSee('id="pjMobileSummary"', false);
        $resPengajian->assertSee('id="modalDetailPengajian"', false);
        $resPengajian->assertDontSee('id="mobileBottomNav"', false);

        // 2. Rekap Sekolah (tanpa kartu donat, default harian, filter tertutup, ringkas mobile + matriks desktop)
        $resSekolah = $this->actingAs($yayasan)->get(route('rekap-absensi.sekolah'));
        $resSekolah->assertStatus(200);
        $this->assertSame('harian', $resSekolah->viewData('rentang'));
        $resSekolah->assertSee('id="panelFilterRekap" style="display:none;"', false);
        $resSekolah->assertSee('id="btnBukaPanelFilter"', false);
        $resSekolah->assertSee('id="sekMobileSummary"', false);
        $resSekolah->assertSee('id="modalDetailSiswa"', false);
        $resSekolah->assertDontSee('donut-svg');
        $resSekolah->assertDontSee('id="mobileBottomNav"', false);

        // 3. Rekap Ekstrakurikuler (tanpa kartu donat, default harian, filter tertutup, ringkas mobile + matriks desktop)
        $resEkskul = $this->actingAs($yayasan)->get(route('rekap-absensi.ekskul'));
        $resEkskul->assertStatus(200);
        $this->assertSame('harian', $resEkskul->viewData('rentang'));
        $resEkskul->assertSee('id="panelFilterRekap" style="display:none;"', false);
        $resEkskul->assertSee('id="btnBukaPanelFilter"', false);
        $resEkskul->assertSee('id="ekMobileSummary"', false);
        $resEkskul->assertSee('id="modalDetailEkskul"', false);
        $resEkskul->assertDontSee('donut-svg');
        $resEkskul->assertDontSee('id="mobileBottomNav"', false);
    }
}
