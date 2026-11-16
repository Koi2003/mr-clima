<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditoriaFichaje;
use App\Models\Empleado;
use App\Models\User;
use App\Models\VacacionAusencia;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelosFichajeTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_empleado_valida_pin_y_protege_credenciales(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'telefono' => '685949486',
            'puesto' => 'Técnico Climatización Ruta 1',
            'pin' => '1234',
            'pin_hash' => 'intento_masivo_hash',
            'api_token' => 'intento_masivo_token',
            'webauthn_credential_id' => 'intento_masivo_credencial',
            'dias_vacaciones_anuales' => 30,
            'activo' => true,
        ]);

        $this->assertNotNull($empleado->id);
        $this->assertTrue($empleado->verificarPin('1234'));
        $this->assertFalse($empleado->verificarPin('0000'));
        $this->assertNotEquals('1234', $empleado->pin_hash);
        $this->assertNotEquals('intento_masivo_hash', $empleado->pin_hash);
        $this->assertNull($empleado->api_token);
        $this->assertNull($empleado->webauthn_credential_id);

        // El token en claro devuelto debe almacenarse hasheado con SHA-256 en BD.
        $plainToken = $empleado->generarApiToken();
        $empleado->refresh();
        $this->assertNotSame($plainToken, $empleado->api_token);
        $this->assertSame(hash('sha256', $plainToken), $empleado->api_token);

        $encontrado = Empleado::porToken($plainToken);
        $this->assertNotNull($encontrado);
        $this->assertSame($empleado->id, $encontrado->id);
        $this->assertNull(Empleado::porToken('token-invalido'));
        $this->assertNull(Empleado::porToken(null));

        $empleado->registrarCredencialBiometrica('cred-webauthn-123');
        $empleado->refresh();
        $this->assertSame(hash('sha256', 'cred-webauthn-123'), $empleado->webauthn_credential_id);
        $this->assertTrue($empleado->verificarCredencialBiometrica('cred-webauthn-123'));
        $this->assertFalse($empleado->verificarCredencialBiometrica('cred-falsa'));
    }

    public function test_recalcular_minutos_calcula_pausas_y_trabajo_neto(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Pedro',
            'apellidos' => 'Gómez',
            'dni' => '48234567A',
            'pin' => '4321',
        ]);

        $jornada = $empleado->jornadas()->create([
            'fecha' => '2026-11-13',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '16:30:00',
            'estado' => 'completada',
        ]);

        $jornada->fichajes()->createMany([
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'entrada',
                'fecha_hora_servidor' => '2026-11-13 08:00:00',
                'latitud' => 38.077200,
                'longitud' => -0.793100,
                'precision_gps' => 4.5,
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'pausa_inicio',
                'fecha_hora_servidor' => '2026-11-13 14:00:00',
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'pausa_fin',
                'fecha_hora_servidor' => '2026-11-13 14:30:00',
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'salida',
                'fecha_hora_servidor' => '2026-11-13 16:30:00',
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
        ]);

        $jornada->recalcularMinutos();
        $jornada->refresh();

        $this->assertCount(4, $jornada->fichajes);
        $this->assertSame(30, $jornada->minutos_pausa);
        $this->assertSame(480, $jornada->minutos_trabajados);
    }

    public function test_recalcular_minutos_cierra_pausa_abierta_en_salida(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Luis',
            'apellidos' => 'Martínez',
            'dni' => '48999888Z',
            'pin' => '2468',
        ]);

        $jornada = $empleado->jornadas()->create([
            'fecha' => '2026-11-13',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '15:00:00',
            'estado' => 'completada',
        ]);

        $jornada->fichajes()->createMany([
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'entrada',
                'fecha_hora_servidor' => '2026-11-13 08:00:00',
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'pausa_inicio',
                'fecha_hora_servidor' => '2026-11-13 14:00:00',
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
            [
                'empleado_id' => $empleado->id,
                'tipo' => 'salida',
                'fecha_hora_servidor' => '2026-11-13 15:00:00',
                'gps_estado' => 'ok',
                'origen' => 'app_movil',
            ],
        ]);

        $jornada->recalcularMinutos();
        $jornada->refresh();

        $this->assertSame(60, $jornada->minutos_pausa);
        $this->assertSame(360, $jornada->minutos_trabajados);
    }

    public function test_recalcular_minutos_devuelve_cero_si_horas_invertidas(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Carlos',
            'apellidos' => 'Sánchez',
            'dni' => '48777666X',
            'pin' => '1357',
        ]);

        $jornada = $empleado->jornadas()->create([
            'fecha' => '2026-11-13',
            'hora_entrada' => '16:00:00',
            'hora_salida' => '08:00:00',
            'estado' => 'completada',
        ]);

        $jornada->recalcularMinutos();
        $this->assertSame(0, $jornada->fresh()->minutos_trabajados);
    }

    public function test_impide_dos_jornadas_en_el_mismo_dia_para_un_empleado(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Elena',
            'apellidos' => 'López',
            'dni' => '48555444M',
            'pin' => '1111',
        ]);

        $empleado->jornadas()->create([
            'fecha' => '2026-11-13',
            'hora_entrada' => '08:00:00',
            'estado' => 'en_curso',
        ]);

        $this->expectException(QueryException::class);

        $empleado->jornadas()->create([
            'fecha' => '2026-11-13',
            'hora_entrada' => '08:05:00',
            'estado' => 'en_curso',
        ]);
    }

    public function test_registra_vacaciones_y_consulta_en_fecha(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Manuel',
            'apellidos' => 'Ruiz',
            'dni' => '48345678B',
            'pin' => '5678',
            'dias_vacaciones_anuales' => 30,
        ]);

        $vacacion = VacacionAusencia::create([
            'empleado_id' => $empleado->id,
            'tipo' => 'vacaciones',
            'fecha_inicio' => '2026-08-10',
            'fecha_fin' => '2026-08-21',
            'dias_computados' => 10,
            'motivo' => 'Vacaciones de verano',
        ]);

        $this->assertCount(1, $empleado->vacaciones);
        $this->assertSame('Manuel', $vacacion->empleado->nombre);
        $this->assertNotNull($empleado->vacacionEnFecha('2026-08-15'));
        $this->assertNull($empleado->vacacionEnFecha('2026-09-01'));
    }

    public function test_registra_auditoria_de_modificaciones(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Antonio',
            'apellidos' => 'Gil',
            'dni' => '48456789C',
            'pin' => '9999',
        ]);

        $jornada = $empleado->jornadas()->create([
            'fecha' => '2026-11-12',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '18:00:00',
            'estado' => 'completada',
        ]);

        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_test@misterclima.es',
            'password' => bcrypt('password'),
        ]);

        $auditoria = AuditoriaFichaje::create([
            'jornada_id' => $jornada->id,
            'admin_user_id' => $admin->id,
            'campo_modificado' => 'hora_salida',
            'valor_anterior' => '18:00:00',
            'valor_nuevo' => '18:30:00',
            'motivo_justificacion' => 'Aviso de olvido al terminar guardia en taller',
        ]);

        $this->assertCount(1, $jornada->auditorias);
        $this->assertSame('admin_test@misterclima.es', $auditoria->admin->email);
    }
}
