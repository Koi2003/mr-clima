# Generador de pantallas de diseño en FigCraft para Mister Clima Fichajes & Vacaciones
$commands = [System.Collections.Generic.List[PSObject]]::new()

function Add-Cmd($cmd, $params) {
    $idx = $commands.Count
    $commands.Add([PSCustomObject]@{
        command = $cmd
        params = $params
    })
    return $idx
}

# 1. Crear documento
$s0 = Add-Cmd "file.new" @{ name = "Mister Clima - Fichajes y Vacaciones Taller" }

# Paleta corporativa (AGENTS.md)
$cBg = "#FAF7F3"
$cPrimary = "#BC4A1F"
$cAccent = "#E06030"
$cText = "#1F1B18"
$cMuted = "#786E65"
$cBorder = "#E7DFD5"
$cCard = "#FFFFFF"
$cGreen = "#2E7D32"
$cGreenBg = "#E8F5E9"
$cAmber = "#D97706"
$cAmberBg = "#FEF3C7"
$cRed = "#DC2626"
$cTeal = "#1F5F63"
$cTealBg = "#E0F2F1"
$cBlue = "#1D4ED8"
$cBlueBg = "#DBEAFE"

# ==============================================================
# PANTALLA 1: ACCESO CON PIN (x: 50, y: 50)
# ==============================================================
$sFrame1 = Add-Cmd "node.create" @{
    type = "frame"
    name = "01 - Acceso con PIN"
    x = 50; y = 50; width = 390; height = 844
    props = @{ fill = $cBg; cornerRadius = 40; clip = $true }
}
$p1 = @{ '$step' = $sFrame1 }

