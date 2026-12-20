@extends('layouts.presensi-nfc', [
    'nfcPage' => 'dashboard',
    'activeSidebarKey' => $initialTab ?? 'pondok',
    'sesiCount' => $allSesis->count(),
    'deviceCount' => $totalDevicesCount ?? $allDevices->count(),
])

@section('title', 'Monitoring NFC Tap Real-Time')

@section('content')
<div class="nfc-tw-scope space-y-5"
     x-data="dashboardApp()"
     x-init="initApp()"
     @nfc-tab-switch.window="changeTab($event.detail.tab)">

    <!-- ======================================================= -->
    <!-- FILAMENT V4 PAGE HEADER: BREADCRUMB + TITLE + ACTIONS   -->
    <!-- ======================================================= -->
    <div class="flex flex-col gap-4">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3.5">
            <div class="min-w-0">
                <!-- Breadcrumb -->
                <nav class="flex items-center gap-2 text-[13px] font-medium text-gray-500 mb-1.5" aria-label="Breadcrumb">
                    <span>Monitoring NFC Tap</span>
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                    <span class="text-gray-700 font-semibold" x-text="tabLabel()">Pondok / Asrama</span>
                </nav>

                <!-- Page Heading -->
                <h1 class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-gray-950 leading-tight"
                    x-text="tabHeading()">
                    Presensi Pondok / Asrama
                </h1>

                <!-- Active Session Live Status -->
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs sm:text-[13px] text-gray-500">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-[#EFF4FF] text-[#0052FF] border border-[#0052FF]/15 font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0052FF] animate-ping"></span>
                        <span>Live 3s</span>
                    </span>
                    <span>Sesi Aktif:</span>
                    <strong class="text-gray-900 font-semibold" x-text="sesiAktif.nama || 'Memuat Sesi...'"></strong>
                    <span class="font-mono text-xs text-gray-500"
                          x-show="sesiAktif.jam_mulai && sesiAktif.jam_selesai"
                          x-text="'(' + (sesiAktif.jam_mulai || '').substring(0, 5) + ' - ' + (sesiAktif.jam_selesai || '').substring(0, 5) + ' WIB)'"></span>
                    <span class="hidden sm:inline text-gray-300">•</span>
                    <span class="hidden sm:inline text-gray-500" x-text="currentDate"></span>
                </div>
            </div>

            <!-- Right Quick Actions & Clock -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-white border border-gray-200 text-xs font-medium text-gray-600 shadow-[0_1px_2px_rgba(0,0,0,0.03)] whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-[#0052FF]"></span>
                    <span class="hidden sm:inline">Waktu:</span>
                    <span class="font-mono font-bold text-gray-900" x-text="clock">00:00:00</span>
                    <span class="px-1.5 py-0.5 rounded bg-[#EFF4FF] text-[#0052FF] font-bold text-[10px]">WIB</span>
                </div>

                <a href="{{ route('pengaturan.sesi', ['tab' => 'devices']) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 text-xs sm:text-[13px] font-semibold shadow-[0_1px_2px_rgba(0,0,0,0.03)] transition whitespace-nowrap">
                    <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                        <rect x="9" y="9" width="6" height="6"></rect>
                    </svg>
                    <span>Perangkat ESP32</span>
                </a>

                <a href="{{ route('pengaturan.sesi') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0052FF] hover:bg-[#0043D4] active:bg-[#0038B3] text-white text-xs sm:text-[13px] font-semibold shadow-sm shadow-[#0052FF]/20 transition whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"></circle>
                        <polyline points="12 7 12 12 15 15"></polyline>
                    </svg>
                    <span>Jadwal Sesi</span>
                </a>
            </div>
        </div>

        <!-- Baris 2: Segmented Area Switcher (Pondok | Sekolah | Pegawai) + Filter Sesi & Kamar -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <!-- Segmented Tabs -->
            <div class="inline-flex items-center p-1 rounded-xl bg-white border border-gray-200 shadow-[0_1px_2px_rgba(0,0,0,0.03)] gap-1 overflow-x-auto max-w-full">
                <button type="button"
                        @click="changeTab('pondok')"
                        :class="currentTab === 'pondok' ? 'bg-[#0052FF] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-[13px] font-semibold transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V19a2 2 0 002 2h10a2 2 0 002-2V9.5" />
                    </svg>
                    <span>Pondok / Asrama</span>
                </button>
                <button type="button"
                        @click="changeTab('sekolah')"
                        :class="currentTab === 'sekolah' ? 'bg-[#0052FF] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-[13px] font-semibold transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 10v6M2 10l10-5 10 5-10 5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12v5c3 3 9 3 12 0v-5" />
                    </svg>
                    <span>Sekolah (SMP/SMA)</span>
                </button>
                <button type="button"
                        @click="changeTab('pegawai')"
                        :class="currentTab === 'pegawai' ? 'bg-[#0052FF] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-[13px] font-semibold transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                    </svg>
                    <span>Pegawai &amp; Guru</span>
                </button>
            </div>

            <!-- Filter Sesi & Kamar (Sejajar 1 Baris Rapi) -->
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center bg-white border border-gray-200 rounded-lg shadow-[0_1px_2px_rgba(0,0,0,0.03)] px-3 py-2 text-xs sm:text-[13px] flex-1 sm:flex-none min-w-[200px]">
                    <span class="text-gray-500 font-medium mr-2 whitespace-nowrap">Sesi:</span>
                    <select x-model="selectedSesi"
                            @change="currentPage = 1; fetchData()"
                            class="bg-transparent text-gray-900 font-semibold outline-none cursor-pointer pr-1 w-full">
                        <option value="">Otomatis (Sesi Saat Ini)</option>
                        @foreach($allSesis as $sesi)
                            <option value="{{ $sesi->id }}">{{ $sesi->nama_sesi }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="currentTab === 'pondok'"
                     class="inline-flex items-center bg-white border border-gray-200 rounded-lg shadow-[0_1px_2px_rgba(0,0,0,0.03)] px-3 py-2 text-xs sm:text-[13px] flex-1 sm:flex-none min-w-[180px]">
                    <span class="text-gray-500 font-medium mr-2 whitespace-nowrap">Kamar:</span>
                    <select x-model="selectedKamar"
                            @change="currentPage = 1; fetchData()"
                            class="bg-transparent text-[#0052FF] font-bold outline-none cursor-pointer pr-1 w-full">
                        <option value="Reguler" class="text-gray-900">Kamar Reguler</option>
                        <option value="all" class="text-gray-900">Semua Kamar Asrama</option>
                        @foreach($kamars as $kmr)
                            @if($kmr !== 'Reguler')
                                <option value="{{ $kmr }}" class="text-gray-900">Kamar {{ $kmr }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- 3 KARTU STATISTIK RINGKAS (CLEAN LIGHT CARDS)           -->
    <!-- ======================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Total Wajib Hadir -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500">Total Wajib Hadir</div>
                    <div class="text-3xl font-extrabold text-gray-950 font-mono mt-1.5" x-text="summary.totalTarget">0</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-[#EFF4FF] border border-[#0052FF]/15 text-[#0052FF] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-2.5 text-xs font-medium text-gray-500"
                 x-text="currentTab === 'pondok' ? 'Santri mukim aktif pada filter kamar' : (currentTab === 'sekolah' ? 'Siswa formal SMP & SMA terdaftar' : 'Guru & pegawai yayasan terdaftar')"></div>
        </div>

        <!-- Sudah Tap Hadir / Pulang -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500" x-text="currentTab === 'pegawai' ? (isSesiPulang() ? 'Sudah Tap Pulang' : 'Sudah Tap Masuk') : 'Sudah Tap Hadir'">Sudah Tap Hadir</div>
                    <div class="text-3xl font-extrabold text-emerald-600 font-mono mt-1.5" x-text="summary.sudahHadir">0</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2.5">
                <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                    <div class="bg-[#0052FF] h-2 rounded-full transition-all duration-500" :style="'width: ' + summary.persentase + '%'"></div>
                </div>
                <span class="text-xs font-bold text-[#0052FF] font-mono" x-text="summary.persentase + '%'">0%</span>
            </div>
        </div>

        <!-- Belum Tap / Absen -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500" x-text="currentTab === 'pegawai' ? (isSesiPulang() ? 'Belum Tap Pulang' : 'Belum Tap Masuk') : 'Belum Tap / Absen'">Belum Tap / Absen</div>
                    <div class="text-3xl font-extrabold text-rose-600 font-mono mt-1.5" x-text="summary.belumHadir">0</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-rose-50 border border-rose-200/70 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-2.5 text-xs font-medium text-rose-600"
                 x-text="currentTab === 'pegawai' ? (isSesiPulang() ? 'Pegawai yang belum tap pulang' : 'Pegawai yang belum hadir') : 'Perlu disisir pamong / wali kelas'">Perlu disisir pamong / wali kelas</div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- MAIN GRID: FILAMENT V4 TABLE CARD + LIVE TAP FEED       -->
    <!-- ======================================================= -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        <!-- KOLOM UTAMA (8 Kolom): TABEL PESERTA GAYA FILAMENT V4 -->
        <div class="xl:col-span-8 bg-white border border-gray-200 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">

            <!-- Toolbar Atas Kartu Tabel (Persis Toolbar Filament Tabel Siswa) -->
            <div class="px-4 py-3 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-white">
                <!-- Group Sisi Kiri: Tombol Aksi Filament -->
                <div class="flex items-center gap-2 flex-wrap">
                    <!-- Tombol Aksi Filament -->
                    <button type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 shadow-2xs transition">
                        <svg class="w-3.5 h-3.5 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM11.5 15.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0z" />
                        </svg>
                        <span>Aksi</span>
                    </button>
                </div>

                <!-- Group Sisi Kanan: Search Input + Funnel Popover + Columns Popover (Persis Tabel Siswa) -->
                <div class="flex items-center gap-2 ml-auto w-full sm:w-auto">
                    <div class="relative flex-1 sm:w-64 sm:flex-none">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text"
                               x-model="tableSearch"
                               @input="currentPage = 1"
                               placeholder="Cari nama santri/kamar..."
                               class="w-full pl-9 pr-8 py-1.5 rounded-lg bg-white border border-gray-200 focus:border-[#0052FF] focus:ring-2 focus:ring-[#0052FF]/15 text-xs text-gray-900 placeholder-gray-400 outline-none transition">
                        <button type="button"
                                x-show="tableSearch.length > 0"
                                @click="tableSearch = ''; currentPage = 1"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>

                    <!-- Funnel Filter Button with Badge Counter & Popover Menu -->
                    <div class="relative shrink-0" @click.outside="showFilterMenu = false">
                        <button type="button"
                                @click="showFilterMenu = !showFilterMenu; showColumnMenu = false"
                                :class="(showFilterMenu || activeFilterCount() > 0) ? 'border-[#0052FF] bg-[#EFF4FF]/60 text-[#0052FF]' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-500 hover:text-gray-800'"
                                class="relative w-8 h-8 rounded-lg border flex items-center justify-center transition shadow-2xs"
                                title="Filter">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 01.628.74v2.288a2.25 2.25 0 01-.659 1.59l-4.682 4.683a2.25 2.25 0 00-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 018 18.25v-5.757a2.25 2.25 0 00-.659-1.591L2.659 6.22A2.25 2.25 0 012 4.629V2.34a.75.75 0 01.628-.74z" clip-rule="evenodd" />
                            </svg>
                            <span class="absolute -top-1.5 -right-1.5 min-w-[16px] h-[16px] px-1 rounded-md text-[9px] font-bold flex items-center justify-center border"
                                  :class="activeFilterCount() > 0 ? 'bg-[#0052FF] text-white border-[#0052FF]' : 'bg-[#EFF4FF] text-[#0052FF] border-[#0052FF]/20'"
                                  x-text="activeFilterCount()">0</span>
                        </button>

                        <!-- Filter Popover -->
                        <div x-show="showFilterMenu" x-cloak x-transition
                             class="absolute right-0 mt-2 w-72 bg-white border border-gray-200 rounded-xl shadow-xl z-40 overflow-hidden">
                            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-900">Filter Presensi</span>
                                <button type="button"
                                        @click="statusFilter = 'all'; sortField = 'status'; sortAsc = true; currentPage = 1"
                                        class="text-[11px] font-semibold text-rose-600 hover:underline">Reset</button>
                            </div>
                            <div class="p-3.5 space-y-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-700 mb-1">Status Kehadiran</label>
                                    <select x-model="statusFilter" @change="currentPage = 1"
                                            class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-gray-200 text-xs font-medium text-gray-800 outline-none focus:border-[#0052FF] focus:ring-1 focus:ring-[#0052FF] transition cursor-pointer">
                                        <option value="all">Semua Status</option>
                                        <option value="hadir">Sudah Hadir</option>
                                        <option value="belum">Belum Tap (Perlu Dicari)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Column Visibility Popover Button (Tabel Kustom Bisa Diklik & Menampilkan/Menyembunyikan Kolom) -->
                    <div class="relative shrink-0" @click.outside="showColumnMenu = false">
                        <button type="button"
                                @click="showColumnMenu = !showColumnMenu; showFilterMenu = false"
                                :class="showColumnMenu ? 'border-[#0052FF] bg-[#EFF4FF]/60 text-[#0052FF]' : 'border-gray-200 bg-white hover:bg-gray-50 text-gray-500 hover:text-gray-800'"
                                class="w-8 h-8 rounded-lg border flex items-center justify-center shadow-2xs transition"
                                title="Sesuaikan Kolom">
                            <svg class="w-3.5 h-3.5 text-blue-600" viewBox="0 0 20 20" fill="currentColor">
                                <rect x="3" y="3" width="3.2" height="14" rx="1.6" />
                                <rect x="8.4" y="3" width="3.2" height="14" rx="1.6" />
                                <rect x="13.8" y="3" width="3.2" height="14" rx="1.6" />
                            </svg>
                        </button>

                        <!-- Column Visibility Popover Menu -->
                        <div x-show="showColumnMenu" x-cloak x-transition
                             class="absolute right-0 mt-2 w-56 bg-white border border-gray-200 rounded-xl shadow-xl z-40 overflow-hidden">
                            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-900">Kolom Tabel</span>
                                <button type="button"
                                        @click="columns.kamar = true; columns.status = true; columns.rfid = true; columns.waktu = true"
                                        class="text-[11px] font-semibold text-blue-600 hover:underline">Reset</button>
                            </div>
                            <div class="p-3 space-y-2.5">
                                <label class="flex items-center gap-2.5 text-xs text-gray-700 cursor-pointer select-none">
                                    <input type="checkbox" x-model="columns.kamar" class="rounded border-gray-300 text-blue-600 focus:ring-0">
                                    <span>Kamar / Unit</span>
                                </label>
                                <label class="flex items-center gap-2.5 text-xs text-gray-700 cursor-pointer select-none">
                                    <input type="checkbox" x-model="columns.status" class="rounded border-gray-300 text-blue-600 focus:ring-0">
                                    <span>Status</span>
                                </label>
                                <label class="flex items-center gap-2.5 text-xs text-gray-700 cursor-pointer select-none">
                                    <input type="checkbox" x-model="columns.rfid" class="rounded border-gray-300 text-blue-600 focus:ring-0">
                                    <span>Kartu RFID</span>
                                </label>
                                <label class="flex items-center gap-2.5 text-xs text-gray-700 cursor-pointer select-none">
                                    <input type="checkbox" x-model="columns.waktu" class="rounded border-gray-300 text-blue-600 focus:ring-0">
                                    <span x-text="currentTab === 'pegawai' ? 'Jam Masuk & Pulang' : 'Waktu Tap'">Waktu Tap</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Utama (Filament Table Style Persis Menu Siswa) -->
            <div class="overflow-x-auto custom-scroll">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F8FAFC] border-b border-gray-200 text-xs font-semibold text-gray-700">
                            <th class="py-3 pl-4 pr-2 w-10 text-center">
                                <input type="checkbox" disabled class="rounded border-gray-300 text-blue-600 focus:ring-0 cursor-default">
                            </th>
                            <th class="py-3 px-4 cursor-pointer select-none hover:text-gray-950 whitespace-nowrap" @click="toggleSort('nama')">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Nama Lengkap</span>
                                    <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </th>
                            <th class="py-3 px-4 whitespace-nowrap" x-show="columns.kamar">Kamar / Unit</th>
                            <th class="py-3 px-4 cursor-pointer select-none hover:text-gray-950 whitespace-nowrap" x-show="columns.status" @click="toggleSort('status')">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Status</span>
                                    <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </th>
                            <th class="py-3 px-4 whitespace-nowrap" x-show="columns.rfid">Kartu RFID</th>
                            <!-- Tab Pegawai: Pisah Kolom Jam Masuk & Jam Pulang -->
                            <template x-if="currentTab === 'pegawai'">
                                <th class="py-3 px-4 cursor-pointer select-none hover:text-gray-950 whitespace-nowrap" x-show="columns.waktu" @click="toggleSort('jam_masuk')">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Jam Masuk</span>
                                        <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </th>
                            </template>
                            <template x-if="currentTab === 'pegawai'">
                                <th class="py-3 px-4 cursor-pointer select-none hover:text-gray-950 whitespace-nowrap" x-show="columns.waktu" @click="toggleSort('jam_pulang')">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Jam Pulang</span>
                                        <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </th>
                            </template>
                            <!-- Tab Pondok & Tab Sekolah: Waktu Tap Tunggal -->
                            <template x-if="currentTab !== 'pegawai'">
                                <th class="py-3 px-4 cursor-pointer select-none hover:text-gray-950 whitespace-nowrap" x-show="columns.waktu" @click="toggleSort('waktu')">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Waktu Tap</span>
                                        <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <template x-for="item in paginatedRows()" :key="(item.is_hadir ? 'H-' : 'W-') + item.id">
                            <tr :class="!item.is_hadir ? 'border-l-[3px] border-l-rose-500 bg-rose-50/25 hover:bg-rose-50/40' : 'hover:bg-gray-50/80'"
                                class="transition-colors">
                                <!-- Checkbox Cell -->
                                <td class="py-3 pl-4 pr-2 text-center">
                                    <input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-0 cursor-pointer">
                                </td>

                                <!-- Nama Lengkap (Bersih tanpa duplikasi badge/kamar saat kolomnya aktif) -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-gray-900 text-xs sm:text-[13px]" x-text="item.nama"></span>

                                        <!-- Fallback badge status hanya bila kolom Status disembunyikan -->
                                        <span x-show="!columns.status" class="inline-flex items-center gap-1">
                                            <template x-if="currentTab === 'pegawai' && item.is_pulang">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-700 border border-blue-200">Pulang</span>
                                            </template>
                                            <template x-if="currentTab === 'pegawai' && !item.is_pulang && item.jam_masuk">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-700 border border-emerald-200">Masuk</span>
                                            </template>
                                            <template x-if="currentTab === 'pegawai' && !item.jam_masuk && !item.is_pulang">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 border border-rose-200">Belum Tap</span>
                                            </template>
                                            <template x-if="currentTab !== 'pegawai' && !item.is_hadir">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 border border-rose-200">Belum Tap</span>
                                            </template>
                                        </span>
                                    </div>
                                    <div x-show="!columns.kamar || item.is_hadir" class="text-[11px] text-gray-500 mt-0.5 flex items-center gap-1.5">
                                        <span x-show="!columns.kamar" x-text="item.sub || '-'"></span>
                                        <template x-if="item.is_hadir">
                                            <span class="text-emerald-600 font-medium">Presensi tercatat</span>
                                        </template>
                                    </div>
                                </td>

                                <!-- Kamar / Unit -->
                                <td class="py-3 px-4 text-gray-700 font-medium whitespace-nowrap" x-show="columns.kamar" x-text="item.sub || '-'"></td>

                                <!-- Status Badge (Aktif / Hadir vs Terlambat vs Belum Tap) -->
                                <td class="py-3 px-4 whitespace-nowrap" x-show="columns.status">
                                    <template x-if="currentTab === 'pegawai'">
                                        <div>
                                            <template x-if="item.is_pulang">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EFF4FF] text-[#0052FF] border border-[#0052FF]/30">
                                                    Sudah Pulang
                                                </span>
                                            </template>
                                            <template x-if="!item.is_pulang && item.status_kehadiran === 'terlambat'">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]">
                                                    Terlambat
                                                </span>
                                            </template>
                                            <template x-if="!item.is_pulang && item.jam_masuk && item.status_kehadiran !== 'terlambat'">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCFCE7] text-[#15803D] border border-[#BBF7D0]">
                                                    Hadir (Masuk)
                                                </span>
                                            </template>
                                            <template x-if="!item.jam_masuk && !item.is_pulang">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA]">
                                                    Belum Tap
                                                </span>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="currentTab !== 'pegawai'">
                                        <div>
                                            <template x-if="item.is_hadir && item.status_kehadiran !== 'terlambat'">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCFCE7] text-[#15803D] border border-[#BBF7D0]">
                                                    Aktif / Hadir
                                                </span>
                                            </template>
                                            <template x-if="item.is_hadir && item.status_kehadiran === 'terlambat'">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]">
                                                    Terlambat
                                                </span>
                                            </template>
                                            <template x-if="!item.is_hadir">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA]">
                                                    Belum Tap
                                                </span>
                                            </template>
                                        </div>
                                    </template>
                                </td>

                                <!-- Kartu RFID (Persis Badge Siswa Hijau/Teal dengan SVG Card) -->
                                <td class="py-3 px-4 whitespace-nowrap" x-show="columns.rfid">
                                    <template x-if="item.rfid_uid && item.rfid_uid !== '-' && item.rfid_uid !== 'Belum ada kartu'">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-[#ECFDF5] text-[#059669] border border-[#A7F3D0]">
                                            <svg class="w-3 h-3 text-[#059669]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                                <line x1="2" y1="10" x2="22" y2="10"></line>
                                            </svg>
                                            <span x-text="item.rfid_uid"></span>
                                        </span>
                                    </template>
                                    <template x-if="!item.rfid_uid || item.rfid_uid === '-' || item.rfid_uid === 'Belum ada kartu'">
                                        <span class="text-gray-400 text-[11px] italic">Belum dipairing</span>
                                    </template>
                                </td>

                                <!-- Waktu Tap (Khusus Pegawai: Pisah Jam Masuk & Jam Pulang) -->
                                <template x-if="currentTab === 'pegawai'">
                                    <td class="py-3 px-4 whitespace-nowrap font-mono text-xs" x-show="columns.waktu">
                                        <template x-if="item.jam_masuk">
                                            <span class="inline-flex items-center gap-1 font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                                <span x-text="item.jam_masuk + ' WIB'"></span>
                                            </span>
                                        </template>
                                        <template x-if="!item.jam_masuk">
                                            <span class="text-gray-400 italic">Belum masuk</span>
                                        </template>
                                    </td>
                                </template>
                                <template x-if="currentTab === 'pegawai'">
                                    <td class="py-3 px-4 whitespace-nowrap font-mono text-xs" x-show="columns.waktu">
                                        <template x-if="item.jam_pulang">
                                            <span class="inline-flex items-center gap-1 font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                                <span x-text="item.jam_pulang + ' WIB'"></span>
                                            </span>
                                        </template>
                                        <template x-if="!item.jam_pulang">
                                            <span class="text-gray-400 italic">Belum pulang</span>
                                        </template>
                                    </td>
                                </template>

                                <!-- Waktu Tap (Tab Pondok & Sekolah: Format Standar) -->
                                <template x-if="currentTab !== 'pegawai'">
                                    <td class="py-3 px-4 whitespace-nowrap font-mono text-xs"
                                        x-show="columns.waktu"
                                        :class="item.waktu_tap ? 'text-gray-800 font-semibold' : 'text-gray-400'"
                                        x-text="item.waktu_tap ? (item.waktu_tap + ' WIB') : '—'">
                                    </td>
                                </template>
                            </tr>
                        </template>

                        <!-- Empty State -->
                        <tr x-show="filteredRows().length === 0">
                            <td colspan="6" class="py-12 px-6 text-center">
                                <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                                    </svg>
                                </div>
                                <div class="text-sm font-bold text-gray-900"
                                     x-text="statusFilter === 'belum' && summary.totalTarget > 0 && waitingList.length === 0 ? 'Alhamdulillah, Semua Peserta Sudah Tap Hadir!' : 'Tidak ada data peserta yang sesuai'"></div>
                                <p class="text-xs text-gray-500 mt-1">Gunakan filter atau kolom pencarian di kanan atas tabel untuk menyesuaikan tampilan.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination (Persis Gaya Filament Siswa) -->
            <div class="px-4 py-3 border-t border-gray-200 bg-white flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="font-medium text-gray-600" x-text="paginationLabel()">
                    Menampilkan 0 hasil
                </div>

                <div class="flex items-center gap-3 ml-auto">
                    <!-- Per page selector -->
                    <div class="inline-flex items-center gap-1.5 text-gray-600">
                        <span>Per halaman:</span>
                        <select x-model.number="perPage"
                                @change="currentPage = 1"
                                class="px-2 py-1 rounded-md border border-gray-200 bg-white text-xs font-semibold text-gray-900 outline-none cursor-pointer focus:border-blue-500">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <!-- Prev / Next Page Buttons -->
                    <div class="inline-flex items-center gap-1" x-show="totalPages() > 1">
                        <button type="button"
                                @click="if (currentPage > 1) currentPage--"
                                :disabled="currentPage <= 1"
                                class="px-2.5 py-1 rounded-md border border-gray-200 bg-white hover:bg-gray-50 disabled:opacity-40 text-xs font-semibold text-gray-700 transition">
                            Sebelumnya
                        </button>
                        <span class="px-2 text-xs font-semibold text-gray-600" x-text="currentPage + ' / ' + totalPages()"></span>
                        <button type="button"
                                @click="if (currentPage < totalPages()) currentPage++"
                                :disabled="currentPage >= totalPages()"
                                class="px-2.5 py-1 rounded-md border border-gray-200 bg-white hover:bg-gray-50 disabled:opacity-40 text-xs font-semibold text-gray-700 transition">
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (4 Kolom): LIVE TAP FEED REAL-TIME -->
        <div class="xl:col-span-4 bg-white border border-gray-200 rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden flex flex-col">
            <div class="px-4 py-3.5 border-b border-gray-200 flex items-center justify-between bg-white">
                <div class="flex items-center gap-2">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#0052FF] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#0052FF]"></span>
                    </span>
                    <h2 class="text-sm font-bold text-gray-900">Live Tap Feed</h2>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#EFF4FF] text-[#0052FF]"
                      x-text="liveFeeds.length + ' Tap Terakhir'">0 Tap Terakhir</span>
            </div>

            <div class="p-3.5 space-y-2.5 max-h-[540px] overflow-y-auto custom-scroll divide-y divide-gray-100">
                <template x-for="(feed, index) in liveFeeds" :key="feed.id">
                    <div class="pt-2.5 first:pt-0 flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-[11px] shrink-0 border"
                                 :class="index === 0 ? 'bg-[#0052FF] text-white border-[#0052FF]' : 'bg-gray-50 text-gray-700 border-gray-200'"
                                 x-text="feed.nama ? feed.nama.substring(0, 2).toUpperCase() : 'NF'">
                            </div>
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold text-gray-900 truncate leading-snug" x-text="feed.nama" :title="feed.nama"></div>
                                <div class="text-[11px] text-gray-500 truncate leading-snug">
                                    <span class="font-medium text-[#0052FF]" x-text="feed.kamar_or_role"></span>
                                    <span>•</span>
                                    <span x-text="feed.sesi"></span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[11.5px] font-mono font-bold text-gray-900 whitespace-nowrap" x-text="feed.waktu"></div>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold mt-0.5 whitespace-nowrap"
                                  :class="feed.status === 'pulang' ? 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20' : (feed.status === 'terlambat' ? 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20')"
                                  x-text="feed.status === 'pulang' ? 'Sudah Pulang' : (feed.status === 'terlambat' ? 'Terlambat' : 'Berhasil Tap')">
                            </span>
                        </div>
                    </div>
                </template>

                <div x-show="liveFeeds.length === 0" class="py-14 text-center">
                    <div class="w-11 h-11 rounded-xl bg-gray-50 border border-gray-200 text-gray-400 flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div class="text-xs font-semibold text-gray-700">Belum ada tap kartu hari ini</div>
                    <p class="text-[11px] text-gray-400 mt-0.5">Data akan muncul otomatis saat kartu ditempelkan ke mesin ESP32.</p>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    function dashboardApp() {
        return {
            currentTab: @json($initialTab ?? 'pondok'),
            selectedSesi: '',
            selectedKamar: 'Reguler',
            statusFilter: 'all',
            tableSearch: '',
            sortField: 'status',
            sortAsc: true,
            perPage: 10,
            currentPage: 1,
            showFilterMenu: false,
            showColumnMenu: false,
            columns: {
                kamar: true,
                status: true,
                rfid: true,
                waktu: true
            },
            clock: '00:00:00',
            currentDate: '',
            sesiAktif: {},
            summary: {
                totalTarget: 0,
                sudahHadir: 0,
                belumHadir: 0,
                persentase: 0
            },
            liveFeeds: [],
            waitingList: [],
            hadirList: [],
            timerInterval: null,
            fetchController: null,

            initApp() {
                this.updateClock();
                setInterval(() => {
                    if (!document.hidden) this.updateClock();
                }, 1000);
                this.fetchData();
                this.timerInterval = setInterval(() => {
                    if (!document.hidden) this.fetchData();
                }, 3000);
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) this.fetchData();
                });
            },

            updateClock() {
                const now = new Date();
                this.clock = now.toLocaleTimeString('id-ID', { hour12: false });
            },

            tabLabel() {
                if (this.currentTab === 'sekolah') return 'Sekolah (SMP/SMA)';
                if (this.currentTab === 'pegawai') return 'Pegawai & Guru';
                return 'Pondok / Asrama';
            },

            tabHeading() {
                if (this.currentTab === 'sekolah') return 'Presensi Sekolah (SMP & SMA)';
                if (this.currentTab === 'pegawai') return 'Presensi Pegawai & Guru';
                return 'Presensi Pondok / Asrama';
            },

            changeTab(tab) {
                if (!['pondok', 'sekolah', 'pegawai'].includes(tab)) return;
                this.currentTab = tab;
                this.currentPage = 1;
                window.dispatchEvent(new CustomEvent('nfc-sync-sidebar', { detail: { tab } }));
                try {
                    const url = new URL(window.location.href);
                    if (tab === 'pondok') {
                        url.searchParams.delete('tab');
                    } else {
                        url.searchParams.set('tab', tab);
                    }
                    window.history.replaceState({}, '', url.pathname + url.search);
                } catch (e) {}
                this.fetchData();
            },

            activeFilterCount() {
                return this.statusFilter !== 'all' ? 1 : 0;
            },

            isSesiPulang() {
                const kode = (this.sesiAktif?.kode || '').toUpperCase();
                const nama = (this.sesiAktif?.nama || '').toUpperCase();
                return kode.includes('PULANG') || nama.includes('PULANG');
            },

            toggleSort(field) {
                if (this.sortField === field) {
                    this.sortAsc = !this.sortAsc;
                } else {
                    this.sortField = field;
                    this.sortAsc = true;
                }
            },

            filteredRows() {
                let rows = [];
                if (this.statusFilter === 'hadir') {
                    rows = [...this.hadirList];
                } else if (this.statusFilter === 'belum') {
                    rows = [...this.waitingList];
                } else {
                    rows = [...this.hadirList, ...this.waitingList];
                }

                const q = this.tableSearch.trim().toLowerCase();
                if (q) {
                    rows = rows.filter(item =>
                        (item.nama && item.nama.toLowerCase().includes(q)) ||
                        (item.sub && item.sub.toLowerCase().includes(q)) ||
                        (item.rfid_uid && item.rfid_uid.toLowerCase().includes(q))
                    );
                }

                rows.sort((a, b) => {
                    if (this.sortField === 'nama') {
                        const cmp = (a.nama || '').localeCompare(b.nama || '', 'id');
                        return this.sortAsc ? cmp : -cmp;
                    }
                    if (this.sortField === 'jam_masuk') {
                        const wa = a.jam_masuk || '99:99:99';
                        const wb = b.jam_masuk || '99:99:99';
                        return this.sortAsc ? wa.localeCompare(wb) : wb.localeCompare(wa);
                    }
                    if (this.sortField === 'jam_pulang') {
                        const wa = a.jam_pulang || '99:99:99';
                        const wb = b.jam_pulang || '99:99:99';
                        return this.sortAsc ? wa.localeCompare(wb) : wb.localeCompare(wa);
                    }
                    if (this.sortField === 'waktu') {
                        const wa = a.waktu_tap || '99:99:99';
                        const wb = b.waktu_tap || '99:99:99';
                        return this.sortAsc ? wa.localeCompare(wb) : wb.localeCompare(wa);
                    }
                    if (a.is_hadir !== b.is_hadir) {
                        return a.is_hadir ? -1 : 1;
                    }
                    return (a.nama || '').localeCompare(b.nama || '', 'id');
                });

                return rows;
            },

            totalPages() {
                const total = this.filteredRows().length;
                return Math.max(1, Math.ceil(total / this.perPage));
            },

            paginatedRows() {
                const all = this.filteredRows();
                const safePage = Math.min(this.currentPage, Math.max(1, Math.ceil(all.length / this.perPage)));
                const start = (safePage - 1) * this.perPage;
                return all.slice(start, start + this.perPage);
            },

            paginationLabel() {
                const total = this.filteredRows().length;
                if (total === 0) return 'Showing 0 results';
                const safePage = Math.min(this.currentPage, this.totalPages());
                const from = (safePage - 1) * this.perPage + 1;
                const to = Math.min(safePage * this.perPage, total);
                return `Menampilkan ${from} sampai ${to} dari ${total} peserta`;
            },

            fetchData() {
                if (this.fetchController) {
                    try { this.fetchController.abort(); } catch (e) {}
                }
                this.fetchController = new AbortController();
                const params = new URLSearchParams({
                    tab: this.currentTab,
                    sesi_id: this.selectedSesi,
                    kamar: this.selectedKamar
                });

                fetch('{{ route("dashboard-presensi.data") }}?' + params.toString(), {
                    signal: this.fetchController.signal
                })
                    .then(res => res.json())
                    .then(data => {
                        this.currentDate = data.currentDate || '';
                        this.sesiAktif = data.sesiAktif || {};
                        this.summary = data.summary || this.summary;
                        this.liveFeeds = data.liveFeeds || [];
                        this.waitingList = data.waitingList || [];
                        this.hadirList = data.hadirList || [];
                    })
                    .catch(err => {
                        if (err && err.name === 'AbortError') return;
                        console.error('Error fetching live NFC data:', err);
                    });
            }
        };
    }
</script>
@endpush
