{{-- resources/views/tracking/show.blade.php --}}
@php
    use Illuminate\Support\Str;

    $estados      = $guia->estados;                 // historial ordenado (asc)
    $ultimo       = $estados->last();               // estado más reciente
    $estadoActual = $ultimo->estado ?? 'Generada';
    $tieneMapa    = $guia->ubicaciones->isNotEmpty();

    // Paleta de color por tipo de estado (estilo limpio y consistente)
    $color = function (?string $estado) {
        $e = Str::lower($estado ?? '');
        return match (true) {
            Str::contains($e, ['entreg'])              => '#22C55E', // verde
            Str::contains($e, ['ruta', 'camino', 'tr']) => '#3B82F6', // azul
            Str::contains($e, ['recog', 'admit', 'gener']) => '#6366F1', // indigo
            Str::contains($e, ['devuel', 'cancel', 'fall']) => '#EF4444', // rojo
            default                                    => '#94A3B8', // gris
        };
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seguimiento · Guía #{{ $guia->id }} — Carga y Logística Tolima</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    @if ($tieneMapa)
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:        #0B1120;
            --card:      #0F1628;
            --card-2:    #131C32;
            --blue:      #3B82F6;
            --indigo:    #6366F1;
            --text:      #F0F4FF;
            --muted:     rgba(240,244,255,0.55);
            --faint:     rgba(240,244,255,0.35);
            --border:    rgba(99,130,246,0.15);
        }

        html, body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }
        body::before {
            content: ''; position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 60% 50% at 50% 0%, rgba(99,102,241,0.12) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 100% 100%, rgba(59,130,246,0.08) 0%, transparent 55%);
            pointer-events: none;
        }

        .wrap { position: relative; z-index: 1; max-width: 1040px; margin: 0 auto; padding: 32px 24px 64px; }

        /* ── Topbar ── */
        .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 32px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 54px; height: auto; }
        .brand-name { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 15px; line-height: 1.1; }
        .brand-sub { font-size: 10px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
        .back { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; color: var(--muted); text-decoration: none; transition: color .2s; }
        .back:hover { color: var(--text); }

        /* ── Encabezado de la guía ── */
        .head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 28px; }
        .head h1 { font-family: 'Syne', sans-serif; font-weight: 800; font-size: clamp(26px, 4vw, 38px); letter-spacing: -1px; }
        .head h1 span { color: var(--faint); }
        .pill {
            display: inline-flex; align-items: center; gap: 9px;
            padding: 9px 18px; border-radius: 100px; font-weight: 600; font-size: 14px;
            background: rgba(255,255,255,0.04); border: 1px solid var(--border);
        }
        .pill .dot { width: 9px; height: 9px; border-radius: 50%; box-shadow: 0 0 0 4px rgba(255,255,255,0.06); }

        /* ── Grid principal ── */
        .grid { display: grid; grid-template-columns: 1.1fr 1fr; gap: 20px; }
        @media (max-width: 820px) { .grid { grid-template-columns: 1fr; } }

        .card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: 18px; padding: 26px;
            box-shadow: 0 18px 50px rgba(0,0,0,0.35);
        }
        .card-title { font-size: 12px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--faint); margin-bottom: 18px; font-weight: 600; }

        /* ── Ruta origen → destino ── */
        .route { display: flex; align-items: stretch; gap: 14px; }
        .route .col { flex: 1; }
        .route .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--faint); margin-bottom: 5px; }
        .route .name { font-weight: 600; font-size: 16px; }
        .route .city { font-size: 13px; color: var(--muted); margin-top: 2px; }
        .route .arrow { display: flex; align-items: center; color: var(--blue); font-size: 20px; }

        /* ── Detalles del paquete ── */
        .specs { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px 20px; margin-top: 4px; }
        .spec .k { font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: var(--faint); }
        .spec .v { font-weight: 600; font-size: 16px; margin-top: 3px; }

        /* ── Timeline ── */
        .timeline { position: relative; margin-top: 4px; padding-left: 6px; }
        .tl-item { position: relative; padding: 0 0 26px 30px; border-left: 2px solid var(--border); }
        .tl-item:last-child { border-left-color: transparent; padding-bottom: 0; }
        .tl-node { position: absolute; left: -9px; top: 0; width: 16px; height: 16px; border-radius: 50%; border: 3px solid var(--bg); }
        .tl-estado { font-weight: 600; font-size: 15px; }
        .tl-desc { font-size: 13px; color: var(--muted); margin-top: 3px; line-height: 1.5; }
        .tl-fecha { font-size: 12px; color: var(--faint); margin-top: 5px; }
        .tl-current { font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--blue); margin-left: 8px; }

        .empty { color: var(--muted); font-size: 14px; line-height: 1.6; }

        /* ── Mapa ── */
        .map-card { grid-column: 1 / -1; padding: 0; overflow: hidden; }
        .map-head { padding: 22px 26px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        #mapa { height: 420px; width: 100%; }
        #estado-texto { padding: 16px 26px; font-size: 13px; color: var(--muted); }

        footer { text-align: center; color: var(--faint); font-size: 12px; margin-top: 40px; }
    </style>
</head>
<body>
<div class="wrap">

    <div class="topbar">
        <div class="brand">
            <img src="{{ asset('images/logo-carga.png') }}" alt="Logo" onerror="this.style.display='none'">
            <div>
                <div class="brand-name">Carga y Logística</div>
                <div class="brand-sub">Tolima</div>
            </div>
        </div>
        <a href="{{ route('tracking.index') }}" class="back">
            ← Rastrear otra guía
        </a>
    </div>

    <div class="head">
        <h1><span>Guía</span> #{{ $guia->id }}</h1>
        <span class="pill">
            <span class="dot" style="background: {{ $color($estadoActual) }};"></span>
            {{ $estadoActual }}
        </span>
    </div>

    <div class="grid">

        {{-- Ruta + detalles --}}
        <div class="card">
            <div class="card-title">Ruta del envío</div>
            <div class="route">
                <div class="col">
                    <div class="label">Origen</div>
                    <div class="name">{{ $guia->clienteOrigen->nombre ?? '—' }}</div>
                    <div class="city">{{ $guia->clienteOrigen->ciudad->nombre ?? 'Ciudad no registrada' }}</div>
                </div>
                <div class="arrow">→</div>
                <div class="col">
                    <div class="label">Destino</div>
                    <div class="name">{{ $guia->clienteDestino->nombre ?? '—' }}</div>
                    <div class="city">{{ $guia->clienteDestino->ciudad->nombre ?? 'Ciudad no registrada' }}</div>
                </div>
            </div>

            <div class="card-title" style="margin-top: 28px;">Detalles del paquete</div>
            <div class="specs">
                <div class="spec"><div class="k">Tipo de entrega</div><div class="v">{{ $guia->tipoEntrega->nombre ?? '—' }}</div></div>
                <div class="spec"><div class="k">Unidades</div><div class="v">{{ $guia->unidades }}</div></div>
                <div class="spec"><div class="k">Peso</div><div class="v">{{ rtrim(rtrim(number_format($guia->peso, 2), '0'), '.') }} kg</div></div>
                <div class="spec"><div class="k">Dimensiones</div><div class="v">{{ $guia->largo }}×{{ $guia->ancho }}×{{ $guia->alto }} cm</div></div>
                <div class="spec"><div class="k">Fecha de admisión</div><div class="v">{{ optional($guia->created_at)->format('d/m/Y') ?? '—' }}</div></div>
                <div class="spec"><div class="k">Valor declarado</div><div class="v">${{ number_format($guia->valor_declarado, 0, ',', '.') }}</div></div>
            </div>
        </div>

        {{-- Timeline de estados --}}
        <div class="card">
            <div class="card-title">Historial de seguimiento</div>

            @forelse ($estados as $estado)
                <div class="tl-item">
                    <span class="tl-node" style="background: {{ $color($estado->estado) }};"></span>
                    <div class="tl-estado">
                        {{ $estado->estado }}
                        @if ($loop->last)<span class="tl-current">● Actual</span>@endif
                    </div>
                    <div class="tl-desc">{{ $estado->descripcion }}</div>
                    <div class="tl-fecha">
                        {{ \Carbon\Carbon::parse($estado->fecha_estado)->translatedFormat('d M Y · H:i') }}
                    </div>
                </div>
            @empty
                <p class="empty">
                    Aún no hay movimientos registrados para esta guía.<br>
                    El historial se actualizará a medida que tu envío avance.
                </p>
            @endforelse
        </div>

        {{-- Mapa (sólo si hay ubicaciones GPS) --}}
        @if ($tieneMapa)
        <div class="card map-card">
            <div class="map-head">
                <div class="card-title" style="margin: 0;">Ubicación en tiempo real</div>
                <span id="estado-texto-top" style="font-size: 13px; color: var(--muted);">Cargando…</span>
            </div>
            <div id="mapa"></div>
            <div id="estado-texto">Cargando ubicación…</div>
        </div>
        @endif

    </div>

    <footer>© {{ date('Y') }} Carga y Logística Tolima · Seguimiento de envíos</footer>
</div>

@if ($tieneMapa)
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const ubicacionesUrl = @json(route('tracking.ubicaciones', $guia->id));
    const mapa = L.map('mapa').setView([4.439, -75.232], 12); // Ibagué, Tolima por defecto

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap', maxZoom: 19
    }).addTo(mapa);

    let marcador = null;
    let polyline = null;

    function setEstado(txt) {
        document.getElementById('estado-texto').textContent = txt;
        const top = document.getElementById('estado-texto-top');
        if (top) top.textContent = txt;
    }

    async function actualizarMapa() {
        try {
            const r = await fetch(ubicacionesUrl, { headers: { 'Accept': 'application/json' } });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const data = await r.json();

            if (!Array.isArray(data) || data.length === 0) {
                setEstado('⏳ Sin ubicación registrada aún.');
                return;
            }

            const coords = data.map(u => [parseFloat(u.latitud), parseFloat(u.longitud)]);
            const ultima = coords[coords.length - 1];
            const info   = data[data.length - 1];

            if (polyline) { polyline.setLatLngs(coords); }
            else { polyline = L.polyline(coords, { color: '#3B82F6', weight: 5, opacity: 0.85 }).addTo(mapa); }

            if (marcador) { marcador.setLatLng(ultima); }
            else {
                const icono = L.divIcon({ html: '🚚', iconSize: [30, 30], className: '' });
                marcador = L.marker(ultima, { icon: icono }).addTo(mapa);
            }

            marcador.bindPopup(`<b>${info.descripcion ?? 'En camino'}</b><br><small>${info.created_at ?? ''}</small>`);
            mapa.flyTo(ultima, 14);
            setEstado('📍 ' + (info.descripcion ?? 'En camino'));
        } catch (e) {
            setEstado('No se pudo cargar la ubicación en este momento.');
        }
    }

    actualizarMapa();
    setInterval(actualizarMapa, 15000); // refresca cada 15 s
</script>
@endif
</body>
</html>