Add-Cmd "node.create" @{ type = "text"; name = "Status Time"; parent = $p1; text = "08:00"; x = 35; y = 20; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Status Icons"; parent = $p1; text = "5G  100%"; x = 305; y = 20; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Logo Badge"; parent = $p1; x = 165; y = 70; width = 60; height = 60; props = @{ fill = $cPrimary; cornerRadius = 18 } }
Add-Cmd "node.create" @{ type = "text"; name = "Logo Icon"; parent = $p1; text = "MC"; x = 177; y = 85; props = @{ fontSize = 22; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Brand Name"; parent = $p1; text = "MISTER CLIMA"; x = 115; y = 142; props = @{ fontSize = 22; fontFamily = "Segoe UI"; fill = $cPrimary } }
Add-Cmd "node.create" @{ type = "text"; name = "Brand Subtitle"; parent = $p1; text = "Control Horario de Técnicos"; x = 112; y = 172; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Worker Card"; parent = $p1; x = 30; y = 215; width = 330; height = 68; props = @{ fill = $cCard; cornerRadius = 18; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Avatar"; parent = $p1; x = 46; y = 227; width = 44; height = 44; props = @{ fill = $cAccent } }
Add-Cmd "node.create" @{ type = "text"; name = "Avatar Initials"; parent = $p1; text = "JP"; x = 59; y = 239; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Worker Name"; parent = $p1; text = "Juan Pérez"; x = 104; y = 228; props = @{ fontSize = 16; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Worker Role"; parent = $p1; text = "Técnico Climatización · Furgón 2"; x = 104; y = 252; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Chevron"; parent = $p1; text = "Cambiar"; x = 295; y = 240; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cPrimary } }

Add-Cmd "node.create" @{ type = "text"; name = "PIN Label"; parent = $p1; text = "Introduce tu PIN personal de 4 dígitos"; x = 75; y = 310; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Dot 1"; parent = $p1; x = 140; y = 345; width = 16; height = 16; props = @{ fill = $cPrimary } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Dot 2"; parent = $p1; x = 170; y = 345; width = 16; height = 16; props = @{ fill = $cPrimary } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Dot 3"; parent = $p1; x = 200; y = 345; width = 16; height = 16; props = @{ stroke = $cPrimary; strokeWeight = 2; fill = "none" } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Dot 4"; parent = $p1; x = 230; y = 345; width = 16; height = 16; props = @{ stroke = $cBorder; strokeWeight = 2; fill = "none" } }

$keys = @(
    @("1", 50, 400), @("2", 160, 400), @("3", 270, 400),
    @("4", 50, 480), @("5", 160, 480), @("6", 270, 480),
    @("7", 50, 560), @("8", 160, 560), @("9", 270, 560),
    @("C", 50, 640), @("0", 160, 640), @("Borrar", 270, 640)
)
foreach ($k in $keys) {
    Add-Cmd "node.create" @{ type = "rectangle"; name = "Key $($k[0])"; parent = $p1; x = $k[1]; y = $k[2]; width = 72; height = 65; props = @{ fill = $cCard; cornerRadius = 18; stroke = $cBorder; strokeWeight = 1 } }
    $tx = $k[1] + 28; $ty = $k[2] + 20; $fs = 22; $fc = $cText
    if ($k[0] -eq "Borrar") { $tx = $k[1] + 16; $fs = 13; $fc = $cMuted }
    if ($k[0] -eq "C") { $tx = $k[1] + 28; $fs = 18; $fc = $cMuted }
    Add-Cmd "node.create" @{ type = "text"; name = "KeyText $($k[0])"; parent = $p1; text = $k[0]; x = $tx; y = $ty; props = @{ fontSize = $fs; fontFamily = "Segoe UI"; fill = $fc } }
}
Add-Cmd "node.create" @{ type = "text"; name = "Footer PIN"; parent = $p1; text = "¿Has olvidado tu PIN? Solicítalo en taller"; x = 80; y = 745; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }


# ==============================================================
# PANTALLA 2: FUERA DE JORNADA (x: 480, y: 50)
# ==============================================================
$sFrame2 = Add-Cmd "node.create" @{
    type = "frame"
    name = "02 - Iniciar Jornada"
    x = 480; y = 50; width = 390; height = 844
    props = @{ fill = $cBg; cornerRadius = 40; clip = $true }
}
$p2 = @{ '$step' = $sFrame2 }

Add-Cmd "node.create" @{ type = "text"; name = "Status Time 2"; parent = $p2; text = "08:02"; x = 35; y = 20; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Status Icons 2"; parent = $p2; text = "5G  99%"; x = 305; y = 20; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Header Avatar 2"; parent = $p2; x = 30; y = 65; width = 44; height = 44; props = @{ fill = $cAccent } }
Add-Cmd "node.create" @{ type = "text"; name = "Avatar Initials 2"; parent = $p2; text = "JP"; x = 43; y = 77; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Header Greeting"; parent = $p2; text = "¡Buenos días, Juan!"; x = 85; y = 66; props = @{ fontSize = 18; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Badge State 2"; parent = $p2; x = 85; y = 92; width = 125; height = 24; props = @{ fill = "#EAE4DC"; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "Badge Text 2"; parent = $p2; text = "FUERA DE TURNO"; x = 97; y = 96; props = @{ fontSize = 10; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Weekly Summary Card"; parent = $p2; x = 30; y = 135; width = 330; height = 80; props = @{ fill = $cCard; cornerRadius = 20; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Summary Title"; parent = $p2; text = "Semana actual (Lunes a Viernes)"; x = 50; y = 150; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Summary Hours"; parent = $p2; text = "32h 15m acumuladas de 40h"; x = 50; y = 172; props = @{ fontSize = 16; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Progress Bg"; parent = $p2; x = 50; y = 196; width = 290; height = 6; props = @{ fill = "#EAE4DC"; cornerRadius = 3 } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Progress Fill"; parent = $p2; x = 50; y = 196; width = 232; height = 6; props = @{ fill = $cGreen; cornerRadius = 3 } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Hero Card 2"; parent = $p2; x = 30; y = 235; width = 330; height = 370; props = @{ fill = $cCard; cornerRadius = 28; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Big Button Outer"; parent = $p2; x = 105; y = 275; width = 180; height = 180; props = @{ fill = $cGreenBg } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Big Button Inner"; parent = $p2; x = 120; y = 290; width = 150; height = 150; props = @{ fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "Big Button Icon"; parent = $p2; text = "▶"; x = 185; y = 335; props = @{ fontSize = 42; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Big Button Label"; parent = $p2; text = "INICIAR JORNADA"; x = 110; y = 475; props = @{ fontSize = 20; fontFamily = "Segoe UI"; fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "Big Button Sub"; parent = $p2; text = "Toca para registrar tu hora de entrada"; x = 88; y = 508; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "GPS Pill"; parent = $p2; x = 55; y = 542; width = 280; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 18 } }
Add-Cmd "node.create" @{ type = "text"; name = "GPS Text"; parent = $p2; text = "📍 GPS listo: Almoradí, Alicante (±4m)"; x = 75; y = 552; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "History Card 2"; parent = $p2; x = 30; y = 625; width = 330; height = 145; props = @{ fill = $cCard; cornerRadius = 20; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Hist Title 2"; parent = $p2; text = "Último registro realizado"; x = 50; y = 642; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Hist Line 1"; parent = $p2; text = "Ayer Jueves: 08:00 a 14:00 (6h 00m)"; x = 50; y = 668; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Hist Line 2"; parent = $p2; text = "Ayer Tarde: 16:00 a 18:30 (2h 30m)"; x = 50; y = 692; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Hist Link"; parent = $p2; text = "Ver informe del mes completo →"; x = 50; y = 730; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cPrimary } }


# ==============================================================
# PANTALLA 3: EN JORNADA (x: 910, y: 50)
# ==============================================================
$sFrame3 = Add-Cmd "node.create" @{
    type = "frame"
    name = "03 - Jornada en Curso"
    x = 910; y = 50; width = 390; height = 844
    props = @{ fill = $cBg; cornerRadius = 40; clip = $true }
}
$p3 = @{ '$step' = $sFrame3 }

Add-Cmd "node.create" @{ type = "text"; name = "Status Time 3"; parent = $p3; text = "11:47"; x = 35; y = 20; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Status Icons 3"; parent = $p3; text = "5G  85%"; x = 305; y = 20; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Header Avatar 3"; parent = $p3; x = 30; y = 65; width = 44; height = 44; props = @{ fill = $cAccent } }
Add-Cmd "node.create" @{ type = "text"; name = "Avatar Initials 3"; parent = $p3; text = "JP"; x = 43; y = 77; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Header Greeting 3"; parent = $p3; text = "Juan Pérez"; x = 85; y = 66; props = @{ fontSize = 18; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Badge State 3"; parent = $p3; x = 85; y = 92; width = 145; height = 24; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "Badge Text 3"; parent = $p3; text = "● EN JORNADA (ACTIVO)"; x = 97; y = 96; props = @{ fontSize = 10; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Timer Card"; parent = $p3; x = 30; y = 135; width = 330; height = 180; props = @{ fill = $cText; cornerRadius = 24 } }
Add-Cmd "node.create" @{ type = "text"; name = "Timer Sub"; parent = $p3; text = "TIEMPO TRABAJADO HOY"; x = 55; y = 158; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = "#A3998E" } }
Add-Cmd "node.create" @{ type = "text"; name = "Timer Digits"; parent = $p3; text = "03:45:12"; x = 55; y = 185; props = @{ fontSize = 46; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Timer Divider"; parent = $p3; x = 55; y = 255; width = 280; height = 1; props = @{ fill = "#3D3833" } }
Add-Cmd "node.create" @{ type = "text"; name = "Timer Entry Detail"; parent = $p3; text = "Entrada: 08:02 en C/ Rafael Alberti, 8"; x = 55; y = 270; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cAccent } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Btn Pausa"; parent = $p3; x = 30; y = 335; width = 330; height = 65; props = @{ fill = $cAmberBg; cornerRadius = 20; stroke = $cAmber; strokeWeight = 1.5 } }
Add-Cmd "node.create" @{ type = "text"; name = "Btn Pausa Text"; parent = $p3; text = "☕  TOMAR PAUSA / DESAYUNO"; x = 75; y = 356; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = $cAmber } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Btn Salida"; parent = $p3; x = 30; y = 420; width = 330; height = 75; props = @{ fill = $cRed; cornerRadius = 22 } }
Add-Cmd "node.create" @{ type = "text"; name = "Btn Salida Text"; parent = $p3; text = "■  FINALIZAR JORNADA"; x = 95; y = 442; props = @{ fontSize = 17; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Btn Salida Sub"; parent = $p3; text = "Registra salida y hora oficial con GPS"; x = 105; y = 468; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = "#FECACA" } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Taller Info Card"; parent = $p3; x = 30; y = 520; width = 330; height = 150; props = @{ fill = $cCard; cornerRadius = 20; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Info Title"; parent = $p3; text = "Información del Técnico"; x = 50; y = 540; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Info DNI"; parent = $p3; text = "DNI: 48******Q · Jornada completa"; x = 50; y = 566; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Info Turno"; parent = $p3; text = "Turno habitual: 08:00 a 14:00 y 16:00 a 18:30"; x = 50; y = 590; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Info Help"; parent = $p3; text = "¿Has fichado por error? Avisa a tu supervisor →"; x = 50; y = 630; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cPrimary } }
Add-Cmd "node.create" @{ type = "text"; name = "Sync Status"; parent = $p3; text = "🟢 Conectado con servidor · Sincronizado"; x = 95; y = 720; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }


# ==============================================================
# PANTALLA 4: MÓVIL EN MODO VACACIONES (x: 1340, y: 50)
# ==============================================================
$sFrame4 = Add-Cmd "node.create" @{
    type = "frame"
    name = "04 - Modo Vacaciones (Móvil)"
    x = 1340; y = 50; width = 390; height = 844
    props = @{ fill = $cBg; cornerRadius = 40; clip = $true }
}
$p4 = @{ '$step' = $sFrame4 }

Add-Cmd "node.create" @{ type = "text"; name = "Status Time 4"; parent = $p4; text = "10:30"; x = 35; y = 20; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Status Icons 4"; parent = $p4; text = "5G  100%"; x = 305; y = 20; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }

# Header Empleado con badge Vacaciones
Add-Cmd "node.create" @{ type = "ellipse"; name = "Avatar 4"; parent = $p4; x = 30; y = 65; width = 44; height = 44; props = @{ fill = $cTeal } }
Add-Cmd "node.create" @{ type = "text"; name = "Avatar Initials 4"; parent = $p4; text = "JP"; x = 43; y = 77; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Header Greeting 4"; parent = $p4; text = "Hola, Juan"; x = 85; y = 66; props = @{ fontSize = 18; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Badge State 4"; parent = $p4; x = 85; y = 92; width = 150; height = 24; props = @{ fill = $cTealBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "Badge Text 4"; parent = $p4; text = "🏖️ DE VACACIONES"; x = 100; y = 96; props = @{ fontSize = 10; fontFamily = "Segoe UI"; fill = $cTeal } }

# Hero Card Vacaciones (Relajante, limpio)
Add-Cmd "node.create" @{ type = "rectangle"; name = "Vacation Hero Card"; parent = $p4; x = 30; y = 135; width = 330; height = 310; props = @{ fill = $cCard; cornerRadius = 28; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Vacation Sun Outer"; parent = $p4; x = 125; y = 165; width = 140; height = 140; props = @{ fill = "#FFF7ED" } }
Add-Cmd "node.create" @{ type = "ellipse"; name = "Vacation Sun Inner"; parent = $p4; x = 145; y = 185; width = 100; height = 100; props = @{ fill = "#FFEDD5" } }
Add-Cmd "node.create" @{ type = "text"; name = "Vacation Icon"; parent = $p4; text = "🏖️"; x = 175; y = 215; props = @{ fontSize = 38 } }
Add-Cmd "node.create" @{ type = "text"; name = "Vacation Title"; parent = $p4; text = "¡Estás de Vacaciones!"; x = 85; y = 325; props = @{ fontSize = 22; fontFamily = "Segoe UI"; fill = $cTeal } }
Add-Cmd "node.create" @{ type = "text"; name = "Vacation Sub"; parent = $p4; text = "Periodo: 10 al 21 de Agosto (10 días laborables)"; x = 50; y = 360; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }

# Pill Aviso Fichaje Desactivado
Add-Cmd "node.create" @{ type = "rectangle"; name = "Vacation Lock Pill"; parent = $p4; x = 55; y = 395; width = 280; height = 36; props = @{ fill = $cTealBg; cornerRadius = 18 } }
Add-Cmd "node.create" @{ type = "text"; name = "Vacation Lock Text"; parent = $p4; text = "✓ Fichaje pausado automáticamente"; x = 75; y = 405; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cTeal } }

# Card Bolsa de Vacaciones 2026
Add-Cmd "node.create" @{ type = "rectangle"; name = "Balance Card"; parent = $p4; x = 30; y = 465; width = 330; height = 160; props = @{ fill = $cCard; cornerRadius = 24; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Balance Title"; parent = $p4; text = "Bolsa Anual de Vacaciones 2026"; x = 50; y = 485; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cText } }

# 3 Mini stats
Add-Cmd "node.create" @{ type = "rectangle"; name = "Stat 1"; parent = $p4; x = 50; y = 520; width = 85; height = 75; props = @{ fill = $cBg; cornerRadius = 16 } }
Add-Cmd "node.create" @{ type = "text"; name = "Stat 1 Num"; parent = $p4; text = "10"; x = 78; y = 535; props = @{ fontSize = 20; fontFamily = "Segoe UI"; fill = $cTeal } }
Add-Cmd "node.create" @{ type = "text"; name = "Stat 1 Lbl"; parent = $p4; text = "Disfrutadas"; x = 58; y = 565; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Stat 2"; parent = $p4; x = 150; y = 520; width = 85; height = 75; props = @{ fill = $cGreenBg; cornerRadius = 16 } }
Add-Cmd "node.create" @{ type = "text"; name = "Stat 2 Num"; parent = $p4; text = "20"; x = 178; y = 535; props = @{ fontSize = 20; fontFamily = "Segoe UI"; fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "Stat 2 Lbl"; parent = $p4; text = "Restantes"; x = 163; y = 565; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Stat 3"; parent = $p4; x = 250; y = 520; width = 85; height = 75; props = @{ fill = $cBg; cornerRadius = 16 } }
Add-Cmd "node.create" @{ type = "text"; name = "Stat 3 Num"; parent = $p4; text = "2"; x = 286; y = 535; props = @{ fontSize = 20; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Stat 3 Lbl"; parent = $p4; text = "Asuntos p."; x = 262; y = 565; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cMuted } }

# Card Regreso al taller
Add-Cmd "node.create" @{ type = "rectangle"; name = "Return Card"; parent = $p4; x = 30; y = 645; width = 330; height = 115; props = @{ fill = $cCard; cornerRadius = 20; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Return Title"; parent = $p4; text = "Próxima incorporación al taller:"; x = 50; y = 665; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Return Date"; parent = $p4; text = "Lunes, 24 de Agosto · 08:00 h"; x = 50; y = 688; props = @{ fontSize = 16; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Return Call"; parent = $p4; text = "Urgencias del taller: 965 70 09 47"; x = 50; y = 720; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cPrimary } }


# ==============================================================
# PANTALLA 5: CUADRANTE DEL TALLER EN /admin (x: 50, y: 950)
# ==============================================================
$sFrame5 = Add-Cmd "node.create" @{
    type = "frame"
    name = "05 - Cuadrante Taller (Admin)"
    x = 50; y = 950; width = 1250; height = 680
    props = @{ fill = "#FFFFFF"; cornerRadius = 24; stroke = $cBorder; strokeWeight = 1; clip = $true }
}
$p5 = @{ '$step' = $sFrame5 }

# Cabecera Panel Admin
Add-Cmd "node.create" @{ type = "rectangle"; name = "Admin Nav Bar"; parent = $p5; x = 0; y = 0; width = 1250; height = 70; props = @{ fill = "#1F1B18" } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Nav Logo"; parent = $p5; x = 30; y = 15; width = 40; height = 40; props = @{ fill = $cPrimary; cornerRadius = 10 } }
Add-Cmd "node.create" @{ type = "text"; name = "Nav Logo Text"; parent = $p5; text = "MC"; x = 38; y = 25; props = @{ fontSize = 16; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "Nav Title"; parent = $p5; text = "Mister Clima S.L.  |  Panel de Administración"; x = 85; y = 26; props = @{ fontSize = 16; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }

# Tabs del Panel
Add-Cmd "node.create" @{ type = "text"; name = "Tab 1"; parent = $p5; text = "Solicitudes"; x = 450; y = 28; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#A3998E" } }
Add-Cmd "node.create" @{ type = "text"; name = "Tab 2"; parent = $p5; text = "Pedidos Lavadoras"; x = 550; y = 28; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#A3998E" } }
Add-Cmd "node.create" @{ type = "text"; name = "Tab 3"; parent = $p5; text = "Fichajes Hoy"; x = 700; y = 28; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#A3998E" } }
Add-Cmd "node.create" @{ type = "rectangle"; name = "Tab 4 Active Bg"; parent = $p5; x = 810; y = 15; width = 185; height = 40; props = @{ fill = $cPrimary; cornerRadius = 10 } }
Add-Cmd "node.create" @{ type = "text"; name = "Tab 4"; parent = $p5; text = "📅 Cuadrante Vacaciones"; x = 825; y = 26; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }

# Subheader: Selector de Mes y Botones
Add-Cmd "node.create" @{ type = "text"; name = "Month Selector"; parent = $p5; text = "◀   Agosto 2026   ▶"; x = 40; y = 98; props = @{ fontSize = 22; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "Sub Cuadrante"; parent = $p5; text = "Organización de turnos y vacaciones de los 4 técnicos del taller"; x = 40; y = 130; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cMuted } }

# Botón "+ Apuntar Vacaciones"
Add-Cmd "node.create" @{ type = "rectangle"; name = "Btn Add Vac"; parent = $p5; x = 870; y = 95; width = 175; height = 44; props = @{ fill = $cPrimary; cornerRadius = 12 } }
Add-Cmd "node.create" @{ type = "text"; name = "Btn Add Vac Text"; parent = $p5; text = "+ Apuntar Vacaciones"; x = 890; y = 107; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }

# Botón "Informe Gestoría PDF"
Add-Cmd "node.create" @{ type = "rectangle"; name = "Btn PDF"; parent = $p5; x = 1060; y = 95; width = 155; height = 44; props = @{ fill = "#FAF7F3"; cornerRadius = 12; stroke = $cBorder; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Btn PDF Text"; parent = $p5; text = "📄 PDF Gestoría"; x = 1085; y = 107; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cText } }

# Leyenda
Add-Cmd "node.create" @{ type = "rectangle"; name = "Leg 1"; parent = $p5; x = 40; y = 165; width = 12; height = 12; props = @{ fill = $cGreen; cornerRadius = 3 } }
Add-Cmd "node.create" @{ type = "text"; name = "Leg 1 T"; parent = $p5; text = "En Taller / Ruta"; x = 58; y = 163; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Leg 2"; parent = $p5; x = 170; y = 165; width = 12; height = 12; props = @{ fill = $cTeal; cornerRadius = 3 } }
Add-Cmd "node.create" @{ type = "text"; name = "Leg 2 T"; parent = $p5; text = "Vacaciones"; x = 188; y = 163; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Leg 3"; parent = $p5; x = 280; y = 165; width = 12; height = 12; props = @{ fill = $cAmber; cornerRadius = 3 } }
Add-Cmd "node.create" @{ type = "text"; name = "Leg 3 T"; parent = $p5; text = "Baja Médica"; x = 298; y = 163; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "Leg 4"; parent = $p5; x = 400; y = 165; width = 12; height = 12; props = @{ fill = "#EAE4DC"; cornerRadius = 3 } }
Add-Cmd "node.create" @{ type = "text"; name = "Leg 4 T"; parent = $p5; text = "Festivo / Fin de Semana"; x = 418; y = 163; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }

# Tabla / Cuadrante
Add-Cmd "node.create" @{ type = "rectangle"; name = "Table Box"; parent = $p5; x = 40; y = 195; width = 1170; height = 370; props = @{ fill = "#FFFFFF"; cornerRadius = 18; stroke = $cBorder; strokeWeight = 1 } }

# Cabecera Tabla
Add-Cmd "node.create" @{ type = "rectangle"; name = "Table Header"; parent = $p5; x = 40; y = 195; width = 1170; height = 45; props = @{ fill = "#FAF7F3"; cornerRadius = 18 } }
Add-Cmd "node.create" @{ type = "text"; name = "Th Empleado"; parent = $p5; text = "TÉCNICO / EMPLEADO"; x = 60; y = 210; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Th Sem 1"; parent = $p5; text = "SEM 1 (3-7 Ago)"; x = 320; y = 210; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Th Sem 2"; parent = $p5; text = "SEM 2 (10-14 Ago)"; x = 480; y = 210; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Th Sem 3"; parent = $p5; text = "SEM 3 (17-21 Ago)"; x = 650; y = 210; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Th Sem 4"; parent = $p5; text = "SEM 4 (24-28 Ago)"; x = 820; y = 210; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }
Add-Cmd "node.create" @{ type = "text"; name = "Th Saldo"; parent = $p5; text = "SALDO RESTANTE"; x = 1020; y = 210; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cMuted } }

# Fila 1: Juan Pérez
Add-Cmd "node.create" @{ type = "ellipse"; name = "R1 Av"; parent = $p5; x = 60; y = 255; width = 36; height = 36; props = @{ fill = $cAccent } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 AvT"; parent = $p5; text = "JP"; x = 70; y = 265; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 Name"; parent = $p5; text = "Juan Pérez"; x = 105; y = 255; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 Sub"; parent = $p5; text = "Ruta 1 · Furgón Grande"; x = 105; y = 275; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cMuted } }
# Semanas Juan
Add-Cmd "node.create" @{ type = "rectangle"; name = "R1 S1"; parent = $p5; x = 310; y = 255; width = 130; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 S1 T"; parent = $p5; text = "● Disponible"; x = 335; y = 265; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R1 S23"; parent = $p5; x = 470; y = 255; width = 310; height = 36; props = @{ fill = $cTealBg; cornerRadius = 8; stroke = $cTeal; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 S23 T"; parent = $p5; text = "🏖️ VACACIONES (10 al 21 Ago · 10 días)"; x = 500; y = 265; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cTeal } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R1 S4"; parent = $p5; x = 810; y = 255; width = 130; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 S4 T"; parent = $p5; text = "● Disponible"; x = 835; y = 265; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "R1 Bal"; parent = $p5; text = "20 días restantes / 30"; x = 1020; y = 265; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cText } }

# Línea divisoria
Add-Cmd "node.create" @{ type = "rectangle"; name = "Div 1"; parent = $p5; x = 40; y = 308; width = 1170; height = 1; props = @{ fill = $cBorder } }

# Fila 2: Pedro Gómez
Add-Cmd "node.create" @{ type = "ellipse"; name = "R2 Av"; parent = $p5; x = 60; y = 325; width = 36; height = 36; props = @{ fill = $cPrimary } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 AvT"; parent = $p5; text = "PG"; x = 69; y = 335; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 Name"; parent = $p5; text = "Pedro Gómez"; x = 105; y = 325; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 Sub"; parent = $p5; text = "Ruta 2 · Climatización"; x = 105; y = 345; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R2 S1"; parent = $p5; x = 310; y = 325; width = 130; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 S1 T"; parent = $p5; text = "● Disponible"; x = 335; y = 335; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R2 S2"; parent = $p5; x = 470; y = 325; width = 130; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 S2 T"; parent = $p5; text = "● Disponible"; x = 495; y = 335; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R2 S3"; parent = $p5; x = 640; y = 325; width = 130; height = 36; props = @{ fill = $cAmberBg; cornerRadius = 8; stroke = $cAmber; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 S3 T"; parent = $p5; text = "🟠 Baja médica (3d)"; x = 650; y = 335; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cAmber } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R2 S4"; parent = $p5; x = 810; y = 325; width = 130; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 S4 T"; parent = $p5; text = "● Disponible"; x = 835; y = 335; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "R2 Bal"; parent = $p5; text = "28 días restantes / 30"; x = 1020; y = 335; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cText } }

# Línea divisoria
Add-Cmd "node.create" @{ type = "rectangle"; name = "Div 2"; parent = $p5; x = 40; y = 378; width = 1170; height = 1; props = @{ fill = $cBorder } }

# Fila 3: Manuel Ruiz
Add-Cmd "node.create" @{ type = "ellipse"; name = "R3 Av"; parent = $p5; x = 60; y = 395; width = 36; height = 36; props = @{ fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "R3 AvT"; parent = $p5; text = "MR"; x = 68; y = 405; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "R3 Name"; parent = $p5; text = "Manuel Ruiz"; x = 105; y = 395; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "R3 Sub"; parent = $p5; text = "Taller Almoradí · Lavadoras"; x = 105; y = 415; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R3 SAll"; parent = $p5; x = 310; y = 395; width = 630; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R3 SAll T"; parent = $p5; text = "● Todo el mes en taller (Disponible sin incidencias)"; x = 470; y = 405; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "R3 Bal"; parent = $p5; text = "15 días restantes / 30"; x = 1020; y = 405; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cText } }

# Línea divisoria
Add-Cmd "node.create" @{ type = "rectangle"; name = "Div 3"; parent = $p5; x = 40; y = 448; width = 1170; height = 1; props = @{ fill = $cBorder } }

# Fila 4: Antonio Gil
Add-Cmd "node.create" @{ type = "ellipse"; name = "R4 Av"; parent = $p5; x = 60; y = 465; width = 36; height = 36; props = @{ fill = "#7C3AED" } }
Add-Cmd "node.create" @{ type = "text"; name = "R4 AvT"; parent = $p5; text = "AG"; x = 69; y = 475; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = "#FFFFFF" } }
Add-Cmd "node.create" @{ type = "text"; name = "R4 Name"; parent = $p5; text = "Antonio Gil"; x = 105; y = 465; props = @{ fontSize = 15; fontFamily = "Segoe UI"; fill = $cText } }
Add-Cmd "node.create" @{ type = "text"; name = "R4 Sub"; parent = $p5; text = "Instalador / Apoyo Taller"; x = 105; y = 485; props = @{ fontSize = 11; fontFamily = "Segoe UI"; fill = $cMuted } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R4 S13"; parent = $p5; x = 310; y = 465; width = 480; height = 36; props = @{ fill = $cGreenBg; cornerRadius = 8 } }
Add-Cmd "node.create" @{ type = "text"; name = "R4 S13 T"; parent = $p5; text = "● Disponible (Semanas 1, 2 y 3)"; x = 440; y = 475; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cGreen } }

Add-Cmd "node.create" @{ type = "rectangle"; name = "R4 S4"; parent = $p5; x = 810; y = 465; width = 130; height = 36; props = @{ fill = $cTealBg; cornerRadius = 8; stroke = $cTeal; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "R4 S4 T"; parent = $p5; text = "🏖️ Vacaciones (5d)"; x = 825; y = 475; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cTeal } }
Add-Cmd "node.create" @{ type = "text"; name = "R4 Bal"; parent = $p5; text = "25 días restantes / 30"; x = 1020; y = 475; props = @{ fontSize = 13; fontFamily = "Segoe UI"; fill = $cText } }

# Card de Cobertura Inteligente en el pie
Add-Cmd "node.create" @{ type = "rectangle"; name = "Coverage Box"; parent = $p5; x = 40; y = 590; width = 1170; height = 65; props = @{ fill = $cGreenBg; cornerRadius = 14; stroke = "#C8E6C9"; strokeWeight = 1 } }
Add-Cmd "node.create" @{ type = "text"; name = "Cov Icon"; parent = $p5; text = "✅  COBERTURA DEL TALLER GARANTIZADA"; x = 65; y = 605; props = @{ fontSize = 14; fontFamily = "Segoe UI"; fill = $cGreen } }
Add-Cmd "node.create" @{ type = "text"; name = "Cov Desc"; parent = $p5; text = "No hay solapamientos críticos en Agosto: siempre hay un mínimo de 3 operarios activos cubriendo las rutas y el taller de Almoradí."; x = 65; y = 627; props = @{ fontSize = 12; fontFamily = "Segoe UI"; fill = $cText } }

# Guardar fichero .figcraft
Add-Cmd "file.saveAs" @{ path = "c:\\xampp\\htdocs\\Misclim\\docs\\designs\\misterclima-fichajes.figcraft" }

# Guardar JSON y ejecutar
$jsonContent = ConvertTo-Json -Depth 10 $commands
$utf8NoBom = New-Object System.Text.UTF8Encoding $false
$scriptPath = "$env:TEMP\generate_misterclima_figcraft.json"
[System.IO.File]::WriteAllText($scriptPath, $jsonContent, $utf8NoBom)
Write-Output "Script generado con $($commands.Count) comandos."
