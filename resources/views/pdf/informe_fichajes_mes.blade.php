<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registro Diario de Jornada — {{ $empleado->nombre_completo }} ({{ $mes_label }})</title>
  <style>
    :root {
      --mc-ink: #1F1B18;
      --mc-muted: #5C534A;
      --mc-border: #D8CFC4;
      --mc-surface: #FAF7F3;
      --mc-primary: #BC4A1F;
      --mc-accent: #1F5F63;
      --mc-warn-bg: #FEF3C7;
      --mc-warn-ink: #92400E;
      --mc-aus-bg: #EEF6F6;
      --mc-aus-ink: #1F5F63;
    }

    * { box-sizing: border-box; }

    @page {
      size: A4 portrait;
      margin: 9mm 11mm;
    }

    body {
      margin: 0;
      padding: 16px;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
      color: var(--mc-ink);
      background: var(--mc-surface);
      font-size: 10.5px;
      line-height: 1.3;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }

    .toolbar {
      max-width: 210mm;
      margin: 0 auto 12px;
      padding: 10px 14px;
      background: #FFFFFF;
      border: 1px solid var(--mc-border);
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    .toolbar-info {
      font-size: 12px;
      color: var(--mc-muted);
    }

    .toolbar-actions {
      display: flex;
      gap: 8px;
    }

    .btn {
      appearance: none;
      border: 1px solid var(--mc-border);
      background: #FFFFFF;
      color: var(--mc-ink);
      font-weight: 600;
      font-size: 12.5px;
      padding: 7px 14px;
      border-radius: 6px;
      cursor: pointer;
    }

    .btn-primary {
      background: var(--mc-primary);
      border-color: var(--mc-primary);
      color: #FFFFFF;
    }

    .sheet {
      width: 210mm;
      max-width: 100%;
      margin: 0 auto;
      background: #FFFFFF;
      border: 1px solid var(--mc-border);
      padding: 10mm 11mm;
    }

    .doc-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2px solid var(--mc-primary);
      padding-bottom: 7px;
      margin-bottom: 8px;
      gap: 12px;
    }

    .doc-title {
      margin: 0;
      font-size: 14px;
      font-weight: 800;
      letter-spacing: -0.01em;
      color: var(--mc-ink);
      text-transform: uppercase;
    }

    .doc-subtitle {
      margin: 2px 0 0;
      font-size: 9.5px;
      color: var(--mc-muted);
    }

    .doc-period {
      text-align: right;
      white-space: nowrap;
    }

    .doc-period strong {
      display: block;
      font-size: 13px;
      color: var(--mc-primary);
      text-transform: uppercase;
    }

    .doc-period span {
      font-size: 9px;
      color: var(--mc-muted);
    }

    .meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-bottom: 8px;
    }

    .meta-card {
      border: 1px solid var(--mc-border);
      border-radius: 4px;
      padding: 6px 8px;
      background: #FCFBF9;
    }

    .meta-card h2 {
      margin: 0 0 4px;
      font-size: 8.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--mc-muted);
    }

    .meta-row {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      font-size: 9.5px;
      line-height: 1.38;
    }

    .meta-row span:first-child {
      color: var(--mc-muted);
    }

    .meta-row strong {
      color: var(--mc-ink);
      text-align: right;
    }

    table.registro {
      width: 100%;
      border-collapse: collapse;
      font-variant-numeric: tabular-nums;
      margin-bottom: 8px;
    }

    table.registro th,
    table.registro td {
      border: 1px solid #DFD7CD;
      padding: 2.3px 5px;
      font-size: 9.2px;
      line-height: 1.25;
      vertical-align: middle;
    }

    table.registro thead th {
      background: #F4EFE8;
      color: var(--mc-ink);
      font-weight: 700;
      text-align: left;
      font-size: 8.8px;
      text-transform: uppercase;
      letter-spacing: 0.02em;
    }

    table.registro th.num,
    table.registro td.num {
      text-align: right;
    }

    table.registro th.ctr,
    table.registro td.ctr {
      text-align: center;
    }

    table.registro tr.row-finde {
      background: #F7F4F0;
      color: #786F66;
    }

    table.registro tr.row-ausencia {
      background: var(--mc-aus-bg);
      color: var(--mc-aus-ink);
    }

    table.registro tr.row-revision {
      background: var(--mc-warn-bg);
      color: var(--mc-warn-ink);
    }

    .badge {
      display: inline-block;
      font-size: 8.5px;
      font-weight: 600;
    }

    .totals-bar {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 6px;
      border: 1px solid var(--mc-border);
      background: #FCFBF9;
      border-radius: 4px;
      padding: 6px 8px;
      margin-bottom: 10px;
      font-variant-numeric: tabular-nums;
    }

    .total-item span {
      display: block;
      font-size: 8px;
      text-transform: uppercase;
      color: var(--mc-muted);
    }

    .total-item strong {
      font-size: 11px;
      color: var(--mc-ink);
    }

    .signatures {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-top: 8px;
      page-break-inside: avoid;
      break-inside: avoid;
    }

    .sig-box {
      border: 1px solid var(--mc-border);
      border-radius: 4px;
      padding: 7px 10px;
      height: 24mm;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .sig-title {
      font-size: 9.5px;
      font-weight: 700;
      color: var(--mc-ink);
    }

    .sig-meta {
      font-size: 8.5px;
      color: var(--mc-muted);
      border-top: 1px dashed var(--mc-border);
      padding-top: 3px;
    }

    .legal-foot {
      margin-top: 6px;
      font-size: 8px;
      color: var(--mc-muted);
      text-align: center;
    }

    @media print {
      body {
        padding: 0;
        background: #FFFFFF;
      }

      .toolbar {
        display: none !important;
      }

      .sheet {
        width: auto;
        border: none;
        padding: 0;
        margin: 0;
      }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <div class="toolbar-info">
      Documento oficial listo para imprimir o guardar en PDF (formato A4 vertical).
    </div>
    <div class="toolbar-actions">
      <button type="button" class="btn" onclick="if(window.frameElement){window.parent.document.getElementById('dialog-admin-visor')?.close();}else{window.close();}">Cerrar</button>
      <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>
  </div>

  <main class="sheet">
    <header class="doc-header">
      <div>
        <h1 class="doc-title">Registro Diario de Jornada</h1>
        <p class="doc-subtitle">Cumplimiento del Art. 34.9 del Estatuto de los Trabajadores (RD-ley 8/2019)</p>
      </div>
      <div class="doc-period">
        <strong>{{ $mes_label }}</strong>
        <span>Emitido: {{ $fecha_emision }}</span>
      </div>
    </header>

    <section class="meta-grid" aria-label="Datos de empresa y trabajador">
      <div class="meta-card">
        <h2>Datos de la empresa</h2>
        <div class="meta-row"><span>Razón social:</span><strong>{{ $empresa['razon_social'] }}</strong></div>
        <div class="meta-row"><span>CIF:</span><strong>{{ $empresa['cif'] }}</strong></div>
        <div class="meta-row"><span>Domicilio:</span><strong>{{ $empresa['direccion'] }}</strong></div>
      </div>

      <div class="meta-card">
        <h2>Datos del trabajador</h2>
        <div class="meta-row"><span>Nombre y apellidos:</span><strong>{{ $empleado->nombre_completo }}</strong></div>
        <div class="meta-row"><span>DNI / NIE:</span><strong>{{ $empleado->dni ?: '—' }}</strong></div>
        <div class="meta-row"><span>Puesto:</span><strong>{{ $empleado->puesto ?: '—' }}</strong></div>
      </div>
    </section>

    <table class="registro">
      <thead>
        <tr>
          <th style="width: 11%">Fecha</th>
          <th class="ctr" style="width: 6%">Día</th>
          <th class="ctr" style="width: 9%">Entrada</th>
          <th class="ctr" style="width: 9%">Salida</th>
          <th class="num" style="width: 9%">Pausa</th>
          <th class="num" style="width: 11%">Total</th>
          <th style="width: 17%">Estado</th>
          <th style="width: 28%">Observaciones</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($dias as $dia)
          <tr class="row-{{ $dia['tipo_fila'] }}">
            <td>{{ $dia['fecha_es'] }}</td>
            <td class="ctr">{{ $dia['dia_semana'] }}</td>
            <td class="ctr">{{ $dia['entrada'] }}</td>
            <td class="ctr">{{ $dia['salida'] }}</td>
            <td class="num">{{ $dia['pausa_min'] > 0 ? $dia['pausa_min'] . ' min' : '—' }}</td>
            <td class="num"><strong>{{ $dia['horas_fmt'] }}</strong></td>
            <td><span class="badge">{{ $dia['estado'] }}</span></td>
            <td>{{ $dia['detalle'] !== '' ? $dia['detalle'] : '' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <section class="totals-bar" aria-label="Resumen mensual">
      <div class="total-item">
        <span>Días trabajados</span>
        <strong>{{ $totales['dias_trabajados'] }}</strong>
      </div>
      <div class="total-item">
        <span>Total horas mes</span>
        <strong>{{ $totales['horas_fmt'] }}</strong>
      </div>
      <div class="total-item">
        <span>Pausas acumuladas</span>
        <strong>{{ $totales['minutos_pausa'] }} min</strong>
      </div>
      <div class="total-item">
        <span>Vacaciones / Asuntos</span>
        <strong>{{ $totales['dias_vacaciones'] }} / {{ $totales['dias_asuntos_propios'] }} días</strong>
      </div>
      <div class="total-item">
        <span>Baja médica</span>
        <strong>{{ $totales['dias_baja'] }} días</strong>
      </div>
    </section>

    <section class="signatures" aria-label="Firmas de conformidad">
      <div class="sig-box">
        <div class="sig-title">Firma de la empresa</div>
        <div class="sig-meta">{{ $empresa['razon_social'] }} · CIF {{ $empresa['cif'] }} · Sello y fecha</div>
      </div>
      <div class="sig-box">
        <div class="sig-title">Firma del trabajador</div>
        <div class="sig-meta">{{ $empleado->nombre_completo }} · Recibí y conformidad mensual</div>
      </div>
    </section>

    <p class="legal-foot">
      Conservación obligatoria durante 4 años a disposición de las personas trabajadoras, representantes legales e Inspección de Trabajo y Seguridad Social.
    </p>
  </main>
</body>
</html>
