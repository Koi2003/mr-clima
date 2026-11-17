<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->time('hora_entrada_habitual')->nullable()->after('dias_vacaciones_anuales');
            $table->time('hora_salida_habitual')->nullable()->after('hora_entrada_habitual');
        });
    }

    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropColumn(['hora_entrada_habitual', 'hora_salida_habitual']);
        });
    }
};
