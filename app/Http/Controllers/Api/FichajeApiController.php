<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\Jornada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FichajeApiController extends Controller
{
    private function autenticarEmpleado(Request $request): ?Empleado
    {
        return Empleado::porToken($request->bearerToken());
    }

    /**
     * Expone únicamente los campos seguros necesarios para la interfaz móvil.
     */
    private function serializarEmpleado(Empleado $empleado): array
    {
        $iniNombre = mb_strtoupper(mb_substr(trim($empleado->nombre), 0, 1));
        $iniApellido = mb_strtoupper(mb_substr(trim($empleado->apellidos), 0, 1));

        return [
            'id' => $empleado->id,
            'nombre' => $empleado->nombre,
            'apellidos' => $empleado->apellidos,
            'nombre_completo' => $empleado->nombre_completo,
            'iniciales' => $iniNombre.$iniApellido,
            'puesto' => $empleado->puesto,
            'tiene_biometria' => $empleado->webauthn_credential_id !== null,
        ];
    }

    public function empleados(): JsonResponse
    {
        $empleados = Empleado::where('activo', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Empleado $empleado): array => $this->serializarEmpleado($empleado));

        return response()->json(['data' => $empleados]);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ]);

        $empleado = Empleado::where('id', $validated['empleado_id'])
            ->where('activo', true)
            ->first();

        if (! $empleado || ! $empleado->verificarPin($validated['pin'])) {
            return response()->json([
                'message' => 'PIN incorrecto o empleado inactivo.',
            ], 422);
        }

        return response()->json([
            'token' => $empleado->generarApiToken(),
            'empleado' => $this->serializarEmpleado($empleado),
        ]);
    }

    public function registrarBiometria(Request $request): JsonResponse
    {
        $empleado = $this->autenticarEmpleado($request);
        if (! $empleado) {
            return response()->json(['message' => 'Sesión no válida o caducada.'], 401);
        }

        $validated = $request->validate([
            'credential_id' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $empleado->registrarCredencialBiometrica($validated['credential_id']);

        return response()->json([
            'message' => 'Huella vinculada correctamente en este dispositivo.',
            'tiene_biometria' => true,
        ]);
    }

    public function loginBiometria(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
            'credential_id' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $empleado = Empleado::where('id', $validated['empleado_id'])
            ->where('activo', true)
            ->first();

        if (! $empleado || ! $empleado->verificarCredencialBiometrica($validated['credential_id'])) {
            return response()->json([
                'message' => 'Huella no reconocida. Introduce tu PIN personal.',
            ], 422);
        }

        return response()->json([
            'token' => $empleado->generarApiToken(),
            'empleado' => $this->serializarEmpleado($empleado),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $empleado = $this->autenticarEmpleado($request);
        if (! $empleado) {
            return response()->json(['message' => 'Sesión no válida.'], 401);
        }

        $empleado->api_token = null;
        $empleado->save();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function estado(Request $request): JsonResponse
    {
        $empleado = $this->autenticarEmpleado($request);
        if (! $empleado) {
            return response()->json(['message' => 'Sesión no válida o caducada.'], 401);
        }

        $ahora = now();
        $hoy = $ahora->toDateString();

        $vacacionActiva = $empleado->vacacionEnFecha($hoy);
        $jornadaHoy = $empleado->jornadas()
            ->with('fichajes')
            ->whereDate('fecha', $hoy)
            ->first();

        if ($vacacionActiva && ! $jornadaHoy) {
            $estadoActual = 'vacaciones';
        } elseif (! $jornadaHoy) {
            $estadoActual = 'fuera_turno';
        } else {
            $estadoActual = $jornadaHoy->estado;
        }

        $inicioSemana = $ahora->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $finSemana = $ahora->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $minutosSemana = (int) $empleado->jornadas()
            ->whereBetween('fecha', [$inicioSemana, $finSemana])
            ->sum('minutos_trabajados');

        $ultimaJornada = $empleado->jornadas()
            ->where('fecha', '<', $hoy)
            ->orderByDesc('fecha')
            ->first();

        $inicioAnio = $ahora->copy()->startOfYear()->toDateString();
        $finAnio = $ahora->copy()->endOfYear()->toDateString();
        $ausenciasAnio = $empleado->vacaciones()
            ->where('fecha_inicio', '<=', $finAnio)
            ->where('fecha_fin', '>=', $inicioAnio)
            ->get();

        $diasDisfrutados = (int) $ausenciasAnio->where('tipo', 'vacaciones')->sum('dias_computados');
        $diasAsuntosPropios = (int) $ausenciasAnio->where('tipo', 'asuntos_propios')->sum('dias_computados');

        $minutosObjetivo = 2400;
        if ($empleado->hora_entrada_habitual && $empleado->hora_salida_habitual) {
            $iniHab = Carbon::parse('2000-01-01 '.$empleado->hora_entrada_habitual);
            $finHab = Carbon::parse('2000-01-01 '.$empleado->hora_salida_habitual);
            if ($finHab->greaterThan($iniHab)) {
                $minutosObjetivo = (int) round($iniHab->diffInSeconds($finHab, false) / 60) * 5;
            }
        }

        return response()->json([
            'empleado' => $this->serializarEmpleado($empleado),
            'fecha_servidor' => $ahora->toIso8601String(),
            'estado_actual' => $estadoActual,
            'jornada_hoy' => $jornadaHoy,
            'segundos_trabajados_hoy' => $this->calcularSegundosTrabajados($jornadaHoy, $ahora),
            'vacacion_activa' => $vacacionActiva,
            'resumen_semanal' => [
                'minutos_trabajados' => $minutosSemana,
                'minutos_objetivo' => $minutosObjetivo,
            ],
            'ultima_jornada' => $ultimaJornada,
            'bolsa_vacaciones' => [
                'dias_totales' => $empleado->dias_vacaciones_anuales,
                'dias_disfrutados' => $diasDisfrutados,
                'dias_restantes' => max(0, $empleado->dias_vacaciones_anuales - $diasDisfrutados),
                'dias_asuntos_propios' => $diasAsuntosPropios,
            ],
            'horario_habitual' => [
                'hora_entrada' => $empleado->hora_entrada_habitual
                    ? substr((string) $empleado->hora_entrada_habitual, 0, 5)
                    : null,
                'hora_salida' => $empleado->hora_salida_habitual
                    ? substr((string) $empleado->hora_salida_habitual, 0, 5)
                    : null,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $empleado = $this->autenticarEmpleado($request);
        if (! $empleado) {
            return response()->json(['message' => 'Sesión no válida o caducada.'], 401);
        }

        $validated = $request->validate([
            'tipo' => ['required', 'string', 'in:entrada,pausa_inicio,pausa_fin,salida'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'precision_gps' => ['nullable', 'numeric', 'min:0'],
            'gps_estado' => ['nullable', 'string', 'in:ok,sin_cobertura,permiso_denegado'],
            'punto_qr' => ['nullable', 'string', 'in:tienda,taller'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $resultado = DB::transaction(function () use ($empleado, $validated): array {
            $empleadoBloqueado = Empleado::whereKey($empleado->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ahora = now();
            $hoy = $ahora->toDateString();

            if ($empleadoBloqueado->vacacionEnFecha($hoy)) {
                return [
                    'status' => 409,
                    'payload' => ['message' => 'Hoy estás de vacaciones; el fichaje está desactivado.'],
                ];
            }

            $jornada = $empleadoBloqueado->jornadas()
                ->whereDate('fecha', $hoy)
                ->first();

            $tipo = $validated['tipo'];

            if ($tipo === 'entrada') {
                if ($jornada !== null) {
                    return [
                        'status' => 409,
                        'payload' => ['message' => 'Ya existe una jornada registrada hoy.'],
                    ];
                }

                $jornada = $empleadoBloqueado->jornadas()->create([
                    'fecha' => $hoy,
                    'hora_entrada' => $ahora->format('H:i:s'),
                    'estado' => 'en_curso',
                ]);
            } elseif ($tipo === 'pausa_inicio') {
                if (! $jornada || $jornada->estado !== 'en_curso') {
                    return [
                        'status' => 409,
                        'payload' => ['message' => 'Solo puedes iniciar una pausa durante una jornada en curso.'],
                    ];
                }

                $jornada->estado = 'en_pausa';
                $jornada->save();
            } elseif ($tipo === 'pausa_fin') {
                if (! $jornada || $jornada->estado !== 'en_pausa') {
                    return [
                        'status' => 409,
                        'payload' => ['message' => 'No hay ninguna pausa activa que reanudar.'],
                    ];
                }

                $jornada->estado = 'en_curso';
                $jornada->save();
            } elseif ($tipo === 'salida') {
                if (! $jornada || ! in_array($jornada->estado, ['en_curso', 'en_pausa'], true)) {
                    return [
                        'status' => 409,
                        'payload' => ['message' => 'No hay una jornada activa para finalizar.'],
                    ];
                }

                $jornada->hora_salida = $ahora->format('H:i:s');
                $jornada->estado = 'completada';
                $jornada->save();
            }

            $latitud = $validated['latitud'] ?? null;
            $longitud = $validated['longitud'] ?? null;
            $gpsEstado = $validated['gps_estado']
                ?? ($latitud !== null && $longitud !== null ? 'ok' : 'sin_cobertura');

            $puntoQr = $validated['punto_qr'] ?? null;
            $etiquetaQr = match ($puntoQr) {
                'tienda' => 'QR Tienda',
                'taller' => 'QR Taller',
                default => null,
            };
            $notaLibre = isset($validated['notas']) ? trim((string) $validated['notas']) : '';
            $notaFinal = collect([$etiquetaQr, $notaLibre !== '' ? $notaLibre : null])
                ->filter()
                ->implode(' — ');

            $fichaje = $jornada->fichajes()->create([
                'empleado_id' => $empleadoBloqueado->id,
                'tipo' => $tipo,
                'fecha_hora_servidor' => $ahora,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'precision_gps' => $validated['precision_gps'] ?? null,
                'gps_estado' => $gpsEstado,
                'origen' => 'app_movil',
                'notas' => $notaFinal !== '' ? $notaFinal : null,
            ]);

            if ($tipo === 'pausa_fin' || $tipo === 'salida') {
                $jornada->recalcularMinutos();
            }

            $jornada->load('fichajes');

            $mensajes = [
                'entrada' => 'Jornada iniciada correctamente.',
                'pausa_inicio' => 'Pausa iniciada. ¡Buen descanso!',
                'pausa_fin' => 'Jornada reanudada.',
                'salida' => 'Jornada finalizada correctamente.',
            ];

            return [
                'status' => 201,
                'payload' => [
                    'message' => $mensajes[$tipo],
                    'fichaje' => $fichaje,
                    'jornada' => $jornada,
                ],
            ];
        });

        return response()->json($resultado['payload'], $resultado['status']);
    }

    /**
     * Calcula los segundos trabajados netos hasta el instante actual (congelado durante pausas).
     */
    private function calcularSegundosTrabajados(?Jornada $jornada, Carbon $ahora): int
    {
        if (! $jornada || $jornada->fichajes->isEmpty()) {
            return 0;
        }

        $inicioTrabajo = null;
        $finTrabajo = null;
        $inicioPausa = null;
        $segundosPausa = 0.0;

        foreach ($jornada->fichajes as $fichaje) {
            if ($fichaje->tipo === 'entrada' && $inicioTrabajo === null) {
                $inicioTrabajo = $fichaje->fecha_hora_servidor;
            } elseif ($fichaje->tipo === 'pausa_inicio' && $inicioPausa === null) {
                $inicioPausa = $fichaje->fecha_hora_servidor;
            } elseif ($fichaje->tipo === 'pausa_fin' && $inicioPausa !== null) {
                $segundosPausa += max(0.0, (float) $inicioPausa->diffInSeconds($fichaje->fecha_hora_servidor, false));
                $inicioPausa = null;
            } elseif ($fichaje->tipo === 'salida') {
                if ($inicioPausa !== null) {
                    $segundosPausa += max(0.0, (float) $inicioPausa->diffInSeconds($fichaje->fecha_hora_servidor, false));
                    $inicioPausa = null;
                }
                $finTrabajo = $fichaje->fecha_hora_servidor;
            }
        }

        if ($inicioTrabajo === null) {
            return 0;
        }

        $hasta = $finTrabajo ?? $ahora;

        if ($inicioPausa !== null && $finTrabajo === null) {
            $segundosPausa += max(0.0, (float) $inicioPausa->diffInSeconds($ahora, false));
        }

        $segundosBrutos = max(0.0, (float) $inicioTrabajo->diffInSeconds($hasta, false));

        // Carbon 3 devuelve float en diffInSeconds(); con strict_types=1 hay que convertir a int.
        return max(0, (int) floor($segundosBrutos - $segundosPausa));
    }
}
