<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\AvisoControlHorario;
use App\Models\Empleado;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ControlHorarioCronTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_avisar_abiertos_envia_correo_solo_para_salidas_habituales_hasta_las_16_y_no_cierra_jornada(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-17 16:30:00', 'Europe/Madrid'));

        $pedro = Empleado::create([
            'nombre' => 'Pedro',
            'apellidos' => 'Gómez',
            'dni' => '48100001A',
            'pin' => '1234',
            'hora_entrada_habitual' => '08:00:00',
            'hora_salida_habitual' => '15:00:00',
            'activo' => true,
        ]);
        $jornadaPedro = $pedro->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '08:00:00',
            'estado' => 'en_curso',
        ]);

        $ana = Empleado::create([
            'nombre' => 'Ana',
            'apellidos' => 'López',
            'dni' => '48100002B',
            'pin' => '1234',
            'hora_entrada_habitual' => '08:30:00',
            'hora_salida_habitual' => '16:00',
            'activo' => true,
        ]);
        $jornadaAna = $ana->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '08:32:00',
            'estado' => 'en_pausa',
        ]);

        $carlosTarde = Empleado::create([
            'nombre' => 'Carlos',
            'apellidos' => 'Turno Tarde',
            'dni' => '48100003C',
            'pin' => '1234',
            'hora_entrada_habitual' => '12:00:00',
            'hora_salida_habitual' => '19:30:00',
            'activo' => true,
        ]);
        $carlosTarde->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '12:00:00',
            'estado' => 'en_curso',
        ]);

        $luciaCerrada = Empleado::create([
            'nombre' => 'Lucía',
            'apellidos' => 'Cerrada',
            'dni' => '48100004D',
            'pin' => '1234',
            'hora_entrada_habitual' => '08:00:00',
            'hora_salida_habitual' => '14:00:00',
            'activo' => true,
        ]);
        $luciaCerrada->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '14:05:00',
            'minutos_trabajados' => 365,
            'estado' => 'completada',
        ]);

        $this->artisan('fichajes:avisar-abiertos')->assertExitCode(0);

        // No debe cerrar ni alterar las jornadas (pueden estar haciendo horas extra reales)
        $this->assertSame('en_curso', $jornadaPedro->fresh()?->estado);
        $this->assertNull($jornadaPedro->fresh()?->hora_salida);
        $this->assertSame('en_pausa', $jornadaAna->fresh()?->estado);
        $this->assertNull($jornadaAna->fresh()?->hora_salida);

        $destinatario = (string) config('mrclima.email_avisos');

        Mail::assertSent(AvisoControlHorario::class, function (AvisoControlHorario $mail) use ($destinatario): bool {
            $html = $mail->render();

            return $mail->hasTo($destinatario)
                && count($mail->registros) === 2
                && str_contains($html, 'Pedro Gómez')
                && str_contains($html, 'Ana López')
                && ! str_contains($html, 'Carlos Turno Tarde')
                && ! str_contains($html, 'Lucía Cerrada');
        });
    }

    public function test_avisar_abiertos_no_envia_correo_si_nadie_sigue_abierto_fuera_de_hora(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-17 16:30:00', 'Europe/Madrid'));

        $carlosTarde = Empleado::create([
            'nombre' => 'Carlos',
            'apellidos' => 'Tarde',
            'dni' => '48100005E',
            'pin' => '1234',
            'hora_salida_habitual' => '18:30:00',
            'activo' => true,
        ]);
        $carlosTarde->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '11:00:00',
            'estado' => 'en_curso',
        ]);

        $this->artisan('fichajes:avisar-abiertos')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_cerrar_olvidos_a_las_22_marca_pendiente_revision_hoy_y_dias_previos_sin_tocar_completadas(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-17 22:00:00', 'Europe/Madrid'));

        $emp1 = Empleado::create([
            'nombre' => 'Juan',
            'apellidos' => 'Ayer',
            'dni' => '48100006F',
            'pin' => '1234',
            'activo' => true,
        ]);
        $jornadaAyer = $emp1->jornadas()->create([
            'fecha' => '2026-11-16',
            'hora_entrada' => '08:00:00',
            'estado' => 'en_curso',
        ]);

        $emp2 = Empleado::create([
            'nombre' => 'Marta',
            'apellidos' => 'Hoy',
            'dni' => '48100007G',
            'pin' => '1234',
            'activo' => true,
        ]);
        $jornadaHoyAbierta = $emp2->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '09:00:00',
            'estado' => 'en_pausa',
        ]);

        $emp3 = Empleado::create([
            'nombre' => 'Raúl',
            'apellidos' => 'Correcto',
            'dni' => '48100008H',
            'pin' => '1234',
            'activo' => true,
        ]);
        $jornadaCompletada = $emp3->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '08:00:00',
            'hora_salida' => '15:00:00',
            'minutos_trabajados' => 420,
            'estado' => 'completada',
        ]);

        $this->artisan('fichajes:cerrar-olvidos')->assertExitCode(0);

        $this->assertSame('pendiente_revision', $jornadaAyer->fresh()?->estado);
        $this->assertSame('pendiente_revision', $jornadaHoyAbierta->fresh()?->estado);
        $this->assertSame('completada', $jornadaCompletada->fresh()?->estado);
        $this->assertSame(420, $jornadaCompletada->fresh()?->minutos_trabajados);

        $destinatario = (string) config('mrclima.email_avisos');

        Mail::assertSent(AvisoControlHorario::class, function (AvisoControlHorario $mail) use ($destinatario): bool {
            $html = $mail->render();

            return $mail->hasTo($destinatario)
                && count($mail->registros) === 2
                && str_contains($html, 'Juan Ayer')
                && str_contains($html, 'Marta Hoy')
                && ! str_contains($html, 'Raúl Correcto');
        });

        // Segunda pasada idempotente: no quedan abiertas ni se repite el correo
        $this->artisan('fichajes:cerrar-olvidos')->assertExitCode(0);
        Mail::assertSentCount(1);
    }

    public function test_cerrar_olvidos_antes_de_las_22_solo_cierra_dias_anteriores_y_respeta_jornadas_de_hoy(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-17 18:00:00', 'Europe/Madrid'));

        $emp = Empleado::create([
            'nombre' => 'Sergio',
            'apellidos' => 'Técnico',
            'dni' => '48100009J',
            'pin' => '1234',
            'activo' => true,
        ]);
        $jornadaAyer = $emp->jornadas()->create([
            'fecha' => '2026-11-16',
            'hora_entrada' => '08:15:00',
            'estado' => 'en_curso',
        ]);
        $jornadaHoy = $emp->jornadas()->create([
            'fecha' => '2026-11-17',
            'hora_entrada' => '15:00:00',
            'estado' => 'en_curso',
        ]);

        $this->artisan('fichajes:cerrar-olvidos')->assertExitCode(0);

        $this->assertSame('pendiente_revision', $jornadaAyer->fresh()?->estado);
        $this->assertSame('en_curso', $jornadaHoy->fresh()?->estado);
        Mail::assertSentCount(1);
    }

    public function test_comandos_estan_programados_en_scheduler_con_zona_europe_madrid(): void
    {
        $eventos = collect(app(Schedule::class)->events());

        $aviso1630 = $eventos->first(fn ($e): bool => str_contains((string) $e->command, 'fichajes:avisar-abiertos'));
        $cierre2200 = $eventos->first(fn ($e): bool => str_contains((string) $e->command, 'fichajes:cerrar-olvidos'));

        $this->assertNotNull($aviso1630, 'Falta programar fichajes:avisar-abiertos en routes/console.php');
        $this->assertSame('30 16 * * *', $aviso1630->expression);
        $this->assertSame('Europe/Madrid', (string) $aviso1630->timezone);

        $this->assertNotNull($cierre2200, 'Falta programar fichajes:cerrar-olvidos en routes/console.php');
        $this->assertSame('0 22 * * *', $cierre2200->expression);
        $this->assertSame('Europe/Madrid', (string) $cierre2200->timezone);
    }
}
