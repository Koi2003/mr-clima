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
}
