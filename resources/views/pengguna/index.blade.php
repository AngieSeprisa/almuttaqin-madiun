@extends('layouts.app')

@section('title', 'Pengguna & Hak Akses')

@section('header-actions')
<div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
    <a href="{{ route('template-akses.index') }}" class="btn btn-secondary" style="text-decoration:none;">
        Template Hak Akses
    </a>
    @if(auth()->user()->canDo('pengguna', 'create'))
    <a href="{{ route('pengguna.create') }}" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px; text-decoration:none;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Tambah Pengguna</span>
    </a>
    @endif
</div>
@endsection

@section('content')
@php
    $authUser = auth()->user();
    $isYayasanUser = $authUser && $authUser->isYayasan();
    $pendingUsers = $pendingUsers ?? collect();
    $yayasanCandidates = $yayasanCandidates ?? collect();
    $designatedApprovers = $designatedApprovers ?? collect();
    $permissionTemplates = $permissionTemplates ?? collect();
    $canApproveRegistrations = $canApproveRegistrations ?? false;
    $approvalFilter = $approvalFilter ?? '';
@endphp

<div style="display:flex; flex-direction:column; gap:20px;">

    {{-- Alert Banner Sukses / Error --}}
    @if(session('success'))
    <div class="alert-banner alert-success" style="display:flex; align-items:center; gap:12px; padding:12px 18px; border-radius:12px; background:rgba(16, 185, 129, 0.1); border:1px solid rgba(16, 185, 129, 0.25); color:#065F46;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px; height:18px; flex-shrink:0; color:#10B981;">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span style="font-size:13.5px; font-weight:600;">{{ session('success') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="alert-banner alert-error" style="display:flex; align-items:flex-start; gap:12px; padding:12px 18px; border-radius:12px; background:rgba(239, 68, 68, 0.08); border:1px solid rgba(239, 68, 68, 0.25); color:#991B1B;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px; height:18px; flex-shrink:0; margin-top:2px; color:#EF4444;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div style="font-size:13px;">
            <strong>Gagal memproses tindakan:</strong> {{ $errors->first() }}
        </div>
    </div>
    @endif

    @if(session('user_credentials'))
    @php
        $creds = session('user_credentials');
        $emailLine = !empty($creds['email']) ? ("\n📧 Email (opsional): " . $creds['email']) : '';
        $waText = "Assalamu'alaikum Wr. Wb.\n\n"
            . "Yth. Ustadz/Ustadzah *" . $creds['name'] . "*,\n"
            . "Berikut adalah akses akun Sistem Informasi Al-Muttaqin Anda:\n\n"
            . "🔗 Link Login: " . $creds['login_url'] . "\n"
            . "👤 ID Login (Nama Lengkap): " . $creds['name'] . $emailLine . "\n"
            . "🔑 Kata Sandi Sementara: " . $creds['password'] . "\n\n"
            . "Catatan:\n"
            . "Demi keamanan, silakan segera ubah kata sandi ini setelah login melalui menu Keamanan & Password, serta lengkapi data profil Anda.\n\n"
            . "Jazakumullah Khairan.";
    @endphp
    <div class="profile-card-clean" style="border-left:4px solid var(--electric-blue); background:#FFFFFF; padding:20px;">
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap;">
            <div>
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                    <span style="padding:4px 8px; border-radius:6px; background:rgba(0,82,255,0.1); color:var(--electric-blue); font-size:12px; font-weight:700;">
                        {{ $creds['action'] === 'created' ? 'AKUN BARU' : 'RESET SANDI' }}
                    </span>
                    <strong style="font-size:15px; color:var(--text-primary);">Kredensial Siap Dibagikan ke Guru / Pengguna</strong>
                </div>
                <div style="font-size:13px; color:var(--text-secondary); margin-bottom:12px;">
                    Salin informasi berikut atau langsung kirimkan ke WhatsApp pengguna yang bersangkutan.
                </div>

                <div style="background:var(--bg-page); border:1px solid var(--border-light); border-radius:10px; padding:12px 16px; font-family:monospace; font-size:13px; display:flex; flex-direction:column; gap:4px; max-width:480px;">
                    <div><strong>ID Login (Nama Lengkap):</strong> {{ $creds['name'] }}</div>
                    @if(!empty($creds['email']))
                        <div><strong>Email:</strong> {{ $creds['email'] }}</div>
                    @endif
                    <div><strong>Kata Sandi Sementara:</strong> <span style="background:rgba(0,82,255,0.1); color:var(--electric-blue); font-weight:700; padding:2px 6px; border-radius:4px;">{{ $creds['password'] }}</span></div>
                </div>
            </div>

            <div style="display:flex; flex-direction:column; gap:8px; align-items:flex-end;">
                <button type="button" class="btn btn-primary" id="btnCopyWa" onclick="copyWaText()" style="display:inline-flex; align-items:center; gap:8px; font-size:13px; padding:8px 16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                    <span id="btnCopyWaText">Salin Format WhatsApp</span>
                </button>
                <a href="https://wa.me/?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary" style="display:inline-flex; align-items:center; gap:8px; font-size:12.5px; padding:7px 14px; text-decoration:none; color:#059669; border-color:rgba(5, 150, 105, 0.3);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                    <span>Kirim via WhatsApp Web</span>
                </a>
            </div>
        </div>
    </div>
    <textarea id="hiddenWaText" style="display:none;">{{ $waText }}</textarea>
    @endif

    {{-- ================================================================
         KHUSUS YAYASAN: PENGATURAN PENUNJUKAN PENGAPPROVE PENDAFTARAN AKUN
         ================================================================ --}}
    @if($isYayasanUser)
    <div class="form-section-card" id="approverConfigCard" style="padding:16px 20px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                <div style="width:38px; height:38px; border-radius:10px; background:rgba(79, 70, 229, 0.1); color:#4F46E5; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:19px;height:19px;">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <polyline points="9 12 11 14 15 10"></polyline>
                    </svg>
                </div>
                <div style="min-width:0;">
                    <div style="font-size:14.5px; font-weight:700; color:var(--text-primary); display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span>Pengapprove Pendaftaran Akun</span>
                        @if($designatedApprovers->isNotEmpty())
                            <span style="padding:2px 9px; border-radius:999px; background:rgba(16, 185, 129, 0.12); color:#047857; font-size:11.5px; font-weight:700;">
                                {{ $designatedApprovers->count() }} Ditunjuk
                            </span>
                        @else
                            <span style="padding:2px 9px; border-radius:999px; background:rgba(245, 158, 11, 0.14); color:#B45309; font-size:11.5px; font-weight:700;">
                                Fallback: Semua Admin Yayasan
                            </span>
                        @endif
                    </div>
                    <div style="font-size:12.5px; color:var(--text-secondary); margin-top:3px;">
                        @if($designatedApprovers->isNotEmpty())
                            User yang berwenang menyetujui akun baru:
                            <strong style="color:var(--text-primary);">{{ $designatedApprovers->pluck('name')->implode(', ') }}</strong>
                        @else
                            Belum ada Admin Yayasan khusus yang ditunjuk. Sementara ini seluruh Admin Yayasan aktif dapat menyetujui pendaftaran akun baru.
                        @endif
                    </div>
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <a href="{{ route('register') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-secondary" style="font-size:12px; padding:7px 12px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;" title="Buka halaman daftar akun mandiri">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                    <span>Link Daftar Mandiri</span>
                </a>
                @if($authUser->canDo('pengguna', 'edit'))
                <button type="button" class="btn btn-sm btn-secondary" id="btnToggleApproverPanel" onclick="toggleApproverPanel()" style="font-size:12px; padding:7px 13px; display:inline-flex; align-items:center; gap:6px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                    <span>Atur Pengapprove</span>
                </button>
                @endif
            </div>
        </div>

        @if($authUser->canDo('pengguna', 'edit'))
        <div id="approverPanelBody" style="display:none; margin-top:16px; padding-top:16px; border-top:1px solid var(--border-light);">
            <form action="{{ route('pengguna.approvers.update') }}" method="POST">
                @csrf
                <div style="font-size:12.5px; color:var(--text-secondary); margin-bottom:10px;">
                    Pilih satu atau beberapa akun <strong>Admin Yayasan</strong> yang ditunjuk untuk menyetujui / menolak pendaftaran akun mandiri dan menerima notifikasi:
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:10px; margin-bottom:14px;">
                    @forelse($yayasanCandidates as $cand)
                    <label style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:10px; border:1px solid var(--border-light); background:var(--bg-page); cursor:pointer;">
                        <input type="checkbox"
                               name="approver_ids[]"
                               value="{{ $cand->id }}"
                               {{ $cand->can_approve_users ? 'checked' : '' }}
                               style="width:16px; height:16px; accent-color:#4F46E5; flex-shrink:0;">
                        <div style="min-width:0;">
                            <div style="font-size:13px; font-weight:700; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $cand->name }}</div>
                            <div style="font-size:11.5px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $cand->jabatan ?: ($cand->email ?: 'Admin Yayasan') }}</div>
                        </div>
                    </label>
                    @empty
                    <div style="font-size:12.5px; color:var(--text-muted);">Belum ada akun Yayasan aktif.</div>
                    @endforelse
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <span style="font-size:11.5px; color:var(--text-muted);">Kosongkan semua centang jika ingin kembali ke mode fallback (semua Admin Yayasan).</span>
                    <button type="submit" class="btn btn-primary" style="font-size:12.5px; padding:8px 16px;">
                        Simpan Pengapprove
                    </button>
                </div>
            </form>
        </div>
        @endif
    </div>
    @endif

    {{-- ================================================================
         KHUSUS YAYASAN: ANTREAN PERSETUJUAN AKUN BARU (PENDING)
         ================================================================ --}}
    @if($isYayasanUser && $pendingUsers->isNotEmpty())
    <div class="form-section-card" id="antreanPersetujuan" style="padding:18px 20px; border-left:4px solid #F59E0B;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:36px; height:36px; border-radius:10px; background:rgba(245, 158, 11, 0.14); color:#D97706; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <h3 style="margin:0; font-size:15px; font-weight:700; color:var(--text-primary);">Menunggu Persetujuan Akun Baru</h3>
                        <span style="padding:2px 9px; border-radius:999px; background:#FEF3C7; color:#B45309; font-size:11.5px; font-weight:800;">
                            {{ $pendingUsers->count() }} Pendaftar
                        </span>
                    </div>
                    <div style="font-size:12.5px; color:var(--text-secondary); margin-top:2px;">
                        Tinjau data pendaftar mandiri di bawah ini, lalu tetapkan peran &amp; hak akses saat menyetujui.
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:10px;">
            @foreach($pendingUsers as $pUser)
            @php
                $pLembagaIds = $pUser->lembagas->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                if (empty($pLembagaIds) && $pUser->primary_lembaga_id) {
                    $pLembagaIds = [(int) $pUser->primary_lembaga_id];
                }
            @endphp
            <div style="display:flex; align-items:center; justify-content:space-between; gap:14px; padding:14px 16px; border-radius:12px; border:1px solid var(--border-light); background:var(--bg-page); flex-wrap:wrap;">
                <div style="display:flex; align-items:flex-start; gap:12px; min-width:220px; flex:1;">
                    <div class="user-avatar" style="width:40px; height:40px; border-radius:12px; font-size:14px; flex-shrink:0; background:linear-gradient(135deg, #F59E0B, #EA580C); color:#fff;">
                        {{ $pUser->initials }}
                    </div>
                    <div style="min-width:0; flex:1;">
                        <div style="font-size:14px; font-weight:700; color:var(--text-primary);">{{ $pUser->name }}</div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-top:2px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            @if($pUser->jabatan)
                                <span>{{ $pUser->jabatan }}</span>
                                <span>&bull;</span>
                            @endif
                            @if($pUser->telepon)
                                <span>WA: {{ $pUser->telepon }}</span>
                                <span>&bull;</span>
                            @endif
                            <span>Mendaftar {{ $pUser->created_at ? $pUser->created_at->diffForHumans() : 'baru saja' }}</span>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:5px; margin-top:7px;">
                            @foreach($pUser->lembagas as $lem)
                                <span class="badge-lembaga badge-lembaga-{{ $lem->kode }}">{{ $lem->nama_singkat }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    @if($canApproveRegistrations && $authUser->canDo('pengguna', 'edit'))
                        <button type="button"
                                class="btn btn-sm btn-primary"
                                style="background:#10B981; border-color:#10B981; padding:7px 14px; font-size:12.5px; display:inline-flex; align-items:center; gap:6px;"
                                data-user-id="{{ $pUser->id }}"
                                data-user-name="{{ $pUser->name }}"
                                data-user-jabatan="{{ $pUser->jabatan ?? '' }}"
                                data-user-lembagas='@json($pLembagaIds)'
                                onclick="openApproveModalFromBtn(this)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>Setujui</span>
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-secondary"
                                style="color:#DC2626; border-color:rgba(220, 38, 38, 0.3); padding:7px 13px; font-size:12.5px; display:inline-flex; align-items:center; gap:6px;"
                                data-user-id="{{ $pUser->id }}"
                                data-user-name="{{ $pUser->name }}"
                                onclick="openRejectModalFromBtn(this)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width:14px;height:14px;">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            <span>Tolak</span>
                        </button>
                    @else
                        <span style="font-size:12px; color:var(--text-muted); font-style:italic;">
                            Menunggu tindakan pengapprove yang ditunjuk
                        </span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter & Search Card --}}
    <div class="form-section-card filter-card">
        <form action="{{ route('pengguna.index') }}" method="GET" class="filter-form">
            <div class="filter-group-left">

                {{-- Filter Lembaga --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <select name="lembaga_id" id="filter_pengguna_lembaga" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Lembaga</option>
                        @foreach($lembagas as $lem)
                            <option value="{{ $lem->id }}" {{ request('lembaga_id') == $lem->id ? 'selected' : '' }}>
                                {{ $lem->nama_singkat }}
                            </option>
                        @endforeach
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                {{-- Filter Peran --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <select name="role" id="filter_pengguna_role" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Peran</option>
                        <option value="yayasan" {{ request('role') === 'yayasan' ? 'selected' : '' }}>Yayasan / Super Admin</option>
                        <option value="admin_lembaga" {{ request('role') === 'admin_lembaga' ? 'selected' : '' }}>Admin Lembaga</option>
                        <option value="guru" {{ request('role') === 'guru' ? 'selected' : '' }}>Guru / Pengajar</option>
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                @if($isYayasanUser)
                {{-- Filter Status Persetujuan --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <select name="status" id="filter_pengguna_status" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="approved" {{ $approvalFilter === 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="pending" {{ $approvalFilter === 'pending' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                        <option value="rejected" {{ $approvalFilter === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>
                @endif

                @if($isYayasanUser || !auth()->user()?->lockedPondokLokasi())
                {{-- Filter Lokasi Pondok --}}
                <div class="filter-select-wrap">
                    <div class="filter-select-icon-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </div>
                    <select name="lokasi_pondok" id="filter_pengguna_lokasi" class="form-select filter-select" onchange="this.form.submit()">
                        <option value="">Semua Lokasi Pondok</option>
                        <option value="pondok" {{ request('lokasi_pondok') === 'pondok' ? 'selected' : '' }}>Pondok (SMP &amp; Reguler)</option>
                        <option value="rusun" {{ request('lokasi_pondok') === 'rusun' ? 'selected' : '' }}>Rusun Santri (SMA)</option>
                        <option value="semua" {{ request('lokasi_pondok') === 'semua' ? 'selected' : '' }}>Lintas Lokasi (Belum Dikunci)</option>
                    </select>
                    <div class="filter-select-icon-right">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>
                @endif

                @if(request('search') || request('role') || request('lembaga_id') || request('status') || request('lokasi_pondok'))
                    <a href="{{ route('pengguna.index') }}" class="btn btn-sm btn-secondary filter-btn-reset" title="Reset Filter">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>

            {{-- Pencarian --}}
            <div class="filter-search-wrap">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama lengkap, email, atau jabatan..."
                       class="form-control filter-search-input">
                <button type="submit" class="btn btn-secondary filter-search-btn" title="Cari">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Pengguna --}}
    <div class="form-section-card" style="padding:0; overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="permission-table" style="border:none; border-radius:0;">
                <thead>
                    <tr>
                        <th style="padding-left:22px;">Pengguna (ID Login)</th>
                        <th>Peran</th>
                        <th>Jabatan</th>
                        <th>Ruang Kerja Lembaga</th>
                        <th>Status</th>
                        <th style="text-align:right; padding-right:22px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php
                        $uLembagaIds = $user->lembagas->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                        if (empty($uLembagaIds) && $user->primary_lembaga_id) {
                            $uLembagaIds = [(int) $user->primary_lembaga_id];
                        }
                    @endphp
                    <tr>
                        <td style="padding-left:22px;">
                            <div style="display:flex; align-items:center; gap:12px;">
                                @if($user->foto_url)
                                    <img src="{{ $user->foto_url }}" alt="{{ $user->name }}" style="width:36px; height:36px; border-radius:10px; object-fit:cover; flex-shrink:0; border:1px solid var(--border-light);">
                                @else
                                    <div class="user-avatar" style="width:36px; height:36px; border-radius:10px; font-size:14px; flex-shrink:0;">
                                        {{ $user->initials }}
                                    </div>
                                @endif
                                <div>
                                    <div style="font-weight:700; color:var(--text-primary); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <span>{{ $user->name }}</span>
                                        @if($user->can_approve_users && $user->isYayasan())
                                            <span style="padding:1px 7px; border-radius:999px; background:rgba(79, 70, 229, 0.12); color:#4F46E5; font-size:10.5px; font-weight:700;">Pengapprove</span>
                                        @endif
                                    </div>
                                    <div style="font-size:12px; color:var(--text-muted);">
                                        {{ $user->email ?: ($user->telepon ? 'WA: ' . $user->telepon : 'Login pakai Nama Lengkap') }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @php
                                $roleClass = match($user->role) {
                                    'yayasan' => 'yayasan',
                                    'admin_lembaga' => 'smp',
                                    default => 'pondok',
                                };
                            @endphp
                            <span class="badge-lembaga badge-lembaga-{{ $roleClass }}">
                                {{ $user->role === 'yayasan' ? 'Yayasan' : ($user->role === 'admin_lembaga' ? 'Admin Lembaga' : 'Guru') }}
                            </span>
                        </td>
                        <td style="color:var(--text-secondary); font-size:13px;">
                            {{ $user->jabatan ?? '-' }}
                        </td>
                        <td>
                            <div style="display:flex; flex-wrap:wrap; gap:4px; justify-content:center;">
                                @if($user->isYayasan() && $user->isApprovedAccount())
                                    <span class="badge-lembaga badge-lembaga-yayasan">Semua Lembaga</span>
                                @else
                                    @forelse($user->lembagas as $lem)
                                        <span class="badge-lembaga badge-lembaga-{{ $lem->kode }}">
                                            {{ $lem->singkatan }}
                                        </span>
                                    @empty
                                        <span style="font-size:12px; color:var(--text-muted);">-</span>
                                    @endforelse
                                    @if($user->hasAccessToLembaga('pondok') && $user->lockedPondokLokasi())
                                        <span style="display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; font-size:10.5px; font-weight:700; {{ $user->lockedPondokLokasi() === 'rusun' ? 'background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;' : 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;' }}">
                                            {{ \App\Support\PondokLokasi::shortLabel($user->lockedPondokLokasi()) }}
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($user->isPendingApproval())
                                <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; color:#D97706;">
                                    <span style="width:7px; height:7px; border-radius:50%; background-color:#F59E0B;"></span>
                                    Menunggu
                                </span>
                            @elseif($user->isRejectedApproval())
                                <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; color:#DC2626;" title="{{ $user->approval_note }}">
                                    <span style="width:7px; height:7px; border-radius:50%; background-color:#EF4444;"></span>
                                    Ditolak
                                </span>
                            @elseif($user->is_active)
                                <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; color:#10B981;">
                                    <span style="width:7px; height:7px; border-radius:50%; background-color:#10B981;"></span>
                                    Aktif
                                </span>
                            @else
                                <span style="display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; color:#EF4444;">
                                    <span style="width:7px; height:7px; border-radius:50%; background-color:#EF4444;"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td style="text-align:right; padding-right:22px;">
                            <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px;">
                                @if(($user->isPendingApproval() || $user->isRejectedApproval()) && $canApproveRegistrations && auth()->user()->canDo('pengguna', 'edit'))
                                <button type="button"
                                        class="btn btn-sm btn-primary"
                                        style="background:#10B981; border-color:#10B981; padding:6px 10px; font-size:12px; display:inline-flex; align-items:center; gap:5px;"
                                        data-user-id="{{ $user->id }}"
                                        data-user-name="{{ $user->name }}"
                                        data-user-jabatan="{{ $user->jabatan ?? '' }}"
                                        data-user-lembagas='@json($uLembagaIds)'
                                        onclick="openApproveModalFromBtn(this)">
                                    <span>Setujui</span>
                                </button>
                                @endif

                                @if(auth()->user()->canDo('pengguna', 'edit'))
                                {{-- Tombol Reset Sandi Cepat --}}
                                <button type="button" class="btn btn-sm btn-secondary" onclick="openResetModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->email ?? '') }}')" title="Reset Kata Sandi Pengguna" style="padding:6px 10px; font-size:12px; display:inline-flex; align-items:center; gap:5px;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px; color:var(--text-secondary);">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                    <span>Reset Sandi</span>
                                </button>

                                <a href="{{ route('pengguna.edit', $user->id) }}" class="btn btn-sm btn-secondary" title="Atur Hak Akses" style="padding:6px 10px; font-size:12px; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                    <span>Edit</span>
                                </a>
                                @endif

                                @if(auth()->user()->canDo('pengguna', 'delete') && auth()->id() !== $user->id)
                                <form action="{{ route('pengguna.destroy', $user->id) }}" method="POST" style="margin:0;" onsubmit="return confirm('Hapus akun pengguna {{ addslashes($user->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-secondary" style="padding:6px 8px; color:#DC2626; border-color:rgba(220, 38, 38, 0.2);" title="Hapus Pengguna">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:36px; color:var(--text-muted);">
                            Tidak ada data pengguna ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->total() > 0)
        <div style="padding:14px 22px; border-top:1px solid var(--border-light);">
            {{ $users->links() }}
        </div>
        @endif
    </div>

    {{-- Tampilan Mobile Card List --}}
    <div class="mobile-card-list">
        @forelse($users as $user)
        @php
            $roleLabel = $user->role === 'yayasan' ? 'Yayasan' : ($user->role === 'admin_lembaga' ? 'Admin' : 'Guru');
            $statusKey = $user->isPendingApproval() ? 'nonaktif' : ($user->isRejectedApproval() ? 'nonaktif' : ($user->is_active ? 'aktif' : 'nonaktif'));
            $statusLabel = $user->isPendingApproval() ? 'Menunggu' : ($user->isRejectedApproval() ? 'Ditolak' : ($user->is_active ? 'Aktif' : 'Nonaktif'));
        @endphp
        <div class="mobile-card-item">
            <div class="mobile-card-info">
                <div class="mobile-card-title-wrap">
                    <span class="mobile-card-title">{{ $user->name }}</span>
                </div>

                <div class="mobile-card-subtitle">
                    {{ $user->email ?: ($user->telepon ? 'WA: ' . $user->telepon : 'ID Login: Nama Lengkap') }}
                </div>

                <div class="mobile-card-meta-grid">
                    <div class="mobile-card-meta-item">
                        <span class="mobile-card-meta-label">Peran</span>
                        <span class="mobile-card-pill">{{ $roleLabel }}</span>
                    </div>
                    <div class="mobile-card-meta-item">
                        <span class="mobile-card-meta-label">Jabatan</span>
                        <span class="mobile-card-pill">{{ $user->jabatan ?: '-' }}</span>
                    </div>
                    <div class="mobile-card-meta-item">
                        <span class="mobile-card-meta-label">&nbsp;</span>
                        <span class="mobile-card-pill status-{{ $statusKey }}">{{ $statusLabel }}</span>
                    </div>
                </div>
            </div>

            <div class="mobile-card-actions">
                <span class="mobile-card-action-title">Aksi</span>
                <div class="mobile-card-action-buttons">
                    @if(auth()->user()->canDo('pengguna', 'edit'))
                    <button type="button" class="mobile-btn-pastel mobile-btn-key" onclick="openResetModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->email ?? '') }}')" title="Reset Sandi" aria-label="Reset Sandi {{ $user->name }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </button>
                    @endif

                    @if(auth()->user()->canDo('pengguna', 'edit'))
                    <a href="{{ route('pengguna.edit', $user->id) }}" class="mobile-btn-pastel mobile-btn-edit" title="Edit Pengguna" aria-label="Edit {{ $user->name }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </a>
                    @endif

                    @if(auth()->user()->canDo('pengguna', 'delete') && $user->id !== auth()->id())
                    <form action="{{ route('pengguna.destroy', $user->id) }}" method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ addslashes($user->name) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="mobile-btn-pastel mobile-btn-delete" title="Hapus Pengguna" aria-label="Hapus {{ $user->name }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="mobile-empty-card">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px;color:var(--text-muted);">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
            </svg>
            <span>Tidak ada data pengguna ditemukan.</span>
        </div>
        @endforelse

        @if($users->total() > 0)
        <div style="padding:10px 0;">
            {{ $users->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Modal Persetujuan Akun Baru (Khusus Pengapprove) --}}
@if($isYayasanUser && $canApproveRegistrations)
<div id="approveUserModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(15, 23, 42, 0.55); backdrop-filter:blur(3px); align-items:center; justify-content:center; padding:16px; overflow-y:auto;">
    <div class="profile-card-clean" style="max-width:520px; width:100%; box-shadow:0 24px 48px rgba(0,0,0,0.22); position:relative; margin:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--border-subtle); padding-bottom:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:34px; height:34px; border-radius:9px; background:rgba(16, 185, 129, 0.12); color:#10B981; display:flex; align-items:center; justify-content:center;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="width:17px;height:17px;">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div>
                    <h3 style="margin:0; font-size:15.5px; font-weight:700; color:var(--text-primary);">Setujui Pendaftaran Akun</h3>
                    <div id="approveModalUserMeta" style="font-size:12px; color:var(--text-secondary);"></div>
                </div>
            </div>
            <button type="button" onclick="closeApproveModal()" style="background:none; border:none; cursor:pointer; color:var(--text-muted); padding:4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form id="approveUserForm" method="POST" action="">
            @csrf

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:14px;">
                <div class="clean-input-group">
                    <label for="approveRoleSelect" class="clean-input-label">Peran Sistem <span style="color:#EF4444;">*</span></label>
                    <select name="role" id="approveRoleSelect" class="clean-input-control" required>
                        <option value="guru">Guru / Pengajar</option>
                        <option value="admin_lembaga">Admin Lembaga</option>
                        <option value="yayasan">Yayasan / Super Admin</option>
                    </select>
                </div>

                <div class="clean-input-group">
                    <label for="approveTemplateSelect" class="clean-input-label">Template Hak Akses (Opsional)</label>
                    <select name="permission_template_id" id="approveTemplateSelect" class="clean-input-control">
                        <option value="">Atur manual nanti / default peran</option>
                        @foreach($permissionTemplates as $tpl)
                            <option value="{{ $tpl->id }}" data-default-role="{{ $tpl->default_role ?? '' }}">{{ $tpl->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="clean-input-group" style="margin-bottom:14px;">
                <label class="clean-input-label">Akses Ruang Kerja Lembaga <span style="color:#EF4444;">*</span></label>
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(175px, 1fr)); gap:8px; max-height:175px; overflow-y:auto; padding:4px 2px;">
                    @foreach($lembagas as $lem)
                    <label style="display:flex; align-items:center; gap:8px; padding:8px 10px; border-radius:9px; border:1px solid var(--border-light); background:var(--bg-page); cursor:pointer; font-size:12.5px; font-weight:600; color:var(--text-primary);">
                        <input type="checkbox" name="lembagas[]" value="{{ $lem->id }}" class="js-approve-lembaga-cb" style="width:15px; height:15px; accent-color:#10B981;">
                        <span>{{ $lem->nama_singkat }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <div class="clean-input-group" style="margin-bottom:14px;">
                <label for="approveLokasiSelect" class="clean-input-label">Lokasi Asrama Pondok (Jika Akses Pondok Dipilih)</label>
                <select name="lokasi_pondok" id="approveLokasiSelect" class="clean-input-control">
                    <option value="">Ikuti Template / Semua Lokasi</option>
                    <option value="pondok">Pondok (SMP &amp; Reguler)</option>
                    <option value="rusun">Rusun Santri (SMA)</option>
                    <option value="semua">Semua Lokasi (Pondok &amp; Rusun)</option>
                </select>
            </div>

            <div class="clean-input-group" style="margin-bottom:16px;">
                <label for="approveNoteInput" class="clean-input-label">Catatan Persetujuan (Opsional)</label>
                <input type="text" name="approval_note" id="approveNoteInput" class="clean-input-control" placeholder="Contoh: Disetujui sebagai guru pengampu">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:16px;">
                <button type="button" onclick="closeApproveModal()" class="btn btn-secondary" style="font-size:13px; padding:8px 16px;">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" style="background:#10B981; border-color:#10B981; font-size:13px; padding:8px 18px;">
                    Setujui &amp; Aktifkan Akun
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tolak Akun Baru --}}
<div id="rejectUserModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(15, 23, 42, 0.55); backdrop-filter:blur(3px); align-items:center; justify-content:center; padding:16px;">
    <div class="profile-card-clean" style="max-width:440px; width:100%; box-shadow:0 24px 48px rgba(0,0,0,0.22); position:relative;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid var(--border-subtle); padding-bottom:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:32px; height:32px; border-radius:8px; background:rgba(239, 68, 68, 0.12); color:#DC2626; display:flex; align-items:center; justify-content:center;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </div>
                <h3 style="margin:0; font-size:15.5px; font-weight:700; color:var(--text-primary);">Tolak Pendaftaran Akun</h3>
            </div>
            <button type="button" onclick="closeRejectModal()" style="background:none; border:none; cursor:pointer; color:var(--text-muted); padding:4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form id="rejectUserForm" method="POST" action="">
            @csrf
            <div style="margin-bottom:14px; font-size:13px; color:var(--text-secondary);">
                Tolak pengajuan akun untuk <strong id="rejectModalUserName" style="color:var(--text-primary);"></strong>? Pendaftar akan melihat alasan penolakan saat mencoba masuk dan tetap dapat mengajukan pendaftaran ulang.
            </div>

            <div class="clean-input-group" style="margin-bottom:16px;">
                <label for="rejectNoteInput" class="clean-input-label">Alasan Penolakan (Opsional)</label>
                <textarea name="approval_note" id="rejectNoteInput" rows="3" class="clean-input-control" placeholder="Contoh: Nama belum lengkap atau lembaga tidak sesuai"></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeRejectModal()" class="btn btn-secondary" style="font-size:13px; padding:8px 16px;">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" style="background:#DC2626; border-color:#DC2626; font-size:13px; padding:8px 18px;">
                    Tolak Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Modal Reset Kata Sandi --}}
<div id="resetModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.5); backdrop-filter:blur(3px); align-items:center; justify-content:center; padding:16px;">
    <div class="profile-card-clean" style="max-width:440px; width:100%; box-shadow:0 20px 40px rgba(0,0,0,0.2); position:relative;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--border-subtle); padding-bottom:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:32px; height:32px; border-radius:8px; background:rgba(0,82,255,0.1); color:var(--electric-blue); display:flex; align-items:center; justify-content:center;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <h3 style="margin:0; font-size:16px; font-weight:700; color:var(--text-primary);">Reset Kata Sandi</h3>
            </div>
            <button type="button" onclick="closeResetModal()" style="background:none; border:none; cursor:pointer; color:var(--text-muted); padding:4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form id="resetModalForm" method="POST" action="">
            @csrf
            <div style="margin-bottom:14px; font-size:13px; color:var(--text-secondary);">
                Reset sandi untuk akun <strong id="resetModalUserName" style="color:var(--text-primary);"></strong><span id="resetModalUserEmailWrap"> (<span id="resetModalUserEmail"></span>)</span>.
            </div>

            <div class="clean-input-group" style="margin-bottom:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <label for="resetPasswordInput" class="clean-input-label">Kata Sandi Baru</label>
                    <button type="button" onclick="generateModalRandomPassword()" class="btn btn-sm btn-secondary" style="font-size:11px; padding:2px 8px;">
                        Acak Sandi
                    </button>
                </div>
                <input type="text" name="password" id="resetPasswordInput" value="Muttaqin2026!" minlength="8" required class="clean-input-control" placeholder="Minimal 8 karakter">
                <span style="font-size:11.5px; color:var(--text-muted); margin-top:2px;">
                    Pengguna akan diwajibkan mengganti kata sandi ini saat pertama kali login.
                </span>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                <button type="button" onclick="closeResetModal()" class="btn btn-secondary" style="font-size:13px; padding:8px 16px;">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" style="font-size:13px; padding:8px 18px;">
                    Simpan &amp; Reset Sandi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleApproverPanel() {
        var panel = document.getElementById('approverPanelBody');
        if (!panel) return;
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    }

    function openApproveModalFromBtn(btn) {
        var modal = document.getElementById('approveUserModal');
        var form = document.getElementById('approveUserForm');
        if (!modal || !form) return;

        var userId = btn.getAttribute('data-user-id');
        var userName = btn.getAttribute('data-user-name') || '';
        var userJabatan = btn.getAttribute('data-user-jabatan') || '';
        var rawLembagas = btn.getAttribute('data-user-lembagas') || '[]';
        var selectedLembagas = [];
        try {
            selectedLembagas = JSON.parse(rawLembagas).map(function (id) { return Number(id); });
        } catch (e) {
            selectedLembagas = [];
        }

        var metaEl = document.getElementById('approveModalUserMeta');
        if (metaEl) {
            metaEl.textContent = userJabatan ? (userName + ' • ' + userJabatan) : userName;
        }

        form.action = '/pengguna/' + userId + '/approve';
        var roleSel = document.getElementById('approveRoleSelect');
        if (roleSel) {
            roleSel.value = 'guru';
            roleSel.dispatchEvent(new Event('fi-select:sync'));
        }
        var tplSel = document.getElementById('approveTemplateSelect');
        if (tplSel) {
            tplSel.value = '';
            tplSel.dispatchEvent(new Event('fi-select:sync'));
        }
        var noteEl = document.getElementById('approveNoteInput');
        if (noteEl) noteEl.value = '';

        document.querySelectorAll('.js-approve-lembaga-cb').forEach(function (cb) {
            cb.checked = selectedLembagas.indexOf(Number(cb.value)) !== -1;
        });

        modal.style.display = 'flex';
    }

    function closeApproveModal() {
        var modal = document.getElementById('approveUserModal');
        if (modal) modal.style.display = 'none';
    }

    function openRejectModalFromBtn(btn) {
        var modal = document.getElementById('rejectUserModal');
        var form = document.getElementById('rejectUserForm');
        if (!modal || !form) return;

        var userId = btn.getAttribute('data-user-id');
        var userName = btn.getAttribute('data-user-name') || '';
        document.getElementById('rejectModalUserName').textContent = userName;
        var noteEl = document.getElementById('rejectNoteInput');
        if (noteEl) noteEl.value = '';
        form.action = '/pengguna/' + userId + '/reject';
        modal.style.display = 'flex';
    }

    function closeRejectModal() {
        var modal = document.getElementById('rejectUserModal');
        if (modal) modal.style.display = 'none';
    }

    var approveTplEl = document.getElementById('approveTemplateSelect');
    if (approveTplEl) {
        approveTplEl.addEventListener('change', function () {
            var opt = this.options[this.selectedIndex];
            var defRole = opt ? opt.getAttribute('data-default-role') : '';
            var roleSel = document.getElementById('approveRoleSelect');
            if (defRole && roleSel) {
                roleSel.value = defRole;
                roleSel.dispatchEvent(new Event('fi-select:sync'));
            }
        });
    }

    function copyWaText() {
        const text = document.getElementById('hiddenWaText').value;
        navigator.clipboard.writeText(text).then(function() {
            const btnText = document.getElementById('btnCopyWaText');
            btnText.textContent = '✓ Format Tersalin!';
            setTimeout(function() {
                btnText.textContent = 'Salin Format WhatsApp';
            }, 3000);
        });
    }

    function openResetModal(userId, userName, userEmail) {
        const modal = document.getElementById('resetModal');
        const form = document.getElementById('resetModalForm');
        document.getElementById('resetModalUserName').textContent = userName;
        const emailWrap = document.getElementById('resetModalUserEmailWrap');
        const emailSpan = document.getElementById('resetModalUserEmail');
        if (userEmail) {
            emailSpan.textContent = userEmail;
            emailWrap.style.display = 'inline';
        } else {
            emailSpan.textContent = '';
            emailWrap.style.display = 'none';
        }
        document.getElementById('resetPasswordInput').value = 'Muttaqin2026!';
        form.action = '/pengguna/' + userId + '/reset-password';
        modal.style.display = 'flex';
    }

    function closeResetModal() {
        document.getElementById('resetModal').style.display = 'none';
    }

    function generateModalRandomPassword() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#';
        let pass = '';
        for (let i = 0; i < 10; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('resetPasswordInput').value = pass;
    }
</script>
@endsection
