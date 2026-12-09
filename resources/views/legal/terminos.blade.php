<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Términos y Condiciones | Mister Clima</title>
    <meta name="robots" content="index, follow">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-mrclima-isotipo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="/resources/css/app.css">
    @endif
</head>
<body>
<header class="mc-header">
    <div class="mc-container mc-header-inner">
        <a href="{{ url('/') }}" class="mc-logo">
            <img src="{{ asset('images/logo-mrclima-isotipo.png') }}" alt="Mr. Clima" style="height: 38px; width: auto; object-fit: contain;" onerror="this.style.display='none'">
            Mr.<span>Clima</span>
        </a>
        <a href="{{ url('/') }}" class="mc-nav-link"><i class="fa-solid fa-arrow-left"></i> Volver a la web</a>
    </div>
</header>

<main class="mc-section" style="padding:3rem 0">
    <div class="mc-container" style="max-width:840px">
        <h1>Términos y Condiciones</h1>
        <p style="font-size:.85rem;color:var(--mc-text-muted);margin-bottom:2rem">Última actualización: {{ date('d/m/Y') }}</p>

        <h2 style="margin-top:2rem">1. Datos identificativos del comercio</h2>
        <p>Las presentes condiciones regulan la solicitud de asistencia técnica, la reserva temporal y la compraventa de electrodomésticos a través del sitio web titularidad de:</p>
        <ul style="margin:1rem 0 1rem 1.25rem;list-style:disc;display:flex;flex-direction:column;gap:.5rem">
            <li><strong>Razón social:</strong> Mister Clima S.L.</li>
            <li><strong>CIF:</strong> B53870739</li>
            <li><strong>Taller y tienda física:</strong> Calle Rafael Alberti, 8, 03160 Almoradí (Alicante)</li>
            <li><strong>Horario de atención en taller:</strong> Lunes a Viernes, de 9:30 a 20:00 h</li>
            <li><strong>Contacto directo:</strong> Teléfono <a href="tel:+34965700947">965 70 09 47</a> · WhatsApp <a href="https://wa.me/34685949486" target="_blank" rel="noopener">685 94 94 86</a> · Correo <a href="mailto:info@misterclima.es">info@misterclima.es</a></li>
        </ul>

        <h2 style="margin-top:2rem">2. Características de los productos</h2>
        <p>El catálogo online incluye unidades reacondicionadas revisadas, higienizadas y probadas con carga en nuestro propio taller de Almoradí, así como unidades nuevas cuando así se indique expresamente en su ficha.</p>
        <p>Al tratarse las lavadoras reacondicionadas de <strong>piezas únicas</strong>, la disponibilidad está vinculada en tiempo real a cada unidad concreta del inventario.</p>

        <h2 style="margin-top:2rem">3. Reserva gratuita de 48 horas en tienda</h2>
        <p>El usuario puede bloquear sin coste ni compromiso de compra una unidad disponible durante un plazo máximo de <strong>48 horas</strong> para acudir al taller de Calle Rafael Alberti, 8 (Almoradí) a examinarla en persona.</p>
        <p>Transcurridas las 48 horas sin haberse formalizado la compra, la reserva caduca de forma automática y el aparato vuelve a quedar disponible en el catálogo.</p>

        <h2 style="margin-top:2rem">4. Precios y modalidades de pago</h2>
        <p>Todos los precios publicados en el catálogo se expresan en euros (€) e incluyen el Impuesto sobre el Valor Añadido (IVA) vigente. Para formalizar un pedido online el comprador puede optar entre:</p>
        <ul style="margin:1rem 0 1rem 1.25rem;list-style:disc;display:flex;flex-direction:column;gap:.5rem">
            <li><strong>Pago con tarjeta bancaria:</strong> procesado a través de la pasarela segura Stripe. Durante el proceso de pago la unidad queda bloqueada temporalmente durante 40 minutos hasta la confirmación de la operación.</li>
            <li><strong>Pago contra reembolso:</strong> abono directo en el momento de recibir el electrodoméstico en el domicilio acordado.</li>
        </ul>

        <h2 style="margin-top:2rem">5. Entrega y ámbito de servicio</h2>
        <p>Una vez registrado el pedido, nuestro equipo de taller contacta telefónicamente con el comprador para concretar el día y la franja horaria de entrega en Almoradí y localidades de su zona de cobertura en la Vega Baja (Alicante), o bien su recogida directa en tienda.</p>

        <h2 style="margin-top:2rem">6. Derecho de desistimiento en compras a distancia</h2>
        <p>En las compras formalizadas a distancia a través de la web, el consumidor dispone de un plazo legal de <strong>14 días naturales</strong> desde la recepción del producto para ejercer su derecho de desistimiento sin necesidad de justificación, conforme al Real Decreto Legislativo 1/2007 (Ley General para la Defensa de los Consumidores y Usuarios).</p>
        <p>Para ejercerlo basta con comunicarlo antes de que venza el plazo enviando un correo a <a href="mailto:info@misterclima.es">info@misterclima.es</a> o llamando al <a href="tel:+34965700947">965 70 09 47</a>, debiendo encontrarse el aparato en el mismo estado en que fue entregado.</p>

        <h2 style="margin-top:2rem">7. Garantía y servicio técnico propio</h2>
        <p>Todas las ventas van acompañadas de su correspondiente <strong>factura y garantía por escrito</strong> por el plazo especificado en la ficha de cada electrodoméstico. Cualquier incidencia en periodo de garantía es atendida directamente por el taller de Mister Clima S.L., sin call centers ni intermediarios externos.</p>

        <h2 style="margin-top:2rem">8. Legislación aplicable</h2>
        <p>Las presentes condiciones se rigen por la legislación española. En caso de controversia, las partes se someterán a los Juzgados y Tribunales del domicilio del consumidor o usuario conforme a la normativa vigente.</p>
    </div>
</main>

<footer class="mc-footer" style="padding:1.5rem 0">
    <div class="mc-container" style="text-align:center;font-size:.8rem;color:var(--mc-text-muted)">
        <p>© {{ date('Y') }} Mister Clima S.L. — Todos los derechos reservados. | <a href="{{ url('/terminos') }}" style="color:var(--mc-text-muted)">Términos y Condiciones</a> · <a href="{{ url('/aviso-legal') }}" style="color:var(--mc-text-muted)">Aviso Legal</a> · <a href="{{ url('/privacidad') }}" style="color:var(--mc-text-muted)">Privacidad</a> · <a href="{{ url('/cookies') }}" style="color:var(--mc-text-muted)">Cookies</a></p>
    </div>
</footer>
</body>
</html>
