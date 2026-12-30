<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} &middot; {{ $brand }}</title>
    <style>
        :root {
            --bg: #05070f;
            --text: #eef1ff;
            --muted: #9ba7c4;
            --line: rgba(148, 163, 184, 0.2);
            --line-strong: rgba(148, 163, 184, 0.34);
            --cyan: #22d3ee;
            --violet: #8b5cf6;
            --indigo: #6366f1;
            --rose: #ff9fb2;
        }

        * { box-sizing: border-box; }
        html, body { min-height: 100%; }
        body {
            margin: 0;
            font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
            color: var(--text);
            background:
                radial-gradient(1100px 700px at 12% -10%, rgba(99, 102, 241, 0.18), transparent 60%),
                radial-gradient(950px 650px at 92% 8%, rgba(34, 211, 238, 0.12), transparent 58%),
                radial-gradient(900px 700px at 50% 115%, rgba(139, 92, 246, 0.16), transparent 62%),
                var(--bg);
            overflow-x: hidden;
        }
        [hidden] { display: none !important; }

        #alfaMtGalaxy {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        .alfa-mt-wrap {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 18px;
            padding: 32px 16px 110px;
        }

        .alfa-mt-brand {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: rgba(226, 232, 255, 0.72);
        }
        .alfa-mt-brand::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--cyan), var(--violet));
            box-shadow: 0 0 14px rgba(34, 211, 238, 0.8);
        }

        .alfa-mt-card {
            position: relative;
            width: min(100%, 580px);
            padding: 34px 32px 26px;
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, 0.13);
            background:
                radial-gradient(120% 130% at 100% 0%, rgba(34, 211, 238, 0.12), transparent 55%),
                radial-gradient(120% 120% at 0% 100%, rgba(139, 92, 246, 0.14), transparent 55%),
                linear-gradient(155deg, rgba(255, 255, 255, 0.085), rgba(255, 255, 255, 0.03));
            -webkit-backdrop-filter: blur(20px) saturate(145%);
            backdrop-filter: blur(20px) saturate(145%);
            box-shadow: 0 28px 80px rgba(0, 0, 0, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.16);
            text-align: center;
        }

        .alfa-mt-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 13px;
            border-radius: 999px;
            border: 1px solid rgba(34, 211, 238, 0.35);
            background: rgba(34, 211, 238, 0.1);
            color: #a5f3fc;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }
        .alfa-mt-badge i {
            position: relative;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #22d3ee;
            box-shadow: 0 0 10px rgba(34, 211, 238, 0.9);
        }
        .alfa-mt-badge i::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 1.5px solid rgba(34, 211, 238, 0.8);
            animation: alfaMtPing 1.8s ease-out infinite;
        }

        .alfa-mt-card h1 {
            margin: 16px 0 0;
            font-size: clamp(28px, 6vw, 42px);
            font-weight: 850;
            line-height: 1.08;
            letter-spacing: -0.035em;
            background: linear-gradient(120deg, #ffffff 10%, #bae6fd 48%, #c4b5fd 90%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            overflow-wrap: anywhere;
        }

        .alfa-mt-msg {
            margin: 14px auto 0;
            max-width: 460px;
            font-size: 14px;
            line-height: 1.65;
            color: var(--muted);
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .alfa-mt-progress {
            margin-top: 24px;
            padding: 14px 16px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.09);
            background: rgba(5, 8, 18, 0.42);
        }
        .alfa-mt-progress-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 9px;
            font-size: 11.5px;
            color: var(--muted);
        }
        .alfa-mt-progress-head b {
            color: #e0f2fe;
            font-size: 13px;
            font-variant-numeric: tabular-nums;
        }
        .alfa-mt-bar {
            position: relative;
            height: 8px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.16);
            overflow: hidden;
        }
        .alfa-mt-bar > span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--cyan), var(--indigo) 55%, var(--violet));
            box-shadow: 0 0 18px rgba(34, 211, 238, 0.45);
            position: relative;
            overflow: hidden;
            transition: width 0.4s ease;
        }
        .alfa-mt-bar > span::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(105deg, transparent 25%, rgba(255, 255, 255, 0.55) 50%, transparent 75%);
            animation: alfaMtSweep 2.6s ease-in-out infinite;
        }

        .alfa-mt-eta {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 15px;
            padding: 7px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.045);
            font-size: 11.5px;
            color: var(--muted);
        }
        .alfa-mt-eta b { color: #fde68a; font-weight: 700; }
        .alfa-mt-eta svg { width: 14px; height: 14px; flex: none; color: #fde68a; }

        .alfa-mt-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 11px;
            color: rgba(155, 167, 196, 0.75);
            text-align: left;
        }
        .alfa-mt-admin-btn {
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.05);
            color: rgba(238, 241, 255, 0.82);
            border-radius: 999px;
            padding: 6px 13px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
            -webkit-tap-highlight-color: transparent;
        }
        .alfa-mt-admin-btn:hover {
            background: rgba(34, 211, 238, 0.12);
            border-color: rgba(34, 211, 238, 0.4);
            color: #e0f2fe;
        }

        /* Music player */
        .alfa-mt-music {
            position: fixed;
            left: 50%;
            bottom: 18px;
            transform: translateX(-50%);
            z-index: 60;
            display: flex;
            align-items: center;
            gap: 12px;
            max-width: calc(100vw - 32px);
            padding: 8px 18px 8px 8px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(12, 14, 28, 0.74);
            -webkit-backdrop-filter: blur(16px) saturate(140%);
            backdrop-filter: blur(16px) saturate(140%);
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.45);
            color: #eef1ff;
        }
        .alfa-mt-music.is-playing { box-shadow: 0 14px 40px rgba(34, 211, 238, 0.35); }
        .alfa-mt-media {
            position: fixed;
            right: 0;
            bottom: 0;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
            z-index: -1;
        }
        .alfa-mt-disc {
            position: relative;
            flex: 0 0 54px;
            width: 54px;
            height: 54px;
            border: 0;
            padding: 0;
            background: transparent;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }
        .alfa-mt-vinyl {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            overflow: hidden;
            background:
                repeating-radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.055) 0 1px, rgba(0, 0, 0, 0) 1px 5px),
                conic-gradient(from 200deg, #0b0e1f, #1d2440, #2b3560, #10131f, #232c50);
            box-shadow: inset 0 0 14px rgba(0, 0, 0, 0.85), 0 6px 16px rgba(0, 0, 0, 0.5);
            animation: alfaMtSpin 7s linear infinite;
            animation-play-state: paused;
        }
        .alfa-mt-music.is-playing .alfa-mt-vinyl { animation-play-state: running; }
        .alfa-mt-art {
            position: absolute;
            inset: 9px;
            width: calc(100% - 18px);
            height: calc(100% - 18px);
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.28);
        }
        .alfa-mt-center {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #eef1ff;
            transform: translate(-50%, -50%);
            box-shadow: 0 0 6px rgba(255, 255, 255, 0.8);
        }
        .alfa-mt-side { display: grid; gap: 3px; min-width: 0; }
        .alfa-mt-title {
            font-size: 12px;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 160px;
        }
        .alfa-mt-line { display: flex; align-items: center; gap: 8px; }
        .alfa-mt-eq { display: flex; align-items: flex-end; gap: 3px; height: 14px; }
        .alfa-mt-eq i {
            width: 3px;
            height: 4px;
            border-radius: 2px;
            background: linear-gradient(180deg, #22d3ee, #6366f1);
            animation: alfaMtEq 1s ease-in-out infinite;
            animation-play-state: paused;
        }
        .alfa-mt-music.is-playing .alfa-mt-eq i { animation-play-state: running; }
        .alfa-mt-eq i:nth-child(2) { animation-delay: 0.16s; }
        .alfa-mt-eq i:nth-child(3) { animation-delay: 0.32s; }
        .alfa-mt-eq i:nth-child(4) { animation-delay: 0.08s; }

        /* Admin login modal */
        .alfa-mt-modal {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(3, 5, 12, 0.68);
            -webkit-backdrop-filter: blur(8px);
            backdrop-filter: blur(8px);
            animation: alfaMtFade 0.18s ease-out;
        }
        .alfa-mt-modal-card {
            position: relative;
            width: min(100%, 380px);
            padding: 26px 24px 22px;
            border-radius: 22px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background:
                radial-gradient(120% 120% at 100% 0%, rgba(34, 211, 238, 0.13), transparent 55%),
                linear-gradient(155deg, rgba(255, 255, 255, 0.09), rgba(255, 255, 255, 0.035)),
                #0c1020;
            box-shadow: 0 28px 80px rgba(0, 0, 0, 0.6), inset 0 1px 0 rgba(255, 255, 255, 0.14);
        }
        .alfa-mt-modal-card h2 {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .alfa-mt-modal-card > p {
            margin: 6px 0 16px;
            font-size: 12px;
            line-height: 1.5;
            color: var(--muted);
        }
        .alfa-mt-modal-close {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 32px;
            height: 32px;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            color: #e2e8f0;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
        }
        .alfa-mt-modal-close:hover { background: rgba(255, 255, 255, 0.14); }
        .alfa-mt-error {
            margin-bottom: 14px;
            padding: 9px 12px;
            border-radius: 12px;
            border: 1px solid rgba(248, 113, 113, 0.35);
            background: rgba(248, 113, 113, 0.12);
            color: #fecaca;
            font-size: 12px;
            line-height: 1.45;
        }
        .alfa-mt-form { display: grid; gap: 12px; }
        .alfa-mt-form label {
            display: grid;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            color: #b6c2de;
            text-align: left;
        }
        .alfa-mt-form input {
            width: 100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.26);
            background: rgba(5, 8, 18, 0.55);
            color: #eef1ff;
            font-size: 13px;
            outline: none;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .alfa-mt-form input:focus {
            border-color: rgba(34, 211, 238, 0.65);
            box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.14);
        }
        .alfa-mt-form button {
            margin-top: 4px;
            padding: 11px 16px;
            border: 0;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 750;
            color: #fff;
            cursor: pointer;
            background: linear-gradient(100deg, #8b5cf6, #6366f1 55%, #22d3ee);
            box-shadow: 0 10px 26px rgba(99, 102, 241, 0.35);
        }
        .alfa-mt-form button:active { transform: translateY(1px); }

        @keyframes alfaMtSpin { to { transform: rotate(360deg); } }
        @keyframes alfaMtEq { 0%, 100% { height: 4px; } 50% { height: 14px; } }
        @keyframes alfaMtPulse { 0% { transform: scale(0.92); opacity: 0.9; } 70%, 100% { transform: scale(1.1); opacity: 0; } }
        @keyframes alfaMtPing { 0% { transform: scale(1); opacity: 0.8; } 80%, 100% { transform: scale(2.6); opacity: 0; } }
        @keyframes alfaMtSweep { from { transform: translateX(-105%); } 70%, to { transform: translateX(105%); } }
        @keyframes alfaMtFade { from { opacity: 0; } to { opacity: 1; } }

        @media (prefers-reduced-motion: reduce) {
            .alfa-mt-vinyl,
            .alfa-mt-eq i,
            .alfa-mt-badge i::after,
            .alfa-mt-bar > span::after,
            .alfa-mt-modal {
                animation: none !important;
            }
        }

        @media (max-width: 560px) {
            .alfa-mt-wrap { padding: 24px 14px 104px; gap: 14px; }
            .alfa-mt-card { padding: 26px 20px 20px; border-radius: 24px; }
            .alfa-mt-msg { font-size: 13px; }
            .alfa-mt-foot { font-size: 10.5px; }
            .alfa-mt-music { bottom: 12px; padding: 7px 15px 7px 7px; }
            .alfa-mt-title { max-width: 120px; }
        }
    </style>
</head>
<body>
    <canvas id="alfaMtGalaxy" aria-hidden="true"></canvas>

    <div class="alfa-mt-wrap">
        <div class="alfa-mt-brand">{{ $brand }}</div>

        <main class="alfa-mt-card">
            @if($badge !== '')
                <span class="alfa-mt-badge"><i aria-hidden="true"></i>{{ $badge }}</span>
            @endif

            <h1>{{ $title }}</h1>
            <p class="alfa-mt-msg">{{ $message }}</p>

            @if($progress !== null)
                <div class="alfa-mt-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="Progres perbaikan">
                    <div class="alfa-mt-progress-head">
                        <span>Progres perbaikan</span>
                        <b>{{ $progress }}%</b>
                    </div>
                    <div class="alfa-mt-bar">
                        <span style="width: {{ $progress }}%"></span>
                    </div>
                </div>
            @endif

            @if($eta !== '')
                <div class="alfa-mt-eta">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 2"></path>
                    </svg>
                    Estimasi selesai: <b>{{ $eta }}</b>
                </div>
            @endif

            <div class="alfa-mt-foot">
                <span>Kembali lagi nanti ya.</span>
                <button type="button" class="alfa-mt-admin-btn" id="alfaMtAdminOpen">Admin</button>
            </div>
        </main>
    </div>

    <div class="alfa-mt-music" id="alfaMtMusic" hidden>
        <button type="button" class="alfa-mt-disc" id="alfaMtDisc" aria-label="Putar lagu">
            <span class="alfa-mt-vinyl" id="alfaMtVinyl"></span>
            <span class="alfa-mt-center" aria-hidden="true"></span>
        </button>
        <div class="alfa-mt-side">
            <b class="alfa-mt-title" id="alfaMtTitle">Lagu</b>
            <div class="alfa-mt-line">
                <div class="alfa-mt-eq" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
            </div>
        </div>
    </div>

    <div class="alfa-mt-modal" id="alfaMtModal" role="dialog" aria-modal="true" aria-labelledby="alfaMtModalTitle" hidden>
        <div class="alfa-mt-modal-card">
            <button type="button" class="alfa-mt-modal-close" id="alfaMtModalClose" aria-label="Tutup">&times;</button>
            <h2 id="alfaMtModalTitle">Login Admin</h2>
            <p>Masuk pakai akun admin bypass untuk membuka panel saat maintenance.</p>
            @if(session('maintenance_login_error'))
                <div class="alfa-mt-error">{{ session('maintenance_login_error') }}</div>
            @endif
            <form class="alfa-mt-form" method="POST" action="/extensions/alfa-maintenance/login">
                @csrf
                <label>
                    Email
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus>
                </label>
                <label>
                    Password
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                <button type="submit">Masuk</button>
            </form>
        </div>
    </div>

    <video id="alfaMtAudio" class="alfa-mt-media" loop muted autoplay playsinline preload="auto" aria-hidden="true"></video>

    <script>
    (function () {
        'use strict';

        /* ---------------- Modal login admin ---------------- */
        var modal = document.getElementById('alfaMtModal');
        var openBtn = document.getElementById('alfaMtAdminOpen');
        var closeBtn = document.getElementById('alfaMtModalClose');
        var hadError = @json((bool) session('maintenance_login_error'));

        function openModal() {
            if (!modal) return;
            modal.hidden = false;
            var input = modal.querySelector('input[name="email"]');
            if (input) input.focus();
        }
        function closeModal() {
            if (modal) modal.hidden = true;
        }
        if (openBtn) openBtn.addEventListener('click', openModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) closeModal();
            });
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.hidden) closeModal();
        });
        if (hadError) openModal();

        /* ---------------- Lagu maintenance ---------------- */
        (function initMusic() {
            var wrap = document.getElementById('alfaMtMusic');
            var audio = document.getElementById('alfaMtAudio');
            var disc = document.getElementById('alfaMtDisc');
            var vinyl = document.getElementById('alfaMtVinyl');
            var titleEl = document.getElementById('alfaMtTitle');
            if (!wrap || !audio || !disc) return;

            var unlocked = false;
            var starting = false;
            var pausedByUser = false;
            var canUnmute = true;
            var lastUnlock = 0;
            var retryTimer = 0;
            var tries = 0;

            function setPlaying(playing) {
                wrap.classList.toggle('is-playing', !!playing);
                disc.setAttribute('aria-label', playing ? 'Jeda lagu' : 'Putar lagu');
            }
            function stopRetry() {
                if (retryTimer) {
                    clearInterval(retryTimer);
                    retryTimer = 0;
                }
            }
            // Autoplay senyap selalu diizinkan browser. Lagu & vinyl langsung jalan,
            // lalu suara dicoba dinyalakan; kalau browser minta interaksi,
            // suara kebuka otomatis di sentuhan/scroll pertama.
            function startMuted() {
                if (starting || pausedByUser || !audio.getAttribute('src') || !audio.paused) return;
                starting = true;
                audio.muted = true;
                audio.play().then(function () {
                    starting = false;
                    tries = 0;
                    setPlaying(true);
                    if (unlocked) {
                        audio.muted = false;
                        return;
                    }
                    if (!canUnmute) return;
                    window.setTimeout(function () {
                        if (canUnmute && !unlocked && !pausedByUser && !audio.paused) {
                            audio.muted = false;
                        }
                    }, 180);
                }).catch(function () {
                    starting = false;
                    setPlaying(false);
                });
            }
            function unlock() {
                if (unlocked) return;
                unlocked = true;
                canUnmute = true;
                lastUnlock = Date.now();
                pausedByUser = false;
                audio.muted = false;
                if (audio.paused) {
                    starting = false;
                    audio.play().then(function () { setPlaying(true); }).catch(function () { setPlaying(false); });
                }
            }

            ['pointerdown', 'touchstart', 'touchend', 'click', 'keydown', 'wheel', 'scroll'].forEach(function (name) {
                window.addEventListener(name, unlock, { once: true, capture: true, passive: true });
            });

            disc.addEventListener('click', function () {
                if (Date.now() - lastUnlock < 450) return;
                if (!audio.paused) {
                    pausedByUser = true;
                    audio.pause();
                    setPlaying(false);
                } else {
                    pausedByUser = false;
                    unlocked = true;
                    canUnmute = true;
                    lastUnlock = Date.now();
                    audio.muted = false;
                    starting = false;
                    startMuted();
                }
            });

            audio.addEventListener('playing', function () {
                setPlaying(true);
            });
            audio.addEventListener('pause', function () {
                // Browser nolak unmute tanpa interaksi -> lanjut muter senyap, jangan berhenti.
                if (!pausedByUser && !unlocked && canUnmute && audio.muted === false && !audio.ended && audio.currentTime > 0) {
                    canUnmute = false;
                    audio.muted = true;
                    starting = false;
                    startMuted();
                    return;
                }
                setPlaying(false);
            });
            audio.addEventListener('loadedmetadata', startMuted);
            audio.addEventListener('canplay', startMuted);
            audio.addEventListener('loadeddata', startMuted);

            fetch('/extensions/alfa-music/login-track', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                return response.ok ? response.json() : null;
            }).then(function (data) {
                if (!data || !data.enabled || !data.url) return;
                if (titleEl) titleEl.textContent = data.title || 'Lagu';
                if (vinyl && data.art) {
                    var img = document.createElement('img');
                    img.className = 'alfa-mt-art';
                    img.alt = '';
                    img.loading = 'lazy';
                    img.referrerPolicy = 'no-referrer';
                    img.src = data.art;
                    vinyl.appendChild(img);
                }
                wrap.hidden = false;
                audio.src = data.url;
                startMuted();
                // Coba ulang kalau browser belum mengizinkan autoplay sama sekali.
                retryTimer = setInterval(function () {
                    tries += 1;
                    if (tries > 15) { stopRetry(); return; }
                    if (pausedByUser || !audio.paused) return;
                    starting = false;
                    startMuted();
                }, 1000);
                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden && audio.paused && !pausedByUser) {
                        starting = false;
                        startMuted();
                    }
                });
            }).catch(function () {});
        })();

        /* ---------------- Galaksi Bima Sakti ---------------- */
        (function initGalaxy() {
            var canvas = document.getElementById('alfaMtGalaxy');
            if (!canvas) return;
            var ctx = canvas.getContext('2d');
            if (!ctx) return;

            var ARMS = 2;
            var ARM_WRAP = 4.4;
            var TILT = 0.92;
            var ROLL = -0.42;
            var CORE_COLORS = ['255,247,237', '254,243,199', '253,230,138', '255,255,255'];
            var ARM_COLORS = ['147,197,253', '103,232,249', '165,180,252', '196,181,253', '224,242,254'];

            function gauss() {
                var u = 0, v = 0;
                while (u === 0) u = Math.random();
                while (v === 0) v = Math.random();
                return Math.sqrt(-2 * Math.log(u)) * Math.cos(2 * Math.PI * v);
            }
            function pick(arr) {
                return arr[Math.floor(Math.random() * arr.length)];
            }

            function buildGalaxy(discR) {
                var stars = [];
                var puffs = [];
                var totalStars = Math.min(14000, Math.round(3200 * 1.4 * Math.pow(discR / 446, 2)));
                for (var i = 0; i < totalStars; i += 1) {
                    var x, y, z, isCore = false;
                    if (i < totalStars * 0.24) {
                        isCore = true;
                        var r = Math.abs(gauss()) * discR * 0.16;
                        var th = Math.random() * Math.PI * 2;
                        var ph = Math.acos(2 * Math.random() - 1);
                        x = r * Math.sin(ph) * Math.cos(th);
                        y = r * Math.sin(ph) * Math.sin(th);
                        z = r * Math.cos(ph) * 0.45;
                    } else if (i < totalStars * 0.93) {
                        var rr = (0.08 + Math.pow(Math.random(), 0.78) * 0.92) * discR;
                        var arm = Math.floor(Math.random() * ARMS);
                        var sub = Math.random() < 0.25 ? 0.45 : 0;
                        var base = arm * Math.PI + sub;
                        var spread = 0.14 + (rr / discR) * 0.18;
                        var theta = base + ARM_WRAP * Math.log(1 + (rr / discR) * 3.2) + gauss() * spread;
                        var rad = Math.max(0, rr + gauss() * discR * 0.035);
                        x = rad * Math.cos(theta);
                        y = rad * Math.sin(theta);
                        z = gauss() * discR * 0.022;
                    } else {
                        var rr2 = Math.pow(Math.random(), 0.65) * discR * 1.08;
                        var th2 = Math.random() * Math.PI * 2;
                        x = rr2 * Math.cos(th2);
                        y = rr2 * Math.sin(th2);
                        z = gauss() * discR * 0.035;
                    }
                    var dist = Math.sqrt(x * x + y * y) / discR;
                    var coreMix = Math.max(0, 1 - dist * 2.6);
                    var color = isCore || coreMix > 0.45 ? pick(CORE_COLORS) : pick(ARM_COLORS);
                    stars.push({
                        x: x, y: y, z: z,
                        r: isCore ? 0.5 + Math.random() * 1.0 : 0.42 + Math.random() * 1.05,
                        a: (isCore ? 0.72 : 0.52) + coreMix * 0.28 + Math.random() * 0.2,
                        color: color,
                        tw: 0.6 + Math.random() * 1.6,
                        ph: Math.random() * Math.PI * 2,
                        flare: !isCore && Math.random() < 0.025
                    });
                }
                for (var j = 0; j < 70; j += 1) {
                    var core = j < 14;
                    var px, py, pz;
                    if (core) {
                        var pr = Math.abs(gauss()) * discR * 0.12;
                        var pth = Math.random() * Math.PI * 2;
                        px = pr * Math.cos(pth);
                        py = pr * Math.sin(pth);
                        pz = gauss() * discR * 0.015;
                    } else {
                        var prr = (0.18 + Math.random() * 0.7) * discR;
                        var parm = Math.floor(Math.random() * ARMS);
                        var ptheta = parm * Math.PI + ARM_WRAP * Math.log(1 + (prr / discR) * 3.2) + gauss() * 0.14;
                        px = prr * Math.cos(ptheta);
                        py = prr * Math.sin(ptheta);
                        pz = gauss() * discR * 0.01;
                    }
                    puffs.push({
                        x: px, y: py, z: pz,
                        r: core ? discR * 0.05 : discR * (0.028 + Math.random() * 0.032),
                        a: core ? 0.022 : 0.014 + Math.random() * 0.016,
                        color: core ? '253,230,138' : (Math.random() < 0.5 ? '96,165,250' : '139,92,246')
                    });
                }
                return { stars: stars, puffs: puffs };
            }

            function buildBgStars(width, height) {
                var list = [];
                var count = Math.min(160, Math.max(80, Math.floor((width * height) / 7200)));
                for (var i = 0; i < count; i += 1) {
                    list.push({
                        x: Math.random() * width,
                        y: Math.random() * height,
                        r: 0.35 + Math.random() * 0.6,
                        a: 0.12 + Math.random() * 0.2,
                        tw: 0.5 + Math.random() * 1.5,
                        ph: Math.random() * Math.PI * 2,
                        color: Math.random() < 0.25 ? '254,243,199' : '224,242,254'
                    });
                }
                return list;
            }

            var width = 0, height = 0, dpr = 1, rotation = 0, frame = 0;
            var stars = [], puffs = [], bgStars = [], discR = 300, cx = 0, cy = 0;
            var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function buildAll() {
                var isPortrait = height > width * 1.15;
                discR = isPortrait ? width * 0.62 : Math.min(width * 0.44, height * 0.68);
                cx = width * 0.5;
                cy = isPortrait ? height * 0.68 : height * 0.58;
                var built = buildGalaxy(discR);
                stars = built.stars;
                puffs = built.puffs;
                bgStars = buildBgStars(width, height);
            }

            function resize() {
                dpr = Math.min(window.devicePixelRatio || 1, 2);
                width = window.innerWidth;
                height = window.innerHeight;
                canvas.width = Math.floor(width * dpr);
                canvas.height = Math.floor(height * dpr);
                canvas.style.width = width + 'px';
                canvas.style.height = height + 'px';
                buildAll();
                if (reduced) draw(0);
            }

            function project(px, py, pz, cosR, sinR) {
                var cosT = Math.cos(TILT), sinT = Math.sin(TILT);
                var cosRoll = Math.cos(ROLL), sinRoll = Math.sin(ROLL);
                var xr = px * cosR - py * sinR;
                var yr = px * sinR + py * cosR;
                var yT = yr * cosT - pz * sinT;
                var zT = yr * sinT + pz * cosT;
                var xD = xr * cosRoll - yT * sinRoll;
                var yD = xr * sinRoll + yT * cosRoll;
                var persp = 2.8 / (2.8 - (zT / Math.max(discR, 1)) * 0.65);
                return { sx: cx + xD * persp, sy: cy + yD * persp, zT: zT, persp: persp };
            }

            function draw(t) {
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                ctx.clearRect(0, 0, width, height);
                var elapsed = reduced ? 0 : t;
                var cosR = Math.cos(rotation), sinR = Math.sin(rotation);

                for (var i = 0; i < bgStars.length; i += 1) {
                    var b = bgStars[i];
                    var tw = 0.65 + 0.35 * Math.sin(elapsed * 0.0012 * b.tw + b.ph);
                    ctx.globalAlpha = b.a * tw;
                    ctx.fillStyle = 'rgb(' + b.color + ')';
                    ctx.beginPath();
                    ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
                    ctx.fill();
                }

                ctx.save();
                ctx.translate(cx, cy);
                ctx.rotate(ROLL);
                ctx.scale(1, Math.cos(TILT) * 1.15);
                var coreGlow = ctx.createRadialGradient(0, 0, 0, 0, 0, discR * 0.3);
                coreGlow.addColorStop(0, 'rgba(255,247,237,0.2)');
                coreGlow.addColorStop(0.3, 'rgba(253,230,138,0.1)');
                coreGlow.addColorStop(0.6, 'rgba(96,165,250,0.05)');
                coreGlow.addColorStop(1, 'rgba(96,165,250,0)');
                ctx.globalAlpha = 1;
                ctx.fillStyle = coreGlow;
                ctx.beginPath();
                ctx.arc(0, 0, discR * 0.3, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();

                for (var p = 0; p < puffs.length; p += 1) {
                    var puff = puffs[p];
                    var pt = project(puff.x, puff.y, puff.z, cosR, sinR);
                    if (pt.sx < -60 || pt.sx > width + 60 || pt.sy < -60 || pt.sy > height + 60) continue;
                    var rad = puff.r * pt.persp;
                    var g = ctx.createRadialGradient(pt.sx, pt.sy, 0, pt.sx, pt.sy, rad);
                    g.addColorStop(0, 'rgba(' + puff.color + ',' + puff.a + ')');
                    g.addColorStop(1, 'rgba(' + puff.color + ',0)');
                    ctx.globalAlpha = 1;
                    ctx.fillStyle = g;
                    ctx.beginPath();
                    ctx.arc(pt.sx, pt.sy, rad, 0, Math.PI * 2);
                    ctx.fill();
                }

                for (var s = 0; s < stars.length; s += 1) {
                    var star = stars[s];
                    var sp = project(star.x, star.y, star.z, cosR, sinR);
                    if (sp.sx < -20 || sp.sx > width + 20 || sp.sy < -20 || sp.sy > height + 20) continue;
                    var stw = 0.78 + 0.22 * Math.sin(elapsed * 0.0011 * star.tw + star.ph);
                    var depth = Math.max(0, Math.min(1, (sp.zT / Math.max(discR, 1) + 1) / 2));
                    var alpha = Math.min(1, star.a * (0.72 + depth * 0.42) * stw);
                    var radius = Math.min(star.r * sp.persp, 1.55);
                    ctx.globalAlpha = alpha;
                    ctx.fillStyle = 'rgb(' + star.color + ')';
                    ctx.beginPath();
                    ctx.arc(sp.sx, sp.sy, radius, 0, Math.PI * 2);
                    ctx.fill();
                    if (star.flare) {
                        ctx.globalAlpha = alpha * 0.4;
                        ctx.strokeStyle = 'rgb(' + star.color + ')';
                        ctx.lineWidth = 0.6;
                        var len = radius * 2.6;
                        ctx.beginPath();
                        ctx.moveTo(sp.sx - len, sp.sy);
                        ctx.lineTo(sp.sx + len, sp.sy);
                        ctx.moveTo(sp.sx, sp.sy - len);
                        ctx.lineTo(sp.sx, sp.sy + len);
                        ctx.stroke();
                    }
                }

                ctx.globalAlpha = 1;
                if (!reduced) {
                    rotation += 0.00045;
                    frame = requestAnimationFrame(function (now) { draw(now); });
                }
            }

            resize();
            window.addEventListener('resize', function () {
                if (frame) cancelAnimationFrame(frame);
                resize();
                if (!reduced) frame = requestAnimationFrame(function (now) { draw(now); });
            });
            if (!reduced) frame = requestAnimationFrame(function (now) { draw(now); });
        })();
    })();
    </script>
</body>
</html>
