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
            --input-bg: #f5f7fc;
            --input-border: #e2e8f0;
            --input-focus-border: #6366f1;
            --accent-indigo: #5c4ee5;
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
            max-width: 980px;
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
            border-radius: 26px;
            overflow: visible;
            box-shadow: 0 28px 68px -12px rgba(24, 16, 72, 0.44), 0 10px 26px -8px rgba(0, 0, 0, 0.14);
            position: relative;
        }

        /* LEFT HERO */
        .register-hero-side {
            flex: 0.88;
            background: var(--hero-gradient);
            padding: 46px 38px;
            border-radius: 26px 0 0 26px;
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
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 24px;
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
            font-size: 27px;
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: 12px;
            letter-spacing: -0.02em;
        }

        .hero-description {
            font-size: 13.5px;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 24px;
        }

        .hero-steps {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .hero-steps li {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            font-size: 13px;
            line-height: 1.48;
            color: rgba(255, 255, 255, 0.95);
        }

        .hero-step-num {
            width: 23px;
            height: 23px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.36);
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
            color: rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* RIGHT FORM */
        .register-form-side {
            flex: 1.18;
            background: #ffffff;
            border-radius: 0 26px 26px 0;
            padding: 38px 42px;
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
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.16));
        }

        .mobile-brand-title {
            font-size: 16px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 0.6px;
        }

        .form-heading {
            margin-bottom: 22px;
        }

        .form-title {
            font-size: 20px;
            font-weight: 800;
            color: #5c4ee5;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            line-height: 1.25;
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

        .reg-form-stack {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .reg-field {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .reg-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 7px;
        }

        .reg-label .req {
            color: #ef4444;
        }

        .reg-label .opt-tag {
            font-size: 11px;
            font-weight: 600;
            color: #94a3b8;
        }

        .reg-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            align-items: start;
        }

        .input-group-pill {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-pill {
            position: absolute;
            left: 15px;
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
            height: 46px;
            border-radius: 14px;
            border: 1.5px solid var(--input-border);
            background-color: var(--input-bg);
            color: #0f172a;
            font-size: 13.5px;
            font-weight: 500;
            padding: 0 42px 0 43px;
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
            color: var(--accent-indigo);
        }

        .btn-toggle-password {
            position: absolute;
            right: 9px;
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
            transition: color 0.18s, background-color 0.18s;
        }

        .btn-toggle-password:hover {
            color: var(--accent-indigo);
            background-color: rgba(99, 102, 241, 0.08);
        }

        .btn-toggle-password svg {
            width: 16px;
            height: 16px;
        }

        .pw-feedback-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 7px;
            font-size: 11.5px;
            color: #64748b;
            padding: 0 2px;
        }

        .pw-feedback-bar .is-ok {
            color: #059669;
            font-weight: 600;
        }

        .pw-feedback-bar .is-err {
            color: #dc2626;
            font-weight: 600;
        }

        /* ==============================================================
           SOFT-FLOATING MULTI-SELECT DROPDOWN LEMBAGA
           ============================================================== */
        .lembaga-dd-wrap {
            position: relative;
        }

        .lembaga-dd-count-pill {
            font-size: 11px;
            font-weight: 700;
            color: #4f46e5;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            padding: 2px 9px;
            border-radius: 999px;
        }

        .lembaga-dd-trigger {
            width: 100%;
            min-height: 46px;
            padding: 7px 40px 7px 43px;
            border-radius: 14px;
            border: 1.5px solid var(--input-border);
            background: #ffffff;
            box-shadow: 0 4px 16px rgba(99, 102, 241, 0.06);
            cursor: pointer;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            position: relative;
            transition: all 0.2s ease;
            text-align: left;
            outline: none;
        }

        .lembaga-dd-trigger:hover {
            border-color: #c7d2fe;
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.1);
        }

        .lembaga-dd-wrap.is-open .lembaga-dd-trigger,
        .lembaga-dd-trigger:focus-visible {
            border-color: var(--input-focus-border);
            box-shadow: 0 0 0 3.5px rgba(99, 102, 241, 0.14), 0 8px 22px rgba(99, 102, 241, 0.1);
        }

        .lembaga-dd-prefix-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 17px;
            height: 17px;
            color: #8b80b6;
            pointer-events: none;
            transition: color 0.2s;
        }

        .lembaga-dd-wrap.is-open .lembaga-dd-prefix-icon {
            color: var(--accent-indigo);
        }

        .lembaga-dd-placeholder {
            font-size: 13.5px;
            color: #94a3b8;
            font-weight: 400;
            line-height: 1.4;
        }

        .lembaga-dd-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            align-items: center;
            width: 100%;
        }

        .lembaga-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 999px;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            color: #4338ca;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            max-width: 100%;
        }

        .lembaga-chip-text {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 190px;
        }

        .lembaga-chip-remove {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: none;
            background: rgba(79, 70, 229, 0.14);
            color: #4338ca;
            font-size: 12px;
            line-height: 1;
            cursor: pointer;
            padding: 0;
            transition: background 0.15s;
        }

        .lembaga-chip-remove:hover {
            background: #4f46e5;
            color: #ffffff;
        }

        .lembaga-dd-chevron {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #7c3aed;
            pointer-events: none;
            transition: transform 0.22s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .lembaga-dd-wrap.is-open .lembaga-dd-chevron {
            transform: translateY(-50%) rotate(180deg);
        }

        /* Floating Dropdown Panel */
        .lembaga-dd-panel {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 8px);
            z-index: 80;
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 20px 46px -8px rgba(79, 70, 229, 0.18), 0 8px 20px -6px rgba(15, 23, 42, 0.1);
            padding: 8px;
            display: none;
            animation: ddFadeIn 0.16s ease-out;
        }

        .lembaga-dd-wrap.is-open .lembaga-dd-panel {
            display: block;
        }

        @keyframes ddFadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .lembaga-dd-list {
            max-height: 230px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding-right: 2px;
        }

        .lembaga-dd-list::-webkit-scrollbar {
            width: 5px;
        }

        .lembaga-dd-list::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        .lembaga-dd-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 13px;
            border-radius: 12px;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
            user-select: none;
        }

        .lembaga-dd-item:hover {
            background: #f5f7ff;
        }

        .lembaga-dd-item.is-selected {
            background: #eef2ff;
        }

        .lembaga-dd-item input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
            width: 0;
            height: 0;
        }

        .lembaga-dd-item-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .lembaga-dd-item-name {
            font-size: 13.5px;
            font-weight: 600;
            color: #1e293b;
            line-height: 1.3;
        }

        .lembaga-dd-item.is-selected .lembaga-dd-item-name {
            color: #4338ca;
            font-weight: 700;
        }

        .lembaga-dd-item-sub {
            font-size: 11px;
            color: #64748b;
            margin-top: 1px;
        }

        .lembaga-dd-check {
            width: 20px;
            height: 20px;
            border-radius: 7px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.15s ease;
            color: transparent;
        }

        .lembaga-dd-item.is-selected .lembaga-dd-check {
            background: #5c4ee5;
            border-color: #5c4ee5;
            color: #ffffff;
        }

        .lembaga-dd-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 6px;
            padding: 8px 6px 2px;
            border-top: 1px solid #f1f5f9;
        }

        .lembaga-dd-footer-hint {
            font-size: 11.5px;
            color: #64748b;
        }

        .lembaga-dd-done-btn {
            border: none;
            background: #eef2ff;
            color: #4338ca;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.15s;
        }

        .lembaga-dd-done-btn:hover {
            background: #e0e7ff;
        }

        /* Submit & Footer */
        .reg-submit-area {
            margin-top: 6px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn-register-submit {
            width: 100%;
            height: 48px;
            border-radius: 9999px;
            background: var(--btn-gradient);
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: 1.1px;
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

        .reg-approval-note {
            text-align: center;
            font-size: 11.5px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .back-login-row {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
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

        /* MOBILE RESPONSIVE GLASS THEME */
        @media (max-width: 860px) {
            body.register-page {
                padding: 20px 14px 32px;
                justify-content: flex-start;
            }

            .register-hero-side {
                display: none;
            }

            .register-card {
                background: linear-gradient(155deg, rgba(255, 255, 255, 0.28) 0%, rgba(255, 255, 255, 0.16) 50%, rgba(255, 255, 255, 0.14) 100%);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                border: 1px solid rgba(255, 255, 255, 0.30);
                box-shadow: 0 24px 54px rgba(24, 12, 68, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.38);
                border-radius: 26px;
            }

            @supports (-webkit-touch-callout: none) {
                input, select, textarea, .field-control {
                    font-size: 16px !important;
                }
            }

            .register-form-side {
                background: transparent;
                border-radius: 26px;
                padding: 26px 20px 24px;
                width: 100%;
            }

            .mobile-brand-header {
                display: block;
            }

            .form-heading {
                text-align: center;
                margin-bottom: 20px;
            }

            .form-title {
                color: #ffffff;
                font-size: 17.5px;
            }

            .form-subtitle {
                color: rgba(243, 240, 255, 0.88);
            }

            .reg-alert {
                background: rgba(244, 63, 94, 0.24);
                border-color: rgba(253, 164, 175, 0.45);
                color: #ffe4e6;
            }

            .reg-label {
                color: rgba(255, 255, 255, 0.95);
            }

            .reg-label .opt-tag,
            .pw-feedback-bar,
            .reg-approval-note {
                color: rgba(236, 232, 255, 0.84);
            }

            .pw-feedback-bar .is-ok {
                color: #6ee7b7;
            }

            .pw-feedback-bar .is-err {
                color: #fecaca;
            }

            .reg-grid-2 {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .form-input-pill {
                background: rgba(255, 255, 255, 0.16);
                border-color: rgba(255, 255, 255, 0.28);
                color: #ffffff;
            }

            .form-input-pill::placeholder {
                color: rgba(236, 232, 255, 0.74);
            }

            .form-input-pill:focus {
                background: rgba(255, 255, 255, 0.24);
                border-color: rgba(255, 255, 255, 0.7);
                box-shadow: 0 0 0 3.5px rgba(196, 181, 253, 0.22);
            }

            .input-icon-pill,
            .btn-toggle-password {
                color: rgba(236, 232, 255, 0.86);
            }

            .input-group-pill:focus-within .input-icon-pill {
                color: #ffffff;
            }

            .lembaga-dd-count-pill {
                background: rgba(255, 255, 255, 0.2);
                border-color: rgba(255, 255, 255, 0.35);
                color: #ffffff;
            }

            .lembaga-dd-trigger {
                background: rgba(255, 255, 255, 0.96);
                border-color: rgba(255, 255, 255, 0.85);
            }

            .lembaga-dd-panel {
                box-shadow: 0 24px 48px rgba(15, 23, 42, 0.34);
            }

            .back-login-row {
                border-top-color: rgba(255, 255, 255, 0.2);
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
                        Daftarkan akun Anda sendiri dengan praktis. ID login cukup menggunakan Nama Lengkap dan pilih lembaga tempat Anda bertugas.
                    </p>

                    <ol class="hero-steps">
                        <li>
                            <span class="hero-step-num">1</span>
                            <span>Masukkan <strong>Nama Lengkap</strong> Anda sebagai ID login dan buat kata sandi minimal 8 karakter.</span>
                        </li>
                        <li>
                            <span class="hero-step-num">2</span>
                            <span>Pilih satu atau beberapa <strong>Lembaga</strong> melalui daftar dropdown yang tersedia.</span>
                        </li>
                        <li>
                            <span class="hero-step-num">3</span>
                            <span>Tunggu persetujuan dari <strong>Admin Yayasan yang ditunjuk</strong> sebelum akun aktif digunakan.</span>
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
                    <p class="form-subtitle">Nama lengkap Anda akan digunakan sebagai ID untuk masuk ke aplikasi.</p>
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

                <form action="{{ route('register.post') }}" method="POST" id="selfRegisterForm" class="reg-form-stack">
                    @csrf

                    <!-- 1. Nama Lengkap (ID Login) -->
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
                    </div>

                    <!-- 2. Pilih Lembaga (Multi-Select Soft-Floating Dropdown) -->
                    @php
                        $oldLembagas = array_map('intval', (array) old('lembagas', []));
                    @endphp
                    <div class="reg-field">
                        <label class="reg-label" for="lembagaDropdownTrigger">
                            <span>Pilih Lembaga <span class="req">*</span></span>
                            <span class="lembaga-dd-count-pill" id="lembagaSelectedBadge">
                                {{ count($oldLembagas) > 0 ? count($oldLembagas) . ' dipilih' : 'Boleh lebih dari 1' }}
                            </span>
                        </label>

                        <div class="lembaga-dd-wrap" id="lembagaDropdownWrap">
                            <button type="button"
                                    class="lembaga-dd-trigger"
                                    id="lembagaDropdownTrigger"
                                    aria-haspopup="listbox"
                                    aria-expanded="false">
                                <svg class="lembaga-dd-prefix-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 21h18"></path>
                                    <path d="M5 21V7l8-4v18"></path>
                                    <path d="M19 21V11l-6-4"></path>
                                    <path d="M9 9v.01"></path>
                                    <path d="M9 12v.01"></path>
                                    <path d="M9 15v.01"></path>
                                    <path d="M9 18v.01"></path>
                                </svg>
                                <span class="lembaga-dd-placeholder" id="lembagaDdPlaceholder">Pilih lembaga tempat bertugas...</span>
                                <span class="lembaga-dd-chips" id="lembagaDdChips" style="display:none;"></span>
                                <span class="lembaga-dd-chevron" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="width:17px;height:17px;">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </span>
                            </button>

                            <div class="lembaga-dd-panel" id="lembagaDropdownPanel" role="listbox" aria-multiselectable="true">
                                <div class="lembaga-dd-list">
                                    @foreach($lembagas as $lem)
                                        @php $isChecked = in_array((int) $lem->id, $oldLembagas, true); @endphp
                                        <label class="lembaga-dd-item {{ $isChecked ? 'is-selected' : '' }}">
                                            <input type="checkbox"
                                                   name="lembagas[]"
                                                   value="{{ $lem->id }}"
                                                   data-label="{{ $lem->nama_singkat ?: $lem->nama }}"
                                                   class="js-reg-lembaga-cb"
                                                   {{ $isChecked ? 'checked' : '' }}>
                                            <span class="lembaga-dd-item-info">
                                                <span class="lembaga-dd-item-name">{{ $lem->nama }}</span>
                                                @if($lem->singkatan && strcasecmp($lem->singkatan, $lem->nama) !== 0)
                                                    <span class="lembaga-dd-item-sub">{{ strtoupper((string) $lem->singkatan) }}</span>
                                                @endif
                                            </span>
                                            <span class="lembaga-dd-check" aria-hidden="true">
                                                <svg viewBox="0 0 20 20" fill="currentColor" style="width:13px;height:13px;">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="lembaga-dd-footer">
                                    <span class="lembaga-dd-footer-hint">Bisa pilih lebih dari 1 lembaga</span>
                                    <button type="button" class="lembaga-dd-done-btn" id="btnLembagaDdDone">Selesai</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Kata Sandi & Ulangi Kata Sandi -->
                    <div class="reg-field">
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
                                           placeholder="Min. 8 karakter"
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
                        <div class="pw-feedback-bar">
                            <span id="pwLengthStatus">Kata sandi bebas, minimal 8 karakter</span>
                            <span id="pwMatchStatus"></span>
                        </div>
                    </div>

                    <!-- 4. Jabatan & No. WhatsApp (Opsional) -->
                    <div class="reg-grid-2">
                        <div class="reg-field">
                            <label for="regJabatan" class="reg-label">
                                <span>Jabatan</span>
                                <span class="opt-tag">Opsional</span>
                            </label>
                            <div class="input-group-pill">
                                <input type="text"
                                       name="jabatan"
                                       id="regJabatan"
                                       class="form-input-pill no-right-icon"
                                       value="{{ old('jabatan') }}"
                                       placeholder="Guru / Staf TU">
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

                    <!-- 5. Tombol Ajukan -->
                    <div class="reg-submit-area">
                        <button type="submit" class="btn-register-submit">
                            <span>AJUKAN PENDAFTARAN</span>
                        </button>
                        <div class="reg-approval-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:13px;height:13px;flex-shrink:0;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Akun aktif setelah disetujui oleh Admin Yayasan yang ditunjuk</span>
                        </div>
                    </div>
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
            // 1. Live password length & match indicator
            var pwInput = document.getElementById('regPassword');
            var pwConfirm = document.getElementById('regPasswordConfirm');
            var pwStatus = document.getElementById('pwLengthStatus');
            var pwMatch = document.getElementById('pwMatchStatus');

            function updatePasswordFeedback() {
                var val = pwInput ? pwInput.value : '';
                var cval = pwConfirm ? pwConfirm.value : '';

                if (pwStatus) {
                    if (val.length === 0) {
                        pwStatus.textContent = 'Kata sandi bebas, minimal 8 karakter';
                        pwStatus.className = '';
                    } else if (val.length < 8) {
                        pwStatus.textContent = val.length + '/8 karakter (kurang ' + (8 - val.length) + ' lagi)';
                        pwStatus.className = '';
                    } else {
                        pwStatus.textContent = '✓ Panjang sandi terpenuhi (' + val.length + ' karakter)';
                        pwStatus.className = 'is-ok';
                    }
                }

                if (pwMatch) {
                    if (!cval) {
                        pwMatch.textContent = '';
                        pwMatch.className = '';
                    } else if (val === cval) {
                        pwMatch.textContent = '✓ Sandi cocok';
                        pwMatch.className = 'is-ok';
                    } else {
                        pwMatch.textContent = 'Konfirmasi belum cocok';
                        pwMatch.className = 'is-err';
                    }
                }
            }

            if (pwInput) pwInput.addEventListener('input', updatePasswordFeedback);
            if (pwConfirm) pwConfirm.addEventListener('input', updatePasswordFeedback);

            // 2. Soft-Floating Multi-Select Dropdown Lembaga
            var ddWrap = document.getElementById('lembagaDropdownWrap');
            var ddTrigger = document.getElementById('lembagaDropdownTrigger');
            var ddPanel = document.getElementById('lembagaDropdownPanel');
            var ddPlaceholder = document.getElementById('lembagaDdPlaceholder');
            var ddChips = document.getElementById('lembagaDdChips');
            var ddBadge = document.getElementById('lembagaSelectedBadge');
            var btnDone = document.getElementById('btnLembagaDdDone');
            var checkboxes = Array.from(document.querySelectorAll('.js-reg-lembaga-cb'));

            function setDropdownOpen(open) {
                if (!ddWrap || !ddTrigger) return;
                ddWrap.classList.toggle('is-open', open);
                ddTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            function renderLembagaSelection() {
                var selected = [];
                checkboxes.forEach(function (cb) {
                    var item = cb.closest('.lembaga-dd-item');
                    if (item) item.classList.toggle('is-selected', cb.checked);
                    if (cb.checked) {
                        selected.push({
                            checkbox: cb,
                            label: cb.getAttribute('data-label') || cb.value
                        });
                    }
                });

                if (ddBadge) {
                    ddBadge.textContent = selected.length > 0
                        ? selected.length + ' lembaga dipilih'
                        : 'Boleh lebih dari 1';
                }

                if (!ddChips || !ddPlaceholder) return;

                if (selected.length === 0) {
                    ddChips.innerHTML = '';
                    ddChips.style.display = 'none';
                    ddPlaceholder.style.display = 'inline';
                    return;
                }

                ddPlaceholder.style.display = 'none';
                ddChips.style.display = 'flex';
                ddChips.innerHTML = '';

                selected.forEach(function (entry) {
                    var chip = document.createElement('span');
                    chip.className = 'lembaga-chip';

                    var txt = document.createElement('span');
                    txt.className = 'lembaga-chip-text';
                    txt.textContent = entry.label;

                    var rem = document.createElement('button');
                    rem.type = 'button';
                    rem.className = 'lembaga-chip-remove';
                    rem.setAttribute('aria-label', 'Hapus ' + entry.label);
                    rem.innerHTML = '&times;';
                    rem.addEventListener('click', function (ev) {
                        ev.stopPropagation();
                        entry.checkbox.checked = false;
                        renderLembagaSelection();
                    });

                    chip.appendChild(txt);
                    chip.appendChild(rem);
                    ddChips.appendChild(chip);
                });
            }

            if (ddTrigger) {
                ddTrigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    setDropdownOpen(!ddWrap.classList.contains('is-open'));
                });
            }

            if (ddPanel) {
                ddPanel.addEventListener('click', function (e) {
                    e.stopPropagation();
                });
            }

            if (btnDone) {
                btnDone.addEventListener('click', function () {
                    setDropdownOpen(false);
                });
            }

            checkboxes.forEach(function (cb) {
                cb.addEventListener('change', renderLembagaSelection);
            });

            document.addEventListener('click', function (e) {
                if (ddWrap && !ddWrap.contains(e.target)) {
                    setDropdownOpen(false);
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    setDropdownOpen(false);
                }
            });

            renderLembagaSelection();
        });
    </script>
</body>
</html>
