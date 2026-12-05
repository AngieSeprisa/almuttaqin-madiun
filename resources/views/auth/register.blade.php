<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - Pondok Pesantren Al Muttaqin</title>

    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Al-Muttaqin">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="Al-Muttaqin">
    <meta name="theme-color" content="#5b4ee5">

    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=2">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --hero-gradient: linear-gradient(135deg, #5c4fe6 0%, #7853de 45%, #b451c8 80%, #db4f8c 100%);
            --btn-gradient: linear-gradient(90deg, #6250ea 0%, #8b4fda 55%, #bd4ec8 100%);
            --btn-hover-gradient: linear-gradient(90deg, #523fd9 0%, #7c3ecb 55%, #ac3db7 100%);
            --text-dark: #1e1b4b;
            --text-muted: #64748b;
            --input-bg: #f0f2f9;
            --input-focus-border: #6366f1;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        body.register-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 28px 18px 24px;
            background: radial-gradient(circle at 15% 20%, #7a63ec 0%, #6350db 35%, #5943c8 65%, #6a42b9 85%, #7641bc 100%);
            background-attachment: fixed;
            position: relative;
            overflow-x: hidden;
        }

        .ambient-glow-1 {
            position: fixed;
            width: 480px;
            height: 480px;
            border-radius: 50%;
            background: rgba(236, 72, 153, 0.22);
            filter: blur(100px);
            bottom: -100px;
            right: -100px;
            pointer-events: none;
            z-index: 0;
        }

        .ambient-glow-2 {
            position: fixed;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.3);
            filter: blur(110px);
            top: -120px;
            left: -80px;
            pointer-events: none;
            z-index: 0;
        }

        .register-wrapper {
            width: 100%;
            max-width: 1020px;
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .register-card {
            width: 100%;
            display: flex;
            background: #ffffff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 65px -12px rgba(30, 20, 80, 0.42), 0 10px 25px -8px rgba(0, 0, 0, 0.15);
            position: relative;
        }

        .register-hero-side {
            flex: 0.92;
            background: var(--hero-gradient);
            padding: 46px 38px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
        }

        .hero-artwork-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .hero-content-top,
        .hero-content-bottom {
            position: relative;
            z-index: 2;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.28);
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 22px;
        }

        .hero-badge img {
            width: 22px;
            height: 22px;
            object-fit: contain;
            border-radius: 50%;
            background: #ffffff;
            padding: 2px;
        }

        .hero-title {
            font-size: 28px;
            font-weight: 800;
            line-height: 1.24;
            margin-bottom: 14px;
            letter-spacing: -0.02em;
        }

        .hero-description {
            font-size: 13.5px;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 22px;
        }

        .hero-steps {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .hero-steps li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13px;
            line-height: 1.45;
            color: rgba(255, 255, 255, 0.94);
        }

        .hero-step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11.5px;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .hero-content-bottom {
            margin-top: 28px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.78);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .register-form-side {
            flex: 1.22;
            background: #ffffff;
            padding: 36px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .mobile-brand-header {
            display: none;
            text-align: center;
            margin-bottom: 18px;
        }

        .mobile-brand-logo {
            width: 48px;
            height: 48px;
            object-fit: contain;
            margin-bottom: 6px;
        }

        .mobile-brand-title {
            font-size: 16px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 0.4px;
        }

        .form-heading {
            margin-bottom: 20px;
        }

        .form-title {
            font-size: 19px;
            font-weight: 800;
            color: #5c4ee5;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .form-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 5px;
            line-height: 1.45;
        }

        .reg-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 15px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 14px;
            font-size: 12.5px;
            margin-bottom: 18px;
            line-height: 1.45;
        }

        .reg-alert ul {
            margin: 4px 0 0 16px;
        }

        .reg-field {
            margin-bottom: 14px;
        }

        .reg-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }

        .reg-label .req {
            color: #ef4444;
        }

        .reg-label .opt-tag {
            font-size: 11px;
            font-weight: 600;
            color: #94a3b8;
        }

        .reg-hint {
            font-size: 11.5px;
            color: #64748b;
            margin-top: 5px;
            line-height: 1.4;
        }

        .reg-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .input-group-pill {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-pill {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 17px;
            height: 17px;
            color: #8b80b6;
            pointer-events: none;
            transition: color 0.2s;
        }

        .form-input-pill {
            width: 100%;
            height: 45px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background-color: var(--input-bg);
            color: #1e293b;
            font-size: 13.5px;
            font-weight: 500;
            padding: 0 42px 0 44px;
            transition: all 0.2s ease;
            outline: none;
        }

        .form-input-pill.no-right-icon {
            padding-right: 14px;
        }

        .form-input-pill::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .form-input-pill:focus {
            background-color: #ffffff;
            border-color: var(--input-focus-border);
            box-shadow: 0 0 0 3.5px rgba(99, 102, 241, 0.14);
        }

        .input-group-pill:focus-within .input-icon-pill {
            color: #5c4ee5;
        }

        .btn-toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            padding: 6px;
            color: #94a3b8;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .btn-toggle-password:hover {
            color: #5c4ee5;
            background-color: rgba(99, 102, 241, 0.08);
        }

        .btn-toggle-password svg {
            width: 16px;
            height: 16px;
        }

        .pw-meter-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 6px;
            font-size: 11.5px;
            color: #64748b;
        }

        .pw-meter-row.is-valid {
            color: #059669;
            font-weight: 600;
        }

        /* Lembaga Multi-Select Cards */
        .lembaga-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            gap: 8px;
        }

        .lembaga-selected-pill {
            font-size: 11px;
            font-weight: 700;
            color: #4f46e5;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            padding: 3px 9px;
            border-radius: 999px;
        }

        .lembaga-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            max-height: 196px;
            overflow-y: auto;
            padding: 2px;
        }

        .lembaga-option {
            position: relative;
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.18s ease;
            user-select: none;
        }

        .lembaga-option:hover {
            border-color: #a5b4fc;
            background: #f5f7ff;
        }

        .lembaga-option input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #5c4ee5;
            flex-shrink: 0;
            cursor: pointer;
        }

        .lembaga-option.is-checked {
            border-color: #5c4ee5;
            background: #eef2ff;
            box-shadow: 0 2px 8px rgba(92, 78, 229, 0.14);
        }

        .lembaga-option-text {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .lembaga-option-name {
            font-size: 12.5px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lembaga-option-sub {
            font-size: 11px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .btn-register-submit {
            width: 100%;
            height: 48px;
            margin-top: 8px;
            border-radius: 9999px;
            background: var(--btn-gradient);
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 8px 24px rgba(115, 80, 231, 0.36);
            transition: all 0.22s ease;
        }

        .btn-register-submit:hover {
            background: var(--btn-hover-gradient);
            transform: translateY(-1px);
            box-shadow: 0 12px 28px rgba(115, 80, 231, 0.45);
        }

        .back-login-row {
            margin-top: 16px;
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
        }

        .back-login-row a {
            color: #5c4ee5;
            font-weight: 700;
            text-decoration: none;
        }

        .back-login-row a:hover {
            text-decoration: underline;
        }

        @media (max-width: 860px) {
            body.register-page {
                padding: 20px 14px 28px;
                justify-content: flex-start;
            }

            .register-hero-side {
                display: none;
            }

            .register-card {
                background: linear-gradient(155deg, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0.11) 50%, rgba(255, 255, 255, 0.08) 100%);
                backdrop-filter: blur(22px) saturate(160%);
                -webkit-backdrop-filter: blur(22px) saturate(160%);
                border: 1px solid rgba(255, 255, 255, 0.30);
                box-shadow: 0 24px 54px rgba(24, 12, 68, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.38);
                border-radius: 26px;
            }

            .register-form-side {
                background: transparent;
                padding: 28px 20px 26px;
                width: 100%;
            }

            .mobile-brand-header {
                display: block;
            }

            .form-heading {
                text-align: center;
            }

            .form-title {
                color: #ffffff;
                font-size: 17px;
            }

            .form-subtitle {
                color: rgba(243, 240, 255, 0.85);
            }

            .reg-alert {
                background: rgba(244, 63, 94, 0.24);
                border-color: rgba(253, 164, 175, 0.45);
                color: #ffe4e6;
            }

            .reg-label {
                color: rgba(255, 255, 255, 0.94);
            }

            .reg-label .opt-tag,
            .reg-hint,
            .pw-meter-row {
                color: rgba(236, 232, 255, 0.82);
            }

            .pw-meter-row.is-valid {
                color: #6ee7b7;
            }

            .reg-grid-2 {
                grid-template-columns: 1fr;
            }

            .form-input-pill {
                background: rgba(255, 255, 255, 0.15);
                border-color: rgba(255, 255, 255, 0.28);
                color: #ffffff;
            }

            .form-input-pill::placeholder {
                color: rgba(236, 232, 255, 0.72);
            }

            .form-input-pill:focus {
                background: rgba(255, 255, 255, 0.24);
                border-color: rgba(255, 255, 255, 0.65);
                box-shadow: 0 0 0 3.5px rgba(196, 181, 253, 0.22);
            }

            .input-icon-pill,
            .btn-toggle-password {
                color: rgba(236, 232, 255, 0.85);
            }

            .input-group-pill:focus-within .input-icon-pill {
                color: #ffffff;
            }

            .lembaga-selected-pill {
                background: rgba(255, 255, 255, 0.2);
                border-color: rgba(255, 255, 255, 0.35);
                color: #ffffff;
            }

            .lembaga-grid {
                grid-template-columns: 1fr;
                max-height: 220px;
            }

            .lembaga-option {
                background: rgba(255, 255, 255, 0.13);
                border-color: rgba(255, 255, 255, 0.25);
            }

            .lembaga-option:hover {
                background: rgba(255, 255, 255, 0.2);
                border-color: rgba(255, 255, 255, 0.45);
            }

            .lembaga-option.is-checked {
                background: rgba(255, 255, 255, 0.28);
                border-color: #ffffff;
                box-shadow: 0 4px 12px rgba(30, 20, 80, 0.22);
            }

            .lembaga-option-name {
                color: #ffffff;
            }

            .lembaga-option-sub {
                color: rgba(236, 232, 255, 0.82);
            }

            .back-login-row {
                color: rgba(243, 240, 255, 0.88);
            }

            .back-login-row a {
                color: #ffffff;
                text-decoration: underline;
            }
        }
    </style>
</head>
<body class="register-page">

    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="register-wrapper">
        <div class="register-card">

            <!-- BAGIAN KIRI (DESKTOP) -->
            <div class="register-hero-side">
                <svg class="hero-artwork-svg" viewBox="0 0 520 540" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="regWarm1" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#FFA41B" />
                            <stop offset="100%" stop-color="#FF5151" />
                        </linearGradient>
                        <linearGradient id="regWarm2" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#FFDD00" />
                            <stop offset="100%" stop-color="#FF7A00" />
                        </linearGradient>
                        <radialGradient id="regGlow" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stop-color="#FF5784" stop-opacity="0.55" />
                            <stop offset="100%" stop-color="#FF5784" stop-opacity="0" />
                        </radialGradient>
                    </defs>
                    <circle cx="420" cy="180" r="110" fill="url(#regGlow)" />
                    <g transform="rotate(-38 260 270)">
                        <rect x="40" y="380" width="170" height="40" rx="20" fill="url(#regWarm1)" opacity="0.82" />
                        <rect x="130" y="310" width="210" height="48" rx="24" fill="url(#regWarm2)" opacity="0.86" />
                        <rect x="280" y="395" width="160" height="42" rx="21" fill="url(#regWarm1)" opacity="0.78" />
                    </g>
                </svg>

                <div class="hero-content-top">
                    <div class="hero-badge">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Al Muttaqin">
                        <span>Pondok Pesantren Al Muttaqin</span>
                    </div>

                    <h1 class="hero-title">Buat Akun Mandiri<br>Al Muttaqin Terpadu</h1>
                    <p class="hero-description">
                        Daftarkan akun Anda sendiri dengan mudah. ID login menggunakan Nama Lengkap Anda dan pilih lembaga tempat Anda bertugas.
                    </p>

                    <ol class="hero-steps">
                        <li>
                            <span class="hero-step-num">1</span>
                            <span>Isi <strong>Nama Lengkap</strong> Anda sebagai ID login dan buat kata sandi minimal 8 karakter.</span>
                        </li>
                        <li>
                            <span class="hero-step-num">2</span>
                            <span>Pilih satu atau beberapa <strong>Lembaga</strong> sesuai amanah tugas Anda.</span>
                        </li>
                        <li>
                            <span class="hero-step-num">3</span>
                            <span>Tunggu persetujuan dari <strong>Admin Yayasan yang ditunjuk</strong> sebelum akun aktif dan siap digunakan.</span>
                        </li>
                    </ol>
                </div>

                <div class="hero-content-bottom">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span>Verifikasi akun dikelola langsung oleh Pengurus Yayasan</span>
                </div>
            </div>

            <!-- BAGIAN KANAN: FORMULIR PENDAFTARAN -->
            <div class="register-form-side">
                <div class="mobile-brand-header">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Al Muttaqin" class="mobile-brand-logo">
                    <div class="mobile-brand-title">AL MUTTAQIN</div>
                </div>

                <div class="form-heading">
                    <h2 class="form-title">DAFTAR AKUN BARU</h2>
                    <p class="form-subtitle">Gunakan Nama Lengkap Anda sebagai ID login aplikasi</p>
                </div>

                @if($errors->any())
                <div class="reg-alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;flex-shrink:0;margin-top:1px;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <div>
                        <strong>Periksa kembali data pendaftaran:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endif

                <form action="{{ route('register.post') }}" method="POST" id="selfRegisterForm">
                    @csrf

                    <!-- Nama Lengkap (ID Login) -->
                    <div class="reg-field">
                        <label for="regName" class="reg-label">
                            <span>Nama Lengkap (ID Login) <span class="req">*</span></span>
                        </label>
                        <div class="input-group-pill">
                            <input type="text"
                                   name="name"
                                   id="regName"
                                   class="form-input-pill no-right-icon"
                                   value="{{ old('name') }}"
                                   placeholder="Contoh: Ahmad Fauzi"
                                   required
                                   autofocus
                                   autocomplete="name">
                            <svg class="input-icon-pill" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <div class="reg-hint">Nama lengkap ini akan menjadi ID untuk masuk ke aplikasi.</div>
                    </div>

                    <!-- Kata Sandi & Konfirmasi (min. 8 karakter) -->
                    <div class="reg-grid-2">
                        <div class="reg-field">
                            <label for="regPassword" class="reg-label">
                                <span>Kata Sandi <span class="req">*</span></span>
                            </label>
                            <div class="input-group-pill">
                                <input type="password"
                                       name="password"
                                       id="regPassword"
                                       class="form-input-pill"
                                       placeholder="Minimal 8 karakter"
                                       minlength="8"
                                       required
                                       autocomplete="new-password">
                                <svg class="input-icon-pill" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <button type="button" class="btn-toggle-password" onclick="toggleRegPassword('regPassword', this)" aria-label="Lihat kata sandi">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            <div class="pw-meter-row" id="pwLengthStatus">Minimal 8 karakter (bebas)</div>
                        </div>

                        <div class="reg-field">
                            <label for="regPasswordConfirm" class="reg-label">
                                <span>Ulangi Kata Sandi <span class="req">*</span></span>
                            </label>
                            <div class="input-group-pill">
                                <input type="password"
                                       name="password_confirmation"
                                       id="regPasswordConfirm"
                                       class="form-input-pill"
                                       placeholder="Ulangi kata sandi"
                                       minlength="8"
                                       required
                                       autocomplete="new-password">
                                <svg class="input-icon-pill" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <button type="button" class="btn-toggle-password" onclick="toggleRegPassword('regPasswordConfirm', this)" aria-label="Lihat konfirmasi kata sandi">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Jabatan & No. WA (Opsional) -->
                    <div class="reg-grid-2">
                        <div class="reg-field">
                            <label for="regJabatan" class="reg-label">
                                <span>Jabatan / Keterangan</span>
                                <span class="opt-tag">Opsional</span>
                            </label>
                            <div class="input-group-pill">
                                <input type="text"
                                       name="jabatan"
                                       id="regJabatan"
                                       class="form-input-pill no-right-icon"
                                       value="{{ old('jabatan') }}"
                                       placeholder="Mis. Guru Matematika / Staf TU">
                                <svg class="input-icon-pill" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                    <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                                </svg>
                            </div>
                        </div>

                        <div class="reg-field">
                            <label for="regTelepon" class="reg-label">
                                <span>No. WhatsApp</span>
                                <span class="opt-tag">Opsional</span>
                            </label>
                            <div class="input-group-pill">
                                <input type="text"
                                       name="telepon"
                                       id="regTelepon"
                                       class="form-input-pill no-right-icon"
                                       value="{{ old('telepon') }}"
                                       placeholder="08xxxxxxxxxx">
                                <svg class="input-icon-pill" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Pilih Lembaga (boleh lebih dari 1) -->
                    @php
                        $oldLembagas = array_map('intval', (array) old('lembagas', []));
                    @endphp
                    <div class="reg-field">
                        <div class="lembaga-section-head">
                            <label class="reg-label" style="margin-bottom:0;">
                                <span>Pilih Lembaga <span class="req">*</span></span>
                            </label>
                            <span class="lembaga-selected-pill" id="lembagaSelectedBadge">
                                {{ count($oldLembagas) }} dipilih (boleh &gt; 1)
                            </span>
                        </div>
                        <div class="lembaga-grid" id="regLembagaGrid">
                            @foreach($lembagas as $lem)
                                @php $isChecked = in_array((int) $lem->id, $oldLembagas, true); @endphp
                                <label class="lembaga-option {{ $isChecked ? 'is-checked' : '' }}">
                                    <input type="checkbox"
                                           name="lembagas[]"
                                           value="{{ $lem->id }}"
                                           class="js-reg-lembaga-cb"
                                           {{ $isChecked ? 'checked' : '' }}>
                                    <span class="lembaga-option-text">
                                        <span class="lembaga-option-name">{{ $lem->nama }}</span>
                                        <span class="lembaga-option-sub">{{ strtoupper((string) $lem->singkatan) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" class="btn-register-submit">
                        <span>AJUKAN PENDAFTARAN</span>
                    </button>
                </form>

                <div class="back-login-row">
                    Sudah memiliki akun? <a href="{{ route('login') }}">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleRegPassword(inputId, btn) {
            var input = document.getElementById(inputId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            var pwInput = document.getElementById('regPassword');
            var pwStatus = document.getElementById('pwLengthStatus');
            if (pwInput && pwStatus) {
                pwInput.addEventListener('input', function () {
                    var len = pwInput.value.length;
                    if (len === 0) {
                        pwStatus.textContent = 'Minimal 8 karakter (bebas)';
                        pwStatus.classList.remove('is-valid');
                    } else if (len < 8) {
                        pwStatus.textContent = len + '/8 karakter (kurang ' + (8 - len) + ' lagi)';
                        pwStatus.classList.remove('is-valid');
                    } else {
                        pwStatus.textContent = '✓ Panjang kata sandi terpenuhi (' + len + ' karakter)';
                        pwStatus.classList.add('is-valid');
                    }
                });
            }

            var badge = document.getElementById('lembagaSelectedBadge');
            var checkboxes = document.querySelectorAll('.js-reg-lembaga-cb');
            function syncLembagaCards() {
                var count = 0;
                checkboxes.forEach(function (cb) {
                    var label = cb.closest('.lembaga-option');
                    if (cb.checked) {
                        count++;
                        if (label) label.classList.add('is-checked');
                    } else {
                        if (label) label.classList.remove('is-checked');
                    }
                });
                if (badge) {
                    badge.textContent = count > 0
                        ? count + ' lembaga dipilih'
                        : '0 dipilih (boleh > 1)';
                }
            }

            checkboxes.forEach(function (cb) {
                cb.addEventListener('change', syncLembagaCards);
            });
            syncLembagaCards();
        });
    </script>
</body>
</html>
