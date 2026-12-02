<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\Jurnal;
use App\Models\JurnalAbsensi;
use App\Models\Lembaga;
use App\Models\MasterKelasPengajian;
use App\Models\MasterSesi;
use App\Models\PerizinanHaid;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PondokJurnalAbsensi;
use App\Models\PondokJurnalMengaji;
use App\Models\PondokMateri;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserPermission;
use App\Services\AnalisisKetertibanService;
use Carbon\Carbon;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalisisKetertibanTest extends TestCase
{
    use RefreshDatabase;

    private User $yayasan;
    private Lembaga $smp;
    private Lembaga $sma;
    private Lembaga $sdit;
    private Lembaga $ra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);

        $this->yayasan = User::where('role', 'yayasan')->firstOrFail();
        $this->smp     = Lembaga::where('kode', 'smp')->firstOrFail();
        $this->sma     = Lembaga::where('kode', 'sma')->firstOrFail();

        $this->sdit = Lembaga::firstOrCreate(
            ['kode' => 'sdit'],
            [
                'nama'      => 'SD IT Al Muttaqin',
                'singkatan' => 'SD IT',
                'kategori'  => 'formal',
                'is_active' => true,
                'urutan'    => 5,
            ]
        );

        $this->ra = Lembaga::firstOrCreate(
            ['kode' => 'ra'],
            [
                'nama'      => 'RA Al Muttaqin',
                'singkatan' => 'RA',
                'kategori'  => 'formal',
                'is_active' => true,
                'urutan'    => 6,
            ]
        );
    }

    public function test_menu_analisis_terdaftar_di_sidebar_dan_matriks_hak_akses(): void
    {
        $groups = UserController::systemMenuGroups();
        $this->assertArrayHasKey('Analisis', $groups);
        $this->assertSame('Ketertiban Siswa', $groups['Analisis']['analisis_ketertiban']);

        // Yayasan dapat mengakses dan melihat menu di sidebar
        $response = $this->actingAs($this->yayasan)
            ->withSession(['active_lembaga' => 'yayasan'])
            ->get(route('analisis.ketertiban.index'));

        $response->assertStatus(200);
        $response->assertSee('Analisis Ketertiban Siswa');
        $response->assertSee('Ketertiban Siswa');
        $response->assertSee('Reguler');
        $response->assertSee('SMP');
        $response->assertSee('SD IT');
        $response->assertSee('RA');

        // User granular tanpa izin analisis_ketertiban harus ditolak (403)
        $restrictedUser = User::factory()->create([
            'role'               => 'guru',
            'is_active'          => true,
            'primary_lembaga_id' => $this->smp->id,
        ]);
        $restrictedUser->lembagas()->sync([$this->smp->id]);
        UserPermission::create([
            'user_id'    => $restrictedUser->id,
            'menu_code'  => 'sekolah_jurnal',
            'can_view'   => true,
            'can_create' => false,
            'can_edit'   => false,
            'can_delete' => false,
        ]);

        $this->actingAs($restrictedUser)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('analisis.ketertiban.index'))
            ->assertRedirect();

        $this->actingAs($restrictedUser)
            ->withSession(['active_lembaga' => 'smp'])
            ->getJson(route('analisis.ketertiban.index'))
            ->assertStatus(403);

        // Setelah diberi izin view, harus 200
        UserPermission::create([
            'user_id'    => $restrictedUser->id,
            'menu_code'  => 'analisis_ketertiban',
            'can_view'   => true,
            'can_create' => false,
            'can_edit'   => false,
            'can_delete' => false,
        ]);
        $restrictedUser->refresh();

        $this->actingAs($restrictedUser)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('analisis.ketertiban.index'))
            ->assertStatus(200);
    }

    public function test_jurnal_sekolah_mendukung_status_terlambat_dan_tampil_di_rekap(): void
    {
        $guru = User::factory()->create([
            'name'               => 'Ustadz Ahmad',
            'role'               => 'guru',
            'is_guru_sekolah'    => true,
            'mapel_status'       => 'disetujui',
            'primary_lembaga_id' => $this->smp->id,
            'is_active'          => true,
        ]);
        $guru->lembagas()->sync([$this->smp->id]);

        $siswa1 = Siswa::create([
            'nama_lengkap' => 'Budi Santoso',
            'jenjang'      => 'SMP',
            'kelas'        => 'VII A',
            'status'       => 'aktif',
        ]);
        $siswa2 = Siswa::create([
            'nama_lengkap' => 'Citra Dewi',
            'jenjang'      => 'SMP',
            'kelas'        => 'VII A',
            'status'       => 'aktif',
        ]);

        $tanggal = now()->toDateString();

        $res = $this->actingAs($this->yayasan)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('sekolah.jurnal.store'), [
                'kelas'           => 'VII A',
                'semester'        => 'Semester Ganjil',
                'tahun_pelajaran' => '2026/2027',
                'hari'            => 'Senin',
                'tanggal'         => $tanggal,
                'guru_id'         => $guru->id,
                'mata_pelajaran'  => 'Matematika',
                'jam_ke'          => 'Jam 1 - 2',
                'materi'          => 'Aljabar Dasar',
                'absensi'         => [
                    $siswa1->id => ['nama' => $siswa1->nama_lengkap, 'status' => 'hadir', 'keterangan' => ''],
                    $siswa2->id => ['nama' => $siswa2->nama_lengkap, 'status' => 'terlambat', 'keterangan' => 'Telat 10 menit'],
                ],
            ]);

        $res->assertRedirect(route('sekolah.rekap-jurnal'));

        $jurnal = Jurnal::latest('id')->firstOrFail();
        $this->assertSame(1, $jurnal->total_hadir);
        $this->assertSame(1, $jurnal->total_terlambat);
        $this->assertDatabaseHas('jurnal_absensis', [
            'jurnal_id' => $jurnal->id,
            'siswa_id'  => $siswa2->id,
            'status'    => 'terlambat',
        ]);

        // Pastikan Rekap Absensi Sekolah menghitung terlambat = 1
        $rekapRes = $this->actingAs($this->yayasan)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('rekap-absensi.sekolah', [
                'kelas' => 'VII A',
                'bulan' => (int) date('n'),
                'tahun' => (int) date('Y'),
            ]));

        $rekapRes->assertStatus(200);
        $rekapSiswa = collect($rekapRes->viewData('rekapSiswa'));
        $citraRow = $rekapSiswa->first(fn ($r) => $r->siswa->id === $siswa2->id);
        $this->assertNotNull($citraRow);
        $this->assertSame(1, $citraRow->terlambat);
        $this->assertSame(1, $rekapRes->viewData('totalSemuaTerlambat'));
    }

    public function test_perhitungan_poin_sholat_izin_netral_dan_slot_libur_tidak_minus(): void
    {
        $now = Carbon::create(2026, 12, 10, 15, 0, 0);
        Carbon::setTestNow($now);

        $sesiSubuh = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_SUBUH',
            'nama_sesi'       => 'Sholat Subuh',
            'jam_mulai'       => '04:15:00',
            'jam_selesai'     => '05:30:00',
            'toleransi_menit' => 15,
            'kategori'        => 'sholat',
        ]);
        $sesiDzuhur = MasterSesi::create([
            'kode_sesi'       => 'SHOLAT_DZUHUR',
            'nama_sesi'       => 'Sholat Dzuhur',
            'jam_mulai'       => '12:00:00',
            'jam_selesai'     => '13:00:00',
            'toleransi_menit' => 15,
            'kategori'        => 'sholat',
        ]);
        // Sesi pengajian malam tidak boleh dianggap Sholat Isya
        $sesiNgajiRfid = MasterSesi::create([
            'kode_sesi'       => 'PENGAJIAN_MALAM',
            'nama_sesi'       => 'Pengajian Malam',
            'jam_mulai'       => '19:30:00',
            'jam_selesai'     => '20:30:00',
            'toleransi_menit' => 15,
            'kategori'        => 'pengajian',
        ]);

        $sHadir = Siswa::create(['nama_lengkap' => 'Santri A Hadir', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $sHaid  = Siswa::create(['nama_lengkap' => 'Santri B Haid', 'jenjang' => 'Reguler', 'kamar' => 'Putri 1', 'jenis_kelamin' => 'Perempuan', 'status' => 'aktif']);
        $sSakit = Siswa::create(['nama_lengkap' => 'Santri C Sakit', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $sSambang = Siswa::create(['nama_lengkap' => 'Santri D Sambang', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $sAlpa  = Siswa::create(['nama_lengkap' => 'Santri E Alpa', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);

        // Tanggal 2026-12-08: HANYA Subuh & Dzuhur yang punya aktivitas tap; Ashar/Maghrib/Isya tidak ada tap (libur/RFID mati)
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiSubuh->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $sHadir->id,
            'rfid_uid'         => 'UID-A',
            'waktu_tap'        => '2026-12-08 04:20:00',
            'status_kehadiran' => 'tepat_waktu',
        ]);
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiDzuhur->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $sHadir->id,
            'rfid_uid'         => 'UID-A',
            'waktu_tap'        => '2026-12-08 12:25:00',
            'status_kehadiran' => 'terlambat',
        ]);
        // Tap pengajian malam TIDAK boleh memicu slot Isya aktif
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiNgajiRfid->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $sHadir->id,
            'rfid_uid'         => 'UID-A',
            'waktu_tap'        => '2026-12-08 19:35:00',
            'status_kehadiran' => 'tepat_waktu',
        ]);

        // Izin Haid, Sakit, Sambang aktif pada 2026-12-08 -> semuanya 0 poin (bukan -1)
        PerizinanHaid::create([
            'siswa_id'      => $sHaid->id,
            'nama'          => $sHaid->nama_lengkap,
            'kamar'         => 'Putri 1',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-10',
            'status'        => 'sedang_haid',
        ]);
        PerizinanSakit::create([
            'siswa_id'      => $sSakit->id,
            'nama'          => $sSakit->nama_lengkap,
            'kamar'         => 'Kamar 1',
            'tanggal_sakit' => '2026-12-08',
            'sakit'         => 'Demam',
            'status'        => 'sembuh',
        ]);
        PerizinanSambang::create([
            'siswa_id'        => $sSambang->id,
            'nama'            => $sSambang->nama_lengkap,
            'kamar'           => 'Kamar 1',
            'tanggal_mulai'   => '2026-12-08',
            'tanggal_kembali' => '2026-12-09',
            'keterangan'      => 'Sambang keluarga',
            'status'          => 'sudah_kembali',
        ]);

        // Tanggal 2026-12-09: libur total (tidak ada tap sama sekali) -> semua santri netral (0 alpha tambahan)

        $service = app(AnalisisKetertibanService::class);
        $result = $service->buildKlasemen([
            'jenjang'    => 'reguler',
            'periode'    => 'kustom',
            'start_date' => '2026-12-08',
            'end_date'   => '2026-12-09',
        ], $this->yayasan, 'yayasan', $now);

        $this->assertSame(2, $result['stats']['slot_sholat_aktif'], 'Hanya Subuh & Dzuhur tgl 8 yang aktif (Isya dari pengajian diabaikan, tgl 9 libur)');

        $byId = collect($result['rows'])->keyBy('siswa_id');

        // Santri A: Subuh +1, Dzuhur telat 0 => +1 (tidak minus Ashar/Maghrib/Isya maupun tgl 9)
        $this->assertSame(1, $byId[$sHadir->id]['poin_sholat']);
        $this->assertSame(1, $byId[$sHadir->id]['total_hadir']);
        $this->assertSame(1, $byId[$sHadir->id]['total_terlambat']);
        $this->assertSame(0, $byId[$sHadir->id]['total_alpa']);

        // Santri B (Haid), C (Sakit), D (Sambang): masing-masing 0 poin, 2 izin, 0 alpha
        foreach ([$sHaid->id, $sSakit->id, $sSambang->id] as $izinSid) {
            $this->assertSame(0, $byId[$izinSid]['poin_sholat']);
            $this->assertSame(2, $byId[$izinSid]['total_izin']);
            $this->assertSame(0, $byId[$izinSid]['total_alpa']);
        }

        // Santri E (tanpa tap & tanpa izin): Subuh -1, Dzuhur -1 => -2
        $this->assertSame(-2, $byId[$sAlpa->id]['poin_sholat']);
        $this->assertSame(2, $byId[$sAlpa->id]['total_alpa']);

        Carbon::setTestNow();
    }

    public function test_pemisahan_komponen_per_jenjang_dan_hitung_jurnal_terisi_serta_tie_breaker(): void
    {
        $now = Carbon::create(2026, 12, 10, 16, 0, 0);
        Carbon::setTestNow($now);

        $kelasNgaji = MasterKelasPengajian::create([
            'kode_kelas' => 'NGJ-1',
            'nama_kelas' => 'Kelas Ula',
        ]);

        // 3 Siswa SMP untuk uji 3 komponen (Sholat + Sekolah + Pengajian) & tie-breaker
        $smpA = Siswa::create(['nama_lengkap' => 'Ahmad SMP', 'jenjang' => 'SMP', 'kelas' => 'VII A', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $smpB = Siswa::create(['nama_lengkap' => 'Budi SMP', 'jenjang' => 'SMP', 'kelas' => 'VII A', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $smpC = Siswa::create(['nama_lengkap' => 'Chandra SMP', 'jenjang' => 'SMP', 'kelas' => 'VII A', 'kamar' => 'Kamar 1', 'status' => 'aktif']);

        // 1 Siswa SD IT (HANYA Sekolah, sholat & pengajian diabaikan)
        $sditSiswa = Siswa::create(['nama_lengkap' => 'Dina SDIT', 'jenjang' => 'SD IT', 'kelas' => '1 A', 'status' => 'aktif']);

        // 1 Siswa Reguler (HANYA Sholat + Pengajian, sekolah diabaikan)
        $regSiswa = Siswa::create(['nama_lengkap' => 'Eko Reguler', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 2', 'status' => 'aktif']);

        $sesiSubuh = MasterSesi::create([
            'kode_sesi'   => 'SUBUH',
            'nama_sesi'   => 'Sholat Subuh',
            'jam_mulai'   => '04:15:00',
            'jam_selesai' => '05:30:00',
            'kategori'    => 'sholat',
        ]);

        // Sholat Subuh tgl 2026-12-08
        foreach ([$smpA, $smpB, $regSiswa] as $st) {
            Presensi::create([
                'device_id'        => 'tap_masjid',
                'sesi_id'          => $sesiSubuh->id,
                'tipe_entitas'     => 'santri',
                'entitas_id'       => $st->id,
                'rfid_uid'         => 'UID-' . $st->id,
                'waktu_tap'        => '2026-12-08 04:20:00',
                'status_kehadiran' => 'tepat_waktu',
            ]);
        }
        // smpC tidak tap sholat => -1 sholat

        // 3 Jurnal Sekolah diisi guru pada 2026-12-08 (maks +3, bukan 8 jam)
        for ($i = 1; $i <= 3; $i++) {
            $j = Jurnal::create([
                'lembaga_id'      => $this->smp->id,
                'nama_guru'       => 'Guru ' . $i,
                'kelas'           => 'VII A',
                'semester'        => 'Semester Ganjil',
                'tahun_pelajaran' => '2026/2027',
                'hari'            => 'Selasa',
                'tanggal'         => '2026-12-08',
                'mata_pelajaran'  => 'Mapel ' . $i,
                'jam_ke'          => 'Jam ' . $i,
                'materi'          => 'Materi ' . $i,
                'total_siswa'     => 3,
                'total_hadir'     => 2,
            ]);

            // Ahmad: 2 hadir (+2), 1 terlambat (0) => sekolah +2, alpha 0
            JurnalAbsensi::create([
                'jurnal_id'  => $j->id,
                'siswa_id'   => $smpA->id,
                'nama_siswa' => $smpA->nama_lengkap,
                'status'     => $i <= 2 ? 'hadir' : 'terlambat',
            ]);

            // Budi: 3 hadir (+3) => sekolah +3
            JurnalAbsensi::create([
                'jurnal_id'  => $j->id,
                'siswa_id'   => $smpB->id,
                'nama_siswa' => $smpB->nama_lengkap,
                'status'     => 'hadir',
            ]);

            // Chandra: 3 hadir (+3) => sekolah +3
            JurnalAbsensi::create([
                'jurnal_id'  => $j->id,
                'siswa_id'   => $smpC->id,
                'nama_siswa' => $smpC->nama_lengkap,
                'status'     => 'hadir',
            ]);
        }

        // Jurnal Sekolah SD IT (2 jurnal)
        for ($i = 1; $i <= 2; $i++) {
            $jSd = Jurnal::create([
                'lembaga_id'      => $this->sdit->id,
                'nama_guru'       => 'Guru SD ' . $i,
                'kelas'           => '1 A',
                'semester'        => 'Semester Ganjil',
                'tahun_pelajaran' => '2026/2027',
                'hari'            => 'Selasa',
                'tanggal'         => '2026-12-08',
                'mata_pelajaran'  => 'Tematik ' . $i,
                'jam_ke'          => 'Jam ' . $i,
                'materi'          => 'Materi SD ' . $i,
                'total_siswa'     => 1,
                'total_hadir'     => 1,
            ]);
            JurnalAbsensi::create([
                'jurnal_id'  => $jSd->id,
                'siswa_id'   => $sditSiswa->id,
                'nama_siswa' => $sditSiswa->nama_lengkap,
                'status'     => 'hadir',
            ]);
        }

        // 1 Jurnal Pengajian (2026-12-08)
        $materi = PondokMateri::create([
            'kode_materi'    => 'QUR-01',
            'nama_materi'    => 'Al-Quran',
            'kategori'       => PondokMateri::KATEGORI_AL_QURAN,
            'jumlah_halaman' => 604,
            'is_active'      => true,
        ]);

        $jm = PondokJurnalMengaji::create([
            'tanggal'            => '2026-12-08',
            'sesi_pengajian'     => 'bada_maghrib',
            'kelas_pengajian_id' => $kelasNgaji->id,
            'pondok_materi_id'   => $materi->id,
            'nama_pengajar'      => 'Ustadz Pengajar',
            'total_santri'       => 4,
        ]);
        // Ahmad: izin (0) -> Total Ahmad = Sholat(+1) + Sekolah(+2) + Pengajian(0) = +3, Alpha = 0, Hadir = 3
        PondokJurnalAbsensi::create(['jurnal_mengaji_id' => $jm->id, 'siswa_id' => $smpA->id, 'status' => 'izin']);
        // Budi: alpa (-1) -> Total Budi = Sholat(+1) + Sekolah(+3) + Pengajian(-1) = +3, Alpha = 1, Hadir = 4
        PondokJurnalAbsensi::create(['jurnal_mengaji_id' => $jm->id, 'siswa_id' => $smpB->id, 'status' => 'alpa']);
        // Chandra: hadir (+1) -> Total Chandra = Sholat(-1) + Sekolah(+3) + Pengajian(+1) = +3, Alpha = 1, Hadir = 4
        PondokJurnalAbsensi::create(['jurnal_mengaji_id' => $jm->id, 'siswa_id' => $smpC->id, 'status' => 'hadir']);
        // Eko Reguler: hadir (+1) -> Total Eko = Sholat(+1) + Pengajian(+1) = +2
        PondokJurnalAbsensi::create(['jurnal_mengaji_id' => $jm->id, 'siswa_id' => $regSiswa->id, 'status' => 'hadir']);

        $service = app(AnalisisKetertibanService::class);

        // 1. Cek Tab SMP: ketiga siswa seri di total +3!
        // Tie-breaker:
        // #1 Ahmad (poin +3, alpha 0)
        // #2 Budi (poin +3, alpha 1, hadir 4, nama "Budi" < "Chandra")
        // #3 Chandra (poin +3, alpha 1, hadir 4, nama "Chandra")
        $smpData = $service->buildKlasemen([
            'jenjang'    => 'smp',
            'periode'    => 'kustom',
            'start_date' => '2026-12-08',
            'end_date'   => '2026-12-08',
        ], $this->yayasan, 'yayasan', $now);

        $this->assertTrue($smpData['components']['sholat']);
        $this->assertTrue($smpData['components']['sekolah']);
        $this->assertTrue($smpData['components']['pengajian']);
        $this->assertCount(3, $smpData['rows']);
        $this->assertSame([$smpA->id, $smpB->id, $smpC->id], array_column($smpData['rows'], 'siswa_id'));
        $this->assertSame(1, $smpData['rows'][0]['peringkat']);
        $this->assertSame(2, $smpData['rows'][1]['peringkat']);
        $this->assertSame(3, $smpData['rows'][2]['peringkat']);

        // 2. Cek Tab SD IT: HANYA sekolah aktif, tidak kena alpha Sholat!
        $sditData = $service->buildKlasemen([
            'jenjang'    => 'sdit',
            'periode'    => 'kustom',
            'start_date' => '2026-12-08',
            'end_date'   => '2026-12-08',
        ], $this->yayasan, 'yayasan', $now);

        $this->assertFalse($sditData['components']['sholat']);
        $this->assertTrue($sditData['components']['sekolah']);
        $this->assertFalse($sditData['components']['pengajian']);
        $this->assertCount(1, $sditData['rows']);
        $this->assertSame(2, $sditData['rows'][0]['total_poin']);
        $this->assertSame(0, $sditData['rows'][0]['total_alpa']);

        // 3. Cek Tab Reguler: HANYA sholat + pengajian, siswa SD IT / SMP tidak bocor ke Reguler
        $regData = $service->buildKlasemen([
            'jenjang'    => 'reguler',
            'periode'    => 'kustom',
            'start_date' => '2026-12-08',
            'end_date'   => '2026-12-08',
        ], $this->yayasan, 'yayasan', $now);

        $this->assertTrue($regData['components']['sholat']);
        $this->assertFalse($regData['components']['sekolah']);
        $this->assertTrue($regData['components']['pengajian']);
        $this->assertCount(1, $regData['rows']);
        $this->assertSame($regSiswa->id, $regData['rows'][0]['siswa_id']);
        $this->assertSame(2, $regData['rows'][0]['total_poin']);

        Carbon::setTestNow();
    }

    public function test_isolasi_multi_room_detail_json_ekspor_excel_dan_cetak_pdf(): void
    {
        $adminSmp = User::where('email', 'admin.smp@almuttaqin.id')->firstOrFail();

        $smpSiswa = Siswa::create(['nama_lengkap' => 'Farhan SMP', 'jenjang' => 'SMP', 'kelas' => 'VIII A', 'kamar' => 'Kamar 3', 'status' => 'aktif']);
        $regSiswa = Siswa::create(['nama_lengkap' => 'Ghani Reguler', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 4', 'status' => 'aktif']);

        $j = Jurnal::create([
            'lembaga_id'      => $this->smp->id,
            'nama_guru'       => 'Pak Guru',
            'kelas'           => 'VIII A',
            'semester'        => 'Semester Ganjil',
            'tahun_pelajaran' => '2026/2027',
            'hari'            => 'Rabu',
            'tanggal'         => now()->toDateString(),
            'mata_pelajaran'  => 'IPA',
            'jam_ke'          => 'Jam 1 - 2',
            'materi'          => 'Gaya dan Gerak',
            'total_siswa'     => 1,
            'total_hadir'     => 1,
        ]);
        JurnalAbsensi::create([
            'jurnal_id'  => $j->id,
            'siswa_id'   => $smpSiswa->id,
            'nama_siswa' => $smpSiswa->nama_lengkap,
            'status'     => 'hadir',
        ]);

        // 1. Admin SMP terkunci di jenjang SMP meski mencoba ?jenjang=reguler
        $smpRes = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('analisis.ketertiban.index', ['jenjang' => 'reguler']));

        $smpRes->assertStatus(200);
        $this->assertTrue($smpRes->viewData('isLockedRoom'));
        $this->assertSame('smp', $smpRes->viewData('activeTab')['key']);
        $smpRes->assertSee('Farhan SMP');
        $smpRes->assertDontSee('Ghani Reguler');

        // 2. Admin SMP dilarang mengintip detail JSON siswa Reguler (403)
        $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->getJson(route('analisis.ketertiban.detail', ['siswa' => $regSiswa->id]))
            ->assertStatus(403);

        // 3. Detail JSON siswa SMP berhasil & memuat riwayat
        $detailRes = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->getJson(route('analisis.ketertiban.detail', ['siswa' => $smpSiswa->id, 'periode' => 'bulan_ini']));

        $detailRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.siswa.nama_bersih', 'Farhan SMP')
            ->assertJsonPath('data.summary.poin_sekolah', 1)
            ->assertJsonPath('data.riwayat.0.kategori', 'sekolah');

        // 4. Ekspor Excel (.xlsx) valid
        $excelRes = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('analisis.ketertiban.export-excel', ['periode' => 'bulan_ini']));

        $excelRes->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelRes->headers->get('content-type')
        );

        // 5. Cetak PDF A4 berkop 3 baris resmi sesuai jenjang SMP
        $pdfRes = $this->actingAs($adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('analisis.ketertiban.cetak', ['periode' => 'bulan_ini']));

        $pdfRes->assertStatus(200);
        $pdfRes->assertSee('YAYASAN PONDOK PESANTREN MUTTAQIN JOSENAN MADIUN');
        $pdfRes->assertSee('SEKOLAH MENENGAH PERTAMA');
        $pdfRes->assertSee('AL MUTTAQIN');
        $pdfRes->assertSee('KLASEMEN ANALISIS KETERTIBAN SISWA');
        $pdfRes->assertSee('Farhan SMP');
    }

    public function test_tie_breaker_kedatangan_sholat_paling_awal_dan_abaikan_manual_admin(): void
    {
        $now = Carbon::create(2026, 12, 10, 15, 0, 0);
        Carbon::setTestNow($now);

        $sesiSubuh = MasterSesi::create([
            'kode_sesi'       => 'SUBUH_TIE',
            'nama_sesi'       => 'Sholat Subuh',
            'jam_mulai'       => '04:15:00',
            'jam_selesai'     => '05:30:00',
            'toleransi_menit' => 15,
            'kategori'        => 'sholat',
        ]);

        // Sengaja beri nama abjad terbalik: "Zainal" harus tetap #1 karena tap lebih awal dari "Ahmad" & "Budi"
        $sAhmad  = Siswa::create(['nama_lengkap' => 'Ahmad Datang Agak Siang', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $sBudi   = Siswa::create(['nama_lengkap' => 'Budi Manual Admin', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);
        $sZainal = Siswa::create(['nama_lengkap' => 'Zainal Datang Awal', 'jenjang' => 'Reguler', 'kamar' => 'Kamar 1', 'status' => 'aktif']);

        // Ketiganya sama-sama Hadir (+1), Alpha 0, Hadir 1
        // Zainal tap 04:12:00 (-3 menit = -180 detik dari jam_mulai 04:15:00)
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiSubuh->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $sZainal->id,
            'rfid_uid'         => 'UID-Z',
            'waktu_tap'        => '2026-12-08 04:12:00',
            'status_kehadiran' => 'tepat_waktu',
        ]);
        // Ahmad tap 04:22:00 (+7 menit = +420 detik dari jam_mulai 04:15:00)
        Presensi::create([
            'device_id'        => 'tap_masjid',
            'sesi_id'          => $sesiSubuh->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $sAhmad->id,
            'rfid_uid'         => 'UID-A',
            'waktu_tap'        => '2026-12-08 04:22:00',
            'status_kehadiran' => 'tepat_waktu',
        ]);
        // Budi dicatat manual_admin pukul 04:00:00 -> TIDAK boleh dihitung sebagai tap RFID asli
        Presensi::create([
            'device_id'        => 'manual_admin',
            'sesi_id'          => $sesiSubuh->id,
            'tipe_entitas'     => 'santri',
            'entitas_id'       => $sBudi->id,
            'rfid_uid'         => 'UID-B',
            'waktu_tap'        => '2026-12-08 04:00:00',
            'status_kehadiran' => 'tepat_waktu',
        ]);

        $service = app(AnalisisKetertibanService::class);
        $data = $service->buildKlasemen([
            'jenjang'    => 'reguler',
            'periode'    => 'kustom',
            'start_date' => '2026-12-08',
            'end_date'   => '2026-12-08',
        ], $this->yayasan, 'yayasan', $now);

        // Urutan wajib: #1 Zainal (-180s), #2 Ahmad (+420s), #3 Budi (manual_admin -> null)
        $this->assertSame(
            [$sZainal->id, $sAhmad->id, $sBudi->id],
            array_column($data['rows'], 'siswa_id')
        );
        $this->assertSame(-180.0, $data['rows'][0]['avg_sholat_offset_sec']);
        $this->assertSame('-3 mnt', $data['rows'][0]['avg_sholat_offset_label']);
        $this->assertSame(420.0, $data['rows'][1]['avg_sholat_offset_sec']);
        $this->assertSame('+7 mnt', $data['rows'][1]['avg_sholat_offset_label']);
        $this->assertNull($data['rows'][2]['avg_sholat_offset_sec']);

        Carbon::setTestNow();
    }
}
