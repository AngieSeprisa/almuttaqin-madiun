<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        return view('auth.login');
    }

    /**
     * Tampilkan halaman pendaftaran akun mandiri
     */
    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('beranda');
        }

        $lembagas = Lembaga::where('is_active', true)
            ->whereRaw("LOWER(TRIM(COALESCE(kode, ''))) != 'yayasan'")
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('auth.register', compact('lembagas'));
    }

    /**
     * Proses pendaftaran akun mandiri oleh pengguna baru (menunggu persetujuan Admin Yayasan)
     */
    public function register(Request $request)
    {
        $normalizedName = User::normalizeLoginName((string) $request->input('name', ''));
        $request->merge([
            'name'    => $normalizedName,
            'jabatan' => $request->filled('jabatan') ? trim((string) $request->input('jabatan')) : null,
            'telepon' => $request->filled('telepon') ? trim((string) $request->input('telepon')) : null,
        ]);

        $validated = $request->validate([
            'name'       => 'required|string|min:3|max:255',
            'password'   => 'required|string|min:8|confirmed',
            'jabatan'    => 'nullable|string|max:100',
            'telepon'    => 'nullable|string|max:30',
            'lembagas'   => 'required|array|min:1',
            'lembagas.*' => [
                'integer',
                Rule::exists('lembagas', 'id')
                    ->where('is_active', true)
                    ->where(fn ($q) => $q->whereRaw("LOWER(TRIM(COALESCE(kode, ''))) != 'yayasan'")),
            ],
        ], [
            'name.required'      => 'Nama lengkap wajib diisi sebagai ID akun Anda.',
            'name.min'           => 'Nama lengkap minimal 3 karakter.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'lembagas.required'  => 'Pilih minimal satu lembaga.',
            'lembagas.min'       => 'Pilih minimal satu lembaga.',
            'lembagas.*.exists'  => 'Salah satu lembaga yang dipilih tidak valid atau tidak aktif.',
        ]);

        $lembagaIds = array_values(array_unique(array_map('intval', $validated['lembagas'])));

        // Cek keunikan Nama Lengkap secara case-insensitive
        $existingUser = User::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($normalizedName, 'UTF-8')])->first();
        if ($existingUser && !$existingUser->isRejectedApproval()) {
            return back()
                ->withErrors([
                    'name' => $existingUser->isPendingApproval()
                        ? 'Nama lengkap ini sudah terdaftar dan sedang menunggu persetujuan Admin Yayasan.'
                        : 'Nama lengkap ini sudah digunakan oleh akun lain. Silakan gunakan nama lengkap yang berbeda atau masuk ke akun Anda.',
                ])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        if ($existingUser && $existingUser->isRejectedApproval()) {
            // Izinkan pendaftar yang sebelumnya ditolak mengajukan ulang dengan nama lengkap yang sama
            $existingUser->update([
                'name'                 => $normalizedName,
                'password'             => Hash::make($validated['password']),
                'role'                 => 'guru',
                'jabatan'              => $validated['jabatan'] ?? null,
                'telepon'              => $validated['telepon'] ?? null,
                'primary_lembaga_id'   => $lembagaIds[0] ?? null,
                'is_active'            => false,
                'approval_status'      => 'pending',
                'approved_by'          => null,
                'approved_at'          => null,
                'approval_note'        => null,
                'must_change_password' => false,
            ]);
            $user = $existingUser;
        } else {
            $user = User::create([
                'name'                 => $normalizedName,
                'email'                => null,
                'password'             => Hash::make($validated['password']),
                'role'                 => 'guru',
                'jabatan'              => $validated['jabatan'] ?? null,
                'telepon'              => $validated['telepon'] ?? null,
                'primary_lembaga_id'   => $lembagaIds[0] ?? null,
                'is_active'            => false,
                'approval_status'      => 'pending',
                'must_change_password' => false,
            ]);
        }

        $user->lembagas()->sync($lembagaIds);

        return redirect()
            ->route('login')
            ->with('register_success', 'Pendaftaran akun untuk "' . $user->name . '" berhasil dikirim. Mohon tunggu persetujuan dari Admin Yayasan yang ditunjuk sebelum masuk ke aplikasi.');
    }

    /**
     * Proses autentikasi login (menerima Nama Lengkap case-insensitive ATAU Email untuk akun lama)
     */
    public function login(Request $request)
    {
        $rawIdentifier = trim((string) ($request->input('login') ?? $request->input('email') ?? ''));
        $request->merge(['login' => $rawIdentifier]);

        $request->validate([
            'login'    => 'required|string|max:255',
            'password' => 'required',
        ], [
            'login.required'    => 'Nama lengkap atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');
        $user = User::findByLoginIdentifier($rawIdentifier);

        if ($user && Hash::check((string) $request->input('password'), (string) $user->password)) {
            if ($user->isPendingApproval()) {
                return back()->withErrors([
                    'login' => 'Akun Anda sedang menunggu persetujuan dari Admin Yayasan yang ditunjuk. Silakan hubungi pengurus atau coba kembali setelah disetujui.',
                ])->onlyInput('login', 'email');
            }

            if ($user->isRejectedApproval()) {
                $reason = filled($user->approval_note)
                    ? ' Alasan: ' . trim((string) $user->approval_note) . '.'
                    : '';

                return back()->withErrors([
                    'login' => 'Pengajuan akun Anda ditolak oleh Admin Yayasan.' . $reason . ' Anda dapat mengajukan pendaftaran ulang melalui menu Daftar Akun Baru.',
                ])->onlyInput('login', 'email');
            }

            if (!$user->is_active) {
                return back()->withErrors([
                    'login' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi pengurus yayasan.',
                ])->onlyInput('login', 'email');
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();

            if (!$user->isProfileComplete()) {
                $request->session()->put('show_incomplete_profile_popup', true);
            } else {
                $request->session()->forget('show_incomplete_profile_popup');
            }

            // Atur active_lembaga pertama kali login
            $currentLembaga = $user->currentLembaga();
            if ($currentLembaga) {
                $request->session()->put('active_lembaga', $currentLembaga->kode);
            }

            // Atur active_lokasi_pondok awal sesuai lokasi akun (terkunci untuk Pondok/Rusun, 'semua' untuk Yayasan/lintas lokasi)
            $request->session()->put(
                'active_lokasi_pondok',
                $user->lockedPondokLokasi() ?? \App\Support\PondokLokasi::SEMUA
            );

            return redirect()->intended(route('beranda'))->with('success', 'Selamat datang, ' . $user->name);
        }

        return back()->withErrors([
            'login' => 'Nama lengkap / email atau kata sandi tidak sesuai.',
        ])->onlyInput('login', 'email');
    }

    /**
     * Keluar dari sesi (Logout)
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }

    /**
     * Beralih ruang kerja lembaga (Switch Room)
     */
    public function switchLembaga(Request $request, string $kode)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $lembaga = Lembaga::where('kode', $kode)->where('is_active', true)->first();
        if (!$lembaga) {
            return back()->with('error', 'Lembaga tidak ditemukan.');
        }

        if (!$user->hasAccessToLembaga($kode)) {
            return back()->with('error', 'Anda tidak memiliki hak akses ke ruang kerja ' . $lembaga->nama);
        }

        $request->session()->put('active_lembaga', $kode);

        // Jika berpindah ke room Yayasan dan akun tidak terkunci lokasi, reset filter lokasi ke semua agar overview yayasan lengkap
        if (strtolower(trim($kode)) === 'yayasan' && $user->lockedPondokLokasi() === null) {
            $request->session()->put('active_lokasi_pondok', \App\Support\PondokLokasi::SEMUA);
        }

        return back()->with('success', 'Beralih ke ruang kerja: ' . $lembaga->nama);
    }

    /**
     * Beralih tampilan lokasi pondok (Semua Lokasi / Pondok / Rusun Santri)
     * khusus untuk akun Yayasan atau pengurus lintas-lokasi.
     */
    public function switchLokasiPondok(Request $request, string $lokasi)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $normalized = \App\Support\PondokLokasi::normalize($lokasi, true);
        if (!in_array($normalized, [\App\Support\PondokLokasi::SEMUA, \App\Support\PondokLokasi::PONDOK, \App\Support\PondokLokasi::RUSUN], true)) {
            return back()->with('error', 'Lokasi pondok tidak valid.');
        }

        if (!$user->canAccessPondokLokasi($normalized)) {
            abort(403, 'Akun Anda hanya memiliki akses untuk lokasi ' . \App\Support\PondokLokasi::shortLabel($user->lockedPondokLokasi()) . '.');
        }

        $request->session()->put('active_lokasi_pondok', $normalized);

        return back()->with('success', 'Menampilkan lokasi: ' . \App\Support\PondokLokasi::detailLabel($normalized));
    }
}
