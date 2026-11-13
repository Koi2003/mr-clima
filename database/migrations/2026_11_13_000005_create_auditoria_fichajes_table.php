<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_fichajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jornada_id')->constrained('jornadas')->cascadeOnDelete();
            $table->foreignId('admin_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('campo_modificado', 50);
            $table->string('valor_anterior', 100)->nullable();
            $table->string('valor_nuevo', 100);
            $table->text('motivo_justificacion');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['jornada_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_fichajes');
    }
};
