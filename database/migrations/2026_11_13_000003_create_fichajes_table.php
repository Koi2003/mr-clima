<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fichajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jornada_id')->constrained('jornadas')->cascadeOnDelete();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->enum('tipo', ['entrada', 'pausa_inicio', 'pausa_fin', 'salida']);
            $table->dateTime('fecha_hora_servidor');
            $table->decimal('latitud', 10, 8)->nullable();
            $table->decimal('longitud', 11, 8)->nullable();
            $table->float('precision_gps')->nullable();
            $table->enum('gps_estado', ['ok', 'sin_cobertura', 'permiso_denegado'])->default('ok');
            $table->enum('origen', ['app_movil', 'panel_admin'])->default('app_movil');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['empleado_id', 'fecha_hora_servidor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fichajes');
    }
};
