<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('apellidos', 150);
            $table->string('dni', 20)->unique();
            $table->string('telefono', 25)->nullable();
            $table->string('puesto', 100)->default('Técnico');
            $table->string('pin_hash');
            $table->string('api_token', 64)->unique()->nullable();
            $table->string('webauthn_credential_id', 255)->nullable();
            $table->unsignedSmallInteger('dias_vacaciones_anuales')->default(30);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
