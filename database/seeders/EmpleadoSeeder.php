<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Empleado;
use Illuminate\Database\Seeder;

class EmpleadoSeeder extends Seeder
{
    public function run(): void
    {
        // Perfiles de ejemplo locales que reflejan la plantilla mixta (tienda, taller y calle).
        $empleados = [
            [
                'nombre' => 'Juan',
                'apellidos' => 'Pérez',
                'dni' => '48123456Q',
                'telefono' => '685949486',
                'puesto' => 'Técnico Climatización · Ruta 1',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
                'hora_entrada_habitual' => '08:00:00',
                'hora_salida_habitual' => '15:00:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Pedro',
                'apellidos' => 'Gómez',
                'dni' => '48234567A',
                'telefono' => '685949487',
                'puesto' => 'Técnico Reparación · Ruta 2',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
                'hora_entrada_habitual' => '08:00:00',
                'hora_salida_habitual' => '16:00:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Manuel',
                'apellidos' => 'Ruiz',
                'dni' => '48345678B',
                'telefono' => '685949488',
                'puesto' => 'Taller Lavadoras (Almoradí)',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
                'hora_entrada_habitual' => '08:00:00',
                'hora_salida_habitual' => '14:30:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Lucía',
                'apellidos' => 'Navarro',
                'dni' => '48456789C',
                'telefono' => '685949489',
                'puesto' => 'Tienda y Atención al Cliente',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
                'hora_entrada_habitual' => '08:30:00',
                'hora_salida_habitual' => '14:00:00',
                'activo' => true,
            ],
        ];

        foreach ($empleados as $data) {
            Empleado::updateOrCreate(
                ['dni' => $data['dni']],
                $data
            );
        }
    }
}
