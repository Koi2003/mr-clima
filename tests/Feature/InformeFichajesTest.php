<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\User;
use App\Models\VacacionAusencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InformeFichajesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'email' => 'admin@misterclima.es',
            'password' => bcrypt('SecretAdmin123!'),
        ]);
    }

    public function test_endpoints_de_informes_requieren_autenticacion_admin(): void
    {
        $this->getJson('/api/admin/informes/imprimir?empleado_id=1&mes=2026-11')->assertStatus(401);
        $this->getJson('/api/admin/informes/csv?empleado_id=1&mes=2026-11')->assertStatus(401);
        // Petición directa desde navegador sin cabecera Accept: application/json tampoco debe dar 500
        $this->get('/api/admin/informes/imprimir?empleado_id=1&mes=2026-11')->assertStatus(401);
    }

    public function test_genera_vista_oficial_a4_con_datos_fiscales_jornadas_vacaciones_y_firmas(): void
    {
        Sanctum::actingAs($this->admin);

        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'puesto' => 'Técnico Climatización',
            'pin' => '1234',
            'dias_vacaciones_anuales' => 30,
            'activo' => true,
        ]);

        $empleado->jornadas()->create([
            'fecha' => '2026-11-02',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '15:30:00',
            'minutos_pausa' => 30,
            'minutos_trabajados' => 420,
            'estado' => 'completada',
        ]);

        VacacionAusencia::create([
            'empleado_id' => $empleado->id,
            'tipo' => 'vacaciones',
            'fecha_inicio' => '2026-11-04',
            'fecha_fin' => '2026-11-05',
            'dias_computados' => 2,
            'motivo' => 'Descanso anual',
            'created_by' => $this->admin->id,
        ]);

        $res = $this->get("/api/admin/informes/imprimir?empleado_id={$empleado->id}&mes=2026-11");

        $res->assertStatus(200)
            ->assertSee('Mister Clima S.L.', false)
            ->assertSee('B53870739', false)
            ->assertSee('Calle Rafael Alberti, 8', false)
            ->assertSee('Juan Pérez', false)
            ->assertSee('48123456Q', false)
            ->assertSee('08:00', false)
            ->assertSee('15:30', false)
            ->assertSee('7h 00m', false)
            ->assertSee('Vacaciones', false)
            ->assertSee('Firma de la empresa', false)
            ->assertSee('Firma del trabajador', false);
    }

    public function test_exporta_csv_compatible_con_excel_con_bom_utf8_y_punto_y_coma(): void
    {
        Sanctum::actingAs($this->admin);

        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'puesto' => 'Técnico Climatización',
            'pin' => '1234',
            'dias_vacaciones_anuales' => 30,
            'activo' => true,
        ]);

        $empleado->jornadas()->create([
            'fecha' => '2026-11-02',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '15:30:00',
            'minutos_pausa' => 30,
            'minutos_trabajados' => 420,
            'estado' => 'completada',
        ]);

        VacacionAusencia::create([
            'empleado_id' => $empleado->id,
            'tipo' => 'vacaciones',
            'fecha_inicio' => '2026-11-04',
            'fecha_fin' => '2026-11-05',
            'dias_computados' => 2,
            'motivo' => '=CMD|calc',
            'created_by' => $this->admin->id,
        ]);

        $res = $this->get("/api/admin/informes/csv?empleado_id={$empleado->id}&mes=2026-11");

        $res->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));

        $body = $res->getContent();
        $this->assertNotFalse($body);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString(';', $body);
        $this->assertStringContainsString('B53870739', $body);
        $this->assertStringContainsString('48123456Q', $body);
        $this->assertStringContainsString('2026-11-02', $body);
        $this->assertStringContainsString('08:00', $body);
        $this->assertStringContainsString('15:30', $body);
        $this->assertStringContainsString('420', $body);
        $this->assertStringContainsString('Vacaciones', $body);
        $this->assertStringContainsString("'=CMD|calc", $body);
        $this->assertStringContainsString('TOTAL MES', $body);
    }
}
