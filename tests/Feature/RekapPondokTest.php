<?php

namespace Tests\Feature;

use App\Http\Controllers\RekapPondokController;
use App\Models\MasterDevice;
use App\Models\MasterKelasPengajian;
use App\Models\MasterSesi;
use App\Models\Pendaftaran;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PondokJurnalAbsensi;
use App\Models\PondokJurnalMengaji;
use App\Models\PondokMateri;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapPondokTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role'      => 'yayasan',
            'is_active' => true,
        ]);
    }

    private function createSantriWithPendaftaran(array $siswaAttrs, array $pendaftaranAttrs = []): Siswa
    {
        $pendaftaran = Pendaftaran::create(array_merge([
            'nama_lengkap'  => $siswaAttrs['nama_lengkap'] ?? 'Santri Uji',
            'nisn'          => '00' . rand(10000000, 99999999),
            'nik'           => (string) rand(1000000000000000, 9999999999999999),
            'jenis_kelamin' => $siswaAttrs['jenis_kelamin'] ?? 'Laki-laki',
            'tempat_lahir'  => 'Madiun',
            'tanggal_lahir' => '2010-01-01',
            'alamat_rumah'  => 'Jl. Pondok No. 1',
            'jenjang'       => $siswaAttrs['jenjang'] ?? 'SMP AL MUTTAQIN',
            'status'        => 'diterima',
        ], $pendaftaranAttrs));

        return Siswa::create(array_merge([
            'pendaftaran_id' => $pendaftaran->id,
            'nama_lengkap'   => $pendaftaran->nama_lengkap,
            'kamar'          => 'Putra A (Kamar 1)',
            'jenjang'        => 'SMP AL MUTTAQIN',
            'kelas'          => '7A',
            'jenis_kelamin'  => 'Laki-laki',
            'status'         => 'aktif',
        ], $siswaAttrs));
    }

    public function test_halaman_rekap_pondok_dapat_diakses_dan_menampilkan_menu_sidebar(): void
    {
        // 1. Akses route utama rekap.pondok.index
        $response = $this->actingAs($this->admin)->get(route('rekap.pondok.index'));

        $response->assertStatus(200);
        $response->assertSee('Rekap Presensi Pondok');
        $response->assertSee('Data Presensi Pondok');
        $response->assertSee('Total Target Santri');
        $response->assertSee('Hadir Tepat Waktu');
        $response->assertSee('Terlambat');
        $response->assertSee('Sakit / Izin');
        $response->assertSee('Alpha / Tidak Hadir');
        $response->assertSee('Laporan WhatsApp');
        $response->assertSee('Unduh Rekap');
        $response->assertSee('Cetak PDF');
        $response->assertSee('Sholat'); // Submenu terpisah di sidebar Rekap
        $response->assertSee('Pengajian'); // Submenu terpisah di sidebar Rekap

        // 2. Akses menu terpisah rekap.sholat.index
        $resSholat = $this->actingAs($this->admin)->get(route('rekap.sholat.index'));
        $resSholat->assertStatus(200);
        $resSholat->assertSee('Rekap Presensi Sholat');
        $resSholat->assertSee('Data Presensi Sholat');
        $resSholat->assertSee('Sesi Sholat');
        // Pastikan opsi dropdown sholat hanya 5 waktu baku tanpa duplikasi Sholat:/Sesi:
        $resSholat->assertSee('Semua Sesi Sholat');
        $resSholat->assertSee('>Subuh<', false);
        $resSholat->assertSee('>Dzuhur<', false);
        $resSholat->assertSee('>Ashar<', false);
        $resSholat->assertSee('>Maghrib<', false);
        $resSholat->assertSee('>Isya<', false);
        $resSholat->assertDontSee('Sholat: SUBUH');
        $resSholat->assertDontSee('Sesi: SUBUH');

        // 3. Akses menu terpisah rekap.pengajian.index
        $resPengajian = $this->actingAs($this->admin)->get(route('rekap.pengajian.index'));
        $resPengajian->assertStatus(200);
        $resPengajian->assertSee('Rekap Presensi Pengajian');
        $resPengajian->assertSee('Data Presensi Pengajian');
        $resPengajian->assertSee('Sesi Pengajian');

        // 4. Verifikasi dropdown Jenjang, Kamar, dan Sesi di Modal WhatsApp
        $response->assertSee('id="waJenjangSelect"', false);
        $response->assertSee('id="waKamarSelect"', false);
        $response->assertSee('id="waSessionSelect"', false);

        // Verifikasi dropdown Tanggal dan Kamar di Modal WhatsApp Pengajian
        $resPengajian->assertSee('id="waDateSelect"', false);
        $resPengajian->assertSee('id="waKamarSelect"', false);
        $resPengajian->assertSee('Preview Laporan WhatsApp');

        // 5. Verifikasi teks deskripsi berlebih sudah dihilangkan agar tampilan elegan & bersih
        $response->assertDontSee('Santri aktif dalam sasaran sesi');
        $response->assertDontSee('Tap sebelum batas toleransi');
        $response->assertDontSee('Melewati toleransi batas sesi');
        $response->assertDontSee('Format baku siap kirim ke WhatsApp tanpa embel-embel jenjang sekolah');

        // 6. Verifikasi struktur filter responsif & tabel mobile Flutter horizontal (tanpa kolom Aksi di mobile)
        $resSholat->assertSee('class="rp-filter-row2"', false);
        $resSholat->assertSee('data-no-flutter-mobile="true"', false);
        $resSholat->assertSee('class="rp-col-aksi"', false);
        $resSholat->assertSee('class="rp-mobile-tap-hint"', false);
        $resSholat->assertSee('id="btnBukaPanelFilter"', false);
    }

    public function test_presensi_pondok_harian_menampilkan_status_dan_jam_tap_dengan_benar(): void
    {
        $tanggal = '2026-10-31';

        MasterDevice::create([
            'device_id'   => 'tap_masjid',
            'nama_lokasi' => 'Timur Masjid',
            'kategori'    => 'pondok',
            'is_active'   => true,
        ]);

        $sesiDzuhur = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_DZUHUR',
            'nama_sesi'       => 'Sholat Dzuhur Berjamaah',
            'kategori'        => 'sholat',
            'jam_mulai'       => '11:30:00',
            'jam_selesai'     => '13:00:00',
            'toleransi_menit' => 15,
            'is_active'       => true,
        ]);

        // 1. Santri Hadir Tepat Waktu di Dzuhur (tap 11:40, toleransi s/d 11:45)
        $santriHadir = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Ahmad Dzuhur',
            'kamar'         => 'Putra A (Kamar 1)',
            'jenis_kelamin' => 'Laki-laki',
            'rfid_uid'      => 'UID001',
        ]);

        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiDzuhur->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $santriHadir->id,
            'rfid_uid'         => 'UID001',
            'waktu_tap'        => Carbon::parse("$tanggal 11:40:00"),
            'status_kehadiran' => 'tepat_waktu',
        ]);

        // 2. Santri Terlambat di Dzuhur (tap 12:05)
        $santriTerlambat = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Budi Telat',
            'kamar'         => 'Putra A (Kamar 1)',
            'jenis_kelamin' => 'Laki-laki',
            'rfid_uid'      => 'UID002',
        ]);

        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiDzuhur->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $santriTerlambat->id,
            'rfid_uid'         => 'UID002',
            'waktu_tap'        => Carbon::parse("$tanggal 12:05:00"),
            'status_kehadiran' => 'terlambat',
        ]);

        // 3. Santri Izin Sambang
        $santriIzin = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Chandra Izin',
            'kamar'         => 'Putra A (Kamar 2)',
            'jenis_kelamin' => 'Laki-laki',
            'rfid_uid'      => 'UID003',
        ]);

        PerizinanSambang::create([
            'siswa_id'        => $santriIzin->id,
            'nama'            => $santriIzin->nama_lengkap,
            'kamar'           => $santriIzin->kamar,
            'jenjang'         => 'SMP',
            'tanggal_mulai'   => '2026-10-30',
            'tanggal_kembali' => '2026-11-01',
            'keterangan'      => 'Pulang keluarga',
            'status'          => 'sambang',
        ]);

        // 4. Santri Sakit
        $santriSakit = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Dedi Sakit',
            'kamar'         => 'Putra A (Kamar 2)',
            'jenis_kelamin' => 'Laki-laki',
            'rfid_uid'      => 'UID004',
        ]);

        PerizinanSakit::create([
            'siswa_id'      => $santriSakit->id,
            'nama'          => $santriSakit->nama_lengkap,
            'kamar'         => $santriSakit->kamar,
            'jenjang'       => 'SMP',
            'tanggal_sakit' => Carbon::parse($tanggal),
            'sakit'         => 'Demam Tinggi',
            'status'        => 'sakit',
        ]);

        $response = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'rentang' => 'harian',
            'tanggal' => $tanggal,
        ]));

        $response->assertStatus(200);

        $rows = collect($response->viewData('rows'))->keyBy('nama_lengkap');

        $this->assertEquals('H', $rows['Ahmad Dzuhur']['sholat']['dzuhur']['code']);
        $this->assertStringContainsString('11:40', $rows['Ahmad Dzuhur']['sholat']['dzuhur']['jam']);
        $this->assertGreaterThanOrEqual(1, $rows['Ahmad Dzuhur']['total_h']);

        $this->assertEquals('T', $rows['Budi Telat']['sholat']['dzuhur']['code']);
        $this->assertStringContainsString('12:05', $rows['Budi Telat']['sholat']['dzuhur']['jam']);
        $this->assertGreaterThanOrEqual(1, $rows['Budi Telat']['total_t']);

        $this->assertEquals('I', $rows['Chandra Izin']['sholat']['dzuhur']['code']);
        $this->assertEquals('S', $rows['Dedi Sakit']['sholat']['dzuhur']['code']);
    }

    public function test_filter_lengkap_kategori_sesi_kelas_kamar_pengajian_gender(): void
    {
        $kpLambatan = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_LAMBATAN_SMP',
            'nama_kelas' => 'Kelas Lambatan SMP',
            'jenjang'    => 'smp',
        ]);

        $kpCepatan = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_CEPATAN_SMP',
            'nama_kelas' => 'Kelas Cepatan SMP',
            'jenjang'    => 'smp',
        ]);

        $santriPutra7A = $this->createSantriWithPendaftaran([
            'nama_lengkap'       => 'Ali Putra 7A',
            'kelas'              => '7A',
            'kamar'              => 'Kamar 1 Putra',
            'jenis_kelamin'      => 'Laki-laki',
            'kelas_pengajian_id' => $kpLambatan->id,
            'jenjang'            => 'SMP AL MUTTAQIN',
        ]);

        $santriPutri8B = $this->createSantriWithPendaftaran([
            'nama_lengkap'       => 'Aisyah Putri 8B',
            'kelas'              => '8B',
            'kamar'              => 'Kamar Banat 1',
            'jenis_kelamin'      => 'Perempuan',
            'kelas_pengajian_id' => $kpCepatan->id,
            'jenjang'            => 'SMP AL MUTTAQIN',
        ]);

        // Filter 1: Berdasarkan Kelas Sekolah (7A)
        $resKelas = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kelas' => '7A',
        ]));
        $resKelas->assertStatus(200);
        $rowsKelas = $resKelas->viewData('rows');
        $this->assertCount(1, $rowsKelas);
        $this->assertEquals('Ali Putra 7A', $rowsKelas[0]['nama_lengkap']);

        // Filter 2: Berdasarkan Kamar (Kamar Banat)
        $resKamar = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kamar' => 'Banat',
        ]));
        $resKamar->assertStatus(200);
        $rowsKamar = $resKamar->viewData('rows');
        $this->assertCount(1, $rowsKamar);
        $this->assertEquals('Aisyah Putri 8B', $rowsKamar[0]['nama_lengkap']);

        // Filter 3: Berdasarkan Kelas Pengajian (Lambatan)
        $resPengajian = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kelas_pengajian_id' => $kpLambatan->id,
        ]));
        $resPengajian->assertStatus(200);
        $rowsPengajian = $resPengajian->viewData('rows');
        $this->assertCount(1, $rowsPengajian);
        $this->assertEquals('Ali Putra 7A', $rowsPengajian[0]['nama_lengkap']);

        // Filter 4: Berdasarkan Gender Putri (P)
        $resGenderP = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'gender' => 'P',
        ]));
        $resGenderP->assertStatus(200);
        $rowsGenderP = $resGenderP->viewData('rows');
        $this->assertCount(1, $rowsGenderP);
        $this->assertEquals('Aisyah Putri 8B', $rowsGenderP[0]['nama_lengkap']);

        // Filter 5: Berdasarkan Gender Putra (L)
        $resGenderL = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'gender' => 'L',
        ]));
        $resGenderL->assertStatus(200);
        $rowsGenderL = $resGenderL->viewData('rows');
        $this->assertCount(1, $rowsGenderL);
        $this->assertEquals('Ali Putra 7A', $rowsGenderL[0]['nama_lengkap']);
    }

    public function test_format_laporan_whatsapp_persis_sesuai_template(): void
    {
        $tanggal = '2026-10-31'; // Sabtu

        $sesiDzuhur = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_DZUHUR',
            'nama_sesi'       => 'Dzuhur',
            'kategori'        => 'sholat',
            'jam_mulai'       => '11:30:00',
            'jam_selesai'     => '13:00:00',
            'toleransi_menit' => 15,
            'is_active'       => true,
        ]);

        // 1. Santri Hadir Tepat Waktu (dengan nama mengandung suffix yang harus dibersihkan)
        $s1 = $this->createSantriWithPendaftaran([
            'nama_lengkap' => 'Ahmad Fauzi (MTK-SMP)',
            'kelas'        => '7A',
            'rfid_uid'     => 'UID_WA_1',
        ]);
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiDzuhur->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $s1->id,
            'rfid_uid'         => 'UID_WA_1',
            'waktu_tap'        => Carbon::parse("$tanggal 11:35:00"),
            'status_kehadiran' => 'tepat_waktu',
        ]);

        // 2. Santri Terlambat
        $s2 = $this->createSantriWithPendaftaran([
            'nama_lengkap' => 'Bambang Wijaya (SMP)',
            'kelas'        => '7A',
            'rfid_uid'     => 'UID_WA_2',
        ]);
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiDzuhur->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $s2->id,
            'rfid_uid'         => 'UID_WA_2',
            'waktu_tap'        => Carbon::parse("$tanggal 12:10:00"),
            'status_kehadiran' => 'terlambat',
        ]);

        // 3. Santri Izin
        $s3 = $this->createSantriWithPendaftaran([
            'nama_lengkap' => 'Cahyo Utomo',
            'kelas'        => '7A',
            'kamar'        => 'Putra A (Kamar 1)',
            'rfid_uid'     => 'UID_WA_3',
        ]);
        PerizinanSambang::create([
            'siswa_id'        => $s3->id,
            'nama'            => $s3->nama_lengkap,
            'kamar'           => $s3->kamar,
            'jenjang'         => 'SMP',
            'tanggal_mulai'   => '2026-10-30',
            'tanggal_kembali' => '2026-11-02',
            'status'          => 'sambang',
        ]);

        // 4. Santri Alpa
        $s4 = $this->createSantriWithPendaftaran([
            'nama_lengkap' => 'Doni Saputra',
            'kelas'        => '7A',
            'rfid_uid'     => 'UID_WA_4',
        ]);

        $response = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kelas'   => '7A',
            'tanggal' => $tanggal,
            'sesi_id' => 'dzuhur',
        ]));

        $response->assertStatus(200);

        $waText = $response->viewData('waText');

        // Verifikasi Format Baku:
        // 1. Header Target
        $this->assertStringContainsString('📅 *LAPORAN ABSENSI SHOLAT SISWA KELAS 7A*', $waText);
        // 2. Tanggal Bahasa Indonesia Huruf Miring
        $this->assertStringContainsString('_Sabtu, 31 Oktober 2026_', $waText);
        // 3. Waktu Sholat
        $this->assertStringContainsString('*Waktu Sholat:* DZUHUR', $waText);
        // 4. Daftar Kehadiran Siswa
        $this->assertStringContainsString('*Daftar Kehadiran Siswa:*', $waText);

        // 5. Nama Santri Bersih Tanpa Embel-embel (MTK-SMP)
        $this->assertStringContainsString('1. Ahmad Fauzi ✅', $waText);
        $this->assertStringNotContainsString('(MTK-SMP)', $waText);

        // 6. Telat, Izin, Alpa
        $this->assertStringContainsString('2. Bambang Wijaya ⚠️ - (telat)', $waText);
        $this->assertStringNotContainsString('(SMP)', $waText);
        $this->assertStringContainsString('3. Cahyo Utomo ✉️ - IZIN', $waText);
        $this->assertStringContainsString('4. Doni Saputra ❌ - ALPA', $waText);

        // 7. Ringkasan Kehadiran
        $this->assertStringContainsString('*Ringkasan Kehadiran:*', $waText);
        $this->assertStringContainsString('• Hadir: 1 Siswa', $waText);
        $this->assertStringContainsString('• Sakit/Izin/Terlambat: 2 Siswa', $waText);
        $this->assertStringContainsString('• Alpha: 1 Siswa', $waText);

        // 8. Uji laporan WhatsApp dengan sasaran jenjang SMP
        $resJenjang = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'jenjang' => 'smp',
            'tanggal' => $tanggal,
            'sesi_id' => 'dzuhur',
        ]));
        $resJenjang->assertStatus(200);
        $waJenjangText = $resJenjang->viewData('waText');
        $this->assertStringContainsString('📅 *LAPORAN ABSENSI SHOLAT SISWA KELAS SMP*', $waJenjangText);

        // 9. Uji laporan WhatsApp default semua sesi sholat (5x hadir = 5x centang)
        $sesiSubuh = MasterSesi::firstOrCreate(['kode_sesi' => 'SHOLAT_SUBUH'], ['nama_sesi' => 'Subuh', 'kategori' => 'sholat', 'jam_mulai' => '04:30:00', 'jam_selesai' => '05:30:00', 'is_active' => true]);
        $sesiAshar = MasterSesi::firstOrCreate(['kode_sesi' => 'SHOLAT_ASHAR'], ['nama_sesi' => 'Ashar', 'kategori' => 'sholat', 'jam_mulai' => '15:00:00', 'jam_selesai' => '16:00:00', 'is_active' => true]);
        $sesiMaghrib = MasterSesi::firstOrCreate(['kode_sesi' => 'SHOLAT_MAGHRIB'], ['nama_sesi' => 'Maghrib', 'kategori' => 'sholat', 'jam_mulai' => '17:40:00', 'jam_selesai' => '18:30:00', 'is_active' => true]);
        $sesiIsya = MasterSesi::firstOrCreate(['kode_sesi' => 'SHOLAT_ISYA'], ['nama_sesi' => 'Isya', 'kategori' => 'sholat', 'jam_mulai' => '19:00:00', 'jam_selesai' => '20:00:00', 'is_active' => true]);

        foreach ([
            ['sesi' => $sesiSubuh, 'jam' => '04:45:00'],
            ['sesi' => $sesiAshar, 'jam' => '15:15:00'],
            ['sesi' => $sesiMaghrib, 'jam' => '17:50:00'],
            ['sesi' => $sesiIsya, 'jam' => '19:15:00'],
        ] as $entry) {
            Presensi::create([
                'device_id'        => 'tap_masjid',
                'sesi_id'          => $entry['sesi']->id,
                'tipe_entitas'     => 'santri',
                'entitas_id'       => $s1->id,
                'rfid_uid'         => 'UID-TEST-1',
                'tanggal'          => $tanggal,
                'waktu_tap'        => "{$tanggal} {$entry['jam']}",
                'status_kehadiran' => 'tepat_waktu',
            ]);
        }

        $resSemua = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kelas'   => '7A',
            'tanggal' => $tanggal,
            'sesi_id' => 'semua',
        ]));
        $resSemua->assertStatus(200);
        $waSemuaText = $resSemua->viewData('waText');
        $this->assertStringContainsString('*Waktu Sholat:* Semua Sesi (5 Waktu)', $waSemuaText);
        // Santri yang hadir semua sesi sholat (5x) tidak memiliki keterangan tambahan
        $this->assertStringContainsString('1. Ahmad Fauzi ✅ ✅ ✅ ✅ ✅', $waSemuaText);
        $this->assertStringNotContainsString('1. Ahmad Fauzi ✅ ✅ ✅ ✅ ✅ (', $waSemuaText);

        // Santri yang selain hadir memiliki rincian keterangan sesi di belakang namanya
        $this->assertStringContainsString('2. Bambang Wijaya', $waSemuaText);
        $this->assertStringContainsString('telat - dzuhur', $waSemuaText);
        $this->assertStringContainsString('tidak absen - asar', $waSemuaText);
    }

    public function test_rentang_mingguan_bulanan_dan_ekspor(): void
    {
        $sesiSubuh = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_SUBUH',
            'nama_sesi'       => 'Subuh',
            'kategori'        => 'sholat',
            'jam_mulai'       => '04:30:00',
            'jam_selesai'     => '05:15:00',
            'toleransi_menit' => 10,
            'is_active'       => true,
        ]);

        $santri = $this->createSantriWithPendaftaran([
            'nama_lengkap' => 'Zaid Santri',
            'kamar'        => 'Putra A (Kamar 1)',
        ]);

        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiSubuh->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $santri->id,
            'rfid_uid'         => 'UID999',
            'waktu_tap'        => Carbon::parse('2026-10-01 04:35:00'),
            'status_kehadiran' => 'tepat_waktu',
        ]);

        // 1. Mode Bulanan
        $resBulanan = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'rentang' => 'bulanan',
            'bulan'   => 10,
            'tahun'   => 2026,
        ]));
        $resBulanan->assertStatus(200);
        $rowsBulanan = $resBulanan->viewData('rows');
        $this->assertCount(1, $rowsBulanan);
        $this->assertGreaterThanOrEqual(1, $rowsBulanan[0]['total_h']);

        // 2. Ekspor Excel
        $resExcel = $this->actingAs($this->admin)->get(route('rekap.pondok.export', [
            'format'  => 'excel',
            'rentang' => 'harian',
            'tanggal' => '2026-10-01',
        ]));
        $resExcel->assertStatus(200);
        $this->assertStringContainsString('text/csv', $resExcel->headers->get('Content-Type'));

        // 3. Ekspor PDF / Cetak
        $resPdf = $this->actingAs($this->admin)->get(route('rekap.pondok.export', [
            'format'  => 'pdf',
            'rentang' => 'harian',
            'tanggal' => '2026-10-01',
        ]));
        $resPdf->assertStatus(200);
        $resPdf->assertSee('Zaid Santri');
    }

    public function test_akses_rekap_pondok_dengan_akun_guru_dan_musyrif_tanpa_dibatasi_wali_kelas(): void
    {
        // Buat beberapa santri aktif
        $this->createSantriWithPendaftaran(['nama_lengkap' => 'Santri Satu', 'kamar' => 'Kamar Abu Bakar']);
        $this->createSantriWithPendaftaran(['nama_lengkap' => 'Santri Dua', 'kamar' => 'Kamar Umar']);

        // Akun Guru biasa (bukan wali kelas dan bukan admin yayasan)
        $userGuru = User::factory()->create([
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $resGuru = $this->actingAs($userGuru)->get(route('rekap.pondok.index'));
        $resGuru->assertStatus(200);
        $rowsGuru = $resGuru->viewData('rows');
        $this->assertGreaterThanOrEqual(2, count($rowsGuru));

        // Akun Musyrif (role musyrif)
        $userMusyrif = User::factory()->create([
            'role'      => 'musyrif',
            'is_active' => true,
        ]);

        $resMusyrif = $this->actingAs($userMusyrif)->get(route('rekap.pondok.index'));
        $resMusyrif->assertStatus(200);
        $rowsMusyrif = $resMusyrif->viewData('rows');
        $this->assertGreaterThanOrEqual(2, count($rowsMusyrif));
    }

    public function test_filter_fleksibel_kamar_gender_dan_fallback_null(): void
    {
        // 1. Santri disimpan dengan kamar "Abu Bakar" (tanpa kata "Kamar "), tapi difilter dengan "Kamar Abu Bakar"
        $s1 = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Santri Abu Bakar',
            'kamar'         => 'Abu Bakar',
            'jenis_kelamin' => 'Laki-laki',
            'kelas'         => 'Kelas 7A',
        ]);

        $resKamar = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kamar' => 'Kamar Abu Bakar',
        ]));
        $resKamar->assertStatus(200);
        $rowsKamar = collect($resKamar->viewData('rows'))->pluck('nama_lengkap')->all();
        $this->assertContains('Santri Abu Bakar', $rowsKamar);

        // 2. Filter kelas fleksibel ("7A" vs "Kelas 7A")
        $resKelas = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kelas' => '7A',
        ]));
        $resKelas->assertStatus(200);
        $rowsKelas = collect($resKelas->viewData('rows'))->pluck('nama_lengkap')->all();
        $this->assertContains('Santri Abu Bakar', $rowsKelas);

        // 3. Filter gender fleksibel ('L' mencocokkan 'Laki-laki', 'P' mencocokkan 'Perempuan')
        $s2 = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Fathimah Banat',
            'kamar'         => 'Kamar Banat 1',
            'jenis_kelamin' => 'Perempuan',
            'kelas'         => '8B',
        ]);

        $resGenderL = $this->actingAs($this->admin)->get(route('rekap.pondok.index', ['gender' => 'L']));
        $rowsL = collect($resGenderL->viewData('rows'))->pluck('nama_lengkap')->all();
        $this->assertContains('Santri Abu Bakar', $rowsL);
        $this->assertNotContains('Fathimah Banat', $rowsL);

        $resGenderP = $this->actingAs($this->admin)->get(route('rekap.pondok.index', ['gender' => 'P']));
        $rowsP = collect($resGenderP->viewData('rows'))->pluck('nama_lengkap')->all();
        $this->assertContains('Fathimah Banat', $rowsP);
        $this->assertNotContains('Santri Abu Bakar', $rowsP);

        // 4. Fallback toleran jika kombinasi filter menghasilkan 0 santri karena kolom santri NULL
        // Misal santri santri baru kamar "Kamar Ali" belum punya kelas (kelas = null)
        $s3 = $this->createSantriWithPendaftaran([
            'nama_lengkap'  => 'Ali Santri Baru',
            'kamar'         => 'Kamar Ali',
            'kelas'         => null,
            'jenis_kelamin' => 'Laki-laki',
        ]);

        // Filter kamar "Kamar Ali" dan kelas "9A" -> karena kelasnya null, fallback memastikan santri tetap muncul
        $resCombo = $this->actingAs($this->admin)->get(route('rekap.pondok.index', [
            'kamar' => 'Kamar Ali',
            'kelas' => '9A',
        ]));
        $resCombo->assertStatus(200);
        $rowsCombo = collect($resCombo->viewData('rows'))->pluck('nama_lengkap')->all();
        $this->assertContains('Ali Santri Baru', $rowsCombo);
    }

    public function test_tombol_dan_modal_laporan_wa_tersedia_di_rekap_sholat_dan_pengajian(): void
    {
        // 1. Rekap Sholat (/rekap-absensi/sholat)
        $resSholat = $this->actingAs($this->admin)->get(route('rekap.sholat.index'));
        $resSholat->assertStatus(200);
        $contentSholat = $resSholat->getContent();
        $this->assertStringContainsString('onclick="openWaModal()"', $contentSholat);
        $this->assertStringContainsString('id="modalLaporanWA"', $contentSholat);
        $this->assertStringContainsString('window.openWaModal = openWaModal;', $contentSholat);
        // Pastikan tidak ada duplikasi penutup fungsi syntax error
        $this->assertStringNotContainsString("textarea.value = header + \"\\n\\n\" + body + \"\\n\\n\" + summary;\n    }\n\n        textarea.value", $contentSholat);

        // 2. Rekap Pengajian (/rekap-absensi/pengajian)
        $resPengajian = $this->actingAs($this->admin)->get(route('rekap.pengajian.index'));
        $resPengajian->assertStatus(200);
        $contentPengajian = $resPengajian->getContent();
        $this->assertStringContainsString('onclick="openWaModal()"', $contentPengajian);
        $this->assertStringContainsString('id="modalLaporanWA"', $contentPengajian);
        $this->assertStringContainsString('window.openWaModal = openWaModal;', $contentPengajian);
    }

    public function test_update_status_sesi_langsung_dari_modal_rincian(): void
    {
        $tanggal = '2026-11-01';
        $santri = $this->createSantriWithPendaftaran([
            'nama_lengkap' => 'Bintang Nur Ihsan',
            'kelas'        => '7A',
            'rfid_uid'     => 'UID-BINTANG',
        ]);

        $sesiDzuhur = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_DZUHUR',
            'nama_sesi'       => 'Dzuhur',
            'kategori'        => 'sholat',
            'jam_mulai'       => '11:30:00',
            'jam_selesai'     => '13:00:00',
            'toleransi_menit' => 15,
            'is_active'       => true,
        ]);

        // 1. Awalnya santri belum absen / ALPA, admin klik ubah status ke HADIR
        $responseHadir = $this->actingAs($this->admin)->postJson(route('rekap.pondok.update-status'), [
            'siswa_id' => $santri->id,
            'tanggal'  => $tanggal,
            'slot_key' => 'dzuhur',
            'status'   => 'hadir',
        ]);

        $responseHadir->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'status'     => 'HADIR',
                    'status_raw' => 'hadir',
                    'code'       => 'H',
                ],
            ]);

        $this->assertDatabaseHas('presensis', [
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $santri->id,
            'sesi_id'          => $sesiDzuhur->id,
            'status_kehadiran' => 'tepat_waktu',
        ]);

        // 2. Ubah status menjadi TERLAMBAT
        $responseTelat = $this->actingAs($this->admin)->postJson(route('rekap.pondok.update-status'), [
            'siswa_id' => $santri->id,
            'tanggal'  => $tanggal,
            'slot_key' => 'dzuhur',
            'status'   => 'terlambat',
        ]);

        $responseTelat->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'status' => 'TERLAMBAT',
                    'code'   => 'T',
                ],
            ]);

        $this->assertDatabaseHas('presensis', [
            'entitas_id'       => $santri->id,
            'status_kehadiran' => 'terlambat',
        ]);

        // 3. Ubah status menjadi IZIN
        $responseIzin = $this->actingAs($this->admin)->postJson(route('rekap.pondok.update-status'), [
            'siswa_id' => $santri->id,
            'tanggal'  => $tanggal,
            'slot_key' => 'dzuhur',
            'status'   => 'izin',
        ]);

        $responseIzin->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'status' => 'IZIN',
                    'code'   => 'I',
                ],
            ]);

        $this->assertDatabaseHas('presensis', [
            'entitas_id'       => $santri->id,
            'status_kehadiran' => 'izin',
        ]);

        // 4. Ubah status kembali menjadi ALPA (menghapus record tap)
        $responseAlpa = $this->actingAs($this->admin)->postJson(route('rekap.pondok.update-status'), [
            'siswa_id' => $santri->id,
            'tanggal'  => $tanggal,
            'slot_key' => 'dzuhur',
            'status'   => 'alpa',
        ]);

        $responseAlpa->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'status' => 'ALPA',
                    'code'   => 'A',
                ],
            ]);

        $this->assertDatabaseMissing('presensis', [
            'entitas_id' => $santri->id,
        ]);

        // 5. Verifikasi HTML memiliki komponen popover dan badge interaktif
        $resView = $this->actingAs($this->admin)->get(route('rekap.sholat.index', ['tanggal' => $tanggal]));
        $resView->assertStatus(200);
        $resView->assertSee('id="popoverStatusPresensi"', false);
        $resView->assertSee('toggleStatusPopover', false);
        $resView->assertSee('selectQuickStatus', false);
    }

    public function test_rekap_pengajian_hanya_mengambil_data_dari_absensi_jurnal_mengaji(): void
    {
        $kelasA = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_TEST_A',
            'nama_kelas' => 'Kelas Test A',
            'jenjang'    => 'smp',
        ]);
        $kelasB = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_TEST_B',
            'nama_kelas' => 'Kelas Test B',
            'jenjang'    => 'smp',
        ]);
        $kelasKosong = MasterKelasPengajian::create([
            'kode_kelas' => 'KLS_TEST_KOSONG',
            'nama_kelas' => 'Kelas Test Kosong',
            'jenjang'    => 'sma',
        ]);

        $santriHadir = $this->createSantriWithPendaftaran([
            'nama_lengkap'       => 'Santri Jurnal Hadir',
            'kelas_pengajian_id' => $kelasA->id,
            'rfid_uid'           => 'UID-PJ-1',
        ]);
        $santriSakit = $this->createSantriWithPendaftaran([
            'nama_lengkap'       => 'Santri Jurnal Sakit',
            'kelas_pengajian_id' => $kelasA->id,
            'rfid_uid'           => 'UID-PJ-2',
        ]);
        $santriTidakDiabsen = $this->createSantriWithPendaftaran([
            'nama_lengkap'       => 'Santri Belum Diabsen',
            'kelas_pengajian_id' => $kelasA->id,
            'rfid_uid'           => 'UID-PJ-3',
        ]);
        $santriKelasB = $this->createSantriWithPendaftaran([
            'nama_lengkap'       => 'Santri Kelas B',
            'kelas_pengajian_id' => $kelasB->id,
            'rfid_uid'           => 'UID-PJ-4',
        ]);

        // Buat tap RFID sholat & perizinan di tanggal 2026-12-03 (BUKAN dari Jurnal Mengaji)
        $sesiSholat = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_SUBUH',
            'nama_sesi'       => 'Subuh',
            'kategori'        => 'sholat',
            'jam_mulai'       => '04:30:00',
            'jam_selesai'     => '05:30:00',
            'toleransi_menit' => 15,
            'is_active'       => true,
        ]);

        Presensi::create([
            'device_id'        => 'utara_masjid',
            'sesi_id'          => $sesiSholat->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $santriHadir->id,
            'rfid_uid'         => 'UID-PJ-1',
            'waktu_tap'        => Carbon::parse('2026-12-03 04:45:00'),
            'status_kehadiran' => 'tepat_waktu',
        ]);

        PerizinanSakit::create([
            'siswa_id'      => $santriTidakDiabsen->id,
            'nama'          => $santriTidakDiabsen->nama_lengkap,
            'kamar'         => $santriTidakDiabsen->kamar,
            'jenjang'       => 'SMP',
            'tanggal_sakit' => Carbon::parse('2026-12-03'),
            'sakit'         => 'Flu',
            'status'        => 'sakit',
        ]);

        PerizinanSambang::create([
            'siswa_id'        => $santriSakit->id,
            'nama'            => $santriSakit->nama_lengkap,
            'kamar'           => $santriSakit->kamar,
            'jenjang'         => 'SMP',
            'tanggal_mulai'   => '2026-12-02',
            'tanggal_kembali' => '2026-12-05',
            'keterangan'      => 'Izin pulang',
            'status'          => 'sambang',
        ]);

        // 1. Sebelum ada Jurnal Mengaji: Rekap Pengajian harus KOSONG (tidak boleh menarik tap RFID maupun perizinan!)
        $resBefore = $this->actingAs($this->admin)->get(route('rekap.pengajian.index', [
            'kelas_pengajian_id' => $kelasA->id,
            'bulan'              => 12,
            'tahun'              => 2026,
        ]));
        $resBefore->assertStatus(200);
        $this->assertEmpty($resBefore->viewData('dateColumns'));
        $resBefore->assertSee('Belum ada absensi jurnal mengajar pengajian yang dimasukkan untuk kelas dan bulan ini.');

        // 2. Kelas kosong TIDAK boleh menarik 30 santri acak dari kelas lain
        $resEmptyClass = $this->actingAs($this->admin)->get(route('rekap.pengajian.index', [
            'kelas_pengajian_id' => $kelasKosong->id,
            'bulan'              => 12,
            'tahun'              => 2026,
        ]));
        $resEmptyClass->assertStatus(200);
        $this->assertCount(0, $resEmptyClass->viewData('matrixRows'));

        // 3. Masukkan Jurnal Mengaji pada 2026-12-04 sesi bada_maghrib di Kelas A & 2026-12-05 di Kelas B
        $materi = PondokMateri::create([
            'kode_materi'    => 'QRN-01',
            'nama_materi'    => 'Al-Quran Juz 1',
            'kategori'       => PondokMateri::KATEGORI_AL_QURAN,
            'halaman_awal'   => 1,
            'halaman_akhir'  => 20,
            'jumlah_halaman' => 20,
            'is_active'      => true,
        ]);

        $jurnalA = PondokJurnalMengaji::create([
            'tanggal'             => '2026-12-04',
            'sesi_pengajian'      => 'bada_maghrib',
            'kelas_pengajian_id'  => $kelasA->id,
            'pondok_materi_id'    => $materi->id,
            'pengajar_id'         => $this->admin->id,
            'nama_pengajar'       => 'Ustadz Pengajar',
            'status_ketercapaian' => PondokJurnalMengaji::STATUS_TERCAPAI,
        ]);

        PondokJurnalAbsensi::create([
            'jurnal_mengaji_id' => $jurnalA->id,
            'siswa_id'          => $santriHadir->id,
            'status'            => PondokJurnalAbsensi::STATUS_HADIR,
        ]);
        PondokJurnalAbsensi::create([
            'jurnal_mengaji_id' => $jurnalA->id,
            'siswa_id'          => $santriSakit->id,
            'status'            => PondokJurnalAbsensi::STATUS_SAKIT,
        ]);
        // Sengaja TIDAK membuat baris PondokJurnalAbsensi untuk $santriTidakDiabsen

        $jurnalB = PondokJurnalMengaji::create([
            'tanggal'             => '2026-12-05',
            'sesi_pengajian'      => 'malam',
            'kelas_pengajian_id'  => $kelasB->id,
            'pondok_materi_id'    => $materi->id,
            'pengajar_id'         => $this->admin->id,
            'nama_pengajar'       => 'Ustadz B',
            'status_ketercapaian' => PondokJurnalMengaji::STATUS_TERCAPAI,
        ]);
        PondokJurnalAbsensi::create([
            'jurnal_mengaji_id' => $jurnalB->id,
            'siswa_id'          => $santriKelasB->id,
            'status'            => PondokJurnalAbsensi::STATUS_HADIR,
        ]);

        // 4. Cek Rekap Pengajian Kelas A: HANYA menampilkan tanggal 2026-12-04 (bada_maghrib),
        // TIDAK memunculkan 2026-12-03 (tap RFID) maupun 2026-12-05 (jurnal Kelas B)!
        $resAfter = $this->actingAs($this->admin)->get(route('rekap.pengajian.index', [
            'kelas_pengajian_id' => $kelasA->id,
            'bulan'              => 12,
            'tahun'              => 2026,
        ]));
        $resAfter->assertStatus(200);

        $dateCols = $resAfter->viewData('dateColumns');
        $this->assertSame(['2026-12-04'], array_keys($dateCols));
        $this->assertSame(['bada_maghrib'], array_column($dateCols['2026-12-04']['sessions'], 'key'));

        $rows = collect($resAfter->viewData('matrixRows'))->keyBy('nama_lengkap');
        $this->assertSame('H', $rows['Santri Jurnal Hadir']['cells']['2026-12-04_bada_maghrib']['code']);
        $this->assertSame(1, $rows['Santri Jurnal Hadir']['total_h']);

        // Meskipun punya PerizinanSambang (izin), nilai harus mengikuti Jurnal Mengaji ('S' sakit)
        $this->assertSame('S', $rows['Santri Jurnal Sakit']['cells']['2026-12-04_bada_maghrib']['code']);
        $this->assertSame(1, $rows['Santri Jurnal Sakit']['total_s']);
        $this->assertSame(0, $rows['Santri Jurnal Sakit']['total_i']);

        // Santri yang tidak dimasukkan di absensi jurnal harus '-' (bukan A/I/S dari perizinan luar jurnal)
        $this->assertSame('-', $rows['Santri Belum Diabsen']['cells']['2026-12-04_bada_maghrib']['code']);
        $this->assertSame(0, $rows['Santri Belum Diabsen']['total_a']);
        $this->assertSame(0, $rows['Santri Belum Diabsen']['total_i']);
        $this->assertSame(0, $rows['Santri Belum Diabsen']['total_s']);
    }

    public function test_pencarian_rekap_sholat_menggunakan_live_search_instan_tanpa_reload_dan_endpoint_json(): void
    {
        $s1 = $this->createSantriWithPendaftaran(['nama_lengkap' => 'Rodhiya Nisfa Layla']);
        $s2 = $this->createSantriWithPendaftaran(['nama_lengkap' => 'Ahmad Danish Zafron']);

        // 1. Halaman Rekap Sholat memuat struktur live search instan (tanpa auto-reload executeSearch)
        $res = $this->actingAs($this->admin)->get(route('rekap.sholat.index'));
        $res->assertStatus(200);
        $res->assertSee('window.REKAP_PONDOK_ORDER', false);
        $res->assertSee('applyInstantSearch', false);
        $res->assertSee('id="rpTableBody"', false);
        $res->assertSee('id="rpSantriCountBadge"', false);
        $res->assertDontSee('executeSearch(', false);

        // 2. Endpoint JSON ringan mengembalikan seluruh daftar santri untuk fallback tanpa reload
        $jsonRes = $this->actingAs($this->admin)->getJson(route('rekap.sholat.index', [
            'live_search_json' => 1,
        ]));
        $jsonRes->assertStatus(200)
            ->assertJsonStructure(['order', 'data', 'total'])
            ->assertJsonPath('total', 2);

        $order = $jsonRes->json('order');
        $this->assertContains($s1->id, $order);
        $this->assertContains($s2->id, $order);

        // 3. Filter pencarian server via URL ?search= tetap bekerja akurat
        $searchRes = $this->actingAs($this->admin)->get(route('rekap.sholat.index', ['search' => 'rodhiya']));
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Rodhiya Nisfa Layla');
        $searchRes->assertDontSee('Ahmad Danish Zafron');
    }

    public function test_panel_filter_rekap_sholat_tertutup_default_saat_halaman_dibuka(): void
    {
        // 1. Buka Rekap Sholat default: panel filter tertutup & tombol buka filter tampil
        $resSholat = $this->actingAs($this->admin)->get(route('rekap.sholat.index'));
        $resSholat->assertStatus(200);
        $resSholat->assertSee('id="panelFilterRekap"  style="display:none;"', false);
        $resSholat->assertSee('aria-expanded="false"', false);
        $resSholat->assertSee('style="display:inline-flex;"', false);
        $resSholat->assertSee('Tampilkan Filter Rekap');

        // 2. Saat ada filter aktif (mis. rentang mingguan & sesi dzuhur), tombol buka menampilkan jumlah filter aktif
        $resFiltered = $this->actingAs($this->admin)->get(route('rekap.sholat.index', [
            'rentang' => 'mingguan',
            'sesi_id' => 'dzuhur',
        ]));
        $resFiltered->assertStatus(200);
        $resFiltered->assertSee('id="panelFilterRekap"  style="display:none;"', false);
        $resFiltered->assertSee('<span class="rp-filter-count-pill">2</span>', false);

        // 3. Halaman Rekap Pondok umum tetap menampilkan panel filter terbuka default
        $resPondok = $this->actingAs($this->admin)->get(route('rekap.pondok.index'));
        $resPondok->assertStatus(200);
        $resPondok->assertSee('<div class="fi-filter-card" id="panelFilterRekap" >', false);
        $resPondok->assertSee('aria-expanded="true"', false);
    }
}
