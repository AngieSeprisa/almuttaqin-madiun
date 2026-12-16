<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\Kamar;
use App\Models\Lembaga;
use App\Models\MasterDevice;
use App\Models\MasterKelasPengajian;
use App\Models\MasterSesi;
use App\Models\Pelanggaran;
use App\Models\Pendaftaran;
use App\Models\PerizinanHaid;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PondokJurnalMengaji;
use App\Models\PondokMateri;
use App\Models\PondokTargetPengajian;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PondokRusunLocationSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected Lembaga $yayasan;
    protected Lembaga $pondok;
    protected Lembaga $smp;
    protected Lembaga $sma;
    protected Lembaga $sdit;

    protected User $yayasanUser;
    protected User $pengurusPondok;
    protected User $pengurusRusun;
    protected User $guruPondokSmp;
    protected User $guruRusunSma;
    protected User $adminSmp;

    protected Siswa $siswaSmp;
    protected Siswa $siswaReguler;
    protected Siswa $siswaSma;
    protected Siswa $siswaSdit;

    protected Kamar $kamarPondok;
    protected Kamar $kamarRusun;
    protected MasterKelasPengajian $kelasPondok;
    protected MasterKelasPengajian $kelasRusun;
    protected PondokMateri $materiBersama;
    protected PondokTargetPengajian $targetPondok;
    protected PondokTargetPengajian $targetRusun;
    protected PondokJurnalMengaji $jurnalPondok;
    protected PondokJurnalMengaji $jurnalRusun;
    protected MasterDevice $devicePondok;
    protected MasterDevice $deviceRusun;
    protected MasterSesi $sesiPondok;
    protected MasterSesi $sesiRusun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->yayasan = Lembaga::create([
            'kode' => 'yayasan', 'nama' => 'Yayasan Pondok Pesantren Muttaqin', 'singkatan' => 'Yayasan',
            'kategori' => 'yayasan', 'is_active' => true, 'urutan' => 1,
        ]);
        $this->pondok = Lembaga::create([
            'kode' => 'pondok', 'nama' => 'Pondok Pesantren Al Muttaqin', 'singkatan' => 'Pondok',
            'kategori' => 'pesantren', 'is_active' => true, 'urutan' => 2,
        ]);
        $this->smp = Lembaga::create([
            'kode' => 'smp', 'nama' => 'SMP Al Muttaqin', 'singkatan' => 'SMP',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 3,
        ]);
        $this->sma = Lembaga::create([
            'kode' => 'sma', 'nama' => 'SMA Al Muttaqin', 'singkatan' => 'SMA',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 4,
        ]);
        $this->sdit = Lembaga::create([
            'kode' => 'sdit', 'nama' => 'SD IT Al Muttaqin', 'singkatan' => 'SD IT',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 5,
        ]);

        $pwd = Hash::make('password');

        $this->yayasanUser = User::create([
            'name' => 'Ketua Yayasan', 'email' => 'yayasan@test.local', 'password' => $pwd,
            'role' => 'yayasan', 'primary_lembaga_id' => $this->yayasan->id, 'is_active' => true,
        ]);
        $this->yayasanUser->lembagas()->sync([$this->yayasan->id, $this->pondok->id, $this->smp->id, $this->sma->id, $this->sdit->id]);

        $this->pengurusPondok = User::create([
            'name' => 'Pengurus Pondok Utama', 'email' => 'pengurus.pondok@test.local', 'password' => $pwd,
            'role' => 'admin_lembaga', 'jabatan' => 'Pengasuhan Pondok',
            'primary_lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok', 'is_active' => true,
        ]);
        $this->pengurusPondok->lembagas()->sync([$this->pondok->id]);
        $this->grantAllPermissions($this->pengurusPondok);

        $this->pengurusRusun = User::create([
            'name' => 'Pengurus Rusun Santri', 'email' => 'pengurus.rusun@test.local', 'password' => $pwd,
            'role' => 'admin_lembaga', 'jabatan' => 'Pengasuhan Rusun',
            'primary_lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'rusun', 'is_active' => true,
        ]);
        $this->pengurusRusun->lembagas()->sync([$this->pondok->id]);
        $this->grantAllPermissions($this->pengurusRusun);

        $this->adminSmp = User::create([
            'name' => 'Admin SMP Formal', 'email' => 'admin.smp@test.local', 'password' => $pwd,
            'role' => 'admin_lembaga', 'primary_lembaga_id' => $this->smp->id, 'is_active' => true,
        ]);
        $this->adminSmp->lembagas()->sync([$this->smp->id]);
        $this->grantAllPermissions($this->adminSmp);

        // Kelas Pengajian per lokasi
        $this->kelasPondok = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_SMP_PONDOK', 'nama_kelas' => 'Kelas Cepatan SMP',
            'jenjang' => 'smp', 'lokasi_pondok' => 'pondok',
        ]);
        $this->kelasRusun = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_SMA_RUSUN', 'nama_kelas' => 'Kelas Cepatan SMA Rusun',
            'jenjang' => 'sma', 'lokasi_pondok' => 'rusun',
        ]);

        // Guru Pondok per lokasi
        $this->guruPondokSmp = User::create([
            'name' => 'Ustadz Ahmad Pondok', 'email' => 'ustadz.pondok@test.local', 'password' => $pwd,
            'role' => 'guru', 'primary_lembaga_id' => $this->pondok->id,
            'is_guru_pondok' => true, 'lokasi_pondok' => 'pondok',
            'pondok_kelas_ids' => [$this->kelasPondok->id], 'pondok_materi' => 'Al-Qur\'an Cepatan', 'is_active' => true,
        ]);
        $this->guruPondokSmp->lembagas()->sync([$this->pondok->id]);

        $this->guruRusunSma = User::create([
            'name' => 'Ustadz Hasan Rusun', 'email' => 'ustadz.rusun@test.local', 'password' => $pwd,
            'role' => 'guru', 'primary_lembaga_id' => $this->pondok->id,
            'is_guru_pondok' => true, 'lokasi_pondok' => 'rusun',
            'pondok_kelas_ids' => [$this->kelasRusun->id], 'pondok_materi' => 'Al-Qur\'an Cepatan', 'is_active' => true,
        ]);
        $this->guruRusunSma->lembagas()->sync([$this->pondok->id]);

        // Kamar per lokasi
        $this->kamarPondok = Kamar::create([
            'lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok',
            'nama_kamar' => 'Abu Bakar', 'kategori_asrama' => 'Putra', 'urutan' => 1, 'is_active' => true,
        ]);
        $this->kamarRusun = Kamar::create([
            'lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'rusun',
            'nama_kamar' => 'Rusun Lantai 2', 'kategori_asrama' => 'Putra', 'urutan' => 1, 'is_active' => true,
        ]);

        // Santri per jenjang (SMP & Reguler -> Pondok, SMA -> Rusun, SD IT -> non-boarding)
        $this->siswaSmp = Siswa::create([
            'nama_lengkap' => 'Santri SMP Pondok', 'jenjang' => 'SMP', 'kelas' => '7A',
            'kamar' => 'Abu Bakar', 'kelas_pengajian_id' => $this->kelasPondok->id,
            'jenis_kelamin' => 'Perempuan', 'status' => 'aktif', 'rfid_uid' => '11110001',
        ]);
        $this->siswaReguler = Siswa::create([
            'nama_lengkap' => 'Santri Reguler Pondok', 'jenjang' => 'Reguler', 'kelas' => null,
            'kamar' => 'Abu Bakar', 'kelas_pengajian_id' => $this->kelasPondok->id,
            'jenis_kelamin' => 'Laki-laki', 'status' => 'aktif', 'rfid_uid' => '11110002',
        ]);
        $this->siswaSma = Siswa::create([
            'nama_lengkap' => 'Santri SMA Rusun', 'jenjang' => 'SMA', 'kelas' => '10A',
            'kamar' => 'Rusun Lantai 2', 'kelas_pengajian_id' => $this->kelasRusun->id,
            'jenis_kelamin' => 'Perempuan', 'status' => 'aktif', 'rfid_uid' => '22220001',
        ]);
        $this->siswaSdit = Siswa::create([
            'nama_lengkap' => 'Siswa SDIT NonBoarding', 'jenjang' => 'SD IT', 'kelas' => '1A',
            'kamar' => null, 'jenis_kelamin' => 'Laki-laki', 'status' => 'aktif',
        ]);

        // Materi Bersama (Dipakai Pondok & Rusun)
        $this->materiBersama = PondokMateri::create([
            'kode_materi' => 'QUR-SHARED', 'nama_materi' => 'Al-Qur\'an Bersama',
            'kategori' => PondokMateri::KATEGORI_AL_QURAN, 'halaman_awal' => 1, 'halaman_akhir' => 604,
            'jumlah_halaman' => 604, 'is_active' => true,
        ]);

        // Target & Jurnal Mengaji terpisah
        $this->targetPondok = PondokTargetPengajian::create([
            'tanggal' => now()->toDateString(), 'sesi_pengajian' => 'bada_maghrib',
            'kelas_pengajian_id' => $this->kelasPondok->id, 'pondok_materi_id' => $this->materiBersama->id,
            'target_halaman' => 2, 'keterangan' => 'Target Khusus Pondok',
        ]);
        $this->targetRusun = PondokTargetPengajian::create([
            'tanggal' => now()->toDateString(), 'sesi_pengajian' => 'bada_maghrib',
            'kelas_pengajian_id' => $this->kelasRusun->id, 'pondok_materi_id' => $this->materiBersama->id,
            'target_halaman' => 3, 'keterangan' => 'Target Khusus Rusun',
        ]);

        $this->jurnalPondok = PondokJurnalMengaji::create([
            'tanggal' => now()->toDateString(), 'sesi_pengajian' => 'bada_maghrib',
            'kelas_pengajian_id' => $this->kelasPondok->id, 'pondok_materi_id' => $this->materiBersama->id,
            'pengajar_id' => $this->guruPondokSmp->id, 'nama_pengajar' => 'Ustadz Ahmad Pondok',
            'status_ketercapaian' => PondokJurnalMengaji::STATUS_TERCAPAI, 'catatan' => 'Catatan Jurnal Pondok',
        ]);
        $this->jurnalRusun = PondokJurnalMengaji::create([
            'tanggal' => now()->toDateString(), 'sesi_pengajian' => 'bada_maghrib',
            'kelas_pengajian_id' => $this->kelasRusun->id, 'pondok_materi_id' => $this->materiBersama->id,
            'pengajar_id' => $this->guruRusunSma->id, 'nama_pengajar' => 'Ustadz Hasan Rusun',
            'status_ketercapaian' => PondokJurnalMengaji::STATUS_TERCAPAI, 'catatan' => 'Catatan Jurnal Rusun',
        ]);

        // Perizinan & Pelanggaran
        PerizinanSambang::create([
            'siswa_id' => $this->siswaSmp->id, 'nama' => $this->siswaSmp->nama_lengkap, 'kamar' => 'Abu Bakar',
            'tanggal_mulai' => now()->toDateString(), 'tanggal_kembali' => now()->addDay()->toDateString(),
            'keterangan' => 'Sambang Pondok', 'status' => 'sambang',
        ]);
        PerizinanSambang::create([
            'siswa_id' => $this->siswaSma->id, 'nama' => $this->siswaSma->nama_lengkap, 'kamar' => 'Rusun Lantai 2',
            'tanggal_mulai' => now()->toDateString(), 'tanggal_kembali' => now()->addDay()->toDateString(),
            'keterangan' => 'Sambang Rusun', 'status' => 'sambang',
        ]);
        PerizinanSakit::create([
            'siswa_id' => $this->siswaSmp->id, 'nama' => $this->siswaSmp->nama_lengkap, 'kamar' => 'Abu Bakar',
            'sakit' => 'Demam Pondok', 'tanggal_sakit' => now()->toDateString(), 'status' => 'sakit',
        ]);
        PerizinanSakit::create([
            'siswa_id' => $this->siswaSma->id, 'nama' => $this->siswaSma->nama_lengkap, 'kamar' => 'Rusun Lantai 2',
            'sakit' => 'Flu Rusun', 'tanggal_sakit' => now()->toDateString(), 'status' => 'sakit',
        ]);
        PerizinanHaid::create([
            'siswa_id' => $this->siswaSmp->id, 'nama' => $this->siswaSmp->nama_lengkap, 'kamar' => 'Abu Bakar',
            'tanggal_mulai' => now()->toDateString(), 'status' => 'sedang_haid', 'keterangan' => 'Haid Pondok',
        ]);
        PerizinanHaid::create([
            'siswa_id' => $this->siswaSma->id, 'nama' => $this->siswaSma->nama_lengkap, 'kamar' => 'Rusun Lantai 2',
            'tanggal_mulai' => now()->toDateString(), 'status' => 'sedang_haid', 'keterangan' => 'Haid Rusun',
        ]);
        Pelanggaran::create([
            'siswa_id' => $this->siswaSmp->id, 'nama_siswa' => $this->siswaSmp->nama_lengkap,
            'kelas' => '7A', 'pelanggaran' => 'Pelanggaran Pondok', 'created_by' => $this->pengurusPondok->id,
        ]);
        Pelanggaran::create([
            'siswa_id' => $this->siswaSma->id, 'nama_siswa' => $this->siswaSma->nama_lengkap,
            'kelas' => '10A', 'pelanggaran' => 'Pelanggaran Rusun', 'created_by' => $this->pengurusRusun->id,
        ]);

        // Perangkat & Sesi RFID per lokasi
        $this->devicePondok = MasterDevice::create([
            'device_id' => 'esp_masjid_pondok', 'nama_lokasi' => 'Masjid Pondok Utama',
            'kategori_area' => 'pondok', 'lokasi_pondok' => 'pondok', 'status_aktif' => true,
        ]);
        $this->deviceRusun = MasterDevice::create([
            'device_id' => 'esp_mushola_rusun', 'nama_lokasi' => 'Mushola Rusun Santri',
            'kategori_area' => 'pondok', 'lokasi_pondok' => 'rusun', 'status_aktif' => true,
        ]);

        $this->sesiPondok = MasterSesi::create([
            'device_id_target' => 'esp_masjid_pondok', 'kode_sesi' => 'SUBUH_PONDOK', 'nama_sesi' => 'Subuh Pondok',
            'jam_mulai' => '04:00:00', 'jam_selesai' => '05:00:00', 'toleransi_menit' => 15,
            'kategori' => 'sholat', 'lokasi_pondok' => 'pondok', 'target_kategori' => 'semua_santri',
        ]);
        $this->sesiRusun = MasterSesi::create([
            'device_id_target' => 'esp_mushola_rusun', 'kode_sesi' => 'SUBUH_RUSUN', 'nama_sesi' => 'Subuh Rusun',
            'jam_mulai' => '04:05:00', 'jam_selesai' => '05:05:00', 'toleransi_menit' => 15,
            'kategori' => 'sholat', 'lokasi_pondok' => 'rusun', 'target_kategori' => 'semua_santri',
        ]);
    }

    protected function grantAllPermissions(User $user): void
    {
        foreach (array_keys(UserController::systemMenus()) as $menuCode) {
            UserPermission::updateOrCreate(
                ['user_id' => $user->id, 'menu_code' => $menuCode],
                ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => true]
            );
        }
        $user->unsetRelation('permissions');
    }

    public function test_navigasi_kontekstual_menyembunyikan_menu_sekolah_di_pondok_dan_menu_pondok_di_formal(): void
    {
        // 1. Pengurus Pondok di room 'pondok': menu kepesantrenan tampil, menu sekolah (e-Rapor/Ujian/Pengaturan Sekolah) tersembunyi
        $resPondok = $this->actingAs($this->pengurusPondok)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('beranda'));
        $resPondok->assertStatus(200);
        $resPondok->assertSee('data-category-key="pondok"', false);
        $resPondok->assertSee('navGroupPengaturanPondok');
        $resPondok->assertDontSee('data-category-key="sekolah"', false);
        $resPondok->assertDontSee('navGroupErapor');
        $resPondok->assertDontSee('navGroupUjian');
        $resPondok->assertDontSee('navGroupPengaturan"');
        $resPondok->assertSee('Pondok (SMP &amp; Reguler)', false);
        $resPondok->assertDontSee('id="sidebarLokasiSwitcher"', false);

        // 2. Pengurus Rusun di room 'pondok': topbar tampil "Rusun Santri", menu sekolah tersembunyi
        $resRusun = $this->actingAs($this->pengurusRusun)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('beranda'));
        $resRusun->assertStatus(200);
        $resRusun->assertSee('<span class="mobile-topbar-title">Rusun Santri</span>', false);
        $resRusun->assertSee('RUSUN SANTRI AL MUTTAQIN');
        $resRusun->assertDontSee('data-category-key="sekolah"', false);
        $resRusun->assertDontSee('navGroupErapor');

        // 3. Admin SMP di room 'smp': menu sekolah tampil, menu pondok (Pengajian/Perizinan/Pengaturan Pondok) tersembunyi
        $resSmp = $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('beranda'));
        $resSmp->assertStatus(200);
        $resSmp->assertSee('data-category-key="sekolah"', false);
        $resSmp->assertSee('navGroupErapor');
        $resSmp->assertDontSee('data-category-key="pondok"', false);
        $resSmp->assertDontSee('navGroupPondok');
        $resSmp->assertDontSee('navGroupPerizinan');
        $resSmp->assertDontSee('navGroupPengaturanPondok');
        // Pelanggaran tetap terlihat rapi di bawah Utama & Kesiswaan pada sekolah formal
        $resSmp->assertSee('navGroupPelanggaran');

        // 4. Pengurus Pondok & Rusun dilarang berpindah ke lokasi sebelah (HTTP 403)
        $this->actingAs($this->pengurusPondok)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('switch-lokasi-pondok', ['lokasi' => 'rusun']))
            ->assertStatus(403);

        $this->actingAs($this->pengurusRusun)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('switch-lokasi-pondok', ['lokasi' => 'pondok']))
            ->assertStatus(403);
    }

    public function test_isolasi_penuh_tampilan_pondok_vs_rusun_di_seluruh_modul_operasional_dan_materi_bersama(): void
    {
        // --- A. PENGURUS PONDOK (HANYA SMP & REGULER) ---
        $this->actingAs($this->pengurusPondok)->withSession(['active_lembaga' => 'pondok']);

        // Beranda: total santri = 2 (SMP + Reguler), bukan 4
        $berandaP = $this->get(route('beranda'));
        $berandaP->assertStatus(200);
        $this->assertSame(2, $berandaP->viewData('statistik')['total_siswa']);

        // Data Siswa
        $siswaP = $this->get(route('siswa'));
        $siswaP->assertStatus(200);
        $siswaP->assertSee('Santri SMP Pondok');
        $siswaP->assertSee('Santri Reguler Pondok');
        $siswaP->assertDontSee('Santri SMA Rusun');
        $siswaP->assertDontSee('Siswa SDIT NonBoarding');

        // Plotting Kamar
        $kamarP = $this->get(route('plotting-kamar.index'));
        $kamarP->assertStatus(200);
        $kamarP->assertSee('Kamar Abu Bakar');
        $kamarP->assertDontSee('Rusun Lantai 2');
        $kamarP->assertDontSee('Santri SMA Rusun');
        $kamarP->assertDontSee('Siswa SDIT NonBoarding');

        // Plotting Kelas Pengajian
        $pengajianP = $this->get(route('plotting-pengajian.index'));
        $pengajianP->assertStatus(200);
        $pengajianP->assertSee('Kelas Cepatan SMP');
        $pengajianP->assertDontSee('Kelas Cepatan SMA Rusun');
        $pengajianP->assertDontSee('Santri SMA Rusun');

        // Guru Pondok
        $guruP = $this->get(route('guru-pondok.index'));
        $guruP->assertStatus(200);
        $guruP->assertSee('Ustadz Ahmad Pondok');
        $guruP->assertDontSee('Ustadz Hasan Rusun');

        // Daftar Materi (DIPAKAI BERSAMA)
        $materiP = $this->get(route('pondok.materi.index'));
        $materiP->assertStatus(200);
        $materiP->assertSee("Al-Qur'an Bersama");

        // Target & Jurnal Mengaji
        $targetP = $this->get(route('pondok.target.index'));
        $targetP->assertStatus(200);
        $targetP->assertSee('Target Khusus Pondok');
        $targetP->assertDontSee('Target Khusus Rusun');

        $jurnalP = $this->get(route('pondok.jurnal.index'));
        $jurnalP->assertStatus(200);
        $jurnalP->assertSee('Catatan Jurnal Pondok');
        $jurnalP->assertDontSee('Catatan Jurnal Rusun');

        // Capaian Materi
        $capaianP = $this->get(route('pondok.capaian.index'));
        $capaianP->assertStatus(200);
        $capaianP->assertSee('Santri SMP Pondok');
        $capaianP->assertDontSee('Santri SMA Rusun');

        // Perizinan & Pelanggaran
        $this->get(route('perizinan.sambang'))->assertSee('Sambang Pondok')->assertDontSee('Sambang Rusun');
        $this->get(route('perizinan.sakit'))->assertSee('Demam Pondok')->assertDontSee('Flu Rusun');
        $this->get(route('perizinan.haid'))->assertSee('Santri SMP Pondok')->assertDontSee('Santri SMA Rusun');
        $this->get(route('pelanggaran.rekap'))->assertSee('Pelanggaran Pondok')->assertDontSee('Pelanggaran Rusun');

        // Rekap Sholat & Analisis Ketertiban
        $sholatP = $this->get(route('rekap.sholat.index'));
        $sholatP->assertStatus(200);
        $sholatP->assertSee('Santri SMP Pondok');
        $sholatP->assertSee('Santri Reguler Pondok');
        $sholatP->assertDontSee('Santri SMA Rusun');
        $sholatP->assertDontSee('Siswa SDIT NonBoarding');

        $analisisP = $this->get(route('analisis.ketertiban.index'));
        $analisisP->assertStatus(200);
        $tabKeysP = collect($analisisP->viewData('tabs'))->pluck('key')->all();
        $this->assertContains('reguler', $tabKeysP);
        $this->assertContains('smp', $tabKeysP);
        $this->assertNotContains('sma', $tabKeysP);
        $this->assertNotContains('sdit', $tabKeysP);

        // Pengaturan Sesi & Perangkat RFID
        $sesiP = $this->get(route('pengaturan.sesi'));
        $sesiP->assertStatus(200);
        $sesiP->assertSee('Subuh Pondok');
        $sesiP->assertDontSee('Subuh Rusun');
        $sesiP->assertSee('Masjid Pondok Utama');
        $sesiP->assertDontSee('Mushola Rusun Santri');

        // Quick Search
        $searchP = $this->getJson(route('quick-search', ['q' => 'Santri']));
        $searchP->assertStatus(200);
        $searchP->assertSee('Santri SMP Pondok');
        $searchP->assertDontSee('Santri SMA Rusun');

        // --- B. PENGURUS RUSUN SANTRI (HANYA SMA) ---
        $this->actingAs($this->pengurusRusun)->withSession(['active_lembaga' => 'pondok']);

        $berandaR = $this->get(route('beranda'));
        $berandaR->assertStatus(200);
        $this->assertSame(1, $berandaR->viewData('statistik')['total_siswa']);

        $siswaR = $this->get(route('siswa'));
        $siswaR->assertStatus(200);
        $siswaR->assertSee('Santri SMA Rusun');
        $siswaR->assertDontSee('Santri SMP Pondok');
        $siswaR->assertDontSee('Santri Reguler Pondok');
        $siswaR->assertDontSee('Siswa SDIT NonBoarding');

        $kamarR = $this->get(route('plotting-kamar.index'));
        $kamarR->assertStatus(200);
        $kamarR->assertSee('Rusun Lantai 2');
        $kamarR->assertDontSee('Kamar Abu Bakar');
        $kamarR->assertDontSee('Santri SMP Pondok');

        // Daftar Materi tetap bisa dilihat bersama di Rusun
        $this->get(route('pondok.materi.index'))->assertStatus(200)->assertSee("Al-Qur'an Bersama");

        // Target, Jurnal, Guru, Perizinan, Pelanggaran, Sesi RFID Rusun
        $this->get(route('pondok.target.index'))->assertSee('Target Khusus Rusun')->assertDontSee('Target Khusus Pondok');
        $this->get(route('pondok.jurnal.index'))->assertSee('Catatan Jurnal Rusun')->assertDontSee('Catatan Jurnal Pondok');
        $this->get(route('guru-pondok.index'))->assertSee('Ustadz Hasan Rusun')->assertDontSee('Ustadz Ahmad Pondok');
        $this->get(route('perizinan.sambang'))->assertSee('Sambang Rusun')->assertDontSee('Sambang Pondok');
        $this->get(route('perizinan.sakit'))->assertSee('Flu Rusun')->assertDontSee('Demam Pondok');
        $this->get(route('perizinan.haid'))->assertSee('Santri SMA Rusun')->assertDontSee('Santri SMP Pondok');
        $this->get(route('pelanggaran.rekap'))->assertSee('Pelanggaran Rusun')->assertDontSee('Pelanggaran Pondok');
        $this->get(route('pengaturan.sesi'))->assertSee('Subuh Rusun')->assertDontSee('Subuh Pondok')->assertSee('Mushola Rusun Santri')->assertDontSee('Masjid Pondok Utama');

        $analisisR = $this->get(route('analisis.ketertiban.index'));
        $analisisR->assertStatus(200);
        $tabKeysR = collect($analisisR->viewData('tabs'))->pluck('key')->all();
        $this->assertSame(['sma'], $tabKeysR);

        // Quick Search Rusun
        $searchR = $this->getJson(route('quick-search', ['q' => 'Santri']));
        $searchR->assertStatus(200);
        $searchR->assertSee('Santri SMA Rusun');
        $searchR->assertDontSee('Santri SMP Pondok');
    }

    public function test_proteksi_403_lintas_lokasi_dan_kamar_nama_sama_antar_lokasi(): void
    {
        // 1. Pengurus Pondok dilarang mengutak-atik data Rusun (HTTP 403)
        $this->actingAs($this->pengurusPondok)->withSession(['active_lembaga' => 'pondok']);

        $this->delete(route('plotting-kamar.destroy-kamar', $this->kamarRusun))->assertStatus(403);
        $this->post(route('plotting-kamar.mutasi'), ['siswa_id' => [$this->siswaSma->id], 'kamar' => 'Abu Bakar'])->assertStatus(403);
        $this->post(route('plotting-pengajian.mutasi'), ['siswa_id' => [$this->siswaSma->id], 'kelas_pengajian_id' => $this->kelasPondok->id])->assertStatus(403);
        $this->delete(route('pondok.target.destroy', $this->targetRusun))->assertStatus(403);
        $this->delete(route('pondok.jurnal.destroy', $this->jurnalRusun))->assertStatus(403);
        $this->delete(route('guru-pondok.destroy', $this->guruRusunSma))->assertStatus(403);
        $this->get(route('analisis.ketertiban.detail', $this->siswaSma))->assertStatus(403);
        $this->delete(route('pengaturan.sesi.destroy', $this->sesiRusun->id))->assertStatus(403);
        $this->delete(route('pengaturan.sesi.device.destroy', $this->deviceRusun->id))->assertStatus(403);
        $this->post(route('nfc.unpair'), ['tipe' => 'siswa', 'siswa_id' => $this->siswaSma->id])->assertStatus(403);
        $this->postJson(route('rekap.pondok.update-status'), [
            'siswa_id' => $this->siswaSma->id,
            'tanggal'  => now()->toDateString(),
            'slot_key' => 'subuh',
            'status'   => 'hadir',
        ])->assertStatus(403);

        // 2. Pengurus Rusun boleh membuat kamar dengan nama yang SAMA seperti di Pondok ("Abu Bakar") tanpa bentrok unique!
        $this->actingAs($this->pengurusRusun)->withSession(['active_lembaga' => 'pondok'])
            ->post(route('plotting-kamar.store-kamar'), [
                'nama_kamar'      => 'Abu Bakar',
                'kategori_asrama' => 'Putra',
            ])
            ->assertRedirect(route('plotting-kamar.index', ['tab' => 'kamar']));

        $this->assertDatabaseHas('kamars', ['lokasi_pondok' => 'pondok', 'nama_kamar' => 'Abu Bakar']);
        $this->assertDatabaseHas('kamars', ['lokasi_pondok' => 'rusun', 'nama_kamar' => 'Abu Bakar']);
    }

    public function test_yayasan_dapat_berpindah_lokasi_pondok_dan_mengatur_lokasi_akun(): void
    {
        // Yayasan di room pondok dapat switch antara Semua (hanya boarding, tanpa SD IT), Pondok, dan Rusun
        $this->actingAs($this->yayasanUser)->withSession(['active_lembaga' => 'pondok', 'active_lokasi_pondok' => 'semua']);

        $allBoarding = $this->get(route('siswa'));
        $allBoarding->assertStatus(200);
        $allBoarding->assertSee('id="sidebarLokasiSwitcher"', false);
        $allBoarding->assertSee('Santri SMP Pondok');
        $allBoarding->assertSee('Santri Reguler Pondok');
        $allBoarding->assertSee('Santri SMA Rusun');
        $allBoarding->assertDontSee('Siswa SDIT NonBoarding');

        // Switch ke Rusun Santri
        $this->get(route('switch-lokasi-pondok', ['lokasi' => 'rusun']))->assertRedirect();
        $rusunView = $this->get(route('siswa'));
        $rusunView->assertStatus(200);
        $rusunView->assertSee('Santri SMA Rusun');
        $rusunView->assertDontSee('Santri SMP Pondok');

        // Yayasan membuat akun pengurus Rusun baru via UserController
        $this->post(route('pengguna.store'), [
            'name'          => 'Musyrif Baru Rusun',
            'email'         => 'musyrif.rusun.baru@test.local',
            'password'      => 'password123',
            'role'          => 'guru',
            'jabatan'       => 'Musyrif Rusun',
            'lembagas'      => [$this->pondok->id],
            'lokasi_pondok' => 'rusun',
            'is_active'     => '1',
        ])->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('users', [
            'name'          => 'Musyrif Baru Rusun',
            'lokasi_pondok' => 'rusun',
        ]);
    }
}
