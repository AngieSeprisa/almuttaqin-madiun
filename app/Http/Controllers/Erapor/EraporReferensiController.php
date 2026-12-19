<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PlottingKelasController;
use App\Models\Classroom;
use App\Models\EraporMapelMapping;
use App\Models\EraporNilai;
use App\Models\EraporPembelajaran;
use App\Models\EraporPeriode;
use App\Models\EraporRombelAnggota;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\EraporContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EraporReferensiController extends Controller
{
    public function __construct(protected EraporContextService $ctx)
    {
    }

    public function index(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];

        $allowedTabs = ['periode', 'sekolah', 'guru', 'rombel', 'mapel', 'pembelajaran', 'siswa'];
        $activeTab = in_array($request->get('tab'), $allowedTabs, true) ? $request->get('tab') : 'periode';

        $classrooms = $this->ctx->classroomsForLembaga($lembaga);
        $teachers = $this->ctx->teachersForLembaga($lembaga);
        $mapels = MataPelajaran::where('lembaga_id', $lembaga->id)->orderBy('mata_pelajaran')->get();
        $tingkatOptions = $this->ctx->tingkatOptionsForLembaga($lembaga);

        // Snapshot counts per kelas
        $snapshotCounts = EraporRombelAnggota::where('periode_id', $periode->id)
            ->selectRaw('classroom_id, COUNT(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        // Mapping mapel filter tingkat & kurikulum
        $selectedTingkat = (int) $request->get('tingkat', $tingkatOptions[0] ?? 7);
        $selectedKurikulum = (string) $request->get('kurikulum', 'Kurikulum Merdeka');
        $mappings = EraporMapelMapping::where('lembaga_id', $lembaga->id)
            ->where('kurikulum', $selectedKurikulum)
            ->where('tingkat', $selectedTingkat)
            ->get()
            ->keyBy('mata_pelajaran_id');

        // Pembelajaran filter kelas
        $selectedKelasId = $request->filled('classroom_id')
            ? (int) $request->input('classroom_id')
            : ($classrooms->first()?->id);

        $pembelajaransQuery = EraporPembelajaran::with(['classroom', 'mataPelajaran', 'guru'])
            ->where('periode_id', $periode->id);
        if ($selectedKelasId) {
            $pembelajaransQuery->where('classroom_id', $selectedKelasId);
        }
        $pembelajarans = $pembelajaransQuery->orderBy('classroom_id')->orderBy('urutan')->orderBy('id')->get();

        // Data siswa pelengkap (tab siswa)
        $siswaSearch = trim((string) $request->get('search_siswa', ''));
        $siswaKelasFilter = trim((string) $request->get('kelas_siswa', ''));
        $siswas = collect();
        if ($activeTab === 'siswa') {
            $sq = Siswa::with('pendaftaran')
                ->forLembaga($lembaga->kode)
                ->masihTerdaftar();

            if ($siswaKelasFilter !== '') {
                $matchedClassroom = $classrooms->first(
                    fn (Classroom $c) => PlottingKelasController::isSameClass($c->nama_kelas, $siswaKelasFilter)
                );

                $matchedIds = collect();
                if ($matchedClassroom) {
                    $matchedIds = $matchedIds->merge(
                        $this->ctx->studentsForClassroom($periode, $matchedClassroom)->pluck('id')
                    );
                }

                $kelasLiveIds = Siswa::forLembaga($lembaga->kode)
                    ->masihTerdaftar()
                    ->get(['id', 'kelas'])
                    ->filter(fn (Siswa $s) => PlottingKelasController::isSameClass($s->kelas, $siswaKelasFilter))
                    ->pluck('id');

                $matchedIds = $matchedIds->merge($kelasLiveIds)->unique()->values()->all();

                $sq->whereIn('id', !empty($matchedIds) ? $matchedIds : [0]);
            }
            if ($siswaSearch !== '') {
                $sq->where(function ($q) use ($siswaSearch) {
                    $q->where('nama_lengkap', 'like', "%{$siswaSearch}%")
                      ->orWhere('nis', 'like', "%{$siswaSearch}%")
                      ->orWhereHas('pendaftaran', function ($p) use ($siswaSearch) {
                          $p->where('nisn', 'like', "%{$siswaSearch}%")
                            ->orWhere('no_induk', 'like', "%{$siswaSearch}%")
                            ->orWhere('nis', 'like', "%{$siswaSearch}%");
                      });
                });
            }
            $siswas = \App\Support\TablePagination::paginate($sq->orderBy('kelas')->orderBy('nama_lengkap'), $request);
        }

        return view('erapor.referensi', array_merge($context, [
            'activeTab'         => $activeTab,
            'classrooms'        => $classrooms,
            'teachers'          => $teachers,
            'mapels'            => $mapels,
            'tingkatOptions'    => $tingkatOptions,
            'snapshotCounts'    => $snapshotCounts,
            'selectedTingkat'   => $selectedTingkat,
            'selectedKurikulum' => $selectedKurikulum,
            'mappings'          => $mappings,
            'selectedKelasId'   => $selectedKelasId,
            'pembelajarans'     => $pembelajarans,
            'siswas'            => $siswas,
            'siswaSearch'       => $siswaSearch,
            'siswaKelasFilter'  => $siswaKelasFilter,
            'settingCetak'      => $periode->resolvedSettingCetak(),
        ]));
    }

    // =========================================================================
    // TAB 1: PERIODE SEMESTER, TANGGAL RAPOR & SETTING CETAK
    // =========================================================================

    public function storePeriode(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $validated = $request->validate([
            'tahun_ajaran'         => 'required|string|max:20',
            'semester'             => 'required|in:Ganjil,Genap',
            'tanggal_mulai'        => 'nullable|date',
            'tanggal_selesai'      => 'nullable|date|after_or_equal:tanggal_mulai',
            'tempat_rapor'         => 'nullable|string|max:100',
            'tanggal_rapor'        => 'nullable|date',
            'label_kepala_sekolah' => 'nullable|string|max:60',
            'label_nip'            => 'nullable|string|max:20',
            'set_active'           => 'nullable|boolean',
        ]);

        $semesterKe = $validated['semester'] === 'Genap' ? 2 : 1;

        $exists = EraporPeriode::where('lembaga_id', $lembaga->id)
            ->where('tahun_ajaran', trim($validated['tahun_ajaran']))
            ->where('semester', $validated['semester'])
            ->exists();

        if ($exists) {
            return redirect()->back()->withInput()->with('error', 'Periode tahun ajaran & semester tersebut sudah ada untuk lembaga ini.');
        }

        if ($request->boolean('set_active')) {
            EraporPeriode::where('lembaga_id', $lembaga->id)->update(['is_active' => false]);
        }

        $created = EraporPeriode::create([
            'lembaga_id'           => $lembaga->id,
            'tahun_ajaran'         => trim($validated['tahun_ajaran']),
            'semester'             => $validated['semester'],
            'semester_ke'          => $semesterKe,
            'tanggal_mulai'        => $validated['tanggal_mulai'] ?? null,
            'tanggal_selesai'      => $validated['tanggal_selesai'] ?? null,
            'is_active'            => $request->boolean('set_active'),
            'is_input_open'        => true,
            'tempat_rapor'         => $validated['tempat_rapor'] ?: 'Madiun',
            'tanggal_rapor'        => $validated['tanggal_rapor'] ?? null,
            'label_kepala_sekolah' => $validated['label_kepala_sekolah'] ?: ($lembaga->kepala_sekolah_status ?: 'Kepala Sekolah'),
            'label_nip'            => $validated['label_nip'] ?: ($lembaga->label_nip ?: 'NIP'),
            'ttd_validasi'         => false,
            'setting_cetak'        => EraporPeriode::DEFAULT_SETTING_CETAK,
        ]);

        if ($created->is_active) {
            session(['erapor_periode_' . $lembaga->id => $created->id]);
        }

        return redirect()->route('erapor.referensi.index', ['tab' => 'periode'])
            ->with('success', "Periode {$created->label} berhasil ditambahkan.");
    }

    public function updatePeriode(Request $request, EraporPeriode $periode)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        if ((int) $periode->lembaga_id !== (int) $lembaga->id) {
            abort(403);
        }

        $validated = $request->validate([
            'tanggal_mulai'        => 'nullable|date',
            'tanggal_selesai'      => 'nullable|date',
            'tempat_rapor'         => 'nullable|string|max:100',
            'tanggal_rapor'        => 'nullable|date',
            'label_kepala_sekolah' => 'nullable|string|max:60',
            'label_nip'            => 'nullable|string|max:20',
            'ttd_validasi'         => 'nullable|boolean',
            'is_input_open'        => 'nullable|boolean',
            'kertas'               => 'nullable|in:A4,F4',
            'margin_top'           => 'nullable|integer|min:5|max:40',
            'margin_right'         => 'nullable|integer|min:5|max:40',
            'margin_bottom'        => 'nullable|integer|min:5|max:40',
            'margin_left'          => 'nullable|integer|min:5|max:40',
            'tampilkan_ttd'        => 'nullable|boolean',
            'posisi_ttd_ks'        => 'nullable|in:kiri,tengah,kanan',
            'nomor_halaman'        => 'nullable|integer|min:1|max:500',
        ]);

        $settingCetak = array_merge($periode->resolvedSettingCetak(), [
            'kertas'        => $validated['kertas'] ?? 'A4',
            'margin_top'    => (int) ($validated['margin_top'] ?? 15),
            'margin_right'  => (int) ($validated['margin_right'] ?? 15),
            'margin_bottom' => (int) ($validated['margin_bottom'] ?? 15),
            'margin_left'   => (int) ($validated['margin_left'] ?? 15),
            'tampilkan_ttd' => $request->boolean('tampilkan_ttd'),
            'posisi_ttd_ks' => $validated['posisi_ttd_ks'] ?? 'tengah',
            'nomor_halaman' => (int) ($validated['nomor_halaman'] ?? 1),
        ]);

        $periode->update([
            'tanggal_mulai'        => $validated['tanggal_mulai'] ?? null,
            'tanggal_selesai'      => $validated['tanggal_selesai'] ?? null,
            'tempat_rapor'         => $validated['tempat_rapor'] ?: 'Madiun',
            'tanggal_rapor'        => $validated['tanggal_rapor'] ?? null,
            'label_kepala_sekolah' => $validated['label_kepala_sekolah'] ?: 'Kepala Sekolah',
            'label_nip'            => $validated['label_nip'] ?: 'NIP',
            'ttd_validasi'         => $request->boolean('ttd_validasi'),
            'is_input_open'        => $request->boolean('is_input_open'),
            'setting_cetak'        => $settingCetak,
        ]);

        return redirect()->route('erapor.referensi.index', ['tab' => 'periode'])
            ->with('success', "Pengaturan tanggal & cetak rapor periode {$periode->label} berhasil disimpan.");
    }

    public function activatePeriode(Request $request, EraporPeriode $periode)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        if ((int) $periode->lembaga_id !== (int) $lembaga->id) {
            abort(403);
        }

        EraporPeriode::where('lembaga_id', $lembaga->id)->update(['is_active' => false]);
        $periode->update(['is_active' => true]);
        session(['erapor_periode_' . $lembaga->id => $periode->id]);

        return redirect()->route('erapor.referensi.index', ['tab' => 'periode'])
            ->with('success', "Periode {$periode->label} sekarang menjadi semester aktif.");
    }

    // =========================================================================
    // TAB 2: IDENTITAS SEKOLAH, KEPALA SEKOLAH & GAMBAR RAPOR
    // =========================================================================

    public function updateSekolah(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $validated = $request->validate([
            'npsn'                  => 'nullable|string|max:30',
            'nss'                   => 'nullable|string|max:30',
            'alamat'                => 'nullable|string|max:500',
            'kelurahan'             => 'nullable|string|max:100',
            'kecamatan'             => 'nullable|string|max:100',
            'kab_kota'              => 'nullable|string|max:100',
            'provinsi'              => 'nullable|string|max:100',
            'kode_pos'              => 'nullable|string|max:15',
            'telepon'               => 'nullable|string|max:40',
            'email'                 => 'nullable|email|max:120',
            'website'               => 'nullable|string|max:150',
            'kepala_sekolah_nama'   => 'nullable|string|max:150',
            'kepala_sekolah_nip'    => 'nullable|string|max:60',
            'kepala_sekolah_status' => 'nullable|string|max:60',
            'label_nip'             => 'nullable|string|max:20',
            'logo'                  => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'logo_pemda'            => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'ttd_kepala_sekolah'    => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'gambar_kop'            => 'nullable|image|mimes:png,jpg,jpeg,webp|max:3072',
        ]);

        $data = collect($validated)->except(['logo', 'logo_pemda', 'ttd_kepala_sekolah', 'gambar_kop'])->all();

        foreach (['logo' => 'lembaga', 'logo_pemda' => 'erapor/logo-pemda', 'ttd_kepala_sekolah' => 'erapor/ttd-ks', 'gambar_kop' => 'erapor/kop'] as $field => $dir) {
            if ($request->boolean('hapus_' . $field) && $lembaga->{$field}) {
                Storage::disk('public')->delete($lembaga->{$field});
                $data[$field] = null;
            }
            if ($request->hasFile($field)) {
                if ($lembaga->{$field}) {
                    Storage::disk('public')->delete($lembaga->{$field});
                }
                $data[$field] = $request->file($field)->store($dir, 'public');
            }
        }

        $lembaga->update($data);

        return redirect()->route('erapor.referensi.index', ['tab' => 'sekolah'])
            ->with('success', 'Identitas sekolah, kepala sekolah & gambar rapor berhasil disimpan.');
    }

    // =========================================================================
    // TAB 3: DATA GURU (GELAR & TTD)
    // =========================================================================

    public function updateGuru(Request $request, User $user)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        if (!User::forLembagaModel($lembaga)->whereKey($user->id)->exists()) {
            abort(403, 'Guru ini tidak terdaftar pada lembaga aktif.');
        }

        $validated = $request->validate([
            'gelar_depan'    => 'nullable|string|max:40',
            'gelar_belakang' => 'nullable|string|max:60',
            'nip'            => 'nullable|string|max:60',
            'ttd_file'       => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $data = [
            'gelar_depan'    => trim((string) ($validated['gelar_depan'] ?? '')) ?: null,
            'gelar_belakang' => trim((string) ($validated['gelar_belakang'] ?? '')) ?: null,
            'nip'            => trim((string) ($validated['nip'] ?? '')) ?: null,
        ];

        if ($request->boolean('hapus_ttd') && $user->ttd_path) {
            Storage::disk('public')->delete($user->ttd_path);
            $data['ttd_path'] = null;
        }

        if ($request->hasFile('ttd_file')) {
            if ($user->ttd_path) {
                Storage::disk('public')->delete($user->ttd_path);
            }
            $data['ttd_path'] = $request->file('ttd_file')->store('erapor/ttd-guru', 'public');
        }

        $user->update($data);
        $user->refresh();

        $msg = "Data gelar & TTD {$user->name} berhasil diperbarui.";
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'            => true,
                'message'       => $msg,
                'nama_bergelar' => $user->nama_bergelar,
                'ttd_url'       => $user->ttd_url,
            ]);
        }

        return redirect()->route('erapor.referensi.index', ['tab' => 'guru'])
            ->with('success', $msg);
    }

    // =========================================================================
    // TAB 4: ROMBEL, WALI KELAS & SNAPSHOT ANGGOTA
    // =========================================================================

    public function updateRombel(Request $request, Classroom $classroom)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        if ((int) $classroom->lembaga_id !== (int) $lembaga->id) {
            abort(403);
        }

        $validated = $request->validate([
            'wali_kelas_id' => 'nullable|exists:users,id',
            'fase'          => 'nullable|string|max:10',
            'kurikulum'     => 'required|string|max:40',
            'jenis_rombel'  => 'required|string|max:30',
        ]);

        $classroom->update([
            'wali_kelas_id' => $validated['wali_kelas_id'] ?: null,
            'fase'          => strtoupper(trim((string) ($validated['fase'] ?? ''))) ?: Classroom::defaultFaseForTingkat((int) $classroom->tingkat),
            'kurikulum'     => $validated['kurikulum'],
            'jenis_rombel'  => $validated['jenis_rombel'],
        ]);

        // Update wali_kelas_id di snapshot periode aktif jika sudah ada
        EraporRombelAnggota::where('periode_id', $context['periode']->id)
            ->where('classroom_id', $classroom->id)
            ->update([
                'wali_kelas_id' => $classroom->wali_kelas_id,
                'fase_snapshot' => $classroom->resolved_fase,
            ]);

        $msg = "Pengaturan Rombel Kelas {$classroom->nama_kelas} berhasil disimpan.";
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'      => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('erapor.referensi.index', ['tab' => 'rombel'])
            ->with('success', $msg);
    }

    public function syncRombelSnapshot(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];

        $onlyClassroom = null;
        if ($request->filled('classroom_id')) {
            $onlyClassroom = Classroom::where('lembaga_id', $context['lembaga']->id)
                ->whereKey((int) $request->input('classroom_id'))
                ->first();
        }

        $count = $this->ctx->syncRombelSnapshot($periode, $onlyClassroom);

        return redirect()->route('erapor.referensi.index', ['tab' => 'rombel'])
            ->with('success', "Snapshot anggota rombel semester {$periode->label} berhasil disinkronkan ({$count} siswa).");
    }

    // =========================================================================
    // TAB 5: MAPPING MATA PELAJARAN & TAMPILAN RAPOR
    // =========================================================================

    public function saveMapelMapping(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $validated = $request->validate([
            'tingkat'                => 'required|integer|min:1|max:12',
            'kurikulum'              => 'required|string|max:40',
            'items'                  => 'required|array',
            'items.*.nama_singkat'   => 'nullable|string|max:20',
            'items.*.nama_lokal'     => 'nullable|string|max:150',
            'items.*.kelompok'       => 'required|string|max:60',
            'items.*.urutan'         => 'required|integer|min:1|max:200',
            'items.*.is_transkrip'   => 'nullable|boolean',
            'items.*.is_mapel_lokal' => 'nullable|boolean',
        ]);

        $validMapelIds = MataPelajaran::where('lembaga_id', $lembaga->id)->pluck('id')->flip();

        foreach ($validated['items'] as $mapelId => $row) {
            $mapelId = (int) $mapelId;
            if (!isset($validMapelIds[$mapelId])) {
                continue;
            }

            MataPelajaran::whereKey($mapelId)->update([
                'nama_singkat'   => trim((string) ($row['nama_singkat'] ?? '')) ?: null,
                'is_transkrip'   => !empty($row['is_transkrip']),
                'is_mapel_lokal' => !empty($row['is_mapel_lokal']),
            ]);

            EraporMapelMapping::updateOrCreate(
                [
                    'lembaga_id'        => $lembaga->id,
                    'kurikulum'         => $validated['kurikulum'],
                    'tingkat'           => (int) $validated['tingkat'],
                    'mata_pelajaran_id' => $mapelId,
                ],
                [
                    'nama_lokal_rapor' => trim((string) ($row['nama_lokal'] ?? '')) ?: null,
                    'kelompok'         => $row['kelompok'],
                    'urutan'           => (int) $row['urutan'],
                ]
            );
        }

        return redirect()->route('erapor.referensi.index', [
            'tab'       => 'mapel',
            'tingkat'   => $validated['tingkat'],
            'kurikulum' => $validated['kurikulum'],
        ])->with('success', 'Mapping mata pelajaran & urutan tampilan rapor berhasil disimpan.');
    }

    // =========================================================================
    // TAB 6: DATA PEMBELAJARAN (KELAS + MAPEL + GURU)
    // =========================================================================

    public function syncPembelajaran(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $count = $this->ctx->syncPembelajaranFromSchedules($context['periode']);

        return redirect()->route('erapor.referensi.index', [
            'tab'          => 'pembelajaran',
            'classroom_id' => $request->input('classroom_id'),
        ])->with('success', "Sinkronisasi pembelajaran dari Jadwal Pelajaran selesai ({$count} pembelajaran ditambahkan/diperbarui).");
    }

    public function storePembelajaran(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];

        $validated = $request->validate([
            'classroom_id'      => 'required|exists:classrooms,id',
            'mata_pelajaran_id' => 'required|exists:mata_pelajarans,id',
            'guru_id'           => 'nullable|exists:users,id',
            'tampil_di_rapor'   => 'nullable|boolean',
        ]);

        $cls = Classroom::where('lembaga_id', $lembaga->id)->whereKey($validated['classroom_id'])->firstOrFail();
        $mp = MataPelajaran::where('lembaga_id', $lembaga->id)->whereKey($validated['mata_pelajaran_id'])->firstOrFail();

        $maxUrutan = EraporPembelajaran::where('periode_id', $periode->id)
            ->where('classroom_id', $cls->id)
            ->max('urutan') ?? 0;

        EraporPembelajaran::updateOrCreate(
            [
                'periode_id'        => $periode->id,
                'classroom_id'      => $cls->id,
                'mata_pelajaran_id' => $mp->id,
            ],
            [
                'guru_id'         => $validated['guru_id'] ?: null,
                'tampil_di_rapor' => $request->boolean('tampil_di_rapor', true),
                'urutan'          => $maxUrutan + 1,
            ]
        );

        return redirect()->route('erapor.referensi.index', [
            'tab'          => 'pembelajaran',
            'classroom_id' => $cls->id,
        ])->with('success', "Pembelajaran {$mp->mata_pelajaran} di Kelas {$cls->nama_kelas} berhasil disimpan.");
    }

    public function updatePembelajaran(Request $request, EraporPembelajaran $pembelajaran)
    {
        $context = $this->ctx->resolveContext($request);
        if ((int) $pembelajaran->periode_id !== (int) $context['periode']->id) {
            abort(403);
        }

        $validated = $request->validate([
            'guru_id'         => 'nullable|exists:users,id',
            'tampil_di_rapor' => 'nullable|boolean',
        ]);

        $pembelajaran->update([
            'guru_id'         => $validated['guru_id'] ?: null,
            'tampil_di_rapor' => $request->boolean('tampil_di_rapor'),
        ]);

        $msg = 'Data pembelajaran berhasil diperbarui.';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'              => true,
                'message'         => $msg,
                'tampil_di_rapor' => (bool) $pembelajaran->tampil_di_rapor,
            ]);
        }

        return redirect()->route('erapor.referensi.index', [
            'tab'          => 'pembelajaran',
            'classroom_id' => $pembelajaran->classroom_id,
        ])->with('success', $msg);
    }

    public function destroyPembelajaran(Request $request, EraporPembelajaran $pembelajaran)
    {
        $context = $this->ctx->resolveContext($request);
        if ((int) $pembelajaran->periode_id !== (int) $context['periode']->id) {
            abort(403);
        }

        $nilaiCount = EraporNilai::where('pembelajaran_id', $pembelajaran->id)->count();
        if ($nilaiCount > 0) {
            return redirect()->route('erapor.referensi.index', [
                'lembaga_id'   => $context['lembaga']->id,
                'tab'          => 'pembelajaran',
                'classroom_id' => $pembelajaran->classroom_id,
            ])->with('error', "Data pembelajaran tidak dapat dihapus karena masih memiliki {$nilaiCount} nilai siswa tersimpan. Hapus nilai siswa terlebih dahulu atau nonaktifkan tampilan di rapor.");
        }

        $clsId = $pembelajaran->classroom_id;
        $pembelajaran->delete();

        return redirect()->route('erapor.referensi.index', [
            'lembaga_id'   => $context['lembaga']->id,
            'tab'          => 'pembelajaran',
            'classroom_id' => $clsId,
        ])->with('success', 'Data pembelajaran berhasil dihapus.');
    }

    // =========================================================================
    // TAB 7: BIODATA PELENGKAP SISWA & UPLOAD PAS FOTO (SATUAN / MASSAL)
    // =========================================================================

    public function updateSiswaPelengkap(Request $request, Siswa $siswa)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        if (!Siswa::forLembaga($lembaga->kode)->whereKey($siswa->id)->exists()) {
            abort(403, 'Siswa tidak termasuk lembaga aktif.');
        }

        $validated = $request->validate([
            'nis'                   => 'nullable|string|max:50',
            'agama'                 => 'nullable|string|max:30',
            'status_dalam_keluarga' => 'nullable|string|max:50',
            'telepon_siswa'         => 'nullable|string|max:30',
            'diterima_di_kelas'     => 'nullable|string|max:30',
            'tanggal_diterima'      => 'nullable|date',
            'wali_nama'             => 'nullable|string|max:150',
            'wali_pekerjaan'        => 'nullable|string|max:100',
            'wali_alamat'           => 'nullable|string|max:500',
            'wali_hp'               => 'nullable|string|max:30',
            'nomor_ijazah_nasional' => 'nullable|string|max:60',
            'nomor_transkrip'       => 'nullable|string|max:60',
            'foto_siswa'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = collect($validated)->except(['foto_siswa'])->all();
        if (array_key_exists('nis', $data)) {
            $cleanNis = trim((string) ($data['nis'] ?? ''));
            $data['nis'] = $cleanNis !== '' ? $cleanNis : null;
        }

        if ($request->boolean('hapus_foto_siswa') && $siswa->foto_siswa) {
            Storage::disk('public')->delete($siswa->foto_siswa);
            $data['foto_siswa'] = null;
        }

        if ($request->hasFile('foto_siswa')) {
            if ($siswa->foto_siswa) {
                Storage::disk('public')->delete($siswa->foto_siswa);
            }
            $data['foto_siswa'] = $request->file('foto_siswa')->store('erapor/foto-siswa', 'public');
        }

        $siswa->update($data);
        if (array_key_exists('nis', $data) && $siswa->pendaftaran) {
            $siswa->pendaftaran->update(['nis' => $data['nis']]);
        }

        return redirect()->back()->with('success', "Biodata pelengkap rapor {$siswa->nama_lengkap} berhasil disimpan.");
    }

    public function uploadMassalFotoSiswa(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $request->validate([
            'fotos'   => 'required|array|min:1',
            'fotos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $siswas = Siswa::with('pendaftaran')->forLembaga($lembaga->kode)->get();
        $lookup = [];
        foreach ($siswas as $sw) {
            $nisn = preg_replace('/\D+/', '', (string) ($sw->nisn ?? ''));
            $nis = preg_replace('/[^A-Za-z0-9]/', '', (string) ($sw->no_induk_tampil ?? ''));
            if ($nisn !== '') {
                $lookup[strtolower($nisn)] = $sw;
            }
            if ($nis !== '') {
                $lookup[strtolower($nis)] = $sw;
            }
        }

        $matched = 0;
        $unmatched = [];
        foreach ($request->file('fotos', []) as $file) {
            $base = strtolower(trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));
            $cleanKey = preg_replace('/[^a-z0-9]/', '', $base);
            $target = $lookup[$cleanKey] ?? $lookup[$base] ?? null;
            if (!$target) {
                $unmatched[] = $file->getClientOriginalName();
                continue;
            }

            if ($target->foto_siswa) {
                Storage::disk('public')->delete($target->foto_siswa);
            }
            $path = $file->store('erapor/foto-siswa', 'public');
            $target->update(['foto_siswa' => $path]);
            $matched++;
        }

        $msg = "Upload massal selesai: {$matched} foto berhasil dipasangkan ke siswa.";
        if (!empty($unmatched)) {
            $msg .= ' Tidak cocok (' . count($unmatched) . ' file): ' . implode(', ', array_slice($unmatched, 0, 5));
        }

        return redirect()->route('erapor.referensi.index', ['tab' => 'siswa'])->with('success', $msg);
    }
}
