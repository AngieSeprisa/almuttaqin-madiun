<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BannerHeaderTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);
        $this->admin = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();
    }

    public function test_beranda_keeps_original_header_and_does_not_have_restructured_page_header(): void
    {
        $response = $this->actingAs($this->admin)->get(route('beranda'));
        $response->assertStatus(200);

        // Top navbar is active on Beranda (matching Image 2)
        $response->assertSee('topbarSearchInput', false);
        $response->assertSee('topbar-avatar-circle', false);

        // Beranda does not have the nested Page Header structure in main content
        $response->assertDontSee('page-header');
        $response->assertDontSee('page-header-breadcrumbs');
    }

    public function test_page_header_structure_on_siswa_with_action_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('siswa'));
        $response->assertStatus(200);

        // Top navbar is active
        $response->assertSee('topbarSearchInput', false);

        // Page header container exists (no floating card)
        $response->assertSee('page-header', false);
        $response->assertSee('page-header-breadcrumbs text-sm text-gray-500', false);

        // Breadcrumb: Siswa > Daftar
        $response->assertSee('Siswa', false);
        $response->assertSee('Daftar', false);
        $response->assertSee('page-breadcrumb-separator', false);

        // Bold title
        $response->assertSee('page-header-title text-2xl font-bold text-gray-900', false);

        // Tambah Siswa button is removed per requirements
        $response->assertDontSee('Tambah Siswa', false);
    }

    public function test_page_header_structure_on_pendaftaran(): void
    {
        $response = $this->actingAs($this->admin)->get(route('pendaftaran.index'));
        $response->assertStatus(200);

        $response->assertSee('page-header', false);
        $response->assertSee('Pendaftaran', false);
        $response->assertSee('Daftar', false);
        $response->assertSee('page-header-actions', false);
        $response->assertSee('Formulir Pendaftaran Baru', false);
    }

    public function test_page_header_structure_on_pengguna(): void
    {
        $response = $this->actingAs($this->admin)->get(route('pengguna.index'));
        $response->assertStatus(200);

        $response->assertSee('page-header', false);
        $response->assertSee('Pengguna', false);
        $response->assertSee('Hak Akses', false);
        $response->assertSee('page-header-actions', false);
        $response->assertSee('Tambah Pengguna', false);
    }

    public function test_page_header_structure_on_sekolah_jurnal(): void
    {
        $response = $this->actingAs($this->admin)->get(route('sekolah.jurnal'));
        $response->assertStatus(200);

        $response->assertSee('page-header', false);
        $response->assertSee('Sekolah', false);
        $response->assertSee('Jurnal', false);
        $response->assertSee('page-header-actions', false);
        $response->assertSee('Rekap Jurnal', false);
    }

    public function test_page_header_structure_on_profile(): void
    {
        $response = $this->actingAs($this->admin)->get(route('profile'));
        $response->assertStatus(200);

        $response->assertSee('page-header', false);
        $response->assertSee('Akun', false);
        $response->assertSee('Profil Pengguna', false);
        $response->assertSee('page-header-actions', false);
        $response->assertSee('Keamanan &amp; Password', false);
    }

    public function test_page_header_structure_on_presensi_and_settings(): void
    {
        $response = $this->actingAs($this->admin)->get(route('presensi.index'));
        $response->assertStatus(200);
        $response->assertSee('page-header', false);
        $response->assertSee('Presensi Guru', false);

        $response2 = $this->actingAs($this->admin)->get(route('guru-sekolah.index'));
        $response2->assertStatus(200);
        $response2->assertSee('page-header', false);
        $response2->assertSee('Pengaturan Sekolah', false);
        $response2->assertSee('Guru Sekolah', false);

        $response3 = $this->actingAs($this->admin)->get(route('plotting-kelas.index'));
        $response3->assertStatus(200);
        $response3->assertSee('page-header', false);
        $response3->assertSee('Pengaturan Sekolah', false);
        $response3->assertSee('Plotting Kelas', false);
    }

    public function test_page_header_component_direct_rendering(): void
    {
        $view = $this->blade(
            '<x-page-header title="Judul Khusus" :breadcrumbs="[
                [\'label\' => \'Modul Utama\', \'url\' => \'/utama\'],
                [\'label\' => \'Sub Halaman\']
            ]">
                <x-slot:actions>
                    <button class="btn btn-primary">Aksi Tombol</button>
                </x-slot:actions>
            </x-page-header>'
        );

        $view->assertSee('Judul Khusus');
        $view->assertSee('Modul Utama');
        $view->assertSee('/utama');
        $view->assertSee('Sub Halaman');
        $view->assertSee('Aksi Tombol');
        $view->assertSee('page-header-breadcrumbs text-sm text-gray-500');
        $view->assertSee('page-header-title text-2xl font-bold text-gray-900');
    }

    public function test_unified_design_tokens_and_print_safety_exist_in_stylesheet(): void
    {
        $css = file_get_contents(public_path('css/style.css'));

        $this->assertIsString($css);
        $this->assertStringContainsString('--ui-navy-header: #0F2C59;', $css);
        $this->assertStringContainsString('.ui-tabs-center', $css);
        $this->assertStringContainsString('.ui-pill-tabs', $css);
        $this->assertStringContainsString('.fi-ta-footer.fi-ta-footer-3col', $css);
        $this->assertStringContainsString('@media print', $css);
    }

    public function test_ujian_pages_render_specific_breadcrumbs_and_centered_pill_tabs(): void
    {
        $response = $this->actingAs($this->admin)->get(route('ujian.soal'));
        $response->assertStatus(200);
        $response->assertSee('page-header', false);
        $response->assertSee('Ujian', false);
        $response->assertSee('Soal Ujian', false);
        $response->assertSee('ui-tabs-center', false);
        $response->assertSee('ujian-tabs-bar', false);

        $pengaturan = $this->actingAs($this->admin)->get(route('ujian.pengaturan'));
        $pengaturan->assertStatus(200);
        $pengaturan->assertSee('Pengaturan', false);
        $pengaturan->assertSee('ui-tabs-center', false);
    }

    public function test_lembaga_switcher_is_centered_pill_on_erapor_plotting_and_jadwal(): void
    {
        foreach ([
            route('erapor.index'),
            route('plotting-kelas.index'),
            route('plotting-mapel.index'),
            route('jadwal-pelajaran.index'),
        ] as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertStatus(200);
            $response->assertSee('ui-tabs-center', false);
            $response->assertSee('ui-pill-tabs', false);
        }
    }

    public function test_performance_anti_fouc_and_lightweight_glass_optimizations_are_active(): void
    {
        $css = file_get_contents(public_path('css/style.css'));
        $js = file_get_contents(public_path('js/app.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);

        // Tidak lagi memblokir render via @import Google Fonts maupun blur 26px berat di topbar
        $this->assertStringNotContainsString("@import url('https://fonts.googleapis.com", $css);
        $this->assertStringNotContainsString('backdrop-filter: blur(26px)', $css);
        $this->assertStringContainsString('backdrop-filter: blur(6px);', $css);
        $this->assertStringContainsString('html.fi-booting', $css);
        $this->assertStringContainsString('html.sidebar-collapsed', $css);

        // Guard lazy mobile cards, lazy select options, & pelepasan fi-booting di app.js
        $this->assertStringContainsString('function isMobileCardViewport()', $js);
        $this->assertStringContainsString('openFiSelectWraps', $js);
        $this->assertStringContainsString("classList.remove('fi-booting')", $js);

        // Thumbnail logo UI ringan tersedia (< 40 KB) sementara logo asli resolusi cetak tetap utuh
        $this->assertFileExists(public_path('images/ui/logo.png'));
        $this->assertLessThan(40000, filesize(public_path('images/ui/logo.png')));
        $this->assertFileExists(public_path('images/logo.png'));

        // Halaman utama memuat non-blocking fonts, early boot script, defer app.js, dan thumbnail logo UI
        foreach ([route('siswa'), route('pondok.jurnal.index')] as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertStatus(200);
            $response->assertSee('rel="preconnect" href="https://fonts.googleapis.com"', false);
            $response->assertSee('media="print" onload="this.media=\'all\'"', false);
            $response->assertSee('no-sidebar-transition', false);
            $response->assertSee('fi-booting', false);
            $response->assertSee('defer src=', false);
            $response->assertSee('images/ui/logo', false);
        }
    }

    public function test_erapor_sia_columns_live_save_engine_and_lightweight_modals(): void
    {
        $css = file_get_contents(public_path('css/style.css'));
        $js = file_get_contents(public_path('js/app.js'));

        // Modal tidak lagi memakai backdrop-filter: blur(5px) & memakai content-visibility: hidden saat tertutup
        $this->assertStringNotContainsString('backdrop-filter: blur(5px);', $css);
        $this->assertStringContainsString('content-visibility: hidden;', $css);

        // Engine live-save mendukung mode in-place, partial target swap, penguncian minHeight, dan hapus banner duplikat
        $this->assertStringContainsString("opts.liveMode === 'in-place'", $js);
        $this->assertStringContainsString('opts.liveTarget', $js);
        $this->assertStringContainsString('stripDuplicateFlashBanners', $js);
        $this->assertStringContainsString('currentMain.style.minHeight =', $js);

        // Halaman Kelengkapan Wali Kelas memiliki CSS kolom angka .er-col-num / .er-num-input
        $waliRes = $this->actingAs($this->admin)->get(route('erapor.wali-kelas.index'));
        $waliRes->assertStatus(200);
        $waliRes->assertSee('.er-col-num', false);
        $waliRes->assertSee('.er-num-input', false);
    }
}

