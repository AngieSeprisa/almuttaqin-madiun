<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\PermissionTemplate;
use App\Models\User;
use Database\Seeders\LembagaAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SelfRegistrationAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LembagaAndUserSeeder::class);
    }

    public function test_guest_can_view_login_and_self_registration_pages(): void
    {
        $loginRes = $this->get(route('login'));
        $loginRes->assertStatus(200);
        $loginRes->assertSee('Nama Lengkap atau Email');
        $loginRes->assertSee(route('register'));
        $loginRes->assertSee('Daftar Akun Baru');

        $regRes = $this->get(route('register'));
        $regRes->assertStatus(200);
        $regRes->assertSee('DAFTAR AKUN BARU');
        $regRes->assertSee('Nama Lengkap (ID Login)');
        $regRes->assertSee('lembagaDropdownTrigger');
        $regRes->assertSee('lembagaDropdownPanel');
        $regRes->assertSee('Pondok Pesantren Al Muttaqin');
        $regRes->assertSee('SMP Al Muttaqin');
        $regRes->assertSee('SMA Al Muttaqin');
    }

    public function test_self_registration_validates_min_8_password_and_institutions(): void
    {
        $smp = Lembaga::where('kode', 'smp')->firstOrFail();

        $resShortPass = $this->from(route('register'))->post(route('register.post'), [
            'name'                  => 'Budi Santoso',
            'password'              => '1234567',
            'password_confirmation' => '1234567',
            'lembagas'              => [$smp->id],
        ]);
        $resShortPass->assertRedirect(route('register'));
        $resShortPass->assertSessionHasErrors('password');

        $resNoLembaga = $this->from(route('register'))->post(route('register.post'), [
            'name'                  => 'Budi Santoso',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'lembagas'              => [],
        ]);
        $resNoLembaga->assertRedirect(route('register'));
        $resNoLembaga->assertSessionHasErrors('lembagas');
    }

    public function test_full_self_registration_designated_approver_and_name_login_flow(): void
    {
        $pondok = Lembaga::where('kode', 'pondok')->firstOrFail();
        $smp = Lembaga::where('kode', 'smp')->firstOrFail();
        $sma = Lembaga::where('kode', 'sma')->firstOrFail();

        $yayasanApprover = User::where('role', 'yayasan')->firstOrFail();
        $yayasanOther = User::create([
            'name'            => 'Pengurus Yayasan Lain',
            'email'           => 'yayasan.lain@almuttaqin.id',
            'password'        => Hash::make('PasswordYayasan123'),
            'role'            => 'yayasan',
            'is_active'       => true,
            'approval_status' => 'approved',
        ]);

        $adminSmp = User::where('email', 'admin.smp@almuttaqin.id')->firstOrFail();

        // 1. User daftar mandiri dengan Nama Lengkap, password >= 8 karakter, dan 2 lembaga
        $regRes = $this->post(route('register.post'), [
            'name'                  => '  Ustadz   Farhan Hakim  ',
            'password'              => 'bebas1234',
            'password_confirmation' => 'bebas1234',
            'jabatan'               => 'Guru Bahasa Arab',
            'telepon'               => '081299998888',
            'lembagas'              => [$pondok->id, $smp->id],
        ]);

        $regRes->assertRedirect(route('login'));
        $regRes->assertSessionHas('register_success');

        $applicant = User::where('name', 'Ustadz Farhan Hakim')->firstOrFail();
        $this->assertNull($applicant->email);
        $this->assertFalse($applicant->is_active);
        $this->assertSame('pending', $applicant->approval_status);
        $this->assertEqualsCanonicalizing([$pondok->id, $smp->id], $applicant->lembagas()->pluck('lembagas.id')->all());

        // 2. Pendaftaran duplikat dengan variasi kapitalisasi ditolak
        $dupRes = $this->from(route('register'))->post(route('register.post'), [
            'name'                  => 'ustadz farhan hakim',
            'password'              => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
            'lembagas'              => [$smp->id],
        ]);
        $dupRes->assertRedirect(route('register'));
        $dupRes->assertSessionHasErrors('name');

        // 3. Pendaftar mencoba login sebelum di-approve -> ditolak dengan pesan menunggu
        $pendingLoginRes = $this->from(route('login'))->post(route('login.post'), [
            'login'    => 'ustadz farhan hakim',
            'password' => 'bebas1234',
        ]);
        $pendingLoginRes->assertRedirect(route('login'));
        $pendingLoginRes->assertSessionHasErrors('login');
        $this->assertGuest();

        // 4. Non-Yayasan tidak bisa mengatur daftar Pengapprove (tanpa permission -> redirect beranda,
        //    dan meskipun memiliki izin edit pengguna -> tetap ditolak 403 oleh controller)
        $this->actingAs($adminSmp)
            ->post(route('pengguna.approvers.update'), ['approver_ids' => [$yayasanApprover->id]])
            ->assertRedirect(route('beranda'));

        \App\Models\UserPermission::updateOrCreate(
            ['user_id' => $adminSmp->id, 'menu_code' => 'pengguna'],
            ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => false]
        );
        $adminSmp->unsetRelation('permissions');

        $this->actingAs($adminSmp)
            ->post(route('pengguna.approvers.update'), ['approver_ids' => [$yayasanApprover->id]])
            ->assertStatus(403);

        // 5. Admin Yayasan menunjuk yayasanApprover sebagai Pengapprove di menu Pengguna & Akses
        $setApproverRes = $this->actingAs($yayasanApprover)
            ->post(route('pengguna.approvers.update'), [
                'approver_ids' => [$yayasanApprover->id],
            ]);
        $setApproverRes->assertRedirect(route('pengguna.index'));
        $yayasanApprover->refresh();
        $yayasanOther->refresh();
        $this->assertTrue($yayasanApprover->can_approve_users);
        $this->assertFalse($yayasanOther->can_approve_users);
        $this->assertTrue($yayasanApprover->canApproveUserRegistrations());
        $this->assertFalse($yayasanOther->canApproveUserRegistrations());

        // 6. Notifikasi lonceng hanya tampil untuk pengapprove yang ditunjuk
        $this->actingAs($yayasanApprover)
            ->get(route('beranda'))
            ->assertStatus(200)
            ->assertSee('Persetujuan Akun Baru');

        $this->actingAs($yayasanOther)
            ->get(route('beranda'))
            ->assertStatus(200)
            ->assertDontSee('Persetujuan Akun Baru');

        // 7. Yayasan lain yang tidak ditunjuk ditolak (403) saat mencoba approve
        $this->actingAs($yayasanOther)
            ->post(route('pengguna.approve', $applicant->id), [
                'role'     => 'guru',
                'lembagas' => [$pondok->id, $smp->id],
            ])
            ->assertStatus(403);

        // 8. Pengapprove yang ditunjuk menyetujui akun + menerapkan Template Hak Akses
        $template = PermissionTemplate::create([
            'nama'         => 'Template Guru Pengajar',
            'default_role' => 'guru',
            'lembaga_ids'  => [$smp->id],
            'permissions'  => [
                'sekolah_jurnal' => ['view', 'create', 'edit'],
                'rekap_sekolah'  => ['view'],
            ],
            'created_by'   => $yayasanApprover->id,
        ]);

        $approveRes = $this->actingAs($yayasanApprover)
            ->post(route('pengguna.approve', $applicant->id), [
                'role'                   => 'guru',
                'lembagas'               => [$pondok->id, $smp->id, $sma->id],
                'permission_template_id' => $template->id,
                'approval_note'          => 'Selamat bergabung',
            ]);
        $approveRes->assertRedirect(route('pengguna.index'));

        $applicant->refresh();
        $this->assertTrue($applicant->is_active);
        $this->assertSame('approved', $applicant->approval_status);
        $this->assertSame($yayasanApprover->id, $applicant->approved_by);
        $this->assertFalse($applicant->must_change_password);
        $this->assertEqualsCanonicalizing([$pondok->id, $smp->id, $sma->id], $applicant->lembagas()->pluck('lembagas.id')->all());
        $this->assertTrue($applicant->canDo('sekolah_jurnal', 'create'));
        $this->assertTrue($applicant->canDo('rekap_sekolah', 'view'));
        $this->assertFalse($applicant->canDo('pengguna', 'view'));

        // 9. Pendaftar yang telah disetujui bisa login menggunakan Nama Lengkap (case-insensitive)
        $this->post(route('logout'));
        $loginApprovedRes = $this->post(route('login.post'), [
            'login'    => 'USTADZ FARHAN HAKIM',
            'password' => 'bebas1234',
        ]);
        $loginApprovedRes->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($applicant);

        // 10. Akun lama tetap bisa login menggunakan Email maupun Nama Lengkap
        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'login'    => 'admin.smp@almuttaqin.id',
            'password' => 'password',
        ])->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($adminSmp);

        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'login'    => $adminSmp->name,
            'password' => 'password',
        ])->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($adminSmp);
    }

    public function test_rejected_applicant_sees_reason_and_can_reapply_with_same_name(): void
    {
        $smp = Lembaga::where('kode', 'smp')->firstOrFail();
        $sma = Lembaga::where('kode', 'sma')->firstOrFail();
        $yayasan = User::where('role', 'yayasan')->firstOrFail();

        // Fallback mode: belum ada pengapprove khusus, akun Yayasan aktif bisa menolak/menyetujui
        $this->assertTrue($yayasan->canApproveUserRegistrations());

        $this->post(route('register.post'), [
            'name'                  => 'Siti Aisyah',
            'password'              => 'sandilama123',
            'password_confirmation' => 'sandilama123',
            'lembagas'              => [$smp->id],
        ])->assertRedirect(route('login'));

        $applicant = User::where('name', 'Siti Aisyah')->firstOrFail();

        $this->actingAs($yayasan)
            ->post(route('pengguna.reject', $applicant->id), [
                'approval_note' => 'Silakan pilih juga lembaga SMA tempat mengajar',
            ])
            ->assertRedirect(route('pengguna.index'));

        $applicant->refresh();
        $this->assertSame('rejected', $applicant->approval_status);
        $this->assertFalse($applicant->is_active);

        // Mencoba login -> gagal dengan pesan penolakan
        $this->post(route('logout'));
        $loginRejected = $this->from(route('login'))->post(route('login.post'), [
            'login'    => 'Siti Aisyah',
            'password' => 'sandilama123',
        ]);
        $loginRejected->assertRedirect(route('login'));
        $loginRejected->assertSessionHasErrors('login');
        $this->assertGuest();

        // Daftar ulang dengan nama yang sama -> menimpa pengajuan lama menjadi pending lagi
        $this->post(route('register.post'), [
            'name'                  => 'Siti Aisyah',
            'password'              => 'sandibaru999',
            'password_confirmation' => 'sandibaru999',
            'lembagas'              => [$smp->id, $sma->id],
        ])->assertRedirect(route('login'));

        $applicant->refresh();
        $this->assertSame('pending', $applicant->approval_status);
        $this->assertNull($applicant->approval_note);
        $this->assertTrue(Hash::check('sandibaru999', $applicant->password));
        $this->assertEqualsCanonicalizing([$smp->id, $sma->id], $applicant->lembagas()->pluck('lembagas.id')->all());
    }

    public function test_admin_can_create_user_without_email_and_login_by_name(): void
    {
        $yayasan = User::where('role', 'yayasan')->firstOrFail();
        $smp = Lembaga::where('kode', 'smp')->firstOrFail();

        $res = $this->actingAs($yayasan)->post(route('pengguna.store'), [
            'name'                 => 'Ustadz Ridwan Kamil',
            'email'                => '',
            'password'             => 'SandiAman2026',
            'role'                 => 'guru',
            'jabatan'              => 'Guru PJOK',
            'lembagas'             => [$smp->id],
            'is_active'            => 1,
            'must_change_password' => 0,
        ]);

        $res->assertRedirect(route('pengguna.index'));
        $created = User::where('name', 'Ustadz Ridwan Kamil')->firstOrFail();
        $this->assertNull($created->email);
        $this->assertSame('approved', $created->approval_status);

        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'login'    => 'Ustadz Ridwan Kamil',
            'password' => 'SandiAman2026',
        ])->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($created);
    }
}
