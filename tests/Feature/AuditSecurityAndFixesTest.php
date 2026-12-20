<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Ekstrakurikuler;
use App\Models\Jurnal;
use App\Models\Lembaga;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditSecurityAndFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $yayasan;
    protected User $adminSmp;
    protected Lembaga $lembagaYayasan;
    protected Lembaga $lembagaSmp;
    protected Lembaga $lembagaSma;
    protected Lembaga $lembagaPondok;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);

        $this->yayasan = User::where('email', 'yayasan@almuttaqin.id')->firstOrFail();
        $this->adminSmp = User::where('email', 'admin.smp@almuttaqin.id')->firstOrFail();
        $this->lembagaYayasan = Lembaga::where('kode', 'yayasan')->firstOrFail();
        $this->lembagaSmp = Lembaga::where('kode', 'smp')->firstOrFail();
        $this->lembagaSma = Lembaga::where('kode', 'sma')->firstOrFail();
        $this->lembagaPondok = Lembaga::where('kode', 'pondok')->firstOrFail();
    }

    public function test_lembaga_active_all_memoizes_and_invalidates_on_save(): void
    {
        Lembaga::clearRequestCache();
        DB::enableQueryLog();
        DB::flushQueryLog();

        $first = Lembaga::activeAll();
        $second = Lembaga::activeAll();
        $resolved = Lembaga::resolveByKode('smp');

        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame($first->count(), $second->count());
        $this->assertNotNull($resolved);
        $this->assertSame('smp', $resolved->kode);

        // Menyimpan lembaga baru otomatis menginvalidasi cache container
        Lembaga::create([
            'kode'      => 'smk',
            'nama'      => 'SMK Al Muttaqin',
            'singkatan' => 'SMK',
            'kategori'  => 'formal',
            'is_active' => true,
            'urutan'    => 9,
        ]);

        $this->assertNotNull(Lembaga::resolveByKode('smk'));
        DB::disableQueryLog();
    }

    public function test_classroom_toggle_status_route_binding_works(): void
    {
        $classroom = Classroom::create([
            'lembaga_id' => $this->lembagaSmp->id,
            'jenjang'    => 'SMP',
            'tingkat'    => 7,
            'nama_kelas' => '7Z',
            'urutan'     => 99,
            'is_active'  => true,
        ]);

        $this->actingAs($this->yayasan)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->patch(route('master.kelas.toggle-status', $classroom->id))
            ->assertRedirect();

        $this->assertFalse($classroom->fresh()->is_active);
    }

    public function test_perizinan_sambang_dan_sakit_aman_untuk_kamar_null_dan_pulihkan_status_saat_hapus(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Santri Tanpa Kamar',
            'jenjang'      => 'SMP',
            'kelas'        => '7A',
            'kamar'        => null,
            'status'       => 'aktif',
        ]);

        // 1. Buat perizinan sambang pada siswa yang kamarnya NULL
        $this->actingAs($this->yayasan)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('perizinan.sambang.store'), [
                'siswa_id'        => $siswa->id,
                'jenis_izin'      => 'pulang',
                'tanggal_mulai'   => now()->toDateString(),
                'tanggal_kembali' => now()->addDays(2)->toDateString(),
                'alasan'          => 'Keperluan keluarga',
            ])
            ->assertRedirect();

        $sambang = PerizinanSambang::where('siswa_id', $siswa->id)->firstOrFail();
        $this->assertSame('-', $sambang->kamar);
        $this->assertSame('pulang', $siswa->fresh()->status);

        // Hapus sambang -> status siswa harus kembali ke 'aktif'
        $this->actingAs($this->yayasan)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->delete(route('perizinan.sambang.destroy', $sambang->id))
            ->assertRedirect();

        $this->assertSame('aktif', $siswa->fresh()->status);

        // 2. Buat perizinan sakit pada siswa yang kamarnya NULL
        $this->actingAs($this->yayasan)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('perizinan.sakit.store'), [
                'siswa_id'      => $siswa->id,
                'tanggal_sakit' => now()->toDateString(),
                'sakit'         => 'Demam ringan',
            ])
            ->assertRedirect();

        $sakit = PerizinanSakit::where('siswa_id', $siswa->id)->firstOrFail();
        $this->assertSame('-', $sakit->kamar);
        $this->assertSame('sakit', $siswa->fresh()->status);

        // Hapus sakit -> status siswa harus kembali ke 'aktif'
        $this->actingAs($this->yayasan)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->delete(route('perizinan.sakit.destroy', $sakit->id))
            ->assertRedirect();

        $this->assertSame('aktif', $siswa->fresh()->status);
    }

    public function test_kiosk_presensi_dibatasi_hak_akses_dan_tidak_bisa_dibuka_guru_biasa(): void
    {
        $guruBiasa = User::create([
            'name'               => 'Guru Biasa Test',
            'email'              => 'guru.biasa.audit@almuttaqin.id',
            'password'           => Hash::make('password123'),
            'role'               => 'guru',
            'primary_lembaga_id' => $this->lembagaSmp->id,
            'is_approved'        => true,
            'is_active'          => true,
        ]);
        $guruBiasa->lembagas()->attach($this->lembagaSmp->id);

        // Web request dialihkan ke beranda dengan error akses ditolak; JSON request ditolak 403
        $this->actingAs($guruBiasa)
            ->get(route('presensi.kiosk'))
            ->assertRedirect(route('beranda'));

        $this->actingAs($guruBiasa)
            ->getJson(route('presensi.kiosk-data'))
            ->assertStatus(403);

        $this->actingAs($this->yayasan)
            ->get(route('presensi.kiosk'))
            ->assertOk();
    }

    public function test_register_menolak_lembaga_yayasan(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('value="' . $this->lembagaYayasan->id . '"', false);

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('register.post'), [
                'name'                  => 'Calon Pengambil Alih',
                'password'              => 'password123',
                'password_confirmation' => 'password123',
                'lembagas'              => [$this->lembagaYayasan->id],
            ])
            ->assertSessionHasErrors('lembagas.0');

        $this->assertDatabaseMissing('users', ['name' => 'Calon Pengambil Alih']);
    }

    public function test_permission_template_cud_hanya_untuk_yayasan(): void
    {
        // Bahkan jika admin lembaga diberi izin pengguna.create, CUD template akses tetap khusus Yayasan (403)
        \App\Models\UserPermission::updateOrCreate(
            ['user_id' => $this->adminSmp->id, 'menu_code' => 'pengguna'],
            ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => true]
        );
        $this->adminSmp->refresh();

        $this->actingAs($this->adminSmp)
            ->get(route('template-akses.create'))
            ->assertStatus(403);

        $this->actingAs($this->adminSmp)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('template-akses.store'), [
                'nama' => 'Template Ilegal',
            ])
            ->assertStatus(403);
    }

    public function test_admin_smp_tidak_bisa_bypass_hapus_jurnal_sma_via_room_pondok(): void
    {
        $this->adminSmp->lembagas()->syncWithoutDetaching([$this->lembagaPondok->id]);

        $jurnalSma = Jurnal::create([
            'lembaga_id'      => $this->lembagaSma->id,
            'guru_id'         => $this->yayasan->id,
            'nama_guru'       => $this->yayasan->name,
            'kelas'           => '10A',
            'semester'        => 'Semester Ganjil',
            'tahun_pelajaran' => '2026/2027',
            'hari'            => 'Senin',
            'tanggal'         => now()->toDateString(),
            'mata_pelajaran'  => 'Fisika',
            'jam_ke'          => 'Jam 1 - 2',
            'materi'          => 'Kinematika',
            'total_siswa'     => 1,
            'total_hadir'     => 1,
        ]);

        // Meski berpindah ke ruang pondok, Admin SMP tetap tidak boleh menghapus jurnal milik SMA
        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'pondok'])
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->delete(route('sekolah.jurnal.destroy', $jurnalSma->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('jurnals', ['id' => $jurnalSma->id]);
    }

    public function test_erapor_ekskul_save_menolak_ekskul_lintas_lembaga(): void
    {
        $ekskulSma = Ekstrakurikuler::create([
            'lembaga_id'  => $this->lembagaSma->id,
            'jenjang'     => 'SMA',
            'nama_ekskul' => 'KIR SMA',
            'is_active'   => true,
        ]);

        $this->actingAs($this->adminSmp)
            ->withSession(['active_lembaga' => 'smp'])
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('erapor.ekskul.save'), [
                'lembaga_id'         => $this->lembagaSmp->id,
                'ekstrakurikuler_id' => $ekskulSma->id,
                'rows'               => [
                    1 => ['predikat' => 'B', 'keterangan' => 'Aktif mengikuti kegiatan.'],
                ],
            ])
            ->assertStatus(404);
    }
}
