<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fichaje extends Model
{
    use HasFactory;

    protected $table = 'fichajes';

    protected $fillable = [
        'jornada_id',
        'empleado_id',
        'tipo',
        'fecha_hora_servidor',
        'latitud',
        'longitud',
        'precision_gps',
        'gps_estado',
        'origen',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora_servidor' => 'datetime',
            'latitud' => 'float',
            'longitud' => 'float',
            'precision_gps' => 'float',
        ];
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }
}
