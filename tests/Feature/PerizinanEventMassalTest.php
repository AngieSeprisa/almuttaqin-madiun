<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\MasterDevice;
use App\Models\PerizinanSambang;
use App\Models\PerizinanSambangEvent;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PerizinanEventMassalTest extends TestCase
{
    use RefreshDatabase;

    protected Lembaga $yayasan;
    protected Lembaga $pondok;
    protected Lembaga $smp;
    protected Lembaga $sma;
    protected Lembaga $sdit;

    protected User $yayasanUser;
    protected User $pengurusPondok;
    protected User $pengurusRusun;

    protected Siswa $santriPondok1;
    protected Siswa $santriPondok2;
    protected Siswa $santriRusun;
    protected Siswa $siswaSdit;

    protected MasterDevice $devicePondok;
    protected MasterDevice $deviceRusun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->yayasan = Lembaga::create([
            'kode' => 'yayasan', 'nama' => 'Yayasan Pondok Pesantren Muttaqin', 'singkatan' => 'Yayasan',
            'kategori' => 'yayasan', 'is_active' => true, 'urutan' => 1,
        ]);
        $this->pondok = Lembaga::create([
            'kode' => 'pondok', 'nama' => 'Pondok Pesantren Al Muttaqin', 'singkatan' => 'Pondok',
            'kategori' => 'pesantren', 'is_active' => true, 'urutan' => 2,
        ]);
        $this->smp = Lembaga::create([
            'kode' => 'smp', 'nama' => 'SMP Al Muttaqin', 'singkatan' => 'SMP',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 3,
        ]);
        $this->sma = Lembaga::create([
            'kode' => 'sma', 'nama' => 'SMA Al Muttaqin', 'singkatan' => 'SMA',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 4,
        ]);
        $this->sdit = Lembaga::create([
            'kode' => 'sdit', 'nama' => 'SD IT Al Muttaqin', 'singkatan' => 'SD IT',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 5,
        ]);

        $pwd = Hash::make('password');

        $this->yayasanUser = User::create([
            'name' => 'Ketua Yayasan', 'email' => 'yayasan.event@test.local', 'password' => $pwd,
            'role' => 'yayasan', 'primary_lembaga_id' => $this->yayasan->id, 'is_active' => true,
        ]);
        $this->yayasanUser->lembagas()->sync([$this->yayasan->id, $this->pondok->id, $this->smp->id, $this->sma->id, $this->sdit->id]);

        $this->pengurusPondok = User::create([
            'name' => 'Pengurus Pondok', 'email' => 'pondok.event@test.local', 'password' => $pwd,
            'role' => 'admin_lembaga', 'primary_lembaga_id' => $this->pondok->id,
            'lokasi_pondok' => 'pondok', 'is_active' => true,
        ]);
        $this->pengurusPondok->lembagas()->sync([$this->pondok->id]);
        $this->grantPerizinanPermission($this->pengurusPondok);

        $this->pengurusRusun = User::create([
            'name' => 'Pengurus Rusun', 'email' => 'rusun.event@test.local', 'password' => $pwd,
            'role' => 'admin_lembaga', 'primary_lembaga_id' => $this->pondok->id,
            'lokasi_pondok' => 'rusun', 'is_active' => true,
        ]);
        $this->pengurusRusun->lembagas()->sync([$this->pondok->id]);
        $this->grantPerizinanPermission($this->pengurusRusun);

        // Santri Pondok 1 punya UID desimal 2817570769 (= HEX A7F0B7D1, Wiegand ;42992,47057)
        $this->santriPondok1 = Siswa::create([
            'nama_lengkap' => 'Ahmad Fauzan',
            'jenjang'      => 'SMP',
            'kelas'        => '8A',
            'kamar'        => 'Abu Bakar',
            'status'       => 'aktif',
            'rfid_uid'     => '2817570769',
        ]);

        $this->santriPondok2 = Siswa::create([
            'nama_lengkap' => 'Budi Santoso',
            'jenjang'      => 'Reguler',
            'kelas'        => 'Reguler',
            'kamar'        => 'Umar',
            'status'       => 'aktif',
            'rfid_uid'     => '1234567890',
        ]);

        $this->santriRusun = Siswa::create([
            'nama_lengkap' => 'Candra Wijaya',
            'jenjang'      => 'SMA',
            'kelas'        => '11A',
            'kamar'        => 'Rusun Putra 1',
            'status'       => 'aktif',
            'rfid_uid'     => '9876543210',
        ]);

        $this->siswaSdit = Siswa::create([
            'nama_lengkap' => 'Dina Aulia',
            'jenjang'      => 'SD IT',
            'kelas'        => '4A',
            'kamar'        => null,
            'status'       => 'aktif',
            'rfid_uid'     => '5555666677',
        ]);

        $this->devicePondok = MasterDevice::create([
            'device_id'     => 'gerbang_pondok',
            'nama_lokasi'   => 'Gerbang Utama Pondok',
            'kategori_area' => 'pondok',
            'lokasi_pondok' => 'pondok',
            'status_aktif'  => true,
        ]);

        $this->deviceRusun = MasterDevice::create([
            'device_id'     => 'lobby_rusun',
            'nama_lokasi'   => 'Lobby Rusun Santri',
            'kategori_area' => 'pondok',
            'lokasi_pondok' => 'rusun',
            'status_aktif'  => true,
        ]);
    }

    protected function grantPerizinanPermission(User $user): void
    {
        UserPermission::create([
            'user_id'    => $user->id,
            'menu_code'  => 'perizinan_sambang',
            'can_view'   => true,
            'can_create' => true,
            'can_edit'   => true,
            'can_delete' => true,
        ]);
    }

    public function test_event_crud_normalization_and_sambang_button_integration(): void
    {
        $res = $this->actingAs($this->yayasanUser)
            ->post(route('perizinan.sambang.event.store'), [
                'nama_event'      => 'pulang serentak libur semester ganjil',
                'keterangan'      => 'PULANG SERENTAK LIBUR SEMESTER GANJIL 19 DESEMBER 2026',
                'tanggal_mulai'   => '2026-12-19',
                'tanggal_kembali' => '2026-12-28',
                'mode_tap'        => 'pulang',
                'lokasi_pondok'   => 'semua',
                'is_active'       => '1',
                'device_ids'      => ['gerbang_pondok', 'lobby_rusun'],
            ]);

        $res->assertRedirect(route('perizinan.sambang.event.index'));

        $event = PerizinanSambangEvent::firstOrFail();
        $this->assertSame('Pulang Serentak Libur Semester Ganjil', $event->nama_event);
        $this->assertSame('Pulang serentak libur semester ganjil 19 desember 2026', $event->keterangan);
        $this->assertSame(['gerbang_pondok', 'lobby_rusun'], $event->device_ids);
        $this->assertTrue($event->is_active);

        // Tombol Event Massal + lencana 1 Aktif tampil pada halaman Perizinan Sambang
        $sambangPage = $this->actingAs($this->yayasanUser)
            ->get(route('perizinan.sambang'));

        $sambangPage->assertOk();
        $sambangPage->assertSee('Event Massal');
        $sambangPage->assertSee('1 Aktif');
        $sambangPage->assertSee($event->nama_event);
    }

    public function test_web_kiosk_tap_pulang_multi_uid_duplicate_protection_and_tap_kembali(): void
    {
        $event = PerizinanSambangEvent::create([
            'nama_event'      => 'Pulang Serentak 19 Desember',
            'keterangan'      => 'Pulang serentak libur akhir semester',
            'lokasi_pondok'   => 'semua',
            'tanggal_mulai'   => '2026-12-19',
            'tanggal_kembali' => '2026-12-28',
            'mode_tap'        => 'pulang',
            'is_active'       => true,
            'device_ids'      => ['gerbang_pondok'],
            'created_by'      => $this->yayasanUser->id,
        ]);

        // 1. Tap menggunakan format Wiegand split (;42992,47057 -> 2817570769 = santriPondok1)
        $tap1 = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => ';42992,47057',
            ]);

        $tap1->assertOk()
            ->assertJson([
                'ok'        => true,
                'status'    => 'ok',
                'action'    => 'pulang',
                'duplicate' => false,
            ]);

        $this->santriPondok1->refresh();
        $this->assertSame('pulang', $this->santriPondok1->status);

        $record = PerizinanSambang::where('event_id', $event->id)
            ->where('siswa_id', $this->santriPondok1->id)
            ->firstOrFail();

        $this->assertSame('sambang', $record->status);
        $this->assertSame('Pulang serentak libur akhir semester', $record->keterangan);
        $this->assertSame('web_kiosk', $record->tap_source);
        $this->assertNotNull($record->tap_pulang_at);

        // 2. Tap ulang menggunakan format HEX (A7F0B7D1) -> terdeteksi duplikat, tidak buat baris baru
        $tapDup = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => 'A7F0B7D1',
            ]);

        $tapDup->assertOk()
            ->assertJson([
                'ok'        => true,
                'status'    => 'already',
                'duplicate' => true,
            ]);
        $this->assertSame(1, PerizinanSambang::where('event_id', $event->id)->count());

        // 3. Catat manual cepat (siswa_id) untuk santriPondok2 yang lupa kartu
        $tapManual = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'siswa_id' => $this->santriPondok2->id,
            ]);

        $tapManual->assertOk()->assertJson(['ok' => true, 'status' => 'ok']);
        $this->assertSame('pulang', $this->santriPondok2->fresh()->status);

        // 4. Siswa SD IT (non-boarding) ditolak
        $tapSdit = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => '5555666677',
            ]);
        $tapSdit->assertStatus(422)->assertJson(['ok' => false, 'status' => 'non_boarding']);

        // 5. Switch mode event ke "kembali"
        $switch = $this->actingAs($this->yayasanUser)
            ->patchJson(route('perizinan.sambang.event.mode', $event), [
                'mode_tap' => 'kembali',
            ]);
        $switch->assertOk()->assertJson(['ok' => true, 'mode_tap' => 'kembali']);

        // 6. Santri 1 tap kembali pakai desimal UID -> status izin sudah_kembali & status santri aktif
        $tapKembali = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => '2817570769',
            ]);

        $tapKembali->assertOk()
            ->assertJson([
                'ok'        => true,
                'status'    => 'ok',
                'action'    => 'kembali',
                'duplicate' => false,
            ]);

        $record->refresh();
        $this->assertSame('sudah_kembali', $record->status);
        $this->assertNotNull($record->tap_kembali_at);
        $this->assertSame('aktif', $this->santriPondok1->fresh()->status);

        // 7. Tap kembali lagi untuk santri 1 -> already returned
        $tapKembaliDup = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => '2817570769',
            ]);
        $tapKembaliDup->assertOk()->assertJson(['status' => 'already', 'duplicate' => true]);

        // 8. Santri Rusun yang tidak pernah tap pulang ditolak di mode kembali
        $tapNoIzin = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => '9876543210',
            ]);
        $tapNoIzin->assertStatus(422)->assertJson(['ok' => false, 'status' => 'no_active_izin']);

        // 9. Mass kembali menandai sisa santriPondok2 sebagai sudah kembali
        $mass = $this->actingAs($this->yayasanUser)
            ->postJson(route('perizinan.sambang.event.massKembali', $event));
        $mass->assertOk()->assertJson(['ok' => true, 'count' => 1]);
        $this->assertSame('aktif', $this->santriPondok2->fresh()->status);

        // 10. Cek endpoint liveData menghitung dengan benar (3 santri asrama: 2 Pondok + 1 Rusun, SD IT tidak dihitung)
        $live = $this->actingAs($this->yayasanUser)
            ->getJson(route('perizinan.sambang.event.live', $event));
        $live->assertOk()->assertJsonPath('stats.total_target', 3)
            ->assertJsonPath('stats.total_tercatat', 2)
            ->assertJsonPath('stats.sedang_pulang', 0)
            ->assertJsonPath('stats.sudah_kembali', 2)
            ->assertJsonPath('stats.belum_pulang', 1);
    }

    public function test_inactive_event_rejects_rfid_tap_and_destroy_record_restores_status(): void
    {
        $event = PerizinanSambangEvent::create([
            'nama_event'      => 'Event Pulang Pondok',
            'keterangan'      => 'Pulang serentak',
            'lokasi_pondok'   => 'pondok',
            'tanggal_mulai'   => '2026-12-19',
            'tanggal_kembali' => '2026-12-27',
            'mode_tap'        => 'pulang',
            'is_active'       => false,
            'created_by'      => $this->pengurusPondok->id,
        ]);

        // Tap ditolak saat event nonaktif
        $this->actingAs($this->pengurusPondok)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => '2817570769',
            ])
            ->assertStatus(422)
            ->assertJson(['status' => 'inactive']);

        // Aktifkan event lalu tap berhasil
        $this->actingAs($this->pengurusPondok)
            ->patchJson(route('perizinan.sambang.event.toggle', $event))
            ->assertOk()
            ->assertJson(['is_active' => true]);

        $tap = $this->actingAs($this->pengurusPondok)
            ->postJson(route('perizinan.sambang.event.tap', $event), [
                'rfid_uid' => '2817570769',
            ]);
        $tap->assertOk();
        $recordId = $tap->json('record_id');
        $this->assertSame('pulang', $this->santriPondok1->fresh()->status);

        // Batalkan tap -> hapus catatan & pulihkan status santri jadi aktif
        $this->actingAs($this->pengurusPondok)
            ->deleteJson(route('perizinan.sambang.event.record.destroy', [$event, $recordId]))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('perizinan_sambangs', ['id' => $recordId]);
        $this->assertSame('aktif', $this->santriPondok1->fresh()->status);
    }

    public function test_pondok_and_rusun_location_isolation_for_events(): void
    {
        $eventPondok = PerizinanSambangEvent::create([
            'nama_event'      => 'Pulang Khusus Pondok',
            'keterangan'      => 'Izin pulang santri pondok',
            'lokasi_pondok'   => 'pondok',
            'tanggal_mulai'   => '2026-12-19',
            'tanggal_kembali' => '2026-12-27',
            'mode_tap'        => 'pulang',
            'is_active'       => true,
        ]);

        $eventRusun = PerizinanSambangEvent::create([
            'nama_event'      => 'Pulang Khusus Rusun',
            'keterangan'      => 'Izin pulang santri rusun SMA',
            'lokasi_pondok'   => 'rusun',
            'tanggal_mulai'   => '2026-12-19',
            'tanggal_kembali' => '2026-12-27',
            'mode_tap'        => 'pulang',
            'is_active'       => true,
        ]);

        // Pengurus Pondok hanya melihat Event Pondok, tidak melihat Event Rusun
        $this->actingAs($this->pengurusPondok)
            ->get(route('perizinan.sambang.event.index'))
            ->assertOk()
            ->assertSee('Pulang Khusus Pondok')
            ->assertDontSee('Pulang Khusus Rusun');

        // Pengurus Pondok diblokir (403) saat membuka / mengubah / menghapus Event Rusun
        $this->actingAs($this->pengurusPondok)
            ->get(route('perizinan.sambang.event.show', $eventRusun))
            ->assertForbidden();

        $this->actingAs($this->pengurusPondok)
            ->patchJson(route('perizinan.sambang.event.toggle', $eventRusun))
            ->assertForbidden();

        $this->actingAs($this->pengurusPondok)
            ->delete(route('perizinan.sambang.event.destroy', $eventRusun))
            ->assertForbidden();

        // Pengurus Pondok yang mencoba tap santri Rusun ditolak (403 forbidden_scope)
        $this->actingAs($this->pengurusPondok)
            ->postJson(route('perizinan.sambang.event.tap', $eventPondok), [
                'rfid_uid' => '9876543210',
            ])
            ->assertForbidden()
            ->assertJson(['status' => 'forbidden_scope']);

        // Santri Rusun (SMA) tidak bisa tap pada Event Khusus Pondok (bahkan oleh Yayasan mode Semua)
        $this->actingAs($this->yayasanUser)
            ->withSession(['active_lembaga' => 'yayasan', 'active_lokasi_pondok' => null])
            ->postJson(route('perizinan.sambang.event.tap', $eventPondok), [
                'rfid_uid' => '9876543210',
            ])
            ->assertStatus(422)
            ->assertJson(['status' => 'wrong_lokasi']);

        // Menghapus event tidak menghapus riwayat perizinan santri di perizinan_sambangs
        $this->actingAs($this->pengurusPondok)
            ->postJson(route('perizinan.sambang.event.tap', $eventPondok), [
                'rfid_uid' => '2817570769',
            ])
            ->assertOk();

        $this->actingAs($this->pengurusPondok)
            ->delete(route('perizinan.sambang.event.destroy', $eventPondok))
            ->assertRedirect(route('perizinan.sambang.event.index'));

        $this->assertDatabaseHas('perizinan_sambangs', [
            'siswa_id' => $this->santriPondok1->id,
            'event_id' => null,
            'status'   => 'sambang',
        ]);
    }
}
