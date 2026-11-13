<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Empleado extends Model
{
    use HasFactory;

    protected $table = 'empleados';

    protected $fillable = [
        'nombre',
        'apellidos',
        'dni',
        'telefono',
        'puesto',
        'pin',
        'pin_hash',
        'api_token',
        'dias_vacaciones_anuales',
        'activo',
    ];

    protected $hidden = [
        'pin_hash',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'dias_vacaciones_anuales' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function setPinAttribute(string $pin): void
    {
        $this->attributes['pin_hash'] = Hash::make($pin);
    }

    public function verificarPin(string $pin): bool
    {
        return Hash::check($pin, $this->pin_hash);
    }

    public function generarApiToken(): string
    {
        $token = Str::random(60);
        $this->update(['api_token' => $token]);
        return $token;
    }

    public function jornadas(): HasMany
    {
        return $this->hasMany(Jornada::class);
    }

    public function fichajes(): HasMany
    {
        return $this->hasMany(Fichaje::class);
    }

    public function vacaciones(): HasMany
    {
        return $this->hasMany(VacacionAusencia::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombre} {$this->apellidos}");
    }

    public function vacacionEnFecha(string $fecha): ?VacacionAusencia
    {
        return $this->vacaciones()
            ->where('fecha_inicio', '<=', $fecha)
            ->where('fecha_fin', '>=', $fecha)
            ->first();
    }
}
