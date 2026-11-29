<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportSiswaTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LembagaAndUserSeeder::class);
        $this->admin = User::where('email', 'yayasan@almuttaqin.id')->first();
    }

    /**
     * Test halaman import siswa dapat diakses.
     */
    public function test_halaman_import_siswa_dapat_diakses()
    {
        $response = $this->actingAs($this->admin)->get(route('master.import-siswa.index'));

        $response->assertStatus(200);
        $response->assertSee('Import Data Siswa');
        $response->assertSee('Unduh Template (.XLSX)');
    }

    protected function makeXlsx(array $rows, string $name = 'santri_import.xlsx'): UploadedFile
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('imp_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    /**
     * Test template Excel memuat seluruh kolom registrasi pendaftaran.
     */
    public function test_download_template_excel_berhasil()
    {
        $response = $this->actingAs($this->admin)->get(route('master.import-siswa.template'));

        $response->assertStatus(200);
        $response->assertDownload('template_import_siswa_almuttaqin.xlsx');
    }

    /**
     * Test import Excel menambahkan santri baru beserta seluruh biodata pendaftarannya.
     */
    public function test_import_siswa_excel_berhasil_membuat_data_baru()
    {
        $file = $this->makeXlsx([
            ['nama_lengkap', 'jenjang', 'kamar', 'status', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'ayah_nama', 'ibu_nama', 'pj_biaya_hp', 'kecamatan', 'gol_darah', 'anak_ke', 'berkas_kk'],
            ['Ahmad Fauzi Mubarak', 'SMP', 'Abu Bakar 01', 'aktif', '3519010101080001', 'Laki-laki', 'Madiun', '2008-05-15', 'Budi Santoso', 'Siti Aminah', '081234567890', 'Taman', 'O', 2, 'Ya'],
            ['Fatimah Az-Zahra', 'SMA', 'Aisyah 02', 'aktif', '3519010101080002', 'Perempuan', 'Surabaya', '2007-08-20', 'Ahmad Dahlan', 'Khadijah', '081234567891', '', '', '', 'Tidak'],
        ]);

        $response = $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $file,
            'update_existing' => 1,
        ]);

        $response->assertRedirect(route('siswa'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('siswas', [
            'nama_lengkap' => 'Ahmad Fauzi Mubarak',
            'jenjang' => 'SMP',
            'kamar' => 'Abu Bakar 01',
            'status' => 'aktif',
        ]);

        $this->assertDatabaseHas('siswas', [
            'nama_lengkap' => 'Fatimah Az-Zahra',
            'jenjang' => 'SMA',
            'kamar' => 'Aisyah 02',
            'status' => 'aktif',
        ]);

        $this->assertDatabaseHas('pendaftarans', [
            'nama_lengkap' => 'Ahmad Fauzi Mubarak',
            'nik' => '3519010101080001',
            'ayah_nama' => 'Budi Santoso',
            'kecamatan' => 'Taman',
            'gol_darah' => 'O',
            'anak_ke' => 2,
            'berkas_kk' => 1,
        ]);
    }

    public function test_import_menolak_file_csv()
    {
        $file = UploadedFile::fake()->createWithContent('x.csv', "nama_lengkap\nA\n");

        $this->actingAs($this->admin)->post(route('master.import-siswa.store'), ['file_siswa' => $file])
            ->assertSessionHasErrors('file_siswa');
    }

    /**
     * Test import ulang memperbarui siswa yang sudah ada.
     */
    public function test_import_excel_memperbarui_siswa_yang_sudah_ada()
    {
        $header = ['nama_lengkap', 'kamar', 'ayah_nama'];
        $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $this->makeXlsx([$header, ['Muhammad Ridwan', 'Kamar 1', 'Hasan']]),
        ]);
        $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $this->makeXlsx([$header, ['Muhammad Ridwan', 'Kamar 2', 'Husain']]),
            'update_existing' => 1,
        ])->assertRedirect(route('siswa'));

        $this->assertDatabaseCount('siswas', 1);
        $this->assertDatabaseHas('siswas', ['nama_lengkap' => 'Muhammad Ridwan', 'kamar' => 'Kamar 2']);
        $this->assertDatabaseHas('pendaftarans', ['nama_lengkap' => 'Muhammad Ridwan', 'ayah_nama' => 'Husain']);
    }

    /**
     * Test import ulang tanpa mengisi kolom jenjang TIDAK menimpa jenjang lama dengan Reguler.
     */
    public function test_import_excel_tidak_menimpa_jenjang_lama_jika_kolom_jenjang_kosong_saat_update()
    {
        // Buat siswa awal jenjang SMP
        $p = Pendaftaran::create([
            'nama_lengkap' => 'Zaki Kelas Sembilan',
            'jenjang' => 'SMP',
            'no_induk' => 'PSB-2026-9999',
            'status_pendaftaran' => 'Diterima',
        ]);
        $s = Siswa::create([
            'nama_lengkap' => 'Zaki Kelas Sembilan',
            'jenjang' => 'SMP',
            'kamar' => 'Kamar Kelas 9 Putra',
            'kelas' => '9A',
            'status' => 'aktif',
            'pendaftaran_id' => $p->id,
        ]);

        // Import ulang file Excel yang hanya memuat nama dan nama ayah (kolom jenjang tidak diisi/dikosongkan)
        $header = ['nama_lengkap', 'ayah_nama', 'jenjang'];
        $row = ['Zaki Kelas Sembilan', 'Ayah Zaki', '']; // jenjang sengaja kosong

        $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $this->makeXlsx([$header, $row]),
            'update_existing' => 1,
        ])->assertRedirect(route('siswa'));

        // Pastikan nama ayah terupdate
        $this->assertDatabaseHas('pendaftarans', [
            'nama_lengkap' => 'Zaki Kelas Sembilan',
            'ayah_nama' => 'Ayah Zaki',
        ]);

        // Pastikan jenjang TETAP SMP, tidak berubah menjadi Reguler!
        $this->assertDatabaseHas('siswas', [
            'nama_lengkap' => 'Zaki Kelas Sembilan',
            'jenjang' => 'SMP',
        ]);
        $this->assertDatabaseHas('pendaftarans', [
            'nama_lengkap' => 'Zaki Kelas Sembilan',
            'jenjang' => 'SMP',
        ]);
    }

    /**
     * Test import siswa baru tanpa jenjang otomatis meng-infer SMP dari kamar kelas 9 atau kelas 9.
     */
    public function test_import_excel_siswa_baru_tanpa_jenjang_menginfer_smp_dari_kamar_kelas_9()
    {
        $header = ['nama_lengkap', 'kamar', 'kelas'];
        $rows = [
            ['Santri Baru 9 Putra', 'Kamar Kelas 9 Putra', '9A'],
            ['Santri Baru 9 Putri', 'Kamar Kelas 9 Putri', '9B'],
        ];

        $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $this->makeXlsx(array_merge([$header], $rows)),
            'update_existing' => 1,
        ])->assertRedirect(route('siswa'));

        $this->assertDatabaseHas('siswas', [
            'nama_lengkap' => 'Santri Baru 9 Putra',
            'jenjang' => 'SMP',
            'kamar' => 'Kamar Kelas 9 Putra',
        ]);
        $this->assertDatabaseHas('pendaftarans', [
            'nama_lengkap' => 'Santri Baru 9 Putra',
            'jenjang' => 'SMP',
        ]);

        $this->assertDatabaseHas('siswas', [
            'nama_lengkap' => 'Santri Baru 9 Putri',
            'jenjang' => 'SMP',
            'kamar' => 'Kamar Kelas 9 Putri',
        ]);
        $this->assertDatabaseHas('pendaftarans', [
            'nama_lengkap' => 'Santri Baru 9 Putri',
            'jenjang' => 'SMP',
        ]);
    }

    /**
     * Test migrasi repair data mengubah santri kelas 9 putra & putri yang berjenjang Reguler menjadi SMP.
     */
    public function test_migrasi_repair_jenjang_kelas_9_mengubah_reguler_menjadi_smp()
    {
        $p1 = Pendaftaran::create([
            'nama_lengkap' => 'Zakiyan Arsya Nasrulloh',
            'jenjang' => 'Reguler',
            'no_induk' => 'PSB-2026-7001',
            'status_pendaftaran' => 'Diterima',
        ]);
        $s1 = Siswa::create([
            'nama_lengkap' => 'Zakiyan Arsya Nasrulloh',
            'jenjang' => 'Reguler',
            'kamar' => 'Kamar Kelas 9 Putra',
            'kelas' => '9A',
            'status' => 'aktif',
            'pendaftaran_id' => $p1->id,
        ]);

        $p2 = Pendaftaran::create([
            'nama_lengkap' => 'Santriwati Kelas 9 Putri',
            'jenjang' => 'Reguler',
            'no_induk' => 'PSB-2026-7002',
            'status_pendaftaran' => 'Diterima',
        ]);
        $s2 = Siswa::create([
            'nama_lengkap' => 'Santriwati Kelas 9 Putri',
            'jenjang' => 'Reguler',
            'kamar' => 'Kamar Kelas 9 Putri',
            'kelas' => '9B',
            'status' => 'aktif',
            'pendaftaran_id' => $p2->id,
        ]);

        // Jalankan migrasi repair
        $migration = require database_path('migrations/2026_11_05_183000_repair_kelas_9_jenjang_to_smp.php');
        $migration->up();

        $this->assertEquals('SMP', $s1->fresh()->jenjang);
        $this->assertEquals('SMP', $p1->fresh()->jenjang);

        $this->assertEquals('SMP', $s2->fresh()->jenjang);
        $this->assertEquals('SMP', $p2->fresh()->jenjang);
    }

    /**
     * Test halaman siswa menampilkan daftar santri secara bersih tanpa banner koreksi.
     */
    public function test_halaman_siswa_menampilkan_daftar_santri_secara_bersih_tanpa_banner_koreksi()
    {
        // 1. Siswa dengan data lengkap
        $pendaftaranLengkap = Pendaftaran::create([
            'nama_lengkap' => 'Santri Lengkap',
            'jenjang' => 'SMP',
            'no_induk' => 'PSB-2026-0001',
            'nik' => '3519010101080010',
            'tempat_lahir' => 'Madiun',
            'tanggal_lahir' => '2008-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat_jalan' => 'Jl. Pahlawan No. 1',
            'ayah_nama' => 'Ayah Santri',
            'ibu_nama' => 'Ibu Santri',
            'pj_biaya_hp' => '081234567890',
            'status_pendaftaran' => 'Diterima',
        ]);

        $siswaLengkap = Siswa::create([
            'nama_lengkap' => 'Santri Lengkap',
            'jenjang' => 'SMP',
            'kamar' => 'Kamar A',
            'status' => 'aktif',
            'pendaftaran_id' => $pendaftaranLengkap->id,
        ]);

        // 2. Siswa dengan data belum lengkap (hanya nama dan kamar, tanpa NIK / ayah / no HP)
        $pendaftaranKurang = Pendaftaran::create([
            'nama_lengkap' => 'Santri Belum Lengkap',
            'jenjang' => 'SMA',
            'no_induk' => 'PSB-2026-0002',
            'status_pendaftaran' => 'Diterima',
        ]);

        $siswaKurang = Siswa::create([
            'nama_lengkap' => 'Santri Belum Lengkap',
            'jenjang' => 'SMA',
            'kamar' => 'Kamar B',
            'status' => 'aktif',
            'pendaftaran_id' => $pendaftaranKurang->id,
        ]);

        $this->assertTrue($siswaLengkap->isDataLengkap());
        $this->assertFalse($siswaKurang->isDataLengkap());
        $this->assertNotEmpty($siswaKurang->field_belum_lengkap);

        // Kunjungi halaman index siswa
        $response = $this->actingAs($this->admin)->get(route('siswa'));

        $response->assertStatus(200);
        $response->assertSee('Santri Belum Lengkap');
        $response->assertSee('Santri Lengkap');
        $response->assertDontSee('alert-incomplete-info');
        $response->assertDontSee('Perlu Dilengkapi');
    }

    /**
     * Test mode update_only: hanya memperbarui kolom yang diisi, tidak menimpa jenjang dengan Reguler
     * meski kolom jenjang kosong/strip/NBSP, mencocokkan nama beda spasi hubung, dan tidak menambah siswa baru.
     */
    public function test_import_mode_update_only_hanya_memperbarui_kolom_terisi_tanpa_mengubah_jenjang_atau_menambah_siswa_baru()
    {
        $p1 = Pendaftaran::create([
            'nama_lengkap' => 'ZAMZAM ZUYYIN BAIHAQI AL-HADI',
            'jenjang' => 'SMP',
            'no_induk' => 'PSB-2026-8101',
            'ayah_nama' => 'Bapak Zamzam',
            'status_pendaftaran' => 'Diterima',
        ]);
        $s1 = Siswa::create([
            'nama_lengkap' => 'ZAMZAM ZUYYIN BAIHAQI AL-HADI',
            'jenjang' => 'SMP',
            'kelas' => '7A',
            'kamar' => 'Abu Bakar',
            'status' => 'aktif',
            'pendaftaran_id' => $p1->id,
        ]);

        $p2 = Pendaftaran::create([
            'nama_lengkap' => 'AHMAD FAJAR',
            'jenjang' => 'SMA',
            'no_induk' => 'PSB-2026-8102',
            'status_pendaftaran' => 'Diterima',
        ]);
        $s2 = Siswa::create([
            'nama_lengkap' => 'AHMAD FAJAR',
            'jenjang' => 'SMA',
            'kelas' => '10A',
            'kamar' => 'Umar Bin Khattab',
            'status' => 'aktif',
            'pendaftaran_id' => $p2->id,
        ]);

        // Upload file Excel dengan:
        // - baris 1: beda spasi setelah '-' pada nama, jenjang kosong, hanya mengisi nisn
        // - baris 2: jenjang diisi '-' (strip), hanya mengisi nisn
        // - baris 3: nama siswa yang tidak ada di DB (harus dilewati pada mode update_only!)
        $header = ['nama_lengkap', 'jenjang', 'kelas', 'kamar', 'nisn'];
        $rows = [
            ['ZAMZAM ZUYYIN BAIHAQI AL- HADI', '', '', '', '0098877661'],
            ['AHMAD FAJAR', '-', "\u{00A0}", '', '0087766552'],
            ['SISWA TIDAK TERDAFTAR', '', '', '', '0071122334'],
        ];

        $response = $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $this->makeXlsx(array_merge([$header], $rows)),
            'import_mode' => 'update_only',
        ]);

        $response->assertRedirect(route('siswa'));
        $response->assertSessionHas('success');

        // Jumlah siswa tetap 2 (SISWA TIDAK TERDAFTAR tidak boleh masuk & ZAMZAM tidak boleh duplikat)
        $this->assertDatabaseCount('siswas', 2);
        $this->assertDatabaseMissing('siswas', ['nama_lengkap' => 'SISWA TIDAK TERDAFTAR']);
        $this->assertDatabaseMissing('siswas', ['nama_lengkap' => 'ZAMZAM ZUYYIN BAIHAQI AL- HADI']);

        // Jenjang, kelas, kamar, ayah lama tetap utuh; hanya NISN yang diperbarui
        $this->assertSame('SMP', $s1->fresh()->jenjang);
        $this->assertSame('7A', $s1->fresh()->kelas);
        $this->assertSame('Abu Bakar', $s1->fresh()->kamar);
        $this->assertSame('SMP', $p1->fresh()->jenjang);
        $this->assertSame('0098877661', $p1->fresh()->nisn);
        $this->assertSame('Bapak Zamzam', $p1->fresh()->ayah_nama);

        $this->assertSame('SMA', $s2->fresh()->jenjang);
        $this->assertSame('10A', $s2->fresh()->kelas);
        $this->assertSame('Umar Bin Khattab', $s2->fresh()->kamar);
        $this->assertSame('SMA', $p2->fresh()->jenjang);
        $this->assertSame('0087766552', $p2->fresh()->nisn);
    }

    /**
     * Test import siswa baru dengan kelas tanpa spasi (7A, 10A) dan kolom jenjang kosong otomatis terdeteksi SMP/SMA.
     */
    public function test_import_siswa_baru_tanpa_jenjang_menginfer_dari_kelas_tanpa_spasi_7a_dan_10a()
    {
        $header = ['nama_lengkap', 'jenjang', 'kelas'];
        $rows = [
            ['Santri Baru 7A', '', '7A'],
            ['Santri Baru 10A', '', '10A'],
        ];

        $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
            'file_siswa' => $this->makeXlsx(array_merge([$header], $rows)),
            'import_mode' => 'upsert',
        ])->assertRedirect(route('siswa'));

        $this->assertDatabaseHas('siswas', ['nama_lengkap' => 'Santri Baru 7A', 'jenjang' => 'SMP', 'kelas' => '7A']);
        $this->assertDatabaseHas('siswas', ['nama_lengkap' => 'Santri Baru 10A', 'jenjang' => 'SMA', 'kelas' => '10A']);
        $this->assertDatabaseHas('pendaftarans', ['nama_lengkap' => 'Santri Baru 7A', 'jenjang' => 'SMP']);
        $this->assertDatabaseHas('pendaftarans', ['nama_lengkap' => 'Santri Baru 10A', 'jenjang' => 'SMA']);
    }

    /**
     * Test migrasi repair memulihkan jenjang Reguler menjadi SMP/SMA berdasarkan kelas & pendaftaran,
     * sementara santri reguler murni tetap Reguler.
     */
    public function test_migrasi_repair_jenjang_reguler_dari_kelas_dan_pendaftaran()
    {
        $pSmp = Pendaftaran::create([
            'nama_lengkap' => 'Siswa 7A Terganti Reguler',
            'jenjang' => 'Reguler',
            'no_induk' => 'PSB-2026-8201',
            'status_pendaftaran' => 'Diterima',
        ]);
        $sSmp = Siswa::create([
            'nama_lengkap' => 'Siswa 7A Terganti Reguler',
            'jenjang' => 'Reguler',
            'kelas' => '7A',
            'kamar' => 'Abu Bakar',
            'status' => 'aktif',
            'pendaftaran_id' => $pSmp->id,
        ]);

        $pSma = Pendaftaran::create([
            'nama_lengkap' => 'Siswa 10B Terganti Reguler',
            'jenjang' => 'SMA',
            'no_induk' => 'PSB-2026-8202',
            'status_pendaftaran' => 'Diterima',
        ]);
        $sSma = Siswa::create([
            'nama_lengkap' => 'Siswa 10B Terganti Reguler',
            'jenjang' => 'Reguler',
            'kelas' => '10B',
            'kamar' => 'Umar',
            'status' => 'aktif',
            'pendaftaran_id' => $pSma->id,
        ]);

        $pReg = Pendaftaran::create([
            'nama_lengkap' => 'Santri Pondok Reguler Asli',
            'jenjang' => 'Reguler',
            'no_induk' => 'PSB-2026-8203',
            'status_pendaftaran' => 'Diterima',
        ]);
        $sReg = Siswa::create([
            'nama_lengkap' => 'Santri Pondok Reguler Asli',
            'jenjang' => 'Reguler',
            'kelas' => null,
            'kamar' => 'Kamar Reguler Putri',
            'status' => 'aktif',
            'pendaftaran_id' => $pReg->id,
        ]);

        $migration = require database_path('migrations/2026_11_29_104500_repair_reguler_jenjang_from_classroom_and_pendaftaran.php');
        $migration->up();

        $this->assertSame('SMP', $sSmp->fresh()->jenjang);
        $this->assertSame('SMP', $pSmp->fresh()->jenjang);

        $this->assertSame('SMA', $sSma->fresh()->jenjang);
        $this->assertSame('SMA', $pSma->fresh()->jenjang);

        $this->assertSame('Reguler', $sReg->fresh()->jenjang);
        $this->assertSame('Reguler', $pReg->fresh()->jenjang);
    }
}
