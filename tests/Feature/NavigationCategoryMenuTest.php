<?php

namespace Tests\Feature;

use App\Models\User;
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

    public function test_yayasan_melihat_5_kategori_di_sidebar_5_ikon_beranda_dan_5_tab_mobile_opsi_a(): void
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

        // 2. Beranda memuat blok 5 kartu ikon (khusus mobile via CSS) sebagai link langsung ke halaman kategori tanpa page-header
        $response->assertSee('id="berandaCategoryMenu"', false);
        $response->assertSee('data-cat-count="5"', false);
        $response->assertSee('data-beranda-cat="utama"', false);
        $response->assertSee('data-beranda-cat="sekolah"', false);
        $response->assertSee('data-beranda-cat="pondok"', false);
        $response->assertSee('data-beranda-cat="presensi"', false);
        $response->assertSee('data-beranda-cat="pengaturan"', false);
        $response->assertSee(route('menu.category', ['kategori' => 'sekolah']), false);
        $response->assertSee(route('menu.category', ['kategori' => 'pondok']), false);
        $response->assertSee(route('menu.category', ['kategori' => 'presensi']), false);
        $response->assertSee(route('menu.category', ['kategori' => 'pengaturan']), false);
        $response->assertDontSee('page-header');

        // 3. Mobile Bottom Navigation Bar (Floating Curved Notch Dock — Beranda di Tengah, tab 5 = Pengaturan)
        $response->assertSee('id="mobileBottomNav"', false);
        $response->assertSee('class="mbn-dock"', false);
        $response->assertSee('class="mbn-dock-notch"', false);
        $response->assertSee('class="mbn-center-slot"', false);
        $response->assertSee('class="mbn-center-fab"', false);
        $response->assertSeeInOrder([
            'data-mbn-key="sekolah"',
            'data-mbn-key="pondok"',
            'data-mbn-key="beranda"',
            'data-mbn-key="presensi"',
            'data-mbn-key="pengaturan"',
        ], false);
        $response->assertSee('mobile-topbar-brand');

        // 4. Bottom sheet/modal kategori lama sudah diganti halaman kategori penuh
        $response->assertDontSee('id="navCategoryOverlay"', false);
        $response->assertDontSee('id="navCategorySheet"', false);
        $response->assertDontSee('room-switcher-wrap');
    }

    public function test_halaman_kategori_mobile_menampilkan_header_minimalis_pencarian_grid_4_kolom_pastel_dan_lintas_kategori(): void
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
        // Bottom bar tetap tampil & tab Sekolah aktif
        $resSekolah->assertSee('id="mobileBottomNav"', false);
        $resSekolah->assertSeeInOrder([
            'href="' . route('menu.category', ['kategori' => 'sekolah']) . '"',
            'class="mbn-item is-active"',
            'data-mbn-key="sekolah"',
        ], false);
        // Room switcher hanya di halaman Pengaturan
        $resSekolah->assertDontSee('id="mobileRoomSwitcher"', false);

        // 2. Halaman kategori Pengaturan (memuat switcher ruang lembaga + Kesiswaan + Pengaturan & Sistem)
        $resPengaturan = $this->actingAs($yayasan)->get(route('menu.category', ['kategori' => 'pengaturan']));
        $resPengaturan->assertStatus(200);
        $resPengaturan->assertSee('data-category-page="pengaturan"', false);
        $resPengaturan->assertSee('Pengaturan &amp; Sistem', false);
        $resPengaturan->assertSee('id="mobileRoomSwitcher"', false);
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
        $resAlias->assertSee('id="mobileRoomSwitcher"', false);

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

        // Kategori utama (Kesiswaan: Data Warga & Pendaftaran) tetap muncul di sidebar, Beranda, dan tab Pengaturan
        $response->assertSee('data-category-key="utama"', false);
        $response->assertSee('data-beranda-cat="utama"', false);
        $response->assertSee('data-mbn-key="beranda"', false);
        $response->assertSee('data-mbn-key="pengaturan"', false);
        $response->assertSee('SMP Al-Muttaqin');

        // Di halaman kategori /menu/pengaturan pun Admin SMP single-lembaga tidak melihat room switcher
        $resPengaturan = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('menu.category', ['kategori' => 'pengaturan']));
        $resPengaturan->assertStatus(200);
        $resPengaturan->assertDontSee('id="mobileRoomSwitcher"', false);
        $resPengaturan->assertDontSee('Pengaturan Pondok');
    }

    public function test_akun_tanpa_hak_akses_pondok_otomatis_menyembunyikan_kategori_pondok_di_sidebar_beranda_dan_bottom_bar(): void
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

        // Kategori Pondok otomatis tersembunyi di Sidebar, 5 Ikon Beranda, dan Bottom Nav Mobile
        $response->assertDontSee('data-category-key="pondok"', false);
        $response->assertDontSee('data-beranda-cat="pondok"', false);
        $response->assertDontSee('data-mbn-key="pondok"', false);
        $response->assertDontSee('navGroupPondok');
        $response->assertDontSee('navGroupPerizinan');
        $response->assertDontSee('navGroupPelanggaran');

        // 4 kategori tersisa tampil simetris (data-cat-count="4") + Beranda tetap di tengah bottom bar (Kesiswaan, Sekolah | Beranda | Rekap, Pengaturan)
        $response->assertSee('data-cat-count="4"', false);
        $response->assertSee('data-beranda-cat="utama"', false);
        $response->assertSee('data-beranda-cat="sekolah"', false);
        $response->assertSee('data-beranda-cat="presensi"', false);
        $response->assertSee('data-beranda-cat="pengaturan"', false);
        $response->assertSeeInOrder([
            'data-mbn-key="utama"',
            'data-mbn-key="sekolah"',
            'data-mbn-key="beranda"',
            'data-mbn-key="presensi"',
            'data-mbn-key="pengaturan"',
        ], false);

        // Mengakses langsung /menu/pondok tanpa hak akses dialihkan ke Beranda
        $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('menu.category', ['kategori' => 'pondok']))
            ->assertRedirect(route('beranda'));
    }

    public function test_admin_pondok_melihat_kategori_pondok_dan_pengaturan_pondok(): void
    {
        $adminPondok = User::where('email', 'admin.pondok@almuttaqin.id')->firstOrFail();

        $response = $this->actingAs($adminPondok)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('beranda'));

        $response->assertStatus(200);

        $response->assertSee('data-category-key="pondok"', false);
        $response->assertSee('data-beranda-cat="pondok"', false);
        $response->assertSee('data-mbn-key="pondok"', false);
        $response->assertSee('navGroupPerizinan');
        $response->assertSee('navGroupPengaturanPondok');
        $response->assertDontSee('id="mobileRoomSwitcher"', false);
    }

    public function test_guru_rangkap_multi_lembaga_dapat_melihat_pindah_lembaga_di_halaman_pengaturan(): void
    {
        $guru = User::where('email', 'guru.pondok.smp@almuttaqin.id')->firstOrFail();

        $response = $this->actingAs($guru)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('menu.category', ['kategori' => 'pengaturan']));

        $response->assertStatus(200);
        $response->assertSee('id="mobileRoomSwitcher"', false);
        $response->assertSee(route('switch-lembaga', ['kode' => 'smp']));
        $response->assertSee(route('switch-lembaga', ['kode' => 'pondok']));
    }

    public function test_status_aktif_tab_mobile_dan_sidebar_mengikuti_halaman_yang_dibuka(): void
    {
        $yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();

        // 1. Halaman Input NFC -> kategori Presensi/Rekap aktif di tab mobile & navGroupRfid terbuka
        $nfcRes = $this->actingAs($yayasan)->get(route('nfc.index'));
        $nfcRes->assertStatus(200);
        $nfcRes->assertSee('class="nav-group open" id="navGroupRfid"', false);
        $nfcRes->assertSeeInOrder([
            'href="' . route('menu.category', ['kategori' => 'presensi']) . '"',
            'class="mbn-item is-active"',
            'data-mbn-key="presensi"',
        ], false);

        // 2. Halaman Sekolah Jurnal -> navGroupSekolah terbuka & tab Sekolah aktif
        $sekolahRes = $this->actingAs($yayasan)->get(route('sekolah.jurnal'));
        $sekolahRes->assertStatus(200);
        $sekolahRes->assertSee('class="nav-group open" id="navGroupSekolah"', false);
        $sekolahRes->assertSeeInOrder([
            'href="' . route('menu.category', ['kategori' => 'sekolah']) . '"',
            'class="mbn-item is-active"',
            'data-mbn-key="sekolah"',
        ], false);

        // 3. Halaman Siswa -> navGroupDataWarga terbuka & tab Pengaturan aktif
        $siswaRes = $this->actingAs($yayasan)->get(route('siswa'));
        $siswaRes->assertStatus(200);
        $siswaRes->assertSee('class="nav-group open" id="navGroupDataWarga"', false);
        $siswaRes->assertSeeInOrder([
            'href="' . route('menu.category', ['kategori' => 'pengaturan']) . '"',
            'class="mbn-item is-active"',
            'data-mbn-key="pengaturan"',
        ], false);

        // 4. Halaman Guru Sekolah -> navGroupPengaturan terbuka & submenu Guru Sekolah aktif
        $guruSekolahRes = $this->actingAs($yayasan)->get(route('guru-sekolah.index'));
        $guruSekolahRes->assertStatus(200);
        $guruSekolahRes->assertSee('class="nav-group open" id="navGroupPengaturan"', false);
        $guruSekolahRes->assertSee('subnav-item active', false);

        // 5. Halaman Pengaturan Sesi & Monitor Live RFID -> memakai layout utama (sidebar 5 kategori + floating dock mobile)
        foreach ([route('pengaturan.sesi'), route('dashboard-presensi')] as $rfidUrl) {
            $rfidRes = $this->actingAs($yayasan)->get($rfidUrl);
            $rfidRes->assertStatus(200);
            $rfidRes->assertSee('class="nav-group open" id="navGroupRfid"', false);
            $rfidRes->assertSee('data-category-key="presensi"', false);
            $rfidRes->assertSee('id="mobileBottomNav"', false);
            $rfidRes->assertSee('class="mbn-dock-notch"', false);
            $rfidRes->assertSee('class="mbn-center-fab"', false);
        }
    }
}
