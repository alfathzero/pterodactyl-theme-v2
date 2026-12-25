<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak - {{ config('app.name', 'Pterodactyl') }}</title>
    <style>
        :root { color-scheme: dark; }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background:
                radial-gradient(60rem 42rem at 12% -8%, rgba(124, 58, 237, .22), transparent 62%),
                radial-gradient(52rem 38rem at 92% 4%, rgba(8, 145, 178, .18), transparent 60%),
                radial-gradient(46rem 36rem at 45% 110%, rgba(219, 39, 119, .15), transparent 62%),
                #06070f;
            color: #eef1ff;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .alfa-lock-card {
            width: 100%;
            max-width: 560px;
            padding: 40px 28px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 24px;
            background: rgba(18, 21, 42, .72);
            box-shadow: 0 24px 70px rgba(0, 0, 0, .45);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            animation: alfaLockIn .45s cubic-bezier(.2, .8, .2, 1) both;
        }
        .alfa-lock-icon {
            width: 84px;
            height: 84px;
            margin: 0 auto 20px;
            display: grid;
            place-items: center;
            border-radius: 999px;
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, .32);
            background: radial-gradient(circle at 30% 25%, rgba(251, 191, 36, .22), rgba(251, 191, 36, .06) 70%);
            box-shadow: 0 0 0 8px rgba(251, 191, 36, .05);
            animation: alfaLockBreathe 3.6s ease-in-out infinite;
        }
        .alfa-lock-icon svg { width: 40px; height: 40px; display: block; }
        .alfa-lock-title {
            margin: 0 0 8px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #a3a9c9;
        }
        .alfa-lock-text {
            margin: 0 0 24px;
            font-size: clamp(20px, 4.6vw, 26px);
            font-weight: 750;
            line-height: 1.3;
            color: #eef1ff;
        }
        .alfa-lock-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .18);
            background: linear-gradient(100deg, #8b5cf6, #6366f1 55%, #22d3ee);
            color: #fff;
            font: inherit;
            font-size: 14px;
            font-weight: 650;
            text-decoration: none;
            box-shadow: 0 10px 30px rgba(99, 102, 241, .35);
        }
        .alfa-lock-btn:hover { filter: brightness(1.08); }
        .alfa-lock-code {
            margin-top: 18px;
            font-size: 12px;
            color: #a3a9c9;
        }
        @keyframes alfaLockIn {
            from { opacity: 0; transform: translateY(10px) scale(.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes alfaLockBreathe {
            0%, 100% { transform: translateY(0); box-shadow: 0 0 0 8px rgba(251, 191, 36, .05); }
            50% { transform: translateY(-3px); box-shadow: 0 0 0 13px rgba(251, 191, 36, .03); }
        }
        @media (prefers-reduced-motion: reduce) {
            .alfa-lock-card, .alfa-lock-icon { animation: none !important; }
        }
    </style>
</head>
<body>
    <main class="alfa-lock-card" role="alert" aria-live="assertive">
        <div class="alfa-lock-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="11" width="16" height="10" rx="2.5"></rect>
                <path d="M8 11V7.8a4 4 0 0 1 8 0V11"></path>
                <circle cx="12" cy="16" r="1.3" fill="currentColor" stroke="none"></circle>
            </svg>
        </div>
        <h1 class="alfa-lock-title">Akses Ditolak</h1>
        <p class="alfa-lock-text">{{ $message ?? 'Maaf area sensitif di larang di akses' }}</p>
        <a class="alfa-lock-btn" href="/panel">Kembali ke Admin Panel</a>
        <div class="alfa-lock-code">Kode: 503 · Area sensitif</div>
    </main>
</body>
</html>
