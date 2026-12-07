<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil pengguna: Biodata Diri & Kontak.
     */
    public function show()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load(['primaryLembaga', 'lembagas', 'mapelDiverifikasiBy']);

        $theme = $this->resolveTheme($user);

        // Ambil mata pelajaran yang disinkronkan langsung dari Plotting Mata Pelajaran sesuai room/lembaga user
        $scopedFormal = Lembaga::activeScopedFormal($user);
        $mapelQuery = \App\Models\MataPelajaran::orderBy('mata_pelajaran');
        if ($scopedFormal) {
            $mapelQuery->where('lembaga_id', $scopedFormal->id);
        } elseif (!$user->isYayasan()) {
            $formalIds = $user->accessibleLembagas()->filter(fn (Lembaga $l) => $l->isFormalSchool())->pluck('id')->all();
            if (!empty($formalIds)) {
                $mapelQuery->whereIn('lembaga_id', $formalIds);
            }
        }

        $daftarMapel = $mapelQuery
            ->pluck('mata_pelajaran')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        return view('profile', compact('user', 'theme', 'daftarMapel'));
    }

    /**
     * Perbarui data biodata diri & kontak mandiri oleh guru/pengurus.
     */
    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $normalizedName = User::normalizeLoginName((string) $request->input('name', ''));
        $request->merge([
            'name'  => $normalizedName,
            'email' => $request->filled('email') ? trim((string) $request->input('email')) : null,
        ]);

        $validated = $request->validate([
            'name'          => 'required|string|min:3|max:255',
            'email'         => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'foto'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'hapus_foto'    => 'nullable|boolean',
            'nip'           => 'nullable|string|max:50',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'tempat_lahir'  => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jabatan'       => 'nullable|string|max:100',
            'telepon'       => 'nullable|string|max:30',
            'alamat'        => 'nullable|string|max:1000',
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'name.min'           => 'Nama lengkap minimal 3 karakter.',
            'email.unique'       => 'Email sudah digunakan akun lain.',
            'email.email'        => 'Format email tidak valid.',
            'foto.image'         => 'File foto profil harus berupa gambar.',
            'foto.max'           => 'Ukuran foto profil maksimal 5MB.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
        ]);

        $duplicateName = User::where('id', '!=', $user->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($normalizedName, 'UTF-8')])
            ->exists();
        if ($duplicateName) {
            return back()
                ->withErrors(['name' => 'Nama lengkap ini sudah digunakan oleh akun lain.'])
                ->withInput();
        }

        if ($request->boolean('hapus_foto')) {
            if ($user->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->foto)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->foto);
            }
            $user->foto = null;
        }

        if ($request->hasFile('foto')) {
            if ($user->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->foto)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->foto);
            }
            $compressor = new \App\Services\ImageCompressor(maxDimension: 800, quality: 80);
            $user->foto = $compressor->store($request->file('foto'), 'avatars');
        }

        unset($validated['foto'], $validated['hapus_foto']);
        $user->fill($validated);
        $user->save();

        if ($user->isProfileComplete()) {
            $request->session()->forget('show_incomplete_profile_popup');
        }

        return redirect()->route('profile')->with('success', 'Biodata diri dan profil Anda berhasil diperbarui.');
    }

    /**
     * Ajukan registrasi mata pelajaran yang diampu oleh guru ke Yayasan (bisa 1 atau lebih mapel).
     */
    public function ajukanMapel(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $rawMapel = $request->input('mata_pelajaran');
        if (is_array($rawMapel)) {
            $items = array_values(array_unique(array_filter(array_map('trim', $rawMapel))));
            $mapelBaru = implode(', ', $items);
        } else {
            $items = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,|;]/', (string)$rawMapel)))));
            $mapelBaru = implode(', ', $items);
        }

        if (empty($mapelBaru)) {
            return redirect()->back()->withErrors(['mata_pelajaran' => 'Pilih setidaknya satu mata pelajaran yang diampu.']);
        }

        $user->mapel_diajukan = $mapelBaru;
        $user->mapel_status = 'menunggu';
        $user->mapel_catatan = $request->filled('catatan') ? trim($request->catatan) : null;
        $user->mapel_diajukan_at = now();
        $user->save();

        return redirect()->route('profile')->with('success', 'Pengajuan mata pelajaran "' . $mapelBaru . '" berhasil dikirim ke Yayasan. Silakan tunggu persetujuan dari pihak Yayasan.');
    }

    /**
     * Batalkan pengajuan mata pelajaran yang masih menunggu persetujuan.
     */
    public function batalAjukanMapel()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->mapel_status === 'menunggu') {
            $user->mapel_status = !empty($user->mata_pelajaran) ? 'disetujui' : 'belum_mengajukan';
            $user->mapel_diajukan = $user->mata_pelajaran;
            $user->save();

            return redirect()->route('profile')->with('success', 'Pengajuan mata pelajaran telah dibatalkan.');
        }

        return redirect()->route('profile');
    }

    /**
     * Tampilkan halaman Keamanan & Kata Sandi (Route /user).
     */
    public function security()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load(['primaryLembaga', 'lembagas']);

        $theme = $this->resolveTheme($user);

        return view('user-security', compact('user', 'theme'));
    }

    /**
     * Perbarui kata sandi akun di halaman /user.
     */
    public function updatePassword(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed',
        ], [
            'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required'                 => 'Kata sandi baru wajib diisi.',
            'password.min'                      => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->password = Hash::make($request->password);
        $user->must_change_password = false;
        $user->save();

        return redirect()->route('user')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Menentukan konfigurasi tema tombol berdasarkan lembaga aktif pengguna.
     * SMP: Biru Elektrik, SMA: Hijau Kelly, Pondok & Yayasan: Baby Blue.
     */
    private function resolveTheme(User $user): array
    {
        $currentLembaga = $user->currentLembaga();
        $kode = $currentLembaga ? $currentLembaga->kode : ($user->primaryLembaga ? $user->primaryLembaga->kode : 'pondok');

        return match ($kode) {
            'smp' => [
                'kode'      => 'smp',
                'name'      => 'SMP Al Muttaqin',
                'btn_class' => 'btn-theme-smp',
                'color'     => '#0052FF',
                'label'     => 'Biru Elektrik',
            ],
            'sma' => [
                'kode'      => 'sma',
                'name'      => 'SMA Al Muttaqin',
                'btn_class' => 'btn-theme-sma',
                'color'     => '#16A34A',
                'label'     => 'Hijau Kelly',
            ],
            'pondok' => [
                'kode'      => 'pondok',
                'name'      => 'Pondok Pesantren Al Muttaqin',
                'btn_class' => 'btn-theme-pondok',
                'color'     => '#38BDF8',
                'label'     => 'Baby Blue',
            ],
            default => [
                'kode'      => $kode,
                'name'      => $currentLembaga?->nama ?: 'Yayasan Pondok Pesantren Muttaqin',
                'btn_class' => 'btn-theme-yayasan',
                'color'     => '#38BDF8',
                'label'     => $currentLembaga?->nama_singkat ?: 'Baby Blue',
            ],
        };
    }
}
