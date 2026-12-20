<?php

namespace App\Http\Controllers;

use App\Models\Ujian;
use App\Models\UjianBeritaAcara;
use App\Models\UjianDaftarHadir;
use App\Models\UjianKunci;
use App\Models\UjianHasil;
use App\Models\UjianSesiJam;
use App\Models\UjianSoal;
use App\Models\Classroom;
use App\Models\Lembaga;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Omr\LjkTemplateService;
use App\Services\Omr\OmrScannerService;
use App\Services\Omr\QrCodeGenerator;
use App\Services\Omr\WordQuestionParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class UjianController extends Controller
{
    /**
     * Dapatkan room lembaga formal aktif (null bila room global Yayasan/Pondok).
     */
    protected function scopedFormal(): ?Lembaga
    {
        return Lembaga::activeScopedFormal(Auth::user());
    }

    /**
     * Pastikan ujian yang diakses berada di dalam room lembaga aktif atau lembaga formal milik user.
     */
    protected function ensureUjianInRoom(Ujian $ujian): void
    {
        $allowedKodes = Lembaga::allowedFormalKodesForUser(Auth::user());
        if ($allowedKodes === null) {
            return;
        }

        if (empty($allowedKodes)) {
            abort(403, 'Anda tidak memiliki akses ke data ujian lembaga formal.');
        }

        $allowed = false;
        foreach ($allowedKodes as $kode) {
            $lemb = Lembaga::resolveByKode($kode);
            if ($lemb && Ujian::forLembaga($lemb)->whereKey($ujian->id)->exists()) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki akses ke data ujian lembaga lain.');
        }
    }

    protected function scopedKelases()
    {
        $scoped = $this->scopedFormal();
        $q = Classroom::with('lembaga')->active();
        if ($scoped) {
            $q->forJenjang($scoped->kode);
        }

        return $q->orderBy('lembaga_id')
            ->orderBy('jenjang')
            ->orderBy('tingkat')
            ->orderBy('urutan')
            ->orderBy('nama_kelas')
            ->get();
    }

    /**
     * Resolve model Lembaga pemilik kelas (untuk nama & logo lembaga masing-masing).
     */
    protected function resolveLembagaForKelas(Classroom $kelas, ?Lembaga $scoped = null): ?Lembaga
    {
        if ($kelas->lembaga) {
            return $kelas->lembaga;
        }

        if (!empty($kelas->jenjang)) {
            $resolved = Lembaga::resolveForJenjang($kelas->jenjang);
            if ($resolved) {
                return $resolved;
            }
        }

        return $scoped;
    }

    /**
     * Cek apakah siswa sesuai dengan lembaga pemilik kelas (mengizinkan siswa yang belum memiliki jenjang formal spesifik).
     */
    protected function siswaMatchesLembaga(Siswa $siswa, ?Lembaga $lembaga): bool
    {
        if (!$lembaga || Lembaga::isGlobalRoom($lembaga->kode)) {
            return true;
        }

        $aliases = array_map('strtolower', Lembaga::jenjangAliasesForRoom($lembaga->kode));
        if (empty($aliases)) {
            $aliases = [strtolower(trim((string) $lembaga->kode))];
        }

        $siswaJenjang = strtolower(trim((string) ($siswa->jenjang ?? '')));
        $pendJenjang = strtolower(trim((string) ($siswa->pendaftaran?->jenjang ?? '')));

        if (in_array($siswaJenjang, $aliases, true) || in_array($pendJenjang, $aliases, true)) {
            return true;
        }

        $isNeutralSiswa = ($siswaJenjang === '' || in_array($siswaJenjang, ['reguler', 'pondok'], true));
        $isNeutralPend = ($pendJenjang === '' || in_array($pendJenjang, ['reguler', 'pondok'], true));

        return $isNeutralSiswa && $isNeutralPend;
    }

    /**
     * Ambil seluruh siswa anggota aktif kelas (termasuk yang sedang izin pulang/sakit, kecualikan lulus/mutasi)
     * menggunakan pencocokan nama kelas fleksibel yang sama dengan Plotting Kelas (mis. 7B == VII B == 7 B).
     */
    protected function getSiswasForKelas(Classroom $kelas, ?Lembaga $scoped = null, ?Lembaga $resolvedLembaga = null, $candidatePool = null)
    {
        $lembaga = $resolvedLembaga ?: $this->resolveLembagaForKelas($kelas, $scoped);

        if ($candidatePool === null) {
            $query = Siswa::with('pendaftaran')
                ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('', 'aktif', 'pulang', 'sakit')")
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '');

            if ($scoped) {
                $query->forLembaga($scoped->kode);
            }

            $candidatePool = $query->orderBy('nama_lengkap')->get();
        }

        $namaKelas = $kelas->nama_kelas;

        return $candidatePool
            ->filter(function (Siswa $s) use ($namaKelas, $scoped, $lembaga) {
                if (!PlottingKelasController::isSameClass($s->kelas, $namaKelas)) {
                    return false;
                }
                if (!$scoped && $lembaga && !$this->siswaMatchesLembaga($s, $lembaga)) {
                    return false;
                }

                return true;
            })
            ->sortBy(fn (Siswa $s) => mb_strtolower(trim((string) $s->nama_lengkap), 'UTF-8'))
            ->values();
    }

    /**
     * Ambil pool kandidat siswa anggota kelas aktif (aktif, pulang, sakit) dalam 1 query untuk efisiensi multi-kelas.
     */
    protected function getSiswaCandidatePool(?Lembaga $scoped = null)
    {
        $query = Siswa::with('pendaftaran')
            ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('', 'aktif', 'pulang', 'sakit')")
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '');

        if ($scoped) {
            $query->forLembaga($scoped->kode);
        }

        return $query->orderBy('nama_lengkap')->get();
    }

    protected function scopedMapels(bool $withLembaga = false)
    {
        $scoped = $this->scopedFormal();
        $q = $withLembaga ? MataPelajaran::with('lembaga') : MataPelajaran::query();
        if ($scoped) {
            $q->forJenjang($scoped->kode);
        }

        return $q->orderBy('mata_pelajaran')->get();
    }

    protected function scopedGurus()
    {
        $scoped = $this->scopedFormal();
        $q = User::where(function ($sub) {
            $sub->where('role', 'guru')->orWhere('is_guru_sekolah', true);
        })->where('is_active', true);

        if ($scoped) {
            $q->forLembagaModel($scoped);
        }

        return $q->orderBy('name')->get();
    }

    /**
     * Redirect default /ujian ke sub menu Soal Ujian
     */
    public function index(Request $request)
    {
        return $this->soalIndex($request);
    }

    // =========================================================================
    // 1. SUB MENU: SOAL UJIAN
    // =========================================================================

    /**
     * Sub menu 1: Daftar Soal Ujian
     */
    public function soalIndex(Request $request)
    {
        $scoped = $this->scopedFormal();
        $query = Ujian::with(['mapel', 'kelas', 'guru'])
            ->withCount(['soals', 'soalsPg', 'soalsEssay', 'kuncis'])
            ->forLembaga($scoped);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nama_ujian', 'like', "%$s%")
                  ->orWhere('kode_ujian', 'like', "%$s%");
            });
        }

        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        if ($request->filled('mapel_id')) {
            $query->where('mapel_id', $request->mapel_id);
        }

        $ujians = \App\Support\TablePagination::paginate($query->latest('tanggal_ujian'), $request);
        $kelases = $this->scopedKelases();
        $mapels = $this->scopedMapels();

        return view('ujian.soal-index', compact('ujians', 'kelases', 'mapels'));
    }

    /**
     * Halaman Pengaturan Ujian (Jam Sesi Ujian & Cetak Nomor Meja per Kelas)
     */
    public function pengaturan()
    {
        $scoped = $this->scopedFormal();

        $sesiJams = UjianSesiJam::forLembaga($scoped)
            ->orderBy('urutan')
            ->orderBy('jam_mulai')
            ->get();

        $kelases = $this->scopedKelases();

        $candidatePool = $this->getSiswaCandidatePool($scoped);
        $siswaCountsByKelas = [];
        foreach ($kelases as $k) {
            $siswaCountsByKelas[$k->id] = $this->getSiswasForKelas($k, $scoped, null, $candidatePool)->count();
        }

        $nextUrutan = ($sesiJams->max('urutan') ?? 0) + 1;

        return view('ujian.pengaturan', compact('sesiJams', 'kelases', 'siswaCountsByKelas', 'nextUrutan'));
    }

    /**
     * Tambah Jam Sesi Ujian
     */
    public function storeSesiJam(Request $request)
    {
        $scoped = $this->scopedFormal();

        $validated = $request->validate([
            'nama_sesi'   => 'required|string|max:100',
            'jam_mulai'   => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'urutan'      => 'nullable|integer|min:1|max:50',
        ], [
            'nama_sesi.required'   => 'Nama sesi wajib diisi.',
            'jam_mulai.required'   => 'Jam mulai wajib diisi.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.after'    => 'Jam selesai harus lebih akhir daripada jam mulai.',
        ]);

        UjianSesiJam::create([
            'lembaga_id'  => $scoped?->id,
            'nama_sesi'   => trim($validated['nama_sesi']),
            'jam_mulai'   => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'urutan'      => (int) ($validated['urutan'] ?? 1),
            'is_active'   => true,
        ]);

        return redirect()->route('ujian.pengaturan')
            ->with('success', 'Jam sesi ujian berhasil ditambahkan.');
    }

    /**
     * Ubah Jam Sesi Ujian
     */
    public function updateSesiJam(Request $request, UjianSesiJam $sesiJam)
    {
        $scoped = $this->scopedFormal();
        if ($scoped && (int) $sesiJam->lembaga_id !== (int) $scoped->id) {
            abort(403, 'Anda tidak memiliki akses ke jam sesi lembaga lain.');
        }

        $validated = $request->validate([
            'nama_sesi'   => 'required|string|max:100',
            'jam_mulai'   => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'urutan'      => 'required|integer|min:1|max:50',
            'is_active'   => 'nullable|boolean',
        ], [
            'jam_selesai.after' => 'Jam selesai harus lebih akhir daripada jam mulai.',
        ]);

        $sesiJam->update([
            'nama_sesi'   => trim($validated['nama_sesi']),
            'jam_mulai'   => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'urutan'      => (int) $validated['urutan'],
            'is_active'   => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('ujian.pengaturan')
            ->with('success', 'Jam sesi ujian berhasil diperbarui.');
    }

    /**
     * Hapus Jam Sesi Ujian
     */
    public function destroySesiJam(UjianSesiJam $sesiJam)
    {
        $scoped = $this->scopedFormal();
        if ($scoped && (int) $sesiJam->lembaga_id !== (int) $scoped->id) {
            abort(403, 'Anda tidak memiliki akses ke jam sesi lembaga lain.');
        }

        $sesiJam->delete();

        return redirect()->route('ujian.pengaturan')
            ->with('success', 'Jam sesi ujian berhasil dihapus.');
    }

    /**
     * Cetak Kartu Nomor Meja / Nomor Ujian per Kelas atau Semua Kelas (Siap Print A4).
     * Penomoran selalu urut dari 1 s.d. siswa terakhir per kelas, dengan logo lembaga masing-masing.
     */
    public function cetakNomorMeja(Request $request)
    {
        $scoped = $this->scopedFormal();
        $validated = $request->validate([
            'kelas_id'    => 'nullable|string|max:30',
            'judul_ujian' => 'nullable|string|max:120',
            'ruang'       => 'nullable|string|max:60',
            'awalan'      => 'nullable|string|max:20',
        ]);

        $kelasIdParam = trim((string) ($validated['kelas_id'] ?? 'all'));
        $isAllClasses = ($kelasIdParam === '' || strtolower($kelasIdParam) === 'all');

        if ($isAllClasses) {
            $targetKelases = $this->scopedKelases();
            $kelas = null;
        } else {
            if (!ctype_digit($kelasIdParam)) {
                abort(422, 'Kelas yang dipilih tidak valid.');
            }
            $kelas = Classroom::with('lembaga')->findOrFail((int) $kelasIdParam);
            if ($scoped && !Classroom::forJenjang($scoped->kode)->whereKey($kelas->id)->exists()) {
                abort(403, 'Kelas yang dipilih bukan milik lembaga ruang kerja Anda.');
            }
            $targetKelases = collect([$kelas]);
        }

        $rawJudul = trim((string) ($validated['judul_ujian'] ?? ''));
        $judulUjian = in_array(strtoupper($rawJudul), ['', 'NOMOR UJIAN', 'NOMOR MEJA UJIAN'], true)
            ? ''
            : $rawJudul;
        $awalan = trim((string) ($validated['awalan'] ?? ''));

        $kelasGroups = collect();
        $totalKartu = 0;
        $candidatePool = $this->getSiswaCandidatePool($scoped);

        foreach ($targetKelases as $k) {
            $lembaga = $this->resolveLembagaForKelas($k, $scoped);
            $siswas = $this->getSiswasForKelas($k, $scoped, $lembaga, $candidatePool);

            // Saat cetak semua kelas, lewati kelas yang belum memiliki siswa aktif agar tidak mencetak kertas kosong
            if ($isAllClasses && $siswas->isEmpty()) {
                continue;
            }

            $lembagaNama = $lembaga?->nama ?? 'YAYASAN PONDOK PESANTREN MUTTAQIN';
            $logoUrl = $lembaga ? $lembaga->logo_url : asset('images/logo.png');

            $totalKartu += $siswas->count();
            $kelasGroups->push([
                'kelas'        => $k,
                'lembaga_nama' => $lembagaNama,
                'logo_url'     => $logoUrl,
                'siswas'       => $siswas,
            ]);
        }

        return view('ujian.cetak-nomor-meja', compact(
            'kelas',
            'isAllClasses',
            'kelasGroups',
            'totalKartu',
            'judulUjian',
            'awalan'
        ));
    }

    /**
     * Form buat ujian baru
     */
    public function create()
    {
        $kelases = $this->scopedKelases();
        $mapels = $this->scopedMapels();
        $gurus = $this->scopedGurus();

        $prefix = 'UJN-' . date('Ym') . '-';
        $last = Ujian::where('kode_ujian', 'like', "$prefix%")->orderBy('id', 'desc')->first();
        $nextNum = $last ? (((int) substr($last->kode_ujian, -3)) + 1) : 1;
        $suggestedKode = $prefix . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return view('ujian.form', [
            'ujian' => new Ujian([
                'kode_ujian'          => $suggestedKode,
                'jumlah_soal'         => 40,
                'jumlah_soal_essay'   => 0,
                'jumlah_opsi'         => 4,
                'bobot_benar'         => 1.00,
                'bobot_pg'            => 100.00,
                'bobot_essay'         => 0.00,
                'timer_default'       => 90,
                'timer_essay_default' => 180,
                'tanggal_ujian'       => now()->toDateString(),
                'status'              => 'draft',
            ]),
            'isEdit'  => false,
            'kelases' => $kelases,
            'mapels'  => $mapels,
            'gurus'   => $gurus,
        ]);
    }

    /**
     * Hitung dan validasi pasangan bobot persen PG & Essay agar total konsisten 100%.
     */
    protected function resolveBobotPersen(int $jumlahPg, int $jumlahEssay, mixed $bobotPg, mixed $bobotEssay): array
    {
        if ($jumlahPg <= 0 && $jumlahEssay <= 0) {
            throw ValidationException::withMessages([
                'jumlah_soal' => 'Ujian minimal harus memiliki 1 soal Pilihan Ganda atau 1 soal Essay.',
            ]);
        }

        if ($jumlahPg > 0 && $jumlahEssay <= 0) {
            return ['bobot_pg' => 100.00, 'bobot_essay' => 0.00];
        }

        if ($jumlahPg <= 0 && $jumlahEssay > 0) {
            return ['bobot_pg' => 0.00, 'bobot_essay' => 100.00];
        }

        // Keduanya ada (PG + Essay)
        $hasInputPg = $bobotPg !== null && $bobotPg !== '';
        $hasInputEssay = $bobotEssay !== null && $bobotEssay !== '';

        if (!$hasInputPg && !$hasInputEssay) {
            return ['bobot_pg' => 70.00, 'bobot_essay' => 30.00];
        }

        $pgVal = $hasInputPg ? round((float) $bobotPg, 2) : round(100.0 - (float) $bobotEssay, 2);
        $esVal = $hasInputEssay ? round((float) $bobotEssay, 2) : round(100.0 - $pgVal, 2);

        if ($pgVal <= 0 || $esVal <= 0 || abs(($pgVal + $esVal) - 100.0) > 0.05) {
            throw ValidationException::withMessages([
                'bobot_essay' => 'Jika ujian memuat PG dan Essay, total Bobot PG (%) + Bobot Essay (%) harus tepat 100% dan masing-masing lebih dari 0%.',
            ]);
        }

        return ['bobot_pg' => $pgVal, 'bobot_essay' => $esVal];
    }

    /**
     * Simpan ujian baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_ujian'          => 'required|string|max:50|unique:ujian,kode_ujian',
            'nama_ujian'          => 'required|string|max:200',
            'mapel_id'            => 'nullable|exists:mata_pelajarans,id',
            'kelas_id'            => 'nullable|exists:classrooms,id',
            'guru_id'             => 'nullable|exists:users,id',
            'jumlah_soal'         => 'required|integer|min:0|max:100',
            'jumlah_soal_essay'   => 'nullable|integer|min:0|max:50',
            'jumlah_opsi'         => 'required|integer|in:4,5',
            'bobot_benar'         => 'nullable|numeric|min:0.1|max:100',
            'bobot_pg'            => 'nullable|numeric|min:0|max:100',
            'bobot_essay'         => 'nullable|numeric|min:0|max:100',
            'timer_default'       => 'nullable|integer|min:10|max:1800',
            'timer_essay_default' => 'nullable|integer|min:15|max:3600',
            'tanggal_ujian'       => 'required|date',
            'status'              => 'required|in:draft,aktif,selesai',
            'file_word'           => 'nullable|file|max:15360',
        ]);

        $jumlahPg = (int) $validated['jumlah_soal'];
        $jumlahEssay = (int) ($validated['jumlah_soal_essay'] ?? 0);
        $bobotPersen = $this->resolveBobotPersen(
            $jumlahPg,
            $jumlahEssay,
            $validated['bobot_pg'] ?? null,
            $validated['bobot_essay'] ?? null
        );

        $scoped = $this->scopedFormal();
        if ($scoped) {
            if (!empty($validated['kelas_id']) && !Classroom::forJenjang($scoped->kode)->whereKey($validated['kelas_id'])->exists()) {
                abort(403, 'Kelas yang dipilih bukan milik lembaga ruang kerja Anda.');
            }
            if (!empty($validated['mapel_id']) && !MataPelajaran::forJenjang($scoped->kode)->whereKey($validated['mapel_id'])->exists()) {
                abort(403, 'Mata pelajaran yang dipilih bukan milik lembaga ruang kerja Anda.');
            }
            $lembagaId = $scoped->id;
        } else {
            $lembagaId = (!empty($validated['kelas_id']) ? Classroom::whereKey($validated['kelas_id'])->value('lembaga_id') : null)
                ?? (!empty($validated['mapel_id']) ? MataPelajaran::whereKey($validated['mapel_id'])->value('lembaga_id') : null);
        }

        $timerDefault = (int) ($validated['timer_default'] ?? 90);
        $timerEssayDefault = (int) ($validated['timer_essay_default'] ?? 180);
        $bobotBenar = (float) ($validated['bobot_benar'] ?? 1.00);

        $ujian = DB::transaction(function () use ($validated, $jumlahPg, $jumlahEssay, $bobotPersen, $bobotBenar, $timerDefault, $timerEssayDefault, $request, $lembagaId) {
            $ujian = Ujian::create([
                'lembaga_id'          => $lembagaId,
                'kode_ujian'          => $validated['kode_ujian'],
                'nama_ujian'          => $validated['nama_ujian'],
                'mapel_id'            => $validated['mapel_id'] ?? null,
                'kelas_id'            => $validated['kelas_id'] ?? null,
                'guru_id'             => $validated['guru_id'] ?? null,
                'jumlah_soal'         => $jumlahPg,
                'jumlah_soal_essay'   => $jumlahEssay,
                'jumlah_opsi'         => $validated['jumlah_opsi'],
                'bobot_benar'         => $bobotBenar,
                'bobot_pg'            => $bobotPersen['bobot_pg'],
                'bobot_essay'         => $bobotPersen['bobot_essay'],
                'timer_default'       => $timerDefault,
                'timer_essay_default' => $timerEssayDefault,
                'tanggal_ujian'       => $validated['tanggal_ujian'],
                'status'              => $validated['status'],
            ]);

            // Inisialisasi kunci jawaban default PG jika ada soal PG
            if ($ujian->jumlah_soal > 0) {
                $kunciData = [];
                for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
                    $kunciData[] = [
                        'ujian_id'      => $ujian->id,
                        'nomor_soal'    => $no,
                        'kunci_jawaban' => 'A',
                        'bobot'         => $ujian->bobot_benar,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ];
                }
                UjianKunci::insert($kunciData);
            }

            // Jika ada file Word (.docx) diunggah langsung saat pembuatan
            if ($request->hasFile('file_word')) {
                $docxErr = $this->validateDocxFile($request->file('file_word'));
                if ($docxErr === null) {
                    $this->processUploadedWordFile($request->file('file_word'), $ujian, $timerDefault, $timerEssayDefault);
                }
            }

            return $ujian;
        });

        $ujian->refresh();
        if ($ujian->hasPg()) {
            return redirect()->route('ujian.kunci', $ujian->id)
                ->with('success', "Ujian {$ujian->nama_ujian} berhasil dibuat. Silakan atur kunci jawaban atau unggah naskah soal.");
        }

        return redirect()->route('ujian.soal')
            ->with('success', "Ujian Essay {$ujian->nama_ujian} berhasil dibuat.");
    }

    /**
     * Form edit ujian
     */
    public function edit(Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $kelases = $this->scopedKelases();
        $mapels = $this->scopedMapels();
        $gurus = $this->scopedGurus();

        return view('ujian.form', [
            'ujian'   => $ujian,
            'isEdit'  => true,
            'kelases' => $kelases,
            'mapels'  => $mapels,
            'gurus'   => $gurus,
        ]);
    }

    /**
     * Update data ujian
     */
    public function update(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);

        $validated = $request->validate([
            'kode_ujian'          => 'required|string|max:50|unique:ujian,kode_ujian,' . $ujian->id,
            'nama_ujian'          => 'required|string|max:200',
            'mapel_id'            => 'nullable|exists:mata_pelajarans,id',
            'kelas_id'            => 'nullable|exists:classrooms,id',
            'guru_id'             => 'nullable|exists:users,id',
            'jumlah_soal'         => 'required|integer|min:0|max:100',
            'jumlah_soal_essay'   => 'nullable|integer|min:0|max:50',
            'jumlah_opsi'         => 'required|integer|in:4,5',
            'bobot_benar'         => 'nullable|numeric|min:0.1|max:100',
            'bobot_pg'            => 'nullable|numeric|min:0|max:100',
            'bobot_essay'         => 'nullable|numeric|min:0|max:100',
            'timer_default'       => 'nullable|integer|min:10|max:1800',
            'timer_essay_default' => 'nullable|integer|min:15|max:3600',
            'tanggal_ujian'       => 'required|date',
            'status'              => 'required|in:draft,aktif,selesai',
        ]);

        $jumlahPg = (int) $validated['jumlah_soal'];
        $jumlahEssay = (int) ($validated['jumlah_soal_essay'] ?? 0);
        $bobotPersen = $this->resolveBobotPersen(
            $jumlahPg,
            $jumlahEssay,
            $validated['bobot_pg'] ?? null,
            $validated['bobot_essay'] ?? null
        );

        $validated['jumlah_soal'] = $jumlahPg;
        $validated['jumlah_soal_essay'] = $jumlahEssay;
        $validated['bobot_benar'] = (float) ($validated['bobot_benar'] ?? $ujian->bobot_benar ?? 1.00);
        $validated['bobot_pg'] = $bobotPersen['bobot_pg'];
        $validated['bobot_essay'] = $bobotPersen['bobot_essay'];
        $validated['timer_default'] = (int) ($validated['timer_default'] ?? $ujian->timer_default ?? 90);
        $validated['timer_essay_default'] = (int) ($validated['timer_essay_default'] ?? $ujian->timer_essay_default ?? 180);

        $scoped = $this->scopedFormal();
        if ($scoped) {
            if (!empty($validated['kelas_id']) && !Classroom::forJenjang($scoped->kode)->whereKey($validated['kelas_id'])->exists()) {
                abort(403, 'Kelas yang dipilih bukan milik lembaga ruang kerja Anda.');
            }
            if (!empty($validated['mapel_id']) && !MataPelajaran::forJenjang($scoped->kode)->whereKey($validated['mapel_id'])->exists()) {
                abort(403, 'Mata pelajaran yang dipilih bukan milik lembaga ruang kerja Anda.');
            }
            $validated['lembaga_id'] = $scoped->id;
        }

        $prevJumlahSoal = $ujian->jumlah_soal;

        DB::transaction(function () use ($ujian, $validated, $prevJumlahSoal) {
            $ujian->update($validated);

            if ($ujian->jumlah_soal > $prevJumlahSoal) {
                $newKunci = [];
                for ($no = $prevJumlahSoal + 1; $no <= $ujian->jumlah_soal; $no++) {
                    $newKunci[] = [
                        'ujian_id'      => $ujian->id,
                        'nomor_soal'    => $no,
                        'kunci_jawaban' => 'A',
                        'bobot'         => $ujian->bobot_benar,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ];
                }
                UjianKunci::insert($newKunci);
            } elseif ($ujian->jumlah_soal < $prevJumlahSoal) {
                UjianKunci::where('ujian_id', $ujian->id)
                    ->where('nomor_soal', '>', $ujian->jumlah_soal)
                    ->delete();
            }

            $this->recalculateAllScores($ujian->fresh(['kuncis', 'hasils']));
        });

        return redirect()->route('ujian.soal')
            ->with('success', "Data ujian {$ujian->nama_ujian} berhasil diperbarui.");
    }

    /**
     * Hapus ujian
     */
    public function destroy(Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $nama = $ujian->nama_ujian;
        $ujianId = $ujian->id;
        $ujian->delete();
        Storage::disk('public')->deleteDirectory('ujian_soal_media/ujian_' . $ujianId);

        return redirect()->route('ujian.soal')
            ->with('success', "Ujian {$nama} berhasil dihapus.");
    }

    /**
     * Validasi struktural berkas Word (.docx) yang tahan terhadap perbedaan MIME libmagic (application/zip vs docx).
     */
    protected function validateDocxFile($file): ?string
    {
        if (!$file || !$file->isValid()) {
            $maxUpload = ini_get('upload_max_filesize') ?: '2M';
            return "Berkas gagal diunggah ke server. Pastikan ukuran file Word tidak melebihi batas upload server ({$maxUpload}).";
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === 'doc') {
            return 'Format .doc (Word 97-2003) belum didukung. Buka file di Microsoft Word lalu pilih Save As menjadi Word Document (.docx).';
        }
        if ($ext !== 'docx') {
            return 'Format file harus Word (.docx).';
        }

        $zip = new \ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            return 'File .docx tidak dapat dibuka. Pastikan berkas tidak rusak dan bukan hasil ganti ekstensi manual.';
        }

        $hasDocXml = $zip->locateName('word/document.xml') !== false;
        $zip->close();

        if (!$hasDocXml) {
            return 'Struktur berkas Word (.docx) tidak valid (word/document.xml tidak ditemukan).';
        }

        return null;
    }

    /**
     * Unggah naskah soal Word (.docx) dan ekstrak butir soal PG & Essay otomatis
     */
    public function uploadWordSoal(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);

        // Tangani lebih dulu jika file melebihi batas upload PHP server (upload_max_filesize / post_max_size)
        $rawError = $_FILES['file_word']['error'] ?? UPLOAD_ERR_OK;
        if (in_array($rawError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $maxUpload = ini_get('upload_max_filesize') ?: '2M';
            return redirect()->back()->with('error', "Ukuran file Word melebihi batas upload server ({$maxUpload}). Silakan perkecil ukuran gambar di dalam file Word lalu unggah ulang.");
        }

        $request->validate([
            'file_word'      => 'required|file|max:15360', // max 15MB, validasi struktural .docx di bawah
            'timer_per_soal' => 'nullable|integer|min:10|max:1800',
            'timer_essay'    => 'nullable|integer|min:15|max:3600',
        ], [
            'file_word.required' => 'Silakan pilih file Word (.docx) terlebih dahulu.',
            'file_word.uploaded' => 'Berkas gagal diunggah ke server. Pastikan ukuran file tidak melebihi batas upload server (' . (ini_get('upload_max_filesize') ?: '2M') . ').',
            'file_word.max'      => 'Ukuran berkas Word maksimal 15 MB.',
        ]);

        $file = $request->file('file_word');
        if ($docxError = $this->validateDocxFile($file)) {
            return redirect()->back()->with('error', $docxError);
        }

        $timerPg = (int) ($request->input('timer_per_soal') ?: ($ujian->timer_default ?: 90));
        $timerEssay = (int) ($request->input('timer_essay') ?: ($ujian->timer_essay_default ?: 180));

        try {
            $parsed = $this->processUploadedWordFile($file, $ujian, $timerPg, $timerEssay);
            $parts = [];
            if ($parsed['total_soal_pg'] > 0) {
                $parts[] = "{$parsed['total_soal_pg']} soal PG";
            }
            if ($parsed['total_soal_essay'] > 0) {
                $parts[] = "{$parsed['total_soal_essay']} soal Essay";
            }
            $summary = implode(' dan ', $parts);
            $imgInfo = ($parsed['total_gambar'] ?? 0) > 0
                ? " ({$parsed['total_gambar']} gambar otomatis diekstrak)"
                : '';

            return redirect()->back()->with('success', "Naskah soal Word berhasil diproses! {$summary}{$imgInfo} terbaca dan kunci jawaban telah disinkronkan.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal upload/parse soal Word ujian #' . $ujian->id . ': ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memproses file Word: ' . $e->getMessage());
        }
    }

    /**
     * Helper pemrosesan file Word (.docx) untuk PG dan/atau Essay (termasuk rumus OMML & ekstraksi gambar)
     */
    private function processUploadedWordFile($uploadedFile, Ujian $ujian, int $timerPg = 90, int $timerEssay = 180): array
    {
        $mediaDir = 'ujian_soal_media/ujian_' . $ujian->id;
        $tempMediaDir = $mediaDir . '_staging_' . uniqid();

        $parser = new WordQuestionParserService();
        try {
            $parsed = $parser->parse($uploadedFile->getRealPath(), $tempMediaDir);
        } catch (\Throwable $e) {
            Storage::disk('public')->deleteDirectory($tempMediaDir);
            throw $e;
        }

        $soalsPg = $parsed['soals_pg'] ?? $parsed['soals'] ?? [];
        $soalsEssay = $parsed['soals_essay'] ?? [];

        // Jika ujian khusus Essay (0 PG) dan guru menulis nomor 1, 2, 3 tanpa pemisah [ESSAY] serta tanpa opsi A-D, konversi otomatis ke Essay
        if (empty($soalsEssay) && !empty($soalsPg) && !$ujian->hasPg() && $ujian->hasEssay()) {
            $allWithoutOptions = collect($soalsPg)->every(fn ($s) =>
                empty($s['opsi_a']) && empty($s['gambar_opsi_a']) &&
                empty($s['opsi_b']) && empty($s['gambar_opsi_b']) &&
                empty($s['opsi_c']) && empty($s['gambar_opsi_c']) &&
                empty($s['opsi_d']) && empty($s['gambar_opsi_d'])
            );
            if ($allWithoutOptions) {
                $soalsEssay = array_map(function ($s) {
                    $s['tipe_soal'] = 'essay';
                    $s['kunci'] = null;
                    return $s;
                }, $soalsPg);
                $soalsPg = [];
                $parsed['soals'] = [];
                $parsed['soals_pg'] = [];
                $parsed['soals_essay'] = $soalsEssay;
                $parsed['total_soal'] = 0;
                $parsed['total_soal_pg'] = 0;
                $parsed['total_soal_essay'] = count($soalsEssay);
            }
        }

        if (empty($soalsPg) && empty($soalsEssay)) {
            Storage::disk('public')->deleteDirectory($tempMediaDir);
            throw new \Exception("Tidak ada butir soal yang berhasil terdeteksi dalam file Word. Pastikan format penomoran sesuai template (misal: 1. Pertanyaan, A. Pilihan, B. Pilihan... atau bagian [ESSAY]).");
        }

        // Pindahkan media staging yang valid ke folder permanen ujian ini (bersihkan media lama dahulu)
        Storage::disk('public')->deleteDirectory($mediaDir);
        $remapPath = function (?string $p) use ($tempMediaDir, $mediaDir): ?string {
            if (empty($p)) {
                return null;
            }
            if (str_starts_with($p, $tempMediaDir . '/')) {
                $newPath = $mediaDir . substr($p, strlen($tempMediaDir));
                if (Storage::disk('public')->exists($p)) {
                    Storage::disk('public')->move($p, $newPath);
                }
                return $newPath;
            }
            return $p;
        };

        $remapInlineImgs = function (?string $text) use ($remapPath): ?string {
            if ($text === null || !str_contains($text, '[[IMG:')) {
                return $text;
            }
            return preg_replace_callback('/\[\[IMG:([^\]]+)\]\]/', function ($m) use ($remapPath) {
                $mapped = $remapPath(trim($m[1]));
                return $mapped ? "[[IMG:{$mapped}]]" : '';
            }, $text);
        };

        $remapList = function (array &$list) use ($remapPath, $remapInlineImgs) {
            foreach ($list as &$item) {
                $item['pertanyaan'] = $remapInlineImgs($item['pertanyaan'] ?? null) ?? '';
                $item['gambar'] = $remapPath($item['gambar'] ?? null);
                if (!empty($item['gambar_tambahan']) && is_array($item['gambar_tambahan'])) {
                    $item['gambar_tambahan'] = array_values(array_filter(array_map($remapPath, $item['gambar_tambahan'])));
                } else {
                    $item['gambar_tambahan'] = null;
                }
                foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                    $key = 'gambar_opsi_' . $letter;
                    $item[$key] = $remapPath($item[$key] ?? null);
                }
            }
            unset($item);
        };
        $remapList($soalsPg);
        $remapList($soalsEssay);
        Storage::disk('public')->deleteDirectory($tempMediaDir);

        // Simpan file asli ke storage
        $storedPath = $uploadedFile->store('naskah_ujian', 'public');

        DB::transaction(function () use ($ujian, $parsed, $soalsPg, $soalsEssay, $storedPath, $timerPg, $timerEssay) {
            // Hapus soal lama
            UjianSoal::where('ujian_id', $ujian->id)->delete();

            $soalInserts = [];
            $kunciMap = [];
            $now = now();

            foreach ($soalsPg as $item) {
                $no = (int) $item['nomor'];
                $soalInserts[] = [
                    'ujian_id'        => $ujian->id,
                    'tipe_soal'       => 'pg',
                    'nomor_soal'      => $no,
                    'pertanyaan'      => $item['pertanyaan'],
                    'gambar'          => $item['gambar'] ?? null,
                    'gambar_tambahan' => !empty($item['gambar_tambahan']) ? json_encode($item['gambar_tambahan']) : null,
                    'opsi_a'          => $item['opsi_a'],
                    'gambar_opsi_a'   => $item['gambar_opsi_a'] ?? null,
                    'opsi_b'          => $item['opsi_b'],
                    'gambar_opsi_b'   => $item['gambar_opsi_b'] ?? null,
                    'opsi_c'          => $item['opsi_c'],
                    'gambar_opsi_c'   => $item['gambar_opsi_c'] ?? null,
                    'opsi_d'          => $item['opsi_d'],
                    'gambar_opsi_d'   => $item['gambar_opsi_d'] ?? null,
                    'opsi_e'          => $item['opsi_e'],
                    'gambar_opsi_e'   => $item['gambar_opsi_e'] ?? null,
                    'kunci_jawaban'   => $item['kunci'] ?? 'A',
                    'skor_maks'       => null,
                    'pedoman_jawaban' => null,
                    'timer_detik'     => !empty($item['timer_detik']) ? (int) $item['timer_detik'] : $timerPg,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];

                $kunciMap[$no] = strtoupper($item['kunci'] ?? 'A');
            }

            foreach ($soalsEssay as $item) {
                $no = (int) $item['nomor'];
                $soalInserts[] = [
                    'ujian_id'        => $ujian->id,
                    'tipe_soal'       => 'essay',
                    'nomor_soal'      => $no,
                    'pertanyaan'      => $item['pertanyaan'],
                    'gambar'          => $item['gambar'] ?? null,
                    'gambar_tambahan' => !empty($item['gambar_tambahan']) ? json_encode($item['gambar_tambahan']) : null,
                    'opsi_a'          => null,
                    'gambar_opsi_a'   => null,
                    'opsi_b'          => null,
                    'gambar_opsi_b'   => null,
                    'opsi_c'          => null,
                    'gambar_opsi_c'   => null,
                    'opsi_d'          => null,
                    'gambar_opsi_d'   => null,
                    'opsi_e'          => null,
                    'gambar_opsi_e'   => null,
                    'kunci_jawaban'   => null,
                    'skor_maks'       => $item['skor_maks'] ?? null,
                    'pedoman_jawaban' => $item['pedoman_jawaban'] ?? null,
                    'timer_detik'     => !empty($item['timer_detik']) ? (int) $item['timer_detik'] : $timerEssay,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }

            if (!empty($soalInserts)) {
                UjianSoal::insert($soalInserts);
            }

            $pgCount = count($soalsPg);
            $essayCount = count($soalsEssay);

            // Tentukan bobot persen otomatis jika berubah komposisi
            $bobotPg = (float) $ujian->bobot_pg;
            $bobotEssay = (float) $ujian->bobot_essay;
            if ($pgCount > 0 && $essayCount === 0) {
                $bobotPg = 100.00;
                $bobotEssay = 0.00;
            } elseif ($pgCount === 0 && $essayCount > 0) {
                $bobotPg = 0.00;
                $bobotEssay = 100.00;
            } elseif ($pgCount > 0 && $essayCount > 0 && ($bobotEssay <= 0 || $bobotPg <= 0 || abs(($bobotPg + $bobotEssay) - 100.0) > 0.05)) {
                $bobotPg = 70.00;
                $bobotEssay = 30.00;
            }

            // Update informasi ujian
            $ujian->update([
                'file_soal'           => $storedPath,
                'jumlah_soal'         => $pgCount,
                'jumlah_soal_essay'   => $essayCount,
                'jumlah_opsi'         => $parsed['jumlah_opsi'] ?? $ujian->jumlah_opsi,
                'bobot_pg'            => $bobotPg,
                'bobot_essay'         => $bobotEssay,
                'timer_default'       => $timerPg,
                'timer_essay_default' => $timerEssay,
            ]);

            // Sinkronkan ke tabel ujian_kunci (khusus PG)
            foreach ($kunciMap as $no => $kunciLetter) {
                UjianKunci::updateOrCreate(
                    ['ujian_id' => $ujian->id, 'nomor_soal' => $no],
                    ['kunci_jawaban' => $kunciLetter, 'bobot' => $ujian->bobot_benar]
                );
            }

            // Hapus kunci yang melebihi jumlah soal PG baru
            UjianKunci::where('ujian_id', $ujian->id)
                ->where('nomor_soal', '>', $pgCount)
                ->delete();
        });

        return $parsed;
    }

    /**
     * Halaman Kelola & Pratinjau Butir Soal (Preview KaTeX, Edit Rumus, & Upload/Hapus Gambar Soal/Opsi)
     */
    public function butirSoal(Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $ujian->load(['mapel', 'kelas', 'guru', 'soals']);

        $soalsPg = $ujian->soals->filter(fn ($s) => ($s->tipe_soal ?? 'pg') !== 'essay')->sortBy('nomor_soal')->values();
        $soalsEssay = $ujian->soals->filter(fn ($s) => ($s->tipe_soal ?? 'pg') === 'essay')->sortBy('nomor_soal')->values();

        return view('ujian.butir-soal', compact('ujian', 'soalsPg', 'soalsEssay'));
    }

    /**
     * Tambah satu butir soal PG / Essay secara manual (mendukung rumus LaTeX & upload gambar soal/opsi)
     */
    public function storeButirSoal(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);

        $validated = $request->validate([
            'tipe_soal'       => 'required|in:pg,essay',
            'pertanyaan'      => 'nullable|string|max:10000',
            'opsi_a'          => 'nullable|string|max:3000',
            'opsi_b'          => 'nullable|string|max:3000',
            'opsi_c'          => 'nullable|string|max:3000',
            'opsi_d'          => 'nullable|string|max:3000',
            'opsi_e'          => 'nullable|string|max:3000',
            'kunci_jawaban'   => 'nullable|in:A,B,C,D,E,a,b,c,d,e',
            'skor_maks'       => 'nullable|numeric|min:0|max:1000',
            'pedoman_jawaban' => 'nullable|string|max:5000',
            'timer_detik'     => 'nullable|integer|min:10|max:3600',
            'gambar'          => 'nullable|image|max:5120',
            'gambar_opsi_a'   => 'nullable|image|max:5120',
            'gambar_opsi_b'   => 'nullable|image|max:5120',
            'gambar_opsi_c'   => 'nullable|image|max:5120',
            'gambar_opsi_d'   => 'nullable|image|max:5120',
            'gambar_opsi_e'   => 'nullable|image|max:5120',
        ]);

        $pertanyaan = trim((string) ($validated['pertanyaan'] ?? ''));
        if ($pertanyaan === '' && !$request->hasFile('gambar')) {
            return redirect()->back()->with('error', 'Pertanyaan teks atau gambar soal wajib diisi minimal salah satunya.');
        }

        $isEssay = $validated['tipe_soal'] === 'essay';
        $mediaDir = 'ujian_soal_media/ujian_' . $ujian->id;

        $storeImg = function (string $field) use ($request, $mediaDir): ?string {
            if ($request->hasFile($field) && $request->file($field)->isValid()) {
                return $request->file($field)->store($mediaDir, 'public');
            }
            return null;
        };

        DB::transaction(function () use ($ujian, $validated, $pertanyaan, $isEssay, $storeImg) {
            $nextNo = (int) (UjianSoal::where('ujian_id', $ujian->id)
                ->where('tipe_soal', $isEssay ? 'essay' : 'pg')
                ->max('nomor_soal') ?? 0) + 1;

            $kunci = $isEssay ? null : strtoupper((string) ($validated['kunci_jawaban'] ?? 'A'));

            $soal = UjianSoal::create([
                'ujian_id'        => $ujian->id,
                'tipe_soal'       => $isEssay ? 'essay' : 'pg',
                'nomor_soal'      => $nextNo,
                'pertanyaan'      => $pertanyaan,
                'gambar'          => $storeImg('gambar'),
                'opsi_a'          => $isEssay ? null : trim((string) ($validated['opsi_a'] ?? '')),
                'gambar_opsi_a'   => $isEssay ? null : $storeImg('gambar_opsi_a'),
                'opsi_b'          => $isEssay ? null : trim((string) ($validated['opsi_b'] ?? '')),
                'gambar_opsi_b'   => $isEssay ? null : $storeImg('gambar_opsi_b'),
                'opsi_c'          => $isEssay ? null : trim((string) ($validated['opsi_c'] ?? '')),
                'gambar_opsi_c'   => $isEssay ? null : $storeImg('gambar_opsi_c'),
                'opsi_d'          => $isEssay ? null : trim((string) ($validated['opsi_d'] ?? '')),
                'gambar_opsi_d'   => $isEssay ? null : $storeImg('gambar_opsi_d'),
                'opsi_e'          => $isEssay ? null : (trim((string) ($validated['opsi_e'] ?? '')) ?: null),
                'gambar_opsi_e'   => $isEssay ? null : $storeImg('gambar_opsi_e'),
                'kunci_jawaban'   => $kunci,
                'skor_maks'       => $isEssay ? ($validated['skor_maks'] ?? null) : null,
                'pedoman_jawaban' => $isEssay ? ($validated['pedoman_jawaban'] ?? null) : null,
                'timer_detik'     => (int) ($validated['timer_detik'] ?: ($isEssay ? ($ujian->timer_essay_default ?: 180) : ($ujian->timer_default ?: 90))),
            ]);

            if (!$isEssay) {
                UjianKunci::updateOrCreate(
                    ['ujian_id' => $ujian->id, 'nomor_soal' => $soal->nomor_soal],
                    ['kunci_jawaban' => $kunci, 'bobot' => $ujian->bobot_benar]
                );
            }

            $this->syncUjianCountsFromSoals($ujian);
        });

        return redirect()->route('ujian.butir-soal', $ujian->id)
            ->with('success', 'Butir soal baru berhasil ditambahkan.');
    }

    /**
     * Perbarui satu butir soal (teks/rumus, opsi, kunci, timer, serta upload/hapus gambar soal & opsi)
     */
    public function updateButirSoal(Request $request, Ujian $ujian, UjianSoal $soal)
    {
        $this->ensureUjianInRoom($ujian);
        if ((int) $soal->ujian_id !== (int) $ujian->id) {
            abort(404);
        }

        $validated = $request->validate([
            'pertanyaan'       => 'nullable|string|max:10000',
            'opsi_a'           => 'nullable|string|max:3000',
            'opsi_b'           => 'nullable|string|max:3000',
            'opsi_c'           => 'nullable|string|max:3000',
            'opsi_d'           => 'nullable|string|max:3000',
            'opsi_e'           => 'nullable|string|max:3000',
            'kunci_jawaban'    => 'nullable|in:A,B,C,D,E,a,b,c,d,e',
            'skor_maks'        => 'nullable|numeric|min:0|max:1000',
            'pedoman_jawaban'  => 'nullable|string|max:5000',
            'timer_detik'      => 'nullable|integer|min:10|max:3600',
            'gambar'           => 'nullable|image|max:5120',
            'hapus_gambar'     => 'nullable|boolean',
            'gambar_opsi_a'    => 'nullable|image|max:5120',
            'hapus_gambar_opsi_a' => 'nullable|boolean',
            'gambar_opsi_b'    => 'nullable|image|max:5120',
            'hapus_gambar_opsi_b' => 'nullable|boolean',
            'gambar_opsi_c'    => 'nullable|image|max:5120',
            'hapus_gambar_opsi_c' => 'nullable|boolean',
            'gambar_opsi_d'    => 'nullable|image|max:5120',
            'hapus_gambar_opsi_d' => 'nullable|boolean',
            'gambar_opsi_e'    => 'nullable|image|max:5120',
            'hapus_gambar_opsi_e' => 'nullable|boolean',
        ]);

        $isEssay = $soal->isEssay();
        $mediaDir = 'ujian_soal_media/ujian_' . $ujian->id;

        $handleImageField = function (string $col, string $removeFlag) use ($request, $soal, $mediaDir): ?string {
            $current = $soal->{$col};
            if ($request->boolean($removeFlag) && !empty($current)) {
                Storage::disk('public')->delete($current);
                $current = null;
            }
            if ($request->hasFile($col) && $request->file($col)->isValid()) {
                if (!empty($current)) {
                    Storage::disk('public')->delete($current);
                }
                $current = $request->file($col)->store($mediaDir, 'public');
            }
            return $current;
        };

        $newGambar = $handleImageField('gambar', 'hapus_gambar');
        $newGambarTambahan = $soal->gambar_tambahan;
        if ($request->boolean('hapus_gambar') && is_array($newGambarTambahan)) {
            foreach ($newGambarTambahan as $extraPath) {
                if (is_string($extraPath) && $extraPath !== '') {
                    Storage::disk('public')->delete($extraPath);
                }
            }
            $newGambarTambahan = null;
        }

        $pertanyaan = trim((string) ($validated['pertanyaan'] ?? ''));
        if ($pertanyaan === '' && empty($newGambar)) {
            return redirect()->back()->with('error', 'Pertanyaan teks atau gambar soal wajib diisi minimal salah satunya.');
        }

        DB::transaction(function () use ($ujian, $soal, $validated, $pertanyaan, $isEssay, $newGambar, $newGambarTambahan, $handleImageField) {
            $kunci = $isEssay ? null : strtoupper((string) ($validated['kunci_jawaban'] ?? $soal->kunci_jawaban ?? 'A'));

            $payload = [
                'pertanyaan'      => $pertanyaan,
                'gambar'          => $newGambar,
                'gambar_tambahan' => $newGambarTambahan,
                'timer_detik'     => (int) ($validated['timer_detik'] ?: $soal->timer_detik ?: ($isEssay ? 180 : 90)),
            ];

            if ($isEssay) {
                $payload['skor_maks'] = $validated['skor_maks'] ?? null;
                $payload['pedoman_jawaban'] = $validated['pedoman_jawaban'] ?? null;
            } else {
                $payload['opsi_a'] = trim((string) ($validated['opsi_a'] ?? ''));
                $payload['opsi_b'] = trim((string) ($validated['opsi_b'] ?? ''));
                $payload['opsi_c'] = trim((string) ($validated['opsi_c'] ?? ''));
                $payload['opsi_d'] = trim((string) ($validated['opsi_d'] ?? ''));
                $opsiE = trim((string) ($validated['opsi_e'] ?? ''));
                $payload['opsi_e'] = $opsiE !== '' ? $opsiE : null;
                $payload['gambar_opsi_a'] = $handleImageField('gambar_opsi_a', 'hapus_gambar_opsi_a');
                $payload['gambar_opsi_b'] = $handleImageField('gambar_opsi_b', 'hapus_gambar_opsi_b');
                $payload['gambar_opsi_c'] = $handleImageField('gambar_opsi_c', 'hapus_gambar_opsi_c');
                $payload['gambar_opsi_d'] = $handleImageField('gambar_opsi_d', 'hapus_gambar_opsi_d');
                $payload['gambar_opsi_e'] = $handleImageField('gambar_opsi_e', 'hapus_gambar_opsi_e');
                $payload['kunci_jawaban'] = $kunci;
            }

            $soal->update($payload);

            if (!$isEssay) {
                UjianKunci::updateOrCreate(
                    ['ujian_id' => $ujian->id, 'nomor_soal' => $soal->nomor_soal],
                    ['kunci_jawaban' => $kunci, 'bobot' => $ujian->bobot_benar]
                );
            }

            $this->syncUjianCountsFromSoals($ujian);
        });

        return redirect()->route('ujian.butir-soal', $ujian->id)
            ->with('success', 'Butir soal ' . ($isEssay ? 'Essay' : 'PG') . " nomor {$soal->nomor_soal} berhasil diperbarui.");
    }

    /**
     * Hapus satu butir soal, hapus file gambarnya, dan rapikan nomor urut soal + kunci jawaban
     */
    public function destroyButirSoal(Ujian $ujian, UjianSoal $soal)
    {
        $this->ensureUjianInRoom($ujian);
        if ((int) $soal->ujian_id !== (int) $ujian->id) {
            abort(404);
        }

        $tipe = $soal->isEssay() ? 'essay' : 'pg';

        // Hapus seluruh gambar milik soal ini dari storage
        foreach (['gambar', 'gambar_opsi_a', 'gambar_opsi_b', 'gambar_opsi_c', 'gambar_opsi_d', 'gambar_opsi_e'] as $col) {
            if (!empty($soal->{$col})) {
                Storage::disk('public')->delete($soal->{$col});
            }
        }
        if (is_array($soal->gambar_tambahan)) {
            foreach ($soal->gambar_tambahan as $extra) {
                if (is_string($extra) && $extra !== '') {
                    Storage::disk('public')->delete($extra);
                }
            }
        }

        DB::transaction(function () use ($ujian, $soal, $tipe) {
            $soal->delete();

            // Re-index nomor urut pada tipe yang sama agar selalu rapi 1..N (hindari bentrok unique sementara dengan offset)
            $remaining = UjianSoal::where('ujian_id', $ujian->id)
                ->where('tipe_soal', $tipe)
                ->orderBy('nomor_soal')
                ->get();

            foreach ($remaining as $idx => $item) {
                $item->update(['nomor_soal' => 10000 + $idx + 1]);
            }
            foreach ($remaining as $idx => $item) {
                $newNo = $idx + 1;
                $item->update(['nomor_soal' => $newNo]);
                if ($tipe === 'pg') {
                    UjianKunci::updateOrCreate(
                        ['ujian_id' => $ujian->id, 'nomor_soal' => $newNo],
                        ['kunci_jawaban' => strtoupper($item->kunci_jawaban ?: 'A'), 'bobot' => $ujian->bobot_benar]
                    );
                }
            }

            if ($tipe === 'pg') {
                UjianKunci::where('ujian_id', $ujian->id)
                    ->where('nomor_soal', '>', $remaining->count())
                    ->delete();
            }

            $this->syncUjianCountsFromSoals($ujian);
        });

        return redirect()->route('ujian.butir-soal', $ujian->id)
            ->with('success', 'Butir soal berhasil dihapus dan nomor urut telah dirapikan.');
    }

    /**
     * Sinkronkan jumlah soal PG/Essay & jumlah opsi pada record Ujian berdasarkan tabel ujian_soal
     */
    private function syncUjianCountsFromSoals(Ujian $ujian): void
    {
        $pgSoals = UjianSoal::where('ujian_id', $ujian->id)->where('tipe_soal', 'pg')->get();
        $essayCount = UjianSoal::where('ujian_id', $ujian->id)->where('tipe_soal', 'essay')->count();
        $pgCount = $pgSoals->count();

        $hasOpsiE = $pgSoals->contains(fn ($s) => !empty($s->opsi_e) || !empty($s->gambar_opsi_e));
        $bobotPg = (float) $ujian->bobot_pg;
        $bobotEssay = (float) $ujian->bobot_essay;
        if ($pgCount > 0 && $essayCount === 0) {
            $bobotPg = 100.00;
            $bobotEssay = 0.00;
        } elseif ($pgCount === 0 && $essayCount > 0) {
            $bobotPg = 0.00;
            $bobotEssay = 100.00;
        } elseif ($pgCount > 0 && $essayCount > 0 && ($bobotPg <= 0 || $bobotEssay <= 0 || abs(($bobotPg + $bobotEssay) - 100.0) > 0.05)) {
            $bobotPg = 70.00;
            $bobotEssay = 30.00;
        }

        $ujian->update([
            'jumlah_soal'       => $pgCount,
            'jumlah_soal_essay' => $essayCount,
            'jumlah_opsi'       => $hasOpsiE ? 5 : max(4, (int) $ujian->jumlah_opsi),
            'bobot_pg'          => $bobotPg,
            'bobot_essay'       => $bobotEssay,
        ]);
    }

    /**
     * Unduh Template Naskah Soal Word (.docx)
     */
    public function downloadTemplate()
    {
        $parser = new WordQuestionParserService();
        $tempFile = $parser->generateTemplateDocx();

        return response()->download($tempFile, 'Template_Naskah_Soal_Ujian.docx')->deleteFileAfterSend(true);
    }

    /**
     * Halaman Kunci Jawaban
     */
    public function kunci(Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $ujian->load('kuncis');
        $kuncis = $ujian->kuncis->keyBy('nomor_soal');

        return view('ujian.kunci', compact('ujian', 'kuncis'));
    }

    /**
     * Simpan pembaruan Kunci Jawaban
     */
    public function updateKunci(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $keys = $request->input('kunci', []);
        $bobots = $request->input('bobot', []);

        DB::transaction(function () use ($ujian, $keys, $bobots) {
            for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
                $huruf = strtoupper(trim($keys[$no] ?? 'A'));
                if (!in_array($huruf, ['A', 'B', 'C', 'D', 'E'])) {
                    $huruf = 'A';
                }

                $bobot = isset($bobots[$no]) ? (float)$bobots[$no] : (float)$ujian->bobot_benar;

                UjianKunci::updateOrCreate(
                    [
                        'ujian_id'   => $ujian->id,
                        'nomor_soal' => $no,
                    ],
                    [
                        'kunci_jawaban' => $huruf,
                        'bobot'         => $bobot,
                    ]
                );
            }

            $this->recalculateAllScores($ujian);
        });

        return redirect()->back()->with('success', 'Kunci jawaban berhasil disimpan dan skor hasil ujian telah disinkronkan.');
    }

    /**
     * Update timer per soal (PG dan Essay)
     */
    public function updateTimer(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $validated = $request->validate([
            'timer_default'       => 'required|integer|min:10|max:1800',
            'timer_essay_default' => 'nullable|integer|min:15|max:3600',
            'soal_timer'          => 'nullable|array',
            'soal_timer.*'        => 'integer|min:10|max:3600',
        ]);

        $timerEssay = (int) ($validated['timer_essay_default'] ?? $ujian->timer_essay_default ?? 180);

        DB::transaction(function () use ($ujian, $validated, $timerEssay) {
            $ujian->update([
                'timer_default'       => $validated['timer_default'],
                'timer_essay_default' => $timerEssay,
            ]);

            if (!empty($validated['soal_timer'])) {
                foreach ($validated['soal_timer'] as $soalId => $detik) {
                    UjianSoal::where('id', $soalId)
                        ->where('ujian_id', $ujian->id)
                        ->update(['timer_detik' => $detik]);
                }
            } else {
                UjianSoal::where('ujian_id', $ujian->id)
                    ->where('tipe_soal', 'pg')
                    ->update(['timer_detik' => $validated['timer_default']]);

                UjianSoal::where('ujian_id', $ujian->id)
                    ->where('tipe_soal', 'essay')
                    ->update(['timer_detik' => $timerEssay]);
            }
        });

        return redirect()->back()->with('success', 'Waktu hitung mundur soal berhasil diperbarui.');
    }

    // =========================================================================
    // 2. SUB MENU: LJK (LEMBAR JAWAB KOMPUTER)
    // =========================================================================

    /**
     * Sub menu 2: Halaman Manajemen & Cetak LJK
     */
    public function ljkIndex(Request $request)
    {
        $scoped = $this->scopedFormal();
        $ujians = Ujian::with(['mapel', 'kelas.lembaga', 'guru'])
            ->forLembaga($scoped)
            ->get()
            ->sortBy(function (Ujian $u) {
                $tingkat = str_pad((string) ($u->kelas?->tingkat ?? 99), 2, '0', STR_PAD_LEFT);
                $urutan = str_pad((string) ($u->kelas?->urutan ?? 99), 2, '0', STR_PAD_LEFT);
                $kelasNama = strtolower(trim((string) ($u->kelas?->nama_kelas ?? 'zzz')));
                $mapelNama = strtolower(trim((string) ($u->mapel?->mata_pelajaran ?? 'zzz')));
                $ujianNama = strtolower(trim((string) $u->nama_ujian));

                return "{$tingkat}_{$urutan}_{$kelasNama}_{$mapelNama}_{$ujianNama}";
            })
            ->values();

        $filterKelasId = $request->filled('filter_kelas_id') ? (int) $request->input('filter_kelas_id') : null;
        $filterMapelId = $request->filled('filter_mapel_id') ? (int) $request->input('filter_mapel_id') : null;

        // Opsi filter cepat kelas & mapel agar admin mudah mencari LJK saat jumlah ujian banyak
        $kelasOptions = $ujians->map(fn ($u) => $u->kelas)
            ->filter()
            ->unique('id')
            ->values();
        $mapelOptions = $ujians->map(fn ($u) => $u->mapel)
            ->filter()
            ->unique('id')
            ->sortBy(fn ($m) => strtolower((string) $m->mata_pelajaran))
            ->values();

        $filteredUjians = $ujians->filter(function (Ujian $u) use ($filterKelasId, $filterMapelId) {
            if ($filterKelasId && (int) $u->kelas_id !== $filterKelasId) {
                return false;
            }
            if ($filterMapelId && (int) $u->mapel_id !== $filterMapelId) {
                return false;
            }

            return true;
        })->values();

        $selectedUjianId = $request->input('ujian_id');
        $ujian = $selectedUjianId ? $filteredUjians->firstWhere('id', (int) $selectedUjianId) : null;
        if (!$ujian) {
            $ujian = $filteredUjians->first();
        }

        $siswas = collect();
        if ($ujian && $ujian->kelas) {
            $siswas = $this->getSiswasForKelas($ujian->kelas, $scoped);
        }

        return view('ujian.ljk-index', [
            'ujians'        => $filteredUjians,
            'allUjiansCount'=> $ujians->count(),
            'ujian'         => $ujian,
            'siswas'        => $siswas,
            'kelasOptions'  => $kelasOptions,
            'mapelOptions'  => $mapelOptions,
            'filterKelasId' => $filterKelasId,
            'filterMapelId' => $filterMapelId,
        ]);
    }

    /**
     * Simpan teks peraturan ujian
     */
    public function updatePeraturan(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $validated = $request->validate([
            'peraturan_ujian' => 'nullable|string|max:2000',
        ]);

        $ujian->update([
            'peraturan_ujian' => $validated['peraturan_ujian'],
        ]);

        return redirect()->back()->with('success', 'Peraturan dan tata tertib LJK berhasil diperbarui.');
    }

    /**
     * Cetak LJK Kelas Siap Print (A4 dengan 4 Corner Fiducial Markers + QR Code + Grid OMR Presisi)
     */
    public function cetakLjk(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();
        $ujian->load(['mapel', 'kelas.lembaga', 'guru']);

        $lembagaLjk = $ujian->kelas
            ? $this->resolveLembagaForKelas($ujian->kelas, $scoped)
            : ($ujian->lembaga_id ? Lembaga::find($ujian->lembaga_id) : $scoped);
        $kopJenjang = $lembagaLjk?->jenjang_key ?? $ujian->kelas?->jenjang ?? $scoped?->jenjang_key ?? 'yayasan';
        $kop = Lembaga::kopForJenjang($kopJenjang);

        if ($ujian->kelas_id && $ujian->kelas) {
            $siswas = $this->getSiswasForKelas($ujian->kelas, $scoped);
            if ($request->filled('siswa_id')) {
                $targetId = (int) $request->siswa_id;
                $siswas = $siswas->filter(fn (Siswa $s) => (int) $s->id === $targetId)->values();
            }
        } else {
            $query = Siswa::with('pendaftaran')
                ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('', 'aktif', 'pulang', 'sakit')");
            if ($scoped) {
                $query->forLembaga($scoped->kode);
            }
            if ($request->filled('siswa_id')) {
                $query->where('id', $request->siswa_id);
            }
            $siswas = $query->orderBy('nama_lengkap')->get();
        }

        if ($siswas->isEmpty()) {
            $siswas = collect([
                new Siswa([
                    'id'           => 0,
                    'nama_lengkap' => '................................................',
                    'kamar'        => '-',
                ]),
            ]);
        }

        $tipeKode = $request->input('tipe_kode', 'qr') === 'barcode' ? 'barcode' : 'qr';

        $qrCodes = [];
        $barcodes = [];
        foreach ($siswas as $s) {
            $payload = LjkTemplateService::makeQrPayload($ujian, $s);
            $qrCodes[$s->id] = QrCodeGenerator::svg($payload, 110);

            $barcodePayload = LjkTemplateService::makeBarcodePayload($ujian, $s);
            $barcodes[$s->id] = QrCodeGenerator::barcode128Svg($barcodePayload, 165, 62);
        }

        $bubbleCoords = $ujian->jumlah_soal > 0
            ? LjkTemplateService::getBubbleCoordinates($ujian->jumlah_soal, $ujian->jumlah_opsi)
            : [];
        $essayLayout = LjkTemplateService::calculateEssayLayout(
            (int) $ujian->jumlah_soal,
            (int) ($ujian->jumlah_soal_essay ?? 0),
            $ujian->mapel?->mata_pelajaran
        );

        return view('ujian.cetak-ljk', compact('ujian', 'siswas', 'qrCodes', 'barcodes', 'tipeKode', 'bubbleCoords', 'essayLayout', 'kop'));
    }

    // =========================================================================
    // 3. SUB MENU: SESI UJIAN (MODE FULL SCREEN PROYEKTOR)
    // =========================================================================

    /**
     * Sub menu 3: Form Pengaturan Sesi Ujian (Pilih Kelas, Mapel, Guru Auto, Jam)
     */
    public function sesiIndex(Request $request)
    {
        $scoped = $this->scopedFormal();
        $kelases = $this->scopedKelases();
        $mapels = $this->scopedMapels(true);
        $gurus = $this->scopedGurus();

        $ujians = Ujian::with(['mapel', 'kelas', 'guru'])
            ->withCount('soals')
            ->forLembaga($scoped)
            ->latest('tanggal_ujian')
            ->get();

        $sesiJams = UjianSesiJam::active()
            ->forLembaga($scoped)
            ->orderBy('urutan')
            ->orderBy('jam_mulai')
            ->get();

        if ($sesiJams->isEmpty() && $scoped) {
            $sesiJams = UjianSesiJam::active()
                ->whereNull('lembaga_id')
                ->orderBy('urutan')
                ->orderBy('jam_mulai')
                ->get();
        }

        return view('ujian.sesi-index', compact('kelases', 'mapels', 'gurus', 'ujians', 'sesiJams'));
    }

    /**
     * Tampilan Mode Layar Penuh (Proyektor Kelas) dengan Timer per Nomor Soal
     */
    public function proyektor(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $ujian->load(['mapel', 'kelas', 'guru', 'soals']);

        $soalsPg = $ujian->soals->filter(fn ($s) => ($s->tipe_soal ?? 'pg') !== 'essay')->values();
        $soalsEssay = $ujian->soals->filter(fn ($s) => ($s->tipe_soal ?? 'pg') === 'essay')->values();

        // Fallback PG jika belum ada butir soal PG di tabel ujian_soal
        if ($soalsPg->isEmpty() && $ujian->hasPg()) {
            $dummyPg = [];
            for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
                $dummyPg[] = new UjianSoal([
                    'id'          => $no,
                    'tipe_soal'   => 'pg',
                    'nomor_soal'  => $no,
                    'pertanyaan'  => "Soal Pilihan Ganda nomor {$no}. Silakan kerjakan dan hitamkan bulatan jawaban pada lembar jawab LJK Anda.",
                    'opsi_a'      => 'Pilihan A',
                    'opsi_b'      => 'Pilihan B',
                    'opsi_c'      => 'Pilihan C',
                    'opsi_d'      => 'Pilihan D',
                    'opsi_e'      => $ujian->jumlah_opsi == 5 ? 'Pilihan E' : null,
                    'timer_detik' => $ujian->timer_default ?: 90,
                ]);
            }
            $soalsPg = collect($dummyPg);
        }

        // Fallback Essay jika belum ada butir soal Essay di tabel ujian_soal
        if ($soalsEssay->isEmpty() && $ujian->hasEssay()) {
            $dummyEssay = [];
            for ($no = 1; $no <= $ujian->jumlah_soal_essay; $no++) {
                $dummyEssay[] = new UjianSoal([
                    'id'          => 10000 + $no,
                    'tipe_soal'   => 'essay',
                    'nomor_soal'  => $no,
                    'pertanyaan'  => "Soal Essay nomor {$no}. Silakan tuliskan jawaban uraian Anda pada kolom Jawaban Essay di Lembar Jawab.",
                    'timer_detik' => $ujian->timer_essay_default ?: 180,
                ]);
            }
            $soalsEssay = collect($dummyEssay);
        }

        $soals = $soalsPg->concat($soalsEssay)->values();
        $activeSlot = $request->input('jam_ujian', 'Jam Sesi Ujian');

        return view('ujian.proyektor', compact('ujian', 'soals', 'activeSlot'));
    }

    // =========================================================================
    // 3B. SUB MENU: DAFTAR HADIR & BERITA ACARA UJIAN (DESKTOP + MOBILE FLUTTER)
    // =========================================================================

    /**
     * Helper terpadu menyusun data peserta, status kehadiran, dan berita acara untuk satu ujian.
     */
    protected function buildBeritaAcaraContext(Ujian $ujian, ?Lembaga $scoped): array
    {
        $ujian->loadMissing(['mapel', 'kelas.lembaga', 'guru', 'beritaAcara.sesiJam', 'beritaAcara.pengawas1', 'beritaAcara.pengawas2']);

        $lembagaUjian = $ujian->kelas
            ? $this->resolveLembagaForKelas($ujian->kelas, $scoped)
            : ($ujian->lembaga_id ? Lembaga::find($ujian->lembaga_id) : $scoped);
        $kopJenjang = $lembagaUjian?->jenjang_key ?? $ujian->kelas?->jenjang ?? $scoped?->jenjang_key ?? 'yayasan';
        $kop = Lembaga::kopForJenjang($kopJenjang);

        $siswas = $ujian->kelas
            ? $this->getSiswasForKelas($ujian->kelas, $scoped, $lembagaUjian)
            : collect();

        $hadirMap = UjianDaftarHadir::where('ujian_id', $ujian->id)
            ->get()
            ->keyBy('siswa_id');

        $pesertaRows = collect();
        $counts = ['seharusnya' => $siswas->count(), 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'tidak_hadir' => 0];
        $tidakHadirList = collect();

        foreach ($siswas as $idx => $s) {
            $rec = $hadirMap->get($s->id);
            $nomorUjian = $rec?->nomor_ujian ?: str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $status = strtolower((string) ($rec?->status ?: 'hadir'));
            if (!in_array($status, UjianDaftarHadir::STATUSES, true)) {
                $status = 'hadir';
            }
            $keterangan = (string) ($rec?->keterangan ?? '');

            $counts[$status]++;
            if ($status !== 'hadir') {
                $counts['tidak_hadir']++;
            }

            $rowObj = (object) [
                'siswa'       => $s,
                'siswa_id'    => $s->id,
                'nomor_urut'  => $idx + 1,
                'nomor_ujian' => $nomorUjian,
                'nama'        => $s->nama_lengkap,
                'nisn'        => $s->nisn ?: '-',
                'status'      => $status,
                'keterangan'  => $keterangan,
                'saved'       => $rec !== null,
            ];

            $pesertaRows->push($rowObj);
            if ($status !== 'hadir') {
                $tidakHadirList->push($rowObj);
            }
        }

        $beritaAcara = $ujian->beritaAcara;
        $hasSavedDaftarHadir = $hadirMap->isNotEmpty();

        return [
            'lembaga'             => $lembagaUjian,
            'kop'                 => $kop,
            'pesertaRows'         => $pesertaRows,
            'tidakHadirList'      => $tidakHadirList,
            'counts'              => $counts,
            'beritaAcara'         => $beritaAcara,
            'hasSavedDaftarHadir' => $hasSavedDaftarHadir,
        ];
    }

    /**
     * Halaman Daftar Hadir & Berita Acara Ujian (Desktop + Mobile Flutter-style)
     */
    public function beritaAcaraIndex(Request $request)
    {
        $scoped = $this->scopedFormal();
        $ujians = Ujian::with(['mapel', 'kelas.lembaga', 'guru', 'beritaAcara'])
            ->withCount('daftarHadirs')
            ->forLembaga($scoped)
            ->get()
            ->sortBy(function (Ujian $u) {
                $tingkat = str_pad((string) ($u->kelas?->tingkat ?? 99), 2, '0', STR_PAD_LEFT);
                $urutan = str_pad((string) ($u->kelas?->urutan ?? 99), 2, '0', STR_PAD_LEFT);
                $kelasNama = strtolower(trim((string) ($u->kelas?->nama_kelas ?? 'zzz')));
                $mapelNama = strtolower(trim((string) ($u->mapel?->mata_pelajaran ?? 'zzz')));
                $ujianNama = strtolower(trim((string) $u->nama_ujian));

                return "{$tingkat}_{$urutan}_{$kelasNama}_{$mapelNama}_{$ujianNama}";
            })
            ->values();

        $filterKelasId = $request->filled('filter_kelas_id') ? (int) $request->input('filter_kelas_id') : null;
        $filterMapelId = $request->filled('filter_mapel_id') ? (int) $request->input('filter_mapel_id') : null;

        $kelasOptions = $ujians->map(fn ($u) => $u->kelas)->filter()->unique('id')->values();
        $mapelOptions = $ujians->map(fn ($u) => $u->mapel)->filter()->unique('id')->sortBy(fn ($m) => strtolower((string) $m->mata_pelajaran))->values();

        $filteredUjians = $ujians->filter(function (Ujian $u) use ($filterKelasId, $filterMapelId) {
            if ($filterKelasId && (int) $u->kelas_id !== $filterKelasId) {
                return false;
            }
            if ($filterMapelId && (int) $u->mapel_id !== $filterMapelId) {
                return false;
            }

            return true;
        })->values();

        $selectedUjianId = $request->input('ujian_id');
        $ujian = $selectedUjianId ? $filteredUjians->firstWhere('id', (int) $selectedUjianId) : null;
        if (!$ujian) {
            $ujian = $filteredUjians->first();
        }
        $activeTab = $request->input('tab') === 'berita_acara' ? 'berita_acara' : 'daftar_hadir';

        $sesiJams = UjianSesiJam::active()
            ->forLembaga($scoped)
            ->orderBy('urutan')
            ->orderBy('jam_mulai')
            ->get();
        if ($sesiJams->isEmpty() && $scoped) {
            $sesiJams = UjianSesiJam::active()
                ->whereNull('lembaga_id')
                ->orderBy('urutan')
                ->orderBy('jam_mulai')
                ->get();
        }
        $gurus = $this->scopedGurus();

        $ctx = $ujian
            ? $this->buildBeritaAcaraContext($ujian, $scoped)
            : [
                'lembaga'             => $scoped,
                'kop'                 => null,
                'pesertaRows'         => collect(),
                'tidakHadirList'      => collect(),
                'counts'              => ['seharusnya' => 0, 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'tidak_hadir' => 0],
                'beritaAcara'         => null,
                'hasSavedDaftarHadir' => false,
            ];

        return view('ujian.berita-acara', array_merge(
            [
                'ujians'        => $filteredUjians,
                'allUjians'     => $ujians,
                'ujian'         => $ujian,
                'activeTab'     => $activeTab,
                'kelasOptions'  => $kelasOptions,
                'mapelOptions'  => $mapelOptions,
                'filterKelasId' => $filterKelasId,
                'filterMapelId' => $filterMapelId,
                'sesiJams'      => $sesiJams,
                'gurus'         => $gurus,
            ],
            $ctx
        ));
    }

    /**
     * Simpan Daftar Hadir Peserta Ujian & sinkronkan otomatis ke ringkasan Berita Acara
     */
    public function saveDaftarHadir(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();
        $ujian->load(['kelas.lembaga']);

        $validated = $request->validate([
            'status'       => 'required|array',
            'status.*'     => 'required|in:hadir,sakit,izin,alpa',
            'keterangan'   => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:255',
            'nomor_ujian'  => 'nullable|array',
            'nomor_ujian.*'=> 'nullable|string|max:20',
        ]);

        $lembagaUjian = $ujian->kelas
            ? $this->resolveLembagaForKelas($ujian->kelas, $scoped)
            : ($ujian->lembaga_id ? Lembaga::find($ujian->lembaga_id) : $scoped);
        $siswas = $ujian->kelas ? $this->getSiswasForKelas($ujian->kelas, $scoped, $lembagaUjian) : collect();

        $statusInput = $validated['status'];
        $ketInput = $validated['keterangan'] ?? [];
        $noInput = $validated['nomor_ujian'] ?? [];
        $userId = Auth::id();

        $hadirCount = 0;
        $tidakHadirCount = 0;
        $absentIds = [];
        $removedHasils = 0;

        DB::transaction(function () use ($ujian, $siswas, $lembagaUjian, $statusInput, $ketInput, $noInput, $userId, &$hadirCount, &$tidakHadirCount, &$absentIds, &$removedHasils) {
            foreach ($siswas as $idx => $s) {
                $sid = $s->id;
                $st = strtolower((string) ($statusInput[$sid] ?? 'hadir'));
                if (!in_array($st, UjianDaftarHadir::STATUSES, true)) {
                    $st = 'hadir';
                }
                $ket = trim((string) ($ketInput[$sid] ?? ''));
                $noUjian = trim((string) ($noInput[$sid] ?? '')) ?: str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);

                if ($st === 'hadir') {
                    $hadirCount++;
                } else {
                    $tidakHadirCount++;
                    $absentIds[] = (int) $sid;
                }

                UjianDaftarHadir::updateOrCreate(
                    ['ujian_id' => $ujian->id, 'siswa_id' => $sid],
                    [
                        'nomor_ujian'  => $noUjian,
                        'status'       => $st,
                        'keterangan'   => $ket !== '' ? $ket : null,
                        'dicatat_oleh' => $userId,
                    ]
                );
            }

            // Bersihkan otomatis data nilai ujian milik siswa yang tercatat tidak hadir (sakit/izin/alpa)
            if (!empty($absentIds)) {
                $removedHasils = UjianHasil::where('ujian_id', $ujian->id)
                    ->whereIn('siswa_id', $absentIds)
                    ->delete();
            }

            $existingBa = UjianBeritaAcara::where('ujian_id', $ujian->id)->first();
            $baPayload = [
                'lembaga_id'         => $lembagaUjian?->id ?? $ujian->lembaga_id,
                'jumlah_seharusnya'  => $siswas->count(),
                'jumlah_hadir'       => $hadirCount,
                'jumlah_tidak_hadir' => $tidakHadirCount,
                'updated_by'         => $userId,
            ];

            if (!$existingBa) {
                $baPayload['tanggal_pelaksanaan'] = $ujian->tanggal_ujian?->toDateString() ?? now()->toDateString();
                $baPayload['ruang'] = $ujian->kelas ? ('Ruang ' . $ujian->kelas->nama_kelas) : null;
                $baPayload['pengawas_1_id'] = $ujian->guru_id ?: $userId;
                $baPayload['pengawas_1_nama'] = $ujian->guru?->name ?: Auth::user()?->name;
                $baPayload['jumlah_ljk_terkumpul'] = $hadirCount;
                $baPayload['catatan_kejadian'] = UjianBeritaAcara::defaultCatatan();
                $baPayload['status'] = 'draft';
            } elseif ((int) $existingBa->jumlah_ljk_terkumpul === (int) $existingBa->jumlah_hadir) {
                // Otomatis ikut perbarui LJK terkumpul jika sebelumnya mengikuti jumlah hadir
                $baPayload['jumlah_ljk_terkumpul'] = $hadirCount;
            }

            UjianBeritaAcara::updateOrCreate(
                ['ujian_id' => $ujian->id],
                $baPayload
            );
        });

        $successMsg = "Daftar hadir tersimpan ({$hadirCount} hadir, {$tidakHadirCount} tidak hadir) dan otomatis disinkronkan ke Berita Acara.";
        if ($removedHasils > 0) {
            $successMsg .= " {$removedHasils} data nilai milik siswa tidak hadir otomatis dibersihkan dari daftar nilai.";
        }

        return redirect()
            ->route('ujian.berita-acara', ['ujian_id' => $ujian->id, 'tab' => 'daftar_hadir'])
            ->with('success', $successMsg);
    }

    /**
     * Simpan Berita Acara Pelaksanaan Ujian
     */
    public function saveBeritaAcara(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();

        $validated = $request->validate([
            'ujian_sesi_jam_id'    => 'nullable|exists:ujian_sesi_jams,id',
            'tanggal_pelaksanaan'  => 'required|date',
            'jam_mulai'            => 'nullable|string|max:10',
            'jam_selesai'          => 'nullable|string|max:10',
            'ruang'                => 'nullable|string|max:80',
            'pengawas_1_id'        => 'nullable|exists:users,id',
            'pengawas_1_nama'      => 'nullable|string|max:150',
            'pengawas_2_id'        => 'nullable|exists:users,id',
            'pengawas_2_nama'      => 'nullable|string|max:150',
            'jumlah_ljk_terkumpul' => 'nullable|integer|min:0|max:500',
            'catatan_kejadian'     => 'nullable|string|max:5000',
            'status'               => 'nullable|in:draft,selesai',
        ]);

        $ctx = $this->buildBeritaAcaraContext($ujian, $scoped);
        $sesiJam = !empty($validated['ujian_sesi_jam_id'])
            ? UjianSesiJam::find($validated['ujian_sesi_jam_id'])
            : null;

        $jamMulai = trim((string) ($validated['jam_mulai'] ?? '')) ?: ($sesiJam?->jam_mulai_formatted ?: null);
        $jamSelesai = trim((string) ($validated['jam_selesai'] ?? '')) ?: ($sesiJam?->jam_selesai_formatted ?: null);

        $p1Nama = trim((string) ($validated['pengawas_1_nama'] ?? ''));
        if ($p1Nama === '' && !empty($validated['pengawas_1_id'])) {
            $p1Nama = (string) (User::find($validated['pengawas_1_id'])?->name ?? '');
        }
        $p2Nama = trim((string) ($validated['pengawas_2_nama'] ?? ''));
        if ($p2Nama === '' && !empty($validated['pengawas_2_id'])) {
            $p2Nama = (string) (User::find($validated['pengawas_2_id'])?->name ?? '');
        }

        UjianBeritaAcara::updateOrCreate(
            ['ujian_id' => $ujian->id],
            [
                'lembaga_id'           => $ctx['lembaga']?->id ?? $ujian->lembaga_id,
                'ujian_sesi_jam_id'    => $validated['ujian_sesi_jam_id'] ?? null,
                'tanggal_pelaksanaan'  => $validated['tanggal_pelaksanaan'],
                'jam_mulai'            => $jamMulai,
                'jam_selesai'          => $jamSelesai,
                'ruang'                => trim((string) ($validated['ruang'] ?? '')) ?: ($ujian->kelas ? ('Ruang ' . $ujian->kelas->nama_kelas) : null),
                'pengawas_1_id'        => $validated['pengawas_1_id'] ?? null,
                'pengawas_1_nama'      => $p1Nama !== '' ? $p1Nama : null,
                'pengawas_2_id'        => $validated['pengawas_2_id'] ?? null,
                'pengawas_2_nama'      => $p2Nama !== '' ? $p2Nama : null,
                'jumlah_seharusnya'    => $ctx['counts']['seharusnya'],
                'jumlah_hadir'         => $ctx['counts']['hadir'],
                'jumlah_tidak_hadir'   => $ctx['counts']['tidak_hadir'],
                'jumlah_ljk_terkumpul' => isset($validated['jumlah_ljk_terkumpul']) && $validated['jumlah_ljk_terkumpul'] !== ''
                    ? (int) $validated['jumlah_ljk_terkumpul']
                    : $ctx['counts']['hadir'],
                'catatan_kejadian'     => trim((string) ($validated['catatan_kejadian'] ?? '')) ?: UjianBeritaAcara::defaultCatatan(),
                'status'               => $validated['status'] ?? 'selesai',
                'updated_by'           => Auth::id(),
            ]
        );

        return redirect()
            ->route('ujian.berita-acara', ['ujian_id' => $ujian->id, 'tab' => 'berita_acara'])
            ->with('success', 'Berita Acara Pelaksanaan Ujian berhasil disimpan.');
    }

    /**
     * Cetak Daftar Hadir Peserta Ujian (A4 Resmi Berkop Lembaga — mode blanko TTD atau rekap status terisi)
     */
    public function cetakDaftarHadir(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();
        $ctx = $this->buildBeritaAcaraContext($ujian, $scoped);
        $mode = $request->input('mode') === 'terisi' ? 'terisi' : 'blanko';

        return view('ujian.cetak-daftar-hadir', array_merge(
            compact('ujian', 'mode'),
            $ctx
        ));
    }

    /**
     * Cetak Berita Acara Pelaksanaan Ujian (A4 Resmi Berkop Lembaga, opsional ?paket=1 gabung Daftar Hadir)
     */
    public function cetakBeritaAcara(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();
        $ctx = $this->buildBeritaAcaraContext($ujian, $scoped);
        $includeDaftarHadir = $request->boolean('paket', false);
        $mode = $request->input('mode') === 'terisi' ? 'terisi' : 'blanko';

        return view('ujian.cetak-berita-acara', array_merge(
            compact('ujian', 'includeDaftarHadir', 'mode'),
            $ctx
        ));
    }

    // =========================================================================
    // 4. SUB MENU: KOREKSI UJIAN (OMR + QR CODE BATCH SCAN)
    // =========================================================================

    /**
     * Helper daftar siswa kelas untuk ujian tertentu (aktif, izin pulang, sakit)
     */
    protected function getSiswasForUjian(?Ujian $ujian, ?Lembaga $scoped)
    {
        $siswasKelas = collect();
        if ($ujian && $ujian->kelas_id && $ujian->kelas) {
            $siswasKelas = $this->getSiswasForKelas($ujian->kelas, $scoped);
        }
        if ($siswasKelas->isEmpty()) {
            $fallback = Siswa::with('pendaftaran')
                ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('', 'aktif', 'pulang', 'sakit')");
            if ($scoped) {
                $fallback->forLembaga($scoped->kode);
            }
            $siswasKelas = $fallback->orderBy('nama_lengkap')->take(100)->get();
        }

        return $siswasKelas;
    }

    /**
     * Hitung jumlah hasil ujian peserta hadir (mengecualikan siswa sakit/izin/alpa) untuk sekumpulan ujian sekaligus.
     *
     * @param \Illuminate\Support\Collection<int, Ujian> $ujians
     * @return array<int, int>
     */
    private function getPesertaHasilsCountMap($ujians): array
    {
        $ids = $ujians->pluck('id')->map(fn ($id) => (int) $id)->filter()->values()->all();
        if (empty($ids)) {
            return [];
        }

        return DB::table('ujian_hasil as uh')
            ->whereIn('uh.ujian_id', $ids)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('ujian_daftar_hadirs as dh')
                    ->whereColumn('dh.ujian_id', 'uh.ujian_id')
                    ->whereColumn('dh.siswa_id', 'uh.siswa_id')
                    ->whereIn('dh.status', ['sakit', 'izin', 'alpa']);
            })
            ->select('uh.ujian_id', DB::raw('COUNT(*) as total'))
            ->groupBy('uh.ujian_id')
            ->pluck('total', 'uh.ujian_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * Ambil daftar seluruh ujian pada room/lembaga aktif dalam urutan rapi (Tingkat -> Kelas -> Mapel -> Nama Ujian)
     */
    private function getSortedUjiansForPicker(?Lembaga $scoped)
    {
        $allUjians = Ujian::with(['mapel', 'kelas.lembaga', 'guru'])
            ->withCount('hasils')
            ->forLembaga($scoped)
            ->get()
            ->sortBy(function (Ujian $u) {
                $tingkat = str_pad((string) ($u->kelas?->tingkat ?? 99), 2, '0', STR_PAD_LEFT);
                $urutan = str_pad((string) ($u->kelas?->urutan ?? 99), 2, '0', STR_PAD_LEFT);
                $kelasNama = strtolower(trim((string) ($u->kelas?->nama_kelas ?? 'zzz')));
                $mapelNama = strtolower(trim((string) ($u->mapel?->mata_pelajaran ?? 'zzz')));
                $ujianNama = strtolower(trim((string) $u->nama_ujian));

                return "{$tingkat}_{$urutan}_{$kelasNama}_{$mapelNama}_{$ujianNama}";
            })
            ->values();

        $pesertaCountMap = $this->getPesertaHasilsCountMap($allUjians);
        foreach ($allUjians as $u) {
            $u->peserta_hasils_count = $pesertaCountMap[$u->id] ?? 0;
        }

        return $allUjians;
    }

    /**
     * Helper internal untuk membangun data halaman Koreksi LJK (filter Kelas, Mapel, kunci, & lookup ujian)
     */
    private function buildKoreksiViewData(Request $request, ?Ujian $forcedUjian = null): array
    {
        $scoped = $this->scopedFormal();
        $allUjians = $this->getSortedUjiansForPicker($scoped);

        $filterKelasId = $request->filled('filter_kelas_id') ? (int) $request->input('filter_kelas_id') : null;
        $filterMapelId = $request->filled('filter_mapel_id') ? (int) $request->input('filter_mapel_id') : null;

        $kelasOptions = $allUjians->map(fn ($u) => $u->kelas)
            ->filter()
            ->unique('id')
            ->values();
        $mapelOptions = $allUjians->map(fn ($u) => $u->mapel)
            ->filter()
            ->unique('id')
            ->sortBy(fn ($m) => strtolower((string) $m->mata_pelajaran))
            ->values();

        $filteredUjians = $allUjians->filter(function (Ujian $u) use ($filterKelasId, $filterMapelId) {
            if ($filterKelasId && (int) $u->kelas_id !== $filterKelasId) {
                return false;
            }
            if ($filterMapelId && (int) $u->mapel_id !== $filterMapelId) {
                return false;
            }
            return true;
        })->values();

        if ($forcedUjian) {
            $ujian = $allUjians->firstWhere('id', (int) $forcedUjian->id) ?: $forcedUjian->load(['mapel', 'kelas.lembaga', 'guru']);
            if (!$filteredUjians->contains('id', $ujian->id)) {
                $filteredUjians = $allUjians;
            }
        } else {
            $selectedUjianId = $request->input('ujian_id');
            $ujian = $selectedUjianId ? $filteredUjians->firstWhere('id', (int) $selectedUjianId) : null;
            if (!$ujian && $selectedUjianId) {
                $ujian = $allUjians->firstWhere('id', (int) $selectedUjianId);
            }
            if (!$ujian) {
                $ujian = $filteredUjians->first();
            }
        }

        $siswasKelas = $this->getSiswasForUjian($ujian, $scoped);
        $absentMap = $ujian ? $ujian->getAbsentStatusMap() : [];
        $absentIds = array_keys($absentMap);
        $siswasHadir = !empty($absentIds)
            ? $siswasKelas->reject(fn ($sw) => in_array((int) $sw->id, $absentIds, true))->values()
            : $siswasKelas;

        $hasilsBySiswa = $ujian
            ? UjianHasil::where('ujian_id', $ujian->id)
                ->when(!empty($absentIds), fn ($q) => $q->whereNotIn('siswa_id', $absentIds))
                ->get()
                ->keyBy('siswa_id')
            : collect();
        $pesertaDikoreksiCount = $hasilsBySiswa->count();
        $activeTab = $request->input('tab', ($ujian && !$ujian->hasPg() && $ujian->hasEssay()) ? 'essay' : 'omr');

        $kunciMap = $ujian ? $ujian->kuncis()->pluck('kunci_jawaban', 'nomor_soal')->all() : [];
        $bobotMap = $ujian ? $ujian->kuncis()->pluck('bobot', 'nomor_soal')->all() : [];

        // Peta ringkas seluruh ujian lembaga ini untuk deteksi cepat salah mapel dari QR/Barcode di browser
        $ujianLookup = $allUjians->mapWithKeys(function (Ujian $u) {
            return [
                (string) $u->id => [
                    'id'    => $u->id,
                    'kode'  => $u->kode_ujian,
                    'nama'  => $u->nama_ujian,
                    'mapel' => $u->mapel?->mata_pelajaran ?? '-',
                    'kelas' => $u->kelas?->nama_kelas ?? '-',
                    'soal'  => $u->ringkasan_soal . ($u->hasPg() ? " ({$u->jumlah_opsi} Opsi)" : ''),
                    'url'   => route('ujian.koreksi', ['ujian_id' => $u->id]),
                ],
            ];
        })->all();

        return [
            'ujians'                => $filteredUjians,
            'allUjians'             => $allUjians,
            'allUjiansCount'        => $allUjians->count(),
            'ujian'                 => $ujian,
            'siswasKelas'           => $siswasKelas,
            'siswasHadir'           => $siswasHadir,
            'absentMap'             => $absentMap,
            'hasilsBySiswa'         => $hasilsBySiswa,
            'pesertaDikoreksiCount' => $pesertaDikoreksiCount,
            'activeTab'             => $activeTab,
            'kelasOptions'          => $kelasOptions,
            'mapelOptions'          => $mapelOptions,
            'filterKelasId'         => $filterKelasId,
            'filterMapelId'         => $filterMapelId,
            'kunciMap'              => $kunciMap,
            'bobotMap'              => $bobotMap,
            'ujianLookup'           => $ujianLookup,
        ];
    }

    /**
     * Sub menu 4: Halaman Koreksi LJK & Input/Upload Nilai Essay
     */
    public function koreksiIndex(Request $request)
    {
        return view('ujian.upload-scan', $this->buildKoreksiViewData($request));
    }

    /**
     * Upload scan LJK & Input/Upload Nilai Essay untuk satu ujian
     */
    public function uploadScan(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);

        return view('ujian.upload-scan', $this->buildKoreksiViewData($request, $ujian));
    }

    /**
     * Proses Pemindaian File PDF / Gambar (Sequential Batch Processing & Per-Page Client-Rendered JPEG)
     */
    public function processScan(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        // Tangani kasus ukuran file melebihi batas upload PHP server sebelum validasi Laravel
        $rawError = $_FILES['file_scan']['error'] ?? UPLOAD_ERR_OK;
        if (in_array($rawError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $maxUpload = ini_get('upload_max_filesize') ?: '2M';
            return response()->json([
                'success' => false,
                'message' => "Ukuran file melebihi batas upload server ({$maxUpload}). Silakan muat ulang halaman (Ctrl+F5) agar fitur kompresi otomatis per halaman aktif.",
            ], 422);
        }

        $request->validate([
            'file_scan'   => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:51200',
            'page_number' => 'nullable|integer|min:1|max:500',
            'qr_payload'  => 'nullable|string|max:1000',
        ], [
            'file_scan.required' => 'Berkas hasil scan wajib dipilih.',
            'file_scan.uploaded' => 'Berkas gagal diunggah ke server. Pastikan ukuran berkas tidak melebihi batas upload server (' . (ini_get('upload_max_filesize') ?: '2M') . ').',
            'file_scan.mimes'    => 'Format berkas harus berupa PDF, JPG, JPEG, atau PNG.',
            'file_scan.max'      => 'Ukuran berkas maksimal 50 MB.',
        ]);

        $file = $request->file('file_scan');
        $tempPath = $file->getRealPath();
        $pageNumber = max(1, (int) $request->input('page_number', 1));
        $qrPayload = $request->input('qr_payload');

        $scanner = new OmrScannerService();

        try {
            $result = $scanner->processFile($ujian, $tempPath, null, $pageNumber, is_string($qrPayload) ? $qrPayload : null);

            $salahUjian = (int) ($result['salah_ujian'] ?? 0);
            $summaryMessage = $salahUjian > 0
                ? "Terdeteksi {$salahUjian} lembar LJK milik ujian/mata pelajaran lain. Nilai tidak disimpan ke ujian ini."
                : "Pemindaian selesai: {$result['total_halaman']} halaman diproses ({$result['berhasil']} siswa berhasil dicocokkan, {$result['perlu_cek']} perlu cek manual).";

            return response()->json([
                'success' => true,
                'message' => $summaryMessage,
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses file: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Simpan input langsung Nilai Essay (0-100) oleh Guru per siswa dan hitung ulang Nilai Akhir
     */
    public function saveNilaiEssay(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();

        $request->validate([
            'nilai_essay'   => 'required|array',
            'nilai_essay.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $inputs = $request->input('nilai_essay', []);
        $absentLookup = array_flip($ujian->getAbsentSiswaIds());
        $savedCount = 0;

        DB::transaction(function () use ($ujian, $scoped, $inputs, $absentLookup, &$savedCount) {
            foreach ($inputs as $siswaIdRaw => $valRaw) {
                $siswaId = (int) $siswaIdRaw;
                if ($siswaId <= 0 || isset($absentLookup[$siswaId])) {
                    continue;
                }

                $siswaQuery = Siswa::whereKey($siswaId);
                if ($scoped) {
                    $siswaQuery->forLembaga($scoped->kode);
                }
                if (!$siswaQuery->exists()) {
                    continue;
                }

                $existing = UjianHasil::where('ujian_id', $ujian->id)
                    ->where('siswa_id', $siswaId)
                    ->first();

                $isBlank = ($valRaw === null || trim((string) $valRaw) === '');

                if ($isBlank) {
                    if ($existing && $existing->nilai_essay !== null) {
                        $nilaiPg = $existing->nilai_pg !== null ? (float) $existing->nilai_pg : 0.0;
                        $existing->update([
                            'nilai_essay' => null,
                            'nilai_akhir' => $ujian->hitungNilaiAkhir($nilaiPg, null),
                        ]);
                        $savedCount++;
                    }
                    continue;
                }

                $nilaiEssay = round((float) str_replace(',', '.', (string) $valRaw), 2);
                $nilaiEssay = max(0.0, min(100.0, $nilaiEssay));

                if ($existing) {
                    $nilaiPg = $existing->nilai_pg !== null ? (float) $existing->nilai_pg : 0.0;
                    $existing->update([
                        'nilai_pg'    => $nilaiPg,
                        'nilai_essay' => $nilaiEssay,
                        'nilai_akhir' => $ujian->hitungNilaiAkhir($nilaiPg, $nilaiEssay),
                    ]);
                } else {
                    $nilaiPg = 0.0;
                    UjianHasil::create([
                        'ujian_id'      => $ujian->id,
                        'siswa_id'      => $siswaId,
                        'jawaban_siswa' => [],
                        'jumlah_benar'  => 0,
                        'jumlah_salah'  => 0,
                        'jumlah_kosong' => (int) $ujian->jumlah_soal,
                        'nilai_pg'      => $nilaiPg,
                        'nilai_essay'   => $nilaiEssay,
                        'nilai_akhir'   => $ujian->hitungNilaiAkhir($nilaiPg, $nilaiEssay),
                        'status_scan'   => 'valid',
                        'catatan_scan'  => $ujian->hasPg()
                            ? 'Nilai Essay diinput Guru (LJK PG belum discan).'
                            : 'Nilai Essay diinput oleh Guru.',
                        'waktu_scan'    => now(),
                    ]);
                }

                $savedCount++;
            }
        });

        return redirect()->route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay'])
            ->with('success', "Nilai Essay untuk {$savedCount} siswa berhasil disimpan dan Nilai Akhir otomatis diperbarui.");
    }

    /**
     * Unduh Template Excel (.xlsx) untuk Upload Nilai Essay oleh Guru
     */
    public function downloadTemplateNilaiEssay(Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $ujian->load(['mapel', 'kelas']);

        $absentIds = $ujian->getAbsentSiswaIds();
        $siswas = $this->getSiswasForUjian($ujian, $this->scopedFormal());
        if (!empty($absentIds)) {
            $siswas = $siswas->reject(fn ($sw) => in_array((int) $sw->id, $absentIds, true))->values();
        }
        $hasilsBySiswa = UjianHasil::where('ujian_id', $ujian->id)->get()->keyBy('siswa_id');
        $weights = $ujian->getEffectiveWeights();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai Essay');

        $sheet->setCellValue('A1', 'TEMPLATE UPLOAD NILAI ESSAY UJIAN');
        $sheet->setCellValue('A2', 'Ujian: ' . $ujian->nama_ujian . ' | Kelas: ' . ($ujian->kelas?->nama_kelas ?? '-') . ' | Mapel: ' . ($ujian->mapel?->mata_pelajaran ?? '-'));
        $sheet->setCellValue('A3', "Bobot Penilaian: PG {$weights['pg']}% | Essay {$weights['essay']}% — Isi kolom Nilai Essay dengan angka 0 s.d. 100, jangan ubah ID Siswa.");

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setBold(true);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->getColor()->setRGB('475569');

        $headers = ['ID Siswa', 'NISN', 'Nama Siswa', 'Nilai PG', 'Nilai Essay (0-100)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '5', $h);
            $sheet->getStyle($col . '5')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($col . '5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0052FF');
            $sheet->getStyle($col . '5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $col++;
        }

        $row = 6;
        foreach ($siswas as $siswa) {
            $hasil = $hasilsBySiswa->get($siswa->id);
            $sheet->setCellValue('A' . $row, $siswa->id);
            $sheet->setCellValueExplicit('B' . $row, (string) ($siswa->nisn ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $row, $siswa->nama_lengkap);
            $sheet->setCellValue('D' . $row, $hasil && $hasil->nilai_pg !== null ? (float) $hasil->nilai_pg : '');
            $sheet->setCellValue('E' . $row, $hasil && $hasil->nilai_essay !== null ? (float) $hasil->nilai_essay : '');

            $sheet->getStyle('A' . $row . ':B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $row . ':E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');
            $row++;
        }

        foreach (range('A', 'E') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $ujian->nama_ujian);
        $filename = 'Template_Nilai_Essay_' . trim($safeName, '_') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Upload file Excel/CSV Nilai Essay dari Guru dan hitung ulang Nilai Akhir
     */
    public function uploadNilaiEssay(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();

        $request->validate([
            'file_essay' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ], [
            'file_essay.required' => 'Silakan pilih file Excel/CSV nilai essay terlebih dahulu.',
            'file_essay.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file_essay')->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()->route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay'])
                ->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        // Deteksi baris header otomatis
        $headerIdx = null;
        $colId = null;
        $colNisn = null;
        $colNama = null;
        $colEssay = null;

        foreach ($rows as $idx => $r) {
            if ($idx > 15) {
                break;
            }
            $normalized = array_map(fn ($v) => strtolower(trim((string) $v)), $r);
            foreach ($normalized as $cIdx => $label) {
                if ($label === '') {
                    continue;
                }
                if ($colId === null && (str_contains($label, 'id siswa') || $label === 'id')) {
                    $colId = $cIdx;
                } elseif ($colNisn === null && (str_contains($label, 'nisn') || $label === 'nis')) {
                    $colNisn = $cIdx;
                } elseif ($colNama === null && str_contains($label, 'nama')) {
                    $colNama = $cIdx;
                } elseif ($colEssay === null && (str_contains($label, 'essay') || str_contains($label, 'esai') || str_contains($label, 'uraian'))) {
                    $colEssay = $cIdx;
                }
            }
            if ($colEssay !== null && ($colId !== null || $colNisn !== null || $colNama !== null)) {
                $headerIdx = $idx;
                break;
            }
            $colId = $colNisn = $colNama = $colEssay = null;
        }

        if ($headerIdx === null || $colEssay === null) {
            return redirect()->route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay'])
                ->with('error', 'Header kolom tidak dikenali. Gunakan tombol "Unduh Template Excel" agar format kolom (ID Siswa, NISN, Nama Siswa, Nilai Essay) sesuai.');
        }

        // Indeks siswa di kelas/room agar pencocokan cepat dan aman lintas lembaga
        $allSiswaQuery = Siswa::with('pendaftaran:id,nisn');
        if ($scoped) {
            $allSiswaQuery->forLembaga($scoped->kode);
        }
        $allSiswas = $allSiswaQuery->get(['id', 'nama_lengkap', 'pendaftaran_id']);
        $byId = $allSiswas->keyBy('id');
        $byNisn = [];
        $byNama = [];
        foreach ($allSiswas as $sw) {
            $cleanNisn = preg_replace('/\D+/', '', (string) ($sw->nisn ?? ''));
            if ($cleanNisn !== '') {
                $byNisn[$cleanNisn] = $sw;
            }
            $cleanNama = strtolower(trim(preg_replace('/\s+/', ' ', (string) $sw->nama_lengkap)));
            if ($cleanNama !== '') {
                $byNama[$cleanNama] = $sw;
            }
        }

        $absentLookup = array_flip($ujian->getAbsentSiswaIds());
        $imported = 0;
        $skipped = 0;
        $skippedAbsent = 0;

        DB::transaction(function () use ($rows, $headerIdx, $colId, $colNisn, $colNama, $colEssay, $byId, $byNisn, $byNama, $ujian, $absentLookup, &$imported, &$skipped, &$skippedAbsent) {
            for ($i = $headerIdx + 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                $rawScore = $r[$colEssay] ?? null;

                if ($rawScore === null || trim((string) $rawScore) === '') {
                    continue;
                }

                $scoreStr = str_replace(',', '.', trim((string) $rawScore));
                if (!is_numeric($scoreStr)) {
                    $skipped++;
                    continue;
                }

                $nilaiEssay = round((float) $scoreStr, 2);
                if ($nilaiEssay < 0 || $nilaiEssay > 100) {
                    $skipped++;
                    continue;
                }

                $siswa = null;
                if ($colId !== null && !empty($r[$colId])) {
                    $siswa = $byId->get((int) $r[$colId]);
                }
                if (!$siswa && $colNisn !== null && !empty($r[$colNisn])) {
                    $cleanNisn = preg_replace('/\D+/', '', (string) $r[$colNisn]);
                    $siswa = $byNisn[$cleanNisn] ?? null;
                }
                if (!$siswa && $colNama !== null && !empty($r[$colNama])) {
                    $cleanNama = strtolower(trim(preg_replace('/\s+/', ' ', (string) $r[$colNama])));
                    $siswa = $byNama[$cleanNama] ?? null;
                }

                if (!$siswa) {
                    $skipped++;
                    continue;
                }

                if (isset($absentLookup[(int) $siswa->id])) {
                    $skippedAbsent++;
                    continue;
                }

                $existing = UjianHasil::where('ujian_id', $ujian->id)
                    ->where('siswa_id', $siswa->id)
                    ->first();

                if ($existing) {
                    $nilaiPg = $existing->nilai_pg !== null ? (float) $existing->nilai_pg : 0.0;
                    $existing->update([
                        'nilai_pg'    => $nilaiPg,
                        'nilai_essay' => $nilaiEssay,
                        'nilai_akhir' => $ujian->hitungNilaiAkhir($nilaiPg, $nilaiEssay),
                    ]);
                } else {
                    $nilaiPg = 0.0;
                    UjianHasil::create([
                        'ujian_id'      => $ujian->id,
                        'siswa_id'      => $siswa->id,
                        'jawaban_siswa' => [],
                        'jumlah_benar'  => 0,
                        'jumlah_salah'  => 0,
                        'jumlah_kosong' => (int) $ujian->jumlah_soal,
                        'nilai_pg'      => $nilaiPg,
                        'nilai_essay'   => $nilaiEssay,
                        'nilai_akhir'   => $ujian->hitungNilaiAkhir($nilaiPg, $nilaiEssay),
                        'status_scan'   => 'valid',
                        'catatan_scan'  => $ujian->hasPg()
                            ? 'Nilai Essay diupload Excel (LJK PG belum discan).'
                            : 'Nilai Essay diupload via Excel oleh Guru.',
                        'waktu_scan'    => now(),
                    ]);
                }

                $imported++;
            }
        });

        if ($imported === 0) {
            return redirect()->route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay'])
                ->with('error', 'Tidak ada nilai essay valid yang dapat diimpor. Pastikan kolom Nilai Essay berisi angka 0-100 dan nama/ID siswa cocok.');
        }

        $msg = "Berhasil mengupload Nilai Essay untuk {$imported} siswa dan menghitung ulang Nilai Akhir.";
        if ($skippedAbsent > 0) {
            $msg .= " ({$skippedAbsent} siswa tidak hadir dilewati sesuai Daftar Hadir.)";
        }
        if ($skipped > 0) {
            $msg .= " ({$skipped} baris dilewati karena nilai tidak valid atau siswa tidak ditemukan.)";
        }

        return redirect()->route('ujian.upload-scan', ['ujian' => $ujian->id, 'tab' => 'essay'])
            ->with('success', $msg);
    }

    // =========================================================================
    // 5. SUB MENU: NILAI UJIAN & ANALISIS BUTIR SOAL
    // =========================================================================

    /**
     * Sub menu 5: Rekapitulasi Nilai & Analisis Butir Soal
     */
    public function nilaiIndex(Request $request)
    {
        $scoped = $this->scopedFormal();
        $allUjians = $this->getSortedUjiansForPicker($scoped);

        if ($allUjians->isEmpty()) {
            return view('ujian.hasil-empty', ['ujians' => $allUjians]);
        }

        $filterKelasId = $request->filled('filter_kelas_id') ? (int) $request->input('filter_kelas_id') : null;
        $filterMapelId = $request->filled('filter_mapel_id') ? (int) $request->input('filter_mapel_id') : null;

        $filteredUjians = $allUjians->filter(function (Ujian $u) use ($filterKelasId, $filterMapelId) {
            if ($filterKelasId && (int) $u->kelas_id !== $filterKelasId) {
                return false;
            }
            if ($filterMapelId && (int) $u->mapel_id !== $filterMapelId) {
                return false;
            }
            return true;
        })->values();

        $selectedUjianId = $request->input('ujian_id');
        $ujian = $selectedUjianId ? $allUjians->firstWhere('id', (int) $selectedUjianId) : null;

        if (!$ujian) {
            $pool = $filteredUjians->isNotEmpty() ? $filteredUjians : $allUjians;
            // Prioritaskan ujian yang sudah memiliki nilai peserta agar admin langsung melihat data yang ada
            $ujian = $pool->first(fn (Ujian $u) => (int) ($u->peserta_hasils_count ?? 0) > 0) ?: $pool->first();
        }

        return $this->hasil($request, $ujian, $allUjians);
    }

    /**
     * Dashboard Rekap Nilai Ujian Tertentu
     */
    public function hasil(Request $request, Ujian $ujian, $preloadedUjians = null)
    {
        $this->ensureUjianInRoom($ujian);
        $scoped = $this->scopedFormal();
        $allUjians = $preloadedUjians ?: $this->getSortedUjiansForPicker($scoped);

        $filterKelasId = $request->filled('filter_kelas_id') ? (int) $request->input('filter_kelas_id') : null;
        $filterMapelId = $request->filled('filter_mapel_id') ? (int) $request->input('filter_mapel_id') : null;

        $kelasOptions = $allUjians->map(fn ($u) => $u->kelas)
            ->filter()
            ->unique('id')
            ->values();
        $mapelOptions = $allUjians->map(fn ($u) => $u->mapel)
            ->filter()
            ->unique('id')
            ->sortBy(fn ($m) => strtolower((string) $m->mata_pelajaran))
            ->values();

        $ujians = $allUjians;
        $allUjiansCount = $allUjians->count();

        $ujian->load(['mapel', 'kelas.lembaga', 'guru', 'kuncis', 'daftarHadirs']);

        $tidakHadirList = UjianDaftarHadir::with('siswa')
            ->where('ujian_id', $ujian->id)
            ->whereIn('status', ['sakit', 'izin', 'alpa'])
            ->get()
            ->sortBy(fn ($dh) => strtolower((string) ($dh->siswa?->nama_lengkap ?? '')))
            ->values();
        $absentIds = $tidakHadirList->pluck('siswa_id')->map(fn ($id) => (int) $id)->all();

        $pesertaHasils = UjianHasil::with('siswa')
            ->where('ujian_id', $ujian->id)
            ->when(!empty($absentIds), fn ($q) => $q->whereNotIn('ujian_hasil.siswa_id', $absentIds))
            ->join('siswas', 'siswas.id', '=', 'ujian_hasil.siswa_id')
            ->orderBy('siswas.nama_lengkap')
            ->select('ujian_hasil.*')
            ->get();

        $ujian->peserta_hasils_count = $pesertaHasils->count();

        $hasils = $pesertaHasils;
        $kuncis = $ujian->kuncis->pluck('kunci_jawaban', 'nomor_soal')->all();
        $statistik = $ujian->statistik;
        $analisis = $ujian->analisis_soal;

        $siswaList = collect();
        if ($ujian->kelas_id && $ujian->kelas) {
            $namaKelas = $ujian->kelas->nama_kelas;
            $q = Siswa::where(function ($sub) use ($namaKelas) {
                $sub->where('kelas', $namaKelas)
                    ->orWhereHas('pendaftaran', fn($sq) => $sq->where('kelas', $namaKelas));
            });
            if ($scoped) {
                $q->forLembaga($scoped->kode);
            }
            if (!empty($absentIds)) {
                $q->whereNotIn('id', $absentIds);
            }
            $siswaList = $q->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);
        }
        if ($siswaList->isEmpty()) {
            $fallback = Siswa::query();
            if ($scoped) {
                $fallback->forLembaga($scoped->kode);
            }
            if (!empty($absentIds)) {
                $fallback->whereNotIn('id', $absentIds);
            }
            $siswaList = $fallback->orderBy('nama_lengkap')->take(100)->get(['id', 'nama_lengkap']);
        }

        return view('ujian.hasil', compact(
            'ujians',
            'allUjians',
            'allUjiansCount',
            'kelasOptions',
            'mapelOptions',
            'filterKelasId',
            'filterMapelId',
            'ujian',
            'hasils',
            'pesertaHasils',
            'tidakHadirList',
            'kuncis',
            'statistik',
            'analisis',
            'siswaList'
        ));
    }

    /**
     * Update Koreksi Manual oleh Guru
     */
    public function updateHasilManual(Request $request, Ujian $ujian, UjianHasil $hasil)
    {
        $this->ensureUjianInRoom($ujian);
        if ((int) $hasil->ujian_id !== (int) $ujian->id) {
            abort(404);
        }
        if ($request->filled('siswa_id')) {
            $newSiswaId = (int) $request->input('siswa_id');
            if ($newSiswaId > 0) {
                $absent = $ujian->isSiswaTidakHadir($newSiswaId);
                if ($absent) {
                    $absentSiswa = Siswa::find($newSiswaId);
                    $errMsg = 'Siswa ' . ($absentSiswa?->nama_lengkap ?? 'tersebut') . ' berstatus ' . $absent->status_label . ' (tidak ikut ujian) pada Daftar Hadir. Ubah status ke Hadir di menu Daftar Hadir terlebih dahulu jika mengikuti ujian susulan.';
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 422);
                    }
                    return redirect()->back()->with('error', $errMsg);
                }
            }
            if ($newSiswaId > 0 && $newSiswaId !== (int) $hasil->siswa_id) {
                UjianHasil::where('ujian_id', $ujian->id)
                    ->where('siswa_id', $newSiswaId)
                    ->where('id', '!=', $hasil->id)
                    ->delete();
                $hasil->siswa_id = $newSiswaId;
            }
        }

        $currentAnswers = $hasil->jawaban_siswa ?? [];

        if ($request->has('jawaban') && is_array($request->input('jawaban'))) {
            $inputAnswers = $request->input('jawaban');
            foreach ($inputAnswers as $no => $ans) {
                $noInt = (int) $no;
                if ($noInt >= 1 && $noInt <= $ujian->jumlah_soal) {
                    $ansClean = trim((string) $ans);
                    $currentAnswers[$noInt] = ($ansClean !== '' && strtolower($ansClean) !== 'null') ? strtoupper($ansClean) : null;
                }
            }
        } elseif ($request->filled('nomor_soal') && $ujian->jumlah_soal > 0) {
            $validated = $request->validate([
                'nomor_soal' => 'required|integer|min:1|max:' . $ujian->jumlah_soal,
                'jawaban'    => 'nullable|string|in:A,B,C,D,E,GANDA,null',
            ]);

            $nomor = $validated['nomor_soal'];
            $jawabanBaru = $validated['jawaban'] === 'null' ? null : $validated['jawaban'];
            $currentAnswers[$nomor] = $jawabanBaru;
        }

        $nilaiEssay = $hasil->nilai_essay !== null ? (float) $hasil->nilai_essay : null;
        if ($request->has('nilai_essay')) {
            $rawEs = $request->input('nilai_essay');
            if ($rawEs === null || trim((string) $rawEs) === '') {
                $nilaiEssay = null;
            } else {
                $request->validate(['nilai_essay' => 'numeric|min:0|max:100']);
                $nilaiEssay = round((float) $rawEs, 2);
            }
        }

        $kunciMap = $ujian->kuncis->pluck('kunci_jawaban', 'nomor_soal')->all();
        $bobotMap = $ujian->kuncis->pluck('bobot', 'nomor_soal')->all();
        $totalSkorMaks = array_sum($bobotMap) ?: ($ujian->jumlah_soal * ($ujian->bobot_benar ?: 1.0));

        $benar = 0;
        $salah = 0;
        $kosong = 0;
        $totalDidapat = 0.0;
        $gandaNumbers = [];

        for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
            $jawab = $currentAnswers[$no] ?? null;
            $kunci = $kunciMap[$no] ?? null;
            $b = (float) ($bobotMap[$no] ?? $ujian->bobot_benar ?? 1.0);

            if ($jawab === 'GANDA') {
                $gandaNumbers[] = $no;
                $salah++;
            } elseif ($jawab === null) {
                $kosong++;
            } elseif ($kunci && strtoupper($jawab) === strtoupper($kunci)) {
                $benar++;
                $totalDidapat += $b;
            } else {
                $salah++;
            }
        }

        $hasGanda = !empty($gandaNumbers);
        $nilaiPg = $totalSkorMaks > 0 ? round(($totalDidapat / $totalSkorMaks) * 100, 2) : 0.0;
        $nilaiAkhir = $ujian->hitungNilaiAkhir($nilaiPg, $nilaiEssay);

        $hasil->update([
            'siswa_id'      => $hasil->siswa_id,
            'jawaban_siswa' => $currentAnswers,
            'jumlah_benar'  => $benar,
            'jumlah_salah'  => $salah,
            'jumlah_kosong' => $kosong,
            'nilai_pg'      => $nilaiPg,
            'nilai_essay'   => $nilaiEssay,
            'nilai_akhir'   => $nilaiAkhir,
            'status_scan'   => $hasGanda ? 'perlu_cek_manual' : 'valid',
            'catatan_scan'  => $hasGanda
                ? 'Masih terdapat jawaban ganda pada nomor ' . implode(', ', $gandaNumbers) . '.'
                : 'Telah diverifikasi manual oleh Guru.',
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            $fresh = $hasil->fresh('siswa');
            return response()->json([
                'success' => true,
                'message' => "Jawaban berhasil diperbarui. Nilai akhir: $nilaiAkhir",
                'data'    => array_merge($fresh->toArray(), [
                    'nama_siswa' => $fresh->siswa?->nama_lengkap ?? ('Siswa ID ' . $fresh->siswa_id),
                ]),
            ]);
        }

        return redirect()->route('ujian.hasil', $ujian->id)->with('success', 'Hasil koreksi siswa berhasil diperbarui.');
    }

    /**
     * Hubungkan atau ubah siswa hasil scan secara manual
     */
    public function assignHasilSiswa(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $validated = $request->validate([
            'hasil_id'      => 'nullable|integer',
            'siswa_id'      => 'required|exists:siswas,id',
            'jawaban'       => 'nullable|array',
        ]);

        $siswa = Siswa::findOrFail($validated['siswa_id']);
        $scoped = $this->scopedFormal();
        if ($scoped && !Siswa::forLembaga($scoped->kode)->whereKey($siswa->id)->exists()) {
            abort(403, 'Siswa tersebut bukan milik lembaga ruang kerja Anda.');
        }

        $absentRecord = $ujian->isSiswaTidakHadir((int) $siswa->id);
        if ($absentRecord) {
            return response()->json([
                'success' => false,
                'message' => "Siswa {$siswa->nama_lengkap} berstatus {$absentRecord->status_label} (tidak ikut ujian) pada Daftar Hadir. Ubah status ke Hadir di menu Daftar Hadir terlebih dahulu jika mengikuti ujian susulan.",
            ], 422);
        }
        $hasil = null;

        if (!empty($validated['hasil_id'])) {
            $hasil = UjianHasil::where('ujian_id', $ujian->id)->find($validated['hasil_id']);
        }

        if ($hasil) {
            UjianHasil::where('ujian_id', $ujian->id)
                ->where('siswa_id', $siswa->id)
                ->where('id', '!=', $hasil->id)
                ->delete();

            $existingAnswers = is_array($hasil->jawaban_siswa) ? $hasil->jawaban_siswa : [];
            $gandaNumbers = [];
            foreach ($existingAnswers as $no => $ans) {
                if (strtoupper((string) $ans) === 'GANDA') {
                    $gandaNumbers[] = (int) $no;
                }
            }
            sort($gandaNumbers);

            $hasil->siswa_id = $siswa->id;
            if (!empty($gandaNumbers)) {
                $hasil->status_scan = 'perlu_cek_manual';
                $hasil->catatan_scan = 'Nama siswa ditetapkan (' . $siswa->nama_lengkap . '). Masih ada jawaban ganda di nomor ' . implode(', ', $gandaNumbers) . '.';
            } else {
                $hasil->status_scan = 'valid';
                $hasil->catatan_scan = 'Telah diverifikasi manual oleh Guru (' . $siswa->nama_lengkap . ')';
            }
            $hasil->save();
        } else {
            $currentAnswers = $validated['jawaban'] ?? [];
            $kunciMap = $ujian->kuncis->pluck('kunci_jawaban', 'nomor_soal')->all();
            $bobotMap = $ujian->kuncis->pluck('bobot', 'nomor_soal')->all();
            $totalSkorMaks = array_sum($bobotMap) ?: ($ujian->jumlah_soal * ($ujian->bobot_benar ?: 1.0));

            $benar = 0; $salah = 0; $kosong = 0; $totalDidapat = 0.0;
            $gandaNumbers = [];
            for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
                $ans = $currentAnswers[$no] ?? null;
                $k = $kunciMap[$no] ?? null;
                $w = (float)($bobotMap[$no] ?? $ujian->bobot_benar ?? 1.0);
                if (strtoupper((string) $ans) === 'GANDA') {
                    $gandaNumbers[] = $no;
                    $salah++;
                } elseif ($ans === null || trim((string) $ans) === '') {
                    $kosong++;
                } elseif ($k && strtoupper((string) $ans) === strtoupper($k)) {
                    $benar++;
                    $totalDidapat += $w;
                } else {
                    $salah++;
                }
            }
            $nilaiPg = $totalSkorMaks > 0 ? round(($totalDidapat / $totalSkorMaks) * 100, 2) : 0.0;
            $existing = UjianHasil::where('ujian_id', $ujian->id)->where('siswa_id', $siswa->id)->first();
            $existingEssay = ($existing && $existing->nilai_essay !== null) ? (float) $existing->nilai_essay : null;
            $nilaiAkhir = $ujian->hitungNilaiAkhir($nilaiPg, $existingEssay);
            $hasGanda = !empty($gandaNumbers);

            $hasil = UjianHasil::updateOrCreate(
                [
                    'ujian_id' => $ujian->id,
                    'siswa_id' => $siswa->id,
                ],
                [
                    'jawaban_siswa' => $currentAnswers,
                    'jumlah_benar'  => $benar,
                    'jumlah_salah'  => $salah,
                    'jumlah_kosong' => $kosong,
                    'nilai_pg'      => $nilaiPg,
                    'nilai_akhir'   => $nilaiAkhir,
                    'status_scan'   => $hasGanda ? 'perlu_cek_manual' : 'valid',
                    'catatan_scan'  => $hasGanda
                        ? 'Nama siswa ditetapkan (' . $siswa->nama_lengkap . '). Masih ada jawaban ganda di nomor ' . implode(', ', $gandaNumbers) . '.'
                        : 'Telah diverifikasi manual oleh Guru (' . $siswa->nama_lengkap . ')',
                    'waktu_scan'    => now(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Siswa berhasil dihubungkan: ' . $siswa->nama_lengkap,
            'data'    => [
                'hasil_id'      => $hasil->id,
                'siswa_id'      => $siswa->id,
                'nama_siswa'    => $siswa->nama_lengkap,
                'jumlah_benar'  => $hasil->jumlah_benar,
                'jumlah_salah'  => $hasil->jumlah_salah,
                'jumlah_kosong' => $hasil->jumlah_kosong,
                'nilai_pg'      => $hasil->nilai_pg,
                'nilai_akhir'   => $hasil->nilai_akhir,
                'status_scan'   => $hasil->status_scan,
                'catatan_scan'  => $hasil->catatan_scan,
                'jawaban_siswa' => $hasil->jawaban_siswa ?? [],
            ],
        ]);
    }

    /**
     * Hapus data hasil ujian seorang siswa
     */
    public function destroyHasil(Ujian $ujian, UjianHasil $hasil)
    {
        $this->ensureUjianInRoom($ujian);
        if ($hasil->ujian_id !== $ujian->id) {
            abort(404);
        }
        $hasil->delete();

        return redirect()->route('ujian.hasil', $ujian->id)
            ->with('success', 'Data hasil scan siswa berhasil dihapus.');
    }

    /**
     * Export Hasil Nilai ke Excel (.xlsx)
     */
    public function exportExcel(Request $request, Ujian $ujian)
    {
        $this->ensureUjianInRoom($ujian);
        $ujian->load(['mapel', 'kelas', 'guru']);
        $absentIds = $ujian->getAbsentSiswaIds();
        $hasils = UjianHasil::with('siswa')
            ->where('ujian_id', $ujian->id)
            ->when(!empty($absentIds), fn ($q) => $q->whereNotIn('ujian_hasil.siswa_id', $absentIds))
            ->join('siswas', 'siswas.id', '=', 'ujian_hasil.siswa_id')
            ->orderBy('siswas.nama_lengkap')
            ->select('ujian_hasil.*')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Hasil Ujian');

        $hasEssay = $ujian->hasEssay();
        $weights = $ujian->getEffectiveWeights();

        $sheet->setCellValue('A1', 'YAYASAN PONDOK PESANTREN AL-MUTTAQIN');
        $sheet->setCellValue('A2', 'REKAPITULASI HASIL UJIAN & KOREKSI LJK');
        $sheet->setCellValue('A4', 'Nama Ujian: ' . $ujian->nama_ujian);
        $sheet->setCellValue('A5', 'Mata Pelajaran: ' . ($ujian->mapel?->mata_pelajaran ?? '-'));
        $sheet->setCellValue('D4', 'Kelas: ' . ($ujian->kelas?->nama_kelas ?? '-'));
        $sheet->setCellValue('D5', 'Tanggal: ' . $ujian->tanggal_ujian?->format('d/m/Y'));
        if ($hasEssay) {
            $sheet->setCellValue('G4', 'Komposisi: ' . $ujian->ringkasan_soal);
            $sheet->setCellValue('G5', "Bobot: PG {$weights['pg']}% | Essay {$weights['essay']}%");
        }

        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A4:G5')->getFont()->setBold(true);

        if ($hasEssay) {
            $headers = [
                'No',
                'NISN',
                'Nama Siswa',
                'Benar PG',
                'Salah PG',
                'Kosong PG',
                "Nilai PG ({$weights['pg']}%)",
                "Nilai Essay ({$weights['essay']}%)",
                'Nilai Akhir',
                'Status Koreksi',
                'Catatan / Rincian',
            ];
            $lastCol = 'K';
        } else {
            $headers = [
                'No',
                'NISN',
                'Nama Siswa',
                'Jumlah Benar',
                'Jumlah Salah',
                'Jumlah Kosong',
                'Nilai Akhir',
                'Status Koreksi',
                'Catatan / Rincian',
            ];
            $lastCol = 'I';
        }

        $col = 'A';
        $row = 7;
        foreach ($headers as $h) {
            $sheet->setCellValue($col . $row, $h);
            $sheet->getStyle($col . $row)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($col . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0052FF');
            $sheet->getStyle($col . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $col++;
        }

        $no = 1;
        $row = 8;
        foreach ($hasils as $h) {
            $sheet->setCellValue('A' . $row, $no);
            $sheet->setCellValue('B' . $row, $h->siswa?->nisn ?? '-');
            $sheet->setCellValue('C' . $row, $h->siswa?->nama_lengkap ?? '-');
            $sheet->setCellValue('D' . $row, $h->jumlah_benar);
            $sheet->setCellValue('E' . $row, $h->jumlah_salah);
            $sheet->setCellValue('F' . $row, $h->jumlah_kosong);

            if ($hasEssay) {
                $sheet->setCellValue('G' . $row, $h->nilai_pg !== null ? (float) $h->nilai_pg : 0);
                $sheet->setCellValue('H' . $row, $h->nilai_essay !== null ? (float) $h->nilai_essay : '-');
                $sheet->setCellValue('I' . $row, (float) $h->nilai_akhir);
                $sheet->setCellValue('J' . $row, $h->status_scan === 'valid' ? 'Valid' : 'Perlu Cek');
                $sheet->setCellValue('K' . $row, $h->catatan_scan ?? '-');

                $sheet->getStyle('A' . $row . ':B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D' . $row . ':J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if ($h->status_scan !== 'valid') {
                    $sheet->getStyle('J' . $row)->getFont()->getColor()->setRGB('D97706');
                }
            } else {
                $sheet->setCellValue('G' . $row, (float) $h->nilai_akhir);
                $sheet->setCellValue('H' . $row, $h->status_scan === 'valid' ? 'Valid' : 'Perlu Cek');
                $sheet->setCellValue('I' . $row, $h->catatan_scan ?? '-');

                $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D' . $row . ':G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if ($h->status_scan !== 'valid') {
                    $sheet->getStyle('H' . $row)->getFont()->getColor()->setRGB('D97706');
                }
            }

            $no++;
            $row++;
        }

        foreach (range('A', $lastCol) as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $filename = 'Hasil_Ujian_' . str_replace(' ', '_', $ujian->nama_ujian) . '_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Hitung ulang skor seluruh siswa
     */
    private function recalculateAllScores(Ujian $ujian): void
    {
        $kunciMap = $ujian->kuncis->pluck('kunci_jawaban', 'nomor_soal')->all();
        $bobotMap = $ujian->kuncis->pluck('bobot', 'nomor_soal')->all();
        $totalSkorMaks = array_sum($bobotMap) ?: (count($kunciMap) * ($ujian->bobot_benar ?: 1.0));

        foreach ($ujian->hasils as $hasil) {
            $jawaban = $hasil->jawaban_siswa ?: [];
            $benar = 0;
            $salah = 0;
            $kosong = 0;
            $totalDidapat = 0.0;

            for ($no = 1; $no <= $ujian->jumlah_soal; $no++) {
                $jawab = $jawaban[$no] ?? null;
                $kunci = $kunciMap[$no] ?? null;
                $b = (float)($bobotMap[$no] ?? $ujian->bobot_benar ?? 1.0);

                if ($jawab === null) {
                    $kosong++;
                } elseif ($kunci && strtoupper($jawab) === strtoupper($kunci)) {
                    $benar++;
                    $totalDidapat += $b;
                } else {
                    $salah++;
                }
            }

            $nilaiPg = $totalSkorMaks > 0 ? round(($totalDidapat / $totalSkorMaks) * 100, 2) : 0.0;
            $nilaiEssay = $hasil->nilai_essay !== null ? (float) $hasil->nilai_essay : null;
            $nilaiAkhir = $ujian->hitungNilaiAkhir($nilaiPg, $nilaiEssay);

            $hasil->update([
                'jumlah_benar'  => $benar,
                'jumlah_salah'  => $salah,
                'jumlah_kosong' => $kosong,
                'nilai_pg'      => $nilaiPg,
                'nilai_akhir'   => $nilaiAkhir,
            ]);
        }
    }
}
