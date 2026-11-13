<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Empleado;
use Illuminate\Database\Seeder;

class EmpleadoSeeder extends Seeder
{
    public function run(): void
    {
        $empleados = [
            [
                'nombre' => 'Juan',
                'apellidos' => 'Pérez',
                'dni' => '48123456Q',
                'telefono' => '685949486',
                'puesto' => 'Técnico Climatización · Ruta 1',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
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
                'activo' => true,
            ],
            [
                'nombre' => 'Manuel',
                'apellidos' => 'Ruiz',
                'dni' => '48345678B',
                'telefono' => '685949488',
                'puesto' => 'Técnico Taller · Lavadoras',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
                'activo' => true,
            ],
            [
                'nombre' => 'Antonio',
                'apellidos' => 'Gil',
                'dni' => '48456789C',
                'telefono' => '685949489',
                'puesto' => 'Instalador / Apoyo Taller',
                'pin' => '1234',
                'dias_vacaciones_anuales' => 30,
                'activo' => true,
            ],
        ];

        foreach ($empleados as $data) {
            Empleado::firstOrCreate(
                ['dni' => $data['dni']],
                $data
            );
        }
    }
}
