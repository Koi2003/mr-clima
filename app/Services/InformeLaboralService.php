<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Empleado;
use App\Models\Jornada;
use App\Models\VacacionAusencia;
use Illuminate\Support\Carbon;

class InformeLaboralService
{
    public const EMPRESA = [
        'razon_social' => 'Mister Clima S.L.',
        'cif' => 'B53870739',
        'direccion' => 'Calle Rafael Alberti, 8 — 03160 Almoradí (Alicante)',
        'telefono' => '965 70 09 47',
        'email' => 'info@misterclima.es',
    ];

    private const MESES_ES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    private const DIAS_SEMANA_ES = [
        0 => 'Dom',
        1 => 'Lun',
        2 => 'Mar',
        3 => 'Mié',
        4 => 'Jue',
        5 => 'Vie',
        6 => 'Sáb',
    ];

    private const TIPOS_AUSENCIA_ES = [
        'vacaciones' => 'Vacaciones',
        'baja_medica' => 'Baja médica',
        'asuntos_propios' => 'Asuntos propios',
    ];

    private const ESTADOS_JORNADA_ES = [
        'completada' => 'Completada',
        'en_curso' => 'En curso',
        'en_pausa' => 'En pausa',
        'pendiente_revision' => 'Pendiente revisión',
    ];

    /**
     * Construye el conjunto completo de datos legales del registro horario mensual (RD-ley 8/2019).
     *
     * @return array<string, mixed>
     */
    public function generarDatosMes(Empleado $empleado, string $mes): array
    {
        $inicioMes = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfDay();
        $finMes = $inicioMes->copy()->endOfMonth();
        $diasEnMes = $inicioMes->daysInMonth;

        $jornadas = Jornada::where('empleado_id', $empleado->id)
            ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->get()
            ->keyBy(fn (Jornada $j): string => $j->fecha?->format('Y-m-d') ?? substr((string) $j->fecha, 0, 10));

        $ausencias = VacacionAusencia::where('empleado_id', $empleado->id)
            ->where('fecha_inicio', '<=', $finMes->toDateString())
            ->where('fecha_fin', '>=', $inicioMes->toDateString())
            ->get();

        $dias = [];
        $diasTrabajados = 0;
        $totalMinTrabajados = 0;
        $totalMinPausa = 0;
        $diasVacaciones = 0;
        $diasBaja = 0;
        $diasAsuntosPropios = 0;

        for ($d = 1; $d <= $diasEnMes; $d++) {
            $fechaObj = $inicioMes->copy()->day($d);
            $fechaStr = $fechaObj->toDateString();

            $ausDia = $ausencias->first(function (VacacionAusencia $a) use ($fechaStr): bool {
                $ini = $a->fecha_inicio?->format('Y-m-d') ?? (string) $a->fecha_inicio;
                $fin = $a->fecha_fin?->format('Y-m-d') ?? (string) $a->fecha_fin;

                return $ini <= $fechaStr && $fin >= $fechaStr;
            });

            /** @var Jornada|null $jornadaDia */
            $jornadaDia = $jornadas->get($fechaStr);

            $entrada = '—';
            $salida = '—';
            $pausaMin = 0;
            $trabMin = 0;
            $horasFmt = '—';
            $detalle = '';
            $tipoFila = 'sin_registro';

            if ($jornadaDia) {
                $entrada = $jornadaDia->hora_entrada ? substr((string) $jornadaDia->hora_entrada, 0, 5) : '—';
                $salida = $jornadaDia->hora_salida ? substr((string) $jornadaDia->hora_salida, 0, 5) : '—';
                $pausaMin = (int) ($jornadaDia->minutos_pausa ?? 0);
                $trabMin = (int) ($jornadaDia->minutos_trabajados ?? 0);
                $estado = self::ESTADOS_JORNADA_ES[$jornadaDia->estado] ?? $jornadaDia->estado;
                $tipoFila = $jornadaDia->estado === 'pendiente_revision' ? 'revision' : 'trabajado';
                $horasFmt = ($trabMin > 0 || $jornadaDia->hora_salida !== null)
                    ? self::formatearMinutos($trabMin)
                    : '—';

                $notas = trim((string) ($jornadaDia->notas_admin ?? ''));
                if ($ausDia) {
                    $labelAus = self::TIPOS_AUSENCIA_ES[$ausDia->tipo] ?? $ausDia->tipo;
                    $detalle = $notas !== '' ? "{$labelAus} · {$notas}" : $labelAus;
                } else {
                    $detalle = $notas;
                }

                if ($trabMin > 0 || $jornadaDia->hora_entrada !== null) {
                    $diasTrabajados++;
                }
                $totalMinTrabajados += $trabMin;
                $totalMinPausa += $pausaMin;
            } elseif ($ausDia) {
                $estado = self::TIPOS_AUSENCIA_ES[$ausDia->tipo] ?? $ausDia->tipo;
                $tipoFila = 'ausencia';
                $detalle = trim((string) ($ausDia->motivo ?? ''));

                if ($ausDia->tipo === 'vacaciones') {
                    $diasVacaciones++;
                } elseif ($ausDia->tipo === 'baja_medica') {
                    $diasBaja++;
                } elseif ($ausDia->tipo === 'asuntos_propios') {
                    $diasAsuntosPropios++;
                }
            } elseif ($fechaObj->isWeekend()) {
                $estado = 'Fin de semana';
                $tipoFila = 'finde';
            } else {
                $estado = 'Sin registro';
                $tipoFila = 'sin_registro';
            }

            $dias[] = [
                'dia' => $d,
                'fecha' => $fechaStr,
                'fecha_es' => $fechaObj->format('d/m/Y'),
                'dia_semana' => self::DIAS_SEMANA_ES[$fechaObj->dayOfWeek],
                'es_finde' => $fechaObj->isWeekend(),
                'entrada' => $entrada,
                'salida' => $salida,
                'pausa_min' => $pausaMin,
                'minutos_trabajados' => $trabMin,
                'horas_fmt' => $horasFmt,
                'estado' => $estado,
                'tipo_fila' => $tipoFila,
                'detalle' => $detalle,
            ];
        }

        $mesNombre = self::MESES_ES[(int) $inicioMes->month] ?? $inicioMes->format('m');

        return [
            'empresa' => self::EMPRESA,
            'empleado' => $empleado,
            'mes' => $mes,
            'mes_label' => "{$mesNombre} {$inicioMes->year}",
            'fecha_emision' => now()->format('d/m/Y H:i'),
            'dias' => $dias,
            'totales' => [
                'dias_trabajados' => $diasTrabajados,
                'minutos_trabajados' => $totalMinTrabajados,
                'horas_fmt' => self::formatearMinutos($totalMinTrabajados),
                'minutos_pausa' => $totalMinPausa,
                'dias_vacaciones' => $diasVacaciones,
                'dias_baja' => $diasBaja,
                'dias_asuntos_propios' => $diasAsuntosPropios,
            ],
        ];
    }

