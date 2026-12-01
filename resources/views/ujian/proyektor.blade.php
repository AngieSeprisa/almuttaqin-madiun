<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyektor Ujian: {{ $ujian->nama_ujian }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/katex/katex.min.css') }}">
    <style>
        :root {
            --proy-scale: 1;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            user-select: none;
        }

        /* HEADER */
        .proyektor-header {
            background: #1e293b;
            border-bottom: 2px solid #334155;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .header-info-title {
            font-size: 17px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.01em;
        }
        .header-info-meta {
            font-size: 13px;
            color: #94a3b8;
            margin-top: 2px;
        }

        /* TIMER BOX */
        .timer-badge {
            background: #0052FF;
            color: #ffffff;
            border-radius: 12px;
            padding: 6px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 14px rgba(0, 82, 255, 0.4);
            transition: background 0.3s ease;
        }
        .timer-badge.warning {
            background: #d97706 !important;
            box-shadow: 0 4px 14px rgba(217, 119, 6, 0.4) !important;
        }
        .timer-badge.danger {
            background: #dc2626 !important;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.5) !important;
            animation: pulse-danger 0.8s infinite alternate;
        }
        @keyframes pulse-danger {
            from { transform: scale(1); }
            to { transform: scale(1.05); }
        }
        .timer-digits {
            font-family: "Courier New", Courier, monospace;
            font-size: 26px;
            font-weight: 900;
            letter-spacing: 0.05em;
        }

        /* MAIN QUESTION STAGE — MEMENUHI LAYAR PROYEKTOR PENUH */
        .stage-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 12px 18px;
        }
        .question-card {
            flex: 1;
            width: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #1e293b;
            border: 2px solid #334155;
            border-radius: 16px;
            padding: clamp(20px, 3vh, 40px) clamp(26px, 3.6vw, 56px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .q-number-pill {
            display: inline-block;
            align-self: flex-start;
            background: rgba(0, 82, 255, 0.18);
            border: 1px solid #0052FF;
            color: #60a5fa;
            font-size: calc(clamp(14px, 1.15vw, 18px) * var(--proy-scale));
            font-weight: 800;
            padding: 6px 18px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: clamp(14px, 2vh, 22px);
        }
        .q-number-pill.is-essay {
            background: rgba(168, 85, 247, 0.20);
            border-color: #a855f7;
            color: #d8b4fe;
        }
        .essay-prompt-box {
            background: rgba(15, 23, 42, 0.72);
            border: 2px dashed #475569;
            border-radius: 14px;
            padding: 22px 26px;
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: calc(clamp(18px, 1.45vw, 24px) * var(--proy-scale));
            color: #cbd5e1;
        }
        .drawer-section-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            margin: 16px 0 8px;
        }
        .num-btn.is-essay-btn {
            border-color: #7e22ce;
            color: #e9d5ff;
        }
        .num-btn.is-essay-btn.active,
        .num-btn.is-essay-btn:hover {
            background: #9333ea;
            border-color: #9333ea;
            color: #ffffff;
        }
        .q-text {
            font-size: calc(clamp(24px, 2.25vw, 36px) * var(--proy-scale));
            line-height: 1.48;
            color: #ffffff;
            font-weight: 600;
            margin-bottom: clamp(18px, 2.6vh, 30px);
            word-break: break-word;
        }
        .q-text .katex {
            font-size: 1.08em;
            color: #ffffff;
        }
        .q-text .soal-text-block {
            margin-bottom: 10px;
        }
        .q-text .soal-text-block:last-child {
            margin-bottom: 0;
        }
        .q-text .soal-table-wrap {
            width: 100%;
            overflow-x: auto;
            margin: 14px 0;
        }
        .q-text .soal-table {
            border-collapse: collapse;
            min-width: 340px;
            max-width: 100%;
            background: #0f172a;
            border: 2px solid #475569;
            border-radius: 12px;
            overflow: hidden;
            font-size: 21px;
            font-weight: 600;
        }
        .q-text .soal-table th,
        .q-text .soal-table td {
            border: 2px solid #475569;
            padding: 12px 18px;
            text-align: center;
            vertical-align: middle;
            color: #f8fafc;
        }
        .q-text .soal-table th {
            background: #1e293b;
            color: #93c5fd;
            font-weight: 800;
        }
        .q-text .soal-table td.soal-table-media-cell {
            background: #ffffff;
            color: #0f172a;
            padding: 14px 16px;
        }
        .q-text .soal-inline-img-group {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .q-text .soal-inline-img {
            height: 78px;
            width: auto;
            max-width: 180px;
            object-fit: contain;
            vertical-align: middle;
            cursor: zoom-in;
            border-radius: 6px;
            background: #ffffff;
        }

        /* GAMBAR PERTANYAAN (Latar putih bersih agar grafik / diagram garis hitam tajam di layar proyektor) */
        .q-media-gallery {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 24px;
        }
        .q-media-card {
            background: #ffffff;
            border: 2px solid #cbd5e1;
            border-radius: 14px;
            padding: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 100%;
            cursor: zoom-in;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }
        .q-media-card img {
            max-width: 100%;
            max-height: 320px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        /* OPTIONS GRID */
        .options-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: clamp(12px, 1.6vh, 18px);
        }
        .options-grid.two-cols {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        @media (max-width: 900px) {
            .options-grid.two-cols {
                grid-template-columns: 1fr;
            }
        }
        .opt-box {
            background: #0f172a;
            border: 2px solid #334155;
            border-radius: 14px;
            padding: clamp(13px, 1.7vh, 22px) clamp(18px, 2vw, 28px);
            display: flex;
            align-items: center;
            gap: 18px;
            font-size: calc(clamp(20px, 1.75vw, 30px) * var(--proy-scale));
            line-height: 1.42;
            color: #e2e8f0;
            transition: all 0.2s ease;
            min-width: 0;
        }
        .opt-content {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
            flex: 1;
            word-break: break-word;
        }
        .opt-content .katex {
            font-size: 1.06em;
            color: #f8fafc;
        }
        .opt-img-wrap {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: fit-content;
            max-width: 100%;
            cursor: zoom-in;
        }
        .opt-img-wrap img {
            max-width: 100%;
            max-height: 160px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }
        .opt-letter {
            width: clamp(44px, 3.3vw, 56px);
            height: clamp(44px, 3.3vw, 56px);
            border-radius: 12px;
            background: #334155;
            color: #ffffff;
            font-weight: 800;
            font-size: calc(clamp(20px, 1.6vw, 28px) * var(--proy-scale));
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* LIGHTBOX ZOOM GAMBAR */
        .img-lightbox {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.88);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 28px;
            cursor: zoom-out;
        }
        .img-lightbox-inner {
            background: #ffffff;
            border-radius: 16px;
            padding: 18px;
            max-width: 92vw;
            max-height: 88vh;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
        }
        .img-lightbox-inner img {
            max-width: 86vw;
            max-height: 82vh;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        /* BOTTOM PRESENTER TOOLBAR */
        .bottom-toolbar {
            background: #1e293b;
            border-top: 2px solid #334155;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .btn-ctrl {
            background: #334155;
            color: #ffffff;
            border: 1px solid #475569;
            padding: 10px 18px;
            font-size: 14px;
            font-weight: 700;
            border-radius: 10px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        .btn-ctrl:hover {
            background: #475569;
            transform: translateY(-1px);
        }
        .btn-ctrl.primary {
            background: #0052FF;
            border-color: #0052FF;
        }
        .btn-ctrl.primary:hover {
            background: #0043d4;
        }

        /* DRAWER NOMOR SOAL */
        .drawer-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }
        .drawer-card {
            background: #1e293b;
            border: 2px solid #334155;
            border-radius: 18px;
            padding: 26px;
            max-width: 640px;
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .number-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(54px, 1fr));
            gap: 10px;
            margin-top: 16px;
        }
        .num-btn {
            background: #0f172a;
            border: 1px solid #475569;
            color: #f8fafc;
            border-radius: 10px;
            height: 48px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s;
        }
        .num-btn:hover, .num-btn.active {
            background: #0052FF;
            border-color: #0052FF;
            color: #ffffff;
            transform: scale(1.05);
        }
    </style>
</head>
<body>

    <!-- TOP HEADER -->
    <header class="proyektor-header">
        <div>
            <div class="header-info-title">{{ $ujian->nama_ujian }}</div>
            <div class="header-info-meta">
                Mata Pelajaran: <strong>{{ $ujian->mapel?->mata_pelajaran ?? '-' }}</strong> &bull; Kelas: <strong>{{ $ujian->kelas?->nama_kelas ?? '-' }}</strong> &bull; Guru: <strong>{{ $ujian->guru?->name ?? '-' }}</strong> &bull; {{ $activeSlot }}
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:14px;">
            <div class="timer-badge" id="timerBadge">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span class="timer-digits" id="timerDisplay">01:30</span>
            </div>
        </div>
    </header>

    <!-- STAGE SOAL PER NOMOR -->
    <main class="stage-container">
        <div class="question-card" id="questionCard">
            <div class="q-number-pill" id="questionNumberPill">
                SOAL NOMOR 1 DARI {{ count($soals) }}
            </div>

            <div class="q-text" id="questionText" dir="auto">
                Memuat pertanyaan...
            </div>

            <div class="q-media-gallery" id="questionMedia" style="display:none;"></div>

            <div class="options-grid" id="optionsGrid">
                <!-- Populated via JavaScript -->
            </div>
        </div>
    </main>

    <!-- LIGHTBOX ZOOM GAMBAR -->
    <div class="img-lightbox" id="imgLightbox" onclick="closeImageZoom()">
        <div class="img-lightbox-inner">
            <img id="imgLightboxSrc" src="" alt="Perbesaran Gambar Soal">
        </div>
    </div>

    <!-- BOTTOM CONTROL TOOLBAR -->
    <footer class="bottom-toolbar">
        <div style="display:flex; align-items:center; gap:10px;">
            <button type="button" class="btn-ctrl" onclick="toggleNumberDrawer()">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                <span>Daftar Nomor</span>
            </button>

            <button type="button" class="btn-ctrl" onclick="addSeconds(30)">
                +30 Detik
            </button>

            <div style="display:inline-flex; align-items:center; gap:4px;">
                <button type="button" class="btn-ctrl" onclick="adjustTextScale(-0.1)" title="Kecilkan ukuran teks soal" style="padding:10px 12px;">A&minus;</button>
                <button type="button" class="btn-ctrl" onclick="adjustTextScale(0.1)" title="Besarkan ukuran teks soal" style="padding:10px 12px;">A+</button>
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:10px;">
            <button type="button" class="btn-ctrl" onclick="prevQuestion()" id="btnPrev">
                &larr; Soal Sebelumnya
            </button>

            <button type="button" class="btn-ctrl primary" onclick="togglePauseTimer()" id="btnPause">
                <span id="pauseIcon">⏸</span> <span id="pauseText">Jeda Timer</span>
            </button>

            <button type="button" class="btn-ctrl" onclick="nextQuestion()" id="btnNext">
                Soal Berikutnya &rarr;
            </button>
        </div>

        <div style="display:flex; align-items:center; gap:10px;">
            <button type="button" class="btn-ctrl" onclick="toggleFullScreen()">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"></path>
                </svg>
                <span>Layar Penuh</span>
            </button>

            <a href="{{ route('ujian.sesi') }}" class="btn-ctrl" style="text-decoration:none; background:#7f1d1d; border-color:#991b1b;">
                Keluar
            </a>
        </div>
    </footer>

    <!-- DRAWER NOMOR SOAL -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawerOutside(event)">
        <div class="drawer-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="font-size:18px; font-weight:800; color:#ffffff;">Pilih Nomor Soal</h3>
                <button type="button" onclick="toggleNumberDrawer()" style="background:none; border:none; color:#94a3b8; font-size:24px; cursor:pointer;">&times;</button>
            </div>
            <div class="number-grid" id="numberGrid">
                <!-- Numbers generated by JS -->
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/katex/katex.min.js') }}"></script>
    <script src="{{ asset('vendor/katex/auto-render.min.js') }}"></script>
    <script>
        const soalsData = @json($soals);
        const totalSoals = soalsData.length;
        const totalPg = soalsData.filter(s => (s.tipe_soal || 'pg') !== 'essay').length;
        const totalEssay = soalsData.filter(s => (s.tipe_soal || 'pg') === 'essay').length;
        let currentIndex = 0;
        let timeLeft = 0;
        let isPaused = false;
        let timerInterval = null;

        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatRichText(text) {
            return escapeHtml(text).replace(/\r?\n/g, '<br>');
        }

        function renderMathInContainer(el) {
            if (!el || typeof window.renderMathInElement !== 'function') return;
            try {
                window.renderMathInElement(el, {
                    delimiters: [
                        { left: '$$', right: '$$', display: true },
                        { left: '\\[', right: '\\]', display: true },
                        { left: '$', right: '$', display: false },
                        { left: '\\(', right: '\\)', display: false },
                    ],
                    throwOnError: false,
                    strict: false,
                });
            } catch (e) {}
        }

        function openImageZoom(url) {
            const box = document.getElementById('imgLightbox');
            const img = document.getElementById('imgLightboxSrc');
            if (!box || !img) return;
            img.src = url;
            box.style.display = 'flex';
        }

        function closeImageZoom() {
            const box = document.getElementById('imgLightbox');
            if (box) box.style.display = 'none';
        }

        // Inisialisasi Audio Web API untuk nada bel halus
        let audioCtx = null;
        function playChime(freq = 660, type = 'sine') {
            try {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                if (audioCtx.state === 'suspended') audioCtx.resume();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
                gain.gain.setValueAtTime(0.12, audioCtx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.6);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                osc.stop(audioCtx.currentTime + 0.6);
            } catch(e) {}
        }

        function renderQuestion(index) {
            if (index < 0 || index >= totalSoals) return;
            currentIndex = index;

            const q = soalsData[currentIndex];
            const pill = document.getElementById('questionNumberPill');
            const qText = document.getElementById('questionText');
            const qMedia = document.getElementById('questionMedia');
            const optGrid = document.getElementById('optionsGrid');
            const card = document.getElementById('questionCard');
            const isEssay = (q.tipe_soal || 'pg') === 'essay';

            pill.classList.toggle('is-essay', isEssay);
            if (isEssay) {
                pill.textContent = `SOAL ESSAY NOMOR ${q.nomor_soal} DARI ${totalEssay}`;
            } else if (totalEssay > 0) {
                pill.textContent = `SOAL PG NOMOR ${q.nomor_soal} DARI ${totalPg}`;
            } else {
                pill.textContent = `SOAL NOMOR ${q.nomor_soal} DARI ${totalSoals}`;
            }

            const pertanyaanStr = (q.pertanyaan || '').trim();
            if (pertanyaanStr !== '') {
                qText.style.display = 'block';
                qText.innerHTML = q.pertanyaan_html || formatRichText(pertanyaanStr);
            } else {
                qText.style.display = 'none';
                qText.innerHTML = '';
            }

            // Render gambar pertanyaan (bila ada 1 atau lebih gambar)
            const qImgUrls = Array.isArray(q.gambar_urls) ? q.gambar_urls.filter(Boolean) : [];
            if (qImgUrls.length > 0) {
                qMedia.style.display = 'flex';
                qMedia.innerHTML = qImgUrls.map(url => `
                    <div class="q-media-card" onclick="openImageZoom('${escapeHtml(url)}')" title="Klik untuk memperbesar gambar">
                        <img src="${escapeHtml(url)}" alt="Gambar Soal ${q.nomor_soal}">
                    </div>
                `).join('');
            } else {
                qMedia.style.display = 'none';
                qMedia.innerHTML = '';
            }

            if (isEssay) {
                optGrid.classList.remove('two-cols');
                optGrid.innerHTML = `
                    <div class="essay-prompt-box">
                        <div style="width:44px; height:44px; border-radius:12px; background:rgba(168,85,247,0.22); color:#d8b4fe; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                            </svg>
                        </div>
                        <div>
                            <div style="font-weight:700; color:#f8fafc; margin-bottom:2px;">Soal Uraian / Essay</div>
                            <div style="font-size:16px; color:#94a3b8;">Tuliskan jawaban Anda secara jelas dan rapi pada kolom Jawaban Essay nomor <strong>${q.nomor_soal}</strong> di Lembar Jawab.</div>
                        </div>
                    </div>
                `;
            } else {
                // Render opsi A-E (mendukung teks, rumus KaTeX, dan gambar opsi)
                const opsiImgMap = q.opsi_gambar_urls || {};
                const opsiList = [];
                ['A', 'B', 'C', 'D', 'E'].forEach(letter => {
                    const textVal = (q['opsi_' + letter.toLowerCase()] || '').trim();
                    const imgVal = opsiImgMap[letter] || null;
                    if (textVal !== '' || imgVal) {
                        opsiList.push({ letter, text: textVal, img: imgVal });
                    }
                });

                const hasOptionImages = opsiList.some(o => !!o.img);
                const allShortOptions = opsiList.length >= 2 && opsiList.every(o => o.text.length <= 48 && !o.text.includes('\n'));
                optGrid.classList.toggle('two-cols', hasOptionImages || (allShortOptions && qImgUrls.length > 0));

                let html = '';
                opsiList.forEach(item => {
                    const textHtml = item.text !== '' ? `<div dir="auto">${formatRichText(item.text)}</div>` : '';
                    const imgHtml = item.img
                        ? `<div class="opt-img-wrap" onclick="openImageZoom('${escapeHtml(item.img)}')" title="Klik untuk memperbesar gambar"><img src="${escapeHtml(item.img)}" alt="Gambar Opsi ${item.letter}"></div>`
                        : '';
                    html += `
                        <div class="opt-box">
                            <div class="opt-letter">${item.letter}</div>
                            <div class="opt-content">${textHtml}${imgHtml}</div>
                        </div>
                    `;
                });
                optGrid.innerHTML = html;
            }

            // Render seluruh rumus matematika (KaTeX) pada pertanyaan & pilihan jawaban
            renderMathInContainer(card);

            // Tombol disable check
            document.getElementById('btnPrev').disabled = (currentIndex === 0);
            document.getElementById('btnNext').disabled = (currentIndex === totalSoals - 1);

            // Set Timer
            timeLeft = q.timer_detik || (isEssay ? {{ $ujian->timer_essay_default ?? 180 }} : {{ $ujian->timer_default ?? 90 }});
            updateTimerDisplay();
            startTimer();
            updateDrawerActiveNumber();
        }

        function updateTimerDisplay() {
            const display = document.getElementById('timerDisplay');
            const badge = document.getElementById('timerBadge');

            const m = Math.floor(timeLeft / 60);
            const s = timeLeft % 60;
            display.textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;

            badge.classList.remove('warning', 'danger');
            if (timeLeft <= 10) {
                badge.classList.add('danger');
            } else if (timeLeft <= 25) {
                badge.classList.add('warning');
            }
        }

        function startTimer() {
            clearInterval(timerInterval);
            isPaused = false;
            document.getElementById('pauseIcon').textContent = '⏸';
            document.getElementById('pauseText').textContent = 'Jeda Timer';

            timerInterval = setInterval(() => {
                if (isPaused) return;

                if (timeLeft > 0) {
                    timeLeft--;
                    updateTimerDisplay();

                    if (timeLeft === 10) {
                        playChime(520); // Bunyi peringatan 10 detik terakhir
                    }
                } else {
                    // Waktu habis: bel & lanjut ke soal berikutnya
                    playChime(880, 'triangle');
                    clearInterval(timerInterval);
                    if (currentIndex < totalSoals - 1) {
                        nextQuestion();
                    } else {
                        alert('Seluruh soal telah selesai ditampilkan!');
                    }
                }
            }, 1000);
        }

        function togglePauseTimer() {
            isPaused = !isPaused;
            if (isPaused) {
                document.getElementById('pauseIcon').textContent = '▶';
                document.getElementById('pauseText').textContent = 'Lanjutkan';
            } else {
                document.getElementById('pauseIcon').textContent = '⏸';
                document.getElementById('pauseText').textContent = 'Jeda Timer';
            }
        }

        function addSeconds(sec) {
            timeLeft += sec;
            updateTimerDisplay();
        }

        function nextQuestion() {
            if (currentIndex < totalSoals - 1) {
                renderQuestion(currentIndex + 1);
            }
        }

        function prevQuestion() {
            if (currentIndex > 0) {
                renderQuestion(currentIndex - 1);
            }
        }

        function toggleNumberDrawer() {
            const drawer = document.getElementById('drawerOverlay');
            drawer.style.display = drawer.style.display === 'flex' ? 'none' : 'flex';
        }

        function closeDrawerOutside(e) {
            if (e.target.id === 'drawerOverlay') {
                toggleNumberDrawer();
            }
        }

        function jumpToQuestion(idx) {
            toggleNumberDrawer();
            renderQuestion(idx);
        }

        function initNumberGrid() {
            const grid = document.getElementById('numberGrid');
            if (totalPg > 0 && totalEssay > 0) {
                grid.style.display = 'block';
                let pgBtns = '';
                let essayBtns = '';
                soalsData.forEach((s, i) => {
                    if ((s.tipe_soal || 'pg') === 'essay') {
                        essayBtns += `<button type="button" class="num-btn is-essay-btn" id="numBtn-${i}" onclick="jumpToQuestion(${i})">E${s.nomor_soal}</button>`;
                    } else {
                        pgBtns += `<button type="button" class="num-btn" id="numBtn-${i}" onclick="jumpToQuestion(${i})">${s.nomor_soal}</button>`;
                    }
                });
                grid.innerHTML = `
                    <div class="drawer-section-title">Pilihan Ganda (${totalPg} Soal)</div>
                    <div class="number-grid" style="margin-top:6px;">${pgBtns}</div>
                    <div class="drawer-section-title">Essay / Uraian (${totalEssay} Soal)</div>
                    <div class="number-grid" style="margin-top:6px;">${essayBtns}</div>
                `;
                return;
            }

            let html = '';
            soalsData.forEach((s, i) => {
                const isEssay = (s.tipe_soal || 'pg') === 'essay';
                html += `<button type="button" class="num-btn ${isEssay ? 'is-essay-btn' : ''}" id="numBtn-${i}" onclick="jumpToQuestion(${i})">${isEssay ? 'E' + s.nomor_soal : s.nomor_soal}</button>`;
            });
            grid.innerHTML = html;
        }

        function updateDrawerActiveNumber() {
            for (let i = 0; i < totalSoals; i++) {
                const btn = document.getElementById(`numBtn-${i}`);
                if (btn) {
                    btn.classList.toggle('active', i === currentIndex);
                }
            }
        }

        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                document.exitFullscreen().catch(() => {});
            }
        }

        let currentTextScale = 1;
        function applyTextScale(val) {
            currentTextScale = Math.max(0.75, Math.min(1.45, Math.round(val * 100) / 100));
            document.documentElement.style.setProperty('--proy-scale', String(currentTextScale));
            try { localStorage.setItem('proyektor_text_scale', String(currentTextScale)); } catch (e) {}
        }
        function adjustTextScale(delta) {
            applyTextScale(currentTextScale + delta);
        }

        // Keyboard Shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Escape') {
                closeImageZoom();
            } else if (e.code === 'ArrowRight') {
                nextQuestion();
            } else if (e.code === 'ArrowLeft') {
                prevQuestion();
            } else if (e.code === 'Space') {
                e.preventDefault();
                togglePauseTimer();
            } else if (e.code === 'KeyF') {
                toggleFullScreen();
            }
        });

        // Initialize on load
        window.addEventListener('DOMContentLoaded', () => {
            try {
                const savedScale = parseFloat(localStorage.getItem('proyektor_text_scale'));
                if (!isNaN(savedScale) && savedScale >= 0.75 && savedScale <= 1.45) {
                    applyTextScale(savedScale);
                }
            } catch (e) {}
            initNumberGrid();
            renderQuestion(0);
        });
    </script>
</body>
</html>
