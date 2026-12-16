<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Siswa;
use App\Models\User;
use App\Support\PondokLokasi;
use Illuminate\Http\Request;

class PlottingWaliKamarController extends Controller
{
    public function index(Request $request)
    {
        $pondokCtx = PondokLokasi::resolveContext(auth()->user());
        $activeLokasi = PondokLokasi::activePondokScopeLokasi(auth()->user());

        $kamarsQuery = Kamar::with('waliKamarUser')
            ->active()
            ->forLokasiPondok($activeLokasi)
            ->orderBy('urutan')
            ->orderBy('nama_kamar');

        $search = trim((string) $request->get('search', ''));
        if ($search !== '') {
            $kamarsQuery->where(function ($q) use ($search) {
                $q->where('nama_kamar', 'like', "%{$search}%")
                  ->orWhere('wali_kamar', 'like', "%{$search}%")
                  ->orWhere('jabatan_wali_kamar', 'like', "%{$search}%")
                  ->orWhereHas('waliKamarUser', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $kamars = $kamarsQuery->get();

        // Hitung jumlah santri aktif penghuni tiap kamar
        $santris = Siswa::masihTerdaftar()
            ->forLokasiPondok($activeLokasi ?: PondokLokasi::SEMUA)
            ->get(['id', 'kamar']);

        $penghuniCounts = [];
        foreach ($kamars as $kamar) {
            $penghuniCounts[$kamar->id] = $santris->filter(
                fn (Siswa $s) => PlottingKamarController::isSameKamar($s->kamar, $kamar->nama_kamar)
            )->count();
        }

        // Daftar kandidat akun Wali Kamar / Pamong (pengurus/guru/musyrif aktif pada lokasi pondok terkait)
        $kandidatQuery = User::query()
            ->where('is_active', true)
            ->whereNotIn('role', ['siswa', 'santri', 'wali']);

        if ($activeLokasi !== null) {
            $kandidatQuery->forLokasiPondok($activeLokasi, true);
        }

        $kandidatUsers = $kandidatQuery->orderBy('name')->get(['id', 'name', 'username', 'role', 'lokasi_pondok']);

        $totalTerplotting = $kamars->filter(fn (Kamar $k) => $k->resolved_wali_nama !== '')->count();

        return view('plotting-wali-kamar.index', [
            'kamars'           => $kamars,
            'penghuniCounts'   => $penghuniCounts,
            'kandidatUsers'    => $kandidatUsers,
            'search'           => $search,
            'pondokCtx'        => $pondokCtx,
            'activeLokasi'     => $activeLokasi,
            'totalTerplotting' => $totalTerplotting,
        ]);
    }

    public function update(Request $request, Kamar $kamar)
    {
        PondokLokasi::ensureRecordLokasiAllowed($kamar->lokasi_pondok, auth()->user(), 'kamar', false);

        $validated = $request->validate([
            'wali_kamar_user_id' => 'nullable|integer|exists:users,id',
            'wali_kamar'         => 'nullable|string|max:120',
            'jabatan_wali_kamar' => 'nullable|string|max:100',
        ]);

        $userId = !empty($validated['wali_kamar_user_id']) ? (int) $validated['wali_kamar_user_id'] : null;
        $waliNamaManual = trim((string) ($validated['wali_kamar'] ?? ''));
        $jabatan = trim((string) ($validated['jabatan_wali_kamar'] ?? ''));

        $resolvedNama = $waliNamaManual;
        if ($userId !== null) {
            $pickedUser = User::find($userId);
            if ($pickedUser) {
                $activeLokasi = PondokLokasi::activePondokScopeLokasi(auth()->user());
                if ($activeLokasi !== null && !$pickedUser->canAccessPondokLokasi($activeLokasi)) {
                    abort(403, 'Akun wali kamar yang dipilih bukan bagian dari lokasi pondok aktif.');
                }
                if ($resolvedNama === '') {
                    $resolvedNama = trim((string) $pickedUser->name);
                }
            }
        }

        $kamar->update([
            'wali_kamar_user_id' => $userId,
            'wali_kamar'         => $resolvedNama !== '' ? $resolvedNama : null,
            'jabatan_wali_kamar' => $jabatan !== '' ? $jabatan : null,
        ]);

        $kamar->load('waliKamarUser');
        $message = "Wali kamar untuk {$kamar->display_name} berhasil diperbarui.";

        if ($request->wantsJson()) {
            return response()->json([
                'success'            => true,
                'message'            => $message,
                'kamar_id'           => $kamar->id,
                'wali_kamar_user_id' => $kamar->wali_kamar_user_id,
                'wali_kamar'         => $kamar->resolved_wali_nama,
                'jabatan_wali_kamar' => $kamar->resolved_wali_jabatan,
            ]);
        }

        return redirect()->route('plotting-wali-kamar.index')->with('success', $message);
    }
}
