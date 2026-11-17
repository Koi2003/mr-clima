<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpleadoAdminController extends Controller
{
    private function serializar(Empleado $empleado): array
    {
        return [
            'id' => $empleado->id,
            'nombre' => $empleado->nombre,
            'apellidos' => $empleado->apellidos,
            'nombre_completo' => $empleado->nombre_completo,
            'dni' => $empleado->dni,
            'telefono' => $empleado->telefono,
            'puesto' => $empleado->puesto,
            'dias_vacaciones_anuales' => $empleado->dias_vacaciones_anuales,
            'hora_entrada_habitual' => $empleado->hora_entrada_habitual
                ? substr((string) $empleado->hora_entrada_habitual, 0, 5)
                : null,
            'hora_salida_habitual' => $empleado->hora_salida_habitual
                ? substr((string) $empleado->hora_salida_habitual, 0, 5)
                : null,
            'activo' => $empleado->activo,
            'tiene_biometria' => $empleado->webauthn_credential_id !== null,
        ];
    }

    public function index(): JsonResponse
    {
        $empleados = Empleado::orderByDesc('activo')
            ->orderBy('id')
            ->get()
            ->map(fn (Empleado $empleado): array => $this->serializar($empleado));

        return response()->json(['data' => $empleados]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:150'],
            'dni' => ['required', 'string', 'max:20', 'unique:empleados,dni'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'puesto' => ['required', 'string', 'max:100'],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
            'dias_vacaciones_anuales' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'hora_entrada_habitual' => ['nullable', 'date_format:H:i'],
            'hora_salida_habitual' => ['nullable', 'date_format:H:i'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $empleado = Empleado::create([
            'nombre' => trim($validated['nombre']),
            'apellidos' => trim($validated['apellidos']),
            'dni' => mb_strtoupper(trim($validated['dni'])),
            'telefono' => isset($validated['telefono']) ? trim($validated['telefono']) : null,
            'puesto' => trim($validated['puesto']),
            'pin' => $validated['pin'],
            'dias_vacaciones_anuales' => $validated['dias_vacaciones_anuales'] ?? 30,
            'hora_entrada_habitual' => ! empty($validated['hora_entrada_habitual'])
                ? $validated['hora_entrada_habitual'].':00'
                : null,
            'hora_salida_habitual' => ! empty($validated['hora_salida_habitual'])
                ? $validated['hora_salida_habitual'].':00'
                : null,
            'activo' => $validated['activo'] ?? true,
        ]);

        return response()->json([
            'message' => 'Empleado añadido correctamente.',
            'data' => $this->serializar($empleado),
        ], 201);
    }

    public function update(Request $request, Empleado $empleado): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellidos' => ['sometimes', 'required', 'string', 'max:150'],
            'dni' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('empleados', 'dni')->ignore($empleado->id)],
            'telefono' => ['nullable', 'string', 'max:25'],
            'puesto' => ['sometimes', 'required', 'string', 'max:100'],
            'pin' => ['nullable', 'string', 'regex:/^\d{4,6}$/'],
            'dias_vacaciones_anuales' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'hora_entrada_habitual' => ['nullable', 'date_format:H:i'],
            'hora_salida_habitual' => ['nullable', 'date_format:H:i'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $revocarSesion = false;

        if (array_key_exists('nombre', $validated)) {
            $empleado->nombre = trim($validated['nombre']);
        }
        if (array_key_exists('apellidos', $validated)) {
            $empleado->apellidos = trim($validated['apellidos']);
        }
        if (array_key_exists('dni', $validated)) {
            $empleado->dni = mb_strtoupper(trim($validated['dni']));
        }
        if (array_key_exists('telefono', $validated)) {
            $empleado->telefono = $validated['telefono'] !== null ? trim($validated['telefono']) : null;
        }
        if (array_key_exists('puesto', $validated)) {
            $empleado->puesto = trim($validated['puesto']);
        }
        if (array_key_exists('dias_vacaciones_anuales', $validated)) {
            $empleado->dias_vacaciones_anuales = (int) $validated['dias_vacaciones_anuales'];
        }
        if (array_key_exists('hora_entrada_habitual', $validated)) {
            $empleado->hora_entrada_habitual = ! empty($validated['hora_entrada_habitual'])
                ? $validated['hora_entrada_habitual'].':00'
                : null;
        }
        if (array_key_exists('hora_salida_habitual', $validated)) {
            $empleado->hora_salida_habitual = ! empty($validated['hora_salida_habitual'])
                ? $validated['hora_salida_habitual'].':00'
                : null;
        }
        if (! empty($validated['pin'])) {
            $empleado->pin = $validated['pin'];
            $revocarSesion = true;
        }
        if (array_key_exists('activo', $validated)) {
            $empleado->activo = (bool) $validated['activo'];
            if (! $empleado->activo) {
                $revocarSesion = true;
            }
        }

        if ($revocarSesion) {
            $empleado->api_token = null;
        }

        $empleado->save();

        return response()->json([
            'message' => 'Datos del empleado actualizados.',
            'data' => $this->serializar($empleado),
        ]);
    }
}
