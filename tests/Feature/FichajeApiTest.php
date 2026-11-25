<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\VacacionAusencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FichajeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_lista_empleados_activos_sin_exponer_datos_sensibles(): void
    {
        $juan = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'puesto' => 'Técnico Ruta 1',
            'pin' => '1234',
            'activo' => true,
        ]);
        $juan->registrarCredencialBiometrica('cred-juan-12345');

        Empleado::create([
            'nombre' => 'Pedro',
            'apellidos' => 'Gómez',
            'dni' => '48234567A',
            'puesto' => 'Técnico Ruta 2',
            'pin' => '4321',
            'activo' => true,
        ]);

        Empleado::create([
            'nombre' => 'Antiguo',
            'apellidos' => 'Baja',
            'dni' => '48999999Z',
            'puesto' => 'Ex Técnico',
            'pin' => '9999',
            'activo' => false,
        ]);

        $response = $this->getJson('/api/fichajes/empleados');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $data = $response->json('data');
        $this->assertSame('Juan', $data[0]['nombre']);
        $this->assertSame('Juan Pérez', $data[0]['nombre_completo']);
        $this->assertSame('JP', $data[0]['iniciales']);
        $this->assertTrue($data[0]['tiene_biometria']);
        $this->assertFalse($data[1]['tiene_biometria']);

        foreach ($data as $item) {
            $this->assertArrayNotHasKey('dni', $item);
            $this->assertArrayNotHasKey('pin_hash', $item);
            $this->assertArrayNotHasKey('api_token', $item);
            $this->assertArrayNotHasKey('webauthn_credential_id', $item);
        }
    }

    public function test_login_con_pin_correcto_devuelve_token_y_falla_con_pin_erroneo_o_inactivo(): void
    {
        $activo = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'pin' => '1234',
            'activo' => true,
        ]);

        $inactivo = Empleado::create([
            'nombre' => 'Baja',
            'apellidos' => 'Taller',
            'dni' => '48000000B',
            'pin' => '1234',
            'activo' => false,
        ]);

        $this->postJson('/api/fichajes/login', [
            'empleado_id' => $activo->id,
            'pin' => '1234',
        ])->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'empleado' => ['id', 'nombre', 'apellidos', 'nombre_completo', 'puesto', 'tiene_biometria'],
            ]);

        $this->postJson('/api/fichajes/login', [
            'empleado_id' => $activo->id,
            'pin' => '9999',
        ])->assertStatus(422);

        $this->postJson('/api/fichajes/login', [
            'empleado_id' => $inactivo->id,
            'pin' => '1234',
        ])->assertStatus(422);
    }

    public function test_registro_y_login_biometrico_funcionan_correctamente(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Pedro',
            'apellidos' => 'Gómez',
            'dni' => '48234567A',
            'pin' => '4321',
            'activo' => true,
        ]);

        $token = $empleado->generarApiToken();

        $this->withToken($token)
            ->postJson('/api/fichajes/biometria/registrar', [
                'credential_id' => 'cred-android-xyz987',
            ])
            ->assertStatus(200)
            ->assertJsonPath('tiene_biometria', true);

        $this->postJson('/api/fichajes/biometria/login', [
            'empleado_id' => $empleado->id,
            'credential_id' => 'cred-android-xyz987',
        ])->assertStatus(200)
            ->assertJsonStructure(['token', 'empleado']);

        $this->postJson('/api/fichajes/biometria/login', [
            'empleado_id' => $empleado->id,
            'credential_id' => 'cred-falsa-000000',
        ])->assertStatus(422);
    }

    public function test_ciclo_completo_de_jornada_con_pausa_y_calculo_de_minutos(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Manuel',
            'apellidos' => 'Ruiz',
            'dni' => '48345678B',
            'pin' => '5678',
            'activo' => true,
        ]);
        $token = $empleado->generarApiToken();

        // 08:00 Entrada
        Carbon::setTestNow('2026-11-16 08:00:00');
        $this->withToken($token)
            ->postJson('/api/fichajes', [
                'tipo' => 'entrada',
                'latitud' => 38.0772,
                'longitud' => -0.7931,
                'precision_gps' => 4.2,
                'gps_estado' => 'ok',
            ])
            ->assertStatus(201)
            ->assertJsonPath('jornada.estado', 'en_curso');

        // Consulta en vivo con microsegundos reales tras iniciar jornada (regresión Carbon 3 float)
        Carbon::setTestNow('2026-11-16 08:01:05.432100');
        $this->withToken($token)
            ->getJson('/api/fichajes/estado')
            ->assertStatus(200)
            ->assertJsonPath('estado_actual', 'en_curso')
            ->assertJsonPath('segundos_trabajados_hoy', 65);

        // 14:00 Inicio pausa
        Carbon::setTestNow('2026-11-16 14:00:00');
        $this->withToken($token)
            ->postJson('/api/fichajes', [
                'tipo' => 'pausa_inicio',
                'gps_estado' => 'ok',
            ])
            ->assertStatus(201)
            ->assertJsonPath('jornada.estado', 'en_pausa');

        Carbon::setTestNow('2026-11-16 14:10:00.789000');
        $this->withToken($token)
            ->getJson('/api/fichajes/estado')
            ->assertStatus(200)
            ->assertJsonPath('estado_actual', 'en_pausa')
            ->assertJsonPath('segundos_trabajados_hoy', 21600);

        // 14:30 Fin pausa
        Carbon::setTestNow('2026-11-16 14:30:00');
        $this->withToken($token)
            ->postJson('/api/fichajes', [
                'tipo' => 'pausa_fin',
                'gps_estado' => 'ok',
            ])
            ->assertStatus(201)
            ->assertJsonPath('jornada.estado', 'en_curso')
            ->assertJsonPath('jornada.minutos_pausa', 30);

        // 16:30 Salida -> 8h 30m brutos - 30m pausa = 480m netos
        Carbon::setTestNow('2026-11-16 16:30:00');
        $this->withToken($token)
            ->postJson('/api/fichajes', [
                'tipo' => 'salida',
                'gps_estado' => 'ok',
            ])
            ->assertStatus(201)
            ->assertJsonPath('jornada.estado', 'completada')
            ->assertJsonPath('jornada.minutos_pausa', 30)
            ->assertJsonPath('jornada.minutos_trabajados', 480);

        $this->withToken($token)
            ->getJson('/api/fichajes/estado')
            ->assertStatus(200)
            ->assertJsonPath('estado_actual', 'completada')
            ->assertJsonPath('segundos_trabajados_hoy', 28800);
    }

    public function test_rechaza_transiciones_de_estado_invalidas_con_409(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Antonio',
            'apellidos' => 'Gil',
            'dni' => '48456789C',
            'pin' => '9999',
            'activo' => true,
        ]);
        $token = $empleado->generarApiToken();

        Carbon::setTestNow('2026-11-16 08:00:00');

        // Sin entrada previa
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'pausa_inicio'])->assertStatus(409);
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'salida'])->assertStatus(409);

        // Entrada válida
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'entrada'])->assertStatus(201);

        // Doble entrada el mismo día y pausa_fin sin pausa activa
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'entrada'])->assertStatus(409);
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'pausa_fin'])->assertStatus(409);

        // Salida válida
        Carbon::setTestNow('2026-11-16 16:00:00');
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'salida'])->assertStatus(201);

        // Reabrir tras completar la jornada
        $this->withToken($token)->postJson('/api/fichajes', ['tipo' => 'entrada'])->assertStatus(409);
    }

    public function test_permite_fichar_en_modo_flexible_sin_cobertura_gps(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'pin' => '1234',
            'activo' => true,
        ]);
        $token = $empleado->generarApiToken();

        Carbon::setTestNow('2026-11-16 08:05:00');

        $this->withToken($token)
            ->postJson('/api/fichajes', [
                'tipo' => 'entrada',
                'gps_estado' => 'sin_cobertura',
                'latitud' => null,
                'longitud' => null,
            ])
            ->assertStatus(201)
            ->assertJsonPath('fichaje.gps_estado', 'sin_cobertura');
    }

    public function test_bloquea_fichaje_y_muestra_modo_vacaciones_si_empleado_esta_de_vacaciones(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'pin' => '1234',
            'dias_vacaciones_anuales' => 30,
            'activo' => true,
        ]);
        $token = $empleado->generarApiToken();

        VacacionAusencia::create([
            'empleado_id' => $empleado->id,
            'tipo' => 'vacaciones',
            'fecha_inicio' => '2026-08-10',
            'fecha_fin' => '2026-08-21',
            'dias_computados' => 10,
            'motivo' => 'Vacaciones de verano',
        ]);

        Carbon::setTestNow('2026-08-15 09:00:00');

        $this->withToken($token)
            ->getJson('/api/fichajes/estado')
            ->assertStatus(200)
            ->assertJsonPath('estado_actual', 'vacaciones')
            ->assertJsonPath('bolsa_vacaciones.dias_totales', 30)
            ->assertJsonPath('bolsa_vacaciones.dias_disfrutados', 10)
            ->assertJsonPath('bolsa_vacaciones.dias_restantes', 20);

        $this->withToken($token)
            ->postJson('/api/fichajes', ['tipo' => 'entrada'])
            ->assertStatus(409);
    }

    public function test_estado_devuelve_horario_habitual_y_registra_punto_qr(): void
    {
        $conHorario = Empleado::create([
            'nombre' => 'Lucía',
            'apellidos' => 'Navarro',
            'dni' => '48111222D',
            'puesto' => 'Tienda y Atención',
            'pin' => '1234',
            'hora_entrada_habitual' => '09:00:00',
            'hora_salida_habitual' => '14:30:00',
            'activo' => true,
        ]);
        $tokenConHorario = $conHorario->generarApiToken();

        $sinHorario = Empleado::create([
            'nombre' => 'Raúl',
            'apellidos' => 'Ortega',
            'dni' => '48333444E',
            'puesto' => 'Taller Lavadoras',
            'pin' => '4321',
            'activo' => true,
        ]);
        $tokenSinHorario = $sinHorario->generarApiToken();

        Carbon::setTestNow('2026-11-17 09:02:00');

        $this->withToken($tokenConHorario)
            ->getJson('/api/fichajes/estado')
            ->assertStatus(200)
            ->assertJsonPath('horario_habitual.hora_entrada', '09:00')
            ->assertJsonPath('horario_habitual.hora_salida', '14:30')
            ->assertJsonPath('resumen_semanal.minutos_objetivo', 1650);

        $this->withToken($tokenSinHorario)
            ->getJson('/api/fichajes/estado')
            ->assertStatus(200)
            ->assertJsonPath('horario_habitual.hora_entrada', null)
            ->assertJsonPath('horario_habitual.hora_salida', null)
            ->assertJsonPath('resumen_semanal.minutos_objetivo', 2400);

        $this->withToken($tokenConHorario)
            ->postJson('/api/fichajes', [
                'tipo' => 'entrada',
                'punto_qr' => 'tienda',
                'notas' => 'Puerta principal',
            ])
            ->assertStatus(201)
            ->assertJsonPath('fichaje.notas', 'QR Tienda — Puerta principal');

        $this->withToken($tokenSinHorario)
            ->postJson('/api/fichajes', [
                'tipo' => 'entrada',
                'punto_qr' => 'taller',
            ])
            ->assertStatus(201)
            ->assertJsonPath('fichaje.notas', 'QR Taller');
    }
}
