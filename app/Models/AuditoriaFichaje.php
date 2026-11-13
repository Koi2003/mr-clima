<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaFichaje extends Model
{
    use HasFactory;

    protected $table = 'auditoria_fichajes';

    public $timestamps = false;

    protected $fillable = [
        'jornada_id',
        'admin_user_id',
        'campo_modificado',
        'valor_anterior',
        'valor_nuevo',
        'motivo_justificacion',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(Jornada::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}
