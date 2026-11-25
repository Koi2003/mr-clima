<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\AvisoControlHorario;
use App\Models\Jornada;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Comprueba a las 16:30 si algún empleado con salida habitual <= 16:00 sigue
 * con la jornada en curso o en pausa, y avisa por correo sin cerrarla (por si
 * está haciendo una reparación larga u horas extra reales).
 */
class AvisarJornadasAbiertas extends Command
{
    protected $signature = 'fichajes:avisar-abiertos';

    protected $description = 'Envía aviso si quedan jornadas abiertas a las 16:30 de empleados con salida habitual <= 16:00';

    public function handle(): int
    {
        $ahora = Carbon::now('Europe/Madrid');
        $hoy = $ahora->toDateString();

        $jornadasAbiertas = Jornada::with('empleado')
            ->whereDate('fecha', $hoy)
            ->whereIn('estado', ['en_curso', 'en_pausa'])
            ->get()
            ->filter(function (Jornada $jornada): bool {
                $empleado = $jornada->empleado;
                if (! $empleado || ! $empleado->activo || ! $empleado->hora_salida_habitual) {
                    return false;
                }

                $raw = trim((string) $empleado->hora_salida_habitual);
                if ($raw === '') {
                    return false;
                }

                $salidaNorm = strlen($raw) === 5 ? "{$raw}:00" : substr($raw, 0, 8);

                return $salidaNorm <= '16:00:00';
            })
            ->values();

        if ($jornadasAbiertas->isEmpty()) {
            $this->info('Sin jornadas abiertas fuera de su hora habitual.');

            return self::SUCCESS;
        }

        $registros = $jornadasAbiertas->map(function (Jornada $j) use ($ahora): array {
            $salidaHab = substr((string) $j->empleado->hora_salida_habitual, 0, 5);

            return [
                'empleado' => $j->empleado->nombre_completo,
                'fecha' => $j->fecha?->format('d/m/Y') ?? $ahora->format('d/m/Y'),
                'hora_entrada' => $j->hora_entrada ? substr((string) $j->hora_entrada, 0, 5) : '—',
                'detalle' => "Salida habitual: {$salidaHab}",
                'estado' => $j->estado === 'en_pausa' ? 'En pausa' : 'En curso',
            ];
        })->all();

        $urlPanel = rtrim((string) config('app.url'), '/') . '/admin';
        $total = count($registros);

        try {
            Mail::to((string) config('mrclima.email_avisos'))
                ->send(new AvisoControlHorario(
                    asunto: "[Mr. Clima] {$total} " . ($total === 1 ? 'jornada sigue abierta' : 'jornadas siguen abiertas') . ' a las 16:30',
                    titulo: 'Jornadas abiertas tras la hora habitual',
                    introduccion: 'Estos empleados tenían salida habitual hasta las 16:00 y siguen con el fichaje abierto. No se ha cerrado su turno automáticamente por si están terminando un aviso; si ha sido un olvido, avísales o corrígelo luego en el panel.',
                    registros: $registros,
                    urlPanel: $urlPanel,
                ));
        } catch (Throwable $e) {
            Log::error('Error enviando aviso de jornadas abiertas (16:30)', [
                'total' => $total,
                'error' => $e->getMessage(),
            ]);
        }

        $this->info("Aviso enviado para {$total} jornada(s) abierta(s).");

        return self::SUCCESS;
    }
}
