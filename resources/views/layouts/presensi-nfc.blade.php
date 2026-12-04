@extends('layouts.app')

@section('page_header')
<!-- Custom Filament NFC Page Header -->
@endsection

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Preflight dimatikan agar tidak mengubah layout utama app.blade.php) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            corePlugins: {
                preflight: false,
            },
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        electric: {
                            DEFAULT: '#0052FF',
                            50: '#EFF4FF',
                            100: '#DBE6FE',
                            500: '#0052FF',
                            600: '#0043D4',
                            700: '#0038B3',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        /* Scoped zero-specificity reset agar utilitas Tailwind tampil 100% presisi tanpa mengganggu sidebar/dock utama */
        :where(.nfc-tw-scope, .nfc-tw-scope *, .nfc-tw-scope ::before, .nfc-tw-scope ::after) {
            box-sizing: border-box;
            border-width: 0;
            border-style: solid;
            border-color: #E5E7EB;
        }
        :where(.nfc-tw-scope button, .nfc-tw-scope input, .nfc-tw-scope select, .nfc-tw-scope textarea) {
            font-family: inherit;
            color: inherit;
            margin: 0;
        }
        :where(.nfc-tw-scope button) {
            background-color: transparent;
            background-image: none;
            cursor: pointer;
        }
        :where(.nfc-tw-scope a) {
            color: inherit;
            text-decoration: none;
        }
        :where(.nfc-tw-scope table) {
            border-collapse: collapse;
        }
        :where(.nfc-tw-scope h1, .nfc-tw-scope h2, .nfc-tw-scope h3, .nfc-tw-scope p) {
            margin: 0;
        }

        .nfc-tw-scope .custom-scroll::-webkit-scrollbar { height: 6px; width: 6px; }
        .nfc-tw-scope .custom-scroll::-webkit-scrollbar-track { background: transparent; }
        .nfc-tw-scope .custom-scroll::-webkit-scrollbar-thumb { background: #D1D5DB; border-radius: 9999px; }
        .nfc-tw-scope .custom-scroll::-webkit-scrollbar-thumb:hover { background: #9CA3AF; }

        /* Adaptasi Dark Mode untuk komponen Tailwind di halaman Presensi RFID */
        html.dark-mode .nfc-tw-scope .bg-white {
            background-color: var(--card-bg) !important;
        }
        html.dark-mode .nfc-tw-scope .bg-\[\#FAFAFA\],
        html.dark-mode .nfc-tw-scope .bg-\[\#F8FAFC\],
        html.dark-mode .nfc-tw-scope .bg-gray-50,
        html.dark-mode .nfc-tw-scope .bg-gray-100 {
            background-color: var(--table-th-bg) !important;
        }
        html.dark-mode .nfc-tw-scope .border-gray-200,
        html.dark-mode .nfc-tw-scope .border-gray-100,
        html.dark-mode .nfc-tw-scope .border-gray-300,
        html.dark-mode .nfc-tw-scope .divide-gray-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: var(--border-light) !important;
        }
        html.dark-mode .nfc-tw-scope .text-gray-950,
        html.dark-mode .nfc-tw-scope .text-gray-900,
        html.dark-mode .nfc-tw-scope .text-gray-800 {
            color: var(--text-primary) !important;
        }
        html.dark-mode .nfc-tw-scope .text-gray-700,
        html.dark-mode .nfc-tw-scope .text-gray-600 {
            color: var(--text-secondary) !important;
        }
        html.dark-mode .nfc-tw-scope .text-gray-500 {
            color: var(--text-muted) !important;
        }
        html.dark-mode .nfc-tw-scope input:not([type="checkbox"]):not([type="radio"]),
        html.dark-mode .nfc-tw-scope select {
            background-color: var(--bg-page) !important;
            color: var(--text-primary) !important;
            border-color: var(--border-light) !important;
        }
        html.dark-mode .nfc-tw-scope .hover\:bg-gray-50\/80:hover,
        html.dark-mode .nfc-tw-scope .hover\:bg-gray-50:hover {
            background-color: var(--table-hover-bg) !important;
        }
    </style>
@endpush
