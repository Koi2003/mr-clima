<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditoriaFichaje;
use App\Models\Empleado;
use App\Models\Fichaje;
use App\Models\Jornada;
use App\Models\User;
use App\Models\VacacionAusencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelosFichajeTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_empleado_y_valida_pin_correctamente(): void
    {
        $empleado = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '48123456Q',
            'telefono' => '685949486',
            'puesto' => 'Técnico Climatización Ruta 1',
            'pin' => '1234',
            'dias_vacaciones_anuales' => 30,
            'activo' => true,
        ]);

        $this->assertNotNull($empleado->id);
        $this->assertTrue($empleado->verificarPin('1234'));
        $this->assertFalse($empleado->verificarPin('0000'));
        $this->assertNotEquals('1234', $empleado->pin_hash);
    }

    public function test_registra_jornada_con_fichajes_y_calcula_minutos(): void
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
            'estado' => 'en_curso',
        ]);

        $fichajeEntrada = $jornada->fichajes()->create([
            'empleado_id' => $empleado->id,
            'tipo' => 'entrada',
            'fecha_hora_servidor' => '2026-11-13 08:00:00',
            'latitud' => 38.077200,
            'longitud' => -0.793100,
            'precision_gps' => 4.5,
            'gps_estado' => 'ok',
            'origen' => 'app_movil',
        ]);

        $this->assertCount(1, $jornada->fichajes);
        $this->assertEquals($empleado->id, $fichajeEntrada->empleado->id);

        $jornada->fichajes()->create([
            'empleado_id' => $empleado->id,
            'tipo' => 'salida',
            'fecha_hora_servidor' => '2026-11-13 16:30:00',
            'gps_estado' => 'ok',
            'origen' => 'app_movil',
        ]);

        $jornada->update([
            'hora_salida' => '16:30:00',
            'minutos_pausa' => 30,
            'minutos_trabajados' => (8 * 60 + 30) - 30,
            'estado' => 'completada',
        ]);

        $jornada->refresh();
        $this->assertCount(2, $jornada->fichajes);
        $this->assertEquals(480, $jornada->minutos_trabajados);
        $this->assertEquals('completada', $jornada->estado);
    }

    public function test_registra_vacaciones_y_ausencias_vinculadas(): void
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
        $this->assertEquals('Manuel', $vacacion->empleado->nombre);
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
        $this->assertEquals('admin_test@misterclima.es', $auditoria->admin->email);
    }
}
