<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditoriaFichaje;
use App\Models\Empleado;
use App\Models\Jornada;
use App\Models\VacacionAusencia;
use App\Services\InformeLaboralService;
use App\Services\QrSvgGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ControlHorarioAdminController extends Controller
{
    public function cuadrante(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mes' => ['sometimes', 'date_format:Y-m'],
        ]);

        $ahora = now();
        $hoy = $ahora->toDateString();
        $mes = $validated['mes'] ?? $ahora->format('Y-m');

        $inicioMes = Carbon::createFromFormat('Y-m', $mes)->startOfMonth();
        $finMes = $inicioMes->copy()->endOfMonth();
        $diasEnMes = $inicioMes->daysInMonth;

        $inicioAnio = $inicioMes->copy()->startOfYear()->toDateString();
        $finAnio = $inicioMes->copy()->endOfYear()->toDateString();

        $empleados = Empleado::where('activo', true)->orderBy('id')->get();
        $empleadoIds = $empleados->pluck('id');

        $jornadasHoy = Jornada::with('fichajes')
            ->whereIn('empleado_id', $empleadoIds)
            ->whereDate('fecha', $hoy)
            ->get()
            ->keyBy('empleado_id');

        $ausenciasHoy = VacacionAusencia::whereIn('empleado_id', $empleadoIds)
            ->where('fecha_inicio', '<=', $hoy)
            ->where('fecha_fin', '>=', $hoy)
            ->get()
            ->keyBy('empleado_id');

        $pendientesRevision = Jornada::with('empleado')
            ->where('estado', 'pendiente_revision')
            ->orderByDesc('fecha')
            ->get()
            ->map(fn (Jornada $j): array => [
                'id' => $j->id,
                'empleado_id' => $j->empleado_id,
                'nombre_completo' => $j->empleado?->nombre_completo ?? 'Empleado #'.$j->empleado_id,
                'fecha' => $j->fecha?->format('Y-m-d') ?? (string) $j->fecha,
                'hora_entrada' => $j->hora_entrada ? substr((string) $j->hora_entrada, 0, 5) : null,
                'minutos_pausa' => $j->minutos_pausa,
                'notas_admin' => $j->notas_admin,
            ])
            ->values();

        $jornadasMes = Jornada::whereIn('empleado_id', $empleadoIds)
            ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->get()
            ->groupBy('empleado_id');

        $ausenciasAnio = VacacionAusencia::whereIn('empleado_id', $empleadoIds)
            ->where('fecha_inicio', '<=', $finAnio)
            ->where('fecha_fin', '>=', $inicioAnio)
            ->get()
            ->groupBy('empleado_id');

        $hoyEnVivo = [];
        $empleadosCuadrante = [];

        foreach ($empleados as $emp) {
            $jHoy = $jornadasHoy->get($emp->id);
            $vacHoy = $ausenciasHoy->get($emp->id);

            if ($vacHoy && ! $jHoy) {
                $estadoHoy = 'vacaciones';
            } elseif (! $jHoy) {
                $estadoHoy = 'fuera_turno';
            } else {
                $estadoHoy = $jHoy->estado;
            }

            $abiertaTrasHora = false;
            if ($jHoy && in_array($jHoy->estado, ['en_curso', 'en_pausa'], true) && $emp->hora_salida_habitual) {
                $limiteSalida = Carbon::parse("{$hoy} {$emp->hora_salida_habitual}");
                $abiertaTrasHora = $ahora->greaterThan($limiteSalida);
            }

            $fichajeEntrada = $jHoy?->fichajes?->firstWhere('tipo', 'entrada');
            $fichajeSalida = $jHoy?->fichajes?->last(fn ($f) => $f->tipo === 'salida');

            $gpsEntrada = ($fichajeEntrada && $fichajeEntrada->latitud !== null && $fichajeEntrada->longitud !== null)
                ? [
                    'latitud' => $fichajeEntrada->latitud,
                    'longitud' => $fichajeEntrada->longitud,
                    'gps_estado' => $fichajeEntrada->gps_estado,
                ]
                : null;

            $gpsSalida = ($fichajeSalida && $fichajeSalida->latitud !== null && $fichajeSalida->longitud !== null)
                ? [
                    'latitud' => $fichajeSalida->latitud,
                    'longitud' => $fichajeSalida->longitud,
                    'gps_estado' => $fichajeSalida->gps_estado,
                ]
                : null;

            $hoyEnVivo[] = [
                'empleado_id' => $emp->id,
                'nombre_completo' => $emp->nombre_completo,
                'puesto' => $emp->puesto,
                'telefono' => $emp->telefono,
                'estado_hoy' => $estadoHoy,
                'ausencia_tipo' => $vacHoy?->tipo,
                'jornada_id' => $jHoy?->id,
                'hora_entrada' => $jHoy?->hora_entrada ? substr((string) $jHoy->hora_entrada, 0, 5) : null,
                'hora_salida' => $jHoy?->hora_salida ? substr((string) $jHoy->hora_salida, 0, 5) : null,
                'minutos_pausa' => $jHoy?->minutos_pausa ?? 0,
                'minutos_trabajados' => $jHoy?->minutos_trabajados ?? 0,
                'hora_salida_habitual' => $emp->hora_salida_habitual ? substr((string) $emp->hora_salida_habitual, 0, 5) : null,
                'abierta_tras_hora' => $abiertaTrasHora,
                'gps_entrada' => $gpsEntrada,
                'gps_salida' => $gpsSalida,
                'notas_entrada' => $fichajeEntrada?->notas,
            ];

            // Cuadrante mensual 1..N
            $empJornadas = ($jornadasMes->get($emp->id) ?? collect())->keyBy(
                fn (Jornada $j) => $j->fecha?->format('Y-m-d') ?? substr((string) $j->fecha, 0, 10)
            );
            $empAusenciasAnio = $ausenciasAnio->get($emp->id) ?? collect();
            $empAusenciasMes = $empAusenciasAnio->filter(function (VacacionAusencia $a) use ($inicioMes, $finMes): bool {
                $ini = $a->fecha_inicio?->format('Y-m-d') ?? (string) $a->fecha_inicio;
                $fin = $a->fecha_fin?->format('Y-m-d') ?? (string) $a->fecha_fin;

                return $ini <= $finMes->toDateString() && $fin >= $inicioMes->toDateString();
            })->values();

            $dias = [];
            for ($d = 1; $d <= $diasEnMes; $d++) {
                $fechaObj = $inicioMes->copy()->day($d);
                $fechaStr = $fechaObj->toDateString();
                $ausDia = $empAusenciasMes->first(function (VacacionAusencia $a) use ($fechaStr): bool {
                    $ini = $a->fecha_inicio?->format('Y-m-d') ?? (string) $a->fecha_inicio;
                    $fin = $a->fecha_fin?->format('Y-m-d') ?? (string) $a->fecha_fin;

                    return $ini <= $fechaStr && $fin >= $fechaStr;
                });

                $jornadaDia = $empJornadas->get($fechaStr);

                if ($ausDia) {
                    $estadoDia = $ausDia->tipo;
                } elseif ($jornadaDia) {
                    $estadoDia = $jornadaDia->estado;
                } elseif ($fechaObj->isWeekend()) {
                    $estadoDia = 'finde';
                } else {
                    $estadoDia = 'sin_registro';
                }

                $dias[] = [
                    'dia' => $d,
                    'fecha' => $fechaStr,
                    'finde' => $fechaObj->isWeekend(),
                    'estado' => $estadoDia,
                    'ausencia_id' => $ausDia?->id,
                    'jornada_id' => $jornadaDia?->id,
                    'minutos' => $jornadaDia?->minutos_trabajados ?? 0,
                ];
            }

            $diasDisfrutados = (int) $empAusenciasAnio->where('tipo', 'vacaciones')->sum('dias_computados');

            $empleadosCuadrante[] = [
                'id' => $emp->id,
                'nombre_completo' => $emp->nombre_completo,
                'puesto' => $emp->puesto,
                'dias_vacaciones_anuales' => $emp->dias_vacaciones_anuales,
                'dias_disfrutados_anio' => $diasDisfrutados,
                'dias_restantes' => max(0, $emp->dias_vacaciones_anuales - $diasDisfrutados),
                'minutos_mes' => (int) $empJornadas->sum('minutos_trabajados'),
                'ausencias_mes' => $empAusenciasMes->map(fn (VacacionAusencia $a): array => [
                    'id' => $a->id,
                    'tipo' => $a->tipo,
                    'fecha_inicio' => $a->fecha_inicio?->format('Y-m-d') ?? (string) $a->fecha_inicio,
                    'fecha_fin' => $a->fecha_fin?->format('Y-m-d') ?? (string) $a->fecha_fin,
                    'dias_computados' => $a->dias_computados,
                    'motivo' => $a->motivo,
                ])->all(),
                'dias' => $dias,
            ];
        }

        return response()->json([
            'mes' => $mes,
            'dias_en_mes' => $diasEnMes,
            'hoy' => $hoy,
            'hoy_en_vivo' => $hoyEnVivo,
            'pendientes_revision' => $pendientesRevision,
            'empleados_cuadrante' => $empleadosCuadrante,
        ]);
    }

    public function storeVacacion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
            'tipo' => ['required', 'string', 'in:vacaciones,baja_medica,asuntos_propios'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'dias_computados' => ['nullable', 'integer', 'min:1', 'max:60'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $solapada = VacacionAusencia::where('empleado_id', $validated['empleado_id'])
            ->where('fecha_inicio', '<=', $validated['fecha_fin'])
            ->where('fecha_fin', '>=', $validated['fecha_inicio'])
            ->exists();

        if ($solapada) {
            return response()->json([
                'message' => 'Ese empleado ya tiene una ausencia registrada que coincide con esas fechas.',
            ], 409);
        }

        $diasNaturales = (int) round(Carbon::parse($validated['fecha_inicio'])
            ->diffInDays(Carbon::parse($validated['fecha_fin']))) + 1;

        $vacacion = VacacionAusencia::create([
            'empleado_id' => $validated['empleado_id'],
            'tipo' => $validated['tipo'],
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_fin' => $validated['fecha_fin'],
            'dias_computados' => $validated['dias_computados'] ?? $diasNaturales,
            'motivo' => isset($validated['motivo']) ? trim($validated['motivo']) : null,
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Ausencia registrada correctamente.',
            'data' => $vacacion,
        ], 201);
    }

    public function destroyVacacion(VacacionAusencia $vacacion): JsonResponse
    {
        $vacacion->delete();

        return response()->json([
            'message' => 'Ausencia eliminada del cuadrante.',
        ]);
    }

    public function corregirJornada(Request $request, Jornada $jornada): JsonResponse
    {
        $validated = $request->validate([
            'hora_entrada' => ['required', 'date_format:H:i'],
            'hora_salida' => ['required', 'date_format:H:i', 'after:hora_entrada'],
            'minutos_pausa' => ['required', 'integer', 'min:0', 'max:480'],
            'motivo_justificacion' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $adminId = $request->user()?->id;
        $nuevaEntrada = $validated['hora_entrada'].':00';
        $nuevaSalida = $validated['hora_salida'].':00';
        $nuevaPausa = (int) $validated['minutos_pausa'];
        $motivo = trim($validated['motivo_justificacion']);

        DB::transaction(function () use ($jornada, $adminId, $nuevaEntrada, $nuevaSalida, $nuevaPausa, $motivo): void {
            $cambios = [
                'hora_entrada' => [$jornada->hora_entrada, $nuevaEntrada],
                'hora_salida' => [$jornada->hora_salida, $nuevaSalida],
                'minutos_pausa' => [(string) $jornada->minutos_pausa, (string) $nuevaPausa],
                'estado' => [$jornada->estado, 'completada'],
            ];

            foreach ($cambios as $campo => [$anterior, $nuevo]) {
                if ((string) $anterior !== (string) $nuevo) {
                    AuditoriaFichaje::create([
                        'jornada_id' => $jornada->id,
                        'admin_user_id' => $adminId,
                        'campo_modificado' => $campo,
                        'valor_anterior' => $anterior !== null ? (string) $anterior : null,
                        'valor_nuevo' => (string) $nuevo,
                        'motivo_justificacion' => $motivo,
                        'created_at' => now(),
                    ]);
                }
            }

            $inicio = Carbon::parse("2000-01-01 {$nuevaEntrada}");
            $fin = Carbon::parse("2000-01-01 {$nuevaSalida}");
            $minutosBrutos = (int) round($inicio->diffInSeconds($fin, false) / 60);

            $jornada->hora_entrada = $nuevaEntrada;
            $jornada->hora_salida = $nuevaSalida;
            $jornada->minutos_pausa = $nuevaPausa;
            $jornada->minutos_trabajados = max(0, $minutosBrutos - $nuevaPausa);
            $jornada->estado = 'completada';
            $jornada->notas_admin = $motivo;
            $jornada->save();
        });

        return response()->json([
            'message' => 'Jornada corregida y auditada correctamente.',
            'data' => $jornada->fresh(),
        ]);
    }

    public function cartelesQr(): Response
    {
        $urlTienda = route('fichar.index', ['punto' => 'tienda'], true);
        $urlTaller = route('fichar.index', ['punto' => 'taller'], true);

        return response()->view('admin.carteles-qr', [
            'urlTienda' => $urlTienda,
            'urlTaller' => $urlTaller,
            'svgTienda' => QrSvgGenerator::svg($urlTienda, 'Código QR fichaje Tienda Mister Clima'),
            'svgTaller' => QrSvgGenerator::svg($urlTaller, 'Código QR fichaje Taller Mister Clima'),
        ]);
    }

    /**
     * Devuelve la vista oficial A4 imprimible/PDF del registro horario mensual de un empleado.
     */
    public function informeImprimir(Request $request, InformeLaboralService $informeService): Response
    {
        $validated = $request->validate([
            'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
            'mes' => ['required', 'date_format:Y-m'],
        ]);

        $empleado = Empleado::findOrFail((int) $validated['empleado_id']);

        return response()->view(
            'pdf.informe_fichajes_mes',
            $informeService->generarDatosMes($empleado, $validated['mes'])
        );
    }

    /**
     * Descarga el registro horario mensual en formato CSV compatible con Excel en España.
     */
    public function informeCsv(Request $request, InformeLaboralService $informeService): Response
    {
        $validated = $request->validate([
            'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
            'mes' => ['required', 'date_format:Y-m'],
        ]);

        $empleado = Empleado::findOrFail((int) $validated['empleado_id']);
        $csv = $informeService->generarCsv($empleado, $validated['mes']);
        $nombreArchivo = sprintf('registro-horario-%d-%s.csv', $empleado->id, $validated['mes']);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
