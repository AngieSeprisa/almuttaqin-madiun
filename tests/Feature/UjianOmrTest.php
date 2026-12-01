<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\Classroom;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\UjianHasil;
use App\Models\UjianKunci;
use App\Models\User;
use App\Services\Omr\LjkTemplateService;
use App\Services\Omr\OmrScannerService;
use App\Services\Omr\QrCodeGenerator;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UjianOmrTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Classroom $kelas;
    private MataPelajaran $mapel;
    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);

        $this->admin = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();
        $lembaga = \App\Models\Lembaga::where('kode', 'smp')->first() ?: \App\Models\Lembaga::first();

        $this->kelas = Classroom::create([
            'lembaga_id' => $lembaga->id,
            'jenjang'    => 'SMP',
            'nama_kelas' => '7A',
            'tingkat'    => 7,
            'is_active'  => true,
        ]);

        $this->mapel = MataPelajaran::first() ?: MataPelajaran::create([
            'lembaga_id'     => $lembaga->id,
            'kode'           => 'MTK-7',
            'mata_pelajaran' => 'Matematika',
        ]);

        $pendaftaran = \App\Models\Pendaftaran::create([
            'nama_lengkap'  => 'Ahmad Santri Uji',
            'nisn'          => '1234567890',
            'nik'           => '3500000000000001',
            'jenjang'       => 'SMP',
            'kelas'         => '7A',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        $this->siswa = Siswa::create([
            'nama_lengkap'   => 'Ahmad Santri Uji',
            'pendaftaran_id' => $pendaftaran->id,
            'kelas'          => '7A',
            'kamar'          => 'Abu Bakar',
            'jenis_kelamin'  => 'L',
            'status'         => 'aktif',
        ]);
    }

    public function test_menu_ujian_terdaftar_di_sidebar_dan_matriks_hak_akses(): void
    {
        // 1. Menu Ujian terdaftar di matriks hak akses dengan 5 sub menunya
        $menuGroups = UserController::systemMenuGroups();
        $this->assertArrayHasKey('Ujian', $menuGroups);
        $this->assertArrayHasKey('ujian_soal', $menuGroups['Ujian']);
        $this->assertArrayHasKey('ujian_ljk', $menuGroups['Ujian']);
        $this->assertArrayHasKey('ujian_sesi', $menuGroups['Ujian']);
        $this->assertArrayHasKey('ujian_koreksi', $menuGroups['Ujian']);
        $this->assertArrayHasKey('ujian_nilai', $menuGroups['Ujian']);

        // 2. Tampil di sidebar sebagai menu utama tersendiri dengan 5 sub menu
        $res = $this->actingAs($this->admin)->get(route('beranda'));
        $res->assertStatus(200);
        $res->assertSee('Soal Ujian');
        $res->assertSee('Sesi Ujian');
        $res->assertSee('Koreksi Ujian');
        $res->assertSee('Nilai Ujian');
        $res->assertSee(route('ujian.soal'));
    }

    public function test_crud_ujian_dan_inisialisasi_kunci_jawaban_otomatis(): void
    {
        // 1. Akses halaman index ujian
        $resIndex = $this->actingAs($this->admin)->get(route('ujian.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('+ Buat Ujian Baru');

        // 2. Buka form create
        $resCreate = $this->actingAs($this->admin)->get(route('ujian.create'));
        $resCreate->assertStatus(200);
        $resCreate->assertSee('Buat Ujian Baru');

        // 3. Simpan ujian baru dengan 20 butir soal
        $postData = [
            'kode_ujian'    => 'UAS-MTK-7A',
            'nama_ujian'    => 'Penilaian Akhir Semester Matematika 7A',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ];

        $resStore = $this->actingAs($this->admin)->post(route('ujian.store'), $postData);
        $ujian = Ujian::where('kode_ujian', 'UAS-MTK-7A')->firstOrFail();
        $resStore->assertRedirect(route('ujian.kunci', $ujian->id));

        // Verifikasi tabel ujian_kunci otomatis dibuat sebanyak 20 butir nomor 1-20
        $this->assertCount(20, $ujian->kuncis);
        $this->assertEquals(1, $ujian->kuncis->first()->nomor_soal);
        $this->assertEquals(20, $ujian->kuncis->last()->nomor_soal);
    }

    public function test_kunci_jawaban_interaktif_dan_rekap_otomatis(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'PAS-IPA-7',
            'nama_ujian'    => 'PAS IPA Terpadu Kelas 7',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 5,
            'jumlah_opsi'   => 5,
            'bobot_benar'   => 2.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        // Akses halaman kunci
        $resKunci = $this->actingAs($this->admin)->get(route('ujian.kunci', $ujian->id));
        $resKunci->assertStatus(200);
        $resKunci->assertSee('Kunci Jawaban: PAS IPA Terpadu Kelas 7');
        $resKunci->assertSee('+ Tempel Kunci Cepat');

        // Update kunci jawaban nomor 1 s.d 5: 1:B, 2:C, 3:A, 4:D, 5:E
        $resUpdate = $this->actingAs($this->admin)->post(route('ujian.update-kunci', $ujian->id), [
            'kunci' => [
                1 => 'B',
                2 => 'C',
                3 => 'A',
                4 => 'D',
                5 => 'E',
            ],
            'bobot' => [
                1 => 2.0,
                2 => 2.0,
                3 => 2.0,
                4 => 2.0,
                5 => 2.0,
            ],
        ]);

        $resUpdate->assertRedirect();
        $this->assertDatabaseHas('ujian_kunci', [
            'ujian_id'      => $ujian->id,
            'nomor_soal'    => 1,
            'kunci_jawaban' => 'B',
        ]);
        $this->assertDatabaseHas('ujian_kunci', [
            'ujian_id'      => $ujian->id,
            'nomor_soal'    => 5,
            'kunci_jawaban' => 'E',
        ]);

        // Verifikasi form submit dengan method PUT (seperti pada form HTML blade) tidak menyebabkan error 405
        $resPut = $this->actingAs($this->admin)->put(route('ujian.update-kunci', $ujian->id), [
            'kunci' => [1 => 'C', 2 => 'D'],
            'bobot' => [1 => 2.0, 2 => 2.0],
        ]);
        $resPut->assertRedirect();
        $this->assertDatabaseHas('ujian_kunci', [
            'ujian_id'      => $ujian->id,
            'nomor_soal'    => 1,
            'kunci_jawaban' => 'C',
        ]);
    }

    public function test_cetak_ljk_a4_memiliki_4_fiducial_markers_dan_qr_code(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'LJK-TEST-01',
            'nama_ujian'    => 'Uji Cetak LJK',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 40,
            'jumlah_opsi'   => 5,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        $res = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujian->id));
        $res->assertStatus(200);

        // Verifikasi elemen cetak LJK A4
        $res->assertSee('Ahmad Santri Uji');
        $res->assertSee('1234567890');
        $res->assertSee('fiducial-marker marker-tl', false);
        $res->assertSee('fiducial-marker marker-tr', false);
        $res->assertSee('fiducial-marker marker-bl', false);
        $res->assertSee('fiducial-marker marker-br', false);
        $res->assertSee('<svg class="qr-svg"', false);
    }

    public function test_omr_scanner_engine_bilinear_and_scoring(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'OMR-TEST-02',
            'nama_ujian'    => 'Simulasi Ujian OMR',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 5,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        // Inisialisasi Kunci: 1:A, 2:B, 3:C, 4:D, 5:A
        foreach ([1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'A'] as $no => $k) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => $k,
                'bobot'         => 1.0,
            ]);
        }

        // Buat file gambar LJK tiruan sintetis (800x1131 px)
        $w = 800;
        $h = 1131;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, $w, $h, $white);

        // Gambar 4 Fiducial Markers pada rasio millimeter template (12mm margin, 10mm size)
        $mLeft = (int)round((12.0 / 210.0) * $w);
        $mTop = (int)round((12.0 / 297.0) * $h);
        $mRight = (int)round(((210.0 - 12.0) / 210.0) * $w);
        $mBottom = (int)round(((297.0 - 12.0) / 297.0) * $h);
        $mSizeW = (int)round((10.0 / 210.0) * $w);
        $mSizeH = (int)round((10.0 / 297.0) * $h);

        // TL, TR, BL, BR
        imagefilledrectangle($img, $mLeft, $mTop, $mLeft + $mSizeW, $mTop + $mSizeH, $black);
        imagefilledrectangle($img, $mRight - $mSizeW, $mTop, $mRight, $mTop + $mSizeH, $black);
        imagefilledrectangle($img, $mLeft, $mBottom - $mSizeH, $mLeft + $mSizeW, $mBottom, $black);
        imagefilledrectangle($img, $mRight - $mSizeW, $mBottom - $mSizeH, $mRight, $mBottom, $black);

        // Ambil koordinat bulatan untuk 5 soal
        $bubbleCoords = LjkTemplateService::getBubbleCoordinates(5, 4);

        // Pusat titik hitam marker untuk transformasi
        $tlX = $mLeft + ($mSizeW / 2);
        $tlY = $mTop + ($mSizeH / 2);
        $trX = $mRight - ($mSizeW / 2);
        $blY = $mBottom - ($mSizeH / 2);

        // Isi jawaban siswa secara buatan:
        // Soal 1 -> A (Benar)
        // Soal 2 -> B (Benar)
        // Soal 3 -> A (Salah, kunci C)
        // Soal 4 -> Kosong
        // Soal 5 -> Isi A dan B (GANDA)
        $answersToFill = [
            1 => ['A'],
            2 => ['B'],
            3 => ['A'],
            4 => [],
            5 => ['A', 'B'], // Ganda
        ];

        foreach ($answersToFill as $no => $letters) {
            foreach ($letters as $letter) {
                if (isset($bubbleCoords[$no][$letter])) {
                    $norm = $bubbleCoords[$no][$letter];
                    $px = (int)round($tlX + ($norm['u'] * ($trX - $tlX)));
                    $py = (int)round($tlY + ($norm['v'] * ($blY - $tlY)));
                    imagefilledellipse($img, $px, $py, 22, 22, $black);
                }
            }
        }

        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_omr_' . uniqid() . '.png';
        imagepng($img, $tempPath);
        imagedestroy($img);

        $this->assertFileExists($tempPath);

        // Jalankan OMR Scanner Service
        $scanner = new OmrScannerService();
        $result = $scanner->processFile($ujian, $tempPath);

        // Hapus file temporary
        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }

        $this->assertTrue($result['total_halaman'] >= 1);
        $this->assertEquals(1, count($result['rincian']));

        $rincian = $result['rincian'][0];
        $this->assertEquals(2, $rincian['jumlah_benar']); // Soal 1 & 2
        $this->assertEquals(2, $rincian['jumlah_salah']); // Soal 3 (salah) & Soal 5 (ganda)
        $this->assertEquals(1, $rincian['jumlah_kosong']); // Soal 4 (kosong)
        $this->assertEquals('perlu_cek_manual', $rincian['status_scan']); // Karena soal 5 GANDA
        $this->assertStringContainsString('ganda', strtolower($rincian['catatan_scan']));
    }

    public function test_koreksi_manual_oleh_guru_via_modal(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'MANUAL-TEST-03',
            'nama_ujian'    => 'Koreksi Manual Test',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 4,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 25.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        foreach ([1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D'] as $no => $k) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => $k,
                'bobot'         => 25.0,
            ]);
        }

        $hasil = UjianHasil::create([
            'ujian_id'      => $ujian->id,
            'siswa_id'      => $this->siswa->id,
            'jawaban_siswa' => [1 => 'A', 2 => 'B', 3 => 'GANDA', 4 => null],
            'jumlah_benar'  => 2,
            'jumlah_salah'  => 1,
            'jumlah_kosong' => 1,
            'nilai_akhir'   => 50.00,
            'status_scan'   => 'perlu_cek_manual',
            'catatan_scan'  => 'Soal 3 terdeteksi ganda',
            'waktu_scan'    => now(),
        ]);

        // Guru melakukan koreksi manual nomor 3 menjadi 'C' (Benar)
        $res = $this->actingAs($this->admin)->postJson(
            route('ujian.update-hasil-manual', [$ujian->id, $hasil->id]),
            [
                'nomor_soal' => 3,
                'jawaban'    => 'C',
            ]
        );

        $res->assertStatus(200);
        $res->assertJson(['success' => true]);

        $hasil->refresh();
        $this->assertEquals('C', $hasil->jawaban_siswa[3]);
        $this->assertEquals(3, $hasil->jumlah_benar);
        $this->assertEquals(0, $hasil->jumlah_salah);
        $this->assertEquals(1, $hasil->jumlah_kosong);
        $this->assertEquals(75.00, (float)$hasil->nilai_akhir);
        $this->assertEquals('valid', $hasil->status_scan);
    }

    public function test_ekspor_hasil_ujian_ke_excel(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'EXP-TEST-04',
            'nama_ujian'    => 'Ujian Ekspor Excel',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 10,
            'jumlah_opsi'   => 5,
            'bobot_benar'   => 10.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        UjianHasil::create([
            'ujian_id'      => $ujian->id,
            'siswa_id'      => $this->siswa->id,
            'jawaban_siswa' => [1 => 'A'],
            'jumlah_benar'  => 10,
            'jumlah_salah'  => 0,
            'jumlah_kosong' => 0,
            'nilai_akhir'   => 100.00,
            'status_scan'   => 'valid',
            'catatan_scan'  => 'Sempurna',
            'waktu_scan'    => now(),
        ]);

        $res = $this->actingAs($this->admin)->get(route('ujian.export-excel', $ujian->id));
        $res->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', $res->headers->get('content-type'));
    }

    public function test_submenu_soal_ujian_dan_template_download(): void
    {
        // 1. Halaman Soal Ujian
        $res = $this->actingAs($this->admin)->get(route('ujian.soal'));
        $res->assertStatus(200);
        $res->assertSee('Soal Ujian');
        $res->assertSee('Unduh Template Word (.docx)');

        // 2. Unduh template Word (.docx)
        $resTemplate = $this->actingAs($this->admin)->get(route('ujian.download-template'));
        $resTemplate->assertStatus(200);
        $this->assertStringContainsString('wordprocessingml.document', $resTemplate->headers->get('content-type'));
    }

    public function test_submenu_ljk_dan_peraturan(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'LJK-SUB-01',
            'nama_ujian'    => 'Uji Submenu LJK',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 25,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        // 1. Halaman LJK
        $res = $this->actingAs($this->admin)->get(route('ujian.ljk'));
        $res->assertStatus(200);
        $res->assertSee('Cetak Lembar Jawab Komputer (LJK)');

        // 2. Update Peraturan Ujian
        $resPeraturan = $this->actingAs($this->admin)->post(route('ujian.update-peraturan', $ujian->id), [
            'peraturan_ujian' => "1. Berdoalah sebelum mengerjakan.\n2. Dilarang berbuat curang.",
        ]);
        $resPeraturan->assertRedirect();
        $this->assertDatabaseHas('ujian', [
            'id'              => $ujian->id,
            'peraturan_ujian' => "1. Berdoalah sebelum mengerjakan.\n2. Dilarang berbuat curang.",
        ]);
    }

    public function test_submenu_sesi_ujian_dan_proyektor_fullscreen(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'SESI-SUB-01',
            'nama_ujian'    => 'Uji Sesi Proyektor',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 5,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        // 1. Halaman pemilihan sesi ujian
        $res = $this->actingAs($this->admin)->get(route('ujian.sesi'));
        $res->assertStatus(200);
        $res->assertSee('Persiapan Sesi Ujian di Kelas');
        $res->assertSee('Mulai Sesi Ujian');

        // 2. Mode Proyektor Full Screen
        $resProyektor = $this->actingAs($this->admin)->get(route('ujian.proyektor', $ujian->id));
        $resProyektor->assertStatus(200);
        $resProyektor->assertSee('Uji Sesi Proyektor');
    }

    public function test_submenu_nilai_dan_analisis_butir_soal(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'NILAI-SUB-01',
            'nama_ujian'    => 'Uji Analisis Soal',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 2,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 50.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        UjianKunci::create(['ujian_id' => $ujian->id, 'nomor_soal' => 1, 'kunci_jawaban' => 'A', 'bobot' => 50.0]);
        UjianKunci::create(['ujian_id' => $ujian->id, 'nomor_soal' => 2, 'kunci_jawaban' => 'B', 'bobot' => 50.0]);

        UjianHasil::create([
            'ujian_id'      => $ujian->id,
            'siswa_id'      => $this->siswa->id,
            'jawaban_siswa' => [1 => 'A', 2 => 'C'],
            'jumlah_benar'  => 1,
            'jumlah_salah'  => 1,
            'jumlah_kosong' => 0,
            'nilai_akhir'   => 50.00,
            'status_scan'   => 'valid',
            'waktu_scan'    => now(),
        ]);

        // Akses menu nilai
        $resNilai = $this->actingAs($this->admin)->get(route('ujian.nilai', ['ujian_id' => $ujian->id]));
        $resNilai->assertStatus(200);
        $resNilai->assertSee('Daftar Nilai Siswa');
        $resNilai->assertSee('Analisis Butir Soal');

        // Analisis butir soal accessor
        $analisis = $ujian->analisis_soal;
        $this->assertEquals(1, $analisis[1]['jumlah_benar']);
        $this->assertEquals(0, $analisis[1]['jumlah_salah']);
        $this->assertEquals(100.0, $analisis[1]['persen_benar']);
        $this->assertEquals('Mudah', $analisis[1]['tingkat_kesukaran']);

        $this->assertEquals(0, $analisis[2]['jumlah_benar']);
        $this->assertEquals(1, $analisis[2]['jumlah_salah']);
        $this->assertEquals(0.0, $analisis[2]['persen_benar']);
        $this->assertEquals('Sukar', $analisis[2]['tingkat_kesukaran']);
    }

    public function test_process_scan_per_halaman_dengan_qr_payload_dan_kalibrasi_header_dinamis(): void
    {
        // Buat siswa kedua yang secara alfabetis berada di urutan belakang (memastikan QR payload diprioritaskan)
        $siswaKedua = Siswa::create([
            'nama_lengkap'  => 'Zaki Nova Mutthalib',
            'nisn'          => '9998887776',
            'jenis_kelamin' => 'L',
            'kelas'         => $this->kelas->nama_kelas,
            'lembaga'       => 'SMP',
        ]);

        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-202611-099',
            'nama_ujian'    => 'SAS Informatika Kalibrasi',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 10,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 10.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        for ($no = 1; $no <= 10; $no++) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => 'C',
                'bobot'         => 10.0,
            ]);
        }

        // Render LJK simulasi A4 (1240 x 1754 px) dengan marker abu-abu gelap & bar header hitam bergeser +8mm ke bawah
        $w = 1240;
        $h = 1754;
        $img = imagecreatetruecolor($w, $h);
        $paper = imagecolorallocate($img, 245, 245, 245);
        $markerColor = imagecolorallocate($img, 65, 65, 65); // Abu-abu gelap seperti hasil scan printer laser
        $headerBlack = imagecolorallocate($img, 30, 30, 30);
        $pencilFill = imagecolorallocate($img, 55, 55, 55);
        $bubbleRing = imagecolorallocate($img, 140, 140, 140);
        imagefilledrectangle($img, 0, 0, $w, $h, $paper);

        // 4 Fiducial Markers (10x10mm pada margin 12mm)
        $mmToPxX = $w / 210.0;
        $mmToPxY = $h / 297.0;
        $mSizeW = (int) round(10.0 * $mmToPxX);
        $mSizeH = (int) round(10.0 * $mmToPxY);
        $tlLeft = (int) round(12.0 * $mmToPxX);
        $tlTop  = (int) round(12.0 * $mmToPxY);
        $trLeft = (int) round(188.0 * $mmToPxX);
        $blTop  = (int) round(275.0 * $mmToPxY);

        imagefilledrectangle($img, $tlLeft, $tlTop, $tlLeft + $mSizeW, $tlTop + $mSizeH, $markerColor);
        imagefilledrectangle($img, $trLeft, $tlTop, $trLeft + $mSizeW, $tlTop + $mSizeH, $markerColor);
        imagefilledrectangle($img, $tlLeft, $blTop, $tlLeft + $mSizeW, $blTop + $mSizeH, $markerColor);
        imagefilledrectangle($img, $trLeft, $blTop, $trLeft + $mSizeW, $blTop + $mSizeH, $markerColor);

        $tlCx = $tlLeft + ($mSizeW / 2.0);
        $tlCy = $tlTop + ($mSizeH / 2.0);
        $refW = ($trLeft + ($mSizeW / 2.0)) - $tlCx;
        $refH = ($blTop + ($mSizeH / 2.0)) - $tlCy;

        // Pergeseran vertikal +8mm (simulasi kotak peraturan ujian yang lebih panjang)
        $shiftMm = 8.0;
        $deltaV = $shiftMm / LjkTemplateService::REF_HEIGHT_MM;

        // Gambar bar hitam header kolom (.omr-col-header tinggi 5mm) di atas grid yang bergeser +8mm
        $headerBottomV = LjkTemplateService::getNominalHeaderBottomV() + $deltaV;
        $headerTopV = $headerBottomV - (5.0 / LjkTemplateService::REF_HEIGHT_MM);
        foreach (LjkTemplateService::getColumnHeaderBands(10) as $band) {
            $hx1 = (int) round($tlCx + $band['u1'] * $refW);
            $hx2 = (int) round($tlCx + $band['u2'] * $refW);
            $hy1 = (int) round($tlCy + $headerTopV * $refH);
            $hy2 = (int) round($tlCy + $headerBottomV * $refH);
            imagefilledrectangle($img, $hx1, $hy1, $hx2, $hy2, $headerBlack);
        }

        // Gambar bulatan kosong untuk semua opsi dan hitamkan opsi C untuk seluruh 10 soal
        $bubbleCoords = LjkTemplateService::getBubbleCoordinates(10, 4);
        $diam = (int) round(4.5 * $mmToPxX);
        foreach ($bubbleCoords as $no => $opsiList) {
            foreach ($opsiList as $opsi => $coord) {
                $px = (int) round($tlCx + ($coord['u'] * $refW));
                $py = (int) round($tlCy + (($coord['v'] + $deltaV) * $refH));
                imageellipse($img, $px, $py, $diam, $diam, $bubbleRing);
                if ($opsi === 'C') {
                    imagefilledellipse($img, $px, $py, $diam - 4, $diam - 4, $pencilFill);
                }
            }
        }

        $tmpJpg = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_scan_ljk_' . uniqid() . '.jpg';
        imagejpeg($img, $tmpJpg, 85);
        imagedestroy($img);

        $uploadedFile = new \Illuminate\Http\UploadedFile($tmpJpg, 'ljk_page_1.jpg', 'image/jpeg', null, true);
        $qrPayload = LjkTemplateService::makeQrPayload($ujian, $siswaKedua);

        $response = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujian->id), [
            'file_scan'   => $uploadedFile,
            'page_number' => 1,
            'qr_payload'  => $qrPayload,
        ]);

        @unlink($tmpJpg);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_halaman', 1)
            ->assertJsonPath('data.berhasil', 1)
            ->assertJsonPath('data.rincian.0.siswa_id', $siswaKedua->id)
            ->assertJsonPath('data.rincian.0.nama_siswa', 'Zaki Nova Mutthalib')
            ->assertJsonPath('data.rincian.0.jumlah_benar', 10)
            ->assertJsonPath('data.rincian.0.nilai_akhir', 100);
    }

    public function test_process_scan_tanpa_qr_tidak_keliru_menetapkan_siswa_pertama_abjad_dan_bisa_diassign_manual(): void
    {
        $siswaPertama = Siswa::create([
            'nama_lengkap' => 'Abdillah Wakhidul Akhir',
            'kelas'        => $this->kelas->nama_kelas,
        ]);
        $siswaNova = Siswa::create([
            'nama_lengkap' => 'Nova Abdul Mutthalib',
            'kelas'        => $this->kelas->nama_kelas,
        ]);

        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-TEST-NOVA',
            'nama_ujian'    => 'Ujian Tanpa Fallback Abjad',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 5,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 20.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        for ($no = 1; $no <= 5; $no++) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => 'A',
                'bobot'         => 20.0,
            ]);
        }

        $w = 1200; $h = 1700;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        // 4 Fiducial markers
        imagefilledrectangle($img, 65, 65, 125, 125, $black);
        imagefilledrectangle($img, $w - 125, 65, $w - 65, 125, $black);
        imagefilledrectangle($img, 65, $h - 125, 125, $h - 65, $black);
        imagefilledrectangle($img, $w - 125, $h - 125, $w - 65, $h - 65, $black);

        $tmpJpg = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_nova_ljk_' . uniqid() . '.jpg';
        imagejpeg($img, $tmpJpg, 85);
        imagedestroy($img);

        $uploadedFile = new \Illuminate\Http\UploadedFile($tmpJpg, 'ljk_nova.jpg', 'image/jpeg', null, true);

        // Scan tanpa QR payload (misal QR tidak terbaca)
        $response = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujian->id), [
            'file_scan'   => $uploadedFile,
            'page_number' => 1,
            'qr_payload'  => null,
        ]);

        @unlink($tmpJpg);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rincian.0.siswa_id', null) // Tidak boleh otomatis mengambil Abdillah Wakhidul Akhir
            ->assertJsonPath('data.rincian.0.status_scan', 'perlu_cek_manual');

        // Pastikan Abdillah TIDAK mendapat record hasil ujian palsu
        $this->assertDatabaseMissing('ujian_hasil', [
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswaPertama->id,
        ]);

        // Guru melakukan penetapan nama siswa manual ke Nova Abdul Mutthalib
        $assignRes = $this->actingAs($this->admin)->postJson(route('ujian.assign-hasil-siswa', $ujian->id), [
            'siswa_id' => $siswaNova->id,
            'jawaban'  => [1 => 'A', 2 => 'A', 3 => 'A', 4 => 'A', 5 => 'A'],
        ]);

        $assignRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.siswa_id', $siswaNova->id)
            ->assertJsonPath('data.nama_siswa', 'Nova Abdul Mutthalib');

        $this->assertDatabaseHas('ujian_hasil', [
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswaNova->id,
        ]);
    }

    public function test_pilihan_cetak_ljk_qrcode_atau_barcode_1d_dan_deteksi_barcode_serta_ocr(): void
    {
        $siswaPertama = Siswa::create([
            'nama_lengkap' => 'Abdillah Wakhidul Akhir',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);
        $siswaNova = Siswa::create([
            'nama_lengkap' => 'NOVA ABDUL MUTTHALIB',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);

        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-202611-001',
            'nama_ujian'    => 'SAS Informatika',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 5,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 20.0,
            'tanggal_ujian' => now()->format('Y-m-d'),
            'status'        => 'aktif',
        ]);

        for ($no = 1; $no <= 5; $no++) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => 'A',
                'bobot'         => 20.0,
            ]);
        }

        // 1. Uji cetak LJK mode QR Code (Barcode disembunyikan)
        $resQr = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', ['ujian' => $ujian->id, 'tipe_kode' => 'qr']));
        $resQr->assertStatus(200);
        $resQr->assertSee('code-view-qr" style="width:28mm; height:28mm; display:flex;', false);
        $resQr->assertSee('code-view-barcode" style="width:42mm; height:20mm; display:none;', false);

        // 2. Uji cetak LJK mode Barcode 1D (QR Code disembunyikan)
        $resBc = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', ['ujian' => $ujian->id, 'tipe_kode' => 'barcode']));
        $resBc->assertStatus(200);
        $resBc->assertSee('code-view-qr" style="width:28mm; height:28mm; display:none;', false);
        $resBc->assertSee('code-view-barcode" style="width:42mm; height:20mm; display:flex;', false);
        $resBc->assertSee('<svg class="barcode-svg"', false);

        // 3. Uji pemindaian lembar LJK yang memiliki Barcode 1D (tanpa client qr_payload)
        $w = 1400; $h = 1925;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        // 4 Fiducial markers (TL: 72,104; TR: 1215,104; BL: 72,1802; BR: 1215,1802)
        imagefilledrectangle($img, 42, 74, 102, 134, $black);
        imagefilledrectangle($img, 1185, 74, 1245, 134, $black);
        imagefilledrectangle($img, 42, 1772, 102, 1832, $black);
        imagefilledrectangle($img, 1185, 1772, 1245, 1832, $black);

        // Gambar Barcode 1D (Code 128B) di area kotak identitas kanan atas (u: 0.72..0.92, v: 0.02..0.08)
        $barcodePayload = LjkTemplateService::makeBarcodePayload($ujian, $siswaNova);
        $bars = \App\Services\Omr\QrCodeGenerator::encodeCode128B($barcodePayload);
        $bcStartX = 910;
        $bcStartY = 145;
        $bcHeight = 70;
        $scaleBar = 1;
        foreach ($bars as $bIdx => $isDark) {
            if ($isDark) {
                imagefilledrectangle($img, $bcStartX + ($bIdx * $scaleBar), $bcStartY, $bcStartX + (($bIdx + 1) * $scaleBar) - 1, $bcStartY + $bcHeight, $black);
            }
        }

        $tmpBcJpg = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_bc_ljk_' . uniqid() . '.jpg';
        imagejpeg($img, $tmpBcJpg, 92);
        imagedestroy($img);

        $uploadedBcFile = new \Illuminate\Http\UploadedFile($tmpBcJpg, 'ljk_barcode.jpg', 'image/jpeg', null, true);
        $scanRes = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujian->id), [
            'file_scan'   => $uploadedBcFile,
            'page_number' => 1,
            'qr_payload'  => null,
        ]);
        @unlink($tmpBcJpg);

        $scanRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rincian.0.siswa_id', $siswaNova->id)
            ->assertJsonPath('data.rincian.0.nama_siswa', 'NOVA ABDUL MUTTHALIB');
    }

    public function test_ujian_pg_dan_essay_bobot_persen_dan_validasi(): void
    {
        // 1. Gagal jika total bobot PG + Essay != 100%
        $badRes = $this->actingAs($this->admin)->post(route('ujian.store'), [
            'kode_ujian'          => 'UJN-ESSAY-BAD',
            'nama_ujian'          => 'Ujian Bobot Salah',
            'mapel_id'            => $this->mapel->id,
            'kelas_id'            => $this->kelas->id,
            'guru_id'             => $this->admin->id,
            'jumlah_soal'         => 25,
            'jumlah_soal_essay'   => 5,
            'jumlah_opsi'         => 4,
            'bobot_benar'         => 1,
            'bobot_pg'            => 60,
            'bobot_essay'         => 20,
            'timer_default'       => 90,
            'timer_essay_default' => 180,
            'tanggal_ujian'       => now()->toDateString(),
            'status'              => 'draft',
        ]);
        $badRes->assertSessionHasErrors('bobot_essay');

        // 2. Sukses buat ujian PG + Essay dengan bobot 70% / 30%
        $okRes = $this->actingAs($this->admin)->post(route('ujian.store'), [
            'kode_ujian'          => 'UJN-ESSAY-001',
            'nama_ujian'          => 'PAS Fiqih PG & Essay',
            'mapel_id'            => $this->mapel->id,
            'kelas_id'            => $this->kelas->id,
            'guru_id'             => $this->admin->id,
            'jumlah_soal'         => 25,
            'jumlah_soal_essay'   => 5,
            'jumlah_opsi'         => 4,
            'bobot_benar'         => 1,
            'bobot_pg'            => 70,
            'bobot_essay'         => 30,
            'timer_default'       => 90,
            'timer_essay_default' => 240,
            'tanggal_ujian'       => now()->toDateString(),
            'status'              => 'aktif',
        ]);
        $okRes->assertRedirect();

        $ujian = Ujian::where('kode_ujian', 'UJN-ESSAY-001')->firstOrFail();
        $this->assertSame(25, $ujian->jumlah_soal);
        $this->assertSame(5, $ujian->jumlah_soal_essay);
        $this->assertEquals(70.0, (float) $ujian->bobot_pg);
        $this->assertEquals(30.0, (float) $ujian->bobot_essay);
        $this->assertSame(240, $ujian->timer_essay_default);
        $this->assertSame(25, $ujian->kuncis()->count());

        // 3. Sukses buat ujian khusus Essay saja (0 PG + 5 Essay => otomatis bobot 0 / 100)
        $essayOnlyRes = $this->actingAs($this->admin)->post(route('ujian.store'), [
            'kode_ujian'          => 'UJN-ESSAY-ONLY',
            'nama_ujian'          => 'Ujian Uraian Khusus',
            'mapel_id'            => $this->mapel->id,
            'kelas_id'            => $this->kelas->id,
            'guru_id'             => $this->admin->id,
            'jumlah_soal'         => 0,
            'jumlah_soal_essay'   => 5,
            'jumlah_opsi'         => 4,
            'bobot_benar'         => 1,
            'tanggal_ujian'       => now()->toDateString(),
            'status'              => 'aktif',
        ]);
        $essayOnlyRes->assertRedirect(route('ujian.soal'));

        $ujianOnly = Ujian::where('kode_ujian', 'UJN-ESSAY-ONLY')->firstOrFail();
        $this->assertEquals(0.0, (float) $ujianOnly->bobot_pg);
        $this->assertEquals(100.0, (float) $ujianOnly->bobot_essay);
        $this->assertSame(0, $ujianOnly->kuncis()->count());
    }

    public function test_upload_word_gabungan_pg_dan_essay_serta_proyektor_per_soal(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-WORD-ESSAY',
            'nama_ujian'    => 'Ujian Word PG + Essay',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 10,
            'jumlah_opsi'   => 5,
            'bobot_benar'   => 1,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // Template Word resmi kini berisi 3 soal PG + 2 soal Essay ([ESSAY])
        $parser = new \App\Services\Omr\WordQuestionParserService();
        $docxPath = $parser->generateTemplateDocx();
        $uploadedDocx = new \Illuminate\Http\UploadedFile(
            $docxPath,
            'template_pg_essay.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        $res = $this->actingAs($this->admin)->post(route('ujian.upload-word', $ujian->id), [
            'file_word'      => $uploadedDocx,
            'timer_per_soal' => 75,
            'timer_essay'    => 200,
        ]);
        @unlink($docxPath);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame(3, $ujian->jumlah_soal);
        $this->assertSame(2, $ujian->jumlah_soal_essay);
        $this->assertEquals(70.0, (float) $ujian->bobot_pg);
        $this->assertEquals(30.0, (float) $ujian->bobot_essay);

        $pgSoals = $ujian->soalsPg()->get();
        $essaySoals = $ujian->soalsEssay()->get();
        $this->assertCount(3, $pgSoals);
        $this->assertCount(2, $essaySoals);
        $this->assertStringContainsString('hikmah menuntut ilmu', $essaySoals[0]->pertanyaan);
        $this->assertNotEmpty($essaySoals[0]->pedoman_jawaban);
        $this->assertSame(180, $essaySoals[0]->timer_detik); // dari baris "Timer: 180 detik" pada template

        // Proyektor harus memuat 3 PG lalu 2 Essay secara berurutan per soal
        $proyektorRes = $this->actingAs($this->admin)->get(route('ujian.proyektor', $ujian->id));
        $proyektorRes->assertStatus(200);
        $proyektorRes->assertSee('"tipe_soal":"pg"', false);
        $proyektorRes->assertSee('"tipe_soal":"essay"', false);
        $proyektorRes->assertSee('SOAL ESSAY NOMOR', false);
    }

    public function test_cetak_ljk_essay_1_halaman_dan_otomatis_tambah_halaman_belakang(): void
    {
        Siswa::create([
            'nama_lengkap' => 'Ahmad Fauzi',
            'nisn'         => '1234567890',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);

        // Kasus A: 25 PG + 4 Essay => muat dalam 1 halaman A4 (tanpa halaman belakang)
        $ujianSatuHal = Ujian::create([
            'kode_ujian'        => 'UJN-LJK-1HAL',
            'nama_ujian'        => 'Ujian 1 Halaman',
            'mapel_id'          => $this->mapel->id,
            'kelas_id'          => $this->kelas->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 25,
            'jumlah_soal_essay' => 4,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        $layout1 = LjkTemplateService::calculateEssayLayout(25, 4);
        $this->assertSame(1, $layout1['total_pages_per_siswa']);
        $this->assertSame([1, 2, 3, 4], $layout1['page1_numbers']);
        $this->assertEmpty($layout1['extra_pages']);

        $res1 = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianSatuHal->id));
        $res1->assertStatus(200);
        $res1->assertSee('BAGIAN II — JAWABAN ESSAY / URAIAN');
        $res1->assertDontSee('LANJUTAN JAWABAN ESSAY / URAIAN');

        // Kasus B: 40 PG + 8 Essay => Halaman 1 muat 1..5 (atau 1..4 khusus Matematika), sisanya otomatis tambah halaman belakang!
        $ujianDuaHal = Ujian::create([
            'kode_ujian'        => 'UJN-LJK-2HAL',
            'nama_ujian'        => 'Ujian 2 Halaman Otomatis',
            'mapel_id'          => $this->mapel->id,
            'kelas_id'          => $this->kelas->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 40,
            'jumlah_soal_essay' => 8,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1,
            'bobot_pg'          => 60,
            'bobot_essay'       => 40,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        $layout2 = LjkTemplateService::calculateEssayLayout(40, 8);
        $this->assertSame(2, $layout2['total_pages_per_siswa']);
        $this->assertSame([1, 2, 3, 4, 5], $layout2['page1_numbers']);
        $this->assertCount(1, $layout2['extra_pages']);
        $this->assertSame([6, 7, 8], $layout2['extra_pages'][0]['numbers']);

        // Kasus C: 30 PG + 5 Essay (mis. Bahasa Jawa) & 40 PG + 5 Essay harus muat rapi dalam 1 halaman A4 (nomor 5 tidak terlempar ke halaman 2)
        $layout30x5 = LjkTemplateService::calculateEssayLayout(30, 5, 'Bahasa Jawa');
        $this->assertSame(1, $layout30x5['total_pages_per_siswa']);
        $this->assertSame([1, 2, 3, 4, 5], $layout30x5['page1_numbers']);
        $this->assertEmpty($layout30x5['extra_pages']);

        $layout40x5 = LjkTemplateService::calculateEssayLayout(40, 5, 'Bahasa Jawa');
        $this->assertSame(1, $layout40x5['total_pages_per_siswa']);
        $this->assertSame([1, 2, 3, 4, 5], $layout40x5['page1_numbers']);
        $this->assertEmpty($layout40x5['extra_pages']);

        $res2 = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianDuaHal->id));
        $res2->assertStatus(200);
        $res2->assertSee('BAGIAN II — JAWABAN ESSAY / URAIAN');
        $res2->assertSee('LANJUTAN JAWABAN ESSAY / URAIAN');
        $res2->assertSee('Halaman 2 dari 2');
    }

    public function test_input_manual_dan_upload_excel_nilai_essay_dengan_bobot_persen(): void
    {
        $siswa1 = Siswa::create([
            'nama_lengkap' => 'Budi Santoso',
            'nisn'         => '0011223344',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);
        $siswa2 = Siswa::create([
            'nama_lengkap' => 'Siti Aminah',
            'nisn'         => '0055667788',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);

        $ujian = Ujian::create([
            'kode_ujian'        => 'UJN-SCORE-ESSAY',
            'nama_ujian'        => 'Ujian Gabungan Matematika',
            'mapel_id'          => $this->mapel->id,
            'kelas_id'          => $this->kelas->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 5,
            'jumlah_soal_essay' => 3,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 20,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        for ($no = 1; $no <= 5; $no++) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => 'A',
                'bobot'         => 20,
            ]);
        }

        // Siswa 1 sudah punya hasil scan OMR PG = 80 (4 benar dari 5)
        $hasil1 = UjianHasil::create([
            'ujian_id'      => $ujian->id,
            'siswa_id'      => $siswa1->id,
            'jawaban_siswa' => [1 => 'A', 2 => 'A', 3 => 'A', 4 => 'A', 5 => 'B'],
            'jumlah_benar'  => 4,
            'jumlah_salah'  => 1,
            'jumlah_kosong' => 0,
            'nilai_pg'      => 80.00,
            'nilai_essay'   => null,
            'nilai_akhir'   => 56.00,
            'status_scan'   => 'valid',
            'waktu_scan'    => now(),
        ]);

        // 1. Input langsung Nilai Essay oleh Guru (siswa1 = 90 => 80*0.7 + 90*0.3 = 83.0)
        $saveRes = $this->actingAs($this->admin)->post(route('ujian.save-essay', $ujian->id), [
            'nilai_essay' => [
                $siswa1->id => '90',
                $siswa2->id => '',
            ],
        ]);
        $saveRes->assertRedirect(route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay']));
        $saveRes->assertSessionHas('success');

        $hasil1->refresh();
        $this->assertEquals(80.0, (float) $hasil1->nilai_pg);
        $this->assertEquals(90.0, (float) $hasil1->nilai_essay);
        $this->assertEquals(83.0, (float) $hasil1->nilai_akhir);

        // 2. Unduh Template Excel Nilai Essay
        $tplRes = $this->actingAs($this->admin)->get(route('ujian.template-essay', $ujian->id));
        $tplRes->assertStatus(200);

        // 3. Upload Excel Nilai Essay (.xlsx): siswa1 = 100, siswa2 = 80
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['ID Siswa', 'NISN', 'Nama Siswa', 'Nilai PG', 'Nilai Essay (0-100)'],
            [$siswa1->id, $siswa1->nisn, $siswa1->nama_lengkap, 80, 100],
            [$siswa2->id, $siswa2->nisn, $siswa2->nama_lengkap, '', 80],
        ], null, 'A1');

        $tmpXlsx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'upload_essay_' . uniqid() . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmpXlsx);

        $uploadedXlsx = new \Illuminate\Http\UploadedFile(
            $tmpXlsx,
            'nilai_essay.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $uploadRes = $this->actingAs($this->admin)->post(route('ujian.upload-essay', $ujian->id), [
            'file_essay' => $uploadedXlsx,
        ]);
        @unlink($tmpXlsx);

        $uploadRes->assertRedirect(route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay']));
        $uploadRes->assertSessionHas('success');

        $hasil1->refresh();
        $this->assertEquals(80.0, (float) $hasil1->nilai_pg);
        $this->assertEquals(100.0, (float) $hasil1->nilai_essay);
        $this->assertEquals(86.0, (float) $hasil1->nilai_akhir); // 80*0.7 + 100*0.3

        $hasil2 = UjianHasil::where('ujian_id', $ujian->id)->where('siswa_id', $siswa2->id)->firstOrFail();
        $this->assertEquals(0.0, (float) $hasil2->nilai_pg);
        $this->assertEquals(80.0, (float) $hasil2->nilai_essay);
        $this->assertEquals(24.0, (float) $hasil2->nilai_akhir); // 0*0.7 + 80*0.3

        // 4. Koreksi manual PG (ubah no. 5 jadi 'A' => PG jadi 100) TIDAK menghapus nilai essay (tetap 100) => Nilai Akhir = 100
        $manualRes = $this->actingAs($this->admin)->post(route('ujian.update-hasil-manual', [$ujian->id, $hasil1->id]), [
            'siswa_id' => $siswa1->id,
            'jawaban'  => [1 => 'A', 2 => 'A', 3 => 'A', 4 => 'A', 5 => 'A'],
        ]);
        $manualRes->assertRedirect(route('ujian.hasil', $ujian->id));

        $hasil1->refresh();
        $this->assertEquals(100.0, (float) $hasil1->nilai_pg);
        $this->assertEquals(100.0, (float) $hasil1->nilai_essay);
        $this->assertEquals(100.0, (float) $hasil1->nilai_akhir);

        // 5. Rekap Nilai & Export Excel berjalan mulus
        $hasilPage = $this->actingAs($this->admin)->get(route('ujian.hasil', $ujian->id));
        $hasilPage->assertStatus(200);
        $hasilPage->assertSee('Nilai PG (70%)');
        $hasilPage->assertSee('Nilai Essay (30%)');

        $exportRes = $this->actingAs($this->admin)->get(route('ujian.export-excel', $ujian->id));
        $exportRes->assertStatus(200);
    }

    public function test_upload_word_mime_zip_dan_autonumbering_word_serta_shift_enter(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-WORD-REAL',
            'nama_ujian'    => 'PAS "Ganjil" Bahasa Indonesia',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 2,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // Bangun .docx realistis ala Microsoft Word:
        // - Memiliki word/numbering.xml (auto-numbering 1, 2 & auto-lettering A, B, C, D tanpa teks "1."/"A." di <w:t>)
        // - Memiliki self-closing <w:p/> dan <w:br/> (Shift+Enter)
        // - Memiliki angka desimal "3.5" dan "1.500" di dalam soal agar tidak terpotong menjadi nomor soal palsu
        // - Memiliki bagian [ESSAY] dengan auto-numbering
        $tmpDocx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'word_autonum_' . uniqid() . '.docx';
        $zip = new \ZipArchive();
        $zip->open($tmpDocx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
    <Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>
</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>');
        $zip->addFromString('word/numbering.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:abstractNum w:abstractNumId="1">
        <w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="decimal"/></w:lvl>
        <w:lvl w:ilvl="1"><w:start w:val="1"/><w:numFmt w:val="upperLetter"/></w:lvl>
    </w:abstractNum>
    <w:num w:numId="1"><w:abstractNumId w:val="1"/></w:num>
</w:numbering>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:body>
        <w:p/>
        <w:p>
            <w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>
            <w:r><w:t>Harga sebuah buku adalah Rp 1.500 dan pensil 3.5 kali lipatnya.</w:t><w:br/><w:t>Berapakah nilai yang benar?</w:t></w:r>
        </w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Pilihan Pertama</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Pilihan Kedua</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Pilihan Ketiga</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Pilihan Keempat</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: B</w:t></w:r></w:p>
        <w:p/>
        <w:p>
            <w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>
            <w:r><w:t>Ibukota Provinsi Jawa Timur adalah...</w:t><w:br/><w:t>A. Bandung</w:t><w:br/><w:t>B. Surabaya</w:t><w:br/><w:t>C. Medan</w:t><w:br/><w:t>D. Semarang</w:t><w:br/><w:t>Kunci Jawaban: B</w:t></w:r>
        </w:p>
        <w:p><w:r><w:t>[ESSAY]</w:t></w:r></w:p>
        <w:p>
            <w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>
            <w:r><w:t>Jelaskan manfaat membaca buku setiap hari!</w:t></w:r>
        </w:p>
    </w:body>
</w:document>');
        $zip->close();

        // Simulasikan MIME type application/zip (sering terjadi di server Linux libmagic)
        $uploadedZipMime = new \Illuminate\Http\UploadedFile(
            $tmpDocx,
            'soal_real_word.docx',
            'application/zip',
            null,
            true
        );

        $res = $this->actingAs($this->admin)->post(route('ujian.upload-word', $ujian->id), [
            'file_word'      => $uploadedZipMime,
            'timer_per_soal' => 90,
            'timer_essay'    => 180,
        ]);
        @unlink($tmpDocx);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame(2, $ujian->jumlah_soal);
        $this->assertSame(1, $ujian->jumlah_soal_essay);

        $pg = $ujian->soalsPg()->get();
        $this->assertCount(2, $pg);
        $this->assertSame('Pilihan Pertama', $pg[0]->opsi_a);
        $this->assertSame('Pilihan Kedua', $pg[0]->opsi_b);
        $this->assertSame('B', $pg[0]->kunci_jawaban);
        $this->assertSame('Surabaya', $pg[1]->opsi_b);
        $this->assertSame('B', $pg[1]->kunci_jawaban);

        $essay = $ujian->soalsEssay()->get();
        $this->assertCount(1, $essay);
        $this->assertStringContainsString('manfaat membaca buku', $essay[0]->pertanyaan);

        // Pastikan file .doc (format lama) menghasilkan pesan error informatif di session('error')
        $fakeDoc = \Illuminate\Http\UploadedFile::fake()->create('soal_lama.doc', 20, 'application/msword');
        $docRes = $this->actingAs($this->admin)->post(route('ujian.upload-word', $ujian->id), [
            'file_word' => $fakeDoc,
        ]);
        $docRes->assertRedirect();
        $docRes->assertSessionHas('error');
    }

    public function test_pengaturan_jam_sesi_ujian_cetak_nomor_meja_dan_perbaikan_sesi_ujian(): void
    {
        // Buat data TimeSlot dummy (seperti di produksi yang menyebabkan Jam Ke-0 ( - ) berulang)
        \App\Models\TimeSlot::create([
            'jenjang'       => 'SMP',
            'hari'          => 'Senin',
            'jam_ke'        => 0,
            'waktu_mulai'   => '07:00',
            'waktu_selesai' => '07:30',
            'is_break'      => true,
            'is_active'     => true,
        ]);

        // Siswa aktif pada kelas ini & kelas lain
        Siswa::create([
            'nama_lengkap' => 'Zaki Pratama',
            'nisn'         => '1111222233',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Aisyah Putri',
            'nisn'         => '4444555566',
            'kelas'        => $this->kelas->nama_kelas,
            'status'       => 'aktif',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Siswa Kelas Lain',
            'nisn'         => '9999888877',
            'kelas'        => '9Z',
            'status'       => 'aktif',
        ]);

        // 1. Halaman Soal Ujian menampilkan tab Pengaturan
        $soalRes = $this->actingAs($this->admin)->get(route('ujian.soal'));
        $soalRes->assertStatus(200);
        $soalRes->assertSee(route('ujian.pengaturan'), false);
        $soalRes->assertSee('Pengaturan');

        // 2. Buka halaman Pengaturan Ujian & tambah Jam Sesi Ujian
        $pengaturanRes = $this->actingAs($this->admin)->get(route('ujian.pengaturan'));
        $pengaturanRes->assertStatus(200);
        $pengaturanRes->assertSee('Pengaturan Jam Sesi Ujian');
        $pengaturanRes->assertSee('Cetak Nomor Meja Ujian per Kelas');

        $storeJamRes = $this->actingAs($this->admin)->post(route('ujian.sesi-jam.store'), [
            'nama_sesi'   => 'Sesi Pagi 1',
            'jam_mulai'   => '07:30',
            'jam_selesai' => '09:00',
            'urutan'      => 1,
        ]);
        $storeJamRes->assertRedirect(route('ujian.pengaturan'));
        $storeJamRes->assertSessionHas('success');

        $sesiJam = \App\Models\UjianSesiJam::where('nama_sesi', 'Sesi Pagi 1')->firstOrFail();

        // Update jam sesi
        $updateJamRes = $this->actingAs($this->admin)->put(route('ujian.sesi-jam.update', $sesiJam->id), [
            'nama_sesi'   => 'Sesi 1',
            'jam_mulai'   => '07:30',
            'jam_selesai' => '09:15',
            'urutan'      => 1,
            'is_active'   => 1,
        ]);
        $updateJamRes->assertRedirect(route('ujian.pengaturan'));
        $this->assertSame('09:15', $sesiJam->fresh()->jam_selesai);

        // 3. Halaman Sesi Ujian menggunakan Jam Sesi Ujian yang benar & TIDAK menampilkan "Jam Ke-0 ( - )"
        $sesiRes = $this->actingAs($this->admin)->get(route('ujian.sesi'));
        $sesiRes->assertStatus(200);
        $sesiRes->assertSee('Sesi 1 (07:30 - 09:15)');
        $sesiRes->assertDontSee('Jam Ke-0 ( - )');

        // 4. Cetak Nomor Meja per kelas (urut abjad: Ahmad Santri Uji = 7A-01, Aisyah Putri = 7A-02, Zaki Pratama = 7A-03, Siswa Kelas Lain tidak ikut)
        $cetakMejaRes = $this->actingAs($this->admin)->get(route('ujian.cetak-nomor-meja', [
            'kelas_id'    => $this->kelas->id,
            'judul_ujian' => 'PAS Ganjil 2026',
            'awalan'      => '7A-',
        ]));
        $cetakMejaRes->assertStatus(200);
        $cetakMejaRes->assertSee('PAS Ganjil 2026');
        $cetakMejaRes->assertSee('7A-01');
        $cetakMejaRes->assertSee('7A-02');
        $cetakMejaRes->assertSee('Aisyah Putri');
        $cetakMejaRes->assertSee('Zaki Pratama');
        $cetakMejaRes->assertSee('<div class="meja-student-nisn">1234567890</div>', false);
        $cetakMejaRes->assertDontSee('Kelas:');
        $cetakMejaRes->assertDontSee('Ruang 7A');
        $cetakMejaRes->assertDontSee('NISN:');
        $cetakMejaRes->assertDontSee('Siswa Kelas Lain');

        // 5. Hapus jam sesi berjalan lancar
        $delJamRes = $this->actingAs($this->admin)->delete(route('ujian.sesi-jam.destroy', $sesiJam->id));
        $delJamRes->assertRedirect(route('ujian.pengaturan'));
        $this->assertDatabaseMissing('ujian_sesi_jams', ['id' => $sesiJam->id]);
    }

    public function test_cetak_nomor_ujian_urut_per_kelas_dan_logo_masing_masing_lembaga(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('logos/smp-test.png', 'dummy-smp');
        \Illuminate\Support\Facades\Storage::disk('public')->put('logos/sma-test.png', 'dummy-sma');

        $lembagaSmp = \App\Models\Lembaga::where('kode', 'smp')->firstOrFail();
        $lembagaSmp->update(['logo' => 'logos/smp-test.png']);

        $lembagaSma = \App\Models\Lembaga::where('kode', 'sma')->firstOrFail();
        $lembagaSma->update(['logo' => 'logos/sma-test.png']);

        // Tambah 1 siswa di kelas 7A (total 2 siswa di 7A bersama Ahmad Santri Uji dari setUp)
        Siswa::create([
            'nama_lengkap' => 'Budi Santoso',
            'nisn'         => '2222333344',
            'jenjang'      => 'SMP',
            'kelas'        => '7A',
            'status'       => 'aktif',
        ]);

        // Buat kelas 7B (SMP) dengan 2 siswa
        $kelas7B = Classroom::create([
            'lembaga_id' => $lembagaSmp->id,
            'jenjang'    => 'SMP',
            'nama_kelas' => '7B',
            'tingkat'    => 7,
            'urutan'     => 2,
            'is_active'  => true,
        ]);
        Siswa::create([
            'nama_lengkap' => 'Citra Dewi',
            'nisn'         => '3333444455',
            'jenjang'      => 'SMP',
            'kelas'        => '7B',
            'status'       => 'aktif',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Doni Saputra',
            'nisn'         => '4444555566',
            'jenjang'      => 'SMP',
            'kelas'        => '7B',
            'status'       => 'aktif',
        ]);

        // Buat kelas 10A (SMA) dengan 2 siswa
        $kelas10A = Classroom::create([
            'lembaga_id' => $lembagaSma->id,
            'jenjang'    => 'SMA',
            'nama_kelas' => '10A',
            'tingkat'    => 10,
            'urutan'     => 1,
            'is_active'  => true,
        ]);
        Siswa::create([
            'nama_lengkap' => 'Eka Putra',
            'nisn'         => '5555666677',
            'jenjang'      => 'SMA',
            'kelas'        => '10A',
            'status'       => 'aktif',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Fajar Ramadhan',
            'nisn'         => '6666777788',
            'jenjang'      => 'SMA',
            'kelas'        => '10A',
            'status'       => 'aktif',
        ]);

        // Cetak semua kelas sekaligus
        $res = $this->actingAs($this->admin)->get(route('ujian.cetak-nomor-meja', [
            'kelas_id'    => 'all',
            'judul_ujian' => 'PAS GANJIL 2026',
        ]));

        $res->assertStatus(200);
        $html = $res->getContent();

        // Kelas 7A urut 1..2, kelas 7B reset 1..2, kelas 10A reset 1..2
        $res->assertSee('data-kelas="7A" data-nomor="1"', false);
        $res->assertSee('data-kelas="7A" data-nomor="2"', false);
        $res->assertDontSee('data-kelas="7A" data-nomor="3"', false);

        $res->assertSee('data-kelas="7B" data-nomor="1"', false);
        $res->assertSee('data-kelas="7B" data-nomor="2"', false);
        $res->assertDontSee('data-kelas="7B" data-nomor="3"', false);

        $res->assertSee('data-kelas="10A" data-nomor="1"', false);
        $res->assertSee('data-kelas="10A" data-nomor="2"', false);
        $res->assertDontSee('data-kelas="10A" data-nomor="3"', false);

        // Pastikan nomor yang tampil adalah 01 & 02 di tiap kelas (tidak lanjut 03, 04, 05, 06)
        $this->assertSame(3, substr_count($html, '<div class="meja-number-val">01</div>'));
        $this->assertSame(3, substr_count($html, '<div class="meja-number-val">02</div>'));
        $this->assertSame(0, substr_count($html, '<div class="meja-number-val">03</div>'));

        // Pastikan logo masing-masing lembaga tampil pada kartu kelasnya (4 kartu SMP, 2 kartu SMA)
        $smpLogoUrl = $lembagaSmp->fresh()->logo_url;
        $smaLogoUrl = $lembagaSma->fresh()->logo_url;
        $this->assertNotSame($smpLogoUrl, $smaLogoUrl);
        $this->assertSame(4, substr_count($html, 'src="' . $smpLogoUrl . '"'));
        $this->assertSame(2, substr_count($html, 'src="' . $smaLogoUrl . '"'));

        // Pastikan cetak per 1 kelas SMA juga menampilkan logo SMA, kop bersih tanpa judul "NOMOR UJIAN", tanpa kelas/ruang/label NISN
        $smaOnly = $this->actingAs($this->admin)->get(route('ujian.cetak-nomor-meja', [
            'kelas_id' => $kelas10A->id,
        ]));
        $smaOnly->assertStatus(200);
        $smaOnly->assertSee('class="meja-head-brand"', false);
        $smaOnly->assertSee('src="' . $smaLogoUrl . '"', false);
        $smaOnly->assertDontSee('src="' . $smpLogoUrl . '"', false);
        $smaOnly->assertDontSee('<div class="meja-judul">', false);
        $smaOnly->assertDontSee('Kelas:');
        $smaOnly->assertDontSee('Ruang 10A');
        $smaOnly->assertDontSee('NISN:');
        $smaOnly->assertSee('Eka Putra');
        $smaOnly->assertSee('Fajar Ramadhan');
        $smaOnly->assertDontSee('Citra Dewi');

        // Halaman pengaturan menampilkan opsi Cetak Semua Kelas
        $pengaturanRes = $this->actingAs($this->admin)->get(route('ujian.pengaturan'));
        $pengaturanRes->assertStatus(200);
        $pengaturanRes->assertSee('Cetak Semua Kelas');
        $pengaturanRes->assertSee('value="all"', false);

        // Uji multi-halaman A4 (>8 siswa dalam 1 kelas): pastikan halaman ke-2 berlanjut 09..11 (tidak melompat ke 17)
        for ($i = 3; $i <= 11; $i++) {
            Siswa::create([
                'nama_lengkap' => 'Siswa Urut ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'jenjang'      => 'SMP',
                'kelas'        => '7A',
                'status'       => 'aktif',
            ]);
        }
        $multiPage = $this->actingAs($this->admin)->get(route('ujian.cetak-nomor-meja', [
            'kelas_id' => $this->kelas->id,
        ]));
        $multiPage->assertStatus(200);
        for ($n = 1; $n <= 11; $n++) {
            $multiPage->assertSee('<div class="meja-number-val">' . str_pad((string) $n, 2, '0', STR_PAD_LEFT) . '</div>', false);
        }
        $multiPage->assertDontSee('<div class="meja-number-val">12</div>', false);
        $multiPage->assertDontSee('<div class="meja-number-val">17</div>', false);

        // Uji siswa kelas 7B dengan status pulang, sakit, & format penulisan kelas VII B / 7 B tetap ikut tercetak,
        // sedangkan siswa lulus & mutasi tidak ikut
        Siswa::create([
            'nama_lengkap' => 'Siswa Izin Pulang 7B',
            'jenjang'      => 'SMP',
            'kelas'        => '7B',
            'status'       => 'pulang',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Siswa Sakit VII B',
            'jenjang'      => 'SMP',
            'kelas'        => 'VII B',
            'status'       => 'sakit',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Siswa Format Spasi 7 B',
            'jenjang'      => 'SMP',
            'kelas'        => '7 B',
            'status'       => 'aktif',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Alumni Lulus 7B',
            'jenjang'      => 'SMP',
            'kelas'        => '7B',
            'status'       => 'lulus',
        ]);
        Siswa::create([
            'nama_lengkap' => 'Siswa Mutasi 7B',
            'jenjang'      => 'SMP',
            'kelas'        => '7B',
            'status'       => 'mutasi',
        ]);

        // Kelas 7B awalnya punya 2 siswa (Citra Dewi, Doni Saputra) + 3 siswa di atas = 5 kartu (lulus/mutasi tidak ikut)
        $res7B = $this->actingAs($this->admin)->get(route('ujian.cetak-nomor-meja', [
            'kelas_id' => $kelas7B->id,
        ]));
        $res7B->assertStatus(200);
        $res7B->assertSee('5 Kartu Nomor Ujian');
        $res7B->assertSee('Siswa Izin Pulang 7B');
        $res7B->assertSee('Siswa Sakit VII B');
        $res7B->assertSee('Siswa Format Spasi 7 B');
        $res7B->assertDontSee('Alumni Lulus 7B');
        $res7B->assertDontSee('Siswa Mutasi 7B');
    }

    public function test_upload_word_rumus_matematika_omml_superscript_gambar_dan_kelola_butir_soal(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $ujian = Ujian::create([
            'kode_ujian'          => 'UJN-MTK-001',
            'nama_ujian'          => 'PAS Matematika Kelas 7A',
            'kelas_id'            => $this->kelas->id,
            'mapel_id'            => $this->mapel->id,
            'guru_id'             => $this->admin->id,
            'jumlah_soal'         => 2,
            'jumlah_soal_essay'   => 1,
            'jumlah_opsi'         => 4,
            'bobot_benar'         => 1,
            'bobot_pg'            => 70,
            'bobot_essay'         => 30,
            'tanggal_ujian'       => now()->toDateString(),
            'status'              => 'aktif',
        ]);

        // Buat 1x1 PNG dummy valid
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        // Rakit file .docx asli dengan Word Equation (OMML), superscript/subscript biasa, dan gambar di soal & opsi
        $tmpDocx = tempnam(sys_get_temp_dir(), 'mtk_docx_') . '.docx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpDocx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Default Extension="png" ContentType="image/png"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>');

        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rIdImgQ1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image1.png"/>
    <Relationship Id="rIdImgOptA" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image2.png"/>
    <Relationship Id="rIdImgOptB" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image3.png"/>
    <Relationship Id="rIdImgEssay" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image4.png"/>
</Relationships>');

        $zip->addFromString('word/media/image1.png', $tinyPng);
        $zip->addFromString('word/media/image2.png', $tinyPng);
        $zip->addFromString('word/media/image3.png', $tinyPng);
        $zip->addFromString('word/media/image4.png', $tinyPng);

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
            xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
    <w:body>
        <w:p>
            <w:r><w:t xml:space="preserve">1. Perhatikan bangun di bawah. Hitung nilai </w:t></w:r>
            <m:oMath>
                <m:f><m:num><m:r><m:t>3</m:t></m:r></m:num><m:den><m:r><m:t>4</m:t></m:r></m:den></m:f>
                <m:r><m:t>+</m:t></m:r>
                <m:sSup><m:e><m:r><m:t>x</m:t></m:r></m:e><m:sup><m:r><m:t>2</m:t></m:r></m:sup></m:sSup>
                <m:r><m:t>+</m:t></m:r>
                <m:rad><m:e><m:r><m:t>16</m:t></m:r></m:e></m:rad>
                <m:r><m:t>-</m:t></m:r>
                <m:rad><m:deg><m:r><m:t>3</m:t></m:r></m:deg><m:e><m:r><m:t>27</m:t></m:r></m:e></m:rad>
            </m:oMath>
        </w:p>
        <w:p>
            <w:r><w:drawing><a:blip r:embed="rIdImgQ1"/></w:drawing></w:r>
        </w:p>
        <w:p>
            <w:r><w:t xml:space="preserve">A. Grafik I </w:t></w:r>
            <w:r><w:drawing><a:blip r:embed="rIdImgOptA"/></w:drawing></w:r>
        </w:p>
        <w:p>
            <w:r><w:t>B. </w:t></w:r>
            <w:r><w:drawing><a:blip r:embed="rIdImgOptB"/></w:drawing></w:r>
        </w:p>
        <w:p><w:r><w:t>C. 5</w:t></w:r></w:p>
        <w:p><w:r><w:t>D. 10</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: B</w:t></w:r></w:p>

        <w:p>
            <w:r><w:t xml:space="preserve">2. Persamaan kuadrat 2x</w:t></w:r>
            <w:r><w:rPr><w:vertAlign w:val="superscript"/></w:rPr><w:t>2</w:t></w:r>
            <w:r><w:t xml:space="preserve"> untuk molekul H</w:t></w:r>
            <w:r><w:rPr><w:vertAlign w:val="subscript"/></w:rPr><w:t>2</w:t></w:r>
            <w:r><w:t xml:space="preserve">O jika x &lt; 5 adalah...</w:t></w:r>
        </w:p>
        <w:p><w:r><w:t>A. Benar</w:t></w:r></w:p>
        <w:p><w:t>B. Salah</w:t></w:p>
        <w:p><w:r><w:t>C. Netral</w:t></w:r></w:p>
        <w:p><w:r><w:t>D. Semua</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: A</w:t></w:r></w:p>

        <w:p><w:r><w:t>[ESSAY]</w:t></w:r></w:p>
        <w:p>
            <w:r><w:t xml:space="preserve">1. Hitung determinan matriks </w:t></w:r>
            <m:oMath>
                <m:d>
                    <m:dPr><m:begChr m:val="("/><m:endChr m:val=")"/></m:dPr>
                    <m:e>
                        <m:m>
                            <m:mr><m:e><m:r><m:t>2</m:t></m:r></m:e><m:e><m:r><m:t>1</m:t></m:r></m:e></m:mr>
                            <m:mr><m:e><m:r><m:t>3</m:t></m:r></m:e><m:e><m:r><m:t>4</m:t></m:r></m:e></m:mr>
                        </m:m>
                    </m:e>
                </m:d>
            </m:oMath>
        </w:p>
        <w:p>
            <w:r><w:drawing><a:blip r:embed="rIdImgEssay"/></w:drawing></w:r>
        </w:p>
        <w:p><w:r><w:t>Pedoman: det = 2*4 - 1*3 = 5</w:t></w:r></w:p>
    </w:body>
</w:document>';

        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $uploadedWord = new UploadedFile(
            $tmpDocx,
            'soal_matematika_gambar.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        // 1. Upload file Word Matematika & Gambar
        $uploadRes = $this->actingAs($this->admin)->post(route('ujian.upload-word', $ujian->id), [
            'file_word'      => $uploadedWord,
            'timer_per_soal' => 120,
            'timer_essay'    => 240,
        ]);
        $uploadRes->assertRedirect();
        $uploadRes->assertSessionHas('success');

        $soal1 = \App\Models\UjianSoal::where('ujian_id', $ujian->id)->where('tipe_soal', 'pg')->where('nomor_soal', 1)->firstOrFail();
        $soal2 = \App\Models\UjianSoal::where('ujian_id', $ujian->id)->where('tipe_soal', 'pg')->where('nomor_soal', 2)->firstOrFail();
        $essay1 = \App\Models\UjianSoal::where('ujian_id', $ujian->id)->where('tipe_soal', 'essay')->where('nomor_soal', 1)->firstOrFail();

        // Verifikasi konversi rumus OMML -> LaTeX pada soal 1
        $this->assertStringContainsString('\frac{3}{4}', $soal1->pertanyaan);
        $this->assertStringContainsString('x^{2}', $soal1->pertanyaan);
        $this->assertStringContainsString('\sqrt{16}', $soal1->pertanyaan);
        $this->assertStringContainsString('\sqrt[3]{27}', $soal1->pertanyaan);
        $this->assertStringNotContainsString('[[DOCX_IMG:', $soal1->pertanyaan);

        // Verifikasi ekstraksi gambar soal 1 + gambar opsi A & opsi B (opsi B hanya gambar tanpa teks!)
        $this->assertNotEmpty($soal1->gambar);
        $this->assertNotEmpty($soal1->gambar_opsi_a);
        $this->assertNotEmpty($soal1->gambar_opsi_b);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($soal1->gambar);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($soal1->gambar_opsi_a);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($soal1->gambar_opsi_b);
        $this->assertSame('Grafik I', $soal1->opsi_a);
        $this->assertSame('', (string) $soal1->opsi_b);
        $this->assertSame('B', $soal1->kunci_jawaban);

        // Verifikasi superscript & subscript teks biasa Word pada soal 2
        $this->assertStringContainsString('2x$^{2}$', $soal2->pertanyaan);
        $this->assertStringContainsString('H$_{2}$O', $soal2->pertanyaan);
        $this->assertStringContainsString('x < 5', $soal2->pertanyaan);

        // Verifikasi matriks OMML & gambar pada soal Essay 1
        $this->assertStringContainsString('\begin{matrix}', $essay1->pertanyaan);
        $this->assertNotEmpty($essay1->gambar);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($essay1->gambar);

        // 2. Halaman Kelola Butir Soal menampilkan KaTeX lokal, rumus, dan gambar
        $butirRes = $this->actingAs($this->admin)->get(route('ujian.butir-soal', $ujian->id));
        $butirRes->assertStatus(200);
        $butirRes->assertSee('vendor/katex/katex.min.css', false);
        $butirRes->assertSee('vendor/katex/katex.min.js', false);
        $butirRes->assertSee($soal1->gambar_urls[0], false);
        $butirRes->assertSee($soal1->opsi_gambar_urls['B'], false);

        // 3. Halaman Proyektor memuat KaTeX lokal dan payload gambar soal & opsi
        $proyektorRes = $this->actingAs($this->admin)->get(route('ujian.proyektor', $ujian->id));
        $proyektorRes->assertStatus(200);
        $proyektorRes->assertSee('vendor/katex/katex.min.css', false);
        $proyektorRes->assertSee('vendor/katex/auto-render.min.js', false);
        $proyektorRes->assertSee('opsi_gambar_urls', false);
        $proyektorRes->assertSee('gambar_urls', false);

        // 4. Tambah butir soal manual dengan upload gambar (pertanyaan + opsi A)
        $manualImg = UploadedFile::fake()->image('diagram_segitiga.png', 100, 100);
        $manualOptImg = UploadedFile::fake()->image('opsi_grafik.png', 80, 80);
        $addRes = $this->actingAs($this->admin)->post(route('ujian.butir-soal.store', $ujian->id), [
            'tipe_soal'     => 'pg',
            'pertanyaan'    => 'Luas segitiga pada gambar dengan alas $\dfrac{1}{2} a t$ adalah...',
            'opsi_a'        => '12 cm$^{2}$',
            'opsi_b'        => '24 cm$^{2}$',
            'opsi_c'        => '36 cm$^{2}$',
            'opsi_d'        => '48 cm$^{2}$',
            'kunci_jawaban' => 'C',
            'timer_detik'   => 90,
            'gambar'        => $manualImg,
            'gambar_opsi_a' => $manualOptImg,
        ]);
        $addRes->assertRedirect(route('ujian.butir-soal', $ujian->id));

        $soal3 = \App\Models\UjianSoal::where('ujian_id', $ujian->id)->where('tipe_soal', 'pg')->where('nomor_soal', 3)->firstOrFail();
        $this->assertNotEmpty($soal3->gambar);
        $this->assertNotEmpty($soal3->gambar_opsi_a);
        $this->assertSame(3, $ujian->fresh()->jumlah_soal);
        $this->assertDatabaseHas('ujian_kunci', [
            'ujian_id'      => $ujian->id,
            'nomor_soal'    => 3,
            'kunci_jawaban' => 'C',
        ]);

        // 5. Edit butir soal: hapus gambar lama & ubah kunci jawaban
        $oldSoal3Img = $soal3->gambar;
        $updRes = $this->actingAs($this->admin)->put(route('ujian.butir-soal.update', [$ujian->id, $soal3->id]), [
            'pertanyaan'    => 'Luas segitiga diperbarui: $L = \dfrac{1}{2} a t$',
            'opsi_a'        => '12',
            'opsi_b'        => '24',
            'opsi_c'        => '36',
            'opsi_d'        => '48',
            'kunci_jawaban' => 'D',
            'timer_detik'   => 100,
            'hapus_gambar'  => 1,
        ]);
        $updRes->assertRedirect(route('ujian.butir-soal', $ujian->id));
        $this->assertNull($soal3->fresh()->gambar);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($oldSoal3Img);
        $this->assertSame('D', $soal3->fresh()->kunci_jawaban);

        // 6. Hapus butir soal 2 -> soal 3 otomatis re-index jadi nomor 2 & jumlah_soal sinkron jadi 2
        $delRes = $this->actingAs($this->admin)->delete(route('ujian.butir-soal.destroy', [$ujian->id, $soal2->id]));
        $delRes->assertRedirect(route('ujian.butir-soal', $ujian->id));
        $this->assertSame(2, $ujian->fresh()->jumlah_soal);
        $this->assertSame(2, $soal3->fresh()->nomor_soal);
        $this->assertDatabaseHas('ujian_kunci', [
            'ujian_id'      => $ujian->id,
            'nomor_soal'    => 2,
            'kunci_jawaban' => 'D',
        ]);

        @unlink($tmpDocx);
    }

    public function test_halaman_ljk_menyertakan_mapel_dan_cetak_ljk_menggunakan_kop_masing_masing_lembaga(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('logos/smp-ljk.png', 'smp');
        \Illuminate\Support\Facades\Storage::disk('public')->put('logos/sma-ljk.png', 'sma');

        $lembagaSmp = \App\Models\Lembaga::where('kode', 'smp')->firstOrFail();
        $lembagaSmp->update([
            'logo'   => 'logos/smp-ljk.png',
            'alamat' => 'Jl. SMP Al Muttaqin No. 7 Madiun',
        ]);

        $lembagaSma = \App\Models\Lembaga::where('kode', 'sma')->firstOrFail();
        $lembagaSma->update([
            'logo'   => 'logos/sma-ljk.png',
            'alamat' => 'Jl. SMA Al Muttaqin No. 10 Madiun',
        ]);

        $kelasSma = Classroom::create([
            'lembaga_id' => $lembagaSma->id,
            'jenjang'    => 'SMA',
            'nama_kelas' => '10A',
            'tingkat'    => 10,
            'urutan'     => 1,
            'is_active'  => true,
        ]);

        $mapelSma = MataPelajaran::create([
            'lembaga_id'     => $lembagaSma->id,
            'kode'           => 'FIS-10',
            'mata_pelajaran' => 'Fisika',
        ]);

        $ujianSmp = Ujian::create([
            'kode_ujian'    => 'UJN-SMP-LJK1',
            'nama_ujian'    => 'PAS Semester 1',
            'kelas_id'      => $this->kelas->id,
            'mapel_id'      => $this->mapel->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        $ujianSma = Ujian::create([
            'kode_ujian'    => 'UJN-SMA-LJK1',
            'nama_ujian'    => 'PAS Semester 1',
            'kelas_id'      => $kelasSma->id,
            'mapel_id'      => $mapelSma->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // 1. Halaman Pilih LJK menampilkan nama mata pelajaran pada dropdown & filter cepat
        $ljkRes = $this->actingAs($this->admin)->get(route('ujian.ljk', ['ujian_id' => $ujianSmp->id]));
        $ljkRes->assertStatus(200);
        $ljkRes->assertSee('Matematika — PAS Semester 1 (7A)');
        $ljkRes->assertSee('Fisika — PAS Semester 1 (10A)');
        $ljkRes->assertSee('ljkFilterKelas', false);
        $ljkRes->assertSee('ljkFilterMapel', false);

        // 1b. Filter Kelas + Mapel otomatis sinkron berpindah ke ujian SMA (10A • Fisika) tanpa butuh ujian_id
        $filteredLjkRes = $this->actingAs($this->admin)->get(route('ujian.ljk', [
            'filter_kelas_id' => $kelasSma->id,
            'filter_mapel_id' => $mapelSma->id,
        ]));
        $filteredLjkRes->assertStatus(200);
        $filteredLjkRes->assertSee('Daftar Siswa Kelas 10A');
        $filteredLjkRes->assertSee('Fisika — PAS Semester 1 (10A)');
        $filteredLjkRes->assertSee('UJN-SMA-LJK1');
        $filteredLjkRes->assertSee('Reset');
        $filteredLjkRes->assertDontSee('Daftar Siswa Kelas 7A');
        $filteredLjkRes->assertDontSee('Matematika — PAS Semester 1 (7A)');

        // 1c. Jika filter tidak cocok dengan ujian mana pun, tampilkan info kosong & tombol Reset Filter
        $emptyFilterRes = $this->actingAs($this->admin)->get(route('ujian.ljk', [
            'filter_kelas_id' => $kelasSma->id,
            'filter_mapel_id' => $this->mapel->id,
        ]));
        $emptyFilterRes->assertStatus(200);
        $emptyFilterRes->assertSee('Tidak ada ujian yang cocok dengan filter yang dipilih.');
        $emptyFilterRes->assertSee('Reset Filter');

        // 2. Cetak LJK SMP menampilkan KOP resmi SMP (logo SMP, nama SMP 2 baris, alamat SMP) dengan margin lebar 11mm
        $cetakSmp = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianSmp->id));
        $cetakSmp->assertStatus(200);
        $cetakSmp->assertSee($lembagaSmp->fresh()->logo_url, false);
        $cetakSmp->assertSee('YAYASAN PONDOK PESANTREN MUTTAQIN JOSENAN MADIUN');
        $cetakSmp->assertSee('SEKOLAH MENENGAH PERTAMA<br>AL MUTTAQIN', false);
        $cetakSmp->assertSee('Jl. SMP Al Muttaqin No. 7 Madiun');
        $cetakSmp->assertDontSee($lembagaSma->fresh()->logo_url, false);
        $cetakSmp->assertSee('left: 11mm;', false);
        $cetakSmp->assertSee('right: 11mm;', false);
        $cetakSmp->assertSee('info-val-nowrap', false);

        // 3. Cetak LJK SMA menampilkan KOP resmi SMA (logo SMA, nama SMA 2 baris, alamat SMA)
        $cetakSma = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianSma->id));
        $cetakSma->assertStatus(200);
        $cetakSma->assertSee($lembagaSma->fresh()->logo_url, false);
        $cetakSma->assertSee('YAYASAN PONDOK PESANTREN MUTTAQIN JOSENAN MADIUN');
        $cetakSma->assertSee('SEKOLAH MENENGAH ATAS<br>AL MUTTAQIN', false);
        $cetakSma->assertSee('Jl. SMA Al Muttaqin No. 10 Madiun');
        $cetakSma->assertDontSee($lembagaSmp->fresh()->logo_url, false);
    }

    public function test_menu_daftar_hadir_dan_berita_acara_ujian_input_aplikasi_mobile_flutter_dan_cetak_a4(): void
    {
        // 1. Submenu baru terdaftar di matriks hak akses dan tampil di sidebar
        $menuGroups = UserController::systemMenuGroups();
        $this->assertArrayHasKey('ujian_berita_acara', $menuGroups['Ujian']);

        $berandaRes = $this->actingAs($this->admin)->get(route('beranda'));
        $berandaRes->assertStatus(200);
        $berandaRes->assertSee(route('ujian.berita-acara'), false);
        $berandaRes->assertSee('Daftar Hadir &amp; Berita Acara', false);

        // Siapkan 2 siswa tambahan di kelas 7A (total 3 siswa bersama Ahmad Santri Uji dari setUp)
        $siswaB = Siswa::create([
            'nama_lengkap' => 'Bima Sakti',
            'jenjang'      => 'SMP',
            'kelas'        => '7A',
            'status'       => 'aktif',
        ]);
        $siswaC = Siswa::create([
            'nama_lengkap' => 'Cahya Pratama',
            'jenjang'      => 'SMP',
            'kelas'        => '7A',
            'status'       => 'aktif',
        ]);

        $sesiJam = \App\Models\UjianSesiJam::create([
            'nama_sesi'   => 'Sesi 1',
            'jam_mulai'   => '07:30',
            'jam_selesai' => '09:00',
            'urutan'      => 1,
            'is_active'   => true,
        ]);

        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-BA-001',
            'nama_ujian'    => 'PAS Ganjil 2026',
            'kelas_id'      => $this->kelas->id,
            'mapel_id'      => $this->mapel->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 25,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1,
            'tanggal_ujian' => '2026-11-30',
            'status'        => 'aktif',
        ]);

        // 2. Buka halaman Daftar Hadir & Berita Acara (cek elemen desktop & mobile gaya Flutter)
        $pageRes = $this->actingAs($this->admin)->get(route('ujian.berita-acara', ['ujian_id' => $ujian->id]));
        $pageRes->assertStatus(200);
        $pageRes->assertSee('Matematika — PAS Ganjil 2026 (7A)');
        $pageRes->assertSee('fl-mobile-exam-bar', false);
        $pageRes->assertSee('fl-segmented-tabs', false);
        $pageRes->assertSee('fl-mobile-bottom-bar', false);
        $pageRes->assertSee('examPickerSheet', false);
        $pageRes->assertSee('printOptionsSheet', false);
        $pageRes->assertSee('Ahmad Santri Uji');
        $pageRes->assertSee('Bima Sakti');
        $pageRes->assertSee('Cahya Pratama');

        // 2b. Filter server-side kelas & mapel langsung menampilkan ujian yang cocok
        $filteredBaRes = $this->actingAs($this->admin)->get(route('ujian.berita-acara', [
            'filter_kelas_id' => $this->kelas->id,
            'filter_mapel_id' => $this->mapel->id,
        ]));
        $filteredBaRes->assertStatus(200);
        $filteredBaRes->assertSee('Matematika — PAS Ganjil 2026 (7A)');
        $filteredBaRes->assertSee('Ahmad Santri Uji');
        $filteredBaRes->assertSee('Reset');

        // 3. Simpan Daftar Hadir: 2 hadir, 1 sakit (Cahya Pratama)
        $saveDhRes = $this->actingAs($this->admin)->post(route('ujian.daftar-hadir.save', $ujian->id), [
            'status' => [
                $this->siswa->id => 'hadir',
                $siswaB->id      => 'hadir',
                $siswaC->id      => 'sakit',
            ],
            'keterangan' => [
                $this->siswa->id => '',
                $siswaB->id      => '',
                $siswaC->id      => 'Demam tinggi',
            ],
            'nomor_ujian' => [
                $this->siswa->id => '01',
                $siswaB->id      => '02',
                $siswaC->id      => '03',
            ],
        ]);
        $saveDhRes->assertRedirect(route('ujian.berita-acara', ['ujian_id' => $ujian->id, 'tab' => 'daftar_hadir']));
        $saveDhRes->assertSessionHas('success');

        $this->assertDatabaseHas('ujian_daftar_hadirs', [
            'ujian_id'   => $ujian->id,
            'siswa_id'   => $siswaC->id,
            'status'     => 'sakit',
            'keterangan' => 'Demam tinggi',
        ]);
        $this->assertDatabaseHas('ujian_berita_acaras', [
            'ujian_id'             => $ujian->id,
            'jumlah_seharusnya'    => 3,
            'jumlah_hadir'         => 2,
            'jumlah_tidak_hadir'   => 1,
            'jumlah_ljk_terkumpul' => 2,
        ]);

        // 4. Simpan Berita Acara lengkap
        $saveBaRes = $this->actingAs($this->admin)->post(route('ujian.berita-acara.save', $ujian->id), [
            'ujian_sesi_jam_id'    => $sesiJam->id,
            'tanggal_pelaksanaan'  => '2026-11-30',
            'jam_mulai'            => '07:30',
            'jam_selesai'          => '09:00',
            'ruang'                => 'Ruang 7A',
            'pengawas_1_id'        => $this->admin->id,
            'pengawas_1_nama'      => 'Ustadz Ahmad Pengawas',
            'pengawas_2_nama'      => 'Ustadzah Fatimah',
            'jumlah_ljk_terkumpul' => 2,
            'catatan_kejadian'     => 'Ujian berlangsung tertib, 1 siswa sakit atas nama Cahya Pratama.',
            'status'               => 'selesai',
        ]);
        $saveBaRes->assertRedirect(route('ujian.berita-acara', ['ujian_id' => $ujian->id, 'tab' => 'berita_acara']));
        $saveBaRes->assertSessionHas('success');

        $this->assertDatabaseHas('ujian_berita_acaras', [
            'ujian_id'        => $ujian->id,
            'pengawas_1_nama' => 'Ustadz Ahmad Pengawas',
            'pengawas_2_nama' => 'Ustadzah Fatimah',
            'status'          => 'selesai',
        ]);

        // 5. Cetak Daftar Hadir A4 (mode terisi & blanko) + Cetak Berita Acara Paket berkop lembaga
        $cetakDh = $this->actingAs($this->admin)->get(route('ujian.cetak-daftar-hadir', [
            'ujian' => $ujian->id,
            'mode'  => 'terisi',
        ]));
        $cetakDh->assertStatus(200);
        $cetakDh->assertSee('DAFTAR HADIR PESERTA UJIAN');
        $cetakDh->assertSee('SEKOLAH MENENGAH PERTAMA<br>AL MUTTAQIN', false);
        $cetakDh->assertSee('Demam tinggi');
        $cetakDh->assertSee('Ustadz Ahmad Pengawas');

        $cetakBa = $this->actingAs($this->admin)->get(route('ujian.cetak-berita-acara', [
            'ujian' => $ujian->id,
            'paket' => 1,
            'mode'  => 'terisi',
        ]));
        $cetakBa->assertStatus(200);
        $cetakBa->assertSee('BERITA ACARA PELAKSANAAN UJIAN');
        $cetakBa->assertSee('LAMPIRAN DAFTAR HADIR PESERTA UJIAN');
        $cetakBa->assertSee('SEKOLAH MENENGAH PERTAMA<br>AL MUTTAQIN', false);
        $cetakBa->assertSee('Ustadz Ahmad Pengawas');
        $cetakBa->assertSee('Ustadzah Fatimah');
        $cetakBa->assertSee('Cahya Pratama');
        $cetakBa->assertSee('Demam tinggi');
        $cetakBa->assertSee('Ujian berlangsung tertib, 1 siswa sakit atas nama Cahya Pratama.');
    }

    public function test_upload_word_20_pg_dan_5_essay_dengan_tabel_gambar_berulang_autonumbering_dan_restart_numbering(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $ujian = Ujian::create([
            'kode_ujian'        => 'UJN-MTK-20PG5E',
            'nama_ujian'        => 'PAS Matematika 7A (20 PG + 5 Essay)',
            'kelas_id'          => $this->kelas->id,
            'mapel_id'          => $this->mapel->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 20,
            'jumlah_soal_essay' => 5,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $tmpDocx = tempnam(sys_get_temp_dir(), 'mtk_20pg5e_') . '.docx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpDocx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Default Extension="png" ContentType="image/png"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
    <Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>');

        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rIdSiswa" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/siswa.png"/>
    <Relationship Id="rIdPensil" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/pensil.png"/>
    <Relationship Id="rIdTelur" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/telur.png"/>
    <Relationship Id="rIdPeta" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/peta.png"/>
</Relationships>');

        // numbering.xml: numId=1 (ilvl 0 decimal soal, ilvl 1 lowerLetter opsi/sub-soal), numId=2 (restart numbering Essay)
        $zip->addFromString('word/numbering.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:abstractNum w:abstractNumId="1">
        <w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="decimal"/></w:lvl>
        <w:lvl w:ilvl="1"><w:start w:val="1"/><w:numFmt w:val="lowerLetter"/></w:lvl>
    </w:abstractNum>
    <w:num w:numId="1"><w:abstractNumId w:val="1"/></w:num>
    <w:num w:numId="2">
        <w:abstractNumId w:val="1"/>
        <w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride>
    </w:num>
    <w:num w:numId="3">
        <w:abstractNumId w:val="1"/>
        <w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride>
    </w:num>
</w:numbering>');

        $zip->addFromString('word/media/siswa.png', $tinyPng);
        $zip->addFromString('word/media/pensil.png', $tinyPng);
        $zip->addFromString('word/media/telur.png', $tinyPng);
        $zip->addFromString('word/media/peta.png', $tinyPng);

        $esc = fn (string $t) => htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $pNum = fn (string $text, int $numId = 1, int $ilvl = 0) =>
            '<w:p><w:pPr><w:numPr><w:ilvl w:val="' . $ilvl . '"/><w:numId w:val="' . $numId . '"/></w:numPr></w:pPr><w:r><w:t xml:space="preserve">' . $esc($text) . '</w:t></w:r></w:p>';
        $pPlain = fn (string $text) =>
            '<w:p><w:r><w:t xml:space="preserve">' . $esc($text) . '</w:t></w:r></w:p>';
        $draw = fn (string $rId) =>
            '<w:r><w:drawing><a:blip r:embed="' . $rId . '"/></w:drawing></w:r>';
        $frac = fn (string $n, string $d) =>
            '<m:oMath><m:f><m:num><m:r><m:t>' . $n . '</m:t></m:r></m:num><m:den><m:r><m:t>' . $d . '</m:t></m:r></m:den></m:f></m:oMath>';

        $makePgBlock = function (string $qXml, array $opts, string $kunci) use ($pNum, $pPlain): string {
            $out = $qXml;
            foreach ($opts as $opt) {
                $out .= $pNum($opt, 1, 1);
            }
            $out .= $pPlain('Kunci Jawaban : ' . $kunci);
            return $out;
        };

        $body = '';
        $body .= $pPlain('TEMPLATE NASKAH SOAL UJIAN');
        $body .= $pPlain('Petunjuk: Tulis soal Pilihan Ganda dengan nomor (1, 2, 3...), opsi (A-E), dan Kunci:. Jika ada soal uraian, tulis pemisah [ESSAY] lalu nomor 1, 2, dst.');
        $body .= $pPlain('[PILIHAN GANDA]');

        // PG 1 (dengan superscript -4^0 C)
        $body .= $pNum('Berikut ini yang bukan merupakan penerapan bilangan bulat positif adalah ...');
        $body .= '<w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t xml:space="preserve">Es krim akan membeku pada suhu -4</w:t></w:r><w:r><w:rPr><w:vertAlign w:val="superscript"/></w:rPr><w:t>0</w:t></w:r><w:r><w:t xml:space="preserve"> C</w:t></w:r></w:p>';
        $body .= $pNum('Soni mendaki gunung semeru dengan ketinggian 3.676 mdpl', 1, 1);
        $body .= $pNum('Kecepatan kendaraan bermotor yang melaju di jalan raya-rata adalah 60 km/jam', 1, 1);
        $body .= $pNum('Kecepatan seseorang berjalan kaki sebesar 20 km/jam', 1, 1);
        $body .= $pPlain('Kunci jawaban : A');

        // PG 2..9
        $body .= $makePgBlock($pNum('Nilai dari 60 : 4 + (-5) adalah ....'), ['25', '20', '15', '10'], 'D');
        $body .= $makePgBlock($pNum('Hasil 100 x 0,34 : 2 ='), ['340', '34', '170', '17'], 'D');
        $body .= $makePgBlock($pNum('(-100) + 50 - 25 ='), ['75', '-75', '125', '-125'], 'B');
        $body .= $makePgBlock($pNum('Dalam sebuah kompetisi Matematika, nilai yang diperoleh oleh Rani adalah ....'), ['80', '70', '75', '85'], 'C');
        $body .= $makePgBlock($pNum('Jika a = 6, b = -5 dan c = 3, maka nilai dari (a+c)xb adalah .......'), ['54', '65', '-54', '-65'], 'C');
        $body .= $makePgBlock($pNum('KPK dan FPB dari 24, 45 dan 60 adalah ...'), ['240 dan 9', '270 dan 8', '405 dan 2', '360 dan 3'], 'D');
        $body .= $makePgBlock($pNum('Zaky berlatih ASAD setiap 4 hari sekali... mereka berlatih bersama lagi pada tanggal ....'), ['28 Januari 2026', '29 Januari 2026', '30 Januari 2026', '31 Januari 2026'], 'B');
        $body .= $makePgBlock($pNum('Yang dimaksud dengan bilangan rasional adalah ....'), ['Bilangan prima', 'Bilangan bulat', 'Bilangan bentuk a/b dengan b != 0', 'Bilangan irasional'], 'C');

        // PG 10 (pecahan OMML 5 4/5)
        $q10 = '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t xml:space="preserve">Bentuk desimal dari 5</w:t></w:r>' . $frac('4', '5') . '<w:r><w:t xml:space="preserve"> adalah ......</w:t></w:r></w:p>';
        $body .= $makePgBlock($q10, ['5,6', '5,8', '0,58', '0,56'], 'B');

        // PG 11
        $body .= $makePgBlock($pNum('Hasil dari 0,35 x 60 : 7 = ......'), ['3', '0,3', '0,03', '0,003'], 'A');

        // PG 12 (pecahan OMML 1/5)
        $q12 = '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t xml:space="preserve">Ibu memiliki beras sebanyak 2 kuintal. Sebanyak </w:t></w:r>' . $frac('1', '5') . '<w:r><w:t xml:space="preserve"> beras disumbangkan. Sisa beras ibu adalah .... Kg</w:t></w:r></w:p>';
        $body .= $makePgBlock($q12, ['120', '140', '150', '160'], 'D');

        // PG 13: Paragraf KOSONG bernomor 13. + TABEL 2x2 gambar berulang (2 siswa | 5 siswa // 4 pensil | ......) + teks tanpa nomor!
        $body .= '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr></w:p>';
        $body .= '<w:tbl>'
            . '<w:tr>'
            .   '<w:tc><w:p>' . $draw('rIdSiswa') . $draw('rIdSiswa') . '</w:p></w:tc>'
            .   '<w:tc><w:p>' . $draw('rIdSiswa') . $draw('rIdSiswa') . $draw('rIdSiswa') . $draw('rIdSiswa') . $draw('rIdSiswa') . '</w:p></w:tc>'
            . '</w:tr>'
            . '<w:tr>'
            .   '<w:tc><w:p>' . $draw('rIdPensil') . $draw('rIdPensil') . $draw('rIdPensil') . $draw('rIdPensil') . '</w:p></w:tc>'
            .   '<w:tc><w:p><w:r><w:t>..................</w:t></w:r></w:p></w:tc>'
            . '</w:tr>'
            . '</w:tbl>';
        $body .= $pPlain('Banyak pensil yang dibutuhkan oleh 5 orang siswa adalah ........');
        $body .= $pNum('12', 1, 1) . $pNum('14', 1, 1) . $pNum('10', 1, 1) . $pNum('8', 1, 1) . $pPlain('Kunci Jawaban : C');

        // PG 14
        $body .= $makePgBlock($pNum('Peternak ayam memiliki persediaan makanan 80 kg untuk 200 ekor ayam...'), ['50 kg', '60 kg', '70 kg', '65 kg'], 'B');

        // PG 15 (pecahan 2/5 & opsi rasio 2:3, 3:2, 2;5, 3:5)
        $q15 = '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t xml:space="preserve">Diketahui jumlah siswa SMP Al Muttaqin adalah 250 siswa. Jika </w:t></w:r>' . $frac('2', '5') . '<w:r><w:t xml:space="preserve"> bagian adalah laki-laki, berapa perbandingannya?</w:t></w:r></w:p>';
        $body .= $makePgBlock($q15, ['2:3', '3:2', '2;5', '3:5'], 'A');

        // PG 16 (tabel 4x3 Gelas / Air / Kopi di tengah soal)
        $body .= $pNum('Perhatikan tabel berikut !');
        $body .= '<w:tbl>'
            . '<w:tr><w:tc><w:p><w:r><w:t>Gelas</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Air</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>kopi</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>A</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>200 ml</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>1 sendok</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>B</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>300 ml</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>2 sendok</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>C</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>400 ml</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>3 sendok</w:t></w:r></w:p></w:tc></w:tr>'
            . '</w:tbl>';
        $body .= $pPlain('Dari data di atas manakah gelas dengan campuran air dan kopi yang paling pekat?');
        $body .= $pNum('Gelas A', 1, 1) . $pNum('Gelas B', 1, 1) . $pNum('Gelas C', 1, 1) . $pNum('Semua sama pekatnya', 1, 1) . $pPlain('Kunci Jawaban : C');

        // PG 17
        $body .= $makePgBlock($pNum('Skala pada peta kota Madiun tertera 1:1.000.000, jika jarak pada peta 10 cm maka jarak sebenarnya adalah ....'), ['110 km', '100 km', '10 km', '1000 km'], 'B');

        // PG 18: TANPA paragraf bernomor di atas tabel! Langsung tabel 3x4 setelah Kunci PG 17, lalu teks bernomor di bawah tabel!
        $body .= '<w:tbl>'
            . '<w:tr><w:tc><w:p><w:r><w:t>Jenis kue</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Gula</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Tepung</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Telur</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>Donat</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>5 kg</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>10 kg</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>5 kg</w:t></w:r></w:p></w:tc></w:tr>'
            . '<w:tr><w:tc><w:p><w:r><w:t>Bakpao</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>7 kg</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>21 kg</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>17 kg</w:t></w:r></w:p></w:tc></w:tr>'
            . '</w:tbl>';
        $body .= $makePgBlock($pNum('Seorang pengusaha kue setiap hari memproduksi donat dan bakpao. Perbandingan gula dan telur adalah ....'), ['11 : 8', '6 : 11', '31 : 22', '12 : 31'], 'B');

        // PG 19 & PG 20 (opsi skala 1:5, 1:50, 1:500, 1:5000)
        $body .= $makePgBlock($pNum('Kecepatan sebuah kendaraan menempuh 60 km adalah 40 km/jam. Jika 60 km/jam berapa jaraknya?'), ['40 km', '400 km', '90 km', '80 km'], 'C');
        $body .= $makePgBlock($pNum('Suatu gedung sekolah memiliki ukuran 20m x 30m. Skala denah tersebut adalah ...'), ['1:5', '1:50', '1:500', '1:5000'], 'B');

        // Bagian [ESSAY] (5 soal: termasuk gambar pra-soal tanpa nomor, paragraf kosong bernomor sebelum gambar, pecahan OMML, & restart numbering di Essay 5!)
        $body .= $pPlain('[ESSAY]');

        // Essay 1
        $body .= $pNum('Tentukan hasil dari operasi bilangan berikut !', 2, 0);
        $body .= $pNum('18 - (-11) x 20 =', 2, 1);
        $body .= $pNum('15 x (-3) : 9 = ....', 2, 1);

        // Essay 2 (gambar telur berada di paragraf tanpa nomor tepat sebelum nomor 2.)
        $body .= '<w:p>' . $draw('rIdTelur') . '</w:p>';
        $body .= $pNum('Ibu berencana membuat kue bolu sebanyak 50 pcs. Harga telur per kg Rp 28.000,00. Menurutmu:', 2, 0);
        $body .= $pNum('Berapa kg telur yang dibutuhkan ibu untuk membuat bolu?', 2, 1);
        $body .= $pNum('Berapa uang yang seharusnya dibayarkan oleh ibu ?', 2, 1);

        // Essay 3 (pecahan OMML 5 1/4 x 7 3/8)
        $body .= $pNum('Hitunglah operasi bilangan berikut !', 2, 0);
        $body .= $pNum('(0,45 + 0,15) : 3 = .....', 2, 1);
        $body .= '<w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="2"/></w:numPr></w:pPr><w:r><w:t>5</w:t></w:r>' . $frac('1', '4') . '<w:r><w:t xml:space="preserve"> x 7</w:t></w:r>' . $frac('3', '8') . '<w:r><w:t xml:space="preserve"> = .....</w:t></w:r></w:p>';

        // Essay 4 (paragraf kosong bernomor 4. + gambar peta + teks dengan 30 km^2)
        $body .= '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="2"/></w:numPr></w:pPr></w:p>';
        $body .= '<w:p>' . $draw('rIdPeta') . '</w:p>';
        $body .= '<w:p><w:r><w:t xml:space="preserve">Walikota Madiun mengadakan lomba menggambar denah Kota Madiun. Luas sebenarnya 30 km</w:t></w:r><w:r><w:rPr><w:vertAlign w:val="superscript"/></w:rPr><w:t>2</w:t></w:r><w:r><w:t xml:space="preserve">, menurutmu:</w:t></w:r></w:p>';
        $body .= $pNum('Walikota harus menyiapkan berapa peserta untuk perlombaan ini ?', 2, 1);
        $body .= $pNum('Panjang denah Kota Madiun yang harus digambar oleh peserta adalah...', 2, 1);

        // Essay 5 (memakai numId=3 yang restart at 1 -> tidak boleh menimpa Essay 1!)
        $body .= $pNum('Suatu pekerjaan membangun gedung selesai dalam 15 hari oleh 10 orang. Jika ditambah 5 pegawai, selesai berapa hari?', 3, 0);

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
            xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
    <w:body>' . $body . '</w:body>
</w:document>';

        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $uploadedWord = new UploadedFile(
            $tmpDocx,
            'soal_matematika_20pg_5essay.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        $res = $this->actingAs($this->admin)->post(route('ujian.upload-word', $ujian->id), [
            'file_word'      => $uploadedWord,
            'timer_per_soal' => 120,
            'timer_essay'    => 240,
        ]);
        @unlink($tmpDocx);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame(20, $ujian->jumlah_soal);
        $this->assertSame(5, $ujian->jumlah_soal_essay);
        $this->assertSame(4, $ujian->jumlah_opsi);

        $pgList = $ujian->soalsPg()->orderBy('nomor_soal')->get()->keyBy('nomor_soal');
        $essayList = $ujian->soalsEssay()->orderBy('nomor_soal')->get()->keyBy('nomor_soal');
        $this->assertCount(20, $pgList);
        $this->assertCount(5, $essayList);

        // Verifikasi seluruh 20 kunci jawaban PG tepat urut 1..20
        $expectedKeys = [
            1 => 'A', 2 => 'D', 3 => 'D', 4 => 'B', 5 => 'C',
            6 => 'C', 7 => 'D', 8 => 'B', 9 => 'C', 10 => 'B',
            11 => 'A', 12 => 'D', 13 => 'C', 14 => 'B', 15 => 'A',
            16 => 'C', 17 => 'B', 18 => 'B', 19 => 'C', 20 => 'B',
        ];
        foreach ($expectedKeys as $no => $expectedKey) {
            $this->assertSame($expectedKey, $pgList[$no]->kunci_jawaban, "Kunci PG nomor {$no} tidak cocok.");
        }

        // PG 12 tetap utuh (tidak ditimpa tabel/opsi PG 13!)
        $this->assertStringContainsString('Ibu memiliki beras', $pgList[12]->pertanyaan);
        $this->assertStringContainsString('\frac{1}{5}', $pgList[12]->pertanyaan);
        $this->assertSame('120', $pgList[12]->opsi_a);
        $this->assertSame('160', $pgList[12]->opsi_d);

        // PG 13: tabel 2x2 bergambar berulang (2 + 5 siswa = 7 img siswa, 4 img pensil -> total 11 inline [[IMG:...]])
        $this->assertStringContainsString('Banyak pensil yang dibutuhkan oleh 5 orang siswa', $pgList[13]->pertanyaan);
        $this->assertSame(11, preg_match_all('/\[\[IMG:ujian_soal_media\/ujian_' . $ujian->id . '\/[^\]]+\]\]/', $pgList[13]->pertanyaan));
        $this->assertSame('12', $pgList[13]->opsi_a);
        $this->assertSame('10', $pgList[13]->opsi_c);
        $this->assertStringContainsString('<table class="soal-table">', $pgList[13]->pertanyaan_html);
        $this->assertSame(11, substr_count($pgList[13]->pertanyaan_html, 'class="soal-inline-img"'));

        // PG 16: tabel Gelas / Air / Kopi utuh
        $this->assertStringContainsString('| Gelas | Air | kopi |', $pgList[16]->pertanyaan);
        $this->assertStringContainsString('| A | 200 ml | 1 sendok |', $pgList[16]->pertanyaan);
        $this->assertSame('Gelas A', $pgList[16]->opsi_a);
        $this->assertSame('Gelas C', $pgList[16]->opsi_c);

        // PG 17 utuh (tidak ditimpa PG 18!) & PG 18 punya tabel Jenis kue utuh
        $this->assertStringContainsString('Skala pada peta kota Madiun', $pgList[17]->pertanyaan);
        $this->assertSame('100 km', $pgList[17]->opsi_b);
        $this->assertStringContainsString('| Jenis kue | Gula | Tepung | Telur |', $pgList[18]->pertanyaan);
        $this->assertStringContainsString('Seorang pengusaha kue', $pgList[18]->pertanyaan);
        $this->assertSame('6 : 11', $pgList[18]->opsi_b);

        // PG 20 opsi rasio skala aman (tidak rusak dianggap nomor soal!)
        $this->assertSame('1:5', $pgList[20]->opsi_a);
        $this->assertSame('1:50', $pgList[20]->opsi_b);
        $this->assertSame('1:5000', $pgList[20]->opsi_d);

        // Essay 1..5 lengkap, gambar berada pada soal yang tepat, & Essay 5 tidak menimpa Essay 1
        $this->assertStringContainsString('Tentukan hasil dari operasi bilangan berikut', $essayList[1]->pertanyaan);
        $this->assertStringContainsString('a. 18 - (-11) x 20 =', $essayList[1]->pertanyaan);
        $this->assertNull($essayList[1]->gambar); // Gambar telur pindah ke Essay 2!

        $this->assertStringContainsString('Ibu berencana membuat kue bolu', $essayList[2]->pertanyaan);
        $this->assertNotEmpty($essayList[2]->gambar);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($essayList[2]->gambar);

        $this->assertStringContainsString('Hitunglah operasi bilangan berikut', $essayList[3]->pertanyaan);
        $this->assertStringContainsString('\frac{1}{4}', $essayList[3]->pertanyaan);
        $this->assertStringContainsString('\frac{3}{8}', $essayList[3]->pertanyaan);
        $this->assertNull($essayList[3]->gambar);

        $this->assertStringContainsString('Walikota Madiun mengadakan lomba', $essayList[4]->pertanyaan);
        $this->assertStringContainsString('km$^{2}$', $essayList[4]->pertanyaan);
        $this->assertNotEmpty($essayList[4]->gambar);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($essayList[4]->gambar);

        $this->assertStringContainsString('Suatu pekerjaan membangun gedung', $essayList[5]->pertanyaan);

        // Halaman Kelola Butir Soal & Proyektor merender tabel & gambar inline dengan aman
        $butirRes = $this->actingAs($this->admin)->get(route('ujian.butir-soal', $ujian->id));
        $butirRes->assertStatus(200);
        $butirRes->assertSee('20 PG', false);
        $butirRes->assertSee('5 Essay', false);
        $butirRes->assertSee('<table class="soal-table">', false);
        $butirRes->assertSee('class="soal-inline-img"', false);

        $proyektorRes = $this->actingAs($this->admin)->get(route('ujian.proyektor', $ujian->id));
        $proyektorRes->assertStatus(200);
        $proyektorRes->assertSee('pertanyaan_html', false);
        $proyektorRes->assertSee('soal-table', false);
        $proyektorRes->assertSee('max-width: 100%;', false);
        $proyektorRes->assertSee('adjustTextScale', false);
    }

    public function test_lembar_essay_ljk_penuh_sampai_bawah_khusus_matematika_dan_ipa(): void
    {
        // 1. Verifikasi deteksi mata pelajaran khusus Matematika & IPA
        $this->assertTrue(LjkTemplateService::isMathOrScienceSubject('Matematika'));
        $this->assertTrue(LjkTemplateService::isMathOrScienceSubject('MTK'));
        $this->assertTrue(LjkTemplateService::isMathOrScienceSubject('IPA'));
        $this->assertTrue(LjkTemplateService::isMathOrScienceSubject('IPA Terpadu'));
        $this->assertTrue(LjkTemplateService::isMathOrScienceSubject('Ilmu Pengetahuan Alam'));
        $this->assertTrue(LjkTemplateService::isMathOrScienceSubject('IPAS'));

        $this->assertFalse(LjkTemplateService::isMathOrScienceSubject('IPS'));
        $this->assertFalse(LjkTemplateService::isMathOrScienceSubject('Pendidikan Pancasila'));
        $this->assertFalse(LjkTemplateService::isMathOrScienceSubject('Bahasa Indonesia'));
        $this->assertFalse(LjkTemplateService::isMathOrScienceSubject('PAI'));

        // 2. Bandingkan layout 20 PG + 3 Essay: Matematika/IPA mengisi penuh sampai bawah (>5 garis), mapel lain tetap standar (<=5 garis)
        $layoutMtk = LjkTemplateService::calculateEssayLayout(20, 3, 'Matematika');
        $layoutIpa = LjkTemplateService::calculateEssayLayout(20, 3, 'IPA');
        $layoutIps = LjkTemplateService::calculateEssayLayout(20, 3, 'IPS');

        $this->assertTrue($layoutMtk['full_height']);
        $this->assertTrue($layoutIpa['full_height']);
        $this->assertFalse($layoutIps['full_height']);
        $this->assertGreaterThan(5, $layoutMtk['page1_lines']);
        $this->assertGreaterThan(5, $layoutIpa['page1_lines']);
        $this->assertLessThanOrEqual(5, $layoutIps['page1_lines']);

        // 3. Uji cetak LJK: IPA & Matematika memakai kelas full-height, sedangkan Pendidikan Pancasila tetap normal
        $mapelIpa = MataPelajaran::create([
            'lembaga_id'     => $this->kelas->lembaga_id,
            'kode'           => 'IPA-07',
            'mata_pelajaran' => 'IPA',
        ]);
        $mapelPkn = MataPelajaran::create([
            'lembaga_id'     => $this->kelas->lembaga_id,
            'kode'           => 'PKN-07',
            'mata_pelajaran' => 'Pendidikan Pancasila',
        ]);

        $ujianMtk = Ujian::create([
            'kode_ujian'        => 'UJN-MTK-FULL',
            'nama_ujian'        => 'PAS Matematika Full Essay',
            'kelas_id'          => $this->kelas->id,
            'mapel_id'          => $this->mapel->id, // Matematika
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 20,
            'jumlah_soal_essay' => 5,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        $ujianIpa = Ujian::create([
            'kode_ujian'        => 'UJN-IPA-FULL',
            'nama_ujian'        => 'PAS IPA Full Essay',
            'kelas_id'          => $this->kelas->id,
            'mapel_id'          => $mapelIpa->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 20,
            'jumlah_soal_essay' => 3,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        $ujianPkn = Ujian::create([
            'kode_ujian'        => 'UJN-PKN-STD',
            'nama_ujian'        => 'PAS Pendidikan Pancasila',
            'kelas_id'          => $this->kelas->id,
            'mapel_id'          => $mapelPkn->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 20,
            'jumlah_soal_essay' => 5,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        $resMtk = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianMtk->id));
        $resMtk->assertStatus(200);
        $resMtk->assertSee('ljk-content is-essay-full', false);
        $resMtk->assertSee('essay-section-p1 is-full-height', false);

        $resIpa = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianIpa->id));
        $resIpa->assertStatus(200);
        $resIpa->assertSee('ljk-content is-essay-full', false);
        $resIpa->assertSee('essay-section-p1 is-full-height', false);

        $resPkn = $this->actingAs($this->admin)->get(route('ujian.cetak-ljk', $ujianPkn->id));
        $resPkn->assertStatus(200);
        $resPkn->assertDontSee('ljk-content is-essay-full', false);
        $resPkn->assertDontSee('essay-section-p1 is-full-height', false);

        // 4. Verifikasi tampilan mobile Flutter pada halaman Soal Ujian & Pengaturan Ujian
        $soalRes = $this->actingAs($this->admin)->get(route('ujian.soal'));
        $soalRes->assertStatus(200);
        $soalRes->assertSee('soalMobileFlutterView', false);
        $soalRes->assertSee('fl-exam-card', false);
        $soalRes->assertSee('soalMobileBottomBar', false);
        $soalRes->assertSee('soalFilterSheet', false);
        $soalRes->assertSee('soalMoreSheet', false);
        $soalRes->assertSee('PAS Matematika Full Essay');
        $soalRes->assertDontSee('+ Buat Ujian Baru</span>', false);

        $pengaturanRes = $this->actingAs($this->admin)->get(route('ujian.pengaturan'));
        $pengaturanRes->assertStatus(200);
        $pengaturanRes->assertSee('fl-pengaturan-mobile-list', false);
        $pengaturanRes->assertSee('fl-list-tile', false);
    }

    public function test_koreksi_ljk_mendeteksi_salah_mata_pelajaran_dari_qr_dan_barcode_tanpa_menimpa_nilai(): void
    {
        $lembaga = \App\Models\Lembaga::where('kode', 'smp')->first() ?: \App\Models\Lembaga::first();
        $mapelPkn = MataPelajaran::create([
            'lembaga_id'     => $lembaga->id,
            'kode'           => 'PPKN-7',
            'mata_pelajaran' => 'Pendidikan Pancasila',
        ]);

        // Ujian aktif salah: Pendidikan Pancasila (25 PG)
        $ujianPkn = Ujian::create([
            'kode_ujian'    => 'UJN-PPKN-25',
            'nama_ujian'    => 'PAS Pendidikan Pancasila 7A',
            'mapel_id'      => $mapelPkn->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 25,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // Ujian asli pada LJK: Matematika (20 PG)
        $ujianMtk = Ujian::create([
            'kode_ujian'    => 'UJN-MTK-20',
            'nama_ujian'    => 'PAS Matematika 7A',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // 1. Uji via QR Payload milik Matematika yang diunggah ke ujian Pendidikan Pancasila
        $w = 1200;
        $h = 1700;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);
        imagefilledrectangle($img, 50, 50, 110, 110, $black);
        imagefilledrectangle($img, $w - 110, 50, $w - 50, 110, $black);
        imagefilledrectangle($img, 50, $h - 110, 110, $h - 50, $black);
        imagefilledrectangle($img, $w - 110, $h - 110, $w - 50, $h - 50, $black);

        $tmpQr = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_mismatch_qr_' . uniqid() . '.jpg';
        imagejpeg($img, $tmpQr, 85);

        $uploadedQr = new UploadedFile($tmpQr, 'mtk_ljk.jpg', 'image/jpeg', null, true);
        $resQr = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujianPkn->id), [
            'file_scan'   => $uploadedQr,
            'page_number' => 1,
            'qr_payload'  => LjkTemplateService::makeQrPayload($ujianMtk, $this->siswa),
        ]);
        @unlink($tmpQr);

        $resQr->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.berhasil', 0)
            ->assertJsonPath('data.salah_ujian', 1)
            ->assertJsonPath('data.rincian.0.exam_mismatch', true)
            ->assertJsonPath('data.rincian.0.status_scan', 'salah_ujian')
            ->assertJsonPath('data.rincian.0.detected_ujian_id', $ujianMtk->id)
            ->assertJsonPath('data.rincian.0.detected_ujian_mapel', 'Matematika');

        // Pastikan TIDAK ada nilai yang masuk/menimpa ujian Pendidikan Pancasila
        $this->assertDatabaseMissing('ujian_hasil', [
            'ujian_id' => $ujianPkn->id,
            'siswa_id' => $this->siswa->id,
        ]);

        // 2. Uji via Barcode 1D (LJK-{ujianMtk->id}-{siswa->id}) tanpa qr_payload client
        $w2 = 1400;
        $h2 = 1925;
        $img2 = imagecreatetruecolor($w2, $h2);
        $white2 = imagecolorallocate($img2, 255, 255, 255);
        $black2 = imagecolorallocate($img2, 0, 0, 0);
        imagefill($img2, 0, 0, $white2);
        imagefilledrectangle($img2, 42, 74, 102, 134, $black2);
        imagefilledrectangle($img2, 1185, 74, 1245, 134, $black2);
        imagefilledrectangle($img2, 42, 1772, 102, 1832, $black2);
        imagefilledrectangle($img2, 1185, 1772, 1245, 1832, $black2);

        $bcPayload = LjkTemplateService::makeBarcodePayload($ujianMtk, $this->siswa);
        $bars = \App\Services\Omr\QrCodeGenerator::encodeCode128B($bcPayload);
        $bcStartX = 910;
        $bcStartY = 145;
        foreach ($bars as $bIdx => $isDark) {
            if ($isDark) {
                imagefilledrectangle($img2, $bcStartX + $bIdx, $bcStartY, $bcStartX + $bIdx, $bcStartY + 70, $black2);
            }
        }

        $tmpBc = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_mismatch_bc_' . uniqid() . '.jpg';
        imagejpeg($img2, $tmpBc, 85);
        imagedestroy($img);
        imagedestroy($img2);

        $uploadedBc = new UploadedFile($tmpBc, 'mtk_barcode.jpg', 'image/jpeg', null, true);
        $resBc = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujianPkn->id), [
            'file_scan'   => $uploadedBc,
            'page_number' => 1,
            'qr_payload'  => null,
        ]);
        @unlink($tmpBc);

        $resBc->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.salah_ujian', 1)
            ->assertJsonPath('data.rincian.0.exam_mismatch', true)
            ->assertJsonPath('data.rincian.0.detected_ujian_id', $ujianMtk->id);

        $this->assertDatabaseMissing('ujian_hasil', [
            'ujian_id' => $ujianPkn->id,
            'siswa_id' => $this->siswa->id,
        ]);
    }

    public function test_omr_akurat_20_pg_pada_gambar_terkompresi_rendah_pudar_dan_sedikit_bergeser(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-MTK-COMP20',
            'nama_ujian'    => 'PAS Matematika 20 PG Kompresi',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 5.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        $opsiPattern = ['A', 'B', 'C', 'D'];
        $expectedAnswers = [];
        for ($no = 1; $no <= 20; $no++) {
            $kunci = $opsiPattern[($no - 1) % 4];
            $expectedAnswers[$no] = $kunci;
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => $kunci,
                'bobot'         => 5.0,
            ]);
        }

        // Simulasikan PDF hasil kompresi kecil (6 MB): resolusi lebih rendah (950x1343), kontras agak pudar,
        // marker abu-abu gelap, grid sedikit bergeser (+1.3mm X, -1.0mm Y), dan JPEG quality 35!
        $w = 950;
        $h = 1343;
        $img = imagecreatetruecolor($w, $h);
        $paper = imagecolorallocate($img, 232, 232, 232);
        $markerCol = imagecolorallocate($img, 82, 82, 82);
        $headerCol = imagecolorallocate($img, 68, 68, 68);
        $headerTextWhite = imagecolorallocate($img, 225, 225, 225);
        $ringCol = imagecolorallocate($img, 120, 120, 120);
        $letterHint = imagecolorallocate($img, 165, 165, 165);
        $fadedPencil = imagecolorallocate($img, 122, 122, 122); // pensil agak tipis & pudar akibat kompresi
        imagefilledrectangle($img, 0, 0, $w, $h, $paper);

        $mmToPxX = $w / 210.0;
        $mmToPxY = $h / 297.0;
        $mSizeW = (int) round(10.0 * $mmToPxX);
        $mSizeH = (int) round(10.0 * $mmToPxY);
        $tlLeft = (int) round(8.0 * $mmToPxX);
        $tlTop  = (int) round(8.0 * $mmToPxY);
        $trLeft = (int) round(192.0 * $mmToPxX);
        $blTop  = (int) round(279.0 * $mmToPxY);

        imagefilledrectangle($img, $tlLeft, $tlTop, $tlLeft + $mSizeW, $tlTop + $mSizeH, $markerCol);
        imagefilledrectangle($img, $trLeft, $tlTop, $trLeft + $mSizeW, $tlTop + $mSizeH, $markerCol);
        imagefilledrectangle($img, $tlLeft, $blTop, $tlLeft + $mSizeW, $blTop + $mSizeH, $markerCol);
        imagefilledrectangle($img, $trLeft, $blTop, $trLeft + $mSizeW, $blTop + $mSizeH, $markerCol);

        $tlCx = $tlLeft + ($mSizeW / 2.0);
        $tlCy = $tlTop + ($mSizeH / 2.0);
        $refW = ($trLeft + ($mSizeW / 2.0)) - $tlCx;
        $refH = ($blTop + ($mSizeH / 2.0)) - $tlCy;

        // Gambar bar header kolom sedikit pudar dengan celah putih (simulasi teks "NOMOR 1 - 5" blur)
        $headerBottomV = LjkTemplateService::getNominalHeaderBottomV();
        $headerTopV = $headerBottomV - (5.0 / LjkTemplateService::REF_HEIGHT_MM);
        foreach (LjkTemplateService::getColumnHeaderBands(20) as $band) {
            $hx1 = (int) round($tlCx + $band['u1'] * $refW);
            $hx2 = (int) round($tlCx + $band['u2'] * $refW);
            $hy1 = (int) round($tlCy + $headerTopV * $refH);
            $hy2 = (int) round($tlCy + $headerBottomV * $refH);
            imagefilledrectangle($img, $hx1, $hy1, $hx2, $hy2, $headerCol);
            // Garis teks putih di tengah bar header
            $midY = (int) round(($hy1 + $hy2) / 2);
            for ($tx = $hx1 + 14; $tx < $hx2 - 14; $tx += 9) {
                imagefilledrectangle($img, $tx, $midY - 2, $tx + 3, $midY + 2, $headerTextWhite);
            }
        }

        // Pergeseran halus (+1.3mm X, -1.0mm Y) yang kerap muncul saat kompresor PDF me-resample halaman
        $shiftU = 1.3 / LjkTemplateService::REF_WIDTH_MM;
        $shiftV = -1.0 / LjkTemplateService::REF_HEIGHT_MM;

        $bubbleCoords = LjkTemplateService::getBubbleCoordinates(20, 4);
        $diam = (int) round(4.5 * $mmToPxX);

        foreach ($bubbleCoords as $no => $opsiList) {
            foreach ($opsiList as $opsi => $coord) {
                $px = (int) round($tlCx + (($coord['u'] + $shiftU) * $refW));
                $py = (int) round($tlCy + (($coord['v'] + $shiftV) * $refH));
                imageellipse($img, $px, $py, $diam, $diam, $ringCol);
                // Titik kecil simulasi huruf cetak A/B/C/D di tengah bulatan kosong
                imagefilledrectangle($img, $px - 1, $py - 2, $px + 1, $py + 2, $letterHint);

                if ($expectedAnswers[$no] === $opsi) {
                    imagefilledellipse($img, $px, $py, max(6, $diam - 4), max(6, $diam - 4), $fadedPencil);
                }
            }
        }

        $tmpCompressed = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_omr_comp35_' . uniqid() . '.jpg';
        imagejpeg($img, $tmpCompressed, 35); // Kompresi berat kualitas 35
        imagedestroy($img);

        $uploadedFile = new UploadedFile($tmpCompressed, 'ljk_compressed_6mb_page1.jpg', 'image/jpeg', null, true);
        $res = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujian->id), [
            'file_scan'   => $uploadedFile,
            'page_number' => 1,
            'qr_payload'  => LjkTemplateService::makeQrPayload($ujian, $this->siswa),
        ]);
        @unlink($tmpCompressed);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rincian.0.jumlah_benar', 20)
            ->assertJsonPath('data.rincian.0.jumlah_salah', 0)
            ->assertJsonPath('data.rincian.0.jumlah_kosong', 0)
            ->assertJsonPath('data.rincian.0.nilai_akhir', 100)
            ->assertJsonPath('data.rincian.0.status_scan', 'valid');
    }

    public function test_halaman_koreksi_memiliki_filter_mapel_modal_cek_manual_dan_tabel_anti_geser(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-UI-KOR',
            'nama_ujian'    => 'PAS Matematika UI Koreksi',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 5.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        for ($no = 1; $no <= 20; $no++) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => 'A',
                'bobot'         => 5.0,
            ]);
        }

        // 1. Halaman /ujian/koreksi menampilkan alur Langkah 1 (filter kelas & mapel), target aktif,
        // tabel hasil anti-pergeseran checkbox Filament, serta modal Cek & Koreksi Manual
        $pageRes = $this->actingAs($this->admin)->get(route('ujian.koreksi', [
            'filter_kelas_id' => $this->kelas->id,
            'filter_mapel_id' => $this->mapel->id,
            'ujian_id'        => $ujian->id,
        ]));
        $pageRes->assertStatus(200);
        $pageRes->assertSee('koreksiFilterKelas', false);
        $pageRes->assertSee('koreksiFilterMapel', false);
        $pageRes->assertSee('Verifikasi Mapel Otomatis Aktif');
        $pageRes->assertSee('data-no-filament-table="true"', false);
        $pageRes->assertSee('modalCekManual', false);
        $pageRes->assertSee('openCekManualModal', false);

        // 2. Uji perbaikan jawaban ganda lewat endpoint JSON yang dipanggil modal Cek Manual
        $jawabanAwal = [];
        for ($no = 1; $no <= 20; $no++) {
            $jawabanAwal[$no] = in_array($no, [4, 15], true) ? 'GANDA' : 'A';
        }
        $hasil = UjianHasil::create([
            'ujian_id'      => $ujian->id,
            'siswa_id'      => $this->siswa->id,
            'jawaban_siswa' => $jawabanAwal,
            'jumlah_benar'  => 18,
            'jumlah_salah'  => 2,
            'jumlah_kosong' => 0,
            'nilai_pg'      => 90.0,
            'nilai_akhir'   => 90.0,
            'status_scan'   => 'perlu_cek_manual',
            'catatan_scan'  => 'Nomor 4 terdeteksi jawaban ganda (A, B).; Nomor 15 terdeteksi jawaban ganda (B, C).',
            'waktu_scan'    => now(),
        ]);

        $jawabanPerbaikan = $jawabanAwal;
        $jawabanPerbaikan[4] = 'A';
        $jawabanPerbaikan[15] = 'A';

        $fixRes = $this->actingAs($this->admin)->postJson(
            route('ujian.update-hasil-manual', [$ujian->id, $hasil->id]),
            ['jawaban' => $jawabanPerbaikan]
        );

        $fixRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jumlah_benar', 20)
            ->assertJsonPath('data.jumlah_salah', 0)
            ->assertJsonPath('data.jumlah_kosong', 0)
            ->assertJsonPath('data.status_scan', 'valid')
            ->assertJsonPath('data.nama_siswa', 'Ahmad Santri Uji');

        $this->assertEquals(100.0, (float) $fixRes->json('data.nilai_akhir'));
    }

    public function test_siswa_tidak_hadir_di_daftar_hadir_tidak_masuk_daftar_nilai_statistik_omr_dan_essay(): void
    {
        $siswaIzin = Siswa::create([
            'nama_lengkap'  => 'Dafa Koirul Najwan',
            'nisn'          => '3130764261',
            'jenis_kelamin' => 'L',
            'kelas'         => $this->kelas->nama_kelas,
            'status'        => 'aktif',
        ]);

        $ujian = Ujian::create([
            'kode_ujian'        => 'UJN-ABSEN-MTK',
            'nama_ujian'        => 'PAS Matematika Integrasi Daftar Hadir',
            'mapel_id'          => $this->mapel->id,
            'kelas_id'          => $this->kelas->id,
            'guru_id'           => $this->admin->id,
            'jumlah_soal'       => 10,
            'jumlah_soal_essay' => 5,
            'jumlah_opsi'       => 4,
            'bobot_benar'       => 1.0,
            'bobot_pg'          => 70,
            'bobot_essay'       => 30,
            'tanggal_ujian'     => now()->toDateString(),
            'status'            => 'aktif',
        ]);

        for ($no = 1; $no <= 10; $no++) {
            UjianKunci::create([
                'ujian_id'      => $ujian->id,
                'nomor_soal'    => $no,
                'kunci_jawaban' => 'A',
                'bobot'         => 1.0,
            ]);
        }

        // Catat Daftar Hadir: Ahmad Santri Uji = hadir, Dafa Koirul Najwan = izin (tidak ikut ujian)
        \App\Models\UjianDaftarHadir::create([
            'ujian_id'    => $ujian->id,
            'siswa_id'    => $this->siswa->id,
            'nomor_ujian' => '01',
            'status'      => 'hadir',
        ]);
        \App\Models\UjianDaftarHadir::create([
            'ujian_id'    => $ujian->id,
            'siswa_id'    => $siswaIzin->id,
            'nomor_ujian' => '08',
            'status'      => 'izin',
        ]);

        // 1. Kandidat OCR tidak boleh menyertakan siswa yang tidak hadir
        $ocrCandidates = \App\Services\Omr\LjkOcrService::getCandidateSiswas($ujian);
        $this->assertFalse($ocrCandidates->contains('id', $siswaIzin->id));
        $this->assertTrue($ocrCandidates->contains('id', $this->siswa->id));

        // 2. Scan OMR yang teridentifikasi ke siswa Izin tidak boleh tersimpan ke ujian_hasil
        $w = 900;
        $h = 1270;
        $img = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);
        imagefilledrectangle($img, 40, 40, 90, 90, $black);
        imagefilledrectangle($img, $w - 90, 40, $w - 40, 90, $black);
        imagefilledrectangle($img, 40, $h - 90, 90, $h - 40, $black);
        imagefilledrectangle($img, $w - 90, $h - 90, $w - 40, $h - 40, $black);

        $tmpScan = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_absent_scan_' . uniqid() . '.jpg';
        imagejpeg($img, $tmpScan, 85);
        imagedestroy($img);

        $uploadedFile = new UploadedFile($tmpScan, 'scan_absent.jpg', 'image/jpeg', null, true);
        $scanRes = $this->actingAs($this->admin)->postJson(route('ujian.process-scan', $ujian->id), [
            'file_scan'   => $uploadedFile,
            'page_number' => 1,
            'qr_payload'  => LjkTemplateService::makeQrPayload($ujian, $siswaIzin),
        ]);
        @unlink($tmpScan);

        $scanRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rincian.0.siswa_id', null)
            ->assertJsonPath('data.rincian.0.siswa_tidak_hadir', true)
            ->assertJsonPath('data.rincian.0.detected_absent_status', 'Izin')
            ->assertJsonPath('data.rincian.0.status_scan', 'perlu_cek_manual');

        $this->assertDatabaseMissing('ujian_hasil', [
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswaIzin->id,
        ]);

        // 3. Assign manual ke siswa tidak hadir harus ditolak (422)
        $assignRes = $this->actingAs($this->admin)->postJson(route('ujian.assign-hasil-siswa', $ujian->id), [
            'siswa_id' => $siswaIzin->id,
            'jawaban'  => [1 => 'A'],
        ]);
        $assignRes->assertStatus(422)->assertJsonPath('success', false);

        // 4. Input Nilai Essay juga otomatis melewati siswa tidak hadir
        $essayRes = $this->actingAs($this->admin)->post(route('ujian.save-essay', $ujian->id), [
            'nilai_essay' => [
                $this->siswa->id => 80,
                $siswaIzin->id   => 75,
            ],
        ]);
        $essayRes->assertRedirect();
        $this->assertDatabaseHas('ujian_hasil', ['ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id, 'nilai_essay' => 80]);
        $this->assertDatabaseMissing('ujian_hasil', ['ujian_id' => $ujian->id, 'siswa_id' => $siswaIzin->id]);

        // 5. Simulasi data lama yang sudah terlanjur masuk di DB (persis kasus produksi):
        //    Daftar Nilai, Statistik, dan Analisis Soal harus langsung mengecualikannya!
        UjianHasil::where('ujian_id', $ujian->id)->where('siswa_id', $this->siswa->id)->update([
            'nilai_pg'    => 90,
            'nilai_essay' => 80,
            'nilai_akhir' => 87,
        ]);
        UjianHasil::create([
            'ujian_id'      => $ujian->id,
            'siswa_id'      => $siswaIzin->id,
            'jawaban_siswa' => [1 => 'A', 2 => 'A', 3 => 'A'],
            'jumlah_benar'  => 3,
            'jumlah_salah'  => 7,
            'jumlah_kosong' => 0,
            'nilai_pg'      => 30,
            'nilai_akhir'   => 21,
            'status_scan'   => 'perlu_cek_manual',
            'waktu_scan'    => now(),
        ]);

        $ujianFresh = $ujian->fresh();
        $stat = $ujianFresh->statistik;
        $this->assertSame(1, $stat['total_peserta']);
        $this->assertEquals(87.0, (float) $stat['rata_rata']);
        $this->assertEquals(87.0, (float) $stat['nilai_terendah']);

        $hasilPage = $this->actingAs($this->admin)->get(route('ujian.hasil', $ujian->id));
        $hasilPage->assertStatus(200);
        $hasilPage->assertSee('Daftar Nilai Siswa (1)');
        $hasilPage->assertSee('Peserta Tidak Mengikuti Ujian (1 Siswa', false);
        $hasilPage->assertSee('Dafa Koirul Najwan (Izin)');
        $hasilPage->assertDontSee('>21.0<', false);

        // 6. Saat Daftar Hadir disimpan ulang, record nilai lama milik siswa tidak hadir dibersihkan permanen dari DB
        $saveDhRes = $this->actingAs($this->admin)->post(route('ujian.daftar-hadir.save', $ujian->id), [
            'status' => [
                $this->siswa->id => 'hadir',
                $siswaIzin->id   => 'izin',
            ],
        ]);
        $saveDhRes->assertRedirect();
        $this->assertDatabaseMissing('ujian_hasil', [
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswaIzin->id,
        ]);
        $this->assertDatabaseHas('ujian_hasil', [
            'ujian_id' => $ujian->id,
            'siswa_id' => $this->siswa->id,
        ]);
    }

    public function test_dropdown_pilih_ujian_modern_di_halaman_nilai_dan_koreksi_memprioritaskan_ujian_bernilai(): void
    {
        $lembaga = \App\Models\Lembaga::where('kode', 'smp')->first() ?: \App\Models\Lembaga::first();
        $mapelPkn = MataPelajaran::create([
            'lembaga_id'     => $lembaga->id,
            'kode'           => 'PPKN-PICK',
            'mata_pelajaran' => 'Pendidikan Pancasila',
        ]);

        // Ujian 1 (belum ada nilai, urutan alfabetis lebih dulu)
        $ujianKosong = Ujian::create([
            'kode_ujian'    => 'UJN-PICK-KOSONG',
            'nama_ujian'    => 'PENILAIAN AKHIR SEMESTER GANJIL',
            'mapel_id'      => $mapelPkn->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 25,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // Ujian 2 (sudah ada nilai peserta)
        $ujianBernilai = Ujian::create([
            'kode_ujian'    => 'UJN-PICK-NILAI',
            'nama_ujian'    => 'PENILAIAN AKHIR SEMESTER GANJIL',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 20,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        UjianHasil::create([
            'ujian_id'      => $ujianBernilai->id,
            'siswa_id'      => $this->siswa->id,
            'jawaban_siswa' => [1 => 'A'],
            'jumlah_benar'  => 18,
            'jumlah_salah'  => 2,
            'jumlah_kosong' => 0,
            'nilai_pg'      => 90,
            'nilai_akhir'   => 90,
            'status_scan'   => 'valid',
            'waktu_scan'    => now(),
        ]);

        // 1. Buka /ujian/nilai tanpa ujian_id -> otomatis pilih ujian yang sudah bernilai & tampilkan rich exam picker
        $nilaiRes = $this->actingAs($this->admin)->get(route('ujian.nilai'));
        $nilaiRes->assertStatus(200);
        $nilaiRes->assertSee('nilaiExamPickerTrigger', false);
        $nilaiRes->assertSee('nilaiFilterKelas', false);
        $nilaiRes->assertSee('nilaiFilterMapel', false);
        $nilaiRes->assertSee('Sudah Ada Nilai');
        $nilaiRes->assertSee('1 Sudah Ada Nilai');
        $nilaiRes->assertSee('1 Siswa');
        $nilaiRes->assertSee($this->mapel->mata_pelajaran);

        // 2. Buka /ujian/koreksi -> juga menampilkan rich exam picker dengan ID filter yang kompatibel
        $korRes = $this->actingAs($this->admin)->get(route('ujian.koreksi', ['ujian_id' => $ujianKosong->id]));
        $korRes->assertStatus(200);
        $korRes->assertSee('koreksiExamPickerTrigger', false);
        $korRes->assertSee('koreksiFilterKelas', false);
        $korRes->assertSee('koreksiFilterMapel', false);
    }

    public function test_upload_word_bahasa_arab_pilihan_ganda_huruf_hijaiyah_abjad_inline_tabel_dan_kunci_arab(): void
    {
        $ujian = Ujian::create([
            'kode_ujian'    => 'UJN-ARAB-01',
            'nama_ujian'    => 'PAS Bahasa Arab',
            'mapel_id'      => $this->mapel->id,
            'kelas_id'      => $this->kelas->id,
            'guru_id'       => $this->admin->id,
            'jumlah_soal'   => 1,
            'jumlah_opsi'   => 4,
            'bobot_benar'   => 1.0,
            'tanggal_ujian' => now()->toDateString(),
            'status'        => 'aktif',
        ]);

        // Buat file .docx sintetis berisi 6 skenario nyata soal Bahasa Arab (termasuk RLM \u200F, 4/5 opsi Abjad,
        // urutan Hijaiyah أ ب ت ث ج, inline 2-kolom, tabel opsi, angka Arab-Indic, dan auto-numbering arabicAbjad)
        $docxPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_arab_' . uniqid() . '.docx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($docxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
    <Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>
</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>');

        $zip->addFromString('word/numbering.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:abstractNum w:abstractNumId="1">
        <w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="arabicAbjad"/></w:lvl>
    </w:abstractNum>
    <w:num w:numId="10"><w:abstractNumId w:val="1"/></w:num>
</w:numbering>');

        $rlm = "\u{200F}";
        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:body>
        <!-- Soal 1: Persis kasus screenshot user (أ. ب. ج. د. dengan karakter RLM tersembunyi + Kunci: B) -->
        <w:p><w:r><w:t>1. مَنْ أَوَّلُ مَنْ وَضَعَ التَّقْوِيمَ الهِجْرِيَّ؟</w:t></w:r></w:p>
        <w:p><w:r><w:t>' . $rlm . 'أ. أَبُو بَكْرٍ الصِّدِّيقُ</w:t></w:r></w:p>
        <w:p><w:r><w:t>' . $rlm . 'ب. عُمَرُ بْنُ الخَطَّابِ</w:t></w:r></w:p>
        <w:p><w:r><w:t>' . $rlm . 'ج. عُثْمَانُ بْنُ عَفَّانَ</w:t></w:r></w:p>
        <w:p><w:r><w:t>' . $rlm . 'د. عَلِيُّ بْنُ أَبِي طَالِبٍ</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: B</w:t></w:r></w:p>

        <!-- Soal 2: Nomor Arab-Indic + 5 opsi Abjad (هـ.) + Kunci huruf Arab -->
        <w:p><w:r><w:t>٢. مَا مَعْنَى كَلِمَةِ المَدْرَسَةُ؟</w:t></w:r></w:p>
        <w:p><w:r><w:t>(أ) Rumah</w:t></w:r></w:p>
        <w:p><w:r><w:t>(ب) Masjid</w:t></w:r></w:p>
        <w:p><w:r><w:t>(ج) Pasar</w:t></w:r></w:p>
        <w:p><w:r><w:t>(د) Kantor</w:t></w:r></w:p>
        <w:p><w:r><w:t>(هـ) Sekolah</w:t></w:r></w:p>
        <w:p><w:r><w:t>الإجابة: هـ</w:t></w:r></w:p>

        <!-- Soal 3: Opsi inline 2 kolom per baris + Kunci bahasa Arab -->
        <w:p><w:r><w:t>3. أَيْنَ القَلَمُ؟</w:t></w:r></w:p>
        <w:p><w:r><w:t>أ. عَلَى المَكْتَبِ   ب. فِي الحَقِيبَةِ</w:t></w:r></w:p>
        <w:p><w:r><w:t>ج. تَحْتَ الكُرْسِيِّ   د. أَمَامَ البَابِ</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: ج</w:t></w:r></w:p>

        <!-- Soal 4: Urutan huruf Hijaiyah (أ ب ت ث ج) + Kunci ث (= D) -->
        <w:p><w:r><w:t>4. اِخْتَرْ الجَوَابَ الصَّحِيحَ!</w:t></w:r></w:p>
        <w:p><w:r><w:t>أ. كِتَابٌ</w:t></w:r></w:p>
        <w:p><w:r><w:t>ب. قَلَمٌ</w:t></w:r></w:p>
        <w:p><w:r><w:t>ت. دَفْتَرٌ</w:t></w:r></w:p>
        <w:p><w:r><w:t>ث. مِسْطَرَةٌ</w:t></w:r></w:p>
        <w:p><w:r><w:t>ج. مِمْسَحَةٌ</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: ث</w:t></w:r></w:p>

        <!-- Soal 5: Auto-numbering Microsoft Word format arabicAbjad -->
        <w:p><w:r><w:t>5. مَنْ رَسُولُنَا؟</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="10"/></w:numPr></w:pPr><w:r><w:t>مُحَمَّدٌ صَلَّى اللَّهُ عَلَيْهِ وَسَلَّمَ</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="10"/></w:numPr></w:pPr><w:r><w:t>إِبْرَاهِيمُ عَلَيْهِ السَّلَامُ</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="10"/></w:numPr></w:pPr><w:r><w:t>مُوسَى عَلَيْهِ السَّلَامُ</w:t></w:r></w:p>
        <w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="10"/></w:numPr></w:pPr><w:r><w:t>عِيسَى عَلَيْهِ السَّلَامُ</w:t></w:r></w:p>
        <w:p><w:r><w:t>Kunci: أ</w:t></w:r></w:p>

        <!-- Soal 6: Opsi Arab dalam tabel 2 kolom -->
        <w:p><w:r><w:t>6. كَمْ عَدَدُ أَرْكَانِ الإِسْلَامِ؟</w:t></w:r></w:p>
        <w:tbl>
            <w:tr>
                <w:tc><w:p><w:r><w:t>أ. ثَلَاثَةٌ</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>ب. أَرْبَعَةٌ</w:t></w:r></w:p></w:tc>
            </w:tr>
            <w:tr>
                <w:tc><w:p><w:r><w:t>ج. خَمْسَةٌ</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:r><w:t>د. سِتَّةٌ</w:t></w:r></w:p></w:tc>
            </w:tr>
        </w:tbl>
        <w:p><w:r><w:t>الجواب: ج</w:t></w:r></w:p>
    </w:body>
</w:document>';

        $zip->addFromString('word/document.xml', $docXml);
        $zip->close();

        $uploadedDocx = new UploadedFile(
            $docxPath,
            'soal_bahasa_arab.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        $res = $this->actingAs($this->admin)->post(route('ujian.upload-word', $ujian->id), [
            'file_word'      => $uploadedDocx,
            'timer_per_soal' => 90,
        ]);
        @unlink($docxPath);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame(6, $ujian->jumlah_soal);
        $this->assertSame(5, $ujian->jumlah_opsi);

        $soals = $ujian->soalsPg()->get()->keyBy('nomor_soal');

        // Soal 1: persis seperti screenshot user — opsi terpisah dari pertanyaan!
        $this->assertSame('مَنْ أَوَّلُ مَنْ وَضَعَ التَّقْوِيمَ الهِجْرِيَّ؟', $soals[1]->pertanyaan);
        $this->assertSame('أَبُو بَكْرٍ الصِّدِّيقُ', $soals[1]->opsi_a);
        $this->assertSame('عُمَرُ بْنُ الخَطَّابِ', $soals[1]->opsi_b);
        $this->assertSame('عُثْمَانُ بْنُ عَفَّانَ', $soals[1]->opsi_c);
        $this->assertSame('عَلِيُّ بْنُ أَبِي طَالِبٍ', $soals[1]->opsi_d);
        $this->assertSame('B', $soals[1]->kunci_jawaban);

        // Soal 2: nomor Arab-Indic + 5 opsi (هـ -> E) + kunci Arab الإجابة: هـ
        $this->assertSame('مَا مَعْنَى كَلِمَةِ المَدْرَسَةُ؟', $soals[2]->pertanyaan);
        $this->assertSame('Rumah', $soals[2]->opsi_a);
        $this->assertSame('Sekolah', $soals[2]->opsi_e);
        $this->assertSame('E', $soals[2]->kunci_jawaban);

        // Soal 3: inline 2 kolom per baris + kunci ج -> C
        $this->assertSame('عَلَى المَكْتَبِ', $soals[3]->opsi_a);
        $this->assertSame('فِي الحَقِيبَةِ', $soals[3]->opsi_b);
        $this->assertSame('تَحْتَ الكُرْسِيِّ', $soals[3]->opsi_c);
        $this->assertSame('أَمَامَ البَابِ', $soals[3]->opsi_d);
        $this->assertSame('C', $soals[3]->kunci_jawaban);

        // Soal 4: urutan Hijaiyah أ ب ت ث ج -> A B C D E + kunci ث -> D
        $this->assertSame('كِتَابٌ', $soals[4]->opsi_a);
        $this->assertSame('قَلَمٌ', $soals[4]->opsi_b);
        $this->assertSame('دَفْتَرٌ', $soals[4]->opsi_c);
        $this->assertSame('مِسْطَرَةٌ', $soals[4]->opsi_d);
        $this->assertSame('مِمْسَحَةٌ', $soals[4]->opsi_e);
        $this->assertSame('D', $soals[4]->kunci_jawaban);

        // Soal 5: auto-numbering Word arabicAbjad + kunci أ -> A
        $this->assertSame('مُحَمَّدٌ صَلَّى اللَّهُ عَلَيْهِ وَسَلَّمَ', $soals[5]->opsi_a);
        $this->assertSame('عِيسَى عَلَيْهِ السَّلَامُ', $soals[5]->opsi_d);
        $this->assertSame('A', $soals[5]->kunci_jawaban);

        // Soal 6: opsi Arab di dalam tabel 2 kolom + الجواب: ج -> C
        $this->assertSame('ثَلَاثَةٌ', $soals[6]->opsi_a);
        $this->assertSame('أَرْبَعَةٌ', $soals[6]->opsi_b);
        $this->assertSame('خَمْسَةٌ', $soals[6]->opsi_c);
        $this->assertSame('سِتَّةٌ', $soals[6]->opsi_d);
        $this->assertSame('C', $soals[6]->kunci_jawaban);

        // Verifikasi halaman Kelola Butir Soal merender dir="auto" dan opsi A-D secara terpisah
        $butirRes = $this->actingAs($this->admin)->get(route('ujian.butir-soal', $ujian->id));
        $butirRes->assertStatus(200);
        $butirRes->assertSee('dir="auto"', false);
        $butirRes->assertSee('أَبُو بَكْرٍ الصِّدِّيقُ');
        $butirRes->assertSee('عُمَرُ بْنُ الخَطَّابِ');
    }
}
