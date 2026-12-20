<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PerizinanSambangEvent;
use App\Models\Siswa;
use App\Support\PondokLokasi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PerizinanController extends Controller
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
        PondokLokasi::ensureSiswaAllowed($siswa, auth()->user(), 'Anda tidak memiliki akses ke data perizinan siswa lembaga/lokasi lain.');
    }

    /**
     * Tampilkan halaman perizinan sambang siswa.
     */
    public function sambang(Request $request)
    {
        $needsScope = $this->shouldScopeSiswa();
        $activeLokasi = PondokLokasi::activePondokScopeLokasi(auth()->user());
        $query = PerizinanSambang::query()->with(['siswa', 'event']);
        if ($needsScope) {
            $query->whereHas('siswa', fn ($s) => $s->forActiveContext(auth()->user()));
        }
        $today = Carbon::today()->toDateString();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kamar', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'melewati_batas') {
                $query->where('status', 'sambang')
                      ->where('tanggal_kembali', '<', $today);
            } elseif ($status === 'sambang') {
                $query->where('status', 'sambang')
                      ->where('tanggal_kembali', '>=', $today);
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('kamar')) {
            $query->where('kamar', $request->kamar);
        }

        if ($request->filled('event_id')) {
            if ($request->event_id === '__regular__') {
                $query->whereNull('event_id');
            } else {
                $query->where('event_id', (int) $request->event_id);
            }
        }

        $perizinan = $query->latest('id')->get();

        // Daftar Event Perizinan Massal sesuai lokasi aktif (untuk tombol header & filter)
        $events = PerizinanSambangEvent::query()
            ->forLokasiPondok($activeLokasi)
            ->orderByDesc('is_active')
            ->latest('id')
            ->get();
        $activeEventCount = $events->where('is_active', true)->count();

        // Ambil daftar kamar unik (discope ke room & lokasi aktif)
        $kamarsQuery = PerizinanSambang::whereNotNull('kamar')->where('kamar', '!=', '');
        if ($needsScope) {
            $kamarsQuery->whereHas('siswa', fn ($s) => $s->forActiveContext(auth()->user()));
        }
        $kamars = $kamarsQuery->distinct()->orderBy('kamar')->pluck('kamar');

        // Ambil daftar siswa sesuai room & lokasi aktif
        $daftarSiswa = Siswa::orderBy('nama_lengkap', 'asc')
            ->forActiveContext(auth()->user())
            ->get(['id', 'nama_lengkap', 'kamar', 'status']);

        return view('perizinan.sambang', compact('perizinan', 'daftarSiswa', 'today', 'kamars', 'events', 'activeEventCount'));
    }

    /**
     * Tampilkan formulir halaman tersendiri untuk input perizinan sambang.
     */
    public function createSambang()
    {
        $daftarSiswa = Siswa::orderBy('nama_lengkap', 'asc')
            ->forActiveContext(auth()->user())
            ->get(['id', 'nama_lengkap', 'kamar', 'status']);
        $today = Carbon::today()->toDateString();

        return view('perizinan.sambang_create', compact('daftarSiswa', 'today'));
    }

    /**
     * Simpan perizinan sambang baru.
     * Mengubah status siswa dari aktif menjadi pulang.
     */
    public function storeSambang(Request $request)
    {
        $validated = $request->validate([
            'siswa_id'        => 'required|exists:siswas,id',
            'tanggal_mulai'   => 'required|date',
            'tanggal_kembali' => 'required|date|after_or_equal:tanggal_mulai',
            'keterangan'      => 'nullable|string|max:500',
        ], [
            'siswa_id.required'              => 'Silakan pilih siswa yang mengajukan izin.',
            'siswa_id.exists'                => 'Data siswa tidak valid.',
            'tanggal_mulai.required'         => 'Tanggal mulai sambang wajib diisi.',
            'tanggal_kembali.required'       => 'Tanggal estimasi kembali wajib diisi.',
            'tanggal_kembali.after_or_equal' => 'Tanggal estimasi kembali tidak boleh sebelum tanggal mulai sambang.',
        ]);

        $this->ensureSiswaInRoom((int) $validated['siswa_id']);
        $siswa = Siswa::findOrFail($validated['siswa_id']);

        PerizinanSambang::create([
            'siswa_id'        => $siswa->id,
            'nama'            => $siswa->nama_lengkap,
            'kamar'           => $siswa->kamar ?: '-',
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
            'keterangan'      => $validated['keterangan'] ?? null,
            'status'          => 'sambang',
        ]);

        // Perbarui status siswa menjadi pulang
        $siswa->update(['status' => 'pulang']);

        return redirect()->route('perizinan.sambang')
            ->with('success', 'Perizinan sambang untuk ' . $siswa->nama_lengkap . ' berhasil disimpan. Status siswa telah diperbarui menjadi Pulang.');
    }

    /**
     * Tandai siswa sudah kembali dari sambang.
     * Mengubah status perizinan menjadi sudah_kembali dan status siswa menjadi aktif.
     */
    public function kembaliSambang($id)
    {
        $sambang = PerizinanSambang::findOrFail($id);
        $this->ensureSiswaInRoom($sambang->siswa_id);
        $sambang->update(['status' => 'sudah_kembali']);

        if ($sambang->siswa_id) {
            Siswa::where('id', $sambang->siswa_id)->update(['status' => 'aktif']);
        }

        return redirect()->route('perizinan.sambang')
            ->with('success', 'Santri ' . $sambang->nama . ' telah ditandai Sudah Kembali. Status siswa kembali Aktif.');
    }

    /**
     * Perbarui data perizinan sambang (modal edit).
     */
    public function updateSambang(Request $request, $id)
    {
        $sambang = PerizinanSambang::findOrFail($id);
        $this->ensureSiswaInRoom($sambang->siswa_id);

        $validated = $request->validate([
            'tanggal_mulai'   => 'required|date',
            'tanggal_kembali' => 'required|date|after_or_equal:tanggal_mulai',
            'status'          => 'required|in:sambang,sudah_kembali,melewati_batas',
            'keterangan'      => 'nullable|string|max:500',
        ]);

        $sambang->update([
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
            'status'          => $validated['status'],
            'keterangan'      => $validated['keterangan'] ?? null,
        ]);

        // Sinkronkan status siswa jika status perizinan berubah
        if ($sambang->siswa_id) {
            if ($validated['status'] === 'sudah_kembali') {
                Siswa::where('id', $sambang->siswa_id)->update(['status' => 'aktif']);
            } elseif ($validated['status'] === 'sambang' || $validated['status'] === 'melewati_batas') {
                Siswa::where('id', $sambang->siswa_id)->update(['status' => 'pulang']);
            }
        }

        return redirect()->route('perizinan.sambang')
            ->with('success', 'Data perizinan sambang santri ' . $sambang->nama . ' berhasil diperbarui.');
    }

    /**
     * Hapus data perizinan sambang.
     */
    public function destroySambang($id)
    {
        $sambang = PerizinanSambang::findOrFail($id);
        $this->ensureSiswaInRoom($sambang->siswa_id);
        $nama = $sambang->nama;
        $siswaId = $sambang->siswa_id;
        $sambang->delete();

        if ($siswaId) {
            $hasOtherActive = PerizinanSambang::where('siswa_id', $siswaId)
                ->where('status', '!=', 'sudah_kembali')
                ->exists();
            if (!$hasOtherActive) {
                Siswa::where('id', $siswaId)->where('status', 'pulang')->update(['status' => 'aktif']);
            }
        }

        return redirect()->route('perizinan.sambang')
            ->with('success', 'Data perizinan sambang ' . $nama . ' berhasil dihapus.');
    }

    /**
     * Tampilkan halaman perizinan sakit siswa.
     */
    public function sakit(Request $request)
    {
        $needsScope = $this->shouldScopeSiswa();
        $query = PerizinanSakit::query()->with('siswa');
        if ($needsScope) {
            $query->whereHas('siswa', fn ($s) => $s->forActiveContext(auth()->user()));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kamar', 'like', "%{$search}%")
                  ->orWhere('sakit', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('kamar')) {
            $query->where('kamar', $request->kamar);
        }

        $perizinan = $query->latest('id')->get();

        // Ambil daftar kamar unik (discope ke room & lokasi aktif)
        $kamarsQuery = PerizinanSakit::whereNotNull('kamar')->where('kamar', '!=', '');
        if ($needsScope) {
            $kamarsQuery->whereHas('siswa', fn ($s) => $s->forActiveContext(auth()->user()));
        }
        $kamars = $kamarsQuery->distinct()->orderBy('kamar')->pluck('kamar');

        // Ambil daftar siswa sesuai room & lokasi aktif
        $daftarSiswa = Siswa::orderBy('nama_lengkap', 'asc')
            ->forActiveContext(auth()->user())
            ->get(['id', 'nama_lengkap', 'kamar', 'status']);
        $today = Carbon::today()->toDateString();

        return view('perizinan.sakit', compact('perizinan', 'daftarSiswa', 'today', 'kamars'));
    }

    /**
     * Tampilkan formulir halaman tersendiri untuk input perizinan sakit.
     */
    public function createSakit()
    {
        $daftarSiswa = Siswa::orderBy('nama_lengkap', 'asc')
            ->forActiveContext(auth()->user())
            ->get(['id', 'nama_lengkap', 'kamar', 'status']);
        $today = Carbon::today()->toDateString();

        return view('perizinan.sakit_create', compact('daftarSiswa', 'today'));
    }

    /**
     * Simpan perizinan sakit baru.
     * Mengubah status siswa menjadi sakit.
     */
    public function storeSakit(Request $request)
    {
        $validated = $request->validate([
            'siswa_id'      => 'required|exists:siswas,id',
            'tanggal_sakit' => 'required|date',
            'sakit'         => 'required|string|max:255',
            'keterangan'    => 'nullable|string|max:500',
        ], [
            'siswa_id.required'      => 'Silakan pilih siswa yang sakit.',
            'siswa_id.exists'        => 'Data siswa tidak valid.',
            'tanggal_sakit.required' => 'Tanggal sakit wajib diisi.',
            'sakit.required'         => 'Keluhan / jenis penyakit wajib diisi.',
        ]);

        $this->ensureSiswaInRoom((int) $validated['siswa_id']);
        $siswa = Siswa::findOrFail($validated['siswa_id']);

        PerizinanSakit::create([
            'siswa_id'      => $siswa->id,
            'nama'          => $siswa->nama_lengkap,
            'kamar'         => $siswa->kamar ?: '-',
            'tanggal_sakit' => $validated['tanggal_sakit'],
            'sakit'         => $validated['sakit'],
            'keterangan'    => $validated['keterangan'] ?? null,
            'status'        => 'sakit',
        ]);

        // Perbarui status siswa menjadi sakit
        $siswa->update(['status' => 'sakit']);

        return redirect()->route('perizinan.sakit')
            ->with('success', 'Perizinan sakit untuk ' . $siswa->nama_lengkap . ' berhasil disimpan. Status siswa telah diperbarui menjadi Sakit.');
    }

    /**
     * Tandai siswa sudah sembuh dari sakit.
     * Mengubah status perizinan menjadi sembuh dan status siswa kembali menjadi aktif.
     */
    public function sembuhSakit($id)
    {
        $sakit = PerizinanSakit::findOrFail($id);
        $this->ensureSiswaInRoom($sakit->siswa_id);
        $sakit->update(['status' => 'sembuh']);

        if ($sakit->siswa_id) {
            Siswa::where('id', $sakit->siswa_id)->update(['status' => 'aktif']);
        }

        return redirect()->route('perizinan.sakit')
            ->with('success', 'Santri ' . $sakit->nama . ' telah ditandai Sembuh. Status siswa kembali Aktif.');
    }

    /**
     * Perbarui data perizinan sakit (modal edit).
     */
    public function updateSakit(Request $request, $id)
    {
        $sakit = PerizinanSakit::findOrFail($id);
        $this->ensureSiswaInRoom($sakit->siswa_id);

        $validated = $request->validate([
            'tanggal_sakit' => 'required|date',
            'sakit'         => 'required|string|max:255',
            'status'        => 'required|in:sakit,sembuh',
            'keterangan'    => 'nullable|string|max:500',
        ]);

        $sakit->update([
            'tanggal_sakit' => $validated['tanggal_sakit'],
            'sakit'         => $validated['sakit'],
            'status'        => $validated['status'],
            'keterangan'    => $validated['keterangan'] ?? null,
        ]);

        // Sinkronkan status siswa
        if ($sakit->siswa_id) {
            if ($validated['status'] === 'sembuh') {
                Siswa::where('id', $sakit->siswa_id)->update(['status' => 'aktif']);
            } elseif ($validated['status'] === 'sakit') {
                Siswa::where('id', $sakit->siswa_id)->update(['status' => 'sakit']);
            }
        }

        return redirect()->route('perizinan.sakit')
            ->with('success', 'Data perizinan sakit santri ' . $sakit->nama . ' berhasil diperbarui.');
    }

    /**
     * Hapus data perizinan sakit.
     */
    public function destroySakit($id)
    {
        $sakit = PerizinanSakit::findOrFail($id);
        $this->ensureSiswaInRoom($sakit->siswa_id);
        $nama = $sakit->nama;
        $siswaId = $sakit->siswa_id;
        $sakit->delete();

        if ($siswaId) {
            $hasOtherActive = PerizinanSakit::where('siswa_id', $siswaId)
                ->where('status', 'sakit')
                ->exists();
            if (!$hasOtherActive) {
                Siswa::where('id', $siswaId)->where('status', 'sakit')->update(['status' => 'aktif']);
            }
        }

        return redirect()->route('perizinan.sakit')
            ->with('success', 'Data perizinan sakit ' . $nama . ' berhasil dihapus.');
    }
}
