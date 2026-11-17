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

    /*
     | Las credenciales derivadas (pin_hash, api_token, webauthn_credential_id)
     | quedan fuera de $fillable a propósito para evitar asignación masiva;
     | se gestionan únicamente mediante sus métodos de dominio.
     */
    protected $fillable = [
        'nombre',
        'apellidos',
        'dni',
        'telefono',
        'puesto',
        'pin',
        'dias_vacaciones_anuales',
        'hora_entrada_habitual',
        'hora_salida_habitual',
        'activo',
    ];

    protected $hidden = [
        'pin_hash',
        'api_token',
        'webauthn_credential_id',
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

    /**
     * Genera un token aleatorio en claro para el móvil y almacena solo su hash SHA-256.
     */
    public function generarApiToken(): string
    {
        $plainToken = Str::random(60);
        $this->api_token = hash('sha256', $plainToken);
        $this->save();

        return $plainToken;
    }

    /**
     * Busca un empleado activo comparando el hash SHA-256 del token Bearer.
     */
    public static function porToken(?string $plainToken): ?self
    {
        if (! $plainToken) {
            return null;
        }

        return static::where('api_token', hash('sha256', $plainToken))
            ->where('activo', true)
            ->first();
    }

    public function registrarCredencialBiometrica(string $credentialId): void
    {
        $this->webauthn_credential_id = hash('sha256', $credentialId);
        $this->save();
    }

    public function verificarCredencialBiometrica(string $credentialId): bool
    {
        if (! $this->webauthn_credential_id || $credentialId === '') {
            return false;
        }

        return hash_equals($this->webauthn_credential_id, hash('sha256', $credentialId));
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
