<?php

namespace App\Http\Middleware;

use App\Models\UserMenuVisit;
use App\Support\NavigationMenu;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackMenuVisit
{
    /**
     * Catat kunjungan halaman menu per akun secara ringan agar kartu "Sering Dibuka"
     * di Beranda selalu personal dan sinkron antar perangkat.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            !$request->isMethod('GET')
            || $request->ajax()
            || $request->expectsJson()
            || $request->boolean('live_search_json')
            || !$response->isSuccessful()
        ) {
            return $response;
        }

        $user = $request->user();
        if (!$user) {
            return $response;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if (
            $routeName === ''
            || str_starts_with($routeName, 'beranda')
            || str_starts_with($routeName, 'dashboard')
            || $routeName === 'menu.category'
            || str_contains($routeName, 'export')
            || str_contains($routeName, 'cetak')
            || str_contains($routeName, 'download')
            || str_contains($routeName, 'pdf')
            || str_contains($routeName, 'print')
            || str_contains($routeName, 'quick-search')
            || str_contains($routeName, 'switch-lembaga')
        ) {
            // Khusus dashboard-presensi (Monitor Live RFID) tetap boleh dicatat sebagai menu
            if ($routeName !== 'dashboard-presensi') {
                return $response;
            }
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return $response;
        }

        try {
            $menuKey = NavigationMenu::resolveActiveMenuKey($user);
            if (!$menuKey) {
                return $response;
            }

            $now = now();
            $updated = UserMenuVisit::where('user_id', $user->id)
                ->where('menu_key', $menuKey)
                ->update([
                    'visit_count' => DB::raw('visit_count + 1'),
                    'last_visited_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($updated === 0) {
                UserMenuVisit::create([
                    'user_id' => $user->id,
                    'menu_key' => $menuKey,
                    'visit_count' => 1,
                    'last_visited_at' => $now,
                ]);
            }
        } catch (\Throwable $e) {
            // Jangan pernah mengganggu respon halaman bila tabel belum termigrasi / lock sementara
        }

        return $response;
    }
}
