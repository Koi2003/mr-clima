<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\QrSvgGenerator;
use Tests\TestCase;

class QrSvgGeneratorTest extends TestCase
{
    public function test_genera_svg_valido_y_determinista_para_urls_de_tienda_y_taller(): void
    {
        $svgTienda = QrSvgGenerator::svg('https://misterclima.es/fichar?punto=tienda', 'QR Tienda');
        $svgTaller = QrSvgGenerator::svg('https://misterclima.es/fichar?punto=taller', 'QR Taller');

        $this->assertStringStartsWith('<svg ', $svgTienda);
        $this->assertStringContainsString('viewBox="', $svgTienda);
        $this->assertStringContainsString('<path ', $svgTienda);
        $this->assertStringContainsString('aria-label="QR Tienda"', $svgTienda);
        $this->assertSame($svgTienda, QrSvgGenerator::svg('https://misterclima.es/fichar?punto=tienda', 'QR Tienda'));
        $this->assertNotSame($svgTienda, $svgTaller);
    }
}
