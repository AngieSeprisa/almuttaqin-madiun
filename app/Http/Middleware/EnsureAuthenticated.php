<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticated
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Cek status aktif
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin yayasan.');
        }

        // Inisialisasi & validasi active_lembaga agar non-Yayasan tidak pernah berada di room tanpa akses
        $activeKode = $request->session()->get('active_lembaga');
        if (!$activeKode || !$user->hasAccessToLembaga($activeKode)) {
            $current = $user->currentLembaga();
            if ($current) {
                $request->session()->put('active_lembaga', $current->kode);
            }
        }

        // Inisialisasi & kunci active_lokasi_pondok untuk akun yang terikat ke 1 lokasi (Pondok / Rusun Santri)
        $lockedLokasi = $user->lockedPondokLokasi();
        if ($lockedLokasi !== null) {
            $request->session()->put('active_lokasi_pondok', $lockedLokasi);
        } else {
            $sessionLokasi = \App\Support\PondokLokasi::normalize($request->session()->get('active_lokasi_pondok'), true);
            if ($sessionLokasi === null) {
                $request->session()->put('active_lokasi_pondok', \App\Support\PondokLokasi::SEMUA);
            }
        }

        return $next($request);
    }
}
