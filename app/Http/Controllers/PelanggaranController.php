<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\Pelanggaran;
use App\Models\Siswa;
use App\Support\PondokLokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PelanggaranController extends Controller
{
    protected function shouldScopeSiswa(): bool
    {
        $ctx = PondokLokasi::resolveContext(auth()->user());

        return $ctx['room_type'] !== 'yayasan' || $ctx['lokasi_pondok'] !== null;
    }

    protected function ensureSiswaInRoom(?int $siswaId): void
    {
        if (!$this->shouldScopeSiswa()) {
            return;
        }

        $siswa = $siswaId ? Siswa::find($siswaId) : null;
        PondokLokasi::ensureSiswaAllowed($siswa, auth()->user(), 'Anda tidak memiliki akses ke data pelanggaran siswa lembaga/lokasi lain.');
    }

    /**
     * Halaman Input Pelanggaran.
     */
    public function input()
    {
        $daftarSiswa = Siswa::query()
            ->with('kelasPengajian')
            ->forActiveContext(auth()->user())
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['keluar', 'lulus', 'alumni', 'nonaktif', 'ditolak', 'Ditolak', 'Lulus', 'mutasi', 'Mutasi']);
            })
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'kelas', 'jenjang', 'kelas_pengajian_id']);

        return view('pelanggaran.input', compact('daftarSiswa'));
    }

    /**
     * Simpan data pelanggaran baru (mendukung 1 siswa atau banyak siswa sekaligus,
     * masing-masing tersimpan sebagai baris tersendiri di tabel pelanggarans).
     */
    public function store(Request $request)
    {
        $rawIds = $request->input('siswa_ids', []);
        if (!is_array($rawIds)) {
            $rawIds = ($rawIds !== null && $rawIds !== '') ? [$rawIds] : [];
        }
        if (empty($rawIds) && $request->filled('siswa_id')) {
            $rawIds = [$request->input('siswa_id')];
        }

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            fn (int $id) => $id > 0
        )));

        $request->merge(['siswa_ids' => $cleanIds]);

        $validated = $request->validate([
            'siswa_ids'   => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['required', 'integer', 'exists:siswas,id'],
            'pelanggaran' => ['required', 'string', 'max:2000'],
        ], [
            'siswa_ids.required'   => 'Pilih minimal satu nama siswa.',
            'siswa_ids.min'        => 'Pilih minimal satu nama siswa.',
            'siswa_ids.*.exists'   => 'Salah satu siswa yang dipilih tidak ditemukan.',
            'pelanggaran.required' => 'Pelanggaran wajib diisi.',
        ]);

        foreach ($validated['siswa_ids'] as $siswaId) {
            $this->ensureSiswaInRoom((int) $siswaId);
        }

        $siswasById = Siswa::with('kelasPengajian')
            ->whereIn('id', $validated['siswa_ids'])
            ->get()
            ->keyBy('id');

        $pelanggaranText = trim($validated['pelanggaran']);
        $creatorId = Auth::id();
        $savedCount = 0;

        DB::transaction(function () use ($validated, $siswasById, $pelanggaranText, $creatorId, &$savedCount) {
            foreach ($validated['siswa_ids'] as $siswaId) {
                $siswa = $siswasById->get((int) $siswaId);
                if (!$siswa) {
                    continue;
                }

                Pelanggaran::create([
                    'siswa_id'    => $siswa->id,
                    'nama_siswa'  => $siswa->nama_lengkap,
                    'kelas'       => $siswa->kelas_tampil,
                    'pelanggaran' => $pelanggaranText,
                    'created_by'  => $creatorId,
                ]);
                $savedCount++;
            }
        });

        $msg = $savedCount > 1
            ? "Data pelanggaran berhasil disimpan untuk {$savedCount} siswa."
            : 'Data pelanggaran berhasil disimpan.';

        return redirect()->route('pelanggaran.input')
            ->with('success', $msg);
    }

    /**
     * Halaman Rekap Pelanggaran.
     */
    public function rekap(Request $request)
    {
        $needsScope = $this->shouldScopeSiswa();
        $query = Pelanggaran::query()->with('siswa');

        if ($needsScope) {
            $query->whereHas('siswa', fn ($s) => $s->forActiveContext(auth()->user()));
        }

        $kelasQuery = Pelanggaran::query()
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->where('kelas', '!=', '-');
        if ($needsScope) {
            $kelasQuery->whereHas('siswa', fn ($s) => $s->forActiveContext(auth()->user()));
        }
        $kelasList = $kelasQuery->distinct()->orderBy('kelas')->pluck('kelas');

        if ($request->filled('kelas')) {
            $query->where('kelas', trim((string) $request->kelas));
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('nama_siswa', 'like', "%{$s}%")
                  ->orWhere('kelas', 'like', "%{$s}%")
                  ->orWhere('pelanggaran', 'like', "%{$s}%");
            });
        }

        $pelanggarans = \App\Support\TablePagination::paginate($query->latest('created_at')->latest('id'), $request);

        return view('pelanggaran.rekap', compact('pelanggarans', 'kelasList'));
    }

    /**
     * Perbarui data pelanggaran dari halaman Rekap Pelanggaran.
     */
    public function update(Request $request, Pelanggaran $pelanggaran)
    {
        $this->ensureSiswaInRoom($pelanggaran->siswa_id);

        $validated = $request->validate([
            'pelanggaran' => ['required', 'string', 'max:2000'],
        ], [
            'pelanggaran.required' => 'Pelanggaran wajib diisi.',
        ]);

        $pelanggaran->update([
            'pelanggaran' => trim($validated['pelanggaran']),
        ]);

        return redirect()->back()
            ->with('success', 'Data pelanggaran berhasil diperbarui.');
    }

    /**
     * Hapus data pelanggaran dari halaman Rekap Pelanggaran.
     */
    public function destroy(Pelanggaran $pelanggaran)
    {
        $this->ensureSiswaInRoom($pelanggaran->siswa_id);

        $pelanggaran->delete();

        return redirect()->back()
            ->with('success', 'Data pelanggaran berhasil dihapus.');
    }
}
