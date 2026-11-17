<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditoriaFichaje;
use App\Models\Empleado;
use App\Models\User;
use App\Models\VacacionAusencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminControlHorarioTest extends TestCase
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_rutas_admin_control_horario_requieren_autenticacion(): void
    {
        $this->getJson('/api/admin/empleados')->assertStatus(401);
        $this->getJson('/api/admin/cuadrante?mes=2026-11')->assertStatus(401);
        $this->postJson('/api/admin/vacaciones', [])->assertStatus(401);
        $this->getJson('/api/admin/carteles-qr')->assertStatus(401);
    }

    public function test_admin_puede_crear_listar_y_editar_empleados_incluyendo_horarios_y_pin(): void
    {
        Sanctum::actingAs($this->admin);

        $crear = $this->postJson('/api/admin/empleados', [
            'nombre' => 'Lucía',
            'apellidos' => 'Navarro',
            'dni' => '48111222D',
            'telefono' => '685949486',
            'puesto' => 'Tienda y Atención',
            'pin' => '1234',
            'dias_vacaciones_anuales' => 30,
            'hora_entrada_habitual' => '08:30',
            'hora_salida_habitual' => '14:30',
        ]);

        $crear->assertStatus(201)
            ->assertJsonPath('data.nombre', 'Lucía')
            ->assertJsonPath('data.hora_entrada_habitual', '08:30')
            ->assertJsonPath('data.hora_salida_habitual', '14:30');

        $empleadoId = $crear->json('data.id');
        $empleado = Empleado::findOrFail($empleadoId);
        $tokenPrevio = $empleado->generarApiToken();
        $this->assertNotNull(Empleado::porToken($tokenPrevio));

        $listado = $this->getJson('/api/admin/empleados');
        $listado->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $fila = $listado->json('data.0');
        $this->assertArrayNotHasKey('pin_hash', $fila);
        $this->assertArrayNotHasKey('api_token', $fila);

        // Actualizar puesto, horarios, PIN y desactivar (debe revocar sesión móvil)
        $editar = $this->patchJson("/api/admin/empleados/{$empleadoId}", [
            'puesto' => 'Administración Tienda',
            'hora_salida_habitual' => '15:00',
            'pin' => '5678',
            'activo' => false,
        ]);

        $editar->assertStatus(200)
            ->assertJsonPath('data.puesto', 'Administración Tienda')
            ->assertJsonPath('data.hora_salida_habitual', '15:00')
            ->assertJsonPath('data.activo', false);

        $empleado->refresh();
        $this->assertTrue($empleado->verificarPin('5678'));
        $this->assertNull($empleado->api_token);
        $this->assertNull(Empleado::porToken($tokenPrevio));
    }

    public function test_admin_obtiene_cuadrante_mensual_estado_en_vivo_y_alerta_abierta_tras_hora(): void
    {
        Sanctum::actingAs($this->admin);
        Carbon::setTestNow('2026-11-17 16:45:00');

        $empleado = Empleado::create([
            'nombre' => 'Pedro',
            'apellidos' => 'Gómez',
            'dni' => '48234567A',
            'telefono' => '685949487',
            'puesto' => 'Taller Lavadoras',
            'pin' => '1234',
            'hora_entrada_habitual' => '08:00:00',
            'hora_salida_habitual' => '15:00:00',
            'activo' => true,
        ]);

        $jornadaHoy = $empleado->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '08:00:00',
            'estado' => 'en_curso',
        ]);
        $jornadaHoy->fichajes()->create([
            'empleado_id' => $empleado->id,
            'tipo' => 'entrada',
            'fecha_hora_servidor' => '2026-11-17 08:00:00',
            'latitud' => 38.0772,
            'longitud' => -0.7931,
            'gps_estado' => 'ok',
            'origen' => 'app_movil',
        ]);

        // Jornada de ayer pendiente de revisión
        $empleado->jornadas()->create([
            'fecha' => '2026-11-16',
            'hora_entrada' => '08:05:00',
            'estado' => 'pendiente_revision',
        ]);

        $res = $this->getJson('/api/admin/cuadrante?mes=2026-11');

        $res->assertStatus(200)
            ->assertJsonPath('mes', '2026-11')
            ->assertJsonPath('dias_en_mes', 30)
            ->assertJsonPath('hoy_en_vivo.0.estado_hoy', 'en_curso')
            ->assertJsonPath('hoy_en_vivo.0.abierta_tras_hora', true)
            ->assertJsonPath('hoy_en_vivo.0.gps_entrada.latitud', 38.0772)
            ->assertJsonCount(1, 'pendientes_revision')
            ->assertJsonCount(30, 'empleados_cuadrante.0.dias');
    }

    public function test_admin_registra_y_elimina_vacaciones_e_impide_solapamientos(): void
    {
        Sanctum::actingAs($this->admin);

        $empleado = Empleado::create([
            'nombre' => 'Manuel',
            'apellidos' => 'Ruiz',
            'dni' => '48345678B',
            'pin' => '1234',
            'dias_vacaciones_anuales' => 30,
            'activo' => true,
        ]);

        $creada = $this->postJson('/api/admin/vacaciones', [
            'empleado_id' => $empleado->id,
            'tipo' => 'vacaciones',
            'fecha_inicio' => '2026-11-18',
            'fecha_fin' => '2026-11-20',
            'motivo' => 'Descanso acordado',
        ]);

        $creada->assertStatus(201)
            ->assertJsonPath('data.dias_computados', 3);

        $vacId = $creada->json('data.id');

        // Intento solapado
        $this->postJson('/api/admin/vacaciones', [
            'empleado_id' => $empleado->id,
            'tipo' => 'asuntos_propios',
            'fecha_inicio' => '2026-11-19',
            'fecha_fin' => '2026-11-22',
        ])->assertStatus(409);

        $this->deleteJson("/api/admin/vacaciones/{$vacId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('vacaciones_ausencias', ['id' => $vacId]);
    }

    public function test_admin_corrige_jornada_con_auditoria_obligatoria(): void
    {
        Sanctum::actingAs($this->admin);

        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'pin' => '1234',
            'activo' => true,
        ]);

        $jornada = $empleado->jornadas()->create([
            'fecha' => '2026-11-16',
            'hora_entrada' => '08:00:00',
            'estado' => 'pendiente_revision',
        ]);

        // Sin motivo de justificación -> 422
        $this->putJson("/api/admin/jornadas/{$jornada->id}/corregir", [
            'hora_entrada' => '08:00',
            'hora_salida' => '15:30',
            'minutos_pausa' => 30,
        ])->assertStatus(422);

        $res = $this->putJson("/api/admin/jornadas/{$jornada->id}/corregir", [
            'hora_entrada' => '08:00',
            'hora_salida' => '15:30',
            'minutos_pausa' => 30,
            'motivo_justificacion' => 'Olvidó fichar salida al terminar en taller',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.minutos_trabajados', 420);

        $this->assertGreaterThanOrEqual(1, AuditoriaFichaje::where('jornada_id', $jornada->id)->count());
    }

    public function test_admin_descarga_vista_imprimible_de_carteles_qr(): void
    {
        Sanctum::actingAs($this->admin);

        $res = $this->get('/api/admin/carteles-qr');

        $res->assertStatus(200)
            ->assertSee('<svg', false)
            ->assertSee('?punto=tienda', false)
            ->assertSee('?punto=taller', false);
    }
}
