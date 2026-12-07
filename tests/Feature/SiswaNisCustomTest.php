<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SiswaNisCustomTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LembagaAndUserSeeder::class);
        $this->admin = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();
    }

    public function test_halaman_siswa_memisahkan_kolom_nis_custom_dan_no_pendaftaran(): void
    {
        $pendaftaran = Pendaftaran::create([
            'jenjang'            => 'Reguler',
            'no_induk'           => 'PSB-2026-0273',
            'nama_lengkap'       => 'IKMAL NUR IHSAN',
            'status_pendaftaran' => 'Diterima',
        ]);

        $siswa = Siswa::create([
            'nama_lengkap'   => 'IKMAL NUR IHSAN',
            'jenjang'        => 'Reguler',
            'kamar'          => 'Kamar Reguler Putra',
            'status'         => 'aktif',
            'pendaftaran_id' => $pendaftaran->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('siswa'));
        $response->assertOk();
        $response->assertSee('<th>NIS</th>', false);
        $response->assertSee('No. Pendaftaran', false);
        $response->assertDontSee('No. Induk</th>', false);

        // Sebelum NIS custom diisi: accessor nis bernilai null, sedangkan no_pendaftaran tetap PSB-2026-0273
        $this->assertNull($siswa->fresh()->nis);
        $this->assertSame('PSB-2026-0273', $siswa->fresh()->no_pendaftaran);
        $this->assertSame('PSB-2026-0273', $siswa->fresh()->no_induk_tampil);

        // Pastikan pembaruan NIS & RFID memakai update DOM langsung tanpa location.reload()
        $response->assertDontSee('location.reload()', false);
        $response->assertSee('refreshFiTableRow', false);
        $response->assertSee('showAppToast', false);

        // Pastikan flash session diteruskan lewat data-flash-success di <body> untuk mesin live update universal
        $this->actingAs($this->admin)
            ->withSession(['success' => 'Data tersimpan secara live'])
            ->get(route('siswa'))
            ->assertOk()
            ->assertSee('data-flash-success="Data tersimpan secara live"', false);
    }

    public function test_input_mobile_ios_tidak_auto_zoom_karena_font_size_minimal_16px(): void
    {
        $css = file_get_contents(public_path('css/style.css'));

        // Aturan khusus iOS Safari memaksa font-size input >= 16px agar layar tidak auto-zoom saat mengetik
        $this->assertStringContainsString('@supports (-webkit-touch-callout: none)', $css);
        $this->assertMatchesRegularExpression('/\.swal2-input[\s\S]{0,400}font-size:\s*16px\s*!important/', $css);

        // Viewport tetap mengizinkan pinch-zoom manual (aksesibilitas): tidak boleh ada maximum-scale / user-scalable=no
        $this->actingAs($this->admin)->get(route('siswa'))
            ->assertOk()
            ->assertDontSee('maximum-scale', false)
            ->assertDontSee('user-scalable=no', false);

        // Input NIS pada popup memakai font-size 16px dan menonaktifkan saran Kata Sandi / autofill iOS
        $blade = file_get_contents(resource_path('views/siswa.blade.php'));
        $this->assertStringContainsString('id="swal_nis_input"', $blade);
        $this->assertStringContainsString('font-size:16px', $blade);
        $this->assertStringContainsString('autocomplete="off"', $blade);
    }

    public function test_update_nis_custom_dari_halaman_siswa_tidak_menghapus_no_pendaftaran(): void
    {
        $pendaftaran = Pendaftaran::create([
            'jenjang'            => 'SMP',
            'no_induk'           => 'PSB-2026-0243',
            'nama_lengkap'       => "MAR'ATINA",
            'status_pendaftaran' => 'Diterima',
        ]);

        $siswa = Siswa::create([
            'nama_lengkap'   => "MAR'ATINA",
            'jenjang'        => 'SMP',
            'kamar'          => 'Kamar Reguler Putri',
            'status'         => 'pulang',
            'pendaftaran_id' => $pendaftaran->id,
        ]);

        // 1. Simpan NIS custom via endpoint AJAX/JSON
        $res = $this->actingAs($this->admin)->postJson(route('siswa.updateNis', $siswa->id), [
            'nis' => '2026.SMP.043',
        ]);

        $res->assertOk()
            ->assertJson([
                'success'        => true,
                'nis'            => '2026.SMP.043',
                'no_pendaftaran' => 'PSB-2026-0243',
            ]);

        $siswa->refresh();
        $pendaftaran->refresh();

        $this->assertSame('2026.SMP.043', $siswa->nis);
        $this->assertSame('2026.SMP.043', $pendaftaran->nis);
        // Nomor pendaftaran asli TIDAK berubah / terhapus!
        $this->assertSame('PSB-2026-0243', $pendaftaran->no_induk);
        $this->assertSame('PSB-2026-0243', $siswa->no_pendaftaran);
        // Untuk tampilan e-Rapor, no_induk_tampil memprioritaskan NIS custom
        $this->assertSame('2026.SMP.043', $siswa->no_induk_tampil);

        // 2. Pencarian di halaman Siswa mendukung NIS custom maupun No. Pendaftaran
        $this->actingAs($this->admin)->get(route('siswa', ['search' => '2026.SMP.043']))
            ->assertOk()
            ->assertSee("MAR'ATINA")
            ->assertSee('2026.SMP.043');

        $this->actingAs($this->admin)->get(route('siswa', ['search' => 'PSB-2026-0243']))
            ->assertOk()
            ->assertSee("MAR'ATINA");

        // 3. Mengosongkan NIS tidak menghapus nomor pendaftaran
        $this->actingAs($this->admin)->postJson(route('siswa.updateNis', $siswa->id), [
            'nis' => '',
        ])->assertOk()->assertJson([
            'success'        => true,
            'nis'            => null,
            'no_pendaftaran' => 'PSB-2026-0243',
        ]);

        $this->assertNull($siswa->fresh()->nis);
        $this->assertNull($pendaftaran->fresh()->nis);
        $this->assertSame('PSB-2026-0243', $pendaftaran->fresh()->no_induk);
    }

    public function test_edit_formulir_pendaftaran_menyimpan_nis_custom_dan_menjaga_no_pendaftaran(): void
    {
        $pendaftaran = Pendaftaran::create([
            'jenjang'            => 'Reguler',
            'no_induk'           => 'PSB-2026-0247',
            'nama_lengkap'       => 'DWI RAHMAWATI',
            'status_pendaftaran' => 'Diterima',
        ]);

        $siswa = Siswa::create([
            'nama_lengkap'   => 'DWI RAHMAWATI',
            'jenjang'        => 'Reguler',
            'kamar'          => 'Kamar Reguler Putri',
            'status'         => 'aktif',
            'pendaftaran_id' => $pendaftaran->id,
        ]);

        $this->actingAs($this->admin)->put(route('pendaftaran.update', $pendaftaran->id), [
            'from'         => 'siswa',
            'jenjang'      => 'Reguler',
            'nama_lengkap' => 'DWI RAHMAWATI',
            'nis'          => 'NIS-REG-247',
            'no_induk'     => '', // Bahkan jika no_induk dikosongkan, nomor pendaftaran lama tidak boleh terhapus
        ])->assertRedirect(route('siswa'));

        $pendaftaran->refresh();
        $siswa->refresh();

        $this->assertSame('NIS-REG-247', $pendaftaran->nis);
        $this->assertSame('NIS-REG-247', $siswa->nis);
        $this->assertSame('PSB-2026-0247', $pendaftaran->no_induk);

        // Halaman detail pendaftaran menampilkan keduanya secara terpisah
        $this->actingAs($this->admin)->get(route('pendaftaran.show', $pendaftaran->id))
            ->assertOk()
            ->assertSee('No. Pendaftaran')
            ->assertSee('PSB-2026-0247')
            ->assertSee('NIS-REG-247');
    }

    public function test_import_excel_mengisi_nis_custom_tanpa_menimpa_no_pendaftaran(): void
    {
        $pendaftaran = Pendaftaran::create([
            'jenjang'            => 'SMP',
            'no_induk'           => 'PSB-2026-0301',
            'nik'                => '3519011205090301',
            'nama_lengkap'       => 'AHMAD SANTRI',
            'status_pendaftaran' => 'Diterima',
        ]);

        $siswa = Siswa::create([
            'nama_lengkap'   => 'AHMAD SANTRI',
            'jenjang'        => 'SMP',
            'kamar'          => 'Abu Bakar',
            'status'         => 'aktif',
            'pendaftaran_id' => $pendaftaran->id,
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nama_lengkap', 'nik', 'nis'],
            ['AHMAD SANTRI', '3519011205090301', '20260301'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'nis_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        try {
            $upload = new UploadedFile($tmpFile, 'nis_import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $this->actingAs($this->admin)->post(route('master.import-siswa.store'), [
                'file_siswa'  => $upload,
                'import_mode' => 'update_only',
            ])->assertRedirect();

            $siswa->refresh();
            $pendaftaran->refresh();

            $this->assertSame('20260301', $siswa->nis);
            $this->assertSame('20260301', $pendaftaran->nis);
            $this->assertSame('PSB-2026-0301', $pendaftaran->no_induk);
        } finally {
            @unlink($tmpFile);
        }
    }
}
