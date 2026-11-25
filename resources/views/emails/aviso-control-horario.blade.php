{{-- =====================================================================
     Aviso de control horario al taller (16:30 aviso / 22:00 paso a revisión).
     Estilos inline con '#' obligatorio en cada color hex (invariante #18)
     y paleta cálida de marca sin degradados.
     ===================================================================== --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
</head>
<body style="margin:0; padding:0; background:#FAF7F3; font-family: Arial, Helvetica, sans-serif;">

    <div style="max-width:600px; margin:0 auto; padding:24px 16px;">

        {{-- Cabecera --}}
        <div style="background:#BC4A1F; color:#FFFFFF; border-radius:8px 8px 0 0; padding:16px 24px;">
            <h1 style="margin:0; font-size:18px; line-height:1.3;">{{ $titulo }}</h1>
        </div>

        {{-- Cuerpo --}}
        <div style="background:#FFFFFF; border:1px solid #E4DAD0; border-top:0; padding:24px;">

            <p style="margin:0 0 16px; font-size:14px; line-height:1.5; color:#57504A;">
                {{ $introduccion }}
            </p>

            <table style="width:100%; border-collapse:collapse; font-size:13px; margin-bottom:20px;">
                <thead>
                    <tr style="background:#F3EDE6; border-bottom:1px solid #E4DAD0;">
                        <th style="padding:8px 10px; text-align:left; color:#57504A;">Empleado</th>
                        <th style="padding:8px 10px; text-align:left; color:#57504A;">Fecha</th>
                        <th style="padding:8px 10px; text-align:left; color:#57504A;">Entrada</th>
                        <th style="padding:8px 10px; text-align:left; color:#57504A;">Situación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $fila)
                        <tr style="border-top:1px solid #E4DAD0;">
                            <td style="padding:9px 10px; color:#1F1B18; font-weight:bold;">{{ $fila['empleado'] }}</td>
                            <td style="padding:9px 10px; color:#57504A;">{{ $fila['fecha'] }}</td>
                            <td style="padding:9px 10px; color:#1F1B18;">{{ $fila['hora_entrada'] }}</td>
                            <td style="padding:9px 10px; color:#57504A;">
                                <strong style="color:#1F1B18;">{{ $fila['estado'] }}</strong>
                                @if ($fila['detalle'] !== '')
                                    <br><span style="font-size:12px; color:#8A8079;">{{ $fila['detalle'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="text-align:left;">
                <a href="{{ $urlPanel }}" style="display:inline-block; background:#BC4A1F; color:#FFFFFF; text-decoration:none; font-size:14px; font-weight:bold; padding:10px 18px; border-radius:6px;">
                    Revisar en el panel de administración
                </a>
            </div>

        </div>

        {{-- Pie --}}
        <div style="background:#F3EDE6; border:1px solid #E4DAD0; border-top:0; border-radius:0 0 8px 8px; padding:12px 24px;">
            <p style="margin:0; font-size:12px; color:#8A8079;">
                Aviso automático de Control Horario — Mister Clima S.L.
            </p>
        </div>

    </div>

</body>
</html>
