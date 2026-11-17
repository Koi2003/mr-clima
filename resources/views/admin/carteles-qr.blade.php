<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Carteles QR Control Horario | Mister Clima S.L.</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #FAF7F3;
            color: #1F1B18;
            line-height: 1.45;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background: #1F1B18;
            color: #FFFFFF;
        }
        .btn-print {
            padding: .65rem 1.25rem;
            border: none;
            border-radius: 8px;
            background: #BC4A1F;
            color: #FFFFFF;
            font-weight: 700;
            font-size: .95rem;
            cursor: pointer;
        }
        .sheet {
            max-width: 186mm;
            margin: 1rem auto;
            display: grid;
            grid-template-columns: 1fr;
            gap: 12mm;
        }
        .poster {
            background: #FFFFFF;
            border: 2px solid #BC4A1F;
            border-radius: 14px;
            padding: 10mm 12mm;
            display: grid;
            grid-template-columns: 1fr 58mm;
            align-items: center;
            gap: 8mm;
            page-break-inside: avoid;
        }
        .badge {
            display: inline-block;
            padding: .25rem .7rem;
            border-radius: 6px;
            background: #FBEDE6;
            color: #BC4A1F;
            font-weight: 700;
            font-size: .8rem;
            letter-spacing: .04em;
            text-transform: uppercase;
            margin-bottom: .45rem;
        }
        h1 { font-size: 1.55rem; color: #1F1B18; margin-bottom: .35rem; }
        .sub { font-size: 1rem; color: #57504A; margin-bottom: .75rem; }
        .steps {
            font-size: .92rem;
            color: #1F1B18;
            padding-left: 1.15rem;
        }
        .steps li { margin-bottom: .3rem; }
        .url {
            margin-top: .75rem;
            font-size: .78rem;
            color: #7A7067;
            word-break: break-all;
        }
        .qr-box {
            border: 1px solid #E4DAD0;
            border-radius: 10px;
            padding: 3mm;
            background: #FFFFFF;
        }
        .qr-box svg {
            width: 100%;
            height: auto;
            display: block;
        }
        @media print {
            body { background: #FFFFFF; }
            .toolbar { display: none; }
            .sheet { margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <div>
        <strong>Carteles QR para puerta / llaves</strong> — Listos para imprimir en A4 y plastificar
    </div>
    <button type="button" class="btn-print" onclick="window.print()">Imprimir Carteles A4</button>
</div>

<main class="sheet">
    <section class="poster">
        <div>
            <span class="badge">Punto de Fichaje 1 · Tienda / Oficina</span>
            <h1>Mister Clima S.L. — Tienda</h1>
            <p class="sub">Calle Rafael Alberti, 8 · Almoradí</p>
            <ol class="steps">
                <li>Apunta con la cámara de tu móvil al código QR.</li>
                <li>Toca el enlace para abrir <strong>Control Horario</strong>.</li>
                <li>Pulsa <strong>Iniciar Jornada</strong> al entrar o <strong>Finalizar</strong> al salir.</li>
            </ol>
            <p class="url">{{ $urlTienda }}</p>
        </div>
        <div class="qr-box">
            {!! $svgTienda !!}
        </div>
    </section>

    <section class="poster">
        <div>
            <span class="badge" style="background:#E6F1F1;color:#1F5F63">Punto de Fichaje 2 · Taller</span>
            <h1>Mister Clima S.L. — Taller</h1>
            <p class="sub">Zona Taller · Control de Entrada y Salida</p>
            <ol class="steps">
                <li>Apunta con la cámara de tu móvil al código QR.</li>
                <li>Toca el enlace para abrir <strong>Control Horario</strong>.</li>
                <li>Pulsa <strong>Iniciar Jornada</strong> al entrar o <strong>Finalizar</strong> al salir.</li>
            </ol>
            <p class="url">{{ $urlTaller }}</p>
        </div>
        <div class="qr-box">
            {!! $svgTaller !!}
        </div>
    </section>
</main>

</body>
</html>
