<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerSiswa;
use App\Models\EraporCatatanWali;
use App\Models\EraporNilai;
use App\Models\EraporPembelajaran;
use App\Models\EraporPeriode;
use App\Models\EraporTujuanPembelajaran;
use App\Models\Jurnal;
use App\Models\JurnalAbsensi;
use App\Models\Lembaga;
use App\Models\MataPelajaran;
use App\Models\Pendaftaran;
use App\Models\Schedule;
use App\Models\Siswa;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\EraporDeskripsiService;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class EraporPhase1Test extends TestCase
{
    use RefreshDatabase;

    protected Lembaga $smp;
    protected Lembaga $sma;
    protected User $adminSmp;
    protected User $guruSmp;
    protected Classroom $kelas7a;
    protected MataPelajaran $mapelMtk;
    protected Siswa $siswa1;
    protected Siswa $siswa2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);

        $this->smp = Lembaga::where('kode', 'smp')->firstOrFail();
        $this->sma = Lembaga::where('kode', 'sma')->firstOrFail();
        $this->adminSmp = User::where('email', 'admin.smp@almuttaqin.id')->firstOrFail();

        $this->guruSmp = User::factory()->create([
            'name'               => 'Ahmad Syafii',
            'gelar_belakang'     => 'S.Pd.',
            'nip'                => '198801012015011001',
            'email'              => 'guru.mtk.smp@almuttaqin.id',
            'role'               => 'guru',
            'primary_lembaga_id' => $this->smp->id,
            'is_guru_sekolah'    => true,
            'is_active'          => true,
            'approval_status'    => 'approved',
        ]);
        $this->guruSmp->lembagas()->sync([$this->smp->id]);

        $this->kelas7a = Classroom::create([
            'lembaga_id'    => $this->smp->id,
            'jenjang'       => 'SMP',
            'nama_kelas'    => 'VII A',
            'tingkat'       => 7,
            'wali_kelas_id' => $this->guruSmp->id,
            'fase'          => 'D',
            'kurikulum'     => 'Kurikulum Merdeka',
            'jenis_rombel'  => 'Reguler',
            'urutan'        => 1,
            'is_active'     => true,
        ]);

        $this->mapelMtk = MataPelajaran::create([
            'lembaga_id'     => $this->smp->id,
            'kode'           => 'MTK-7',
            'mata_pelajaran' => 'Matematika',
            'nama_singkat'   => 'MTK',
        ]);

        $pend1 = Pendaftaran::create([
            'jenjang'             => 'SMP',
            'no_induk'            => '25001',
            'nik'                 => '3577010101120001',
            'nisn'                => '0123456789',
            'nama_lengkap'        => 'Budi Santoso',
            'nama_panggilan'      => 'Budi',
            'tempat_lahir'        => 'Madiun',
            'tanggal_lahir'       => '2012-05-10',
            'jenis_kelamin'       => 'Laki-laki',
            'anak_ke'             => 1,
            'jumlah_saudara'      => 2,
            'tinggal_bersama'     => 'Orang Tua',
            'alamat_jalan'        => 'Jl. Nogososro No. 1',
            'rt_rw'               => '01/02',
            'desa_kelurahan'      => 'Josenan',
            'kecamatan'           => 'Taman',
            'kab_kota'            => 'Kota Madiun',
            'kode_pos'            => '63134',
            'provinsi'            => 'Jawa Timur',
            'kelompok'            => 'Josenan',
            'desa'                => 'Josenan',
            'daerah'              => 'Madiun',
            'pendidikan_terakhir' => 'SD',
            'nama_sekolah_asal'   => 'SDN 01 Josenan',
            'status_mondok'       => 'Person',
            'pj_biaya_nama'       => 'Hendra',
            'pj_biaya_hp'         => '081234567890',
            'ayah_nama'           => 'Hendra',
            'ayah_status'         => 'Hidup',
            'ayah_pekerjaan'      => 'Wiraswasta',
            'ibu_nama'            => 'Siti',
            'ibu_status'          => 'Hidup',
            'ibu_pekerjaan'       => 'Ibu Rumah Tangga',
            'status_pendaftaran'  => 'Diterima',
        ]);

        $this->siswa1 = Siswa::create([
            'nama_lengkap'   => 'Budi Santoso',
            'jenjang'        => 'SMP',
            'kelas'          => 'VII A',
            'jenis_kelamin'  => 'Laki-laki',
            'status'         => 'aktif',
            'pendaftaran_id' => $pend1->id,
        ]);

        $this->siswa2 = Siswa::create([
            'nama_lengkap'  => 'Aisyah Rahma',
            'jenjang'       => 'SMP',
            'kelas'         => 'VII A',
            'jenis_kelamin' => 'Perempuan',
            'status'        => 'aktif',
        ]);
    }

    public function test_dashboard_referensi_snapshot_and_schedule_sync_work_end_to_end(): void
    {
        // 1. Buka Beranda e-Rapor (auto-create periode aktif)
        $res = $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.index'));

        $res->assertStatus(200);
        $res->assertSee('Checklist Persiapan e-Rapor');
        $res->assertSee('VII A');

        $periode = EraporPeriode::where('lembaga_id', $this->smp->id)->firstOrFail();

        // 2. Update Identitas Sekolah & Kepala Sekolah
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.referensi.sekolah.update'), [
                'npsn'                => '20534999',
                'kepala_sekolah_nama' => 'Drs. H. Mulyono, M.Pd.',
                'kepala_sekolah_nip'  => '197001011995011001',
                'kelurahan'           => 'Josenan',
                'kecamatan'           => 'Taman',
                'kab_kota'            => 'Kota Madiun',
                'provinsi'            => 'Jawa Timur',
            ])
            ->assertRedirect();

        $this->smp->refresh();
        $this->assertSame('20534999', $this->smp->npsn);
        $this->assertSame('Drs. H. Mulyono, M.Pd.', $this->smp->kepala_sekolah_nama);

        // 3. Sinkronisasi Snapshot Anggota Rombel -> histori tetap utuh meski siswa naik kelas nanti
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.referensi.rombel.sync-snapshot'))
            ->assertRedirect();

        $this->assertDatabaseHas('erapor_rombel_anggotas', [
            'periode_id'          => $periode->id,
            'classroom_id'        => $this->kelas7a->id,
            'siswa_id'            => $this->siswa1->id,
            'nama_kelas_snapshot' => 'VII A',
        ]);

        // Simulasikan siswa1 pindah/naik kelas ke VIII A pada tabel siswas
        $this->siswa1->update(['kelas' => 'VIII A']);

        // Snapshot periode semester lalu tetap menyimpan siswa1 di VII A
        $snapshotStudents = app(\App\Services\EraporContextService::class)
            ->studentsForClassroom($periode, $this->kelas7a);
        $this->assertTrue($snapshotStudents->contains('id', $this->siswa1->id));

        // 4. Auto-sync Pembelajaran dari tabel schedules
        $slot = TimeSlot::create([
            'jenjang'       => 'SMP',
            'hari'          => 'Senin',
            'jam_ke'        => 1,
            'waktu_mulai'   => '07:00:00',
            'waktu_selesai' => '07:40:00',
            'is_active'     => true,
        ]);

        Schedule::create([
            'classroom_id' => $this->kelas7a->id,
            'time_slot_id' => $slot->id,
            'subject_id'   => $this->mapelMtk->id,
            'teacher_id'   => $this->guruSmp->id,
            'tahun_ajaran' => $periode->tahun_ajaran,
            'semester'     => $periode->semester,
        ]);

        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.referensi.pembelajaran.sync'))
            ->assertRedirect();

        $this->assertDatabaseHas('erapor_pembelajarans', [
            'periode_id'        => $periode->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
        ]);
    }

    public function test_tp_normalization_and_auto_deskripsi_generation_and_input_lock(): void
    {
        $periode = EraporPeriode::create([
            'lembaga_id'    => $this->smp->id,
            'tahun_ajaran'  => '2025/2026',
            'semester'      => 'Ganjil',
            'semester_ke'   => 1,
            'is_active'     => true,
            'is_input_open' => true,
        ]);

        $pb = EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);

        // 1. Tambah 2 TP sekaligus via multi-line & verifikasi normalisasi aturan Kemendikdasmen
        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.tp.store'), [
                'mata_pelajaran_id' => $this->mapelMtk->id,
                'tingkat'           => 7,
                'semester'          => 'Ganjil',
                'deskripsi_list'    => "Peserta didik dapat Memahami operasi bilangan bulat.\nMenganalisis persamaan linear satu variabel.",
            ])
            ->assertRedirect();

        $tps = EraporTujuanPembelajaran::where('mata_pelajaran_id', $this->mapelMtk->id)->orderBy('id')->get();
        $this->assertCount(2, $tps);
        $this->assertSame('memahami operasi bilangan bulat', $tps[0]->deskripsi);
        $this->assertSame('menganalisis persamaan linear satu variabel', $tps[1]->deskripsi);

        // 2. Guru menginput Nilai Akhir & checklist TP Optimal (tp0) + Perlu Peningkatan (tp1)
        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.nilai.save'), [
                'pembelajaran_id' => $pb->id,
                'rows'            => [
                    $this->siswa1->id => [
                        'nilai_akhir' => 88,
                        'tp_optimal'  => [$tps[0]->id],
                        'tp_perlu'    => [$tps[0]->id, $tps[1]->id], // tp0 duplikat harus otomatis dibersihkan dari perlu
                    ],
                ],
            ])
            ->assertRedirect();

        $nilai = EraporNilai::where('pembelajaran_id', $pb->id)
            ->where('siswa_id', $this->siswa1->id)
            ->firstOrFail();

        $this->assertSame(88, $nilai->nilai_akhir);
        $this->assertSame([$tps[0]->id], $nilai->tp_optimal_ids);
        $this->assertSame([$tps[1]->id], $nilai->tp_perlu_peningkatan_ids);
        $this->assertSame(
            'Mencapai Kompetensi dengan sangat baik dalam hal memahami operasi bilangan bulat.',
            $nilai->deskripsi_optimal
        );
        $this->assertSame(
            'Perlu peningkatan dalam hal menganalisis persamaan linear satu variabel.',
            $nilai->deskripsi_perlu_peningkatan
        );

        // 3. Export Excel Kompatibel Kemendikdasmen & Download Format Excel
        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.nilai.export-kemendikdasmen', ['pembelajaran_id' => $pb->id]))
            ->assertStatus(200);

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.nilai.template', ['pembelajaran_id' => $pb->id]))
            ->assertStatus(200);

        // 4. Admin menutup akses input -> Guru ditolak menyimpan perubahan nilai
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.toggle-input'))
            ->assertRedirect();

        $periode->refresh();
        $this->assertFalse($periode->is_input_open);

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.nilai.save'), [
                'pembelajaran_id' => $pb->id,
                'rows'            => [
                    $this->siswa1->id => ['nilai_akhir' => 99],
                ],
            ])
            ->assertSessionHas('error');

        $nilai->refresh();
        $this->assertSame(88, $nilai->nilai_akhir);
    }

    public function test_excel_import_nilai_and_wali_kelas_absensi_sync_and_cetak_rapor_ppa_2025(): void
    {
        $periode = EraporPeriode::create([
            'lembaga_id'      => $this->smp->id,
            'tahun_ajaran'    => '2025/2026',
            'semester'        => 'Genap',
            'semester_ke'     => 2,
            'tanggal_mulai'   => '2026-01-01',
            'tanggal_selesai' => '2026-06-30',
            'tempat_rapor'    => 'Madiun',
            'tanggal_rapor'   => '2026-06-20',
            'is_active'       => true,
            'is_input_open'   => true,
        ]);

        $pb = EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);

        $tp1 = EraporTujuanPembelajaran::create([
            'lembaga_id'        => $this->smp->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'tingkat'           => 7,
            'fase'              => 'D',
            'semester'          => 'Genap',
            'deskripsi'         => 'menghitung luas bangun datar',
            'is_active'         => true,
        ]);

        // 1. Uji Import Excel Nilai Rapor dengan kode T pada kolom TP
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A4', 'No');
        $sheet->setCellValue('B4', 'ID Siswa');
        $sheet->setCellValue('C4', 'NISN');
        $sheet->setCellValue('D4', 'Nama Siswa');
        $sheet->setCellValue('E4', 'Nilai Akhir (0-100)');
        $sheet->setCellValue('F4', 'TP 1 [#' . $tp1->id . ']');

        $sheet->setCellValue('A5', 1);
        $sheet->setCellValue('B5', $this->siswa1->id);
        $sheet->setCellValue('C5', '0123456789');
        $sheet->setCellValue('D5', 'Budi Santoso');
        $sheet->setCellValue('E5', 91);
        $sheet->setCellValue('F5', 'T');

        $tmpPath = tempnam(sys_get_temp_dir(), 'erapor_imp_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $uploaded = new UploadedFile($tmpPath, 'import-nilai.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.nilai.import'), [
                'pembelajaran_id' => $pb->id,
                'file'            => $uploaded,
            ])
            ->assertRedirect();

        @unlink($tmpPath);

        $this->assertDatabaseHas('erapor_nilais', [
            'pembelajaran_id'   => $pb->id,
            'siswa_id'          => $this->siswa1->id,
            'nilai_akhir'       => 91,
            'deskripsi_optimal' => 'Mencapai Kompetensi dengan sangat baik dalam hal menghitung luas bangun datar.',
        ]);

        // 2. Uji Penilaian Ekstrakurikuler
        $ekskul = Ekstrakurikuler::create([
            'lembaga_id'   => $this->smp->id,
            'pembina_id'   => $this->guruSmp->id,
            'nama_ekskul'  => 'Pramuka',
            'jenjang'      => 'SMP',
            'nama_pembina' => $this->guruSmp->name,
            'is_active'    => true,
        ]);
        EkstrakurikulerSiswa::create([
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id'           => $this->siswa1->id,
            'is_active'          => true,
        ]);

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.ekskul.save'), [
                'ekstrakurikuler_id' => $ekskul->id,
                'rows'               => [
                    $this->siswa1->id => [
                        'predikat'  => 'Sangat Baik',
                        'deskripsi' => 'Aktif mengikuti latihan kepramukaan dan disiplin.',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('erapor_nilai_ekskuls', [
            'periode_id'         => $periode->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id'           => $this->siswa1->id,
            'predikat'           => 'Sangat Baik',
        ]);

        // 3. Uji Auto-Tarik Absensi Sekolah (2 jam pelajaran sakit di tanggal sama => dihitung 1 hari sakit!)
        $j1 = Jurnal::create([
            'lembaga_id'      => $this->smp->id,
            'guru_id'         => $this->guruSmp->id,
            'nama_guru'       => $this->guruSmp->name,
            'kelas'           => '7A', // format angka ekuivalen dengan VII A
            'semester'        => 'Genap',
            'tahun_pelajaran' => '2025/2026',
            'hari'            => 'Senin',
            'tanggal'         => '2026-02-10',
            'mata_pelajaran'  => 'Matematika',
            'jam_ke'          => '1-2',
            'materi'          => 'Bangun Datar',
        ]);
        $j2 = Jurnal::create([
            'lembaga_id'      => $this->smp->id,
            'guru_id'         => $this->guruSmp->id,
            'nama_guru'       => $this->guruSmp->name,
            'kelas'           => 'VII A',
            'semester'        => 'Genap',
            'tahun_pelajaran' => '2025/2026',
            'hari'            => 'Senin',
            'tanggal'         => '2026-02-10', // tanggal sama!
            'mata_pelajaran'  => 'IPA',
            'jam_ke'          => '3-4',
            'materi'          => 'Ekosistem',
        ]);
        $j3 = Jurnal::create([
            'lembaga_id'      => $this->smp->id,
            'guru_id'         => $this->guruSmp->id,
            'nama_guru'       => $this->guruSmp->name,
            'kelas'           => 'VII A',
            'semester'        => 'Genap',
            'tahun_pelajaran' => '2025/2026',
            'hari'            => 'Selasa',
            'tanggal'         => '2026-02-11',
            'mata_pelajaran'  => 'Matematika',
            'jam_ke'          => '1-2',
            'materi'          => 'Latihan',
        ]);

        JurnalAbsensi::create(['jurnal_id' => $j1->id, 'siswa_id' => $this->siswa1->id, 'nama_siswa' => 'Budi Santoso', 'status' => 'sakit']);
        JurnalAbsensi::create(['jurnal_id' => $j2->id, 'siswa_id' => $this->siswa1->id, 'nama_siswa' => 'Budi Santoso', 'status' => 'sakit']);
        JurnalAbsensi::create(['jurnal_id' => $j3->id, 'siswa_id' => $this->siswa1->id, 'nama_siswa' => 'Budi Santoso', 'status' => 'izin']);

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.wali-kelas.sync-absensi'), [
                'classroom_id' => $this->kelas7a->id,
            ])
            ->assertRedirect();

        $cat = EraporCatatanWali::where('periode_id', $periode->id)
            ->where('siswa_id', $this->siswa1->id)
            ->firstOrFail();

        $this->assertSame(1, $cat->sakit); // 2 jam pada tanggal sama = 1 hari sakit
        $this->assertSame(1, $cat->izin);
        $this->assertSame(0, $cat->tanpa_keterangan);

        // Simpan catatan wali & kenaikan kelas semester Genap
        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.wali-kelas.save'), [
                'classroom_id' => $this->kelas7a->id,
                'rows'         => [
                    $this->siswa1->id => [
                        'sakit'                 => 1,
                        'izin'                  => 1,
                        'tanpa_keterangan'      => 0,
                        'catatan_wali'          => 'Pertahankan prestasi dan akhlak mulia.',
                        'kokurikuler_deskripsi' => 'Menunjukkan kemandirian dan kolaborasi yang sangat baik dalam kegiatan kokurikuler.',
                        'status_kenaikan'       => 'naik',
                        'tujuan_kelas'          => 'VIII (Delapan)',
                    ],
                ],
            ])
            ->assertRedirect();

        // 4. Uji Halaman Cetak, Leger Excel, Pelengkap Rapor & Nilai Rapor Format PPA 2025
        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.cetak.index', ['classroom_id' => $this->kelas7a->id]))
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee('Matematika');

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.cetak.leger-excel', ['classroom_id' => $this->kelas7a->id]))
            ->assertStatus(200);

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.cetak.leger-semua-semester', ['classroom_id' => $this->kelas7a->id]))
            ->assertStatus(200);

        $pelengkapRes = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.cetak.pelengkap', [
                'classroom_id' => $this->kelas7a->id,
                'siswa_id'     => $this->siswa1->id,
                'kertas'       => 'F4',
            ]));

        $pelengkapRes->assertStatus(200);
        $pelengkapRes->assertSee('IDENTITAS PESERTA DIDIK');
        $pelengkapRes->assertSee('BUDI SANTOSO');
        $pelengkapRes->assertSee('KETERANGAN PINDAH SEKOLAH');

        $raporRes = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.cetak.rapor', [
                'classroom_id' => $this->kelas7a->id,
                'siswa_id'     => $this->siswa1->id,
            ]));

        $raporRes->assertStatus(200);
        $raporRes->assertSee('LAPORAN HASIL BELAJAR (RAPOR)');
        $raporRes->assertSee('A. Nilai Intrakurikuler');
        $raporRes->assertSee('B. Kokurikuler');
        $raporRes->assertSee('C. Ekstrakurikuler');
        $raporRes->assertSee('Pramuka');
        $raporRes->assertSee('Pertahankan prestasi dan akhlak mulia.');
        $raporRes->assertSee('Naik ke kelas VIII (Delapan)');
        $raporRes->assertSee('Ahmad Syafii, S.Pd.');
    }

    public function test_deskripsi_service_formats_multiple_clauses_in_indonesian(): void
    {
        $svc = new EraporDeskripsiService();
        $res = $svc->generate(
            ['Peserta didik dapat Memahami aljabar.', 'Menyelesaikan SPLDV', 'Menggambar grafik fungsi'],
            ['Menganalisis bangun ruang sisi lengkung']
        );

        $this->assertSame(
            'Mencapai Kompetensi dengan sangat baik dalam hal memahami aljabar, menyelesaikan SPLDV, dan menggambar grafik fungsi.',
            $res['deskripsi_optimal']
        );
        $this->assertSame(
            'Perlu peningkatan dalam hal menganalisis bangun ruang sisi lengkung.',
            $res['deskripsi_perlu_peningkatan']
        );
    }

    public function test_non_yayasan_smp_admin_cannot_modify_sma_erapor_periode(): void
    {
        $smaPeriode = EraporPeriode::create([
            'lembaga_id'   => $this->sma->id,
            'tahun_ajaran' => '2025/2026',
            'semester'     => 'Ganjil',
            'semester_ke'  => 1,
            'is_active'    => true,
        ]);

        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->put(route('erapor.referensi.periode.update', $smaPeriode), [
                'tempat_rapor' => 'Jakarta',
            ])
            ->assertStatus(403);
    }

    public function test_all_erapor_pages_and_referensi_tabs_render_without_error(): void
    {
        $periode = EraporPeriode::resolveActiveForLembaga($this->smp);
        $pb = EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);
        EraporNilai::create([
            'periode_id'                  => $periode->id,
            'pembelajaran_id'             => $pb->id,
            'siswa_id'                    => $this->siswa1->id,
            'nilai_akhir'                 => 87,
            'deskripsi_optimal'           => 'Mencapai Kompetensi dengan sangat baik dalam hal berhitung.',
            'deskripsi_perlu_peningkatan' => null,
        ]);

        foreach (['periode', 'sekolah', 'guru', 'rombel', 'mapel', 'pembelajaran', 'siswa'] as $tab) {
            $this->actingAs($this->adminSmp)
                ->withSession(['active_lembaga' => 'smp'])
                ->get(route('erapor.referensi.index', ['tab' => $tab]))
                ->assertStatus(200);
        }

        foreach (['erapor.index', 'erapor.tp.index', 'erapor.nilai.index', 'erapor.ekskul.index', 'erapor.wali-kelas.index', 'erapor.cetak.index'] as $routeName) {
            $this->actingAs($this->adminSmp)
                ->withSession(['active_lembaga' => 'smp'])
                ->get(route($routeName))
                ->assertStatus(200);
        }
    }

    public function test_students_with_pulang_or_sakit_status_are_included_in_erapor_while_lulus_and_mutasi_are_excluded(): void
    {
        $siswaPulang = Siswa::create([
            'nama_lengkap'  => 'Rafi Sedang Pulang',
            'jenjang'       => 'SMP',
            'kelas'         => 'VII A',
            'jenis_kelamin' => 'Laki-laki',
            'status'        => 'pulang',
        ]);

        $siswaSakit = Siswa::create([
            'nama_lengkap'  => 'Nadia Sedang Sakit',
            'jenjang'       => 'SMP',
            'kelas'         => 'VII A',
            'jenis_kelamin' => 'Perempuan',
            'status'        => 'sakit',
        ]);

        $siswaLulus = Siswa::create([
            'nama_lengkap'  => 'Alumni Sudah Lulus',
            'jenjang'       => 'SMP',
            'kelas'         => 'VII A',
            'jenis_kelamin' => 'Laki-laki',
            'status'        => 'lulus',
        ]);

        $siswaMutasi = Siswa::create([
            'nama_lengkap'  => 'Siswa Sudah Mutasi',
            'jenjang'       => 'SMP',
            'kelas'         => 'VII A',
            'jenis_kelamin' => 'Perempuan',
            'status'        => 'mutasi',
        ]);

        $periode = EraporPeriode::resolveActiveForLembaga($this->smp);
        $ctx = app(\App\Services\EraporContextService::class);

        // 1. Tanpa snapshot: siswa aktif (2) + pulang (1) + sakit (1) = 4 siswa; lulus & mutasi dikecualikan
        $students = $ctx->studentsForClassroom($periode, $this->kelas7a);
        $this->assertCount(4, $students);
        $this->assertTrue($students->contains('id', $siswaPulang->id));
        $this->assertTrue($students->contains('id', $siswaSakit->id));
        $this->assertFalse($students->contains('id', $siswaLulus->id));
        $this->assertFalse($students->contains('id', $siswaMutasi->id));

        // 2. Setelah Sinkron Snapshot: pulang & sakit tetap masuk snapshot, lulus & mutasi tidak
        $synced = $ctx->syncRombelSnapshot($periode, $this->kelas7a);
        $this->assertSame(4, $synced);

        $this->assertDatabaseHas('erapor_rombel_anggotas', [
            'periode_id' => $periode->id,
            'siswa_id'   => $siswaPulang->id,
        ]);
        $this->assertDatabaseHas('erapor_rombel_anggotas', [
            'periode_id' => $periode->id,
            'siswa_id'   => $siswaSakit->id,
        ]);
        $this->assertDatabaseMissing('erapor_rombel_anggotas', [
            'periode_id' => $periode->id,
            'siswa_id'   => $siswaLulus->id,
        ]);
        $this->assertDatabaseMissing('erapor_rombel_anggotas', [
            'periode_id' => $periode->id,
            'siswa_id'   => $siswaMutasi->id,
        ]);

        // 3. Tampil di Referensi tab siswa & Nilai Ekskul
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.referensi.index', ['tab' => 'siswa']))
            ->assertStatus(200)
            ->assertSee('Rafi Sedang Pulang')
            ->assertSee('Nadia Sedang Sakit')
            ->assertDontSee('Alumni Sudah Lulus')
            ->assertDontSee('Siswa Sudah Mutasi');
    }

    public function test_referensi_guru_dan_rombel_mendukung_simpan_inline_ajax_tanpa_loncat_scroll(): void
    {
        $guru = $this->guruSmp;

        // 1. Halaman tab guru memakai form HTML5 valid & scroll-anchor
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.referensi.index', ['tab' => 'guru']))
            ->assertStatus(200)
            ->assertSee('er-guru-row-' . $guru->id, false)
            ->assertSee('form="erGuruForm' . $guru->id . '"', false)
            ->assertSee('js-er-inline-save', false)
            ->assertSee('app_form_scroll_restore', false);

        // 2. Simpan Gelar & TTD Guru via AJAX mengembalikan JSON (tanpa reload/scroll jump)
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->postJson(route('erapor.referensi.guru.update', $guru), [
                'lembaga_id'     => $this->smp->id,
                'gelar_depan'    => 'Drs.',
                'gelar_belakang' => 'M.Pd.',
                'nip'            => '199901012026012001',
            ])
            ->assertOk()
            ->assertJson([
                'ok'            => true,
                'nama_bergelar' => 'Drs. Ahmad Syafii, M.Pd.',
            ]);

        $this->assertSame('M.Pd.', $guru->fresh()->gelar_belakang);

        // 3. Simpan Rombel via AJAX mengembalikan JSON
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->putJson(route('erapor.referensi.rombel.update', $this->kelas7a), [
                'lembaga_id'    => $this->smp->id,
                'wali_kelas_id' => $guru->id,
                'fase'          => 'D',
                'kurikulum'     => 'Kurikulum Merdeka',
                'jenis_rombel'  => 'Reguler',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
            ]);

        $this->assertSame($guru->id, (int) $this->kelas7a->fresh()->wali_kelas_id);
    }

    public function test_import_excel_nilai_mendukung_deskripsi_manual_dan_fallback_tp(): void
    {
        $periode = EraporPeriode::create([
            'lembaga_id'    => $this->smp->id,
            'tahun_ajaran'  => '2026/2027',
            'semester'      => 'Ganjil',
            'semester_ke'   => 1,
            'is_active'     => true,
            'is_input_open' => true,
        ]);

        $pb = EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);

        $tp1 = EraporTujuanPembelajaran::create([
            'lembaga_id'        => $this->smp->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'tingkat'           => 7,
            'semester'          => 'Ganjil',
            'deskripsi'         => 'memahami bilangan bulat',
            'is_active'         => true,
        ]);

        $tp2 = EraporTujuanPembelajaran::create([
            'lembaga_id'        => $this->smp->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'tingkat'           => 7,
            'semester'          => 'Ganjil',
            'deskripsi'         => 'menyelesaikan persamaan linear',
            'is_active'         => true,
        ]);

        // 1. Download template Excel dan pastikan memuat 2 kolom deskripsi manual opsional
        $templateResp = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.nilai.template', ['pembelajaran_id' => $pb->id]));
        $templateResp->assertStatus(200);

        $tmpTemplate = tempnam(sys_get_temp_dir(), 'tpl_erapor_') . '.xlsx';
        file_put_contents($tmpTemplate, $templateResp->streamedContent());
        $tplSheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpTemplate)->getSheet(0);
        $this->assertSame('Deskripsi Tercapai Optimal (Opsional)', $tplSheet->getCell('H4')->getValue());
        $this->assertSame('Deskripsi Perlu Peningkatan (Opsional)', $tplSheet->getCell('I4')->getValue());
        @unlink($tmpTemplate);

        // 2. Buat file Excel import:
        //    - Siswa 1: isi Nilai + Deskripsi teks manual langsung di Excel (tanpa kode TP)
        //    - Siswa 2: isi Nilai + kode TP (T/R) dengan kolom deskripsi kosong -> otomatis generate dari TP
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            'No', 'ID Siswa', 'NISN', 'Nama Siswa', 'Nilai Akhir (0-100)',
            "TP 1 [#{$tp1->id}]", "TP 2 [#{$tp2->id}]",
            'Deskripsi Tercapai Optimal (Opsional)',
            'Deskripsi Perlu Peningkatan (Opsional)',
        ], null, 'A4');

        $sheet->fromArray([
            1, $this->siswa1->id, '0123456789', $this->siswa1->nama_lengkap, 92,
            '', '',
            'Sangat unggul dalam pemecahan soal cerita dan bernalar logis.',
            'Perlu lebih teliti saat menuliskan langkah perhitungan akhir.',
        ], null, 'A5');

        $sheet->fromArray([
            2, $this->siswa2->id, '', $this->siswa2->nama_lengkap, 84,
            'T', 'R',
            '',
            '',
        ], null, 'A6');

        $tmpUpload = tempnam(sys_get_temp_dir(), 'imp_erapor_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpUpload);

        $uploadFile = new UploadedFile(
            $tmpUpload,
            'import-nilai-deskripsi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $importResp = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.nilai.import'), [
                'lembaga_id'      => $this->smp->id,
                'pembelajaran_id' => $pb->id,
                'file'            => $uploadFile,
            ]);

        $importResp->assertRedirect();
        $importResp->assertSessionHas('success');
        @unlink($tmpUpload);

        // Verifikasi Siswa 1 memakai deskripsi manual dari Excel
        $nilai1 = EraporNilai::where('pembelajaran_id', $pb->id)->where('siswa_id', $this->siswa1->id)->firstOrFail();
        $this->assertSame(92, $nilai1->nilai_akhir);
        $this->assertTrue((bool) $nilai1->is_deskripsi_manual);
        $this->assertSame('Sangat unggul dalam pemecahan soal cerita dan bernalar logis.', $nilai1->deskripsi_optimal);
        $this->assertSame('Perlu lebih teliti saat menuliskan langkah perhitungan akhir.', $nilai1->deskripsi_perlu_peningkatan);

        // Verifikasi Siswa 2 memakai deskripsi otomatis dari TP (T/R)
        $nilai2 = EraporNilai::where('pembelajaran_id', $pb->id)->where('siswa_id', $this->siswa2->id)->firstOrFail();
        $this->assertSame(84, $nilai2->nilai_akhir);
        $this->assertFalse((bool) $nilai2->is_deskripsi_manual);
        $this->assertStringContainsString('memahami bilangan bulat', (string) $nilai2->deskripsi_optimal);
        $this->assertStringContainsString('menyelesaikan persamaan linear', (string) $nilai2->deskripsi_perlu_peningkatan);

        // 3. Re-import: Siswa 1 hanya update deskripsi (Nilai dikosongkan -> nilai 92 tetap terjaga),
        //    Siswa 2 ubah TP1 dari T ke R tanpa menghapus teks auto lama -> regenerasi otomatis
        $spreadsheet2 = new Spreadsheet();
        $sheet2 = $spreadsheet2->getActiveSheet();
        $sheet2->fromArray([
            'No', 'ID Siswa', 'NISN', 'Nama Siswa', 'Nilai Akhir (0-100)',
            "TP 1 [#{$tp1->id}]", "TP 2 [#{$tp2->id}]",
            'Deskripsi Tercapai Optimal (Opsional)',
            'Deskripsi Perlu Peningkatan (Opsional)',
        ], null, 'A4');

        $sheet2->fromArray([
            1, $this->siswa1->id, '0123456789', $this->siswa1->nama_lengkap, '',
            '', '',
            'Menunjukkan pemahaman sangat mantap pada seluruh materi semester ganjil.',
            '',
        ], null, 'A5');

        $sheet2->fromArray([
            2, $this->siswa2->id, '', $this->siswa2->nama_lengkap, 85,
            'R', 'T',
            $nilai2->deskripsi_optimal,
            $nilai2->deskripsi_perlu_peningkatan,
        ], null, 'A6');

        $tmpUpload2 = tempnam(sys_get_temp_dir(), 'imp_erapor2_') . '.xlsx';
        (new Xlsx($spreadsheet2))->save($tmpUpload2);

        $uploadFile2 = new UploadedFile(
            $tmpUpload2,
            'reimport-nilai-deskripsi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.nilai.import'), [
                'lembaga_id'      => $this->smp->id,
                'pembelajaran_id' => $pb->id,
                'file'            => $uploadFile2,
            ])
            ->assertRedirect();
        @unlink($tmpUpload2);

        $nilai1->refresh();
        $this->assertSame(92, $nilai1->nilai_akhir);
        $this->assertTrue((bool) $nilai1->is_deskripsi_manual);
        $this->assertSame('Menunjukkan pemahaman sangat mantap pada seluruh materi semester ganjil.', $nilai1->deskripsi_optimal);

        $nilai2->refresh();
        $this->assertSame(85, $nilai2->nilai_akhir);
        $this->assertFalse((bool) $nilai2->is_deskripsi_manual);
        $this->assertStringContainsString('menyelesaikan persamaan linear', (string) $nilai2->deskripsi_optimal);
        $this->assertStringContainsString('memahami bilangan bulat', (string) $nilai2->deskripsi_perlu_peningkatan);
    }

    public function test_wali_kelas_dan_ekskul_import_excel_lengkap_dengan_fallback_nisn_nama(): void
    {
        $periode = EraporPeriode::create([
            'lembaga_id'    => $this->smp->id,
            'tahun_ajaran'  => '2026/2027',
            'semester'      => 'Genap',
            'semester_ke'   => 2,
            'is_active'     => true,
            'is_input_open' => true,
        ]);

        // Seed absensi lama untuk siswa2 agar teruji bahwa kolom kosong tidak menghapus S/I/A lama
        EraporCatatanWali::create([
            'periode_id'       => $periode->id,
            'classroom_id'     => $this->kelas7a->id,
            'siswa_id'         => $this->siswa2->id,
            'sakit'            => 2,
            'izin'             => 1,
            'tanpa_keterangan' => 0,
        ]);

        // 1. Download template Kelengkapan Wali Kelas (Semester Genap -> memuat Status Kenaikan & Tujuan Kelas)
        $tplResp = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.wali-kelas.template', [
                'lembaga_id'   => $this->smp->id,
                'classroom_id' => $this->kelas7a->id,
            ]));
        $tplResp->assertStatus(200);

        $tmpTpl = tempnam(sys_get_temp_dir(), 'tpl_wali_') . '.xlsx';
        file_put_contents($tmpTpl, $tplResp->streamedContent());
        $sheetTpl = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpTpl)->getSheet(0);
        $this->assertSame('Catatan Wali Kelas', $sheetTpl->getCell('H4')->getValue());
        $this->assertSame('Deskripsi Kokurikuler (Opsional)', $sheetTpl->getCell('I4')->getValue());
        $this->assertSame('Status Kenaikan', $sheetTpl->getCell('J4')->getValue());
        $this->assertSame('Tujuan Kelas', $sheetTpl->getCell('K4')->getValue());
        @unlink($tmpTpl);

        // 2. Import Excel Kelengkapan Wali Kelas (Siswa 1 via ID, Siswa 2 via Nama + S/I/A kosong agar data lama terjaga)
        $wb = new Spreadsheet();
        $ws = $wb->getActiveSheet();
        $ws->fromArray([
            'No', 'ID Siswa', 'NISN', 'Nama Siswa', 'Sakit', 'Izin', 'Alpa',
            'Catatan Wali Kelas', 'Deskripsi Kokurikuler (Opsional)', 'Status Kenaikan', 'Tujuan Kelas',
        ], null, 'A4');
        $ws->fromArray([
            1, $this->siswa1->id, '0123456789', $this->siswa1->nama_lengkap, 1, 2, 0,
            'Pertahankan semangat belajar dan akhlak mulia.',
            'Aktif dalam proyek penghijauan madrasah.',
            'Naik Kelas',
            'VIII (Delapan)',
        ], null, 'A5');
        $ws->fromArray([
            2, '', '', $this->siswa2->nama_lengkap, '', '', '',
            'Tingkatkan keaktifan berdiskusi di kelas.',
            '',
            'naik',
            'VIII (Delapan)',
        ], null, 'A6');

        $tmpWali = tempnam(sys_get_temp_dir(), 'imp_wali_') . '.xlsx';
        (new Xlsx($wb))->save($tmpWali);

        $waliFile = new UploadedFile(
            $tmpWali,
            'import-wali-kelas.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.wali-kelas.import'), [
                'lembaga_id'   => $this->smp->id,
                'classroom_id' => $this->kelas7a->id,
                'file'         => $waliFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        @unlink($tmpWali);

        $cat1 = EraporCatatanWali::where('periode_id', $periode->id)->where('siswa_id', $this->siswa1->id)->firstOrFail();
        $this->assertSame(1, $cat1->sakit);
        $this->assertSame(2, $cat1->izin);
        $this->assertSame(0, $cat1->tanpa_keterangan);
        $this->assertSame('Pertahankan semangat belajar dan akhlak mulia.', $cat1->catatan_wali);
        $this->assertSame('Aktif dalam proyek penghijauan madrasah.', $cat1->kokurikuler_deskripsi);
        $this->assertSame('naik', $cat1->status_kenaikan);
        $this->assertSame('VIII (Delapan)', $cat1->tujuan_kelas);

        $cat2 = EraporCatatanWali::where('periode_id', $periode->id)->where('siswa_id', $this->siswa2->id)->firstOrFail();
        $this->assertSame(2, $cat2->sakit);
        $this->assertSame(1, $cat2->izin);
        $this->assertSame('Tingkatkan keaktifan berdiskusi di kelas.', $cat2->catatan_wali);
        $this->assertSame('naik', $cat2->status_kenaikan);

        // 3. Import Excel Nilai Ekstrakurikuler dengan fallback NISN/Nama & normalisasi predikat (sb -> Sangat Baik, cukup -> Cukup)
        $ekskul = Ekstrakurikuler::create([
            'lembaga_id'  => $this->smp->id,
            'jenjang'     => 'SMP',
            'nama_ekskul' => 'Pramuka Wajib',
            'pembina_id'  => $this->guruSmp->id,
            'is_wajib'    => true,
            'is_active'   => true,
        ]);

        $wbEk = new Spreadsheet();
        $wsEk = $wbEk->getActiveSheet();
        $wsEk->fromArray(['No', 'ID Siswa', 'NISN', 'Nama Siswa', 'Kelas', 'Predikat', 'Keterangan / Deskripsi'], null, 'A4');
        $wsEk->fromArray([1, '', '0123456789', '', 'VII A', 'sb', 'Sangat disiplin dan aktif memimpin regu.'], null, 'A5');
        $wsEk->fromArray([2, '', '', 'aisyah rahma', 'VII A', 'cukup', 'Perlu lebih rutin menghadiri latihan.'], null, 'A6');

        $tmpEk = tempnam(sys_get_temp_dir(), 'imp_ekskul_') . '.xlsx';
        (new Xlsx($wbEk))->save($tmpEk);

        $ekFile = new UploadedFile(
            $tmpEk,
            'import-ekskul.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('erapor.ekskul.import'), [
                'lembaga_id'         => $this->smp->id,
                'ekstrakurikuler_id' => $ekskul->id,
                'file'               => $ekFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        @unlink($tmpEk);

        $this->assertDatabaseHas('erapor_nilai_ekskuls', [
            'periode_id'         => $periode->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id'           => $this->siswa1->id,
            'predikat'           => 'Sangat Baik',
            'deskripsi'          => 'Sangat disiplin dan aktif memimpin regu.',
        ]);
        $this->assertDatabaseHas('erapor_nilai_ekskuls', [
            'periode_id'         => $periode->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id'           => $this->siswa2->id,
            'predikat'           => 'Cukup',
            'deskripsi'          => 'Perlu lebih rutin menghadiri latihan.',
        ]);
    }

    public function test_filter_kelas_dan_mapel_terpisah_di_halaman_input_nilai(): void
    {
        $periode = EraporPeriode::create([
            'lembaga_id'    => $this->smp->id,
            'tahun_ajaran'  => '2026/2027',
            'semester'      => 'Ganjil',
            'semester_ke'   => 1,
            'is_active'     => true,
            'is_input_open' => true,
        ]);

        $kelas7b = Classroom::create([
            'lembaga_id'    => $this->smp->id,
            'jenjang'       => 'SMP',
            'nama_kelas'    => 'VII B',
            'tingkat'       => 7,
            'wali_kelas_id' => $this->guruSmp->id,
            'fase'          => 'D',
            'kurikulum'     => 'Kurikulum Merdeka',
            'jenis_rombel'  => 'Reguler',
            'urutan'        => 2,
            'is_active'     => true,
        ]);

        $mapelIpa = MataPelajaran::create([
            'lembaga_id'     => $this->smp->id,
            'kode'           => 'IPA-7',
            'mata_pelajaran' => 'Ilmu Pengetahuan Alam',
            'nama_singkat'   => 'IPA',
        ]);

        $pb7aMtk = EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);
        EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $kelas7b->id,
            'mata_pelajaran_id' => $mapelIpa->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);
        $pb7bMtk = EraporPembelajaran::create([
            'periode_id'        => $periode->id,
            'classroom_id'      => $kelas7b->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);

        // 1. Buka halaman dengan pembelajaran VII A Matematika -> filter terpisah tampil & checkbox generate tidak muncul saat 0 TP
        $resp1 = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.nilai.index', ['pembelajaran_id' => $pb7aMtk->id]));
        $resp1->assertStatus(200);
        $resp1->assertSee('id="erFilterKelas"', false);
        $resp1->assertSee('id="erFilterMapel"', false);
        $resp1->assertSee('1. Pilih Kelas');
        $resp1->assertSee('2. Pilih Mata Pelajaran');
        $resp1->assertDontSee('Generate ulang semua deskripsi');

        // 2. Pindah ke Kelas VII B sambil membawa mata_pelajaran_id Matematika -> otomatis memilih Matematika VII B (bukan IPA)
        $resp2 = $this->actingAs($this->guruSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.nilai.index', [
                'classroom_id'      => $kelas7b->id,
                'mata_pelajaran_id' => $this->mapelMtk->id,
            ]));
        $resp2->assertStatus(200);
        $resp2->assertSee('name="pembelajaran_id" value="' . $pb7bMtk->id . '"', false);
        $resp2->assertSee('Kelas VII B');
        $resp2->assertSee('Matematika');
    }

    public function test_rombak_dan_pindah_rombel_otomatis_memindahkan_nilai_catatan_snapshot_dan_proteksi_hapus(): void
    {
        // 0. Periode arsip lama (is_active = false) -> TIDAK boleh ikut berubah saat mutasi periode aktif
        $periodeLama = EraporPeriode::create([
            'lembaga_id'    => $this->smp->id,
            'tahun_ajaran'  => '2025/2026',
            'semester'      => 'Genap',
            'semester_ke'   => 2,
            'is_active'     => false,
            'is_input_open' => false,
        ]);
        $pbLama = EraporPembelajaran::create([
            'periode_id'        => $periodeLama->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
        ]);
        $nilaiArsip = EraporNilai::create([
            'periode_id'        => $periodeLama->id,
            'pembelajaran_id'   => $pbLama->id,
            'siswa_id'          => $this->siswa1->id,
            'nilai_akhir'       => 79,
            'deskripsi_optimal' => 'Arsip semester lalu.',
        ]);

        // 1. Periode aktif saat ini + data nilai, catatan wali, & snapshot di VII A
        $periodeAktif = EraporPeriode::create([
            'lembaga_id'    => $this->smp->id,
            'tahun_ajaran'  => '2026/2027',
            'semester'      => 'Ganjil',
            'semester_ke'   => 1,
            'is_active'     => true,
            'is_input_open' => true,
        ]);
        $pb7a = EraporPembelajaran::create([
            'periode_id'        => $periodeAktif->id,
            'classroom_id'      => $this->kelas7a->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'guru_id'           => $this->guruSmp->id,
            'tampil_di_rapor'   => true,
            'urutan'            => 1,
        ]);
        $nilai1 = EraporNilai::create([
            'periode_id'                  => $periodeAktif->id,
            'pembelajaran_id'             => $pb7a->id,
            'siswa_id'                    => $this->siswa1->id,
            'nilai_akhir'                 => 91,
            'deskripsi_optimal'           => 'Sangat baik dalam operasi aljabar.',
            'deskripsi_perlu_peningkatan' => 'Perlu ketelitian soal cerita.',
            'is_deskripsi_manual'         => true,
        ]);
        $nilai2 = EraporNilai::create([
            'periode_id'        => $periodeAktif->id,
            'pembelajaran_id'   => $pb7a->id,
            'siswa_id'          => $this->siswa2->id,
            'nilai_akhir'       => 85,
            'deskripsi_optimal' => 'Baik dalam geometri dasar.',
        ]);
        $cat1 = EraporCatatanWali::create([
            'periode_id'       => $periodeAktif->id,
            'classroom_id'     => $this->kelas7a->id,
            'siswa_id'         => $this->siswa1->id,
            'sakit'            => 1,
            'izin'             => 2,
            'tanpa_keterangan' => 0,
            'catatan_wali'     => 'Pertahankan disiplin belajar.',
        ]);

        // Sinkron snapshot awal di VII A
        app(\App\Services\EraporContextService::class)->syncRombelSnapshot($periodeAktif, $this->kelas7a);

        // 2. Buat rombel baru "VII Putra" yang BELUM memiliki EraporPembelajaran sama sekali
        $kelasBaru = Classroom::create([
            'lembaga_id'    => $this->smp->id,
            'jenjang'       => 'SMP',
            'nama_kelas'    => 'VII Putra',
            'tingkat'       => 7,
            'wali_kelas_id' => $this->guruSmp->id,
            'fase'          => 'D',
            'kurikulum'     => 'Kurikulum Merdeka',
            'jenis_rombel'  => 'Reguler',
            'urutan'        => 10,
            'is_active'     => true,
        ]);

        // 3. Mutasi Siswa 1 dari VII A -> VII Putra lewat Plotting Kelas
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('plotting-kelas.mutasi'), [
                'siswa_id' => [$this->siswa1->id],
                'kelas'    => 'VII Putra',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Pembelajaran Matematika di VII Putra otomatis terbuat mewarisi guru pengampu
        $pbBaru = EraporPembelajaran::where('periode_id', $periodeAktif->id)
            ->where('classroom_id', $kelasBaru->id)
            ->where('mata_pelajaran_id', $this->mapelMtk->id)
            ->first();
        $this->assertNotNull($pbBaru);
        $this->assertSame($this->guruSmp->id, (int) $pbBaru->guru_id);

        // Nilai & deskripsi Siswa 1 ikut pindah ke VII Putra (tidak hilang!)
        $nilai1->refresh();
        $this->assertSame($pbBaru->id, (int) $nilai1->pembelajaran_id);
        $this->assertSame(91, $nilai1->nilai_akhir);
        $this->assertSame('Sangat baik dalam operasi aljabar.', $nilai1->deskripsi_optimal);

        // Catatan wali & snapshot Siswa 1 ikut pindah ke VII Putra
        $cat1->refresh();
        $this->assertSame($kelasBaru->id, (int) $cat1->classroom_id);
        $this->assertDatabaseHas('erapor_rombel_anggotas', [
            'periode_id'          => $periodeAktif->id,
            'siswa_id'            => $this->siswa1->id,
            'classroom_id'        => $kelasBaru->id,
            'nama_kelas_snapshot' => 'VII Putra',
        ]);

        // Arsip periode lama TIDAK ikut berubah
        $this->assertSame($pbLama->id, (int) $nilaiArsip->fresh()->pembelajaran_id);

        // Cetak Rapor VII Putra langsung memuat nilai 91 & catatan wali Siswa 1
        $cetakResp = $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.cetak.rapor', [
                'lembaga_id'   => $this->smp->id,
                'classroom_id' => $kelasBaru->id,
            ]));
        $cetakResp->assertStatus(200);
        $cetakResp->assertSee('BUDI SANTOSO');
        $cetakResp->assertSee('Kelas VII Putra');
        $cetakResp->assertSee('91');
        $cetakResp->assertSee('Sangat baik dalam operasi aljabar.');
        $cetakResp->assertSee('Pertahankan disiplin belajar.');

        // 4. Proteksi hapus pembelajaran & hapus ruang kelas saat Siswa 2 di-unassign (nilai 85 masih di VII A)
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('plotting-kelas.unassign'), [
                'siswa_id' => [$this->siswa2->id],
            ])
            ->assertRedirect();

        // Hapus pembelajaran VII A ditolak karena masih menyimpan nilai Siswa 2
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->delete(route('erapor.referensi.pembelajaran.destroy', $pb7a))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('erapor_pembelajarans', ['id' => $pb7a->id]);

        // Hapus ruang kelas VII A ditolak walau siswanya sudah kosong karena masih ada nilai e-Rapor
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->delete(route('plotting-kelas.destroy-kelas', $this->kelas7a))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('classrooms', ['id' => $this->kelas7a->id]);

        // 5. Setelah Siswa 2 dimutasi ke VII Putra, nilai 85 ikut pindah meski sebelumnya sempat di-unassign!
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->post(route('plotting-kelas.mutasi'), [
                'siswa_id' => [$this->siswa2->id],
                'kelas'    => 'VII Putra',
            ])
            ->assertRedirect();

        $nilai2->refresh();
        $this->assertSame($pbBaru->id, (int) $nilai2->pembelajaran_id);
        $this->assertSame(85, $nilai2->nilai_akhir);
    }

    public function test_tab_pelengkap_siswa_filter_kelas_mendukung_format_setara_dan_snapshot_rombel(): void
    {
        $siswaFormatLain = Siswa::create([
            'nama_lengkap'  => 'Siswa Format Kelas 7A',
            'jenjang'       => 'SMP',
            'kelas'         => 'Kelas 7A',
            'jenis_kelamin' => 'Laki-laki',
            'status'        => 'aktif',
        ]);

        $siswaKelasLain = Siswa::create([
            'nama_lengkap'  => 'Siswa Kelas 7B Lain',
            'jenjang'       => 'SMP',
            'kelas'         => '7B',
            'jenis_kelamin' => 'Perempuan',
            'status'        => 'aktif',
        ]);

        // Filter dengan "7A" harus tetap menemukan siswa dengan kelas "VII A" (siswa1) maupun "Kelas 7A"
        $resp = $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('erapor.referensi.index', [
                'tab'         => 'siswa',
                'lembaga_id'  => $this->smp->id,
                'kelas_siswa' => '7A',
            ]));

        $resp->assertStatus(200);
        $resp->assertSee($this->siswa1->nama_lengkap);
        $resp->assertSee($siswaFormatLain->nama_lengkap);
        $resp->assertDontSee($siswaKelasLain->nama_lengkap);
    }
}
