<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaCetakIdentitasTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);
        $this->admin = User::where('email', 'yayasan@almuttaqin.id')->first();
    }

    private function buatSantri(array $pendaftaranOverride = []): Siswa
    {
        $pendaftaran = Pendaftaran::create(array_merge([
            'nama_lengkap'   => 'Achmad Faisal Yusup',
            'jenjang'        => 'Reguler',
            'no_induk'       => 'PSB-2026-0099',
            'nik'            => '3519010101080099',
            'tempat_lahir'   => 'Madiun',
            'tanggal_lahir'  => '2008-01-01',
            'jenis_kelamin'  => 'Laki-laki',
            'alamat_jalan'   => 'Babadan',
            'rt_rw'          => '010/004',
            'desa_kelurahan' => 'Tawangrejo',
            'kecamatan'      => 'Gemarang',
            'kab_kota'       => 'Kabupaten Madiun',
            'provinsi'       => 'Jawa Timur',
            'kelompok'       => 'Manding',
            'daerah'         => 'Madiun',
            'ayah_nama'      => 'Ayah',
            'ibu_nama'       => 'Ibu',
            'pj_biaya_hp'    => '08123456789',
            'status_pendaftaran' => 'Diterima',
        ], $pendaftaranOverride));

        return Siswa::create([
            'nama_lengkap'   => 'Achmad Faisal Yusup',
            'jenjang'        => 'Reguler',
            'kamar'          => 'Kamar Putra 1',
            'status'         => 'aktif',
            'pendaftaran_id' => $pendaftaran->id,
        ]);
    }

    public function test_cetak_identitas_menampilkan_stiker_sesuai_contoh_dengan_data_santri_dan_lembaga_pondok(): void
    {
        $pondok = Lembaga::where('kode', 'pondok')->firstOrFail();
        $pondok->update([
            'alamat'  => 'Jl. Contoh Pondok No. 1, Madiun',
            'telepon' => '0351123456',
        ]);

        $siswa = $this->buatSantri();

        $response = $this->actingAs($this->admin)->get(route('siswa.cetak-identitas', $siswa->id));

        $response->assertStatus(200);
        $response->assertSee('Stiker Identitas Santri');

        // Header: logo dalam banner perisai Baby Blue (#8FD9FB), nama lembaga, alamat & telepon sesuai lembaga Pondok
        $response->assertSee('--accent: #8FD9FB;', false);
        $response->assertSee('class="st-logo-banner"', false);
        $response->assertSee('PONDOK PESANTREN');
        $response->assertSee('AL MUTTAQIN');
        $response->assertSee('JL. CONTOH PONDOK NO. 1, MADIUN');
        $response->assertSee('TELP : 0351123456');
        $response->assertSee('images/logo-pondok.png');

        // Isi identitas (NAMA, ALAMAT, KELOMPOK, DAERAH) + badge kepemilikan
        $response->assertSee('Achmad Faisal Yusup');
        $response->assertSee('Babadan, RT 10/RW 4, Tawangrejo, Gemarang, Kabupaten Madiun, Jawa Timur');
        $response->assertSee('Manding');
        $response->assertSee('Madiun');
        $response->assertSee('Identitas');
        $response->assertSee('Kepemilikan');

        // Default 10 stiker dalam 1 halaman A4 (2 kolom x 5 baris)
        $this->assertSame(10, substr_count($response->getContent(), 'class="sticker"'));
        $this->assertSame(1, substr_count($response->getContent(), '<section class="sheet">'));
    }

    public function test_jumlah_stiker_dapat_diatur_dan_dibatasi(): void
    {
        $siswa = $this->buatSantri();

        $tiga = $this->actingAs($this->admin)->get(route('siswa.cetak-identitas', [$siswa->id, 'jumlah' => 3]));
        $tiga->assertStatus(200);
        $this->assertSame(3, substr_count($tiga->getContent(), 'class="sticker"'));

        $banyak = $this->actingAs($this->admin)->get(route('siswa.cetak-identitas', [$siswa->id, 'jumlah' => 999]));
        $banyak->assertStatus(200);
        $this->assertSame(40, substr_count($banyak->getContent(), 'class="sticker"'));
        $this->assertSame(4, substr_count($banyak->getContent(), '<section class="sheet">'));
    }

    public function test_data_pendaftaran_kosong_ditampilkan_strip_tanpa_error(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Santri Tanpa Formulir',
            'jenjang'      => 'Reguler',
            'kamar'        => 'Kamar Putra 2',
            'status'       => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('siswa.cetak-identitas', $siswa->id));

        $response->assertStatus(200);
        $response->assertSee('Santri Tanpa Formulir');
        $this->assertDatabaseCount('pendaftarans', 0);
    }

    public function test_aksi_cetak_identitas_hanya_muncul_di_ruang_pondok_dan_ditolak_di_lembaga_formal(): void
    {
        $siswa = $this->buatSantri();

        // Ruang Pondok / Yayasan: aksi tersedia di daftar siswa (desktop & mobile)
        $list = $this->actingAs($this->admin)
            ->withSession(['active_lembaga' => 'pondok'])
            ->get(route('siswa'));
        $list->assertStatus(200);
        $list->assertSee('data-identitas-url="' . route('siswa.cetak-identitas', $siswa->id) . '"', false);
        $list->assertSee('id="sheetActionIdentitas"', false);
        $list->assertSee('Cetak Identitas');

        // Ruang lembaga formal (SMP): aksi tidak ditampilkan & endpoint ditolak
        $listSmp = $this->actingAs($this->admin)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('siswa'));
        $listSmp->assertStatus(200);
        $listSmp->assertDontSee('data-identitas-url="', false);
        $listSmp->assertDontSee('id="sheetActionIdentitas"', false);
        $listSmp->assertDontSee('cetak-identitas', false);

        $this->actingAs($this->admin)
            ->withSession(['active_lembaga' => 'smp'])
            ->get(route('siswa.cetak-identitas', $siswa->id))
            ->assertStatus(403);
    }

    public function test_alamat_stiker_memformat_rt_rw_dan_mengabaikan_bagian_kosong(): void
    {
        $p = new Pendaftaran([
            'alamat_jalan'   => 'Jl. Merak',
            'rt_rw'          => '001/002',
            'desa_kelurahan' => '-',
            'kecamatan'      => 'Taman',
            'kab_kota'       => '',
            'provinsi'       => 'Jawa Timur',
        ]);

        $this->assertSame('Jl. Merak, RT 1/RW 2, Taman, Jawa Timur', $p->alamat_stiker);

        $kosong = new Pendaftaran();
        $this->assertSame('', $kosong->alamat_stiker);
    }
}
