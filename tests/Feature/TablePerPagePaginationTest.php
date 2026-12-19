<?php

namespace Tests\Feature;

use App\Models\Lembaga;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Support\TablePagination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TablePerPagePaginationTest extends TestCase
{
    use RefreshDatabase;

    protected Lembaga $yayasan;
    protected Lembaga $sma;
    protected User $yayasanUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->yayasan = Lembaga::create([
            'kode' => 'yayasan', 'nama' => 'Yayasan Pondok Pesantren Muttaqin', 'singkatan' => 'Yayasan',
            'kategori' => 'yayasan', 'is_active' => true, 'urutan' => 1,
        ]);
        $this->sma = Lembaga::create([
            'kode' => 'sma', 'nama' => 'SMA Al Muttaqin', 'singkatan' => 'SMA',
            'kategori' => 'formal', 'is_active' => true, 'urutan' => 2,
        ]);

        $this->yayasanUser = User::create([
            'name' => 'Admin Yayasan',
            'email' => 'yayasan.page@test.local',
            'password' => Hash::make('password'),
            'role' => 'yayasan',
            'primary_lembaga_id' => $this->yayasan->id,
            'is_active' => true,
        ]);
        $this->yayasanUser->lembagas()->sync([$this->yayasan->id, $this->sma->id]);
    }

    public function test_table_pagination_helper_resolves_per_page_values(): void
    {
        $this->assertSame(10, TablePagination::resolvePerPage(Request::create('/pendaftaran')));
        $this->assertSame(10, TablePagination::resolvePerPage(Request::create('/pendaftaran?per_page=10')));
        $this->assertSame(25, TablePagination::resolvePerPage(Request::create('/pendaftaran?per_page=25')));
        $this->assertSame(50, TablePagination::resolvePerPage(Request::create('/pendaftaran?per_page=50')));
        $this->assertSame(TablePagination::ALL_LIMIT, TablePagination::resolvePerPage(Request::create('/pendaftaran?per_page=all')));
        $this->assertSame(TablePagination::ALL_LIMIT, TablePagination::resolvePerPage(Request::create('/pendaftaran?per_page=semua')));
        $this->assertSame(10, TablePagination::resolvePerPage(Request::create('/pendaftaran?per_page=invalid')));
        $this->assertTrue(TablePagination::isAll(Request::create('/pendaftaran?per_page=all')));
        $this->assertFalse(TablePagination::isAll(Request::create('/pendaftaran?per_page=25')));
    }

    public function test_pendaftaran_supports_10_25_50_and_all_and_keeps_dropdown_visible(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            Pendaftaran::create([
                'nama_lengkap'       => 'Santri Uji ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'jenjang'            => 'SMA',
                'status_pendaftaran' => 'Pending',
                'no_induk'           => 'SMA-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT) . '-202728',
            ]);
        }

        // Default: 10 per halaman (tampil 1-10 dari 15 + dropdown Per halaman + tombol hal 2)
        $res10 = $this->actingAs($this->yayasanUser)->get('/pendaftaran?status=Pending&jenjang=SMA');
        $res10->assertOk();
        $res10->assertSee('Per halaman');
        $res10->assertSee('js-server-perpage-select');
        $res10->assertSee('value="25"', false);
        $res10->assertSee('value="50"', false);
        $res10->assertSee('value="all"', false);
        $this->assertSame(10, $res10->viewData('pendaftarans')->count());
        $this->assertSame(15, $res10->viewData('pendaftarans')->total());

        // Pilih 25: seluruh 15 data tampil di 1 halaman, dropdown Per halaman tetap tampil & 25 terpilih
        $res25 = $this->actingAs($this->yayasanUser)->get('/pendaftaran?status=Pending&jenjang=SMA&per_page=25');
        $res25->assertOk();
        $this->assertSame(15, $res25->viewData('pendaftarans')->count());
        $res25->assertSee('Santri Uji 01');
        $res25->assertSee('Santri Uji 15');
        $res25->assertSee('Per halaman');
        $res25->assertSee('<option value="25" selected>25</option>', false);

        // Pilih Semua (all): seluruh 15 data tampil, opsi Semua terpilih
        $resAll = $this->actingAs($this->yayasanUser)->get('/pendaftaran?status=Pending&jenjang=SMA&per_page=all');
        $resAll->assertOk();
        $this->assertSame(15, $resAll->viewData('pendaftarans')->count());
        $resAll->assertSee('Santri Uji 01');
        $resAll->assertSee('Santri Uji 15');
        $resAll->assertSee('<option value="all" selected>Semua</option>', false);
    }

    public function test_pengguna_table_supports_per_page_dropdown(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            User::create([
                'name' => 'Pengguna Uji ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'email' => "pengguna.uji{$i}@test.local",
                'password' => Hash::make('password'),
                'role' => 'guru',
                'primary_lembaga_id' => $this->sma->id,
                'is_active' => true,
            ]);
        }

        $res = $this->actingAs($this->yayasanUser)->get('/pengguna?per_page=25');
        $res->assertOk();
        $res->assertSee('Per halaman');
        $res->assertSee('<option value="25" selected>25</option>', false);
        $res->assertSee('Pengguna Uji 01');
        $res->assertSee('Pengguna Uji 12');
    }
}
