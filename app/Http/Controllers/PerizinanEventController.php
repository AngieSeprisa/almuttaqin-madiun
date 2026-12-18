<?php

namespace App\Http\Controllers;

use App\Models\MasterDevice;
use App\Models\PerizinanSambang;
use App\Models\PerizinanSambangEvent;
use App\Models\Siswa;
use App\Support\PondokLokasi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerizinanEventController extends Controller
{
    protected function activeLokasi(): ?string
    {
        return PondokLokasi::activePondokScopeLokasi(auth()->user());
    }

    protected function canMutateEvent(PerizinanSambangEvent $event): bool
    {
        $ctx = PondokLokasi::resolveContext(auth()->user());
        $activeSingle = $ctx['single_lokasi'];

        if ($activeSingle === null) {
            if ($ctx['room_type'] === 'formal' && $ctx['related_lokasi'] !== null) {
                $activeSingle = $ctx['related_lokasi'];
            } else {
                return true;
            }
        }

        return PondokLokasi::normalize($event->lokasi_pondok, true) === $activeSingle;
    }

    protected function ensureEventAllowed(PerizinanSambangEvent $event, bool $allowSemua = true): void
    {
        PondokLokasi::ensureRecordLokasiAllowed(
            $event->lokasi_pondok,
            auth()->user(),
            'event perizinan massal',
            $allowSemua
        );
    }

    protected function resolveEventLokasiInput(Request $request): string
    {
        $activeLokasi = $this->activeLokasi();
        if ($activeLokasi !== null) {
            return $activeLokasi;
        }

        return PondokLokasi::normalize($request->input('lokasi_pondok'), true) ?? PondokLokasi::SEMUA;
    }

    /**
     * Bersihkan daftar device_id ESP32 yang dipilih agar sesuai perangkat terdaftar di lokasi aktif.
     *
     * @param  array<int, mixed>|null  $rawIds
     * @return array<int, string>
     */
    protected function sanitizeDeviceIds(?array $rawIds): array
    {
        if (empty($rawIds)) {
            return [];
        }

        $clean = array_values(array_unique(array_filter(array_map(
            fn ($id) => trim((string) $id),
            $rawIds
        ), fn ($id) => $id !== '')));

        if (empty($clean)) {
            return [];
        }

        $activeLokasi = $this->activeLokasi();
        $allowed = MasterDevice::query()
            ->forLokasiPondok($activeLokasi)
            ->whereIn('device_id', $clean)
            ->pluck('device_id')
            ->all();

        return array_values(array_unique($allowed));
    }

    /**
     * Query santri target (masih terdaftar, sesuai lokasi event dan konteks pengguna aktif).
     */
    protected function targetSantriQuery(PerizinanSambangEvent $event): Builder
    {
        $query = Siswa::query()->masihTerdaftar();
        PondokLokasi::applySiswaLokasiFilter($query, $event->lokasi_pondok ?: PondokLokasi::SEMUA);

        $ctx = PondokLokasi::resolveContext(auth()->user());
        if ($ctx['room_type'] !== 'yayasan' || $ctx['lokasi_pondok'] !== null) {
            $query->forActiveContext(auth()->user());
        }

        return $query;
    }

    /**
     * Susun payload live dashboard/kiosk untuk render awal maupun AJAX polling.
     *
     * @return array<string, mixed>
     */
    protected function buildLivePayload(PerizinanSambangEvent $event): array
    {
        $targetSantris = $this->targetSantriQuery($event)
            ->orderBy('kamar')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'kamar', 'jenjang', 'kelas', 'status', 'rfid_uid']);

        $targetIds = $targetSantris->pluck('id')->all();

        $ctx = PondokLokasi::resolveContext(auth()->user());
        $needsScope = $ctx['room_type'] !== 'yayasan' || $ctx['lokasi_pondok'] !== null;

        $recordsQuery = PerizinanSambang::query()
            ->where('event_id', $event->id);

        if ($needsScope) {
            if (empty($targetIds)) {
                $recordsQuery->whereRaw('1 = 0');
            } else {
                $recordsQuery->whereIn('siswa_id', $targetIds);
            }
        }

        $records = $recordsQuery
            ->orderByRaw('COALESCE(tap_kembali_at, tap_pulang_at, updated_at) DESC')
            ->orderByDesc('id')
            ->get();

        $recordedSiswaIds = $records->pluck('siswa_id')->filter()->unique()->flip();

        $sudahKembaliCount = $records->where('status', 'sudah_kembali')->count();
        $sedangPulangCount = $records->where('status', '!=', 'sudah_kembali')->count();
        $totalTercatat = $records->count();
        $totalTarget = $targetSantris->count();

        $belumPulang = $targetSantris
            ->filter(fn (Siswa $s) => !$recordedSiswaIds->has($s->id))
            ->values()
            ->map(fn (Siswa $s) => [
                'id'           => $s->id,
                'nama_lengkap' => $s->nama_lengkap,
                'kamar'        => $s->kamar ?: '-',
                'jenjang'      => $s->jenjang ?: 'Reguler',
                'kelas'        => $s->kelas ?: '-',
                'status'       => $s->status ?: 'aktif',
                'has_rfid'     => !empty(trim((string) $s->rfid_uid)),
            ])
            ->all();

        $kamars = $targetSantris
            ->pluck('kamar')
            ->merge($records->pluck('kamar'))
            ->filter(fn ($k) => trim((string) $k) !== '' && trim((string) $k) !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $formattedRecords = $records->map(function (PerizinanSambang $item) {
            return [
                'id'               => $item->id,
                'siswa_id'         => $item->siswa_id,
                'nama'             => $item->nama,
                'kamar'            => $item->kamar ?: '-',
                'status'           => $item->status,
                'effective_status' => $item->effective_status,
                'keterangan'       => $item->keterangan,
                'tap_pulang_at'    => $item->tap_pulang_at ? $item->tap_pulang_at->timezone('Asia/Jakarta')->format('d/m H:i:s') : ($item->created_at ? $item->created_at->timezone('Asia/Jakarta')->format('d/m H:i') : '-'),
                'tap_kembali_at'   => $item->tap_kembali_at ? $item->tap_kembali_at->timezone('Asia/Jakarta')->format('d/m H:i:s') : null,
                'tap_source'       => $item->tap_source ?: 'manual',
                'tap_device_id'    => $item->tap_device_id,
            ];
        })->values()->all();

        $persenPulang = $totalTarget > 0
            ? round((min($totalTercatat, $totalTarget) / $totalTarget) * 100, 1)
            : 0.0;

        $persenKembali = $totalTercatat > 0
            ? round(($sudahKembaliCount / $totalTercatat) * 100, 1)
            : 0.0;

        return [
            'event' => [
                'id'                => $event->id,
                'nama_event'        => $event->nama_event,
                'keterangan'        => $event->keterangan,
                'lokasi_pondok'     => $event->lokasi_pondok,
                'lokasi_label'      => $event->lokasi_label,
                'tanggal_mulai'     => $event->tanggal_mulai?->format('Y-m-d'),
                'tanggal_mulai_fmt' => $event->tanggal_mulai?->translatedFormat('d F Y') ?? '-',
                'tanggal_kembali'   => $event->tanggal_kembali?->format('Y-m-d'),
                'tanggal_kembali_fmt' => $event->tanggal_kembali?->translatedFormat('d F Y') ?? '-',
                'mode_tap'          => $event->mode_tap,
                'mode_label'        => $event->mode_label,
                'is_active'         => (bool) $event->is_active,
                'accepting_tap'     => $event->isCurrentlyAcceptingTap(),
                'waktu_mulai_tap'   => $event->waktu_mulai_tap?->format('d/m/Y H:i'),
                'waktu_selesai_tap' => $event->waktu_selesai_tap?->format('d/m/Y H:i'),
                'device_ids'        => $event->device_ids ?? [],
            ],
            'stats' => [
                'total_target'   => $totalTarget,
                'total_tercatat' => $totalTercatat,
                'sedang_pulang'  => $sedangPulangCount,
                'sudah_kembali'  => $sudahKembaliCount,
                'belum_pulang'   => count($belumPulang),
                'persen_pulang'  => $persenPulang,
                'persen_kembali' => $persenKembali,
            ],
            'records'      => $formattedRecords,
            'belum_pulang' => $belumPulang,
            'kamars'       => $kamars,
            'server_time'  => Carbon::now('Asia/Jakarta')->format('H:i:s'),
        ];
    }

    /**
     * Halaman daftar Event Perizinan Massal.
     */
    public function index()
    {
        $authUser = auth()->user();
        $activeLokasi = $this->activeLokasi();
        $pondokCtx = PondokLokasi::resolveContext($authUser);

        $events = PerizinanSambangEvent::query()
            ->forLokasiPondok($activeLokasi)
            ->withCount([
                'perizinans as total_tercatat_count',
                'perizinans as sedang_pulang_count' => fn ($q) => $q->where('status', '!=', 'sudah_kembali'),
                'perizinans as sudah_kembali_count' => fn ($q) => $q->where('status', 'sudah_kembali'),
            ])
            ->orderByDesc('is_active')
            ->latest('id')
            ->get()
            ->each(function (PerizinanSambangEvent $ev) {
                $ev->setAttribute('can_mutate', $this->canMutateEvent($ev));
            });

        $devices = MasterDevice::query()
            ->forLokasiPondok($activeLokasi)
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lokasi')
            ->get();

        $deviceMap = $devices->keyBy('device_id');
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        return view('perizinan.event.index', compact(
            'events',
            'devices',
            'deviceMap',
            'activeLokasi',
            'pondokCtx',
            'today'
        ));
    }

    /**
     * Simpan Event Perizinan Massal baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_event'        => 'required|string|max:150',
            'keterangan'        => 'required|string|max:500',
            'tanggal_mulai'     => 'required|date',
            'tanggal_kembali'   => 'required|date|after_or_equal:tanggal_mulai',
            'mode_tap'          => 'required|in:pulang,kembali',
            'lokasi_pondok'     => 'nullable|in:pondok,rusun,semua',
            'is_active'         => 'nullable|boolean',
            'waktu_mulai_tap'   => 'nullable|date',
            'waktu_selesai_tap' => 'nullable|date|after_or_equal:waktu_mulai_tap',
            'device_ids'        => 'nullable|array',
            'device_ids.*'      => 'string|max:100',
        ], [
            'nama_event.required'              => 'Nama event wajib diisi.',
            'keterangan.required'              => 'Keterangan izin wajib diisi.',
            'tanggal_mulai.required'           => 'Tanggal mulai pulang wajib diisi.',
            'tanggal_kembali.required'         => 'Tanggal estimasi kembali wajib diisi.',
            'tanggal_kembali.after_or_equal'   => 'Tanggal kembali tidak boleh sebelum tanggal mulai.',
            'waktu_selesai_tap.after_or_equal' => 'Waktu selesai tap tidak boleh sebelum waktu mulai tap.',
        ]);

        $event = PerizinanSambangEvent::create([
            'nama_event'        => $validated['nama_event'],
            'keterangan'        => $validated['keterangan'],
            'lokasi_pondok'     => $this->resolveEventLokasiInput($request),
            'tanggal_mulai'     => $validated['tanggal_mulai'],
            'tanggal_kembali'   => $validated['tanggal_kembali'],
            'mode_tap'          => $validated['mode_tap'],
            'is_active'         => $request->has('is_active') ? $request->boolean('is_active') : true,
            'waktu_mulai_tap'   => $validated['waktu_mulai_tap'] ?? null,
            'waktu_selesai_tap' => $validated['waktu_selesai_tap'] ?? null,
            'device_ids'        => $this->sanitizeDeviceIds($validated['device_ids'] ?? []),
            'created_by'        => auth()->id(),
        ]);

        PerizinanSambangEvent::signalRfidDaemon();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => 'Event "' . $event->nama_event . '" berhasil dibuat.',
                'event'   => $event,
            ]);
        }

        if ($request->boolean('open_kiosk')) {
            return redirect()->route('perizinan.sambang.event.show', $event)
                ->with('success', 'Event "' . $event->nama_event . '" berhasil dibuat dan siap menerima tap.');
        }

        return redirect()->route('perizinan.sambang.event.index')
            ->with('success', 'Event "' . $event->nama_event . '" berhasil dibuat.');
    }

    /**
     * Perbarui pengaturan Event Perizinan Massal.
     */
    public function update(Request $request, PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, false);

        $validated = $request->validate([
            'nama_event'        => 'required|string|max:150',
            'keterangan'        => 'required|string|max:500',
            'tanggal_mulai'     => 'required|date',
            'tanggal_kembali'   => 'required|date|after_or_equal:tanggal_mulai',
            'mode_tap'          => 'required|in:pulang,kembali',
            'lokasi_pondok'     => 'nullable|in:pondok,rusun,semua',
            'is_active'         => 'nullable|boolean',
            'waktu_mulai_tap'   => 'nullable|date',
            'waktu_selesai_tap' => 'nullable|date|after_or_equal:waktu_mulai_tap',
            'device_ids'        => 'nullable|array',
            'device_ids.*'      => 'string|max:100',
        ]);

        $event->update([
            'nama_event'        => $validated['nama_event'],
            'keterangan'        => $validated['keterangan'],
            'lokasi_pondok'     => $this->resolveEventLokasiInput($request),
            'tanggal_mulai'     => $validated['tanggal_mulai'],
            'tanggal_kembali'   => $validated['tanggal_kembali'],
            'mode_tap'          => $validated['mode_tap'],
            'is_active'         => $request->boolean('is_active'),
            'waktu_mulai_tap'   => $validated['waktu_mulai_tap'] ?? null,
            'waktu_selesai_tap' => $validated['waktu_selesai_tap'] ?? null,
            'device_ids'        => $this->sanitizeDeviceIds($validated['device_ids'] ?? []),
        ]);

        PerizinanSambangEvent::signalRfidDaemon();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => 'Event "' . $event->nama_event . '" berhasil diperbarui.',
                'event'   => $event->fresh(),
            ]);
        }

        return redirect()->back()
            ->with('success', 'Pengaturan event "' . $event->nama_event . '" berhasil diperbarui.');
    }

    /**
     * Hapus Event Perizinan Massal (riwayat perizinan santri tetap tersimpan aman).
     */
    public function destroy(Request $request, PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, false);

        $nama = $event->nama_event;
        $event->delete();

        PerizinanSambangEvent::signalRfidDaemon();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => 'Event "' . $nama . '" berhasil dihapus.',
            ]);
        }

        return redirect()->route('perizinan.sambang.event.index')
            ->with('success', 'Event "' . $nama . '" berhasil dihapus. Data perizinan santri yang sudah tercatat tetap aman tersimpan.');
    }

    /**
     * Aktifkan / nonaktifkan event secara instan (live tanpa reload).
     */
    public function toggleActive(Request $request, PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, false);

        $nextState = $request->has('is_active')
            ? $request->boolean('is_active')
            : !$event->is_active;

        $event->update(['is_active' => $nextState]);
        PerizinanSambangEvent::signalRfidDaemon();

        $msg = $nextState
            ? 'Event "' . $event->nama_event . '" diaktifkan. Mesin ESP32 & Kiosk siap menerima tap.'
            : 'Event "' . $event->nama_event . '" dinonaktifkan. Mesin ESP32 kembali ke jadwal presensi normal.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok'            => true,
                'is_active'     => (bool) $event->is_active,
                'accepting_tap' => $event->isCurrentlyAcceptingTap(),
                'message'       => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Ubah mode tap event (Tap Pulang <-> Tap Kembali) secara instan.
     */
    public function switchMode(Request $request, PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, false);

        $requestedMode = $request->input('mode_tap');
        if ($requestedMode !== null) {
            $request->validate(['mode_tap' => 'in:pulang,kembali']);
            $nextMode = $requestedMode;
        } else {
            $nextMode = $event->mode_tap === PerizinanSambangEvent::MODE_PULANG
                ? PerizinanSambangEvent::MODE_KEMBALI
                : PerizinanSambangEvent::MODE_PULANG;
        }

        $event->update(['mode_tap' => $nextMode]);
        PerizinanSambangEvent::signalRfidDaemon();

        $label = $nextMode === PerizinanSambangEvent::MODE_KEMBALI ? 'Tap Kembali' : 'Tap Pulang';
        $msg = 'Mode event diubah ke "' . $label . '".';

        if ($request->expectsJson()) {
            return response()->json([
                'ok'         => true,
                'mode_tap'   => $event->mode_tap,
                'mode_label' => $event->mode_label,
                'message'    => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Halaman Live Kiosk & Monitor Event Perizinan Massal.
     */
    public function show(PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, true);

        $activeLokasi = $this->activeLokasi();
        $canMutate = $this->canMutateEvent($event);
        $initialData = $this->buildLivePayload($event);

        $devices = MasterDevice::query()
            ->forLokasiPondok($activeLokasi)
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lokasi')
            ->get();

        $assignedDevices = $devices->whereIn('device_id', $event->device_ids ?? [])->values();

        return view('perizinan.event.show', compact(
            'event',
            'canMutate',
            'initialData',
            'devices',
            'assignedDevices',
            'activeLokasi'
        ));
    }

    /**
     * Endpoint JSON live polling untuk halaman Live Kiosk (menangkap tap ESP32 & Kiosk real-time).
     */
    public function liveData(PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, true);

        return response()->json($this->buildLivePayload($event));
    }

    /**
     * Endpoint Tap RFID Web Kiosk maupun Catat Cepat Manual per santri.
     */
    public function tap(Request $request, PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, true);

        $validated = $request->validate([
            'rfid_uid'      => 'nullable|string|max:120',
            'siswa_id'      => 'nullable|integer|exists:siswas,id',
            'mode_override' => 'nullable|in:pulang,kembali',
        ]);

        if (empty($validated['rfid_uid']) && empty($validated['siswa_id'])) {
            return response()->json([
                'ok'      => false,
                'status'  => 'empty_input',
                'message' => 'Silakan tempelkan kartu RFID atau pilih nama santri terlebih dahulu.',
            ], 422);
        }

        $isManualOverride = !empty($validated['mode_override']) && !empty($validated['siswa_id']);
        $mode = $validated['mode_override'] ?? $event->mode_tap;

        // Untuk tap RFID kiosk (dan pencatatan standar), pastikan event aktif & dalam rentang waktu tap
        if (!$isManualOverride) {
            if (!$event->is_active) {
                return response()->json([
                    'ok'      => false,
                    'status'  => 'inactive',
                    'message' => 'Event sedang nonaktif. Aktifkan event terlebih dahulu untuk mulai mencatat tap.',
                ], 422);
            }

            if (!$event->isCurrentlyAcceptingTap()) {
                return response()->json([
                    'ok'      => false,
                    'status'  => 'outside_window',
                    'message' => 'Di luar rentang waktu tap event yang diatur.',
                ], 422);
            }
        }

        // 1. Cari santri berdasarkan siswa_id atau rfid_uid (dukungan penuh Wiegand/HEX/Desimal/Byte-Reversed)
        $tapSource = 'manual';
        if (!empty($validated['siswa_id'])) {
            $siswa = Siswa::with('pendaftaran')->find((int) $validated['siswa_id']);
        } else {
            $tapSource = 'web_kiosk';
            $siswa = NfcInputController::findSiswaByUid((string) $validated['rfid_uid']);
            if ($siswa) {
                $siswa->loadMissing('pendaftaran');
            }
        }

        if (!$siswa) {
            return response()->json([
                'ok'      => false,
                'status'  => 'not_found',
                'message' => 'Kartu RFID "' . trim((string) ($validated['rfid_uid'] ?? '')) . '" tidak ditemukan pada data santri.',
            ], 404);
        }

        // 2. Pastikan santri masih terdaftar aktif (bukan lulus/mutasi/keluar)
        $rawStatus = strtolower(trim((string) ($siswa->status ?? '')));
        if (in_array($rawStatus, ['lulus', 'mutasi', 'keluar', 'alumni', 'nonaktif', 'ditolak'], true)) {
            return response()->json([
                'ok'      => false,
                'status'  => 'invalid_status',
                'message' => $siswa->nama_lengkap . ' sudah berstatus ' . ucfirst($rawStatus) . '.',
            ], 422);
        }

        // 3. Validasi ruang kerja/lokasi pengguna aktif
        if (!PondokLokasi::siswaMatchesActiveScope($siswa, auth()->user())) {
            return response()->json([
                'ok'      => false,
                'status'  => 'forbidden_scope',
                'message' => $siswa->nama_lengkap . ' berada di luar lokasi / ruang kerja aktif Anda.',
            ], 403);
        }

        // 4. Validasi kecocokan lokasi asrama santri terhadap lokasi event
        $siswaLokasi = PondokLokasi::lokasiForSiswa($siswa);
        if ($siswaLokasi === null) {
            return response()->json([
                'ok'      => false,
                'status'  => 'non_boarding',
                'message' => $siswa->nama_lengkap . ' tidak terdaftar sebagai santri asrama (Pondok / Rusun).',
            ], 422);
        }

        if ($event->lokasi_pondok !== PondokLokasi::SEMUA && $siswaLokasi !== $event->lokasi_pondok) {
            return response()->json([
                'ok'      => false,
                'status'  => 'wrong_lokasi',
                'message' => $siswa->nama_lengkap . ' berada di ' . PondokLokasi::shortLabel($siswaLokasi)
                    . ', sedangkan event ini khusus ' . PondokLokasi::shortLabel($event->lokasi_pondok) . '.',
            ], 422);
        }

        $nowWib = Carbon::now('Asia/Jakarta');

        // 5. Eksekusi sesuai mode tap
        if ($mode === PerizinanSambangEvent::MODE_PULANG) {
            $existing = PerizinanSambang::where('event_id', $event->id)
                ->where('siswa_id', $siswa->id)
                ->first();

            if ($existing) {
                return response()->json([
                    'ok'        => true,
                    'status'    => 'already',
                    'action'    => 'pulang',
                    'duplicate' => true,
                    'message'   => $siswa->nama_lengkap . ' sudah tercatat pada event ini'
                        . ($existing->tap_pulang_at ? ' (' . $existing->tap_pulang_at->timezone('Asia/Jakarta')->format('H:i:s') . ').' : '.'),
                    'siswa'     => [
                        'id'    => $siswa->id,
                        'nama'  => $siswa->nama_lengkap,
                        'kamar' => $siswa->kamar ?: '-',
                    ],
                    'live'      => $this->buildLivePayload($event),
                ]);
            }

            $record = DB::transaction(function () use ($event, $siswa, $nowWib, $tapSource) {
                $rec = PerizinanSambang::create([
                    'event_id'        => $event->id,
                    'siswa_id'        => $siswa->id,
                    'nama'            => $siswa->nama_lengkap,
                    'kamar'           => $siswa->kamar ?: '-',
                    'tanggal_mulai'   => $event->tanggal_mulai->toDateString(),
                    'tanggal_kembali' => $event->tanggal_kembali->toDateString(),
                    'keterangan'      => $event->keterangan,
                    'status'          => 'sambang',
                    'tap_pulang_at'   => $nowWib,
                    'tap_source'      => $tapSource,
                    'tap_device_id'   => $tapSource === 'web_kiosk' ? 'web_kiosk' : 'manual_web',
                ]);

                $siswa->update(['status' => 'pulang']);

                return $rec;
            });

            return response()->json([
                'ok'        => true,
                'status'    => 'ok',
                'action'    => 'pulang',
                'duplicate' => false,
                'message'   => $siswa->nama_lengkap . ' berhasil dicatat Izin Pulang.',
                'siswa'     => [
                    'id'    => $siswa->id,
                    'nama'  => $siswa->nama_lengkap,
                    'kamar' => $siswa->kamar ?: '-',
                ],
                'record_id' => $record->id,
                'tap_time'  => $nowWib->format('H:i:s'),
                'live'      => $this->buildLivePayload($event),
            ]);
        }

        // Mode KEMBALI
        $activeIzin = PerizinanSambang::where('siswa_id', $siswa->id)
            ->where('status', '!=', 'sudah_kembali')
            ->orderByRaw('CASE WHEN event_id = ? THEN 0 ELSE 1 END', [$event->id])
            ->latest('id')
            ->first();

        if (!$activeIzin) {
            $alreadyReturned = PerizinanSambang::where('event_id', $event->id)
                ->where('siswa_id', $siswa->id)
                ->where('status', 'sudah_kembali')
                ->first();

            if ($alreadyReturned) {
                return response()->json([
                    'ok'        => true,
                    'status'    => 'already',
                    'action'    => 'kembali',
                    'duplicate' => true,
                    'message'   => $siswa->nama_lengkap . ' sudah tercatat kembali sebelumnya.',
                    'siswa'     => [
                        'id'    => $siswa->id,
                        'nama'  => $siswa->nama_lengkap,
                        'kamar' => $siswa->kamar ?: '-',
                    ],
                    'live'      => $this->buildLivePayload($event),
                ]);
            }

            return response()->json([
                'ok'      => false,
                'status'  => 'no_active_izin',
                'action'  => 'kembali',
                'message' => $siswa->nama_lengkap . ' tidak memiliki catatan izin pulang aktif saat ini.',
                'siswa'   => [
                    'id'    => $siswa->id,
                    'nama'  => $siswa->nama_lengkap,
                    'kamar' => $siswa->kamar ?: '-',
                ],
            ], 422);
        }

        DB::transaction(function () use ($activeIzin, $siswa, $nowWib) {
            $activeIzin->update([
                'status'         => 'sudah_kembali',
                'tap_kembali_at' => $nowWib,
            ]);

            $siswa->update(['status' => 'aktif']);
        });

        return response()->json([
            'ok'        => true,
            'status'    => 'ok',
            'action'    => 'kembali',
            'duplicate' => false,
            'message'   => $siswa->nama_lengkap . ' berhasil dicatat Sudah Kembali (Status: Aktif).',
            'siswa'     => [
                'id'    => $siswa->id,
                'nama'  => $siswa->nama_lengkap,
                'kamar' => $siswa->kamar ?: '-',
            ],
            'record_id' => $activeIzin->id,
            'tap_time'  => $nowWib->format('H:i:s'),
            'live'      => $this->buildLivePayload($event),
        ]);
    }

    /**
     * Batalkan / hapus satu catatan tap dari event (jika salah tap / salah klik).
     */
    public function destroyRecord(Request $request, PerizinanSambangEvent $event, PerizinanSambang $perizinan)
    {
        $this->ensureEventAllowed($event, true);

        if ((int) $perizinan->event_id !== (int) $event->id) {
            abort(404);
        }

        if ($perizinan->siswa_id) {
            $siswa = Siswa::find($perizinan->siswa_id);
            if ($siswa) {
                PondokLokasi::ensureSiswaAllowed($siswa, auth()->user(), 'Anda tidak memiliki akses ke santri lokasi lain.');
            }
        }

        $nama = $perizinan->nama;
        $siswaId = $perizinan->siswa_id;

        DB::transaction(function () use ($perizinan, $siswaId) {
            $perizinan->delete();

            if ($siswaId) {
                $hasOtherActive = PerizinanSambang::where('siswa_id', $siswaId)
                    ->where('status', '!=', 'sudah_kembali')
                    ->exists();

                if (!$hasOtherActive) {
                    Siswa::where('id', $siswaId)
                        ->where('status', 'pulang')
                        ->update(['status' => 'aktif']);
                }
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => 'Catatan izin ' . $nama . ' berhasil dibatalkan.',
                'live'    => $this->buildLivePayload($event),
            ]);
        }

        return redirect()->back()->with('success', 'Catatan izin ' . $nama . ' berhasil dibatalkan.');
    }

    /**
     * Tandai seluruh santri yang masih pulang pada event ini sebagai Sudah Kembali (1 klik).
     */
    public function massKembali(Request $request, PerizinanSambangEvent $event)
    {
        $this->ensureEventAllowed($event, true);

        $ctx = PondokLokasi::resolveContext(auth()->user());
        $needsScope = $ctx['room_type'] !== 'yayasan' || $ctx['lokasi_pondok'] !== null;

        $query = PerizinanSambang::where('event_id', $event->id)
            ->where('status', '!=', 'sudah_kembali');

        if ($needsScope) {
            $allowedIds = $this->targetSantriQuery($event)->pluck('id')->all();
            if (empty($allowedIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('siswa_id', $allowedIds);
            }
        }

        $items = $query->get(['id', 'siswa_id']);
        $count = $items->count();

        if ($count > 0) {
            $nowWib = Carbon::now('Asia/Jakarta');
            $recordIds = $items->pluck('id')->all();
            $siswaIds = $items->pluck('siswa_id')->filter()->unique()->values()->all();

            DB::transaction(function () use ($recordIds, $siswaIds, $nowWib) {
                PerizinanSambang::whereIn('id', $recordIds)->update([
                    'status'         => 'sudah_kembali',
                    'tap_kembali_at' => $nowWib,
                ]);

                if (!empty($siswaIds)) {
                    Siswa::whereIn('id', $siswaIds)->update(['status' => 'aktif']);
                }
            });
        }

        $msg = $count > 0
            ? $count . ' santri pada event "' . $event->nama_event . '" berhasil ditandai Sudah Kembali (Status: Aktif).'
            : 'Tidak ada santri yang masih berstatus pulang pada event ini.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'count'   => $count,
                'message' => $msg,
                'live'    => $this->buildLivePayload($event),
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }
}
