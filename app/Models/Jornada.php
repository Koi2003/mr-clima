<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Jornada extends Model
{
    use HasFactory;

    protected $table = 'jornadas';

    protected $fillable = [
        'empleado_id',
        'fecha',
        'hora_entrada',
        'hora_salida',
        'minutos_pausa',
        'minutos_trabajados',
        'estado',
        'notas_admin',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
            'minutos_pausa' => 'integer',
            'minutos_trabajados' => 'integer',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function fichajes(): HasMany
    {
        return $this->hasMany(Fichaje::class)->orderBy('fecha_hora_servidor', 'asc');
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(AuditoriaFichaje::class)->orderBy('created_at', 'desc');
    }

    /**
     * Recalcula los minutos en pausa y trabajados netos a partir de los fichajes
     * ordenados cronológicamente y las horas de entrada/salida de la jornada.
     */
    public function recalcularMinutos(): void
    {
        $fichajes = $this->fichajes()->get();

        $segundosPausa = 0;
        $pausaInicio = null;

        foreach ($fichajes as $fichaje) {
            if ($fichaje->tipo === 'pausa_inicio' && $pausaInicio === null) {
                $pausaInicio = $fichaje->fecha_hora_servidor;
            } elseif ($fichaje->tipo === 'pausa_fin' && $pausaInicio !== null) {
                $segundosPausa += max(0, $pausaInicio->diffInSeconds($fichaje->fecha_hora_servidor, false));
                $pausaInicio = null;
            } elseif ($fichaje->tipo === 'salida' && $pausaInicio !== null) {
                // Si el técnico finaliza la jornada estando en pausa, se cierra la pausa en ese instante.
                $segundosPausa += max(0, $pausaInicio->diffInSeconds($fichaje->fecha_hora_servidor, false));
                $pausaInicio = null;
            }
        }

        $minutosPausa = (int) round($segundosPausa / 60);

        $minutosTrabajados = 0;
        if ($this->hora_entrada && $this->hora_salida) {
            $fechaStr = $this->fecha instanceof CarbonInterface
                ? $this->fecha->format('Y-m-d')
                : substr((string) $this->fecha, 0, 10);

            $inicio = Carbon::parse("{$fechaStr} {$this->hora_entrada}");
            $fin = Carbon::parse("{$fechaStr} {$this->hora_salida}");

            if ($fin->greaterThan($inicio)) {
                $minutosBrutos = (int) round($inicio->diffInSeconds($fin, false) / 60);
                $minutosTrabajados = max(0, $minutosBrutos - $minutosPausa);
            }
        }

        $this->minutos_pausa = $minutosPausa;
        $this->minutos_trabajados = $minutosTrabajados;
        $this->save();
    }
}
