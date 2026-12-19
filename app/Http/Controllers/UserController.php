<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\PermissionTemplate;
use App\Models\User;
use App\Models\UserPermission;
use App\Support\PondokLokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Daftar grup menu dan submenu sistem yang dapat diatur hak aksesnya
     */
    public static function systemMenuGroups(): array
    {
        return [
            'Data Warga' => [
                'siswa'        => 'Siswa',
                'guru_warga'   => 'Guru',
                'lulus_warga'  => 'Lulus',
                'mutasi_warga' => 'Mutasi',
            ],
            'Input NFC' => [
                'nfc' => 'Input NFC',
            ],
            'Sekolah' => [
                'sekolah_jurnal'       => 'Jurnal',
                'sekolah_rekap_jurnal' => 'Rekap Jurnal',
                'ekskul'               => 'Ekstrakurikuler',
                'jadwal_pelajaran'     => 'Jadwal Pelajaran',
                'jadwal_saya'          => 'Jadwal Mengajar Saya',
            ],
            'Ujian' => [
                'ujian_soal'         => 'Soal Ujian',
                'ujian_ljk'          => 'LJK',
                'ujian_sesi'         => 'Sesi Ujian',
                'ujian_berita_acara' => 'Daftar Hadir & Berita Acara',
                'ujian_koreksi'      => 'Koreksi Ujian',
                'ujian_nilai'        => 'Nilai Ujian',
            ],
            'e-Rapor' => [
                'erapor_pengaturan' => 'Pengaturan & Referensi e-Rapor',
                'erapor_tp'         => 'Tujuan Pembelajaran (TP)',
                'erapor_nilai'      => 'Input Nilai & Deskripsi Rapor',
                'erapor_ekskul'     => 'Nilai Ekstrakurikuler',
                'erapor_wali_kelas' => 'Kelengkapan Wali Kelas',
                'erapor_cetak'      => 'Leger & Cetak Rapor',
            ],
            'Pondok' => [
                'materi_pondok'    => 'Daftar Materi',
                'target_pengajian' => 'Target Pengajian',
                'jurnal_mengaji'   => 'Jurnal Mengaji',
                'capaian_materi'   => 'Capaian Materi',
                'rapor_pondok'     => 'Rapor Pondok',
            ],
            'Perpustakaan' => [
                'daftar_buku' => 'Daftar Buku',
                'pinjam_buku' => 'Pinjam Buku',
            ],
            'Perizinan' => [
                'perizinan_sambang' => 'Sambang',
                'perizinan_sakit'   => 'Sakit',
                'perizinan_haid'    => 'Haid',
            ],
            'Pelanggaran' => [
                'pelanggaran_input' => 'Input Pelanggaran',
                'pelanggaran_rekap' => 'Rekap Pelanggaran',
            ],
            'Pendaftaran' => [
                'pendaftaran' => 'Pendaftaran',
            ],
            'Rekap' => [
                'rekap_sholat'    => 'Sholat',
                'rekap_pengajian' => 'Pengajian',
                'rekap_sekolah'   => 'Sekolah',
                'rekap_guru'      => 'Guru',
                'rekap_ekskul'    => 'Ekstrakurikuler',
            ],
            'Analisis' => [
                'analisis_ketertiban' => 'Ketertiban Siswa',
            ],
            'Data Master' => [
                'master_jam'          => 'Jam Pelajaran',
                'master_lembaga'      => 'Lembaga',
                'master_import_siswa' => 'Import Siswa',
            ],
            'Pengaturan Sekolah' => [
                'pengaturan_sesi' => 'Sesi Presensi RFID',
                'monitor_rfid'    => 'Monitor Live RFID',
                'guru_sekolah'    => 'Guru Sekolah',
                'plotting_mapel'  => 'Plotting Mata Pelajaran',
                'plotting_kelas'  => 'Plotting Kelas',
                'plotting_ekskul' => 'Ekstrakurikuler',
            ],
            'Pengaturan Pondok' => [
                'plotting_kamar'      => 'Plotting Kamar',
                'plotting_wali_kamar' => 'Plotting Wali Kamar',
                'plotting_pengajian'  => 'Plotting Pengajian',
                'kurikulum_pengajian' => 'Kurikulum Pengajian',
                'guru_pondok'         => 'Plotting Guru Pondok',
            ],
            'Pengguna & Akses' => [
                'pengguna' => 'Pengguna & Akses',
            ],
        ];
    }

    /**
     * Daftar menu sistem (flat) yang dapat diatur hak aksesnya
     */
    public static function systemMenus(): array
    {
        $flat = [];
        foreach (self::systemMenuGroups() as $groupName => $items) {
            foreach ($items as $code => $label) {
                $flat[$code] = $groupName === $label ? $label : $groupName . ' - ' . $label;
            }
        }
        return $flat;
    }


    /**
     * Pastikan target pengguna dapat dikelola dari room aktif (khusus non-Yayasan).
     */
    protected function ensureManagedUserInRoom(?User $authUser, User $target): void
    {
        if (!$authUser || $authUser->isYayasan()) {
            return;
        }

        $scopedFormal = Lembaga::activeScopedFormal($authUser);
        if ($scopedFormal) {
            if (!User::forLembagaModel($scopedFormal)->whereKey($target->id)->exists() || $target->isYayasan()) {
                abort(403, 'Anda hanya dapat mengelola akun pengguna pada lembaga ruang kerja Anda.');
            }
            return;
        }

        $allowedIds = $authUser->accessibleLembagas()->pluck('id')->all();
        $inScope = User::whereKey($target->id)->where(function ($q) use ($allowedIds) {
            $q->whereIn('primary_lembaga_id', $allowedIds)
              ->orWhereHas('lembagas', fn ($l) => $l->whereIn('lembagas.id', $allowedIds));
        })->exists();
        if (!$inScope || $target->isYayasan()) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola pengguna lembaga lain.');
        }

        $lockedLokasi = $authUser->lockedPondokLokasi();
        if ($lockedLokasi !== null) {
            $targetLokasi = PondokLokasi::normalize($target->lokasi_pondok, false);
            if ($targetLokasi !== $lockedLokasi) {
                abort(403, 'Anda hanya dapat mengelola akun pengguna pada lokasi ' . PondokLokasi::shortLabel($lockedLokasi) . '.');
            }
        }
    }

    /**
     * Menampilkan daftar pengguna
     */
    public function index(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $scopedFormal = Lembaga::activeScopedFormal($authUser);

        $query = User::with(['primaryLembaga', 'lembagas']);

        $approvalFilter = (string) $request->input('status', '');

        if ($authUser && !$authUser->isYayasan()) {
            if ($scopedFormal) {
                $query->forLembagaModel($scopedFormal);
                $lembagas = collect([$scopedFormal]);
            } else {
                $lembagas = $authUser->accessibleLembagas();
                $allowedIds = $lembagas->pluck('id')->all();
                $query->where(function ($q) use ($allowedIds) {
                    $q->whereIn('primary_lembaga_id', $allowedIds)
                      ->orWhereHas('lembagas', fn ($l) => $l->whereIn('lembagas.id', $allowedIds));
                });
            }
            $query->where('role', '!=', 'yayasan')
                  ->where(function ($q) {
                      $q->where('approval_status', 'approved')->orWhereNull('approval_status');
                  });

            $lockedLokasi = $authUser->lockedPondokLokasi();
            if ($lockedLokasi !== null && !$scopedFormal) {
                $query->where('lokasi_pondok', $lockedLokasi);
            }
        } else {
            $lembagas = Lembaga::where('is_active', true)->orderBy('urutan')->get();
            if ($request->filled('lembaga_id')) {
                $query->where(function ($q) use ($request) {
                    $q->where('primary_lembaga_id', $request->lembaga_id)
                      ->orWhereHas('lembagas', function ($l) use ($request) {
                          $l->where('lembagas.id', $request->lembaga_id);
                      });
                });
            }

            if ($approvalFilter === 'pending') {
                $query->where('approval_status', 'pending');
            } elseif ($approvalFilter === 'rejected') {
                $query->where('approval_status', 'rejected');
            } elseif ($approvalFilter === 'approved') {
                $query->where(function ($q) {
                    $q->where('approval_status', 'approved')->orWhereNull('approval_status');
                });
            } elseif (!$request->filled('search')) {
                // Default tampilkan akun yang sudah disetujui / ditolak di tabel utama;
                // pendaftar berstatus pending disorot pada panel Antrean Persetujuan di bagian atas.
                $query->where(function ($q) {
                    $q->where('approval_status', '!=', 'pending')->orWhereNull('approval_status');
                });
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('jabatan', 'like', "%{$search}%")
                  ->orWhere('telepon', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('lokasi_pondok')) {
            $lokFilter = PondokLokasi::normalize((string) $request->input('lokasi_pondok'), true);
            if (in_array($lokFilter, [PondokLokasi::PONDOK, PondokLokasi::RUSUN], true)) {
                $query->where('lokasi_pondok', $lokFilter);
            } elseif ($lokFilter === PondokLokasi::SEMUA) {
                $query->where(function ($q) {
                    $q->whereNull('lokasi_pondok')->orWhere('lokasi_pondok', '')->orWhere('lokasi_pondok', PondokLokasi::SEMUA);
                });
            }
        } elseif ($authUser && $authUser->isYayasan()) {
            $ctxLokasi = PondokLokasi::activeSingleLokasi($authUser);
            if ($ctxLokasi !== null && !$request->filled('lembaga_id')) {
                $pondokLemId = Lembaga::where('kode', 'pondok')->value('id');
                if ($pondokLemId) {
                    $query->where(function ($q) use ($pondokLemId, $ctxLokasi) {
                        $q->where('lokasi_pondok', $ctxLokasi)
                          ->orWhere(function ($sub) use ($pondokLemId) {
                              $sub->whereNull('lokasi_pondok')
                                  ->where(function ($l) use ($pondokLemId) {
                                      $l->where('primary_lembaga_id', $pondokLemId)
                                        ->orWhereHas('lembagas', fn ($rel) => $rel->where('lembagas.id', $pondokLemId));
                                  });
                          });
                    });
                }
            }
        }

        $users = \App\Support\TablePagination::paginate($query->latest('id'), $request);

        $pendingUsers = collect();
        $yayasanCandidates = collect();
        $designatedApprovers = collect();
        $permissionTemplates = collect();
        $canApproveRegistrations = $authUser ? $authUser->canApproveUserRegistrations() : false;

        if ($authUser && $authUser->isYayasan()) {
            $pendingUsers = User::with(['primaryLembaga', 'lembagas'])
                ->where('approval_status', 'pending')
                ->latest('id')
                ->get();

            $yayasanCandidates = User::whereIn('role', ['yayasan', 'super_admin'])
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('approval_status', 'approved')->orWhereNull('approval_status');
                })
                ->orderBy('name')
                ->get();

            $designatedApprovers = $yayasanCandidates->where('can_approve_users', true)->values();
            $permissionTemplates = PermissionTemplate::orderBy('nama')->get();
        }

        return view('pengguna.index', compact(
            'users',
            'lembagas',
            'pendingUsers',
            'yayasanCandidates',
            'designatedApprovers',
            'permissionTemplates',
            'canApproveRegistrations',
            'approvalFilter'
        ));
    }

    /**
     * Form tambah pengguna baru
     */
    public function create()
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $scopedFormal = Lembaga::activeScopedFormal($authUser);

        if ($authUser && !$authUser->isYayasan()) {
            $lembagas = $scopedFormal ? collect([$scopedFormal]) : $authUser->accessibleLembagas();
        } else {
            $lembagas = Lembaga::where('is_active', true)->orderBy('urutan')->get();
        }
        $menus = self::systemMenus();
        $menuGroups = self::systemMenuGroups();
        $permissionTemplates = PermissionTemplate::orderBy('nama')->get();

        return view('pengguna.create', compact('lembagas', 'menus', 'menuGroups', 'permissionTemplates'));
    }

    /**
     * Simpan pengguna baru beserta hak aksesnya
     */
    public function store(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $scopedFormal = Lembaga::activeScopedFormal($authUser);

        $allowedRoles = ($authUser && !$authUser->isYayasan()) ? 'admin_lembaga,guru' : 'yayasan,admin_lembaga,guru';

        $normalizedName = User::normalizeLoginName((string) $request->input('name', ''));
        $request->merge([
            'name'  => $normalizedName,
            'email' => $request->filled('email') ? trim((string) $request->input('email')) : null,
        ]);

        $validated = $request->validate([
            'name'        => 'required|string|min:3|max:255',
            'email'       => 'nullable|email|unique:users,email|max:255',
            'password'    => 'required|string|min:8',
            'role'          => "required|in:{$allowedRoles}",
            'jabatan'       => 'nullable|string|max:100',
            'lembagas'      => 'required|array|min:1',
            'lembagas.*'    => 'exists:lembagas,id',
            'lokasi_pondok' => 'nullable|in:pondok,rusun,semua',
            'is_active'     => 'nullable|boolean',
        ], [
            'name.required'       => 'Nama lengkap wajib diisi sebagai ID login.',
            'name.min'            => 'Nama lengkap minimal 3 karakter.',
            'email.email'         => 'Format alamat email tidak valid.',
            'email.unique'        => 'Email sudah digunakan oleh akun lain.',
            'password.required'   => 'Kata sandi wajib diisi.',
            'password.min'        => 'Kata sandi minimal 8 karakter.',
            'role.required'       => 'Peran pengguna wajib dipilih.',
            'lembagas.required'   => 'Pilih minimal satu lembaga.',
        ]);

        $duplicateName = User::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($normalizedName, 'UTF-8')])->exists();
        if ($duplicateName) {
            return back()
                ->withErrors(['name' => 'Nama lengkap ini sudah digunakan oleh akun lain.'])
                ->withInput();
        }

        if ($authUser && !$authUser->isYayasan()) {
            $allowedLembagaIds = $scopedFormal
                ? [$scopedFormal->id]
                : $authUser->accessibleLembagas()->pluck('id')->all();
            $validated['lembagas'] = array_values(array_intersect(
                array_map('intval', $validated['lembagas']),
                array_map('intval', $allowedLembagaIds)
            ));
            if (empty($validated['lembagas'])) {
                abort(403, 'Anda hanya dapat membuat akun untuk ruang kerja lembaga Anda.');
            }
        }

        $primaryLembagaId = $validated['lembagas'][0] ?? null;
        if (!empty($validated['jabatan'])) {
            $jab = strtolower($validated['jabatan']);
            foreach ($validated['lembagas'] as $lemId) {
                $lem = Lembaga::find($lemId);
                if (!$lem) {
                    continue;
                }
                $tokens = array_unique(array_filter([
                    strtolower(trim((string) ($lem->kode ?? ''))),
                    strtolower(trim((string) ($lem->singkatan ?? ''))),
                ]));
                foreach ($tokens as $tok) {
                    if (preg_match('/(?<![a-z0-9])' . preg_quote($tok, '/') . '(?![a-z0-9])/i', $jab)) {
                        $primaryLembagaId = $lem->id;
                        break 2;
                    }
                }
            }
        }

        $lokasiPondok = PondokLokasi::normalize($validated['lokasi_pondok'] ?? null, false);
        if ($validated['role'] === 'yayasan') {
            $lokasiPondok = null;
        } elseif ($authUser && !$authUser->isYayasan() && $authUser->lockedPondokLokasi() !== null) {
            $lokasiPondok = $authUser->lockedPondokLokasi();
        }

        $user = User::create([
            'name'                 => $validated['name'],
            'email'                => $validated['email'] ?? null,
            'password'             => Hash::make($validated['password']),
            'role'                 => $validated['role'],
            'jabatan'              => $validated['jabatan'] ?? null,
            'primary_lembaga_id'   => $primaryLembagaId,
            'lokasi_pondok'        => $lokasiPondok,
            'is_active'            => $request->boolean('is_active', true),
            'approval_status'      => 'approved',
            'approved_by'          => $authUser?->id,
            'approved_at'          => now(),
            'must_change_password' => $request->boolean('must_change_password', true),
        ]);

        // Simpan relasi lembaga
        $user->lembagas()->sync($validated['lembagas']);

        // Simpan matriks hak akses
        $this->savePermissions($user, $request->input('permissions', []));

        // Simpan kredensial ke flash session agar Superadmin bisa langsung menyalin format WhatsApp
        session()->flash('user_credentials', [
            'action'    => 'created',
            'name'      => $user->name,
            'email'     => $user->email,
            'password'  => $validated['password'],
            'role'      => $user->role,
            'login_url' => route('login'),
        ]);

        return redirect()->route('pengguna.index')->with('success', 'Akun ' . $user->name . ' berhasil dibuat.');
    }

    /**
     * Form edit pengguna
     */
    public function edit(User $pengguna)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $this->ensureManagedUserInRoom($authUser, $pengguna);

        $pengguna->load(['lembagas', 'permissions']);
        $scopedFormal = Lembaga::activeScopedFormal($authUser);
        if ($authUser && !$authUser->isYayasan()) {
            $lembagas = $scopedFormal ? collect([$scopedFormal]) : $authUser->accessibleLembagas();
        } else {
            $lembagas = Lembaga::where('is_active', true)->orderBy('urutan')->get();
        }
        $menus = self::systemMenus();
        $menuGroups = self::systemMenuGroups();

        // Siapkan permission map untuk seluruh kode menu granular
        $userPerms = [];
        foreach ($pengguna->permissions as $perm) {
            $userPerms[$perm->menu_code] = [
                'view'   => (bool) $perm->can_view,
                'create' => (bool) $perm->can_create,
                'edit'   => (bool) $perm->can_edit,
                'delete' => (bool) $perm->can_delete,
            ];
        }

        foreach ($menus as $code => $label) {
            if (!array_key_exists($code, $userPerms)) {
                $userPerms[$code] = [
                    'view'   => $pengguna->canDo($code, 'view'),
                    'create' => $pengguna->canDo($code, 'create'),
                    'edit'   => $pengguna->canDo($code, 'edit'),
                    'delete' => $pengguna->canDo($code, 'delete'),
                ];
            }
        }

        $permissionTemplates = PermissionTemplate::orderBy('nama')->get();

        return view('pengguna.edit', compact('pengguna', 'lembagas', 'menus', 'menuGroups', 'userPerms', 'permissionTemplates'));
    }

    /**
     * Perbarui data pengguna dan hak akses
     */
    public function update(Request $request, User $pengguna)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $this->ensureManagedUserInRoom($authUser, $pengguna);
        $scopedFormal = Lembaga::activeScopedFormal($authUser);
        $allowedRoles = ($authUser && !$authUser->isYayasan()) ? 'admin_lembaga,guru' : 'yayasan,admin_lembaga,guru';

        $normalizedName = User::normalizeLoginName((string) $request->input('name', ''));
        $request->merge([
            'name'  => $normalizedName,
            'email' => $request->filled('email') ? trim((string) $request->input('email')) : null,
        ]);

        $validated = $request->validate([
            'name'        => 'required|string|min:3|max:255',
            'email'       => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($pengguna->id)],
            'password'    => 'nullable|string|min:8',
            'role'          => "required|in:{$allowedRoles}",
            'jabatan'       => 'nullable|string|max:100',
            'lembagas'      => 'required|array|min:1',
            'lembagas.*'    => 'exists:lembagas,id',
            'lokasi_pondok' => 'nullable|in:pondok,rusun,semua',
            'is_active'     => 'nullable|boolean',
        ], [
            'name.required'       => 'Nama lengkap wajib diisi sebagai ID login.',
            'name.min'            => 'Nama lengkap minimal 3 karakter.',
            'email.email'         => 'Format alamat email tidak valid.',
            'email.unique'        => 'Email sudah digunakan akun lain.',
            'password.min'        => 'Kata sandi minimal 8 karakter.',
            'role.required'       => 'Peran pengguna wajib dipilih.',
            'lembagas.required'   => 'Pilih minimal satu lembaga.',
        ]);

        $duplicateName = User::where('id', '!=', $pengguna->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($normalizedName, 'UTF-8')])
            ->exists();
        if ($duplicateName) {
            return back()
                ->withErrors(['name' => 'Nama lengkap ini sudah digunakan oleh akun lain.'])
                ->withInput();
        }

        if ($authUser && !$authUser->isYayasan()) {
            $allowedLembagaIds = $scopedFormal
                ? [$scopedFormal->id]
                : $authUser->accessibleLembagas()->pluck('id')->all();
            $validated['lembagas'] = array_values(array_intersect(
                array_map('intval', $validated['lembagas']),
                array_map('intval', $allowedLembagaIds)
            ));
            if (empty($validated['lembagas'])) {
                abort(403, 'Anda hanya dapat menugaskan lembaga ruang kerja Anda.');
            }
        }

        $primaryLembagaId = $validated['lembagas'][0] ?? null;
        if (!empty($validated['jabatan'])) {
            $jab = strtolower($validated['jabatan']);
            foreach ($validated['lembagas'] as $lemId) {
                $lem = Lembaga::find($lemId);
                if (!$lem) {
                    continue;
                }
                $tokens = array_unique(array_filter([
                    strtolower(trim((string) ($lem->kode ?? ''))),
                    strtolower(trim((string) ($lem->singkatan ?? ''))),
                ]));
                foreach ($tokens as $tok) {
                    if (preg_match('/(?<![a-z0-9])' . preg_quote($tok, '/') . '(?![a-z0-9])/i', $jab)) {
                        $primaryLembagaId = $lem->id;
                        break 2;
                    }
                }
            }
        }

        $lokasiPondok = $pengguna->lokasi_pondok;
        if ($request->has('lokasi_pondok')) {
            $lokasiPondok = PondokLokasi::normalize($validated['lokasi_pondok'] ?? null, false);
        }
        if ($validated['role'] === 'yayasan') {
            $lokasiPondok = null;
        } elseif ($authUser && !$authUser->isYayasan() && $authUser->lockedPondokLokasi() !== null) {
            $lokasiPondok = $authUser->lockedPondokLokasi();
        }

        $updateData = [
            'name'               => $validated['name'],
            'email'              => $validated['email'] ?? null,
            'role'               => $validated['role'],
            'jabatan'            => $validated['jabatan'] ?? null,
            'primary_lembaga_id' => $primaryLembagaId,
            'lokasi_pondok'      => $lokasiPondok,
            'is_active'          => $request->boolean('is_active'),
        ];

        if ($validated['role'] !== 'yayasan' && $pengguna->can_approve_users) {
            $updateData['can_approve_users'] = false;
        }

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $pengguna->update($updateData);
        $pengguna->lembagas()->sync($validated['lembagas']);

        $this->savePermissions($pengguna, $request->input('permissions', []));

        return redirect()->route('pengguna.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Perbarui daftar Admin Yayasan yang ditunjuk sebagai Pengapprove Akun Baru
     */
    public function updateApprovers(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        if (!$authUser || !$authUser->isYayasan()) {
            abort(403, 'Hanya Admin Yayasan yang dapat mengatur pengapprove pendaftaran akun.');
        }

        $validated = $request->validate([
            'approver_ids'   => 'nullable|array',
            'approver_ids.*' => 'integer|exists:users,id',
        ]);

        $requestedIds = array_values(array_unique(array_map('intval', $validated['approver_ids'] ?? [])));

        $validIds = User::whereIn('id', $requestedIds)
            ->whereIn('role', ['yayasan', 'super_admin'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('approval_status', 'approved')->orWhereNull('approval_status');
            })
            ->pluck('id')
            ->all();

        User::where('can_approve_users', true)->update(['can_approve_users' => false]);
        if (!empty($validIds)) {
            User::whereIn('id', $validIds)->update(['can_approve_users' => true]);
        }

        $msg = !empty($validIds)
            ? 'Pengapprove pendaftaran akun berhasil disimpan (' . count($validIds) . ' Admin Yayasan ditunjuk).'
            : 'Penunjukan pengapprove khusus dikosongkan. Sementara ini seluruh Admin Yayasan aktif dapat menyetujui pendaftaran akun.';

        return redirect()->route('pengguna.index')->with('success', $msg);
    }

    /**
     * Setujui pengajuan akun mandiri oleh Pengapprove yang ditunjuk
     */
    public function approveRegistration(Request $request, User $pengguna)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        if (!$authUser || !$authUser->canApproveUserRegistrations()) {
            abort(403, 'Anda tidak ditunjuk sebagai pengapprove pendaftaran akun baru.');
        }

        $validated = $request->validate([
            'role'                   => 'required|in:yayasan,admin_lembaga,guru',
            'lembagas'               => 'required|array|min:1',
            'lembagas.*'             => 'integer|exists:lembagas,id',
            'lokasi_pondok'          => 'nullable|in:pondok,rusun,semua',
            'permission_template_id' => 'nullable|integer|exists:permission_templates,id',
            'approval_note'          => 'nullable|string|max:500',
        ], [
            'role.required'     => 'Peran sistem wajib dipilih.',
            'lembagas.required' => 'Pilih minimal satu lembaga untuk pengguna ini.',
        ]);

        $lembagaIds = array_values(array_unique(array_map('intval', $validated['lembagas'])));
        $primaryLembagaId = $lembagaIds[0] ?? null;

        if (!empty($pengguna->jabatan)) {
            $jab = strtolower((string) $pengguna->jabatan);
            foreach ($lembagaIds as $lemId) {
                $lem = Lembaga::find($lemId);
                if (!$lem) {
                    continue;
                }
                $tokens = array_unique(array_filter([
                    strtolower(trim((string) ($lem->kode ?? ''))),
                    strtolower(trim((string) ($lem->singkatan ?? ''))),
                ]));
                foreach ($tokens as $tok) {
                    if (preg_match('/(?<![a-z0-9])' . preg_quote($tok, '/') . '(?![a-z0-9])/i', $jab)) {
                        $primaryLembagaId = $lem->id;
                        break 2;
                    }
                }
            }
        }

        $selectedTemplate = !empty($validated['permission_template_id'])
            ? PermissionTemplate::find($validated['permission_template_id'])
            : null;

        $approveLokasi = $request->filled('lokasi_pondok')
            ? PondokLokasi::normalize($validated['lokasi_pondok'], false)
            : ($selectedTemplate ? PondokLokasi::normalize($selectedTemplate->lokasi_pondok, false) : null);

        if ($validated['role'] === 'yayasan') {
            $approveLokasi = null;
        }

        $pengguna->update([
            'role'                 => $validated['role'],
            'primary_lembaga_id'   => $primaryLembagaId,
            'lokasi_pondok'        => $approveLokasi,
            'is_active'            => true,
            'approval_status'      => 'approved',
            'approved_by'          => $authUser->id,
            'approved_at'          => now(),
            'approval_note'        => !empty($validated['approval_note']) ? trim((string) $validated['approval_note']) : null,
            'must_change_password' => false,
        ]);

        $pengguna->lembagas()->sync($lembagaIds);

        if ($selectedTemplate && is_array($selectedTemplate->permissions)) {
            $template = $selectedTemplate;
            $permissionsInput = [];
            foreach ($template->permissions as $menuCode => $actions) {
                if (!is_array($actions)) {
                    continue;
                }
                $permissionsInput[$menuCode] = [
                    'view'   => in_array('view', $actions, true),
                    'create' => in_array('create', $actions, true),
                    'edit'   => in_array('edit', $actions, true),
                    'delete' => in_array('delete', $actions, true),
                ];
            }
            $this->savePermissions($pengguna, $permissionsInput);
        }

        return redirect()->route('pengguna.index')
            ->with('success', 'Akun "' . $pengguna->name . '" berhasil disetujui dan sekarang sudah aktif.');
    }

    /**
     * Tolak pengajuan akun mandiri oleh Pengapprove yang ditunjuk
     */
    public function rejectRegistration(Request $request, User $pengguna)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        if (!$authUser || !$authUser->canApproveUserRegistrations()) {
            abort(403, 'Anda tidak ditunjuk sebagai pengapprove pendaftaran akun baru.');
        }

        $validated = $request->validate([
            'approval_note' => 'nullable|string|max:500',
        ]);

        $pengguna->update([
            'is_active'       => false,
            'approval_status' => 'rejected',
            'approved_by'     => $authUser->id,
            'approved_at'     => now(),
            'approval_note'   => !empty($validated['approval_note']) ? trim((string) $validated['approval_note']) : null,
        ]);

        return redirect()->route('pengguna.index')
            ->with('success', 'Pengajuan akun "' . $pengguna->name . '" telah ditolak.');
    }

    /**
     * Hapus pengguna
     */
    public function destroy(User $pengguna)
    {
        $this->ensureManagedUserInRoom(Auth::user(), $pengguna);
        if (Auth::id() === $pengguna->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $pengguna->delete();

        return redirect()->route('pengguna.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Reset kata sandi pengguna oleh Superadmin/Admin
     */
    public function resetPassword(Request $request, User $pengguna)
    {
        $this->ensureManagedUserInRoom(Auth::user(), $pengguna);
        $validated = $request->validate([
            'password' => 'required|string|min:8',
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min'      => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $pengguna->password = Hash::make($validated['password']);
        $pengguna->must_change_password = true;
        $pengguna->save();

        session()->flash('user_credentials', [
            'action'    => 'reset',
            'name'      => $pengguna->name,
            'email'     => $pengguna->email,
            'password'  => $validated['password'],
            'role'      => $pengguna->role,
            'login_url' => route('login'),
        ]);

        return redirect()->route('pengguna.index')->with('success', 'Kata sandi akun ' . $pengguna->name . ' berhasil direset.');
    }

    /**
     * Simpan matriks izin menu
     */
    private function savePermissions(User $user, array $permissionsInput): void
    {
        $menus = self::systemMenus();
        $legacyFallbackMap = User::legacyParentPermissionMap();

        $savedStates = [];

        foreach ($menus as $menuCode => $label) {
            if (array_key_exists($menuCode, $permissionsInput)) {
                $input = $permissionsInput[$menuCode] ?? [];
            } elseif (isset($legacyFallbackMap[$menuCode]) && array_key_exists($legacyFallbackMap[$menuCode], $permissionsInput)) {
                $input = $permissionsInput[$legacyFallbackMap[$menuCode]] ?? [];
            } else {
                $input = [];
            }

            $state = [
                'can_view'   => !empty($input['view']),
                'can_create' => !empty($input['create']),
                'can_edit'   => !empty($input['edit']),
                'can_delete' => !empty($input['delete']),
            ];

            $savedStates[$menuCode] = $state;

            UserPermission::updateOrCreate(
                [
                    'user_id'   => $user->id,
                    'menu_code' => $menuCode,
                ],
                $state
            );
        }

        // Sinkronisasi kode grup / parent agar tetap selaras dengan pilihan submenu
        foreach (User::groupPermissionChildrenMap() as $groupCode => $childCodes) {
            $groupState = [
                'can_view'   => false,
                'can_create' => false,
                'can_edit'   => false,
                'can_delete' => false,
            ];

            foreach ($childCodes as $childCode) {
                if (!empty($savedStates[$childCode]['can_view'])) {
                    $groupState['can_view'] = true;
                }
                if (!empty($savedStates[$childCode]['can_create'])) {
                    $groupState['can_create'] = true;
                }
                if (!empty($savedStates[$childCode]['can_edit'])) {
                    $groupState['can_edit'] = true;
                }
                if (!empty($savedStates[$childCode]['can_delete'])) {
                    $groupState['can_delete'] = true;
                }
            }

            UserPermission::updateOrCreate(
                [
                    'user_id'   => $user->id,
                    'menu_code' => $groupCode,
                ],
                $groupState
            );
        }

        $user->unsetRelation('permissions');
    }
}
