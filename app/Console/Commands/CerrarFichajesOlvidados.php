<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\AvisoControlHorario;
use App\Models\Jornada;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pasa a 'pendiente_revision' cualquier jornada que haya quedado abierta por
 * olvido de días anteriores, o del día actual cuando ya son las 22:00 o más
 * en horario peninsular (Europe/Madrid).
 */
class CerrarFichajesOlvidados extends Command
{
    protected $signature = 'fichajes:cerrar-olvidos';

    protected $description = 'Marca como pendiente_revision las jornadas abiertas sin salida fichada';

    public function handle(): int
    {
        $ahora = Carbon::now('Europe/Madrid');
        $hoy = $ahora->toDateString();
        $incluirHoy = $ahora->format('H:i:s') >= '22:00:00';

        // Transacción corta solo para el cambio en BD (invariante #11: nunca llamar a SMTP dentro).
        $registros = DB::transaction(function () use ($hoy, $incluirHoy): array {
            $query = Jornada::with('empleado')
                ->whereIn('estado', ['en_curso', 'en_pausa']);

            if ($incluirHoy) {
                $query->whereDate('fecha', '<=', $hoy);
            } else {
                $query->whereDate('fecha', '<', $hoy);
            }

            $olvidadas = $query->lockForUpdate()->get();
            $afectadas = [];

            foreach ($olvidadas as $jornada) {
                $estadoPrevio = $jornada->estado === 'en_pausa' ? 'Quedó en pausa' : 'Sin fichar salida';
                $jornada->estado = 'pendiente_revision';
                $jornada->save();

                $afectadas[] = [
                    'empleado' => $jornada->empleado?->nombre_completo ?? "Empleado #{$jornada->empleado_id}",
                    'fecha' => $jornada->fecha?->format('d/m/Y') ?? (string) $jornada->fecha,
                    'hora_entrada' => $jornada->hora_entrada ? substr((string) $jornada->hora_entrada, 0, 5) : '—',
                    'detalle' => $estadoPrevio,
                    'estado' => 'Pendiente de revisión',
                ];
            }

            return $afectadas;
        });

        if ($registros === []) {
            $this->info('Sin jornadas olvidadas pendientes de cierre.');

            return self::SUCCESS;
        }

        $urlPanel = rtrim((string) config('app.url'), '/') . '/admin';
        $total = count($registros);

        try {
            Mail::to((string) config('mrclima.email_avisos'))
                ->send(new AvisoControlHorario(
                    asunto: "[Mr. Clima] {$total} " . ($total === 1 ? 'fichaje pendiente' : 'fichajes pendientes') . ' de revisión (sin salida)',
                    titulo: 'Fichajes pasados a pendiente de revisión',
                    introduccion: 'Las siguientes jornadas seguían abiertas al cierre del día sin fichaje de salida. Se han marcado como pendientes de revisión para que indiques la hora real de salida en el panel.',
                    registros: $registros,
                    urlPanel: $urlPanel,
                ));
        } catch (Throwable $e) {
            Log::error('Error enviando aviso nocturno de fichajes olvidados (22:00)', [
                'total' => $total,
                'error' => $e->getMessage(),
            ]);
        }

        $this->info("Jornadas marcadas como pendiente_revision: {$total}");

        return self::SUCCESS;
    }
}
