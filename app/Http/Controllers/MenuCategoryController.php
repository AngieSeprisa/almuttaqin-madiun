<?php

namespace App\Http\Controllers;

use App\Support\NavigationMenu;
use Illuminate\Http\Request;

class MenuCategoryController extends Controller
{
    /**
     * Tampilkan halaman daftar ikon menu berdasarkan kategori terpilih.
     */
    public function show(Request $request, string $kategori)
    {
        $pageData = NavigationMenu::categoryPageData($request->user(), $kategori);

        if ($pageData === null) {
            return redirect()->route('beranda');
        }

        return view('menu.category', [
            'categoryPage' => $pageData,
        ]);
    }
}
