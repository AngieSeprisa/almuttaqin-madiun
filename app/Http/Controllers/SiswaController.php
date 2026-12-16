<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Lembaga;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Support\PondokLokasi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    /**
     * Pastikan siswa berada di dalam room lembaga / lokasi pondok aktif (mencegah akses lintas lembaga & lintas lokasi).
     */
    protected function ensureSiswaInActiveRoom(Siswa $siswa): void
    {
        PondokLokasi::ensureSiswaAllowed($siswa, auth()->user(), 'Anda tidak memiliki akses ke data siswa lembaga/lokasi lain.');
    }

    /**
     * Menampilkan daftar siswa.
     */
    public function index(Request $request)
    {
        $pondokCtx = PondokLokasi::resolveContext(auth()->user());
        $scopedFormal = $pondokCtx['formal_lembaga'];
        $activeRoom = $scopedFormal ? $scopedFormal->kode : session('active_lembaga');
        $activeLokasi = $pondokCtx['single_lokasi'];
        $query = Siswa::query()
            ->with('pendaftaran')
            ->where(function ($q) {
                $q->whereNotIn('status', ['lulus', 'mutasi'])
                  ->orWhereNull('status');
            });

        // Filter berdasarkan ruang kerja / lokasi pondok aktif
        $query->forActiveContext(auth()->user());

        // Filter berdasarkan jenjang (hanya berlaku bila masih terdapat lebih dari 1 opsi jenjang)
        $allowedJenjangs = PondokLokasi::allowedJenjangOptions(auth()->user());
        if (!$scopedFormal && count($allowedJenjangs) > 1 && $request->filled('jenjang')) {
            $jenjang = trim((string) $request->jenjang);
            if (strcasecmp($jenjang, 'Reguler') === 0) {
                $query->where(function ($q) {
                    $q->whereRaw('LOWER(TRIM(jenjang)) = ?', ['reguler'])
                      ->orWhereHas('pendaftaran', fn ($p) => $p->whereRaw('LOWER(TRIM(jenjang)) = ?', ['reguler']));
                });
            } else {
                $aliases = array_map('strtolower', Lembaga::jenjangAliasesForRoom($jenjang));
                if (empty($aliases)) {
                    $aliases = [strtolower($jenjang)];
                }
                $query->where(function ($q) use ($aliases) {
                    $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(jenjang))'), $aliases)
                      ->orWhereHas('pendaftaran', function ($p) use ($aliases) {
                          $p->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(jenjang))'), $aliases);
                      });
                });
            }
        }

        // Filter berdasarkan kamar
        if ($request->filled('kamar')) {
            $query->where('kamar', $request->kamar);
        }

        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('kamar', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhereHas('pendaftaran', function ($p) use ($search) {
                      $p->where('nis', 'like', "%{$search}%")
                        ->orWhere('no_induk', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                  });
            });
        }

        $siswa = $query->latest('id')->get();

        // Ambil daftar unik kamar dari master kamars + data siswa sesuai lokasi aktif
        $kamars = Kamar::daftarNamaKamarAktif($activeLokasi);

        $jenjangList = $allowedJenjangs;

        return view('siswa', compact('siswa', 'activeRoom', 'kamars', 'jenjangList', 'scopedFormal', 'pondokCtx'));
    }

    /**
     * Menyimpan data siswa baru beserta pendaftaran otomatis.
     */
    public function store(Request $request)
    {
        $pondokCtx = PondokLokasi::resolveContext(auth()->user());
        $scopedFormal = $pondokCtx['formal_lembaga'];
        $defaultJenjang = PondokLokasi::defaultJenjang(auth()->user());
        $allowedJenjangs = PondokLokasi::allowedJenjangOptions(auth()->user());
        $isForcedSingleJenjang = $scopedFormal !== null || $pondokCtx['single_lokasi'] === PondokLokasi::RUSUN;

        $jenjangRules = ['nullable', 'string', 'max:50'];
        if (!$isForcedSingleJenjang) {
            $jenjangRules[] = Rule::in($allowedJenjangs);
        }

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nis'          => 'nullable|string|max:50',
            'jenjang'      => $jenjangRules,
            'kamar'        => 'required|string|max:100',
            'status'       => 'required|in:aktif,pulang,sakit',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'kamar.required'        => 'Kamar santri wajib diisi.',
            'status.required'       => 'Status santri wajib dipilih.',
            'status.in'             => 'Status santri tidak valid.',
        ]);

        // Kunci jenjang sesuai room formal aktif atau Rusun Santri (SMA)
        $jenjang = $isForcedSingleJenjang
            ? ($scopedFormal ? $scopedFormal->jenjang_key : $defaultJenjang)
            : ($validated['jenjang'] ?? $defaultJenjang);
        $cleanNis = isset($validated['nis']) && trim((string) $validated['nis']) !== ''
            ? trim((string) $validated['nis'])
            : null;

        $tahun = date('Y');
        $count = Pendaftaran::whereYear('created_at', $tahun)->count() + 1;
        $urut = str_pad($count, 4, '0', STR_PAD_LEFT);
        $panggilan = explode(' ', trim($validated['nama_lengkap']))[0] ?? 'Santri';

        $pendaftaran = Pendaftaran::create([
            'jenjang' => $jenjang,
            'no_induk' => "PSB-{$tahun}-{$urut}",
            'nis' => $cleanNis,
            'nik' => '3519' . rand(10, 99) . date('dmy') . rand(1000, 9999),
            'nama_lengkap' => $validated['nama_lengkap'],
            'nama_panggilan' => $panggilan,
            'tempat_lahir' => 'Kota Madiun',
            'tanggal_lahir' => '2008-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'anak_ke' => 1,
            'jumlah_saudara' => 2,
            'tinggal_bersama' => 'Orang Tua',
            'mulai_pengajian' => 'sejak kecil',
            'alamat_jalan' => 'Jl. Nogososro No. 26',
            'rt_rw' => '001/001',
            'desa_kelurahan' => 'Josenan',
            'kecamatan' => 'Taman',
            'kab_kota' => 'Kota Madiun',
            'kode_pos' => '63134',
            'provinsi' => 'Jawa Timur',
            'warga_negara' => 'Indonesia',
            'kelompok' => 'Bina Syarekah',
            'desa' => 'Mentawai',
            'daerah' => 'Madiun Kota',
            'pendidikan_terakhir' => 'SMP/MTs',
            'jurusan' => 'Reguler',
            'tahun_lulus' => '2023',
            'status_mondok' => 'Person',
            'pj_biaya_nama' => 'Orang Tua',
            'pj_biaya_hp' => '-',
            'penyakit_diderita' => 'Tidak Ada',
            'alergi' => '-',
            'gol_darah' => 'O',
            'tinggi_badan' => 165,
            'berat_badan' => 55,
            'ayah_nama' => 'Bapak ' . $panggilan,
            'ayah_status' => 'Hidup',
            'ayah_agama' => 'Islam',
            'ayah_wn' => 'Indonesia',
            'ayah_daerah' => 'Madiun Kota',
            'ayah_desa' => 'Mentawai',
            'ayah_kelompok' => 'Bina Syarekah',
            'ibu_nama' => 'Ibu ' . $panggilan,
            'ibu_status' => 'Hidup',
            'ibu_agama' => 'Islam',
            'ibu_wn' => 'Indonesia',
            'ibu_daerah' => 'Madiun Kota',
            'ibu_desa' => 'Mentawai',
            'ibu_kelompok' => 'Bina Syarekah',
            'berkas_akta' => true,
            'berkas_kk' => true,
            'berkas_ktp_ortu' => true,
            'berkas_surat_pernyataan' => true,
            'status_pendaftaran' => 'Diterima',
        ]);

        $validated['jenjang'] = $jenjang;
        $validated['nis'] = $cleanNis;
        $validated['pendaftaran_id'] = $pendaftaran->id;
        Siswa::create($validated);

        return redirect()->route('siswa')->with('success', 'Data siswa berhasil ditambahkan.');
    }

    /**
     * Dapatkan atau sinkronkan data pendaftaran dari data siswa.
     */
    protected function getOrCreatePendaftaran(Siswa $siswa): Pendaftaran
    {
        $pendaftaran = $siswa->pendaftaran;
        if (!$pendaftaran && !empty($siswa->pendaftaran_id)) {
            $pendaftaran = Pendaftaran::find($siswa->pendaftaran_id);
        }

        if (!$pendaftaran) {
            $pendaftaran = Pendaftaran::where('nama_lengkap', $siswa->nama_lengkap)->first();
            if ($pendaftaran) {
                $siswa->update(['pendaftaran_id' => $pendaftaran->id]);
            }
        }

        if (!$pendaftaran) {
            $tahun = date('Y');
            $count = Pendaftaran::whereYear('created_at', $tahun)->count() + 1;
            $urut = str_pad($count, 4, '0', STR_PAD_LEFT);
            $panggilan = explode(' ', trim($siswa->nama_lengkap))[0] ?? 'Santri';

            $pendaftaran = Pendaftaran::create([
                'jenjang' => $siswa->jenjang ?? 'Reguler',
                'no_induk' => "PSB-{$tahun}-{$urut}",
                'nis' => $siswa->getRawOriginal('nis'),
                'nik' => '3519' . str_pad($siswa->id % 99, 2, '0', STR_PAD_LEFT) . date('dmy') . rand(1000, 9999),
                'nama_lengkap' => $siswa->nama_lengkap,
                'nama_panggilan' => $panggilan,
                'tempat_lahir' => 'Kota Madiun',
                'tanggal_lahir' => '2008-01-01',
                'jenis_kelamin' => 'Laki-laki',
                'anak_ke' => 1,
                'jumlah_saudara' => 2,
                'tinggal_bersama' => 'Orang Tua',
                'mulai_pengajian' => 'sejak kecil',
                'alamat_jalan' => 'Jl. Nogososro No. 26',
                'rt_rw' => '001/001',
                'desa_kelurahan' => 'Josenan',
                'kecamatan' => 'Taman',
                'kab_kota' => 'Kota Madiun',
                'kode_pos' => '63134',
                'provinsi' => 'Jawa Timur',
                'warga_negara' => 'Indonesia',
                'kelompok' => 'Bina Syarekah',
                'desa' => 'Mentawai',
                'daerah' => 'Madiun Kota',
                'pendidikan_terakhir' => 'SMP/MTs',
                'status_mondok' => 'Person',
                'pj_biaya_nama' => 'Orang Tua',
                'pj_biaya_hp' => '-',
                'penyakit_diderita' => 'Tidak Ada',
                'alergi' => '-',
                'gol_darah' => 'O',
                'ayah_nama' => 'Bapak ' . $panggilan,
                'ayah_status' => 'Hidup',
                'ayah_agama' => 'Islam',
                'ayah_wn' => 'Indonesia',
                'ayah_daerah' => 'Madiun Kota',
                'ayah_desa' => 'Mentawai',
                'ayah_kelompok' => 'Bina Syarekah',
                'ibu_nama' => 'Ibu ' . $panggilan,
                'ibu_status' => 'Hidup',
                'ibu_agama' => 'Islam',
                'ibu_wn' => 'Indonesia',
                'ibu_daerah' => 'Madiun Kota',
                'ibu_desa' => 'Mentawai',
                'ibu_kelompok' => 'Bina Syarekah',
                'berkas_akta' => true,
                'berkas_kk' => true,
                'berkas_ktp_ortu' => true,
                'berkas_surat_pernyataan' => true,
                'status_pendaftaran' => 'Diterima',
            ]);

            $siswa->update(['pendaftaran_id' => $pendaftaran->id]);
        }

        return $pendaftaran;
    }

    /**
     * Menampilkan detail data siswa (membuka halaman View Pendaftaran santri secara penuh).
     */
    public function show($id)
    {
        $siswa = Siswa::findOrFail($id);
        $this->ensureSiswaInActiveRoom($siswa);

        if (request()->wantsJson()) {
            return response()->json($siswa);
        }

        $pendaftaran = $this->getOrCreatePendaftaran($siswa);

        return redirect()->route('pendaftaran.show', ['id' => $pendaftaran->id, 'from' => 'siswa']);
    }

    /**
     * Menampilkan tampilan formulir cetak santri (kertas A4 / print preview).
     */
    public function cetak($id)
    {
        $siswa = Siswa::findOrFail($id);
        $this->ensureSiswaInActiveRoom($siswa);

        if (request()->wantsJson()) {
            return response()->json($siswa);
        }

        $pendaftaran = $this->getOrCreatePendaftaran($siswa);

        return redirect()->route('pendaftaran.cetak', ['id' => $pendaftaran->id, 'from' => 'siswa', 'print' => 1]);
    }

    /**
     * Cetak Stiker Identitas Kepemilikan Santri (khusus Pondok, bukan lembaga formal).
     * Mendukung kombinasi kustom stiker ukuran besar (90x49 mm) dan kecil (44x23.5 mm)
     * dalam susunan lembar A4 (default: 10 besar + 4 kecil = 1 halaman penuh).
     */
    public function cetakIdentitas(Request $request, $id)
    {
        if (Lembaga::activeScopedFormal(auth()->user())) {
            abort(403, 'Cetak identitas hanya tersedia untuk Pondok.');
        }

        $siswa = Siswa::with('pendaftaran')->findOrFail($id);
        $this->ensureSiswaInActiveRoom($siswa);

        $pendaftaran = $siswa->pendaftaran;
        if (!$pendaftaran && !empty($siswa->pendaftaran_id)) {
            $pendaftaran = Pendaftaran::find($siswa->pendaftaran_id);
        }
        if (!$pendaftaran) {
            $pendaftaran = Pendaftaran::where('nama_lengkap', $siswa->nama_lengkap)->first();
        }

        if (!$request->has('besar') && !$request->has('kecil') && $request->has('jumlah')) {
            $jumlahBesar = max(1, min(40, (int) $request->query('jumlah', 10)));
            $jumlahKecil = 0;
        } else {
            $jumlahBesar = max(0, min(40, (int) $request->query('besar', 10)));
            $jumlahKecil = max(0, min(80, (int) $request->query('kecil', 4)));
            if ($jumlahBesar === 0 && $jumlahKecil === 0) {
                $jumlahBesar = 1;
            }
        }

        // Susun baris ke halaman A4 (tinggi cetak efektif 281mm dengan margin 8mm)
        // Baris besar: 2 stiker/baris (tinggi 49mm), baris kecil: 4 stiker/baris (tinggi 23.5mm), jarak antarbaris 2mm
        $rows = [];
        for ($sisa = $jumlahBesar; $sisa > 0; $sisa -= 2) {
            $rows[] = ['type' => 'besar', 'count' => min(2, $sisa), 'height' => 49.0];
        }
        for ($sisa = $jumlahKecil; $sisa > 0; $sisa -= 4) {
            $rows[] = ['type' => 'kecil', 'count' => min(4, $sisa), 'height' => 23.5];
        }

        $halaman = [];
        $currentPage = [];
        $currentHeight = 0.0;
        $rowGap = 2.0;
        $maxPageHeight = 281.0;

        foreach ($rows as $row) {
            $needed = ($currentHeight > 0 ? $rowGap : 0.0) + $row['height'];
            if (!empty($currentPage) && ($currentHeight + $needed) > $maxPageHeight) {
                $halaman[] = $currentPage;
                $currentPage = [$row];
                $currentHeight = $row['height'];
            } else {
                $currentPage[] = $row;
                $currentHeight += $needed;
            }
        }
        if (!empty($currentPage)) {
            $halaman[] = $currentPage;
        }

        $dash = fn ($v) => filled(trim((string) $v)) ? trim((string) $v) : '-';

        $stiker = [
            'nama'     => $siswa->nama_lengkap,
            'alamat'   => $dash($pendaftaran?->alamat_stiker),
            'kelompok' => $dash($pendaftaran?->kelompok),
            'daerah'   => $dash($pendaftaran?->daerah),
        ];

        return view('siswa.cetak-identitas', [
            'siswa'       => $siswa,
            'stiker'      => $stiker,
            'header'      => Lembaga::identitasStikerData(),
            'jumlahBesar' => $jumlahBesar,
            'jumlahKecil' => $jumlahKecil,
            'halaman'     => $halaman,
        ]);
    }

    /**
     * Menampilkan form edit data siswa (mengalihkan ke formulir pendaftaran).
     */
    public function edit($id)
    {
        $siswa = Siswa::findOrFail($id);
        $this->ensureSiswaInActiveRoom($siswa);

        if (request()->wantsJson()) {
            return response()->json($siswa);
        }

        $pendaftaran = $this->getOrCreatePendaftaran($siswa);

        return redirect()->route('pendaftaran.edit', ['id' => $pendaftaran->id, 'from' => 'siswa']);
    }

    /**
     * Memperbarui data siswa.
     */
    public function update(Request $request, $id)
    {
        $item = Siswa::findOrFail($id);
        $this->ensureSiswaInActiveRoom($item);

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nis'          => 'nullable|string|max:50',
            'kamar'        => 'required|string|max:100',
            'status'       => 'required|in:aktif,pulang,sakit',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'kamar.required'        => 'Kamar santri wajib diisi.',
            'status.required'       => 'Status santri wajib dipilih.',
            'status.in'             => 'Status santri tidak valid.',
        ]);

        if (array_key_exists('nis', $validated)) {
            $nisTrim = trim((string) ($validated['nis'] ?? ''));
            $validated['nis'] = $nisTrim !== '' ? $nisTrim : null;
        }

        $item->update($validated);

        if ($item->pendaftaran) {
            $pUpdate = ['nama_lengkap' => $item->nama_lengkap];
            if (array_key_exists('nis', $validated)) {
                $pUpdate['nis'] = $validated['nis'];
            }
            $item->pendaftaran->update($pUpdate);
        }

        return redirect()->route('siswa')->with('success', "Data siswa \"{$item->nama_lengkap}\" berhasil diperbarui.");
    }

    /**
     * Memperbarui NIS custom siswa secara langsung (terpisah dari nomor pendaftaran PSB/SPMB).
     */
    public function updateNis(Request $request, $id)
    {
        $siswa = Siswa::with('pendaftaran')->findOrFail($id);
        $this->ensureSiswaInActiveRoom($siswa);

        $validated = $request->validate([
            'nis' => 'nullable|string|max:50',
        ], [
            'nis.max' => 'NIS maksimal 50 karakter.',
        ]);

        $cleanNis = isset($validated['nis']) && trim((string) $validated['nis']) !== ''
            ? trim((string) $validated['nis'])
            : null;

        $siswa->update(['nis' => $cleanNis]);

        if ($siswa->pendaftaran) {
            $siswa->pendaftaran->update(['nis' => $cleanNis]);
        }

        $message = $cleanNis !== null
            ? "NIS siswa {$siswa->nama_lengkap} berhasil disimpan ({$cleanNis})."
            : "NIS siswa {$siswa->nama_lengkap} berhasil dikosongkan.";

        if ($request->wantsJson()) {
            return response()->json([
                'success'        => true,
                'message'        => $message,
                'nis'            => $cleanNis,
                'no_pendaftaran' => $siswa->no_pendaftaran,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Memperbarui UID kartu RFID santri (Pairing RFID).
     */
    public function updateRfid(Request $request, $id)
    {
        $siswa = Siswa::findOrFail($id);
        $this->ensureSiswaInActiveRoom($siswa);

        $validated = $request->validate([
            'rfid_uid' => 'nullable|string|max:32|unique:siswas,rfid_uid,' . $siswa->id,
        ], [
            'rfid_uid.unique' => 'UID RFID ini sudah terdaftar untuk santri lain!',
        ]);

        $rawUid = !empty($validated['rfid_uid']) ? trim($validated['rfid_uid']) : null;
        if ($rawUid) {
            $existing = NfcInputController::findSiswaByUid($rawUid, $siswa->id);
            if ($existing) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'message' => "UID RFID ini sudah terdaftar untuk santri {$existing->nama_lengkap}!",
                        'errors' => ['rfid_uid' => ["UID RFID ini sudah terdaftar untuk santri {$existing->nama_lengkap}!"]],
                    ], 422);
                }
                return redirect()->back()->withErrors(['rfid_uid' => "UID RFID ini sudah terdaftar untuk santri {$existing->nama_lengkap}!"]);
            }
        }
        $uid = $rawUid ? NfcInputController::toDecimal32($rawUid) : null;
        $siswa->update(['rfid_uid' => $uid]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kartu RFID santri {$siswa->nama_lengkap} berhasil diperbarui.",
                'rfid_uid' => $uid,
            ]);
        }

        return redirect()->back()->with('success', "Kartu RFID santri \"{$siswa->nama_lengkap}\" berhasil diperbarui.");
    }

    /**
     * Mengambil info kartu RFID yang terakhir di-tap (membantu pairing live).
     */
    public function lastRfidTap()
    {
        $path = '/tmp/rfid_last_tap.json';
        if (file_exists($path)) {
            $content = json_decode(file_get_contents($path), true);
            return response()->json($content);
        }

        return response()->json(['uid' => null]);
    }

    /**
     * Menghapus data siswa.
     */
    public function destroy($id)
    {
        $item = Siswa::findOrFail($id);
        $this->ensureSiswaInActiveRoom($item);
        $nama = $item->nama_lengkap;
        $item->delete();

        return redirect()->route('siswa')->with('success', "Data siswa \"{$nama}\" berhasil dihapus.");
    }
}
