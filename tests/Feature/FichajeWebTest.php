<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FichajeWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_vista_movil_fichar_responde_200_con_estructura_y_soporte_taller(): void
    {
        $response = $this->get('/fichar');

        $response->assertStatus(200)
            ->assertSee('Control Horario')
            ->assertSee('965 70 09 47')
            ->assertSee('685 94 94 86')
            ->assertSee('INICIAR JORNADA')
            ->assertSee('FINALIZAR JORNADA')
            ->assertDontSee('Control Horario de Técnicos')
            ->assertDontSee('Furgón');
    }

    public function test_vista_movil_fichar_acepta_parametro_punto_qr_valido_e_ignora_invalido(): void
    {
        $this->get('/fichar?punto=tienda')
            ->assertStatus(200)
            ->assertSee('data-punto-qr="tienda"', false);

        $this->get('/fichar?punto=taller')
            ->assertStatus(200)
            ->assertSee('data-punto-qr="taller"', false);

        $this->get('/fichar?punto=inventado')
            ->assertStatus(200)
            ->assertSee('data-punto-qr=""', false);
    }

    public function test_vista_fichar_enlaza_manifest_pwa_service_worker_y_boton_instalacion_oculto(): void
    {
        $response = $this->get('/fichar');

        $response->assertStatus(200)
            ->assertSee('rel="manifest"', false)
            ->assertSee('manifest.json', false)
            ->assertSee('data-sw-url=', false)
            ->assertSee('id="btn-instalar-pwa"', false);

        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('Mr. Clima Fichaje', $manifest['name'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('#BC4A1F', $manifest['theme_color'] ?? null);
        $this->assertSame('#FAF7F3', $manifest['background_color'] ?? null);
        $this->assertNotEmpty($manifest['id'] ?? null);
        $this->assertStringContainsString('fichar', (string) ($manifest['start_url'] ?? ''));
        $this->assertStringContainsString('images/logo-mrclima-isotipo.png', (string) ($manifest['icons'][0]['src'] ?? ''));

        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);
        $swContent = (string) file_get_contents($swPath);
        $this->assertStringContainsString('/api/', $swContent);
    }
}
