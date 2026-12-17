<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Lembaga;
use App\Models\MasterKelasPengajian;
use App\Models\PondokCapaianMateri;
use App\Models\PondokMateri;
use App\Models\PondokRaporKurikulum;
use App\Models\PondokRaporMateri;
use App\Models\PondokRaporPeriode;
use App\Models\Siswa;
use App\Models\User;
use App\Support\Terbilang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PondokRaporTest extends TestCase
{
    use RefreshDatabase;

    private Lembaga $pondok;
    private Lembaga $smp;
    private Lembaga $sma;

    private User $yayasan;
    private User $adminPondok;
    private User $adminRusun;
    private User $waliKamarA;
    private User $waliKamarB;

    private Kamar $kamarAbuBakar;
    private Kamar $kamarUmar;
    private Kamar $kamarRusun1;

    private MasterKelasPengajian $kelasLambatan;
    private MasterKelasPengajian $kelasCepatan;
    private MasterKelasPengajian $kelasRusun;

    private Siswa $santriKamarA;
    private Siswa $santriKamarB;
    private Siswa $santriRusun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pondok = Lembaga::create([
            'kode' => 'pondok', 'nama' => 'Pondok Pesantren Al Muttaqin', 'singkatan' => 'Pondok',
            'kategori' => 'pondok', 'jenjang_key' => 'Reguler', 'urutan' => 1, 'is_active' => true,
        ]);
        $this->smp = Lembaga::create([
            'kode' => 'smp', 'nama' => 'SMP Al Muttaqin', 'singkatan' => 'SMP',
            'kategori' => 'formal', 'jenjang_key' => 'SMP', 'urutan' => 2, 'is_active' => true,
        ]);
        $this->sma = Lembaga::create([
            'kode' => 'sma', 'nama' => 'SMA Al Muttaqin', 'singkatan' => 'SMA',
            'kategori' => 'formal', 'jenjang_key' => 'SMA', 'urutan' => 3, 'is_active' => true,
        ]);

        $this->yayasan = User::factory()->create([
            'name' => 'Admin Yayasan', 'role' => 'yayasan', 'is_active' => true,
        ]);

        $this->adminPondok = User::factory()->create([
            'name' => 'Admin Pondok', 'role' => 'admin_lembaga', 'is_active' => true,
            'primary_lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok',
        ]);
        $this->adminPondok->lembagas()->attach($this->pondok->id);

        $this->adminRusun = User::factory()->create([
            'name' => 'Admin Rusun', 'role' => 'admin_lembaga', 'is_active' => true,
            'primary_lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'rusun',
        ]);
        $this->adminRusun->lembagas()->attach($this->pondok->id);

        $this->waliKamarA = User::factory()->create([
            'name' => 'RUSDI NURMANAKIB', 'role' => 'musyrif', 'is_active' => true,
            'primary_lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok',
        ]);
        $this->waliKamarA->lembagas()->attach($this->pondok->id);

        $this->waliKamarB = User::factory()->create([
            'name' => 'Ustadz Kamar Umar', 'role' => 'musyrif', 'is_active' => true,
            'primary_lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok',
        ]);
        $this->waliKamarB->lembagas()->attach($this->pondok->id);

        $this->kamarAbuBakar = Kamar::create([
            'lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok',
            'nama_kamar' => 'Abu Bakar', 'kategori_asrama' => 'Putra',
            'wali_kamar_user_id' => $this->waliKamarA->id, 'wali_kamar' => 'RUSDI NURMANAKIB',
            'jabatan_wali_kamar' => 'Pamong Kelas 7', 'kapasitas' => 20, 'urutan' => 1, 'is_active' => true,
        ]);
        $this->kamarUmar = Kamar::create([
            'lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'pondok',
            'nama_kamar' => 'Umar', 'kategori_asrama' => 'Putra',
            'wali_kamar_user_id' => $this->waliKamarB->id, 'wali_kamar' => 'Ustadz Kamar Umar',
            'jabatan_wali_kamar' => 'Pamong Kelas 8', 'kapasitas' => 20, 'urutan' => 2, 'is_active' => true,
        ]);
        $this->kamarRusun1 = Kamar::create([
            'lembaga_id' => $this->pondok->id, 'lokasi_pondok' => 'rusun',
            'nama_kamar' => 'Rusun 101', 'kategori_asrama' => 'Putra',
            'kapasitas' => 20, 'urutan' => 1, 'is_active' => true,
        ]);

        $this->kelasLambatan = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_LAMBATAN_SMP', 'nama_kelas' => 'Lambatan', 'jenjang' => 'smp', 'lokasi_pondok' => 'pondok',
        ]);
        $this->kelasCepatan = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_CEPATAN_SMP', 'nama_kelas' => 'Cepatan', 'jenjang' => 'smp', 'lokasi_pondok' => 'pondok',
        ]);
        $this->kelasRusun = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_LAMBATAN_SMA', 'nama_kelas' => 'Lambatan SMA', 'jenjang' => 'sma', 'lokasi_pondok' => 'rusun',
        ]);

        $this->santriKamarA = Siswa::create([
            'nama_lengkap' => 'Robertino Albar Juliant', 'jenjang' => 'SMP', 'kelas' => '7A',
            'kamar' => 'Abu Bakar', 'kelas_pengajian_id' => $this->kelasLambatan->id,
            'tanggal_masuk_pengajian' => '2025-07-21', 'jenis_kelamin' => 'Laki-laki', 'status' => 'aktif',
        ]);
        $this->santriKamarB = Siswa::create([
            'nama_lengkap' => 'Santri Kamar Umar', 'jenjang' => 'SMP', 'kelas' => '8A',
            'kamar' => 'Umar', 'kelas_pengajian_id' => $this->kelasLambatan->id,
            'tanggal_masuk_pengajian' => '2025-07-21', 'jenis_kelamin' => 'Laki-laki', 'status' => 'aktif',
        ]);
        $this->santriRusun = Siswa::create([
            'nama_lengkap' => 'Santri SMA Rusun', 'jenjang' => 'SMA', 'kelas' => '10A',
            'kamar' => 'Rusun 101', 'kelas_pengajian_id' => $this->kelasRusun->id,
            'tanggal_masuk_pengajian' => '2025-07-21', 'jenis_kelamin' => 'Laki-laki', 'status' => 'aktif',
        ]);
    }

    public function test_terbilang_dan_format_keterangan_halaman_terisi(): void
    {
        $this->assertSame('-', Terbilang::convert(null));
        $this->assertSame('Nol', Terbilang::convert(0));
        $this->assertSame('Sebelas', Terbilang::convert(11));
        $this->assertSame('Dua Puluh Lima', Terbilang::convert(25));
        $this->assertSame('Delapan Puluh', Terbilang::convert(80));
        $this->assertSame('Delapan Puluh Lima', Terbilang::convert(85));
        $this->assertSame('Seratus', Terbilang::convert(100));

        $this->assertSame('Belum dikaji', PondokRaporMateri::formatKeterangan(0, 100));
        $this->assertSame('12 dari 100 halaman terisi', PondokRaporMateri::formatKeterangan(12, 100));
        $this->assertSame('Khatam', PondokRaporMateri::formatKeterangan(100, 100));
        $this->assertSame('Khatam', PondokRaporMateri::formatKeterangan(120, 100));
    }

    public function test_menu_rapor_pondok_wali_kamar_dan_kurikulum_tampil_di_room_pondok_saja(): void
    {
        $respPondok = $this->actingAs($this->adminPondok)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('beranda'));

        $respPondok->assertStatus(200);
        $respPondok->assertSee('Rapor Pondok');
        $respPondok->assertSee('Plotting Wali Kamar');
        $respPondok->assertSee('Kurikulum Pengajian');

        $adminSmp = User::factory()->create([
            'name' => 'Admin SMP', 'role' => 'admin_lembaga', 'is_active' => true,
            'primary_lembaga_id' => $this->smp->id,
        ]);
        $adminSmp->lembagas()->attach($this->smp->id);

        $respSmp = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('beranda'));

        $respSmp->assertStatus(200);
        $respSmp->assertDontSee('Rapor Pondok');
        $respSmp->assertDontSee('Plotting Wali Kamar');
        $respSmp->assertDontSee('Kurikulum Pengajian');
    }

    public function test_plotting_wali_kamar_dan_kurikulum_pengajian_dengan_isolasi_lokasi(): void
    {
        // 1. Plotting Wali Kamar di Pondok
        $this->actingAs($this->adminPondok)->withSession(['active_lembaga' => 'pondok']);

        $this->get(route('plotting-wali-kamar.index'))
            ->assertStatus(200)
            ->assertSee('Kamar Abu Bakar')
            ->assertSee($this->waliKamarA->email)
            ->assertDontSee('Kamar Rusun 101');

        $this->postJson(route('plotting-wali-kamar.update', $this->kamarAbuBakar), [
            'wali_kamar_user_id' => $this->waliKamarA->id,
            'wali_kamar'         => 'RUSDI NURMANAKIB',
            'jabatan_wali_kamar' => 'Pamong Kelas 7',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertDatabaseHas('kamars', [
            'id'                 => $this->kamarAbuBakar->id,
            'wali_kamar_user_id' => $this->waliKamarA->id,
            'wali_kamar'         => 'Rusdi Nurmanakib',
            'jabatan_wali_kamar' => 'Pamong Kelas 7',
        ]);

        // Ditolak 403 bila mencoba ubah wali kamar milik Rusun Santri
        $this->postJson(route('plotting-wali-kamar.update', $this->kamarRusun1), [
            'wali_kamar' => 'Hack',
        ])->assertStatus(403);

        // 2. Kurikulum Pengajian (menu terpisah di Pengaturan Pondok)
        $this->get(route('kurikulum-pengajian.index', ['kelas_pengajian_id' => $this->kelasLambatan->id]))
            ->assertStatus(200)
            ->assertSee('Lambatan')
            ->assertDontSee('Lambatan SMA');

        $this->post(route('kurikulum-pengajian.seed-lambatan'), [
            'kelas_pengajian_id' => $this->kelasLambatan->id,
        ])->assertRedirect();

        $this->assertSame(13, PondokRaporKurikulum::where('kelas_pengajian_id', $this->kelasLambatan->id)->count());

        // Salin kurikulum dari Lambatan ke Cepatan
        $this->post(route('kurikulum-pengajian.copy'), [
            'source_kelas_id' => $this->kelasLambatan->id,
            'target_kelas_id' => $this->kelasCepatan->id,
        ])->assertRedirect();

        $this->assertSame(13, PondokRaporKurikulum::where('kelas_pengajian_id', $this->kelasCepatan->id)->count());

        // Tambah banyak kitab Al-Hadist sekaligus (multi-select pondok_materi_ids[])
        $m1 = PondokMateri::create(['kode_materi' => 'HAD-M1', 'nama_materi' => 'Kitabu Adab', 'kategori' => PondokMateri::KATEGORI_AL_HADIST, 'jumlah_halaman' => 96, 'is_active' => true]);
        $m2 = PondokMateri::create(['kode_materi' => 'HAD-M2', 'nama_materi' => 'Kitabu Janaiz', 'kategori' => PondokMateri::KATEGORI_AL_HADIST, 'jumlah_halaman' => 79, 'is_active' => true]);
        $m3 = PondokMateri::create(['kode_materi' => 'HAD-M3', 'nama_materi' => 'Kitabu Ahkam', 'kategori' => PondokMateri::KATEGORI_AL_HADIST, 'jumlah_halaman' => 124, 'is_active' => true]);

        $this->post(route('kurikulum-pengajian.store'), [
            'kelas_pengajian_id' => $this->kelasCepatan->id,
            'sumber_capaian'     => 'hadist',
            'pondok_materi_ids'  => [$m1->id, $m2->id, $m3->id],
        ])->assertRedirect();

        $this->assertSame(16, PondokRaporKurikulum::where('kelas_pengajian_id', $this->kelasCepatan->id)->count());
        $this->assertDatabaseHas('pondok_rapor_kurikulums', [
            'kelas_pengajian_id' => $this->kelasCepatan->id,
            'pondok_materi_id'   => $m3->id,
            'nama_materi_tampil' => 'Kitabu Ahkam',
            'jumlah_halaman'     => 124,
        ]);

        // Kirim ulang kitab yang sama tidak membuat duplikat
        $this->post(route('kurikulum-pengajian.store'), [
            'kelas_pengajian_id' => $this->kelasCepatan->id,
            'sumber_capaian'     => 'hadist',
            'pondok_materi_ids'  => [$m1->id, $m2->id],
        ])->assertRedirect();
        $this->assertSame(16, PondokRaporKurikulum::where('kelas_pengajian_id', $this->kelasCepatan->id)->count());

        // Ditolak 403 bila Pondok mencoba tambah kurikulum untuk kelas Rusun Santri
        $this->post(route('kurikulum-pengajian.store'), [
            'kelas_pengajian_id' => $this->kelasRusun->id,
            'sumber_capaian'     => 'manual',
            'nama_materi_tampil' => 'Ilegal',
            'jumlah_halaman'     => 10,
        ])->assertStatus(403);
    }

    public function test_ubah_tanggal_masuk_kelas_pengajian_massal_dan_satuan(): void
    {
        $this->actingAs($this->adminPondok)->withSession(['active_lembaga' => 'pondok']);

        $this->postJson(route('plotting-pengajian.update-tanggal-masuk'), [
            'siswa_id'                => [$this->santriKamarA->id, $this->santriKamarB->id],
            'tanggal_masuk_pengajian' => '2025-07-14',
        ])->assertStatus(200)->assertJsonPath('success', true)->assertJsonPath('count', 2);

        $this->assertSame('2025-07-14', $this->santriKamarA->fresh()->tanggal_masuk_pengajian->toDateString());
        $this->assertSame('2025-07-14', $this->santriKamarB->fresh()->tanggal_masuk_pengajian->toDateString());

        // Ditolak 403 untuk santri Rusun
        $this->postJson(route('plotting-pengajian.update-tanggal-masuk'), [
            'siswa_id'                => [$this->santriRusun->id],
            'tanggal_masuk_pengajian' => '2025-07-14',
        ])->assertStatus(403);
    }

    public function test_isolasi_ketat_wali_kamar_tarik_capaian_simpan_dan_cetak_a4(): void
    {
        $periode = PondokRaporPeriode::create([
            'lokasi_pondok'       => 'semua',
            'tahun_ajaran'        => '2025/2026',
            'semester'            => 'Ganjil',
            'tempat_rapor'        => 'Madiun',
            'tanggal_rapor'       => '2025-12-15',
            'tampilkan_watermark' => true,
            'is_active'           => true,
        ]);

        // Siapkan 3 materi kurikulum untuk kelas Lambatan: Hadist (terisi 12/100), Hadist (khatam 60/60), Hadist (belum 0/80)
        $kitabSholah = PondokMateri::create([
            'kode_materi' => 'HAD-SHOLAH', 'nama_materi' => 'K. Sholah',
            'kategori' => PondokMateri::KATEGORI_AL_HADIST, 'jumlah_halaman' => 100, 'is_active' => true,
        ]);
        $kitabAdab = PondokMateri::create([
            'kode_materi' => 'HAD-ADAB', 'nama_materi' => 'K. Adab',
            'kategori' => PondokMateri::KATEGORI_AL_HADIST, 'jumlah_halaman' => 60, 'is_active' => true,
        ]);
        $kitabJanaiz = PondokMateri::create([
            'kode_materi' => 'HAD-JANAIZ', 'nama_materi' => 'K. Janaiz',
            'kategori' => PondokMateri::KATEGORI_AL_HADIST, 'jumlah_halaman' => 80, 'is_active' => true,
        ]);

        $k1 = PondokRaporKurikulum::create([
            'kelas_pengajian_id' => $this->kelasLambatan->id, 'urutan' => 1,
            'pondok_materi_id' => $kitabSholah->id, 'nama_materi_tampil' => 'K. Sholah',
            'jumlah_halaman' => 100, 'sumber_capaian' => PondokRaporKurikulum::SUMBER_HADIST,
        ]);
        $k2 = PondokRaporKurikulum::create([
            'kelas_pengajian_id' => $this->kelasLambatan->id, 'urutan' => 2,
            'pondok_materi_id' => $kitabAdab->id, 'nama_materi_tampil' => 'K. Adab',
            'jumlah_halaman' => 60, 'sumber_capaian' => PondokRaporKurikulum::SUMBER_HADIST,
        ]);
        $k3 = PondokRaporKurikulum::create([
            'kelas_pengajian_id' => $this->kelasLambatan->id, 'urutan' => 3,
            'pondok_materi_id' => $kitabJanaiz->id, 'nama_materi_tampil' => 'K. Janaiz',
            'jumlah_halaman' => 80, 'sumber_capaian' => PondokRaporKurikulum::SUMBER_HADIST,
        ]);

        // Isi Capaian Materi untuk Robertino: K. Sholah 12 halaman, K. Adab 60 halaman (khatam), K. Janaiz belum diisi
        PondokCapaianMateri::create([
            'siswa_id' => $this->santriKamarA->id,
            'scope_key' => PondokCapaianMateri::scopeKeyForHadist($kitabSholah->id),
            'kategori' => PondokMateri::KATEGORI_AL_HADIST,
            'pondok_materi_id' => $kitabSholah->id,
            'halaman_selesai' => range(1, 12),
            'jumlah_selesai' => 12,
        ]);
        PondokCapaianMateri::create([
            'siswa_id' => $this->santriKamarA->id,
            'scope_key' => PondokCapaianMateri::scopeKeyForHadist($kitabAdab->id),
            'kategori' => PondokMateri::KATEGORI_AL_HADIST,
            'pondok_materi_id' => $kitabAdab->id,
            'halaman_selesai' => range(1, 60),
            'jumlah_selesai' => 60,
        ]);

        // 1. Login sebagai Wali Kamar A (Kamar Abu Bakar)
        $this->actingAs($this->waliKamarA)->withSession(['active_lembaga' => 'pondok']);

        $indexResp = $this->get(route('pondok.rapor.index', ['periode_id' => $periode->id]));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Robertino Albar Juliant');
        $indexResp->assertDontSee('Santri Kamar Umar');
        $indexResp->assertDontSee('Santri SMA Rusun');

        // Ditolak 403 saat Wali Kamar A mencoba akses santri Kamar Umar atau Rusun atau buat periode
        $this->getJson(route('pondok.rapor.santri.show', $this->santriKamarB))->assertStatus(403);
        $this->postJson(route('pondok.rapor.santri.save', $this->santriKamarB), ['nilai_bacaan' => 90])->assertStatus(403);
        $this->get(route('pondok.rapor.cetak', $this->santriKamarB))->assertStatus(403);
        $this->get(route('pondok.rapor.cetak', $this->santriRusun))->assertStatus(403);
        $this->post(route('pondok.rapor.periode.store'), ['tahun_ajaran' => '2026/2027', 'semester' => 'Genap'])->assertStatus(403);

        // 2. Buka & Tarik Capaian Materi untuk Robertino (santri kamarnya sendiri)
        $showResp = $this->getJson(route('pondok.rapor.santri.show', ['siswa' => $this->santriKamarA->id, 'periode_id' => $periode->id]));
        $showResp->assertStatus(200);
        $showResp->assertJsonPath('rapor.pamong_nama', 'Rusdi Nurmanakib');
        $showResp->assertJsonPath('rapor.pamong_jabatan', 'Pamong Kelas 7');
        $showResp->assertJsonPath('materis.0.halaman_terisi', 12);
        $showResp->assertJsonPath('materis.0.keterangan_tampil', '12 dari 100 halaman terisi');
        $showResp->assertJsonPath('materis.1.halaman_terisi', 60);
        $showResp->assertJsonPath('materis.1.keterangan_tampil', 'Khatam');
        $showResp->assertJsonPath('materis.2.halaman_terisi', 0);
        $showResp->assertJsonPath('materis.2.keterangan_tampil', 'Belum dikaji');

        // 3. Simpan Rapor Pondok secara live JSON (nilai 80 -> Delapan Puluh)
        $saveResp = $this->postJson(route('pondok.rapor.santri.save', $this->santriKamarA), [
            'periode_id'             => $periode->id,
            'nama_kelas_tampil'      => 'lambatan',
            'tanggal_masuk'          => '2025-07-21',
            'nilai_bacaan'           => 80,
            'nilai_hafalan'          => 80,
            'nilai_makna_keterangan' => 80,
            'catatan_pamong'         => 'Pertahankan kedisiplinan mengaji dan sholat berjamaah.',
            'pamong_jabatan'         => 'Pamong Kelas 7',
            'pamong_nama'            => 'RUSDI NURMANAKIB',
            'materis'                => [
                ['kurikulum_id' => $k1->id, 'nama_materi' => 'K. Sholah', 'jumlah_halaman' => 100, 'halaman_terisi' => 12],
                ['kurikulum_id' => $k2->id, 'nama_materi' => 'K. Adab', 'jumlah_halaman' => 60, 'halaman_terisi' => 60],
                ['kurikulum_id' => $k3->id, 'nama_materi' => 'K. Janaiz', 'jumlah_halaman' => 80, 'halaman_terisi' => 0],
            ],
        ]);
        $saveResp->assertStatus(200)->assertJsonPath('success', true)->assertJsonPath('is_nilai_lengkap', true);

        // 4. Cetak A4 Satuan: pastikan seluruh komponen format gambar tampil presisi
        $cetakResp = $this->get(route('pondok.rapor.cetak', ['siswa' => $this->santriKamarA->id, 'periode_id' => $periode->id]));
        $cetakResp->assertStatus(200);
        $cetakResp->assertSee('LAPORAN HASIL BELAJAR SANTRI');
        $cetakResp->assertSee('Robertino Albar Juliant');
        $cetakResp->assertSee('Lambatan');
        $cetakResp->assertSee('12 dari 100 halaman terisi');
        $cetakResp->assertSee('Khatam');
        $cetakResp->assertSee('Belum dikaji');
        $cetakResp->assertSee('Delapan Puluh');
        $cetakResp->assertSee('Pertahankan kedisiplinan mengaji dan sholat berjamaah.');
        $cetakResp->assertSee('Wali Murid');
        $cetakResp->assertSee('Pamong Kelas 7');
        $cetakResp->assertSee('Rusdi Nurmanakib');

        // 5. Cetak Massal untuk Wali Kamar A hanya mencetak santri kamarnya sendiri
        $massalResp = $this->get(route('pondok.rapor.cetak-massal', ['periode_id' => $periode->id]));
        $massalResp->assertStatus(200);
        $massalResp->assertSee('Robertino Albar Juliant');
        $massalResp->assertDontSee('Santri Kamar Umar');
        $massalResp->assertDontSee('Santri SMA Rusun');
    }
}