    /**
     * Genera el CSV oficial del mes compatible con Excel en España (UTF-8 BOM + delimitador ';').
     */
    public function generarCsv(Empleado $empleado, string $mes): string
    {
        $datos = $this->generarDatosMes($empleado, $mes);
        $tot = $datos['totales'];

        $lineas = [
            $this->csvLine(['Registro Diario de Jornada (Art. 34.9 ET — RD-ley 8/2019)']),
            $this->csvLine([
                'Empresa',
                $datos['empresa']['razon_social'],
                'CIF',
                $datos['empresa']['cif'],
                'Domicilio',
                $datos['empresa']['direccion'],
            ]),
            $this->csvLine([
                'Trabajador',
                $empleado->nombre_completo,
                'DNI/NIE',
                $empleado->dni ?? '',
                'Puesto',
                $empleado->puesto ?? '',
                'Mes',
                $datos['mes_label'],
            ]),
            '',
            $this->csvLine([
                'Fecha',
                'Día',
                'Entrada',
                'Salida',
                'Pausa (min)',
                'Trabajado (min)',
                'Total Horas',
                'Estado',
                'Observaciones',
            ]),
        ];

        foreach ($datos['dias'] as $dia) {
            $lineas[] = $this->csvLine([
                $dia['fecha'],
                $dia['dia_semana'],
                $dia['entrada'],
                $dia['salida'],
                $dia['pausa_min'],
                $dia['minutos_trabajados'],
                $dia['horas_fmt'],
                $dia['estado'],
                $dia['detalle'],
            ]);
        }

        $lineas[] = '';
        $lineas[] = $this->csvLine([
            'TOTAL MES',
            '',
            '',
            '',
            $tot['minutos_pausa'],
            $tot['minutos_trabajados'],
            $tot['horas_fmt'],
            "Días trabajados: {$tot['dias_trabajados']}",
            "Vacaciones: {$tot['dias_vacaciones']} | Baja médica: {$tot['dias_baja']} | Asuntos propios: {$tot['dias_asuntos_propios']}",
        ]);

        return "\xEF\xBB\xBF" . implode("\r\n", $lineas) . "\r\n";
    }

    public static function formatearMinutos(int $minutos): string
    {
        $minutos = max(0, $minutos);
        $horas = intdiv($minutos, 60);
        $resto = $minutos % 60;

        return sprintf('%dh %02dm', $horas, $resto);
    }

    /**
     * Formatea una fila CSV con delimitador ';' protegiendo contra inyección de fórmulas en Excel.
     *
     * @param  array<int, int|float|string|null>  $campos
     */
    private function csvLine(array $campos): string
    {
        $escapados = array_map(function (mixed $valor): string {
            if ($valor === null) {
                return '';
            }
            if (is_int($valor) || is_float($valor)) {
                return (string) $valor;
            }

            $texto = str_replace(["\r\n", "\r", "\n"], ' ', (string) $valor);

            // Evita que Excel evalúe textos libres que empiecen por =, +, -, @, tab o retorno como fórmulas
            if ($texto !== '' && preg_match('/^[=+\-@\t\r]/', $texto) === 1) {
                $texto = "'" . $texto;
            }

            if (str_contains($texto, ';') || str_contains($texto, '"')) {
                return '"' . str_replace('"', '""', $texto) . '"';
            }

            return $texto;
        }, $campos);

        return implode(';', $escapados);
    }
}
