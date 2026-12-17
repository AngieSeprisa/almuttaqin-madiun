<?php

namespace Tests\Feature;

use App\Models\EraporTujuanPembelajaran;
use App\Models\Lembaga;
use App\Models\MataPelajaran;
use App\Models\Pelanggaran;
use App\Models\PerizinanSakit;
use App\Models\PondokMateri;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\UjianSoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GlobalTextNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_otomatis_menyeragamkan_nama_title_case_dan_deskripsi_sentence_case_saat_disimpan(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap'  => 'RASZA FITRI ARUM',
            'jenjang'       => 'Reguler',
            'kamar'         => 'kamar reguler putri',
            'wali_nama'     => 'budi santoso, s.pd',
            'wali_alamat'   => 'JL. NOGOSOSRO NO. 26 KOTA MADIUN',
            'jenis_kelamin' => 'Perempuan',
            'nis'           => 'nis-001',
            'rfid_uid'      => 'ab12cd34',
            'status'        => 'aktif',
        ]);

        $this->assertSame('Rasza Fitri Arum', $siswa->nama_lengkap);
        $this->assertSame('Kamar Reguler Putri', $siswa->kamar);
        $this->assertSame('Budi Santoso, S.Pd', $siswa->wali_nama);
        $this->assertSame('Jl. Nogososro No. 26 Kota Madiun', $siswa->wali_alamat);
        // Kolom kode/identitas tidak disentuh
        $this->assertSame('nis-001', $siswa->nis);
        $this->assertSame('ab12cd34', $siswa->rfid_uid);

        $guru = User::factory()->create([
            'name'     => 'adi kara prabowo',
            'email'    => 'Adi.Kara@Example.COM',
            'jabatan'  => 'GURU MAPEL IPA',
            'role'     => 'guru',
            'is_active'=> true,
        ]);

        $this->assertSame('Adi Kara Prabowo', $guru->name);
        $this->assertSame('Guru Mapel IPA', $guru->jabatan);
        $this->assertSame('Adi.Kara@Example.COM', $guru->email);

        $materi = PondokMateri::create([
            'kode_materi'    => 'HAD-99',
            'nama_materi'    => "kitabu da'wat",
            'kategori'       => PondokMateri::KATEGORI_AL_HADIST,
            'jumlah_halaman' => 65,
            'keterangan'     => 'KITAB KUMPULAN DOA HARIAN SANTRI. WAJIB DIHAJIKAN.',
            'is_active'      => true,
        ]);

        $this->assertSame("Kitabu Da'wat", $materi->nama_materi);
        $this->assertSame('HAD-99', $materi->kode_materi);
        $this->assertSame('Kitab kumpulan doa harian santri. Wajib dihajikan.', $materi->keterangan);

        $pelanggaran = Pelanggaran::create([
            'siswa_id'    => $siswa->id,
            'nama_siswa'  => 'RASZA FITRI ARUM',
            'kelas'       => '7A',
            'pelanggaran' => 'TERLAMBAT MENGIKUTI SHOLAT SUBUH BERJAMAAH DI MASJID.',
            'created_by'  => $guru->id,
        ]);

        $this->assertSame('Rasza Fitri Arum', $pelanggaran->nama_siswa);
        $this->assertSame('Terlambat mengikuti sholat subuh berjamaah di masjid.', $pelanggaran->pelanggaran);

        $izinSakit = PerizinanSakit::create([
            'siswa_id'      => $siswa->id,
            'nama'          => 'rasza fitri arum',
            'kamar'         => 'KAMAR REGULER PUTRI',
            'tanggal_sakit' => now()->toDateString(),
            'sakit'         => 'demam tinggi sejak semalam',
            'keterangan'    => 'SUDAH DIBERI OBAT OLEH UKS. PERLU ISTIRAHAT.',
            'status'        => 'sakit',
        ]);

        $this->assertSame('Rasza Fitri Arum', $izinSakit->nama);
        $this->assertSame('Kamar Reguler Putri', $izinSakit->kamar);
        $this->assertSame('Demam tinggi sejak semalam', $izinSakit->sakit);
        $this->assertSame('Sudah diberi obat oleh UKS. Perlu istirahat.', $izinSakit->keterangan);
    }

    public function test_soal_ujian_tidak_diubah_agar_rumus_sains_tetap_akurat_dan_tp_erapor_terformat(): void
    {
        $lembaga = Lembaga::create([
            'kode' => 'smp', 'nama' => 'SMP Al Muttaqin', 'singkatan' => 'SMP',
            'kategori' => 'formal', 'jenjang_key' => 'SMP', 'urutan' => 1, 'is_active' => true,
        ]);
        $mapel = MataPelajaran::create([
            'lembaga_id' => $lembaga->id, 'kode' => 'IPA-7', 'mata_pelajaran' => 'ilmu pengetahuan alam',
        ]);
        $this->assertSame('Ilmu Pengetahuan Alam', $mapel->mata_pelajaran);

        $tp = EraporTujuanPembelajaran::create([
            'lembaga_id'        => $lembaga->id,
            'mata_pelajaran_id' => $mapel->id,
            'tingkat'           => 7,
            'fase'              => 'D',
            'semester'          => 'Ganjil',
            'deskripsi'         => 'MEMAHAMI KONSEP DASAR IPA DAN ZAT KIMIA.',
            'is_active'         => true,
        ]);
        $this->assertSame('memahami konsep dasar IPA dan zat kimia', $tp->deskripsi);

        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $ujian = Ujian::create([
            'lembaga_id'   => $lembaga->id,
            'kode_ujian'   => 'UJN-001',
            'nama_ujian'   => 'PENILAIAN AKHIR SEMESTER GANJIL',
            'mapel_id'     => $mapel->id,
            'guru_id'      => $guru->id,
            'jumlah_soal'  => 1,
            'tanggal_ujian'=> now()->toDateString(),
            'status'       => 'draft',
        ]);
        $this->assertSame('Penilaian Akhir Semester Ganjil', $ujian->nama_ujian);

        $soal = UjianSoal::create([
            'ujian_id'      => $ujian->id,
            'tipe_soal'     => 'pg',
            'nomor_soal'    => 1,
            'pertanyaan'    => 'Rumus kimia air adalah H2O dan karbon dioksida adalah CO2 dengan pH netral.',
            'opsi_a'        => 'H2O dan NaCl',
            'opsi_b'        => 'CO2 dan O2',
            'kunci_jawaban' => 'A',
        ]);
        // Soal dan opsi TIDAK disentuh
        $this->assertSame('Rumus kimia air adalah H2O dan karbon dioksida adalah CO2 dengan pH netral.', $soal->pertanyaan);
        $this->assertSame('H2O dan NaCl', $soal->opsi_a);
    }

    public function test_perintah_artisan_normalize_text_merapikan_data_lama_di_database(): void
    {
        // Masukkan data kotor langsung lewat DB::table (melewati event Eloquent, mensimulasikan data lama di server)
        $siswaId = DB::table('siswas')->insertGetId([
            'nama_lengkap' => 'MILA KUSNUL KOTIMAH',
            'jenjang'      => 'Reguler',
            'kamar'        => 'kamar reguler putri',
            'status'       => 'aktif',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $materiId = DB::table('pondok_materis')->insertGetId([
            'kode_materi'    => 'HAD-OLD',
            'nama_materi'    => 'hidayatul mustafid',
            'kategori'       => 'al_hadist',
            'jumlah_halaman' => 94,
            'keterangan'     => 'materi ilmu tajwid dasar. wajib dipelajari santri baru.',
            'is_active'      => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // Dry run tidak mengubah DB
        $this->artisan('app:normalize-text', ['--dry-run' => true])->assertExitCode(0);
        $this->assertSame('MILA KUSNUL KOTIMAH', DB::table('siswas')->where('id', $siswaId)->value('nama_lengkap'));

        // Eksekusi penuh merapikan seluruh data lama
        $this->artisan('app:normalize-text')->assertExitCode(0);

        $this->assertSame('Mila Kusnul Kotimah', DB::table('siswas')->where('id', $siswaId)->value('nama_lengkap'));
        $this->assertSame('Kamar Reguler Putri', DB::table('siswas')->where('id', $siswaId)->value('kamar'));
        $this->assertSame('Hidayatul Mustafid', DB::table('pondok_materis')->where('id', $materiId)->value('nama_materi'));
        $this->assertSame(
            'Materi ilmu tajwid dasar. Wajib dipelajari santri baru.',
            DB::table('pondok_materis')->where('id', $materiId)->value('keterangan')
        );
    }
}
