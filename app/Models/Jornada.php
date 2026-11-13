<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function recalcularMinutos(): void
    {
        $fichajes = $this->fichajes()->get();
        if ($fichajes->isEmpty()) {
            return;
        }

        $minutosPausa = 0;
        $pausaInicio = null;

        foreach ($fichajes as $fichaje) {
            if ($fichaje->tipo === 'pausa_inicio') {
                $pausaInicio = $fichaje->fecha_hora_servidor;
            } elseif ($fichaje->tipo === 'pausa_fin' && $pausaInicio !== null) {
                $minutosPausa += (int) ceil(abs(strtotime((string) $fichaje->fecha_hora_servidor) - strtotime((string) $pausaInicio)) / 60);
                $pausaInicio = null;
            }
        }

        $minutosTrabajados = 0;
        if ($this->hora_entrada && $this->hora_salida) {
            $totalMinutosBrutos = (int) ceil(abs(strtotime((string) $this->hora_salida) - strtotime((string) $this->hora_entrada)) / 60);
            $minutosTrabajados = max(0, $totalMinutosBrutos - $minutosPausa);
        }

        $this->update([
            'minutos_pausa' => $minutosPausa,
            'minutos_trabajados' => $minutosTrabajados,
        ]);
    }
}
