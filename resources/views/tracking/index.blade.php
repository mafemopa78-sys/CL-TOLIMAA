{{-- resources/views/tracking/index.blade.php --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rastrea tu envío — Carga y Logística Tolima</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #0B1120; --card: #0F1628; --blue: #3B82F6; --indigo: #6366F1;
            --text: #F0F4FF; --muted: rgba(240,244,255,0.55); --faint: rgba(240,244,255,0.32);
            --border: rgba(99,130,246,0.16);
        }
        html, body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }
        body::before {
            content: ''; position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 60% 50% at 50% 5%, rgba(99,102,241,0.16) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 0% 100%, rgba(59,130,246,0.10) 0%, transparent 55%);
        }
        .page { position: relative; z-index: 1; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 24px; }

        .back { position: fixed; top: 26px; left: 32px; font-size: 13px; color: var(--muted); text-decoration: none; transition: color .2s; }
        .back:hover { color: var(--text); }

        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 34px; }
        .brand img { width: 64px; height: auto; }
        .brand-name { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 16px; }
        .brand-sub { font-size: 10px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }

        .card {
            background: var(--card); border: 1px solid var(--border); border-radius: 22px;
            padding: 44px 40px; width: 100%; max-width: 520px;
            box-shadow: 0 24px 70px rgba(0,0,0,0.4); text-align: center;
        }
        .tag {
            display: inline-flex; align-items: center; gap: 8px; font-size: 11px; font-weight: 600;
            letter-spacing: 0.12em; text-transform: uppercase; color: var(--blue);
            background: rgba(59,130,246,0.1); border: 1px solid rgba(59,130,246,0.25);
            padding: 6px 14px; border-radius: 100px; margin-bottom: 22px;
        }
        h1 { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 30px; letter-spacing: -1px; margin-bottom: 10px; }
        .sub { font-size: 15px; font-weight: 300; color: var(--muted); margin-bottom: 30px; line-height: 1.5; }

        form { display: flex; gap: 10px; }
        @media (max-width: 480px) { form { flex-direction: column; } }
        input {
            flex: 1; background: rgba(240,244,255,0.05); border: 1px solid rgba(59,130,246,0.22);
            border-radius: 12px; padding: 15px 18px; font-size: 15px; color: var(--text);
            font-family: 'DM Sans', sans-serif; outline: none; transition: border-color .2s, box-shadow .2s;
        }
        input::placeholder { color: var(--faint); }
        input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(59,130,246,0.14); }
        button {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            background: linear-gradient(135deg, var(--blue), var(--indigo)); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 600;
            padding: 15px 26px; border-radius: 12px; border: none; cursor: pointer;
            box-shadow: 0 8px 26px rgba(59,130,246,0.32); transition: transform .2s, box-shadow .2s;
        }
        button:hover { transform: translateY(-2px); box-shadow: 0 14px 34px rgba(99,102,241,0.45); }

        .error {
            margin-top: 18px; background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3);
            color: #fca5a5; font-size: 13px; padding: 12px 16px; border-radius: 11px;
        }
        .hint { margin-top: 22px; font-size: 12px; color: var(--faint); }
    </style>
</head>
<body>
<a href="{{ url('/') }}" class="back">← Volver al inicio</a>

<div class="page">
    <div class="brand">
        <img src="{{ asset('images/logo-carga.png') }}" alt="Logo" onerror="this.style.display='none'">
        <div>
            <div class="brand-name">Carga y Logística</div>
            <div class="brand-sub">Tolima</div>
        </div>
    </div>

    <div class="card">
        <span class="tag">● Seguimiento en línea</span>
        <h1>Rastrea tu envío</h1>
        <p class="sub">Ingresa el número de tu guía para ver el estado y el recorrido de tu paquete.</p>

        <form method="GET" action="{{ route('tracking.index') }}">
            <input type="text" name="guia" inputmode="numeric" pattern="[0-9]*"
                   value="{{ $numero ?? old('guia') }}"
                   placeholder="Ej. 1024" required autofocus>
            <button type="submit">
                Rastrear
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                    <path d="M3 8h10M9 4l4 4-4 4" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>

        @if (!empty($error))
            <div class="error">⚠ {{ $error }}</div>
        @endif

        <div class="hint">El número de guía aparece en tu comprobante de envío.</div>
    </div>
</div>
</body>
</html>
